<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\PayrollCalculator;
use PHPUnit\Framework\TestCase;

final class PayrollCalculatorTest extends TestCase
{
    public function testDraftCalculationHasTraceableGrossDeductionAndNet(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'base_salary' => 5000000,
            'fixed_allowance' => 500000,
            'other_allowance' => 250000,
        ], ['manual_deductions' => [['description' => 'Potongan simulasi', 'amount' => 125000]]]);
        self::assertSame(5750000.0, $result['gross']);
        self::assertSame(125000.0, $result['deductions']);
        self::assertSame(5625000.0, $result['net']);
        self::assertCount(4, $result['details']);
    }

    public function testNegativeSalaryInputsCannotReduceGross(): void
    {
        $result = (new PayrollCalculator())->calculate(['base_salary' => -1], []);
        self::assertSame(0.0, $result['gross']);
        self::assertSame(0.0, $result['net']);
    }
}
