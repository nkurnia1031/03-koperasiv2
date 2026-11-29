<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Contracts;

interface PayrollReleaseGate
{
    public function assertActive(): void;

    public function assertActiveForUpdate(): void;
}
