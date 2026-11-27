<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

/**
 * Recalculates a payroll draft in memory with accepted ledger adjustments.
 *
 * The source payroll, attendance, overtime, leave, and trip rows remain
 * untouched.  This service deliberately accepts the already snapshotted
 * calculator input so a preview cannot silently read live source data.
 */
final class PayrollAdjustmentPreviewService
{
    public function __construct(private readonly ?PayrollCalculator $calculator = null)
    {
    }

    /**
     * @param array<string,mixed> $draftInput
     * @param array<string,mixed> $policy
     * @param list<object|array<string,mixed>> $adjustments
     * @return array<string,mixed>
     */
    public function preview(array $draftInput, array $policy, array $adjustments, ?array $draftOverride = null): array
    {
        $calculator = $this->calculator ?? new PayrollCalculator();
        $draft = $draftOverride ?? $calculator->calculate($draftInput, $policy);
        $projection = $this->projectInput($draftInput, $adjustments);
        $accepted = $projection['accepted_records'];
        $adjustedInput = $projection['input'];
        $recalculated = $accepted !== [] || $projection['existing_adjustment_projection_removed'];
        $adjusted = $recalculated ? $calculator->calculate($adjustedInput, $policy) : $draft;
        $warnings = array_values(array_unique(array_merge(
            $adjusted['warnings'],
            $this->clampWarnings(
                $projection['scheduled_correction_clamped']
            )
        )));
        if ($accepted !== [] && $this->hasLegacyBpjsPolicyWithoutManualAssignment($draftInput, $policy)) {
            $warnings[] = 'Rate atau cap BPJS lama pada policy tidak dipakai pada kalkulasi baru. Periksa assignment BPJS manual sebelum meminta persetujuan payroll.';
            $warnings = array_values(array_unique($warnings));
        }
        $adjusted['warnings'] = $warnings;
        $adjusted['can_finalize'] = $adjusted['net'] >= 0 && $warnings === [] && ($adjusted['blockers'] ?? []) === [];

        return [
            'draft' => $draft,
            'adjusted' => $adjusted,
            'before_after' => [
                'paid_minutes' => ['before' => $projection['original_paid_minutes'], 'after' => $projection['adjusted_paid_minutes'], 'delta' => $projection['adjusted_paid_minutes'] - $projection['original_paid_minutes']],
                'gross' => ['before' => $draft['gross'], 'after' => $adjusted['gross'], 'delta' => round($adjusted['gross'] - $draft['gross'], 2)],
                'deductions' => ['before' => $draft['deductions'], 'after' => $adjusted['deductions'], 'delta' => round($adjusted['deductions'] - $draft['deductions'], 2)],
                'net' => ['before' => $draft['net'], 'after' => $adjusted['net'], 'delta' => round($adjusted['net'] - $draft['net'], 2)],
            ],
            'accepted_adjustments' => $projection['accepted_adjustments'],
            'accepted_count' => $projection['accepted_count'],
            'recalculated' => $recalculated,
            'adjusted_paid_minutes' => $projection['adjusted_paid_minutes'],
            'input_hash' => hash('sha256', json_encode([
                'adjusted_input' => $adjustedInput,
                'policy' => $policy,
                'accepted_adjustments' => $projection['accepted_adjustments'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''),
        ];
    }

    /** @param array<string,mixed> $draftInput
     *  @param array<string,mixed> $policy
     *  @param list<object|array<string,mixed>> $adjustments
     *  @return array<string,mixed>
     */
    public function previewPayroll(array $draftInput, array $policy, array $adjustments, object $payroll): array
    {
        $calculator = $this->calculator ?? new PayrollCalculator();
        $sourceValidation = $calculator->calculate($draftInput, $policy);
        $net = round((float) ($payroll->net ?? 0), 2);
        $warnings = array_values(array_unique(array_merge(
            $sourceValidation['warnings'] ?? [],
            $net < 0 ? ['Net payroll negatif. Draft perlu dikoreksi sebelum finalisasi.'] : []
        )));
        $blockers = $sourceValidation['blockers'] ?? [];

        return $this->preview($draftInput, $policy, $adjustments, [
            'gross' => round((float) ($payroll->gross ?? 0), 2),
            'deductions' => round((float) ($payroll->deductions ?? 0), 2),
            'net' => $net,
            'employer_contributions' => 0.0,
            'details' => [],
            'warnings' => $warnings,
            'blockers' => $blockers,
            'can_finalize' => $net >= 0 && $warnings === [] && $blockers === [],
        ]);
    }

    /** @param list<object|array<string,mixed>> $adjustments @return array<string,mixed> */
    public function projectInput(array $draftInput, array $adjustments, bool $applyWorkTimeCorrections = true): array
    {
        $accepted = array_values(array_filter($adjustments, static function (mixed $adjustment): bool {
            return (string) self::value($adjustment, 'status') === 'accepted';
        }));

        $targetMinutes = max(1, (int) ($draftInput['paid_minutes_target'] ?? 9600));
        $originalMinutes = max(0, (int) ($draftInput['paid_minutes'] ?? 0));
        $quantitySources = is_array($draftInput['quantity_sources'] ?? null) ? $draftInput['quantity_sources'] : [];
        $paidSource = is_array($quantitySources['paid_minutes'] ?? null) ? $quantitySources['paid_minutes'] : null;
        $sourceMetadata = is_array($paidSource['source_metadata'] ?? null) ? $paidSource['source_metadata'] : [];
        $paidTime = is_array($sourceMetadata['paid_time'] ?? null) ? $sourceMetadata['paid_time'] : [];
        $paidTimeDays = is_array($paidTime['days'] ?? null) ? array_values($paidTime['days']) : [];
        $dayIndexes = [];
        $duplicateDates = [];
        foreach ($paidTimeDays as $index => $day) {
            if (!is_array($day) || trim((string) ($day['date'] ?? '')) === '') {
                continue;
            }
            $date = (string) $day['date'];
            if (array_key_exists($date, $dayIndexes)) {
                unset($dayIndexes[$date]);
                $duplicateDates[$date] = true;
                continue;
            }
            if (!isset($duplicateDates[$date])) {
                $dayIndexes[$date] = $index;
            }
        }
        $sourcePeriod = is_array($paidSource['source_period'] ?? null) ? $paidSource['source_period'] : [];
        $sourceCutoff = trim((string) ($paidSource['cutoff'] ?? ''));
        $verifiedCorrectionDelta = 0;
        $correctionRecords = [];
        $invalidCorrectionIds = [];
        $invalidCorrectionFound = false;
        $items = [];
        $acceptedSummary = [];
        foreach ($accepted as $adjustment) {
            $type = (string) self::value($adjustment, 'adjustment_type');
            $minutes = (int) self::value($adjustment, 'minutes_delta');
            $isCorrection = $type === 'paid_minutes_delta';
            $correctionId = self::nullableInt(self::value($adjustment, 'id'));
            $workDate = (string) self::value($adjustment, 'work_date');
            $dayIndex = $dayIndexes[$workDate] ?? null;
            $day = $dayIndex !== null ? $paidTimeDays[$dayIndex] : null;
            $assignmentId = self::nullableInt(self::value($adjustment, 'schedule_assignment_id'));
            $scheduleId = self::nullableInt(self::value($adjustment, 'schedule_id'));
            $scheduledMinutes = self::nullableInt(self::value($adjustment, 'scheduled_minutes'));
            $sourcePaidMinutes = is_array($day) ? (int) ($day['paid_minutes'] ?? -1) : -1;
            $dayCorrectionIds = is_array($day['scheduled_work_correction_ids'] ?? null)
                ? array_map('intval', $day['scheduled_work_correction_ids'])
                : [];
            $alreadyApplied = $correctionId !== null && in_array($correctionId, $dayCorrectionIds, true);
            $paidMinutesBefore = $sourcePaidMinutes - ($alreadyApplied ? $minutes : 0);
            $dayScheduledMinutes = is_array($day) ? (int) ($day['scheduled_minutes'] ?? 0) : 0;
            $dayAssignmentId = is_array($day) ? self::nullableInt($day['schedule_assignment_id'] ?? null) : null;
            $dayScheduleId = is_array($day) ? self::nullableInt($day['schedule_id'] ?? null) : null;
            $hasVerifiedSourceDay = $isCorrection
                && $paidSource !== null
                && ($paidSource['status'] ?? '') === 'valid'
                && $this->isValidDate($workDate)
                && $dayIndex !== null
                && !isset($duplicateDates[$workDate])
                && $this->dateWithinSource($workDate, $sourcePeriod, $sourceCutoff)
                && ($correctionId ?? 0) > 0
                && $assignmentId !== null && $assignmentId > 0
                && $scheduleId !== null && $scheduleId > 0
                && $dayAssignmentId === $assignmentId
                && $dayScheduleId === $scheduleId
                && $scheduledMinutes !== null && $scheduledMinutes > 0
                && $dayScheduledMinutes === $scheduledMinutes
                && $paidMinutesBefore >= 0 && $paidMinutesBefore <= $dayScheduledMinutes
                && $minutes !== 0
                && ($minutes > 0
                    ? $minutes <= $dayScheduledMinutes - $paidMinutesBefore
                    : -$minutes <= $paidMinutesBefore)
                && trim((string) self::value($adjustment, 'reason')) !== ''
                && trim((string) self::value($adjustment, 'supervisor_confirmation_reference')) !== ''
                && trim((string) self::value($adjustment, 'evidence_reference')) !== '';
            $applied = true;
            if ($isCorrection) {
                if (!$hasVerifiedSourceDay) {
                    $invalidCorrectionFound = true;
                    $id = self::nullableInt(self::value($adjustment, 'id'));
                    if ($id !== null) {
                        $invalidCorrectionIds[] = $id;
                    }
                    $applied = false;
                } elseif (!$applyWorkTimeCorrections) {
                    $applied = false;
                } else {
                    $paidMinutesAfter = $alreadyApplied ? $sourcePaidMinutes : $paidMinutesBefore + $minutes;
                    $paidTimeDays[$dayIndex]['paid_minutes_before_corrections'] ??= $paidMinutesBefore;
                    if (!$alreadyApplied) {
                        $paidTimeDays[$dayIndex]['paid_minutes'] = $paidMinutesAfter;
                        $paidTimeDays[$dayIndex]['scheduled_work_correction_minutes'] = (int) ($paidTimeDays[$dayIndex]['scheduled_work_correction_minutes'] ?? 0) + $minutes;
                    }
                    $dayCorrectionIds = is_array($paidTimeDays[$dayIndex]['scheduled_work_correction_ids'] ?? null)
                        ? $paidTimeDays[$dayIndex]['scheduled_work_correction_ids']
                        : [];
                    if ($correctionId !== null && $correctionId > 0) {
                        $dayCorrectionIds[] = $correctionId;
                    }
                    $paidTimeDays[$dayIndex]['scheduled_work_correction_ids'] = array_values(array_unique($dayCorrectionIds));
                    $verifiedCorrectionDelta += $minutes;
                    $correctionRecords[] = [
                        'id' => $correctionId,
                        'work_date' => $workDate,
                        'minutes_delta' => $minutes,
                        'schedule_assignment_id' => $assignmentId,
                        'schedule_id' => $scheduleId,
                        'scheduled_minutes' => $scheduledMinutes,
                        'paid_minutes_before' => $paidMinutesBefore,
                        'paid_minutes_after' => $paidMinutesAfter,
                        'supervisor_confirmation_reference' => (string) self::value($adjustment, 'supervisor_confirmation_reference'),
                        'evidence_reference' => (string) self::value($adjustment, 'evidence_reference'),
                        'reason' => (string) self::value($adjustment, 'reason'),
                        'verified' => true,
                    ];
                }
            }

            $amount = (float) self::value($adjustment, 'amount');
            $direction = (string) self::value($adjustment, 'direction');
            $id = self::nullableInt(self::value($adjustment, 'id'));
            $snapshot = $this->componentSnapshot($adjustment);
            if ($type !== 'paid_minutes_delta' && $type !== 'statutory_recalculation' && $amount !== 0.0) {
                $fallbackType = $direction === 'deduction' ? 'deduction' : 'earning';
                $treatment = (string) ($snapshot['treatment'] ?? ($direction === 'deduction' ? 'employee_deduction' : 'employee_earning'));
                $items[] = [
                    'component_id' => self::nullableInt($snapshot['component_id'] ?? self::value($adjustment, 'component_id')),
                    'component_code' => (string) ($snapshot['component_code'] ?? self::value($adjustment, 'component_code') ?? self::value($adjustment, 'component') ?? 'payroll_adjustment'),
                    'component_name' => (string) ($snapshot['component_name'] ?? self::value($adjustment, 'component_name') ?? 'Penyesuaian payroll'),
                    'category' => (string) ($snapshot['category'] ?? self::value($adjustment, 'component_category') ?? 'adjustment'),
                    'type' => (string) ($snapshot['component_type'] ?? self::value($adjustment, 'component_type') ?? $fallbackType),
                    'amount' => abs($amount),
                    'calculation_basis' => (string) ($snapshot['calculation_basis'] ?? 'one_off'),
                    'formula_type' => (string) ($snapshot['formula_type'] ?? 'one_off_adjustment'),
                    'treatment' => $treatment,
                    'taxable' => (int) ($snapshot['taxable'] ?? self::value($adjustment, 'component_taxable') ?? self::value($adjustment, 'taxable') ?? 0),
                    'include_in_gross_up' => (int) ($snapshot['include_in_gross_up'] ?? self::value($adjustment, 'component_include_in_gross_up') ?? 0),
                    'source_type' => 'payroll_adjustment',
                    'source_id' => $id,
                    'adjustment_id' => $id,
                    'adjustment_reason' => (string) self::value($adjustment, 'reason'),
                    'adjustment_description' => (string) self::value($adjustment, 'description'),
                    'evidence_reference' => self::value($adjustment, 'evidence_reference'),
                ];
            }

            $acceptedSummary[] = [
                'id' => $id,
                'adjustment_type' => $type,
                'direction' => $direction,
                'amount' => round($amount, 2),
                'minutes_delta' => $isCorrection ? $minutes : null,
                'work_date' => $isCorrection ? self::value($adjustment, 'work_date') : null,
                'schedule_assignment_id' => $isCorrection ? $assignmentId : null,
                'schedule_id' => $isCorrection ? $scheduleId : null,
                'scheduled_minutes' => $isCorrection ? $scheduledMinutes : null,
                'source_reference' => self::value($adjustment, 'source_reference'),
                'evidence_reference' => self::value($adjustment, 'evidence_reference'),
                'supervisor_confirmation_reference' => $isCorrection ? self::value($adjustment, 'supervisor_confirmation_reference') : null,
                'component_snapshot' => $snapshot,
                'reason' => (string) self::value($adjustment, 'reason'),
                'description' => (string) self::value($adjustment, 'description'),
                'applied' => $applied,
            ];
        }

        $scheduledCapacity = max(0, (int) ($paidTime['scheduled_minutes_total'] ?? $targetMinutes));
        $maximumPaidMinutes = min($targetMinutes + max(0, $verifiedCorrectionDelta), $scheduledCapacity);
        $correctedDailyMinutes = $correctionRecords !== []
            ? array_sum(array_map(static fn (mixed $day): int => is_array($day) ? max(0, (int) ($day['paid_minutes'] ?? 0)) : 0, $paidTimeDays))
            : $originalMinutes;
        $requestedPaidMinutes = max(0, $correctedDailyMinutes);
        $adjustedMinutes = $correctionRecords !== []
            ? min($requestedPaidMinutes, $maximumPaidMinutes)
            : $originalMinutes;
        $scheduledCorrectionClamped = $correctionRecords !== []
            && $requestedPaidMinutes > $maximumPaidMinutes
            && $requestedPaidMinutes > $scheduledCapacity;
        $adjustedInput = $draftInput;
        $adjustedInput['paid_minutes'] = $adjustedMinutes;
        $adjustedInput['paid_minutes_correction_clamped'] = $scheduledCorrectionClamped;
        $paidTimeSources = is_array($adjustedInput['paid_time_sources'] ?? null) ? $adjustedInput['paid_time_sources'] : [];
        $paidTimeSources['scheduled_work_correction'] = $verifiedCorrectionDelta;
        if ($invalidCorrectionIds !== []) {
            $paidTimeSources['invalid_scheduled_work_correction_ids'] = array_values(array_unique($invalidCorrectionIds));
        } else {
            unset($paidTimeSources['invalid_scheduled_work_correction_ids']);
        }
        if ($invalidCorrectionFound) {
            $paidTimeSources['invalid_scheduled_work_correction'] = true;
        } else {
            unset($paidTimeSources['invalid_scheduled_work_correction']);
        }
        $adjustedInput['paid_time_sources'] = $paidTimeSources;
        $paidTime['paid_minutes'] = $adjustedMinutes;
        if ($correctionRecords !== []) {
            $paidTime['days'] = $paidTimeDays;
            $paidTime['uncapped_paid_minutes'] = $correctedDailyMinutes;
        }
        $paidTime['target_minutes'] = $targetMinutes;
        $paidTime['scheduled_minutes_total'] = $scheduledCapacity;
        $paidTime['scheduled_work_corrections'] = $correctionRecords;
        $paidTime['scheduled_work_correction_delta'] = $verifiedCorrectionDelta;
        if ($invalidCorrectionIds !== []) {
            $paidTime['invalid_scheduled_work_correction_ids'] = array_values(array_unique($invalidCorrectionIds));
        } else {
            unset($paidTime['invalid_scheduled_work_correction_ids']);
        }
        if ($invalidCorrectionFound) {
            $paidTime['invalid_scheduled_work_correction'] = true;
        } else {
            unset($paidTime['invalid_scheduled_work_correction']);
        }
        if ($paidSource !== null
            && ($paidSource['status'] ?? '') === 'valid'
            && is_array($paidSource['source_period'] ?? null)
            && trim((string) ($paidSource['cutoff'] ?? '')) !== '') {
            $correctionIds = array_values(array_filter(array_map(
                static fn (array $item): ?int => $item['id'] ?? null,
                $correctionRecords
            ), static fn (?int $id): bool => $id !== null && $id > 0));
            $paidTime['source_ids'] = array_values(array_unique(array_merge(
                is_array($paidTime['source_ids'] ?? null) ? $paidTime['source_ids'] : [],
                $correctionIds
            )));
            $sourceMetadata['paid_time'] = $paidTime;
            $quantitySources['paid_minutes'] = PayrollQuantitySourceResult::valid(
                unit: 'minute',
                quantity: $adjustedMinutes,
                sourcePeriod: $paidSource['source_period'],
                sourceIds: array_values(array_unique(array_merge(
                    is_array($paidSource['source_ids'] ?? null) ? $paidSource['source_ids'] : [],
                    $correctionIds
                ))),
                cutoff: (string) $paidSource['cutoff'],
                validatedAt: isset($paidSource['validated_at']) ? (string) $paidSource['validated_at'] : null,
                approvedAt: isset($paidSource['approved_at']) ? (string) $paidSource['approved_at'] : null,
                sourceMetadata: $sourceMetadata
            )->toArray();
            $adjustedInput['quantity_sources'] = $quantitySources;
        }
        $compensationItems = is_array($adjustedInput['compensation_items'] ?? null)
            ? $adjustedInput['compensation_items']
            : [];
        $baseCompensationItems = array_values(array_filter(
            $compensationItems,
            static fn(mixed $item): bool => !is_array($item)
                || (string) ($item['source_type'] ?? '') !== 'payroll_adjustment'
        ));
        $existingAdjustmentProjectionRemoved = count($baseCompensationItems) !== count($compensationItems);
        $adjustedInput['compensation_items'] = array_merge($baseCompensationItems, $items);
        $adjustedInput['payroll_adjustments'] = $acceptedSummary;

        return [
            'input' => $adjustedInput,
            'accepted_records' => $accepted,
            'accepted_adjustments' => $acceptedSummary,
            'accepted_count' => count($acceptedSummary),
            'existing_adjustment_projection_removed' => $existingAdjustmentProjectionRemoved,
            'original_paid_minutes' => $originalMinutes,
            'adjusted_paid_minutes' => $adjustedMinutes,
            'target_paid_minutes' => $targetMinutes,
            'requested_paid_minutes' => $requestedPaidMinutes,
            'scheduled_correction_clamped' => $scheduledCorrectionClamped,
            'invalid_correction_ids' => array_values(array_unique($invalidCorrectionIds)),
        ];
    }

    private function isValidDate(string $date): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1
            && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    }

    /** @param array<string,mixed> $period */
    private function dateWithinSource(string $date, array $period, string $cutoff): bool
    {
        $start = trim((string) ($period['start'] ?? ''));
        $end = trim((string) ($period['end'] ?? ''));
        if (!$this->isValidDate($start) || !$this->isValidDate($end) || $cutoff === '') {
            return false;
        }
        $cutoffDate = substr($cutoff, 0, 10);
        return $this->isValidDate($cutoffDate) && $date >= $start && $date <= $end && $date <= $cutoffDate;
    }

    /** @return array<string,mixed> */
    private function componentSnapshot(mixed $adjustment): array
    {
        $snapshot = self::value($adjustment, 'component_snapshot');
        if (is_array($snapshot)) {
            return $snapshot;
        }
        if (is_string($snapshot) && $snapshot !== '') {
            $decoded = json_decode($snapshot, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function hasLegacyBpjsPolicyWithoutManualAssignment(array $draftInput, array $policy): bool
    {
        if (empty($policy['bpjs']['enabled'])) {
            return false;
        }
        foreach (($draftInput['compensation_items'] ?? []) as $item) {
            if (is_array($item) && in_array((string) ($item['category'] ?? ''), ['bpjs', 'jamsostek'], true)) {
                return false;
            }
        }

        return true;
    }

    private function clampWarnings(bool $scheduledCorrectionClamped): array
    {
        return $scheduledCorrectionClamped
            ? ['Koreksi menit kerja melewati batas menit tersedia pada periode dan dibatasi.']
            : [];
    }

    private static function value(mixed $value, string $key): mixed
    {
        if (is_object($value)) {
            return $value->{$key} ?? null;
        }
        return is_array($value) ? ($value[$key] ?? null) : null;
    }

    private static function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
