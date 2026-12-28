<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\PayrollCalculator;
use app\HRD\Modules\Payroll\Services\Pph21TerCalculator;
use app\HRD\Modules\Payroll\Components\SalaryComponentFormulaCatalog;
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

    public function testTaxRuleMetadataIsCapturedForEachCalculationRevision(): void
    {
        $provider = new class implements TaxBracketProvider {
            public int $versionId = 20;
            public string $versionLabel = 'PPH21-R1';
            public float $rate = 0.0;

            public function effective(string $status, float $gross, string $date): ?object
            {
                return (object) [
                    'id' => $this->versionId + 100,
                    'tax_rule_version_id' => $this->versionId,
                    'ptkp_status' => $status,
                    'gross_min' => 0,
                    'gross_max' => null,
                    'rate_percent' => $this->rate,
                    'effective_from' => '2026-01-01',
                    'effective_until' => null,
                    'version_effective_from' => '2026-01-01',
                    'source_reference' => 'https://example.test/' . $this->versionLabel,
                    'source_version' => $this->versionLabel,
                    'approved_by' => 41,
                    'approved_at' => '2025-12-20 10:00:00',
                ];
            }
            public function approvedVersionForDate(string $date): ?object { return null; }
        };
        $calculator = new PayrollCalculator(new Pph21TerCalculator($provider));
        $input = [
            'compensation_items' => [$this->item('base_salary', 'Gaji Pokok', 'base_salary', 5000000)],
            'ptkp_status' => 'TK/0',
            'payroll_date' => '2026-02-01',
        ];
        $policy = ['pph21' => ['enabled' => true, 'method' => 'ter_monthly']];

        $firstRevision = $calculator->calculate($input, $policy);
        $provider->versionId = 21;
        $provider->versionLabel = 'PPH21-R2';
        $provider->rate = 1.0;
        $secondRevision = $calculator->calculate($input, $policy);

        $firstTax = array_values(array_filter($firstRevision['details'], static fn (array $detail): bool => ($detail['source'] ?? '') === 'pph21_ter'))[0];
        $secondTax = array_values(array_filter($secondRevision['details'], static fn (array $detail): bool => ($detail['source'] ?? '') === 'pph21_ter'))[0];
        self::assertSame(0.0, $firstTax['amount']);
        self::assertSame('PPH21-R1', $firstTax['metadata']['source_version']);
        self::assertSame(20, $firstTax['metadata']['tax_rule_version_id']);
        self::assertSame('PPH21-R2', $secondTax['metadata']['source_version']);
        self::assertSame(21, $secondTax['metadata']['tax_rule_version_id']);
        self::assertSame('PPH21-R1', $firstTax['metadata']['source_version']);
    }

    public function testExplicitNonTaxableStatusStillSnapshotsApprovedRuleVersion(): void
    {
        $provider = new class implements TaxBracketProvider {
            public function effective(string $status, float $gross, string $date): ?object { return null; }
            public function approvedVersionForDate(string $date): ?object
            {
                return (object) [
                    'tax_rule_version_id' => 22,
                    'source_reference' => 'https://jdih.kemenkeu.go.id/pph21',
                    'source_version' => 'PPH21-R2',
                    'approved_by' => 41,
                    'approved_at' => '2026-01-20 10:00:00',
                    'version_effective_from' => '2026-02-01',
                ];
            }
        };

        $result = (new PayrollCalculator(new Pph21TerCalculator($provider)))->calculate([
            'compensation_items' => [$this->item('base_salary', 'Gaji Pokok', 'base_salary', 5000000)],
            'ptkp_status' => '0',
            'payroll_date' => '2026-03-01',
        ], ['pph21' => ['enabled' => true, 'method' => 'ter_monthly']]);

        $taxTrace = array_values(array_filter($result['details'], static fn (array $detail): bool => ($detail['source'] ?? '') === 'pph21_ter'))[0];
        self::assertSame(0.0, $result['tax']['amount']);
        self::assertNull($taxTrace['metadata']['tax_bracket_id']);
        self::assertSame(22, $taxTrace['metadata']['tax_rule_version_id']);
        self::assertSame('PPH21-R2', $taxTrace['metadata']['source_version']);
    }

    public function testBaseSalaryUsesPaidMinutesAndCapsAtMonthlyAmount(): void
    {
        $input = [
            'compensation_items' => [$this->item('base_salary', 'Gaji Pokok', 'base_salary', 5000000)],
            'paid_minutes' => 4800,
            'paid_minutes_target' => 9600,
        ];
        $result = (new PayrollCalculator())->calculate($input, []);

        self::assertSame(2500000.0, $result['gross']);
        self::assertSame(5000000.0, $result['details'][0]['metadata']['rate']);
        self::assertSame(4800, $result['details'][0]['metadata']['quantity']);
        self::assertSame('minute', $result['details'][0]['metadata']['unit']);
        self::assertSame(9600, $result['details'][0]['metadata']['target_quantity']);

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

    public function testEvaluatesProtectedAndDynamicFormulaLinesWithTrace(): void
    {
        $items = [
            array_merge($this->formulaItem('base_salary', 'Gaji Pokok', 'base_salary', 2000000, 'protected_base_salary'), [
                'component_version_no' => 7,
                'component_effective_from' => '2026-08-01',
                'effective_from' => '2026-08-01',
                'effective_until' => null,
            ]),
            array_merge($this->formulaItem('position_allowance', 'Tunjangan Jabatan', 'position_allowance', 10, 'protected_position_allowance'), ['base_component_code' => 'base_salary']),
            array_merge($this->formulaItem('attendance_allowance', 'Tunjangan Kehadiran', 'attendance_allowance', 1000, 'protected_attendance_allowance'), ['quantity_source_code' => 'validated_attendance_days']),
            array_merge($this->formulaItem('overtime_rate', 'Tarif Lembur', 'overtime', 50000, 'protected_overtime_rate'), ['quantity_source_code' => 'approved_overtime_hours_previous_month']),
            array_merge($this->formulaItem('hourly_bonus', 'Tambahan Jam', 'other', 2000, 'hourly_rate'), ['quantity_source_code' => 'validated_extra_hours']),
            array_merge($this->formulaItem('daily_bonus', 'Tambahan Harian', 'other', 5000, 'daily_rate'), ['quantity_source_code' => 'validated_work_days']),
            array_merge($this->formulaItem('shift_allowance', 'Tunjangan Shift', 'other', 5, 'percentage'), ['base_component_code' => 'base_salary']),
            $this->formulaItem('monthly_allowance', 'Tunjangan Bulanan', 'other', 15000, 'fixed_monthly'),
            array_merge($this->formulaItem('employer_health', 'Iuran Perusahaan', 'bpjs', 4000, 'fixed_monthly'), ['treatment' => 'employer_contribution']),
        ];
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => $items,
            'paid_minutes' => 9600,
            'paid_minutes_target' => 9600,
            'quantity_sources' => [
                'paid_minutes' => $this->quantitySource('minute', 9600, [501]),
                'validated_attendance_days' => $this->quantitySource('day', 20, [601, 602]),
                'approved_overtime_hours_previous_month' => $this->quantitySource('hour', 10, [701, 702], ['start' => '2026-08-01', 'end' => '2026-08-31']),
                'validated_extra_hours' => $this->quantitySource('hour', 3.5, [801]),
                'validated_work_days' => $this->quantitySource('day', 2, [901]),
            ],
        ], []);

        self::assertSame(2852000.0, $result['gross']);
        self::assertSame(4000.0, $result['employer_contributions']);
        self::assertSame([], $result['blockers']);
        $formulaCatalog = SalaryComponentFormulaCatalog::all();
        self::assertSame($formulaCatalog['protected_base_salary']['formula_expression'], $result['formula_trace'][0]['formula']);
        self::assertSame($formulaCatalog['protected_base_salary']['basis_kind'], $result['formula_trace'][0]['basis']);
        self::assertSame(7, $result['formula_trace'][0]['component_version_no']);
        self::assertSame('2026-08-01', $result['formula_trace'][0]['component_effective_from']);
        self::assertSame('2026-08-01', $result['formula_trace'][0]['assignment_effective_from']);
        self::assertNull($result['formula_trace'][0]['assignment_effective_until']);
        self::assertSame($formulaCatalog['protected_position_allowance']['formula_expression'], $result['formula_trace'][1]['formula']);
        self::assertSame('component:base_salary', $result['formula_trace'][1]['basis']);
        self::assertSame('10.00%', $result['formula_trace'][1]['rate_label']);
        self::assertSame(200000.0, $result['formula_trace'][1]['amount']);
        self::assertSame(20.0, $result['formula_trace'][2]['quantity']);
        self::assertSame(7000.0, $result['formula_trace'][4]['amount']);
        self::assertSame('2026-08-01', $result['formula_trace'][3]['source_period']['start']);
    }

    public function testPositionPercentageUsesProratedBaseSalaryForThePayrollPeriod(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [
                $this->formulaItem('base_salary', 'Gaji Pokok', 'base_salary', 2000000, 'protected_base_salary'),
                array_merge($this->formulaItem('position_allowance', 'Tunjangan Jabatan', 'position_allowance', 20, 'protected_position_allowance'), ['base_component_code' => 'base_salary']),
            ],
            'paid_minutes' => 4800,
            'paid_minutes_target' => 9600,
            'quantity_sources' => ['paid_minutes' => $this->quantitySource('minute', 4800, [501])],
        ], []);

        self::assertSame(1200000.0, $result['gross']);
        self::assertSame(1000000.0, $result['formula_trace'][1]['base_amount']);
        self::assertSame(200000.0, $result['formula_trace'][1]['amount']);
    }

    public function testFormulaAmountsAndTotalsKeepTwoDecimalPrecision(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [
                $this->formulaItem('base_salary', 'Gaji Pokok', 'base_salary', 1000, 'protected_base_salary'),
                array_merge($this->formulaItem('shift_allowance', 'Tunjangan Shift', 'other', 12.345, 'percentage'), ['base_component_code' => 'base_salary']),
                array_merge($this->formulaItem('hourly_allowance', 'Tunjangan Jam', 'other', 100.333, 'hourly_rate'), ['quantity_source_code' => 'validated_extra_hours']),
            ],
            'quantity_sources' => [
                'validated_extra_hours' => $this->quantitySource('hour', 2.5, [801]),
            ],
        ], []);

        self::assertSame(1374.28, $result['gross']);
        self::assertSame(123.45, $result['formula_trace'][1]['amount']);
        self::assertSame(250.83, $result['formula_trace'][2]['amount']);
    }

    public function testInvalidOrUnconfirmedZeroQuantityBlocksComponentCalculation(): void
    {
        $item = array_merge($this->formulaItem('meal_rate', 'Tunjangan Makan', 'other', 10000, 'daily_rate'), [
            'quantity_source_code' => 'validated_meal_days',
        ]);
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [$item],
            'quantity_sources' => [
                'validated_meal_days' => array_merge($this->quantitySource('hour', 0, []), ['status' => 'valid']),
            ],
        ], []);

        self::assertSame(0.0, $result['gross']);
        self::assertNotEmpty($result['blockers']);
        self::assertSame('unit_mismatch', $result['blockers'][0]['code']);

        $zeroSource = $this->quantitySource('day', 0, []);
        $zero = (new PayrollCalculator())->calculate([
            'compensation_items' => [$item],
            'quantity_sources' => ['validated_meal_days' => $zeroSource],
        ], []);
        self::assertSame('zero_quantity_confirmation_required', $zero['blockers'][0]['code']);

        $confirmed = (new PayrollCalculator())->calculate([
            'compensation_items' => [$item],
            'quantity_sources' => ['validated_meal_days' => $zeroSource],
            'zero_quantity_confirmations' => ['meal_rate' => [
                'confirmed_by' => 88,
                'confirmed_at' => '2026-10-01 09:00:00',
                'source_hash' => $zeroSource['source_hash'],
            ]],
        ], []);
        self::assertSame([], $confirmed['blockers']);
        self::assertSame(0.0, $confirmed['gross']);
        self::assertSame(88, $confirmed['formula_trace'][0]['zero_confirmation']['confirmed_by']);
    }

    public function testPercentageDependencyCycleBlocksCalculation(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [
                array_merge($this->formulaItem('allowance_a', 'Allowance A', 'other', 10, 'percentage'), ['base_component_code' => 'allowance_b']),
                array_merge($this->formulaItem('allowance_b', 'Allowance B', 'other', 5, 'percentage'), ['base_component_code' => 'allowance_a']),
            ],
        ], []);

        self::assertSame(0.0, $result['gross']);
        self::assertSame('formula_dependency_cycle', $result['blockers'][0]['code']);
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

    public function testBpjsPolicyRatesDoNotCreateAutomaticDeductions(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [$this->item('base_salary', 'Gaji Pokok', 'base_salary', 1000000)],
            'assigned_contribution_categories' => ['bpjs' => false, 'jamsostek' => false],
        ], [
            'bpjs' => ['enabled' => true, 'health_wage_cap' => 12000000, 'health_employee_rate' => 4, 'jht_employee_rate' => 3, 'jp_employee_rate' => 2],
        ]);

        self::assertSame(0.0, $result['deductions']);
        self::assertSame(0.0, $result['gross_up']);
        self::assertSame(1000000.0, $result['net']);
        self::assertSame([], array_values(array_filter(
            $result['details'],
            static fn (array $detail): bool => str_starts_with((string) ($detail['source'] ?? ''), 'bpjs_')
        )));
    }

    public function testBpjsPolicyRatesAreIgnoredWhileShortageRemainsItemized(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [$this->item('base_salary', 'Gaji Pokok', 'base_salary', 1730000)],
            'attendance_minutes' => 10260,
        ], [
            'bpjs' => ['enabled' => true, 'health_wage_cap' => 12000000, 'health_employee_rate' => 1, 'jht_employee_rate' => 2, 'jp_employee_rate' => 1],
            'shortage_deduction' => ['enabled' => true, 'target_minutes' => 10380, 'hourly_divisor' => 173],
        ]);

        self::assertSame(20000.0, $result['deductions']);
        self::assertSame(0.0, $result['gross_up']);
        self::assertSame(1730000.0, $result['gross']);
        self::assertSame(1710000.0, $result['net']);
        self::assertCount(2, $result['details']);
        self::assertSame(['attendance_shortage'], array_values(array_map(
            static fn (array $detail): string => (string) $detail['source'],
            array_filter($result['details'], static fn (array $detail): bool => ($detail['source'] ?? '') !== 'salary_compensation')
        )));
    }

    public function testManualBpjsAssignmentsDriveEmployeeAndEmployerAmounts(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [
                $this->item('base_salary', 'Gaji Pokok', 'base_salary', 1730000),
                array_merge($this->item('bpjs_employee', 'BPJS Karyawan', 'bpjs', 50000), [
                    'type' => 'deduction',
                    'treatment' => 'employee_deduction',
                    'source_type' => 'salary_component_assignment',
                    'component_id' => 42,
                    'formula_type' => 'fixed_monthly',
                ]),
                array_merge($this->item('bpjs_employer', 'BPJS Perusahaan', 'bpjs', 40000), [
                    'treatment' => 'employer_contribution',
                    'source_type' => 'salary_component_assignment',
                    'component_id' => 43,
                    'formula_type' => 'fixed_monthly',
                ]),
            ],
            'assigned_contribution_categories' => ['bpjs' => true, 'jamsostek' => false],
        ], [
            'bpjs' => ['enabled' => true, 'health_wage_cap' => 12000000, 'health_employee_rate' => 4, 'jht_employee_rate' => 3, 'jp_employee_rate' => 2],
        ]);

        self::assertSame(1730000.0, $result['gross']);
        self::assertSame(50000.0, $result['deductions']);
        self::assertSame(1680000.0, $result['net']);
        self::assertSame(40000.0, $result['employer_contributions']);
        self::assertSame(['base_salary', 'bpjs_employee', 'bpjs_employer'], array_column($result['formula_trace'], 'component_code'));
    }

    public function testGrossUpIncludesOnlyFlaggedDeductionAndDoesNotRecalculateTer(): void
    {
        $provider = new class implements TaxBracketProvider {
            /** @var list<float> */
            public array $grossValues = [];

            public function effective(string $status, float $gross, string $date): ?object
            {
                $this->grossValues[] = $gross;
                return (object) [
                    'id' => 17,
                    'rate_percent' => 10,
                    'gross_min' => 0,
                    'gross_max' => null,
                    'effective_from' => '2026-01-01',
                    'effective_until' => null,
                ];
            }
            public function approvedVersionForDate(string $date): ?object { return null; }
        };
        $tax = new Pph21TerCalculator($provider);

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

        self::assertSame(1050000.0, $result['gross']);
        self::assertSame(175000.0, $result['deductions']);
        self::assertSame(875000.0, $result['net']);
        self::assertSame(50000.0, $result['gross_up']);
        self::assertSame(100000.0, $result['tax']['amount']);
        self::assertSame([1000000.0], $provider->grossValues);
        self::assertSame('payroll_gross_up', $result['details'][count($result['details']) - 1]['source']);
        self::assertSame(1, count($result['details'][count($result['details']) - 1]['metadata']['included_deductions']));
        self::assertSame('salary_compensation', $result['details'][count($result['details']) - 1]['metadata']['included_deductions'][0]['source']);
        $terTraces = array_values(array_filter($result['formula_trace'], static fn (array $trace): bool => ($trace['component_code'] ?? '') === 'pph21_ter'));
        self::assertCount(1, $terTraces);
        self::assertSame('calculated', $terTraces[0]['source_status']);
        self::assertSame(10.0, $terTraces[0]['rate']);
        self::assertSame(10.0, $terTraces[0]['source_summary']['rate_percent']);
        self::assertStringContainsString('Rp 1.000.000,00 × 10,00% = Rp 100.000,00', $terTraces[0]['formula']);
    }

    public function testNonTaxableOnePeriodEarningDoesNotIncreaseTerTaxBase(): void
    {
        $provider = new class implements TaxBracketProvider {
            /** @var list<float> */
            public array $grossValues = [];

            public function effective(string $status, float $gross, string $date): ?object
            {
                $this->grossValues[] = $gross;
                return (object) [
                    'id' => 18,
                    'rate_percent' => 10,
                    'gross_min' => 0,
                    'gross_max' => null,
                    'effective_from' => '2026-01-01',
                    'effective_until' => null,
                ];
            }
            public function approvedVersionForDate(string $date): ?object { return null; }
        };
        $calculator = new PayrollCalculator(new Pph21TerCalculator($provider));

        $result = $calculator->calculate([
            'compensation_items' => [
                array_merge($this->item('base_salary', 'Gaji Pokok', 'base_salary', 1000000), ['taxable' => 1]),
                array_merge($this->item('reimbursement', 'Penggantian Biaya', 'other', 100000), ['taxable' => 0]),
            ],
            'ptkp_status' => 'TK/0',
            'payroll_date' => '2026-10-01',
        ], ['pph21' => ['enabled' => true, 'method' => 'ter_monthly']]);

        self::assertSame(1100000.0, $result['gross']);
        self::assertSame(100000.0, $result['tax']['amount']);
        self::assertSame(1000000.0, $provider->grossValues[0]);
        self::assertSame(100000.0, $result['deductions']);
        self::assertSame(1000000.0, $result['net']);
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

    /** @return array<string,mixed> */
    private function formulaItem(string $code, string $name, string $category, float|int $amount, string $formula): array
    {
        return array_merge($this->item($code, $name, $category, $amount), ['formula_type' => $formula]);
    }

    /** @return array<string,mixed> */
    private function quantitySource(string $unit, float|int $quantity, array $ids, ?array $sourcePeriod = null): array
    {
        return [
            'status' => 'valid',
            'unit' => $unit,
            'quantity' => (float) $quantity,
            'source_period' => $sourcePeriod ?? ['start' => '2026-09-01', 'end' => '2026-09-30'],
            'source_ids' => $ids,
            'cutoff' => '2026-09-30 23:59:59',
            'validated_at' => '2026-09-30 20:00:00',
            'source_hash' => hash('sha256', json_encode([$unit, $quantity, $ids], JSON_UNESCAPED_UNICODE) ?: ''),
        ];
    }
}
