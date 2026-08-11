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

    public function testDynamicBpjsAndShortageAreItemized(): void
    {
        $result = (new PayrollCalculator())->calculate(
            ['base_salary' => 1730000, 'fixed_allowance' => 0, 'other_allowance' => 0, 'attendance_minutes' => 10260],
            ['bpjs' => ['enabled' => true, 'health_wage_cap' => 12000000, 'health_employee_rate' => 1, 'jht_employee_rate' => 2, 'jp_employee_rate' => 1], 'shortage_deduction' => ['enabled' => true, 'target_minutes' => 10380, 'hourly_divisor' => 173]]
        );
        self::assertSame(89200.0, $result['deductions']);
        self::assertCount(5, $result['details']);
    }
}
