<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecisionHandler;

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
        $rows = $this->connection->run('SELECT id,status,version FROM hr_payroll_periods WHERE id=? LIMIT 1 FOR UPDATE', $decision->entityId);
        $period = is_array($rows) ? ($rows[0] ?? null) : null;
        if (!is_object($period)) {
            throw new HrConflictException('Periode payroll untuk approval tidak ditemukan.');
        }
        if (!in_array((string) $period->status, ['review', 'approved'], true)) {
            throw new HrConflictException('Periode payroll tidak berada pada status review yang dapat disinkronkan.');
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
