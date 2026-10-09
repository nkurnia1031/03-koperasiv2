<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\PayrollCalculator;
use app\HRD\Modules\Payroll\Services\Pph21TerCalculator;
use app\HRD\Modules\Payroll\Tax\Contracts\TaxBracketProvider;
use PHPUnit\Framework\TestCase;

final class PayrollCalculatorTest extends TestCase
{
    public function testDraftCalculationUsesOnlyComponentAssignments(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [
                $this->item('base_salary', 'Gaji Pokok', 'base_salary', 5000000),
                $this->item('fixed_allowance', 'Tunjangan Tetap', 'other', 500000),
                $this->item('other_allowance', 'Tunjangan Lain', 'other', 250000),
            ],
        ], ['manual_deductions' => [['description' => 'Potongan simulasi', 'amount' => 125000]]]);

        self::assertSame(5750000.0, $result['gross']);
        self::assertSame(125000.0, $result['deductions']);
        self::assertSame(5625000.0, $result['net']);
        self::assertCount(4, $result['details']);
    }

    public function testLegacySalaryFieldsAreIgnoredWithoutComponentAssignments(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'base_salary' => 5000000,
            'fixed_allowance' => 500000,
            'other_allowance' => 250000,
        ], []);

        self::assertSame(0.0, $result['gross']);
        self::assertSame(0.0, $result['deductions']);
        self::assertSame(0.0, $result['net']);
    }

    public function testNegativeComponentAmountCannotReduceGross(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [$this->item('base_salary', 'Gaji Pokok', 'base_salary', -1)],
        ], []);

        self::assertSame(0.0, $result['gross']);
        self::assertSame(0.0, $result['net']);
    }

    public function testBaseSalaryUses160HourRateAndCapsAtMonthlyAmount(): void
    {
        $input = [
            'compensation_items' => [$this->item('base_salary', 'Gaji Pokok', 'base_salary', 5000000)],
            'paid_minutes' => 4800,
            'paid_minutes_target' => 9600,
        ];
        $result = (new PayrollCalculator())->calculate($input, []);

        self::assertSame(2500000.0, $result['gross']);
        self::assertSame(31250.0, $result['details'][0]['metadata']['rate']);
        self::assertSame(80.0, $result['details'][0]['metadata']['quantity']);

        $input['paid_minutes'] = 12000;
        $full = (new PayrollCalculator())->calculate($input, []);

        self::assertSame(5000000.0, $full['gross']);
    }

    public function testHourlyOvertimeRateIsNotCountedAsRegularGross(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [
                $this->item('base_salary', 'Gaji Pokok', 'base_salary', 1600000),
                ['component_code' => 'overtime_rate', 'component_name' => 'Upah Lembur per Jam', 'category' => 'overtime', 'type' => 'earning', 'amount' => 50000, 'calculation_basis' => 'hourly', 'treatment' => 'employee_earning'],
            ],
            'paid_minutes' => 9600,
            'paid_minutes_target' => 9600,
        ], []);

        self::assertSame(1600000.0, $result['gross']);
        self::assertNotContains('overtime_rate', array_column($result['details'], 'source'));
    }

    public function testNegativeDraftIsMarkedAndCannotBeFinalized(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [$this->item('base_salary', 'Gaji Pokok', 'base_salary', 100000)],
        ], ['manual_deductions' => [['description' => 'Koreksi', 'amount' => 150000]]]);

        self::assertSame(-50000.0, $result['net']);
        self::assertFalse($result['can_finalize']);
        self::assertNotEmpty($result['warnings']);
    }

    public function testDynamicBpjsAndShortageAreItemized(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [$this->item('base_salary', 'Gaji Pokok', 'base_salary', 1730000)],
            'attendance_minutes' => 10260,
        ], [
            'bpjs' => ['enabled' => true, 'health_wage_cap' => 12000000, 'health_employee_rate' => 1, 'jht_employee_rate' => 2, 'jp_employee_rate' => 1],
            'shortage_deduction' => ['enabled' => true, 'target_minutes' => 10380, 'hourly_divisor' => 173],
        ]);

        self::assertSame(89200.0, $result['deductions']);
        self::assertSame(69200.0, $result['gross_up']);
        self::assertSame(1799200.0, $result['gross']);
        self::assertSame(1710000.0, $result['net']);
        self::assertCount(6, $result['details']);
    }

    public function testMarkedEmployeeDeductionAndAutomaticTaxAreAddedBackAsOneGrossUpIncome(): void
    {
        $tax = new Pph21TerCalculator(new class implements TaxBracketProvider {
            public function effective(string $status, float $gross, string $date): ?object
            {
                return (object) [
                    'id' => 17,
                    'rate_percent' => 10,
                    'gross_min' => 0,
                    'gross_max' => null,
                    'effective_from' => '2026-01-01',
                    'effective_until' => null,
                ];
            }
        });

        $result = (new PayrollCalculator($tax))->calculate([
            'compensation_items' => [
                $this->item('base_salary', 'Gaji Pokok', 'base_salary', 1000000),
                array_merge($this->item('bpjs_employee', 'BPJS Karyawan', 'bpjs', 50000), [
                    'type' => 'deduction',
                    'treatment' => 'employee_deduction',
                    'include_in_gross_up' => 1,
                ]),
                array_merge($this->item('loan', 'Angsuran', 'other', 25000), [
                    'type' => 'deduction',
                    'treatment' => 'employee_deduction',
                ]),
            ],
            'ptkp_status' => 'TK/0',
            'payroll_date' => '2026-10-01',
        ], ['pph21' => ['enabled' => true, 'method' => 'ter_monthly']]);

        self::assertSame(1150000.0, $result['gross']);
        self::assertSame(175000.0, $result['deductions']);
        self::assertSame(975000.0, $result['net']);
        self::assertSame(150000.0, $result['gross_up']);
        self::assertSame('payroll_gross_up', $result['details'][count($result['details']) - 1]['source']);
        self::assertSame(2, count($result['details'][count($result['details']) - 1]['metadata']['included_deductions']));
    }

    /** @return array<string,mixed> */
    private function item(string $code, string $name, string $category, float|int $amount): array
    {
        return [
            'component_code' => $code,
            'component_name' => $name,
            'category' => $category,
            'type' => 'earning',
            'amount' => $amount,
            'calculation_basis' => 'monthly',
            'treatment' => 'employee_earning',
        ];
    }
}
