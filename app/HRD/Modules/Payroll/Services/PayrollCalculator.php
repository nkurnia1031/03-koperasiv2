<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

final class PayrollCalculator
{
    public function __construct(private readonly ?Pph21TerCalculator $taxCalculator = null)
    {
    }

    /** @return array{gross:float,deductions:float,net:float,employer_contributions:float,details:list<array<string,mixed>>,warnings:list<string>,can_finalize:bool} */
    public function calculate(array $input, array $policy): array
    {
        $details = [];
        $gross = 0.0;
        $deductions = 0.0;
        $employerContributions = 0.0;
        $taxSnapshot = null;
        $items = $input['compensation_items'] ?? null;

        if (is_array($items) && $items !== []) {
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $amount = max(0, (float) ($item['amount'] ?? 0));
                if (($item['category'] ?? '') === 'overtime') {
                    continue;
                }
                if ($amount <= 0) {
                    continue;
                }

                $treatment = (string) ($item['treatment'] ?? 'employee_earning');
                $type = (string) ($item['type'] ?? 'earning');
                $calculationBasis = (string) ($item['calculation_basis'] ?? 'monthly');
                $quantity = null;
                $rate = null;
                if (($item['category'] ?? '') === 'base_salary'
                    && $calculationBasis === 'monthly'
                    && array_key_exists('paid_minutes', $input)
                ) {
                    $paidMinutes = min(
                        max(0, (int) $input['paid_minutes']),
                        max(1, (int) ($input['paid_minutes_target'] ?? 9600))
                    );
                    $targetMinutes = max(1, (int) ($input['paid_minutes_target'] ?? 9600));
                    $quantity = round($paidMinutes / 60, 2);
                    $rate = round($amount / 160, 2);
                    $amount = round($amount * $paidMinutes / $targetMinutes, 2);
                }
                $description = (string) ($item['component_name'] ?? $item['component_code'] ?? 'Komponen gaji');
                if (!empty($item['level_name'])) {
                    $description .= ' - ' . $item['level_name'];
                }
                $detail = [
                    'source' => (string) ($item['source_type'] ?? 'salary_compensation'),
                    'source_id' => isset($item['source_id']) ? (int) $item['source_id'] : null,
                    'component_id' => isset($item['component_id']) ? (int) $item['component_id'] : null,
                    'description' => $description,
                    'amount' => $amount,
                    'metadata' => [
                        'category' => (string) ($item['category'] ?? 'other'),
                        'taxable' => (int) ($item['taxable'] ?? 0),
                        'treatment' => $treatment,
                        'effective_from' => $item['effective_from'] ?? null,
                        'effective_until' => $item['effective_until'] ?? null,
                        'calculation_basis' => $calculationBasis,
                        'quantity' => $quantity,
                        'rate' => $rate,
                        'affects_net' => true,
                    ],
                ];

                if ($treatment === 'employer_contribution') {
                    $employerContributions += $amount;
                    $detail['metadata']['affects_net'] = false;
                    $detail['metadata']['classification'] = 'employer_contribution';
                    $details[] = $detail;
                    continue;
                }

                if ($type === 'deduction' || $treatment === 'employee_deduction') {
                    $deductions += $amount;
                    $detail['amount'] = -$amount;
                    $detail['metadata']['classification'] = 'employee_deduction';
                    $details[] = $detail;
                    continue;
                }

                $gross += $amount;
                $detail['metadata']['classification'] = 'employee_earning';
                $details[] = $detail;
            }
        } elseif (array_key_exists('compensation_items', $input)) {
            // An explicitly empty component list is a valid zero draft. The
            // payroll service blocks active employees without a base assignment.
        }

