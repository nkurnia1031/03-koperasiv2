<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Services;

use app\HRD\Modules\Overtime\Contracts\ApprovedOvertimeForPayroll;
use app\HRD\Modules\Overtime\Contracts\OvertimePayrollSync;

final class OvertimePayrollSyncService implements OvertimePayrollSync
{
    public function __construct(private readonly object $connection) {}

    public function getApprovedForMonth(string $yearMonth): array
    {
        $rows = $this->connection->run(
            "SELECT r.id, r.request_number, r.employee_id, r.work_date, c.eligible_minutes, c.amount
             FROM hr_overtime_requests r
             JOIN hr_overtime_calculations c ON c.overtime_id = r.id
             WHERE r.work_date LIKE ? AND r.status = 'approved'",
            $yearMonth . '%'
        );

        $result = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) $row = (object) $row;
                $result[] = ApprovedOvertimeForPayroll::fromDatabaseRow($row);
            }
        }
        return $result;
    }

    public function getApprovedForPeriod(string $from, string $to, string $cutoff): array
    {
        $rows = $this->connection->run(
            "SELECT r.id, r.request_number, r.employee_id, r.work_date, c.eligible_minutes, c.amount
             FROM hr_overtime_requests r
             JOIN hr_overtime_calculations c ON c.overtime_id = r.id
             WHERE r.work_date BETWEEN ? AND ? AND r.status = 'approved'
               AND COALESCE(r.approved_at, r.submitted_at) <= ?",
            $from,
            $to,
            $cutoff . ' 23:59:59'
        );

        $result = [];
        foreach ($rows ?: [] as $row) {
            $result[] = ApprovedOvertimeForPayroll::fromDatabaseRow(is_array($row) ? (object) $row : $row);
        }
        return $result;
    }

    public function lockForPayroll(array $overtimeIds): void
    {
        if (empty($overtimeIds)) return;

        $placeholders = implode(',', array_fill(0, count($overtimeIds), '?'));

        $this->connection->run(
            "UPDATE hr_overtime_requests SET status = 'payroll_locked' WHERE id IN ($placeholders) AND status = 'approved'",
            ...$overtimeIds
        );
    }
}
