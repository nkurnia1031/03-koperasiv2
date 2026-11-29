<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Tax\Contracts;

interface TaxBracketProvider
{
    public function effective(string $status, float $gross, string $date): ?object;

    public function approvedVersionForDate(string $date): ?object;
}