        $assignedCategories = is_array($input['assigned_contribution_categories'] ?? null)
            ? $input['assigned_contribution_categories']
            : [];
        if (!empty($policy['bpjs']['enabled'])) {
            if (empty($assignedCategories['bpjs'])) {
                $healthBase = min($gross, (float) ($policy['bpjs']['health_wage_cap'] ?? $gross));
                $amount = round($healthBase * (float) ($policy['bpjs']['health_employee_rate'] ?? 0) / 100, 2);
                $deductions += $amount;
                if ($amount > 0) {
                    $details[] = ['source' => 'bpjs_health_employee_rate', 'description' => 'BPJS Kesehatan', 'amount' => -$amount];
                }
            }
            if (empty($assignedCategories['jamsostek'])) {
                foreach ([['jht_employee_rate', 'BPJS JHT'], ['jp_employee_rate', 'BPJS JP']] as [$key, $label]) {
                    $amount = round($gross * (float) ($policy['bpjs'][$key] ?? 0) / 100, 2);
                    $deductions += $amount;
                    if ($amount > 0) {
                        $details[] = ['source' => 'bpjs_' . $key, 'description' => $label, 'amount' => -$amount];
                    }
                }
            }
        }
        if (!empty($policy['pph21']['enabled']) && ($policy['pph21']['method'] ?? 'ter_monthly') === 'ter_monthly') {
            $tax = ($this->taxCalculator ?? new Pph21TerCalculator())->calculate(
                $gross,
                (string) ($input['ptkp_status'] ?? PtkpStatus::NONE),
                (string) ($input['payroll_date'] ?? date('Y-m-d'))
            );
            $taxSnapshot = $tax;
            $deductions += (float) $tax['amount'];
            if ($tax['amount'] > 0) {
                $details[] = ['source' => 'pph21_ter', 'description' => 'PPh21 TER ' . $tax['category'] . ' (' . $tax['rate'] . '%)', 'amount' => -$tax['amount'], 'metadata' => ['tax_bracket_id' => $tax['bracket_id'], 'ptkp_status' => $tax['category'], 'rate_percent' => $tax['rate'], 'effective_from' => $tax['effective_from'] ?? null, 'effective_until' => $tax['effective_until'] ?? null]];
            }
        }
        if (empty($policy['hourly_payroll']['enabled']) && !empty($policy['shortage_deduction']['enabled']) && isset($input['attendance_minutes'])) {
            // Use resolved paid minutes when available so approved leave/permission,
            // holidays, and business trips do not create a false salary deduction.
            $coveredMinutes = array_key_exists('paid_minutes', $input)
                ? (int) $input['paid_minutes']
                : (int) $input['attendance_minutes'];
            $missing = max(0, (int) ($policy['shortage_deduction']['target_minutes'] ?? 0) - $coveredMinutes);
            $shortageBase = array_key_exists('shortage_base', $input)
                ? max(0, (float) $input['shortage_base'])
                : $this->shortageBaseFromItems($items);
            $hourly = $shortageBase / (float) ($policy['shortage_deduction']['hourly_divisor'] ?? 173);
            $amount = round(($missing / 60) * $hourly, 2);
            $deductions += $amount;
            if ($amount > 0) {
                $details[] = ['source' => 'attendance_shortage', 'description' => 'Potongan kekurangan jam kerja (' . round($missing / 60, 2) . ' jam)', 'amount' => -$amount];
            }
        }
        foreach (($policy['manual_deductions'] ?? []) as $item) {
            $amount = max(0, (float) ($item['amount'] ?? 0));
            $deductions += $amount;
            $details[] = ['source' => 'deduction', 'description' => (string) ($item['description'] ?? 'Potongan'), 'amount' => -$amount];
        }

        $net = round($gross - $deductions, 2);
        return [
            'gross' => round($gross, 2),
            'deductions' => round($deductions, 2),
            'net' => $net,
            'employer_contributions' => round($employerContributions, 2),
            'details' => $details,
            'warnings' => $net < 0 ? ['Net payroll negatif. Draft perlu dikoreksi sebelum finalisasi.'] : [],
            'can_finalize' => $net >= 0,
            'tax' => $taxSnapshot,
        ];
    }

    /** @param mixed $items */
    private function shortageBaseFromItems(mixed $items): float
    {
        if (!is_array($items)) {
            return 0.0;
        }
        $base = 0.0;
        foreach ($items as $item) {
            if (!is_array($item) || ($item['type'] ?? 'earning') === 'deduction' || ($item['treatment'] ?? 'employee_earning') !== 'employee_earning') {
                continue;
            }
            if (($item['category'] ?? '') === 'base_salary' || (int) ($item['is_fixed'] ?? 0) === 1) {
                $base += max(0.0, (float) ($item['amount'] ?? 0));
            }
        }

        return $base;
    }
}
