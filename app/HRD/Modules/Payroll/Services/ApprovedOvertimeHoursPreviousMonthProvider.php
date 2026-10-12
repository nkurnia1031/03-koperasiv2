<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use DateTimeImmutable;

final class ApprovedOvertimeHoursPreviousMonthProvider implements PayrollQuantitySourceProvider
{
    public function __construct(private readonly object $connection)
    {
    }

    public function code(): string
    {
        return 'approved_overtime_hours_previous_month';
    }

    public function resolve(PayrollQuantitySourceContext $context): PayrollQuantitySourceResult
    {
        $sourceMonth = (new DateTimeImmutable($context->periodStart))->modify('first day of previous month');
        $sourceStart = $sourceMonth->format('Y-m-d');
        $sourceEnd = $sourceMonth->modify('last day of this month')->format('Y-m-d');
        $cutoff = strlen(trim($context->cutoff)) === 10
            ? $context->cutoff . ' 23:59:59'
            : (new DateTimeImmutable($context->cutoff))->format('Y-m-d H:i:s');
        $rows = $this->connection->run(
            "SELECT r.id,r.work_date,r.approved_at,c.eligible_minutes
             FROM hr_overtime_requests r
             JOIN hr_overtime_calculations c ON c.overtime_id=r.id
             WHERE r.employee_id=? AND r.work_date BETWEEN ? AND ?
               AND r.status='approved' AND r.approved_at IS NOT NULL AND r.approved_at<=?
             ORDER BY r.work_date,r.id",
            $context->employeeId,
            $sourceStart,
            $sourceEnd,
            $cutoff
        ) ?: [];

        $minutes = 0;
        $ids = [];
        $sourceRows = [];
        $approvedAt = null;
        foreach ($rows as $row) {
            $minutes += max(0, (int) ($row->eligible_minutes ?? 0));
            $id = (int) ($row->id ?? 0);
            $ids[] = $id;
            $timestamp = (string) ($row->approved_at ?? '');
            $sourceRows[] = [
                'id' => $id,
                'work_date' => (string) ($row->work_date ?? ''),
                'eligible_minutes' => (int) ($row->eligible_minutes ?? 0),
                'approved_at' => $timestamp !== '' ? $timestamp : null,
            ];
            if ($timestamp !== '' && ($approvedAt === null || $timestamp > $approvedAt)) {
                $approvedAt = $timestamp;
            }
        }

        return PayrollQuantitySourceResult::valid(
            unit: 'hour',
            quantity: round($minutes / 60, 2),
            sourcePeriod: ['start' => $sourceStart, 'end' => $sourceEnd],
            sourceIds: array_values(array_unique($ids)),
            cutoff: $cutoff,
            approvedAt: $approvedAt,
            sourceMetadata: ['rows' => $sourceRows]
        );
    }
}
