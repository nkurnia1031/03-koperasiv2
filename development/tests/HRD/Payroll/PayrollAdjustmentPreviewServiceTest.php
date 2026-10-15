<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\PayrollAdjustmentPreviewService;
use PHPUnit\Framework\TestCase;

final class PayrollAdjustmentPreviewServiceTest extends TestCase
{
    public function testPreviewUsesAcceptedLedgerOnlyAndShowsBeforeAfter(): void
    {
        $result = (new PayrollAdjustmentPreviewService())->preview($this->input(), [], [
            (object) ['id' => 10, 'status' => 'accepted', 'adjustment_type' => 'paid_minutes_delta', 'minutes_delta' => 60, 'amount' => '0.00', 'direction' => 'earning'],
            (object) ['id' => 11, 'status' => 'accepted', 'adjustment_type' => 'bonus', 'amount' => '100000.00', 'direction' => 'earning', 'component_code' => 'bonus', 'taxable' => 1],
            (object) ['id' => 12, 'status' => 'accepted', 'adjustment_type' => 'deduction', 'amount' => '-50000.00', 'direction' => 'deduction', 'component_code' => 'correction', 'taxable' => 0],
            (object) ['id' => 13, 'status' => 'proposed', 'adjustment_type' => 'bonus', 'amount' => '999999.00', 'direction' => 'earning'],
        ]);

        self::assertSame(2_500_000.0, $result['draft']['gross']);
        self::assertSame(2_631_250.0, $result['adjusted']['gross']);
        self::assertSame(50_000.0, $result['adjusted']['deductions']);
        self::assertSame(2_581_250.0, $result['adjusted']['net']);
        self::assertSame(['before' => 4800, 'after' => 4860, 'delta' => 60], $result['before_after']['paid_minutes']);
        self::assertSame(3, $result['accepted_count']);
        self::assertSame(131_250.0, $result['before_after']['gross']['delta']);
        self::assertTrue($result['adjusted']['can_finalize']);
    }

    public function testPositiveMinutesAreCappedAndNegativeNetBlocksFinalization(): void
    {
        $input = $this->input();
        $input['paid_minutes'] = 9580;
        $result = (new PayrollAdjustmentPreviewService())->preview($input, [
            'manual_deductions' => [['description' => 'Potongan test', 'amount' => 6_000_000]],
        ], [
            (object) ['id' => 20, 'status' => 'accepted', 'adjustment_type' => 'paid_minutes_delta', 'minutes_delta' => 1000, 'amount' => '0.00', 'direction' => 'earning'],
        ]);

        self::assertSame(9600, $result['adjusted_paid_minutes']);
        self::assertStringContainsString('dibatasi', implode(' ', $result['adjusted']['warnings']));
        self::assertFalse($result['adjusted']['can_finalize']);
        self::assertLessThan(0, $result['adjusted']['net']);
    }

    public function testStoredDraftCanBeUsedAsStableBeforeBaseline(): void
    {
        $result = (new PayrollAdjustmentPreviewService())->preview($this->input(), [], [], [
            'gross' => 2_525_000.0,
            'deductions' => 25_000.0,
            'net' => 2_500_000.0,
            'employer_contributions' => 0.0,
            'details' => [],
            'warnings' => [],
            'can_finalize' => true,
        ]);

        self::assertSame(2_525_000.0, $result['before_after']['gross']['before']);
        self::assertSame(2_525_000.0, $result['before_after']['gross']['after']);
        self::assertSame(2_500_000.0, $result['adjusted']['net']);
    }

    public function testOnePeriodAdjustmentUsesSnapshottedComponentTreatmentAndDescription(): void
    {
        $result = (new PayrollAdjustmentPreviewService())->preview($this->input(), [], [
            (object) [
                'id' => 31,
                'status' => 'accepted',
                'adjustment_type' => 'deduction',
                'direction' => 'deduction',
                'amount' => '-50000.00',
                'reason' => 'Iuran BPJS Oktober.',
                'description' => 'Iuran BPJS karyawan Oktober',
                'component_snapshot' => json_encode([
                    'component_id' => 42,
                    'component_code' => 'bpjs_employee',
                    'component_name' => 'BPJS Karyawan',
                    'component_type' => 'deduction',
                    'category' => 'bpjs',
                    'taxable' => 0,
                    'include_in_gross_up' => 1,
                    'treatment' => 'employee_deduction',
                ]),
            ],
            (object) [
                'id' => 32,
                'status' => 'accepted',
                'adjustment_type' => 'allowance_one_off',
                'direction' => 'earning',
                'amount' => '40000.00',
                'reason' => 'Kontribusi BPJS perusahaan.',
                'description' => 'Iuran BPJS perusahaan Oktober',
                'component_snapshot' => json_encode([
                    'component_id' => 43,
                    'component_code' => 'bpjs_employer',
                    'component_name' => 'BPJS Perusahaan',
                    'component_type' => 'deduction',
                    'category' => 'bpjs',
                    'taxable' => 0,
                    'include_in_gross_up' => 0,
                    'treatment' => 'employer_contribution',
                ]),
            ],
        ]);

        self::assertSame(2_550_000.0, $result['adjusted']['gross']);
        self::assertSame(50_000.0, $result['adjusted']['deductions']);
        self::assertSame(2_500_000.0, $result['adjusted']['net']);
        self::assertSame(40_000.0, $result['adjusted']['employer_contributions']);
        self::assertSame(50_000.0, $result['adjusted']['gross_up']);

        $employeeDeduction = array_values(array_filter(
            $result['adjusted']['details'],
            static fn (array $detail): bool => ($detail['source_id'] ?? null) === 31
        ))[0];
        self::assertSame('Iuran BPJS karyawan Oktober', $employeeDeduction['metadata']['adjustment_description']);
        self::assertSame('Iuran BPJS Oktober.', $employeeDeduction['metadata']['adjustment_reason']);
        self::assertSame('BPJS Karyawan', $employeeDeduction['metadata']['component_name']);
        self::assertSame('employee_deduction', $employeeDeduction['metadata']['treatment']);

        $employerContribution = array_values(array_filter(
            $result['adjusted']['details'],
            static fn (array $detail): bool => ($detail['source_id'] ?? null) === 32
        ))[0];
        self::assertSame('employer_contribution', $employerContribution['metadata']['classification']);
        self::assertSame('BPJS Perusahaan', $employerContribution['metadata']['component_name']);
    }

    /** @return array<string,mixed> */
    private function input(): array
    {
        return [
            'compensation_items' => [[
                'component_code' => 'base_salary',
                'component_name' => 'Gaji Pokok',
                'category' => 'base_salary',
                'type' => 'earning',
                'amount' => 5_000_000,
                'calculation_basis' => 'monthly',
                'treatment' => 'employee_earning',
            ]],
            'paid_minutes' => 4800,
            'paid_minutes_target' => 9600,
        ];
    }
}
