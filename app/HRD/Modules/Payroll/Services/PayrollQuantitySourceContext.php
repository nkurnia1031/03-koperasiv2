<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

final class PayrollQuantitySourceContext
{
    public function __construct(
        public readonly int $employeeId,
        public readonly string $periodStart,
        public readonly string $periodEnd,
        public readonly string $cutoff
    ) {
    }
}
