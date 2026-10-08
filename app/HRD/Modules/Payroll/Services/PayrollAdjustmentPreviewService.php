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
        $accepted = array_values(array_filter($adjustments, static function (mixed $adjustment): bool {
            return (string) self::value($adjustment, 'status') === 'accepted';
        }));

        $paidMinutesDelta = 0;
        $earningItems = [];
        $acceptedSummary = [];
        foreach ($accepted as $adjustment) {
            $type = (string) self::value($adjustment, 'adjustment_type');
            $minutes = (int) self::value($adjustment, 'minutes_delta');
            if ($type === 'paid_minutes_delta') {
                $paidMinutesDelta += $minutes;
            }

            $amount = (float) self::value($adjustment, 'amount');
            $direction = (string) self::value($adjustment, 'direction');
            if ($type !== 'paid_minutes_delta' && $type !== 'statutory_recalculation' && $amount !== 0.0) {
                $earningItems[] = [
                    'component_id' => self::nullableInt(self::value($adjustment, 'component_id')),
                    'component_code' => (string) (self::value($adjustment, 'component_code') ?: self::value($adjustment, 'component') ?: 'payroll_adjustment'),
                    'component_name' => 'Penyesuaian payroll',
                    'category' => 'adjustment',
                    'type' => $direction === 'deduction' ? 'deduction' : 'earning',
                    'amount' => abs($amount),
                    'calculation_basis' => 'one_off',
                    'treatment' => $direction === 'deduction' ? 'employee_deduction' : 'employee_earning',
                    'taxable' => (int) self::value($adjustment, 'taxable'),
                    'source_type' => 'payroll_adjustment',
                    'source_id' => self::nullableInt(self::value($adjustment, 'id')),
                ];
            }

            $acceptedSummary[] = [
                'id' => self::nullableInt(self::value($adjustment, 'id')),
                'adjustment_type' => $type,
                'direction' => $direction,
                'amount' => round($amount, 2),
                'minutes_delta' => $type === 'paid_minutes_delta' ? $minutes : null,
                'source_reference' => self::value($adjustment, 'source_reference'),
                'evidence_reference' => self::value($adjustment, 'evidence_reference'),
            ];
        }

        $targetMinutes = max(1, (int) ($draftInput['paid_minutes_target'] ?? 9600));
        $originalMinutes = max(0, (int) ($draftInput['paid_minutes'] ?? 0));
        $adjustedMinutes = min($targetMinutes, max(0, $originalMinutes + $paidMinutesDelta));
        $adjustedInput = $draftInput;
        $adjustedInput['paid_minutes'] = $adjustedMinutes;
        if ($earningItems !== []) {
            $adjustedInput['compensation_items'] = array_merge(
                is_array($adjustedInput['compensation_items'] ?? null) ? $adjustedInput['compensation_items'] : [],
                $earningItems
            );
        }

        $adjusted = $accepted === [] ? $draft : $calculator->calculate($adjustedInput, $policy);
        $warnings = array_values(array_unique(array_merge(
            $adjusted['warnings'],
            $this->clampWarnings($accepted, $originalMinutes, $adjustedMinutes, $targetMinutes)
        )));
        $adjusted['warnings'] = $warnings;
        $adjusted['can_finalize'] = $adjusted['net'] >= 0 && $warnings === [];

        return [
            'draft' => $draft,
            'adjusted' => $adjusted,
            'before_after' => [
                'paid_minutes' => ['before' => $originalMinutes, 'after' => $adjustedMinutes, 'delta' => $adjustedMinutes - $originalMinutes],
                'gross' => ['before' => $draft['gross'], 'after' => $adjusted['gross'], 'delta' => round($adjusted['gross'] - $draft['gross'], 2)],
                'deductions' => ['before' => $draft['deductions'], 'after' => $adjusted['deductions'], 'delta' => round($adjusted['deductions'] - $draft['deductions'], 2)],
                'net' => ['before' => $draft['net'], 'after' => $adjusted['net'], 'delta' => round($adjusted['net'] - $draft['net'], 2)],
            ],
            'accepted_adjustments' => $acceptedSummary,
            'accepted_count' => count($acceptedSummary),
            'adjusted_paid_minutes' => $adjustedMinutes,
            'input_hash' => hash('sha256', json_encode([
                'draft_input' => $draftInput,
                'policy' => $policy,
                'accepted_adjustments' => $acceptedSummary,
                'adjusted_paid_minutes' => $adjustedMinutes,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''),
        ];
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
