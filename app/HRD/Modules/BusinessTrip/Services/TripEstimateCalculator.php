<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Services;

final class TripEstimateCalculator
{
    /** @param list<string> $roleCodes */
    public static function resolveEmployeeTier(array $roleCodes): string
    {
        $normalized = array_map(static fn (string $code): string => strtolower(trim($code)), $roleCodes);
        foreach (['ketua', 'bendahara', 'cooperative_ketua', 'cooperative_bendahara', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_pengawas', 'pengurus_pengawas'] as $officerRole) {
            if (in_array($officerRole, $normalized, true)) {
                return 'pengurus_pengawas';
            }
        }
        if (in_array('manager', $normalized, true)) {
            return 'manager';
        }
        return 'employee';
    }

    /**
     * Filter active expense defaults applicable for the given employee tier.
     *
     * @param list<object|array<string, mixed>> $defaults
     * @return list<array<string, mixed>>
     */
    public static function applicableDefaults(array $defaults, string $employeeTier = 'employee'): array
    {
        $tier = strtolower(trim($employeeTier)) ?: 'employee';
        $items = [];
        foreach ($defaults as $row) {
            $data = is_object($row) ? get_object_vars($row) : (array) $row;
            if (isset($data['active']) && (int) $data['active'] !== 1) {
                continue;
            }
            $amount = $data['amount_idr'] ?? null;
            if ($amount === null || (float) $amount <= 0) {
                continue;
            }
            $roleCode = strtolower(trim((string) ($data['role_code'] ?? '')));
            if ($roleCode !== '' && $roleCode !== $tier) {
                continue;
            }
            $items[] = [
                'code' => (string) ($data['code'] ?? ''),
                'label' => (string) ($data['label'] ?? ''),
                'category' => (string) ($data['category'] ?? 'other'),
                'amount_idr' => (float) $amount,
                'unit' => strtolower(trim((string) ($data['unit'] ?? 'trip'))) ?: 'trip',
                'role_code' => $roleCode !== '' ? $roleCode : null,
                'booking_mode' => strtolower(trim((string) ($data['booking_mode'] ?? 'self_reimburse'))) ?: 'self_reimburse',
                'receipt_required' => !empty($data['receipt_required']),
            ];
        }
        return $items;
    }

    /**
     * Compute estimated employee reimbursement vs office-booked components based on SK defaults.
     *
     * @param list<object|array<string, mixed>> $defaults
     * @return array{
     *     days: int,
     *     nights: int,
     *     employee_tier: string,
     *     reimburse_items: list<array<string, mixed>>,
     *     office_items: list<array<string, mixed>>,
     *     reimburse_estimate_idr: float,
     *     office_booked_estimate_idr: float,
     *     total_trip_estimate_idr: float
     * }
     */
    public static function estimate(array $defaults, int $days, int $nights, string $employeeTier = 'employee'): array
    {
        $days = max(1, $days);
        $nights = max(0, $nights);
        $reimburseItems = [];
        $officeItems = [];
        $reimburseTotal = 0.0;
        $officeTotal = 0.0;

        foreach (self::applicableDefaults($defaults, $employeeTier) as $item) {
            $qty = match ($item['unit']) {
                'day' => $days,
                'night' => $nights,
                default => 1,
            };
            $subtotal = round($item['amount_idr'] * $qty, 2);
            $entry = [
                'code' => $item['code'],
                'label' => $item['label'],
                'category' => $item['category'],
                'unit' => $item['unit'],
                'quantity' => $qty,
                'unit_amount_idr' => $item['amount_idr'],
                'subtotal_idr' => $subtotal,
                'booking_mode' => $item['booking_mode'],
                'receipt_required' => $item['receipt_required'],
            ];

            if ($item['booking_mode'] === 'office') {
                $officeItems[] = $entry;
                $officeTotal += $subtotal;
            } else {
                $reimburseItems[] = $entry;
                $reimburseTotal += $subtotal;
            }
        }

        return [
            'days' => $days,
            'nights' => $nights,
            'employee_tier' => $employeeTier,
            'reimburse_items' => $reimburseItems,
            'office_items' => $officeItems,
            'reimburse_estimate_idr' => round($reimburseTotal, 2),
            'office_booked_estimate_idr' => round($officeTotal, 2),
            'total_trip_estimate_idr' => round($reimburseTotal + $officeTotal, 2),
        ];
    }
}
