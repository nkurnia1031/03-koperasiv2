<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecisionHandler;
use app\HRD\Modules\Payroll\Repositories\PayrollApprovalRevisionRepository;

final class PayrollApprovalDecisionHandler implements ApprovalDecisionHandler
{
    public function __construct(private readonly object $connection)
    {
    }

    public function entityType(): string
    {
        return 'payroll_period';
    }

    public function synchronize(ApprovalDecision $decision): void
    {
        $rows = $this->connection->run('SELECT id,status,version,active_calculation_run_id FROM hr_payroll_periods WHERE id=? LIMIT 1 FOR UPDATE', $decision->entityId);
        $period = is_array($rows) ? ($rows[0] ?? null) : null;
        if (!is_object($period)) {
            throw new HrConflictException('Periode payroll untuk approval tidak ditemukan.');
        }
        if (!in_array((string) $period->status, ['review', 'approved'], true)) {
            throw new HrConflictException('Periode payroll tidak berada pada status review yang dapat disinkronkan.');
        }

        if ($decision->status === 'approved') {
            $runId = (int) ($period->active_calculation_run_id ?? 0);
            $runRows = $runId > 0 ? ($this->connection->run(
                'SELECT id,period_id,revision_no,status,input_hash,source_hash FROM hr_payroll_calculation_runs WHERE id=? AND period_id=? LIMIT 1 FOR UPDATE',
                $runId,
                $decision->entityId
            ) ?: []) : [];
            $run = $runRows[0] ?? null;
            if (!is_object($run)) {
                throw new HrConflictException('Revisi aktif untuk approval Pimpinan tidak ditemukan. Kembalikan pengajuan lalu hitung ulang.');
            }
            $employees = $this->connection->run(
                'SELECT payroll_id,employee_id,status,input_hash,source_hash FROM hr_payroll_calculation_run_employees WHERE run_id=? ORDER BY employee_id FOR UPDATE',
                $runId
            ) ?: [];
            $latestRunRows = $this->connection->run(
                'SELECT id FROM hr_payroll_calculation_runs WHERE period_id=? ORDER BY revision_no DESC,id DESC LIMIT 1 FOR UPDATE',
                $decision->entityId
            ) ?: [];
            if (!isset($latestRunRows[0]) || (int) ($latestRunRows[0]->id ?? 0) !== $runId) {
                throw new HrConflictException('Revisi yang diminta untuk disetujui bukan lagi percobaan kalkulasi terbaru.');
            }
            $adjustments = $this->connection->run(
                'SELECT * FROM hr_payroll_adjustments WHERE period_id=? ORDER BY id FOR UPDATE',
                $decision->entityId
            ) ?: [];
            foreach ($adjustments as $adjustment) {
                if (!in_array((string) ($adjustment->status ?? ''), ['accepted', 'rejected', 'voided'], true)) {
                    throw new HrConflictException('Approval payroll tidak dapat dilanjutkan saat adjustment masih menunggu keputusan.');
                }
            }
            $bindings = new PayrollApprovalRevisionRepository($this->connection);
            $bindings->assertMatchesCurrentRun(
                $bindings->forRequest($decision->requestId, true),
                $decision->entityId,
                $runId,
                $run,
                $employees,
                $adjustments
            );
        }

        $status = $decision->status === 'approved' ? 'approved' : 'review';
        $this->connection->update('hr_payroll_periods', [
            'status' => $status,
            'version' => (int) $period->version + 1,
        ], ['id' => $decision->entityId]);
        $this->connection->update('hr_payrolls', [
            'status' => $status === 'approved' ? 'approved' : 'draft',
        ], ['period_id' => $decision->entityId]);
    }
}
