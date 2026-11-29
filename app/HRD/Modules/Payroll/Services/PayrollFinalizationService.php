<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Payroll\Repositories\PayrollApprovalRevisionRepository;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use app\HRD\Modules\Payroll\Contracts\PayrollReleaseGate;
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
        private readonly ?PermissionGate $permissions = null,
        private readonly ?PayrollAdjustmentPreviewService $adjustmentPreview = null,
        private readonly ?PayrollReleaseGate $releaseGate = null
    ) {
    }

    /** @return array{period_id:int,finalization_id:int,revision:int,slips:int,hash:string} */
    public function finalize(int $periodId, int $actorId): array
    {
        if ($actorId < 0) {
            throw new HrAuthorizationException('Aktor finalisasi payroll tidak valid.');
        }
        ($this->permissions ?? new RbacPermissionGate($this->connection))->assertAllowed($actorId, 'hrd.payroll.finalize');

        return $this->transactions->run(function () use ($periodId, $actorId): array {
            $period = $this->repository->periodWithPolicy($periodId, true);
            if ($period === null) {
                throw new HrValidationException('Periode payroll tidak ditemukan.');
            }
            $activeRunId = (int) ($period->active_calculation_run_id ?? 0);
            $existing = $activeRunId > 0 ? $this->first($this->connection->run(
                'SELECT id,final_hash,revision_no FROM hr_payroll_finalizations WHERE period_id=? AND calculation_run_id=? LIMIT 1 FOR UPDATE',
                $periodId,
                $activeRunId
            )) : null;
            if ($existing !== null) {
                $slips = $this->connection->run(
                    'SELECT COUNT(*) total FROM hr_payroll_slips WHERE finalization_id=?',
                    (int) $existing->id
                ) ?: [];

                return [
                    'period_id' => $periodId,
                    'finalization_id' => (int) $existing->id,
                    'revision' => (int) ($existing->revision_no ?? 0),
                    'slips' => (int) (($slips[0]->total ?? 0)),
                    'hash' => (string) ($existing->final_hash ?? ''),
                ];
            }
            if (substr((string) ($period->start_date ?? ''), 5, 2) === '12') {
                throw new HrConflictException('Payroll Desember tetap diblokir sampai scope rekonsiliasi pajak tahunan disetujui.');
            }
            ($this->releaseGate ?? new PayrollReleaseGateService($this->connection))->assertActiveForUpdate();
            $policy = array_replace_recursive(
                PayrollPolicyService::defaults(),
                json_decode((string) ($period->policy_config ?? '{}'), true) ?: []
            );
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

            $revisionBindings = new PayrollApprovalRevisionRepository($this->connection);
            $revisionBinding = $revisionBindings->forRequest((int) $approval->id, true);
            $runId = (int) ($period->active_calculation_run_id ?? 0);
            $runRows = $runId > 0 ? ($this->connection->run(
                'SELECT id,period_id,revision_no,status,input_hash,source_hash FROM hr_payroll_calculation_runs WHERE id=? AND period_id=? LIMIT 1 FOR UPDATE',
                $runId,
                $periodId
            ) ?: []) : [];
            $run = $runRows[0] ?? null;
            if (!is_object($run) || (string) ($run->status ?? '') !== 'complete') {
                throw new HrConflictException('Revisi payroll aktif tidak lagi lengkap untuk difinalkan.');
            }
            $latestRunRows = $this->connection->run(
                'SELECT id FROM hr_payroll_calculation_runs WHERE period_id=? ORDER BY revision_no DESC,id DESC LIMIT 1 FOR UPDATE',
                $periodId
            ) ?: [];
            if (!isset($latestRunRows[0]) || (int) ($latestRunRows[0]->id ?? 0) !== $runId) {
                throw new HrConflictException('Revisi payroll yang disetujui bukan lagi revisi kalkulasi terbaru.');
            }
            $previousFinalization = $this->repository->finalizationForPeriod($periodId);
            if ($previousFinalization !== null
                && ((int) ($run->revision_no ?? 0) <= (int) ($previousFinalization->revision_no ?? 0)
                    || (int) ($previousFinalization->calculation_run_id ?? 0) === $runId)) {
                throw new HrConflictException('Finalisasi revisi baru memerlukan kalkulasi eksplisit setelah finalisasi terakhir.');
            }
            $runEmployees = $this->connection->run(
                'SELECT payroll_id,employee_id,status,gross,deductions,net,input_hash,source_hash FROM hr_payroll_calculation_run_employees WHERE run_id=? ORDER BY employee_id FOR UPDATE',
                $runId
            ) ?: [];
            $adjustments = $this->connection->run(
                'SELECT * FROM hr_payroll_adjustments WHERE period_id=? ORDER BY id FOR UPDATE',
                $periodId
            ) ?: [];
            foreach ($adjustments as $adjustment) {
                if (!in_array((string) ($adjustment->status ?? ''), ['accepted', 'rejected', 'voided'], true)) {
                    throw new HrConflictException('Finalisasi payroll diblokir selama masih ada adjustment yang menunggu keputusan.');
                }
            }
            $revisionBindings->assertMatchesCurrentRun($revisionBinding, $periodId, $runId, $run, $runEmployees, $adjustments);

            $payrolls = $this->connection->run('SELECT * FROM hr_payrolls WHERE period_id=? ORDER BY employee_id FOR UPDATE', $periodId) ?: [];
            if ($payrolls === []) {
                throw new HrConflictException('Payroll periode belum memiliki hasil kalkulasi.');
            }
            if (count($payrolls) !== (int) ($revisionBinding->employee_count ?? 0)) {
                throw new HrConflictException('Jumlah hasil payroll tidak sesuai dengan revisi yang disetujui.');
            }
            $payrollByEmployee = [];
            $runEmployeeById = [];
            foreach ($runEmployees as $runEmployee) {
                $runEmployeeById[(int) ($runEmployee->employee_id ?? 0)] = $runEmployee;
            }
            $adjustmentsByEmployee = [];
            foreach ($this->repository->forPeriod($periodId) as $adjustment) {
                $adjustmentsByEmployee[(int) ($adjustment->employee_id ?? 0)][] = $adjustment;
            }
            $previewService = $this->adjustmentPreview ?? new PayrollAdjustmentPreviewService();
            $finalProjections = [];
            $sourceSnapshots = [];
            $payrollDetails = [];
            foreach ($payrolls as $payroll) {
                if ((string) $payroll->status !== 'approved') {
                    throw new HrConflictException('Status payroll employee harus approved sebelum finalisasi.');
                }
                if ((int) ($payroll->active_calculation_run_id ?? 0) !== $runId) {
                    throw new HrConflictException('Hasil payroll karyawan tidak berasal dari revisi yang disetujui.');
                }
                $employeeId = (int) $payroll->employee_id;
                $payrollByEmployee[$employeeId] = (int) $payroll->id;
                $runEmployee = $runEmployeeById[$employeeId] ?? null;
                if (!is_object($runEmployee)
                    || !hash_equals((string) ($runEmployee->input_hash ?? ''), (string) ($payroll->input_hash ?? ''))
                    || round((float) ($runEmployee->gross ?? 0), 2) !== round((float) $payroll->gross, 2)
                    || round((float) ($runEmployee->deductions ?? 0), 2) !== round((float) $payroll->deductions, 2)
                    || round((float) ($runEmployee->net ?? 0), 2) !== round((float) $payroll->net, 2)) {
                    throw new HrConflictException('Nominal atau input payroll berubah setelah revisi dikirim untuk approval.');
                }

                $input = $this->repository->snapshottedInput((int) $payroll->id);
                $projection = $previewService->previewPayroll(
                    $input,
                    $policy,
                    $adjustmentsByEmployee[$employeeId] ?? [],
                    $payroll
                );
                $adjusted = $projection['adjusted'];
                if ((float) ($adjusted['net'] ?? -1) < 0) {
                    throw new HrConflictException('Net negatif memblokir finalisasi payroll.');
                }
                if (empty($adjusted['can_finalize']) || ($adjusted['warnings'] ?? []) !== [] || ($adjusted['blockers'] ?? []) !== []) {
                    throw new HrConflictException('Sumber atau adjustment payroll belum lengkap untuk finalisasi. Periksa blocker pada review.');
                }
                $finalProjections[(string) $payroll->id] = [
                    'gross' => round((float) ($adjusted['gross'] ?? 0), 2),
                    'deductions' => round((float) ($adjusted['deductions'] ?? 0), 2),
                    'net' => round((float) ($adjusted['net'] ?? 0), 2),
                    'employer_contributions' => round((float) ($adjusted['employer_contributions'] ?? 0), 2),
                    'details' => $adjusted['details'] ?? [],
                    'accepted_adjustments' => $projection['accepted_adjustments'] ?? [],
                ];
                $details = $this->connection->run('SELECT * FROM hr_payroll_details WHERE payroll_id=? ORDER BY id', (int) $payroll->id) ?: [];
                $baseDetails = array_map(static fn(object $detail): array => get_object_vars($detail), $details);
                $finalDetails = !empty($projection['recalculated'])
                    ? $finalProjections[(string) $payroll->id]['details']
                    : $baseDetails;
                $payrollDetails[(string) $payroll->id] = $finalDetails;
                if (!empty($policy['pph21']['enabled']) && !$this->hasApprovedTaxTrace($finalDetails)) {
                    throw new HrConflictException('Jejak perhitungan PPh21 dengan versi aturan approved tidak tersedia untuk setiap karyawan.');
                }
                $sourceSnapshots[(string) $payroll->id] = [
                    'input' => $input,
                    'details' => $finalDetails,
                    'input_hash' => (string) ($payroll->input_hash ?? ''),
                    'final_projection' => $finalProjections[(string) $payroll->id],
                ];
            }
            foreach ($runEmployees as $runEmployee) {
                $employeeId = (int) ($runEmployee->employee_id ?? 0);
                if ((int) ($runEmployee->status === 'complete' ? ($runEmployee->payroll_id ?? 0) : 0) < 1
                    || !isset($payrollByEmployee[$employeeId])
                    || $payrollByEmployee[$employeeId] !== (int) $runEmployee->payroll_id) {
                    throw new HrConflictException('Snapshot payroll karyawan tidak cocok dengan revisi yang disetujui.');
                }
            }

            $accepted = array_values(array_filter($adjustments, static fn(object $row): bool => (string) ($row->status ?? '') === 'accepted'));
            $approvalSnapshot = [
                'request' => get_object_vars($approval),
                'revision_binding' => get_object_vars($revisionBinding),
                'calculation_run' => [
                    'id' => $runId,
                    'revision_no' => (int) $run->revision_no,
                    'input_hash' => (string) $run->input_hash,
                    'source_hash' => (string) $run->source_hash,
                ],
                'accepted_adjustments' => array_map(static fn(object $row): array => get_object_vars($row), $accepted),
                'decisions' => array_map(
                    static fn(object $row): array => get_object_vars($row),
                    $this->connection->run('SELECT * FROM hr_approval_decisions WHERE request_id=? ORDER BY id', (int) $approval->id) ?: []
                ),
            ];
            $sourceSnapshotJson = json_encode($sourceSnapshots, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $sourceSnapshotHash = hash('sha256', $sourceSnapshotJson);
            $policySnapshotJson = json_encode($policy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $approvalSnapshotJson = json_encode($approvalSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $finalHash = hash('sha256', json_encode([
                'period_id' => $periodId,
                'policy_id' => (int) $period->policy_id,
                'policy_version' => (int) ($period->policy_version ?? 0),
                'policy_snapshot' => $policy,
                'source_snapshot_hash' => $sourceSnapshotHash,
                'approval_id' => (int) $approval->id,
                'approval_correlation_id' => (string) $approval->correlation_id,
                'calculation_run_id' => $runId,
                'revision_no' => (int) $run->revision_no,
                'approval_fingerprint' => (string) $revisionBinding->binding_fingerprint,
                'payrolls' => array_map(static function (object $row) use ($finalProjections): array {
                    $projection = $finalProjections[(string) $row->id];

                    return [
                    'id' => (int) $row->id,
                    'employee_id' => (int) $row->employee_id,
                    'gross' => (string) $row->gross,
                    'deductions' => (string) $row->deductions,
                    'net' => (string) $row->net,
                    'input_hash' => (string) $row->input_hash,
                    'final_projection' => [
                        'gross' => $projection['gross'],
                        'deductions' => $projection['deductions'],
                        'net' => $projection['net'],
                    ],
                    ];
                }, $payrolls),
                'adjustments' => array_map(static fn(object $row): array => [
                    'id' => (int) $row->id,
                    'employee_id' => (int) $row->employee_id,
                    'version' => (int) $row->version,
                ], $accepted),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            $now = date('Y-m-d H:i:s');
            $this->connection->insert('hr_payroll_finalizations', [
                'period_id' => $periodId,
                'actor_id' => $actorId,
                'approval_request_id' => (int) $approval->id,
                'calculation_run_id' => $runId,
                'revision_no' => (int) $run->revision_no,
                'approval_fingerprint' => (string) $revisionBinding->binding_fingerprint,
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
                    'final_projection' => $finalProjections[(string) $payroll->id],
                    'policy' => $policy,
                    'policy_version' => (int) ($period->policy_version ?? 0),
                    'source' => $sourceSnapshots[(string) $payroll->id] ?? [],
                    'approval' => $approvalSnapshot,
                    'calculation_run' => $approvalSnapshot['calculation_run'],
                    'revision_binding' => get_object_vars($revisionBinding),
                    'finalization_id' => $finalizationId,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                $this->connection->insert('hr_payroll_slips', [
                    'finalization_id' => $finalizationId,
                    'period_id' => $periodId,
                    'payroll_id' => (int) $payroll->id,
                    'employee_id' => (int) $payroll->employee_id,
                    'gross' => $finalProjections[(string) $payroll->id]['gross'],
                    'deductions' => $finalProjections[(string) $payroll->id]['deductions'],
                    'net' => $finalProjections[(string) $payroll->id]['net'],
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
                'after_payload' => json_encode(['status' => 'finalized', 'finalization_id' => $finalizationId, 'revision' => (int) $run->revision_no, 'final_hash' => $finalHash, 'slips' => count($payrolls)], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => $now,
            ]);

            return ['period_id' => $periodId, 'finalization_id' => $finalizationId, 'revision' => (int) $run->revision_no, 'slips' => count($payrolls), 'hash' => $finalHash];
        });
    }

    /** @param list<object|array<string,mixed>> $details */
    private function hasApprovedTaxTrace(array $details): bool
    {
        foreach ($details as $detail) {
            $row = is_array($detail) ? $detail : get_object_vars($detail);
            if ((string) ($row['source'] ?? '') !== 'pph21_ter') {
                continue;
            }
            $metadata = $row['metadata'] ?? [];
            if (is_string($metadata)) {
                $metadata = json_decode($metadata, true) ?: [];
            } elseif (is_object($metadata)) {
                $metadata = get_object_vars($metadata);
            }
            if (!is_array($metadata)) {
                continue;
            }
            if ((int) ($metadata['tax_rule_version_id'] ?? 0) > 0
                && (int) ($metadata['approved_by'] ?? 0) > 0
                && trim((string) ($metadata['approved_at'] ?? '')) !== ''
                && trim((string) ($metadata['source_version'] ?? '')) !== '') {
                return true;
            }
        }

        return false;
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
