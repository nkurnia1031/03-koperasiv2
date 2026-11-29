<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\PayrollAdjustmentPreviewService;
use app\HRD\Modules\Payroll\Services\PayrollCalculator;
use PHPUnit\Framework\TestCase;

final class PayrollAdjustmentPreviewServiceTest extends TestCase
{
    public function testPreviewUsesAcceptedLedgerOnlyAndShowsBeforeAfter(): void
    {
        $result = (new PayrollAdjustmentPreviewService())->preview($this->inputWithPaidTime(4800, '2026-09-30', 420), [], [
            (object) [
                'id' => 10,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => 60,
                'amount' => '0.00',
                'direction' => 'earning',
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Konfirmasi kerja terjadwal.',
            ],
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

    public function testPreviewRebuildsAcceptedAdjustmentAlreadyPresentInRunSnapshotExactlyOnce(): void
    {
        $input = $this->input();
        $input['compensation_items'][] = $this->projectedBonus(81);
        $input['payroll_adjustments'] = [['id' => 999, 'amount' => 900_000]];
        $adjustment = $this->acceptedBonus(81);

        $result = (new PayrollAdjustmentPreviewService())->preview($input, [], [$adjustment]);
        $bonusDetails = array_values(array_filter(
            $result['adjusted']['details'],
            static fn(array $detail): bool => (int) ($detail['source_id'] ?? 0) === 81
        ));

        self::assertSame(2_600_000.0, $result['adjusted']['gross']);
        self::assertSame(0.0, $result['before_after']['gross']['delta']);
        self::assertCount(1, $bonusDetails);
        self::assertSame([81], array_column($result['accepted_adjustments'], 'id'));
    }

    public function testPreviewRecalculatesAfterRemovingAdjustmentNoLongerAccepted(): void
    {
        $input = $this->input();
        $input['compensation_items'][] = $this->projectedBonus(82);
        $input['payroll_adjustments'] = [['id' => 82, 'amount' => 100_000]];

        $result = (new PayrollAdjustmentPreviewService())->preview($input, [], [], [
            'gross' => 5_100_000.0,
            'deductions' => 0.0,
            'net' => 5_100_000.0,
            'employer_contributions' => 0.0,
            'details' => [],
            'warnings' => [],
            'can_finalize' => true,
        ]);

        self::assertTrue($result['recalculated']);
        self::assertSame(2_500_000.0, $result['adjusted']['gross']);
        self::assertSame([], $result['accepted_adjustments']);
    }

    public function testLegacyMinuteDeltaIsIgnoredAndNegativeNetBlocksFinalization(): void
    {
        $input = $this->inputWithPaidTime(9580, '2026-09-30', 420);
        $result = (new PayrollAdjustmentPreviewService())->preview($input, [
            'manual_deductions' => [['description' => 'Potongan test', 'amount' => 6_000_000]],
        ], [
            (object) ['id' => 20, 'status' => 'accepted', 'adjustment_type' => 'paid_minutes_delta', 'minutes_delta' => 1000, 'amount' => '0.00', 'direction' => 'earning'],
        ]);

        self::assertSame(9580, $result['adjusted_paid_minutes']);
        self::assertContains('scheduled_work_correction_evidence_invalid', array_column($result['adjusted']['blockers'], 'code'));
        self::assertFalse($result['adjusted']['can_finalize']);
        self::assertLessThan(0, $result['adjusted']['net']);
    }

    public function testVerifiedScheduledWorkCorrectionMayExceedTargetWithinPeriodScheduleCapacity(): void
    {
        $input = $this->inputWithPaidTime(9600, '2026-09-30', 420);

        $result = (new PayrollAdjustmentPreviewService())->preview($input, [], [
            (object) [
                'id' => 72,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => 60,
                'amount' => '0.00',
                'direction' => 'earning',
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Konfirmasi kerja terjadwal.',
            ],
        ]);

        self::assertSame(9660, $result['adjusted_paid_minutes']);
        self::assertSame(9660, $result['adjusted']['formula_trace'][0]['quantity']);
        self::assertSame(9660, $result['adjusted']['details'][0]['metadata']['quantity']);
        self::assertContains(72, $result['adjusted']['details'][0]['metadata']['source_ids']);
        self::assertNotSame('before', $result['adjusted']['details'][0]['metadata']['source_hash']);
        self::assertSame('ATT-2026-09-30', $result['accepted_adjustments'][0]['evidence_reference']);
    }

    public function testScheduledWorkCorrectionWaitsForAnExplicitRecalculation(): void
    {
        $input = $this->inputWithPaidTime(9600, '2026-09-30', 420);
        $result = (new PayrollAdjustmentPreviewService())->projectInput($input, [
            (object) [
                'id' => 73,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => 30,
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Konfirmasi kerja terjadwal.',
            ],
        ], false);

        self::assertSame(9600, $result['adjusted_paid_minutes']);
        self::assertFalse($result['accepted_adjustments'][0]['applied']);
    }

    public function testPreviewDoesNotApplyScheduledCorrectionTwiceWhenActiveRunAlreadyContainsIt(): void
    {
        $input = $this->inputWithPaidTime(4860, '2026-09-30', 480);
        $dayIndex = array_key_last($input['quantity_sources']['paid_minutes']['source_metadata']['paid_time']['days']);
        $input['quantity_sources']['paid_minutes']['source_metadata']['paid_time']['days'][$dayIndex]['scheduled_work_correction_ids'] = [72];
        $input['quantity_sources']['paid_minutes']['source_metadata']['paid_time']['days'][$dayIndex]['scheduled_work_correction_minutes'] = 60;
        $input['quantity_sources']['paid_minutes']['source_metadata']['paid_time']['days'][$dayIndex]['paid_minutes_before_corrections'] = 420;

        $result = (new PayrollAdjustmentPreviewService())->preview($input, [], [
            (object) [
                'id' => 72,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => 60,
                'amount' => '0.00',
                'direction' => 'earning',
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Koreksi ini sudah tercatat dalam revisi aktif.',
            ],
        ]);

        self::assertSame(4860, $result['adjusted_paid_minutes']);
        self::assertSame(0, $result['before_after']['paid_minutes']['delta']);
        self::assertSame(4860, $result['adjusted']['formula_trace'][0]['quantity']);
        self::assertTrue($result['accepted_adjustments'][0]['applied']);
    }

    public function testLegacyMinuteDeltaCannotUseVerifiedCorrectionCapacity(): void
    {
        $input = $this->inputWithPaidTime(9600, '2026-09-30', 420);

        $result = (new PayrollAdjustmentPreviewService())->projectInput($input, [
            (object) ['id' => 74, 'status' => 'accepted', 'adjustment_type' => 'paid_minutes_delta', 'minutes_delta' => 120],
            (object) [
                'id' => 75,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => 30,
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Konfirmasi kerja terjadwal.',
            ],
        ]);

        self::assertSame(9630, $result['adjusted_paid_minutes']);
    }

    public function testNegativeCorrectionCannotReduceMinutesBelowZeroSilently(): void
    {
        $input = $this->inputWithPaidTime(10, '2026-09-30', 10);
        $result = (new PayrollAdjustmentPreviewService())->preview($input, [], [
            (object) [
                'id' => 76,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => -30,
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Koreksi berlebih.',
            ],
        ]);

        self::assertSame(10, $result['adjusted_paid_minutes']);
        self::assertFalse($result['adjusted']['can_finalize']);
        self::assertContains('scheduled_work_correction_evidence_invalid', array_column($result['adjusted']['blockers'], 'code'));
    }

    public function testNegativeCorrectionWithinPaidMinutesUpdatesOnlyItsDaySnapshot(): void
    {
        $input = $this->inputWithPaidTime(10, '2026-09-30', 10);
        $adjustments = [
            (object) [
                'id' => 77,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => -5,
                'amount' => '0.00',
                'direction' => 'deduction',
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Koreksi lima menit.',
            ],
        ];
        $service = new PayrollAdjustmentPreviewService();
        $result = $service->preview($input, [], $adjustments);
        $projection = $service->projectInput($input, $adjustments);
        $days = $projection['input']['quantity_sources']['paid_minutes']['source_metadata']['paid_time']['days'];
        $correctedDay = array_values(array_filter($days, static fn (array $day): bool => $day['date'] === '2026-09-30'))[0];

        self::assertSame(5, $result['adjusted_paid_minutes']);
        self::assertSame(5, $result['adjusted']['formula_trace'][0]['quantity']);
        self::assertSame(5, $correctedDay['paid_minutes']);
    }

    public function testCorrectionCannotBorrowUnusedScheduleCapacityFromAnotherDate(): void
    {
        $input = $this->inputWithPaidTime(9600, '2026-09-30', 480);
        $paidTime = $input['quantity_sources']['paid_minutes']['source_metadata']['paid_time'];
        $paidTime['days'][] = [
            'date' => '2026-09-29',
            'scheduled_minutes' => 480,
            'schedule_assignment_id' => 17,
            'schedule_id' => 19,
            'paid_minutes' => 0,
            'source_ids' => [],
        ];
        $input['quantity_sources']['paid_minutes']['source_metadata']['paid_time'] = $paidTime;
        $result = (new PayrollAdjustmentPreviewService())->preview($input, [], [
            (object) [
                'id' => 78,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => 60,
                'amount' => '0.00',
                'direction' => 'earning',
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Koreksi lintas tanggal ditolak.',
            ],
        ]);

        self::assertSame(9600, $result['adjusted_paid_minutes']);
        self::assertFalse($result['accepted_adjustments'][0]['applied']);
        self::assertContains('scheduled_work_correction_evidence_invalid', array_column($result['adjusted']['blockers'], 'code'));
    }

    public function testOffsettingCorrectionsDoNotUnlockOverTargetMinutes(): void
    {
        $input = $this->inputWithPaidTime(9600, '2026-09-30', 420);
        $paidTime = $input['quantity_sources']['paid_minutes']['source_metadata']['paid_time'];
        $paidTime['days'][] = [
            'date' => '2026-09-29',
            'scheduled_minutes' => 480,
            'schedule_assignment_id' => 17,
            'schedule_id' => 19,
            'paid_minutes' => 60,
            'source_ids' => [],
        ];
        $input['quantity_sources']['paid_minutes']['source_metadata']['paid_time'] = $paidTime;
        $result = (new PayrollAdjustmentPreviewService())->preview($input, [], [
            (object) [
                'id' => 80,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => 60,
                'amount' => '0.00',
                'direction' => 'earning',
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Tambah 60 menit terjadwal.',
            ],
            (object) [
                'id' => 81,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => -60,
                'amount' => '0.00',
                'direction' => 'deduction',
                'work_date' => '2026-09-29',
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-29',
                'evidence_reference' => 'ATT-2026-09-29',
                'reason' => 'Kurangi 60 menit terjadwal.',
            ],
        ]);

        self::assertSame(9600, $result['adjusted_paid_minutes']);
        self::assertSame(0, $result['before_after']['paid_minutes']['delta']);
        self::assertTrue($result['adjusted']['can_finalize']);
    }

    public function testCorrectionIsRejectedWhenTheScheduleChangesWithTheSameDuration(): void
    {
        $input = $this->inputWithPaidTime(9600, '2026-09-30', 420);
        $result = (new PayrollAdjustmentPreviewService())->preview($input, [], [
            (object) [
                'id' => 82,
                'status' => 'accepted',
                'adjustment_type' => 'paid_minutes_delta',
                'minutes_delta' => 60,
                'amount' => '0.00',
                'direction' => 'earning',
                'work_date' => '2026-09-30',
                'schedule_assignment_id' => 17,
                'schedule_id' => 20,
                'scheduled_minutes' => 480,
                'supervisor_confirmation_reference' => 'SUP-2026-09-30',
                'evidence_reference' => 'ATT-2026-09-30',
                'reason' => 'Jadwal berbeda dengan durasi sama.',
            ],
        ]);

        self::assertSame(9600, $result['adjusted_paid_minutes']);
        self::assertFalse($result['accepted_adjustments'][0]['applied']);
        self::assertContains('scheduled_work_correction_evidence_invalid', array_column($result['adjusted']['blockers'], 'code'));
    }

    public function testCalculatorDoesNotTrustOverTargetCorrectionWithoutMatchingDaySchedule(): void
    {
        $sourceInput = $this->inputWithPaidTime(9600, '2026-09-30', 420);
        $correction = (object) [
            'id' => 79,
            'status' => 'accepted',
            'adjustment_type' => 'paid_minutes_delta',
            'minutes_delta' => 60,
            'amount' => '0.00',
            'direction' => 'earning',
            'work_date' => '2026-09-30',
            'schedule_assignment_id' => 17,
            'schedule_id' => 19,
            'scheduled_minutes' => 480,
            'supervisor_confirmation_reference' => 'SUP-2026-09-30',
            'evidence_reference' => 'ATT-2026-09-30',
            'reason' => 'Koreksi terjadwal.',
        ];
        $input = (new PayrollAdjustmentPreviewService())->projectInput($sourceInput, [$correction])['input'];
        $paidSource = $input['quantity_sources']['paid_minutes'];
        $paidTime = $paidSource['source_metadata']['paid_time'];
        foreach ($paidTime['days'] as &$day) {
            if ($day['date'] === '2026-09-30') {
                $day['schedule_id'] = 20;
            }
        }
        unset($day);
        $paidTime['paid_minutes'] = 9600;
        $paidSource['quantity'] = 9600.0;
        $paidSource['source_metadata']['paid_time'] = $paidTime;
        $input['quantity_sources']['paid_minutes'] = $paidSource;
        $input['paid_minutes'] = 9660;

        $result = (new PayrollCalculator())->calculate($input, []);

        self::assertSame(9600, $result['formula_trace'][0]['quantity']);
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

    /** @return array<string,mixed> */
    private function projectedBonus(int $id): array
    {
        return [
            'component_code' => 'bonus',
            'component_name' => 'Bonus',
            'category' => 'adjustment',
            'type' => 'earning',
            'amount' => 100_000,
            'calculation_basis' => 'one_off',
            'formula_type' => 'one_off_adjustment',
            'treatment' => 'employee_earning',
            'taxable' => 0,
            'include_in_gross_up' => 0,
            'source_type' => 'payroll_adjustment',
            'source_id' => $id,
            'adjustment_id' => $id,
        ];
    }

    private function acceptedBonus(int $id): object
    {
        return (object) [
            'id' => $id,
            'status' => 'accepted',
            'adjustment_type' => 'bonus',
            'direction' => 'earning',
            'amount' => '100000.00',
            'reason' => 'Bonus periode ini.',
            'description' => 'Bonus',
            'component_snapshot' => json_encode([
                'component_code' => 'bonus',
                'component_name' => 'Bonus',
                'component_type' => 'earning',
                'category' => 'adjustment',
                'taxable' => 0,
                'include_in_gross_up' => 0,
                'treatment' => 'employee_earning',
                'calculation_basis' => 'one_off',
                'formula_type' => 'one_off_adjustment',
            ], JSON_THROW_ON_ERROR),
        ];
    }

    /** @return array<string,mixed> */
    private function inputWithPaidTime(int $paidMinutes, string $correctionDate, int $correctionDayPaid): array
    {
        $days = [];
        $remaining = max(0, $paidMinutes - $correctionDayPaid);
        for ($day = 1; $day <= 28 && $remaining > 0; $day++) {
            $date = sprintf('2026-09-%02d', $day);
            if ($date === $correctionDate) {
                continue;
            }
            $minutes = min(480, $remaining);
            $days[] = [
                'date' => $date,
                'scheduled_minutes' => 480,
                'schedule_assignment_id' => 17,
                'schedule_id' => 19,
                'paid_minutes' => $minutes,
                'source_ids' => [],
            ];
            $remaining -= $minutes;
        }
        $days[] = [
            'date' => $correctionDate,
            'scheduled_minutes' => 480,
            'schedule_assignment_id' => 17,
            'schedule_id' => 19,
            'paid_minutes' => $correctionDayPaid,
            'source_ids' => [],
        ];

        $input = $this->input();
        $input['paid_minutes'] = $paidMinutes;
        $input['quantity_sources'] = [
            'paid_minutes' => [
                'status' => 'valid',
                'unit' => 'minute',
                'quantity' => (float) $paidMinutes,
                'source_period' => ['start' => '2026-09-01', 'end' => '2026-09-30'],
                'source_ids' => [71],
                'cutoff' => '2026-09-30 23:59:59',
                'source_hash' => 'before',
                'source_metadata' => [
                    'paid_time' => [
                        'paid_minutes' => $paidMinutes,
                        'target_minutes' => 9600,
                        'uncapped_paid_minutes' => $paidMinutes,
                        'scheduled_minutes_total' => max(10080, count($days) * 480),
                        'source_ids' => [71],
                        'days' => $days,
                    ],
                ],
            ],
        ];

        return $input;
    }
}
