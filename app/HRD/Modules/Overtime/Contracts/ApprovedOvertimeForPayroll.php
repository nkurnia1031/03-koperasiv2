<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Contracts;

final class ApprovedOvertimeForPayroll
{
    public function __construct(
        public readonly int $id,
        public readonly string $requestNumber,
        public readonly int $employeeId,
        public readonly string $workDate,
        public readonly int $eligibleMinutes,
        public readonly float $amount
    ) {}

    public static function fromDatabaseRow(object $row): self
    {
        return new self(
            (int) $row->id,
            (string) $row->request_number,
            (int) $row->employee_id,
            (string) $row->work_date,
            (int) $row->eligible_minutes,
            (float) $row->amount
        );
    }
}
