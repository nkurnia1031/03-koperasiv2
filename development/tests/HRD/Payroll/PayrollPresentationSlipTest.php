<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\PayrollPresentationService;
use PHPUnit\Framework\TestCase;

final class PayrollPresentationSlipTest extends TestCase
{
    public function testFinalSlipSeparatesEmployeeAndEmployerAmountsAndExplainsTaxAndGrossUp(): void
    {
        $service = new PayrollPresentationService(new PayrollRepository(new \stdClass()));
        $presentation = $service->finalSlipDetails([
            'source' => [
                'input' => [
                    'compensation_items' => [
                        ['component_code' => 'base_salary', 'type' => 'earning', 'treatment' => 'employee_earning', 'taxable' => 1],
                        ['component_code' => 'bpjs_employee', 'type' => 'deduction', 'treatment' => 'employee_deduction', 'taxable' => 0],
                        ['component_code' => 'bpjs_employer', 'type' => 'earning', 'treatment' => 'employer_contribution', 'taxable' => 0],
                        ['component_code' => 'earning_correction', 'type' => 'earning', 'treatment' => 'employee_earning', 'taxable' => 1],
                        ['component_code' => 'legacy_taxable', 'type' => 'earning', 'treatment' => 'employee_earning'],
                    ],
                    'formula_trace' => [[
                        'component_code' => 'base_salary',
                        'component_name' => 'Gaji Pokok',
                        'formula_type' => 'protected_base_salary',
                        'monthly_nominal' => 1000,
                        'quantity' => 100,
                        'target_quantity' => 100,
                        'amount' => 1000,
                    ]],
                ],
            ],
            'details' => [
                [
                    'source' => 'salary_compensation',
                    'description' => 'Gaji Pokok',
                    'amount' => 1000,
                    'metadata' => ['component_code' => 'base_salary', 'component_name' => 'Gaji Pokok', 'taxable' => 1, 'formula_type' => 'protected_base_salary'],
                ],
                [
                    'source' => 'salary_compensation',
                    'description' => 'BPJS karyawan',
                    'amount' => -100,
                    'metadata' => ['component_code' => 'bpjs_employee', 'component_name' => 'BPJS karyawan', 'classification' => 'employee_deduction'],
                ],
                [
                    'source' => 'salary_compensation',
                    'description' => 'BPJS perusahaan',
                    'amount' => 50,
                    'metadata' => ['component_code' => 'bpjs_employer', 'component_name' => 'BPJS perusahaan', 'classification' => 'employer_contribution'],
                ],
                [
                    'source' => 'payroll_adjustment',
                    'description' => 'Koreksi pendapatan',
                    'amount' => -25,
                    'metadata' => ['component_code' => 'earning_correction', 'component_name' => 'Koreksi pendapatan', 'classification' => 'employee_earning', 'taxable' => 1],
                ],
                [
                    'source' => 'salary_compensation',
                    'description' => 'Komponen lama tanpa flag taxable',
                    'amount' => 10,
                    'metadata' => ['component_code' => 'legacy_taxable', 'component_name' => 'Komponen lama', 'classification' => 'employee_earning', 'taxable' => 0],
                ],
                [
                    'source' => 'pph21_ter',
                    'description' => 'PPh21 TER TK0 (2%)',
                    'amount' => -19.7,
                    'metadata' => ['rate_percent' => 2],
                ],
                [
                    'source' => 'payroll_gross_up',
                    'description' => 'Penggantian potongan (gross-up)',
                    'amount' => 100,
                    'metadata' => ['classification' => 'gross_up', 'included_deductions' => [['description' => 'BPJS karyawan']]],
                ],
            ],
        ]);

        self::assertCount(4, $presentation['employee_earnings']);
        self::assertCount(2, $presentation['employee_deductions']);
        self::assertCount(1, $presentation['employer_contributions']);
        self::assertSame(['base_salary', 'pph21_ter', 'payroll_gross_up'], array_column($presentation['formula_trace'], 'component_code'));
        self::assertStringContainsString('Rp 1.000,00 × 100,00 / 100,00 menit', $presentation['formula_trace'][0]['formula_expression']);
        self::assertStringContainsString('Rp 985,00 × 2,00% = Rp 19,70', $presentation['formula_trace'][1]['formula_expression']);
        self::assertStringContainsString('setelah TER', $presentation['formula_trace'][2]['formula_expression']);
    }

    public function testFinalSlipMarksTerBasisUnavailableWhenCapturedDetailConflictsWithTaxableInput(): void
    {
        $service = new PayrollPresentationService(new PayrollRepository(new \stdClass()));
        $presentation = $service->finalSlipDetails([
            'source' => [
                'input' => [
                    'compensation_items' => [[
                        'component_code' => 'mismatched_component',
                        'type' => 'earning',
                        'treatment' => 'employee_earning',
                        'taxable' => 1,
                    ]],
                ],
            ],
            'details' => [
                [
                    'source' => 'salary_compensation',
                    'description' => 'Komponen dengan snapshot tidak konsisten',
                    'amount' => -50,
                    'metadata' => ['component_code' => 'mismatched_component', 'classification' => 'employee_deduction'],
                ],
                [
                    'source' => 'pph21_ter',
                    'description' => 'PPh21 TER',
                    'amount' => -5,
                    'metadata' => ['rate_percent' => 10],
                ],
            ],
        ]);

        $taxTrace = array_values(array_filter(
            $presentation['formula_trace'],
            static fn (array $trace): bool => ($trace['component_code'] ?? '') === 'pph21_ter'
        ))[0];
        self::assertSame('basis_unavailable', $taxTrace['source_summary']['status']);
        self::assertStringContainsString('Basis TER tidak tersedia', $taxTrace['formula_expression']);
        self::assertSame(5.0, $taxTrace['amount']);
    }
}
