<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Repositories;

use app\HRD\Contracts\HrConflictException;

final class PayrollApprovalRevisionRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    /** @param list<object|array<string,mixed>> $employees
     *  @return array<string,int|string>
     */
    public function captureForRequest(
        int $requestId,
        int $periodId,
        object $run,
        array $employees,
        array $adjustments,
        int $actorId,
        string $capturedAt
    ): array {
        $snapshot = self::snapshot($periodId, $run, $employees, $adjustments);
        $this->connection->insert('hr_payroll_approval_revisions', [
            'approval_request_id' => $requestId,
            'period_id' => $periodId,
            'calculation_run_id' => $snapshot['run_id'],
            'revision_no' => $snapshot['revision_no'],
            'run_input_hash' => $snapshot['input_hash'],
            'run_source_hash' => $snapshot['source_hash'],
            'employee_count' => $snapshot['employee_count'],
            'adjustment_count' => $snapshot['adjustment_count'],
            'adjustment_hash' => $snapshot['adjustment_hash'],
            'adjustment_snapshot' => json_encode($snapshot['adjustments'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'binding_fingerprint' => $snapshot['fingerprint'],
            'actor_id' => $actorId,
            'captured_at' => $capturedAt,
        ]);

        return $snapshot;
    }

    public function forRequest(int $requestId, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_payroll_approval_revisions WHERE approval_request_id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        $rows = $this->connection->run($sql, $requestId);
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }

    /** @param list<object|array<string,mixed>> $employees */
    public function assertMatchesCurrentRun(
        ?object $binding,
        int $periodId,
        int $activeRunId,
        object $run,
        array $employees,
        array $adjustments
    ): void {
        if ($binding === null) {
            throw new HrConflictException('Approval payroll belum terikat ke revisi kalkulasi yang ditinjau. Kirim ulang approval dari revisi aktif.');
        }

        $snapshot = self::snapshot($periodId, $run, $employees, $adjustments);
        if ((int) ($binding->period_id ?? 0) !== $periodId
            || (int) ($binding->calculation_run_id ?? 0) !== $activeRunId
            || (int) ($run->id ?? 0) !== $activeRunId
            || (int) ($binding->revision_no ?? 0) !== $snapshot['revision_no']
            || (int) ($binding->employee_count ?? 0) !== $snapshot['employee_count']
            || (int) ($binding->adjustment_count ?? 0) !== $snapshot['adjustment_count']
            || !hash_equals((string) ($binding->run_input_hash ?? ''), $snapshot['input_hash'])
            || !hash_equals((string) ($binding->run_source_hash ?? ''), $snapshot['source_hash'])
            || !hash_equals((string) ($binding->adjustment_hash ?? ''), $snapshot['adjustment_hash'])
            || !hash_equals((string) ($binding->binding_fingerprint ?? ''), $snapshot['fingerprint'])) {
            throw new HrConflictException('Revisi payroll berubah setelah dikirim untuk approval. Kembalikan pengajuan dan kirim revisi aktif yang benar.');
        }
    }

    /** @param list<object|array<string,mixed>> $employees
     *  @param list<object|array<string,mixed>> $adjustments
     *  @return array{period_id:int,run_id:int,revision_no:int,input_hash:string,source_hash:string,employee_count:int,adjustment_count:int,adjustment_hash:string,adjustments:list<array<string,mixed>>,fingerprint:string}
     */
    private static function snapshot(int $periodId, object $run, array $employees, array $adjustments): array
    {
        $runId = (int) ($run->id ?? 0);
        $revision = (int) ($run->revision_no ?? 0);
        $inputHash = (string) ($run->input_hash ?? '');
        $sourceHash = (string) ($run->source_hash ?? '');
        if ($periodId < 1 || $runId < 1 || $revision < 1 || (string) ($run->status ?? '') !== 'complete'
            || !self::isSha256($inputHash) || !self::isSha256($sourceHash) || $employees === []) {
            throw new HrConflictException('Approval payroll memerlukan revisi kalkulasi lengkap dengan snapshot karyawan.');
        }

        $employeeSnapshots = [];
        foreach ($employees as $employee) {
            $row = is_array($employee) ? $employee : get_object_vars($employee);
            $employeeId = (int) ($row['employee_id'] ?? 0);
            $payrollId = (int) ($row['payroll_id'] ?? 0);
            $status = (string) ($row['status'] ?? '');
            $employeeInputHash = (string) ($row['input_hash'] ?? '');
            $employeeSourceHash = (string) ($row['source_hash'] ?? '');
            if ($employeeId < 1 || $payrollId < 1 || $status !== 'complete'
                || !self::isSha256($employeeInputHash) || !self::isSha256($employeeSourceHash)) {
                throw new HrConflictException('Approval payroll memerlukan snapshot lengkap untuk setiap karyawan.');
            }
            $employeeSnapshots[] = [
                'employee_id' => $employeeId,
                'payroll_id' => $payrollId,
                'status' => $status,
                'input_hash' => $employeeInputHash,
                'source_hash' => $employeeSourceHash,
            ];
        }
        usort($employeeSnapshots, static fn(array $left, array $right): int => $left['employee_id'] <=> $right['employee_id']);

        $adjustmentSnapshots = [];
        foreach ($adjustments as $adjustment) {
            $row = is_array($adjustment) ? $adjustment : get_object_vars($adjustment);
            $id = (int) ($row['id'] ?? 0);
            if ($id < 1) {
                throw new HrConflictException('Approval payroll memerlukan identitas adjustment yang valid.');
            }
            $adjustmentSnapshots[] = $row;
        }
        usort($adjustmentSnapshots, static fn(array $left, array $right): int => (int) $left['id'] <=> (int) $right['id']);
        $adjustmentHash = hash('sha256', json_encode($adjustmentSnapshots, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        $data = [
            'period_id' => $periodId,
            'run_id' => $runId,
            'revision_no' => $revision,
            'run_status' => (string) $run->status,
            'input_hash' => $inputHash,
            'source_hash' => $sourceHash,
            'employees' => $employeeSnapshots,
            'adjustment_hash' => $adjustmentHash,
            'adjustments' => $adjustmentSnapshots,
        ];

        return [
            'period_id' => $periodId,
            'run_id' => $runId,
            'revision_no' => $revision,
            'input_hash' => $inputHash,
            'source_hash' => $sourceHash,
            'employee_count' => count($employeeSnapshots),
            'adjustment_count' => count($adjustmentSnapshots),
            'adjustment_hash' => $adjustmentHash,
            'adjustments' => $adjustmentSnapshots,
            'fingerprint' => hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
        ];
    }

    private static function isSha256(string $value): bool
    {
        return preg_match('/^[a-f0-9]{64}$/i', $value) === 1;
    }
}
