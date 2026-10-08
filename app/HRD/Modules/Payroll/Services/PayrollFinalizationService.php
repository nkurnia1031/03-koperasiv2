<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use app\HRD\Support\TransactionManager;

/**
 * Finalization remains unreachable in production while policy disables it.
 * Once enabled by an approved UAT decision, this service creates immutable
 * payslip snapshots and changes the period/payroll rows in one transaction.
 */
final class PayrollFinalizationService
{
    public function __construct(
        private readonly object $connection,
        private readonly PayrollAdjustmentRepository $repository,
        private readonly TransactionManager $transactions,
        private readonly ?PermissionGate $permissions = null
    ) {
    }

    /** @return array{period_id:int,finalization_id:int,slips:int,hash:string} */
    public function finalize(int $periodId, int $actorId): array
    {
        if ($actorId <= 0) {
            throw new HrAuthorizationException('Aktor finalisasi payroll tidak valid.');
        }
        ($this->permissions ?? new RbacPermissionGate($this->connection))->assertAllowed($actorId, 'hrd.payroll.finalize');

        return $this->transactions->run(function () use ($periodId, $actorId): array {
            $period = $this->repository->periodWithPolicy($periodId, true);
            if ($period === null) {
                throw new HrValidationException('Periode payroll tidak ditemukan.');
            }
            $existing = $this->first($this->connection->run(
                'SELECT id,final_hash FROM hr_payroll_finalizations WHERE period_id=? LIMIT 1 FOR UPDATE',
                $periodId
            ));
            if ($existing !== null) {
                $slips = $this->connection->run(
                    'SELECT COUNT(*) total FROM hr_payroll_slips WHERE finalization_id=?',
                    (int) $existing->id
                ) ?: [];

                return [
                    'period_id' => $periodId,
                    'finalization_id' => (int) $existing->id,
                    'slips' => (int) (($slips[0]->total ?? 0)),
                    'hash' => (string) ($existing->final_hash ?? ''),
                ];
            }
            $policy = array_replace_recursive(
                PayrollPolicyService::defaults(),
                json_decode((string) ($period->policy_config ?? '{}'), true) ?: []
            );
            if (empty($policy['finalization_enabled']) || empty($policy['production_enabled'])) {
                throw new HrConflictException('Finalisasi payroll masih dinonaktifkan sampai policy dan UAT disetujui.');
            }
            if ((string) $period->status !== 'approved') {
                throw new HrConflictException('Periode payroll harus berstatus approved setelah persetujuan Pimpinan.');
            }
            $approval = $this->first($this->connection->run(
                "SELECT id,correlation_id FROM hr_approval_requests WHERE entity_type='payroll_period' AND entity_id=? AND status='approved' ORDER BY id DESC LIMIT 1 FOR UPDATE",
                $periodId
            ));
            if ($approval === null) {
                throw new HrConflictException('Approval Pimpinan untuk periode payroll belum ditemukan.');
            }

            $pending = $this->connection->run(
                "SELECT id,status FROM hr_payroll_adjustments WHERE period_id=? AND status NOT IN ('accepted','rejected','voided') ORDER BY id LIMIT 1",
                $periodId
            ) ?: [];
            if ($pending !== []) {
                throw new HrConflictException('Masih ada adjustment yang belum diputuskan sebelum finalisasi.');
            }
            $payrolls = $this->connection->run('SELECT * FROM hr_payrolls WHERE period_id=? ORDER BY employee_id FOR UPDATE', $periodId) ?: [];
            if ($payrolls === []) {
                throw new HrConflictException('Payroll periode belum memiliki hasil kalkulasi.');
            }
            foreach ($payrolls as $payroll) {
                if ((float) $payroll->net < 0) {
                    throw new HrConflictException('Net negatif memblokir finalisasi payroll.');
                }
                if ((string) $payroll->status !== 'approved') {
                    throw new HrConflictException('Status payroll employee harus approved sebelum finalisasi.');
                }
            }

            $accepted = $this->connection->run("SELECT id,employee_id,version,status FROM hr_payroll_adjustments WHERE period_id=? AND status='accepted' ORDER BY id", $periodId) ?: [];
            $approvalSnapshot = [
                'request' => get_object_vars($approval),
                'decisions' => array_map(
                    static fn(object $row): array => get_object_vars($row),
                    $this->connection->run('SELECT * FROM hr_approval_decisions WHERE request_id=? ORDER BY id', (int) $approval->id) ?: []
                ),
            ];
            $sourceSnapshots = [];
            $payrollDetails = [];
            foreach ($payrolls as $payroll) {
                $details = $this->connection->run('SELECT * FROM hr_payroll_details WHERE payroll_id=? ORDER BY id', (int) $payroll->id) ?: [];
                $detailSnapshot = array_map(static fn(object $detail): array => get_object_vars($detail), $details);
                $payrollDetails[(string) $payroll->id] = $detailSnapshot;
                $sourceSnapshots[(string) $payroll->id] = [
                    'input' => $this->repository->snapshottedInput((int) $payroll->id),
                    'details' => $detailSnapshot,
                    'input_hash' => (string) ($payroll->input_hash ?? ''),
                ];
            }
            $sourceSnapshotJson = json_encode($sourceSnapshots, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
            $sourceSnapshotHash = hash('sha256', $sourceSnapshotJson);
            $policySnapshotJson = json_encode($policy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
            $approvalSnapshotJson = json_encode($approvalSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
            $finalHash = hash('sha256', json_encode([
                'period_id' => $periodId,
                'policy_id' => (int) $period->policy_id,
                'policy_version' => (int) ($period->policy_version ?? 0),
                'policy_snapshot' => $policy,
                'source_snapshot_hash' => $sourceSnapshotHash,
                'approval_id' => (int) $approval->id,
                'approval_correlation_id' => (string) $approval->correlation_id,
                'payrolls' => array_map(static fn(object $row): array => [
                    'id' => (int) $row->id,
                    'employee_id' => (int) $row->employee_id,
                    'gross' => (string) $row->gross,
                    'deductions' => (string) $row->deductions,
                    'net' => (string) $row->net,
                    'input_hash' => (string) $row->input_hash,
                ], $payrolls),
                'adjustments' => array_map(static fn(object $row): array => [
                    'id' => (int) $row->id,
                    'employee_id' => (int) $row->employee_id,
                    'version' => (int) $row->version,
                ], $accepted),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

            $now = date('Y-m-d H:i:s');
            $this->connection->insert('hr_payroll_finalizations', [
                'period_id' => $periodId,
                'actor_id' => $actorId,
                'approval_request_id' => (int) $approval->id,
                'policy_id' => (int) $period->policy_id,
                'policy_version' => (int) ($period->policy_version ?? 0),
                'policy_snapshot' => $policySnapshotJson,
                'source_snapshot_hash' => $sourceSnapshotHash,
                'approval_snapshot' => $approvalSnapshotJson,
                'final_hash' => $finalHash,
                'correlation_id' => $this->uuid(),
                'finalized_at' => $now,
                'created_at' => $now,
            ]);
            $finalizationId = (int) $this->connection->lastInsertId();
            foreach ($payrolls as $payroll) {
                $snapshot = json_encode([
                    'payroll' => get_object_vars($payroll),
                    'details' => $payrollDetails[(string) $payroll->id] ?? [],
                    'policy' => $policy,
                    'policy_version' => (int) ($period->policy_version ?? 0),
                    'source' => $sourceSnapshots[(string) $payroll->id] ?? [],
                    'approval' => $approvalSnapshot,
                    'finalization_id' => $finalizationId,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $this->connection->insert('hr_payroll_slips', [
                    'finalization_id' => $finalizationId,
                    'period_id' => $periodId,
                    'payroll_id' => (int) $payroll->id,
                    'employee_id' => (int) $payroll->employee_id,
                    'gross' => (float) $payroll->gross,
                    'deductions' => (float) $payroll->deductions,
                    'net' => (float) $payroll->net,
                    'snapshot' => $snapshot ?: '{}',
                    'slip_hash' => hash('sha256', (string) $snapshot),
                    'source_snapshot_hash' => $sourceSnapshotHash,
                    'status' => 'final',
                    'finalized_at' => $now,
                ]);
                $this->connection->update('hr_payrolls', ['status' => 'final', 'finalized_at' => $now], ['id' => (int) $payroll->id]);
            }
            $changed = $this->connection->update(
                'hr_payroll_periods',
                ['status' => 'finalized', 'version' => (int) $period->version + 1],
                ['id' => $periodId, 'status' => 'approved', 'version' => (int) $period->version]
            );
            if ((int) $changed !== 1) {
                throw new HrConflictException('Periode payroll berubah bersamaan. Finalisasi dibatalkan.');
            }
            $this->connection->insert('hr_audit_logs', [
                'actor_id' => $actorId,
                'event_name' => 'hr.payroll.finalized',
                'aggregate_type' => 'payroll_period',
                'aggregate_id' => $periodId,
                'correlation_id' => (string) ($approval->correlation_id ?? ''),
                'before_payload' => json_encode(['status' => 'approved', 'version' => (int) $period->version], JSON_UNESCAPED_UNICODE),
                'after_payload' => json_encode(['status' => 'finalized', 'finalization_id' => $finalizationId, 'final_hash' => $finalHash, 'slips' => count($payrolls)], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
            ]);

            return ['period_id' => $periodId, 'finalization_id' => $finalizationId, 'slips' => count($payrolls), 'hash' => $finalHash];
        });
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
