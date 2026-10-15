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
        $adjusted = $accepted === [] ? $draft : $calculator->calculate($adjustedInput, $policy);
        $warnings = array_values(array_unique(array_merge(
            $adjusted['warnings'],
            $this->clampWarnings($accepted, $projection['original_paid_minutes'], $projection['adjusted_paid_minutes'], $projection['target_paid_minutes'])
        )));
        if ($accepted !== [] && $this->hasLegacyBpjsPolicyWithoutManualAssignment($draftInput, $policy)) {
            $warnings[] = 'Rate atau cap BPJS lama pada policy tidak dipakai pada kalkulasi baru. Periksa assignment BPJS manual sebelum meminta persetujuan payroll.';
            $warnings = array_values(array_unique($warnings));
        }
        $adjusted['warnings'] = $warnings;
        $adjusted['can_finalize'] = $adjusted['net'] >= 0 && $warnings === [];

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
            'adjusted_paid_minutes' => $projection['adjusted_paid_minutes'],
            'input_hash' => hash('sha256', json_encode([
                'adjusted_input' => $adjustedInput,
                'policy' => $policy,
                'accepted_adjustments' => $projection['accepted_adjustments'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''),
        ];
    }

    /** @param list<object|array<string,mixed>> $adjustments @return array<string,mixed> */
    public function projectInput(array $draftInput, array $adjustments): array
    {
        $accepted = array_values(array_filter($adjustments, static function (mixed $adjustment): bool {
            return (string) self::value($adjustment, 'status') === 'accepted';
        }));

        $paidMinutesDelta = 0;
        $items = [];
        $acceptedSummary = [];
        foreach ($accepted as $adjustment) {
            $type = (string) self::value($adjustment, 'adjustment_type');
            $minutes = (int) self::value($adjustment, 'minutes_delta');
            if ($type === 'paid_minutes_delta') {
                $paidMinutesDelta += $minutes;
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
                'minutes_delta' => $type === 'paid_minutes_delta' ? $minutes : null,
                'source_reference' => self::value($adjustment, 'source_reference'),
                'evidence_reference' => self::value($adjustment, 'evidence_reference'),
                'component_snapshot' => $snapshot,
                'reason' => (string) self::value($adjustment, 'reason'),
                'description' => (string) self::value($adjustment, 'description'),
            ];
        }

        $targetMinutes = max(1, (int) ($draftInput['paid_minutes_target'] ?? 9600));
        $originalMinutes = max(0, (int) ($draftInput['paid_minutes'] ?? 0));
        $adjustedMinutes = min($targetMinutes, max(0, $originalMinutes + $paidMinutesDelta));
        $adjustedInput = $draftInput;
        $adjustedInput['paid_minutes'] = $adjustedMinutes;
        if ($items !== []) {
            $adjustedInput['compensation_items'] = array_merge(
                is_array($adjustedInput['compensation_items'] ?? null) ? $adjustedInput['compensation_items'] : [],
                $items
            );
        }

        return [
            'input' => $adjustedInput,
            'accepted_records' => $accepted,
            'accepted_adjustments' => $acceptedSummary,
            'accepted_count' => count($acceptedSummary),
            'original_paid_minutes' => $originalMinutes,
            'adjusted_paid_minutes' => $adjustedMinutes,
            'target_paid_minutes' => $targetMinutes,
        ];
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

    /** @param list<object|array<string,mixed>> $accepted */
    private function clampWarnings(array $accepted, int $originalMinutes, int $adjustedMinutes, int $targetMinutes): array
    {
        foreach ($accepted as $adjustment) {
            $delta = (int) self::value($adjustment, 'minutes_delta');
            if ((string) self::value($adjustment, 'adjustment_type') === 'paid_minutes_delta'
                && $originalMinutes + $delta > $targetMinutes
                && $adjustedMinutes === $targetMinutes
            ) {
                return ['Paid minutes mencapai batas target; delta tambahan dibatasi oleh policy.'];
            }
        }

        return [];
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
