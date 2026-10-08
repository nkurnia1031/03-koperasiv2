<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Contracts;

interface OvertimePayrollSync
{
    /**
     * Get approved overtimes eligible for payroll for a specific month.
     * @return ApprovedOvertimeForPayroll[]
     */
    public function getApprovedForMonth(string $yearMonth): array;

    /**
     * Get approved overtime in a payroll work period that was approved by cutoff.
     * @return ApprovedOvertimeForPayroll[]
     */
    public function getApprovedForPeriod(string $from, string $to, string $cutoff): array;

    /**
     * Mark specific overtime requests as payroll_locked.
     */
    public function lockForPayroll(array $overtimeIds): void;
}
