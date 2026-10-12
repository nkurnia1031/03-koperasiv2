<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

interface PayrollQuantitySourceProvider
{
    public function code(): string;

    public function resolve(PayrollQuantitySourceContext $context): PayrollQuantitySourceResult;
}
