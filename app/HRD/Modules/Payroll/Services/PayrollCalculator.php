<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Modules\Payroll\Components\SalaryComponentFormulaCatalog;

final class PayrollCalculator
{
    public function __construct(private readonly ?Pph21TerCalculator $taxCalculator = null)
    {
    }

    /** @return array{gross:float,deductions:float,net:float,employer_contributions:float,gross_up:float,details:list<array<string,mixed>>,warnings:list<string>,can_finalize:bool,can_review:bool,blockers:list<array<string,mixed>>,formula_trace:list<array<string,mixed>>,shortage_base:float,tax:?array} */
    public function calculate(array $input, array $policy): array
    {
        $evaluation = $this->evaluateCompensationItems($input);
        $details = $evaluation['details'];
        $gross = $evaluation['gross'];
        $deductions = $evaluation['deductions'];
        $employerContributions = $evaluation['employer_contributions'];
        $grossUpAmount = $evaluation['gross_up'];
        $grossUpBreakdown = $evaluation['gross_up_breakdown'];
        $blockers = $evaluation['blockers'];
        $taxSnapshot = null;
        $items = $evaluation['evaluated_items'];

        $assignedCategories = is_array($input['assigned_contribution_categories'] ?? null)
            ? $input['assigned_contribution_categories']
            : [];
        if (!empty($policy['bpjs']['enabled'])) {
            if (empty($assignedCategories['bpjs'])) {
                $healthBase = min($gross, (float) ($policy['bpjs']['health_wage_cap'] ?? $gross));
                $amount = round($healthBase * (float) ($policy['bpjs']['health_employee_rate'] ?? 0) / 100, 2);
                $deductions += $amount;
                $this->includeInGrossUp($grossUpAmount, $grossUpBreakdown, 'bpjs_health_employee_rate', null, 'BPJS Kesehatan', $amount);
                if ($amount > 0) {
                    $details[] = ['source' => 'bpjs_health_employee_rate', 'description' => 'BPJS Kesehatan', 'amount' => -$amount];
                }
            }
            if (empty($assignedCategories['jamsostek'])) {
                foreach ([['jht_employee_rate', 'BPJS JHT'], ['jp_employee_rate', 'BPJS JP']] as [$key, $label]) {
                    $amount = round($gross * (float) ($policy['bpjs'][$key] ?? 0) / 100, 2);
                    $deductions += $amount;
                    $this->includeInGrossUp($grossUpAmount, $grossUpBreakdown, 'bpjs_' . $key, null, $label, $amount);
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
            $this->includeInGrossUp($grossUpAmount, $grossUpBreakdown, 'pph21_ter', null, 'PPh21 TER ' . $tax['category'] . ' (' . $tax['rate'] . '%)', (float) $tax['amount']);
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
            $shortageBase = $this->shortageBaseFromItems($items);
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

        if ($grossUpAmount > 0) {
            // Apply the reimbursement after existing deductions and TER. This keeps
            // marked deductions and automatic PPh21 from reducing employee take-home.
            $grossUpAmount = round($grossUpAmount, 2);
            $gross += $grossUpAmount;
            $details[] = [
                'source' => 'payroll_gross_up',
                'description' => 'Penggantian potongan (gross-up)',
                'amount' => $grossUpAmount,
                'metadata' => [
                    'classification' => 'gross_up',
                    'affects_net' => true,
                    'included_deductions' => $grossUpBreakdown,
                ],
            ];
        }

        $net = round($gross - $deductions, 2);
        return [
            'gross' => round($gross, 2),
            'deductions' => round($deductions, 2),
            'net' => $net,
            'employer_contributions' => round($employerContributions, 2),
            'gross_up' => round($grossUpAmount, 2),
            'details' => $details,
            'warnings' => $net < 0 ? ['Net payroll negatif. Draft perlu dikoreksi sebelum finalisasi.'] : [],
            'can_finalize' => $net >= 0 && $blockers === [],
            'can_review' => $blockers === [],
            'blockers' => $blockers,
            'formula_trace' => $evaluation['formula_trace'],
            'shortage_base' => $evaluation['shortage_base'],
            'tax' => $taxSnapshot,
        ];
    }

    /** @return array<string,mixed> */
    private function evaluateCompensationItems(array $input): array
    {
        $items = $input['compensation_items'] ?? [];
        $blockers = [];
        foreach (($input['missing_components'] ?? []) as $missingCode) {
            $blockers[] = ['code' => 'missing_required_component', 'component_code' => (string) $missingCode];
        }
        if (!is_array($items)) {
            $items = [];
        }

        $byCode = [];
        $order = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $code = trim((string) ($item['component_code'] ?? ''));
            if ($code === '') {
                $blockers[] = ['code' => 'component_code_missing'];
                continue;
            }
            if (isset($byCode[$code])) {
                $blockers[] = ['code' => 'duplicate_component_assignment', 'component_code' => $code];
                continue;
            }
            $byCode[$code] = $item;
            $order[] = $code;
        }

        $dependencies = [];
        foreach ($byCode as $code => $item) {
            $formula = $this->formulaType($item);
            $formulaDefinition = SalaryComponentFormulaCatalog::forType($formula);
            $baseCode = (string) ($item['base_component_code'] ?? '');
            if (!empty($formulaDefinition['requires_base_component'])) {
                if ($baseCode === '' || !isset($byCode[$baseCode])) {
                    $blockers[] = ['code' => 'formula_base_component_missing', 'component_code' => $code, 'base_component_code' => $baseCode];
                    $dependencies[$code] = null;
                } else {
                    $dependencies[$code] = $baseCode;
                }
            } else {
                $dependencies[$code] = null;
            }
        }

        $pending = array_fill_keys($order, true);
        $sorted = [];
        while ($pending !== []) {
            $progress = false;
            foreach ($order as $code) {
                if (!isset($pending[$code])) {
                    continue;
                }
                $baseCode = $dependencies[$code] ?? null;
                if ($baseCode === null || !isset($pending[$baseCode])) {
                    $sorted[] = $code;
                    unset($pending[$code]);
                    $progress = true;
                }
            }
            if (!$progress) {
                foreach (array_keys($pending) as $code) {
                    $blockers[] = ['code' => 'formula_dependency_cycle', 'component_code' => $code, 'base_component_code' => $dependencies[$code] ?? null];
                }
                break;
            }
        }

        $details = [];
        $trace = [];
        $evaluatedItems = [];
        $amountByCode = [];
        $gross = 0.0;
        $deductions = 0.0;
        $employerContributions = 0.0;
        $grossUp = 0.0;
        $grossUpBreakdown = [];
        $quantitySources = is_array($input['quantity_sources'] ?? null) ? $input['quantity_sources'] : [];
        $zeroConfirmations = is_array($input['zero_quantity_confirmations'] ?? null) ? $input['zero_quantity_confirmations'] : [];

        foreach ($sorted as $code) {
            $item = $byCode[$code];
            $formula = $this->formulaType($item);
            $formulaDefinition = SalaryComponentFormulaCatalog::forType($formula);
            $traceKind = (string) ($formulaDefinition['trace_kind'] ?? 'snapshot');
            $nominal = max(0.0, (float) ($item['amount'] ?? 0));
            $rate = $nominal;
            $amount = $rate;
            $quantity = null;
            $unit = null;
            $source = null;
            $baseCode = null;
            $baseAmount = null;
            $targetQuantity = null;
            $monthlyNominal = null;
            $zeroConfirmation = null;
            $rateLabel = number_format($rate, 2, '.', '');

            if (!array_key_exists($formula, SalaryComponentFormulaCatalog::all()) && $formula !== 'legacy_amount') {
                $blockers[] = ['code' => 'formula_type_invalid', 'component_code' => $code, 'formula_type' => $formula];
                continue;
            }

            if ($traceKind === 'paid_minutes') {
                $monthlyNominal = $nominal;
                if (array_key_exists('paid_minutes', $input)) {
                    $targetMinutes = max(1, (int) ($input['paid_minutes_target'] ?? PaidMinutesResolver::MONTHLY_MINUTES));
                    $paidMinutes = min(max(0, (int) $input['paid_minutes']), $targetMinutes);
                    $paidSource = $quantitySources['paid_minutes'] ?? null;
                    if (is_array($paidSource)) {
                        if (($paidSource['status'] ?? '') !== 'valid' || ($paidSource['unit'] ?? '') !== 'minute'
                            || (float) ($paidSource['quantity'] ?? -1) !== (float) $paidMinutes
                            || empty($paidSource['source_hash']) || empty($paidSource['source_period'])
                            || !array_key_exists('source_ids', $paidSource)
                        ) {
                            $blockers[] = ['code' => 'paid_minutes_source_invalid', 'component_code' => $code];
                            continue;
                        }
                        $source = $paidSource;
                    } elseif (array_key_exists('quantity_sources', $input)) {
                        $blockers[] = ['code' => 'paid_minutes_source_unavailable', 'component_code' => $code];
                        continue;
                    }
                    $quantity = $paidMinutes;
                    $targetQuantity = $targetMinutes;
                    $unit = 'minute';
                    $amount = round($monthlyNominal * $paidMinutes / $targetMinutes, 2);
                }
                $rateLabel = number_format($monthlyNominal, 2, '.', '') . ' / bulan';
            } elseif ($traceKind === 'percentage') {
                $baseCode = (string) ($item['base_component_code'] ?? '');
                if ($baseCode === '' || !array_key_exists($baseCode, $amountByCode)) {
                    $blockers[] = ['code' => 'formula_base_component_missing', 'component_code' => $code, 'base_component_code' => $baseCode];
                    continue;
                }
                $baseAmount = (float) $amountByCode[$baseCode];
                $quantity = $baseAmount;
                $unit = 'currency';
                $amount = round($baseAmount * $rate / 100, 2);
                $rateLabel = number_format($rate, 2, '.', '') . '%';
            } elseif ($traceKind === 'quantity') {
                $sourceCode = (string) ($item['quantity_source_code'] ?? $formulaDefinition['default_quantity_source_code'] ?? '');
                $source = $quantitySources[$sourceCode] ?? null;
                if (!is_array($source) || ($source['status'] ?? '') !== 'valid') {
                    if (!empty($formulaDefinition['quantity_source_context_optional']) && !array_key_exists('quantity_sources', $input)) {
                        continue;
                    }
                    $blockers[] = ['code' => 'quantity_source_unavailable', 'component_code' => $code, 'source_code' => $sourceCode];
                    continue;
                }
                $expectedUnit = (string) ($formulaDefinition['quantity_unit'] ?? '');
                if ($expectedUnit === '') {
                    $blockers[] = ['code' => 'formula_definition_invalid', 'component_code' => $code, 'formula_type' => $formula];
                    continue;
                }
                if (($source['unit'] ?? null) !== $expectedUnit) {
                    $blockers[] = ['code' => 'unit_mismatch', 'component_code' => $code, 'source_code' => $sourceCode, 'expected_unit' => $expectedUnit, 'actual_unit' => $source['unit'] ?? null];
                    continue;
                }
                $quantity = (float) ($source['quantity'] ?? -1);
                if (!is_finite($quantity) || $quantity < 0 || empty($source['source_hash']) || empty($source['source_period']) || !array_key_exists('source_ids', $source)) {
                    $blockers[] = ['code' => 'quantity_source_invalid', 'component_code' => $code, 'source_code' => $sourceCode];
                    continue;
                }
                if ($quantity === 0.0) {
                    $confirmation = $zeroConfirmations[$code] ?? null;
                    if (!is_array($confirmation)
                        || (int) ($confirmation['confirmed_by'] ?? 0) <= 0
                        || trim((string) ($confirmation['confirmed_at'] ?? '')) === ''
                        || !hash_equals((string) $source['source_hash'], (string) ($confirmation['source_hash'] ?? ''))
                    ) {
                        $blockers[] = ['code' => 'zero_quantity_confirmation_required', 'component_code' => $code, 'source_code' => $sourceCode, 'source_hash' => $source['source_hash']];
                        continue;
                    }
                    $zeroConfirmation = [
                        'confirmed_by' => (int) $confirmation['confirmed_by'],
                        'confirmed_at' => (string) $confirmation['confirmed_at'],
                        'source_hash' => (string) $confirmation['source_hash'],
                    ];
                }
                $unit = $expectedUnit;
                $amount = round($rate * $quantity, 2);
                $rateLabel = number_format($rate, 2, '.', '') . ' / ' . $unit;
            } elseif (!in_array($traceKind, ['monthly_fixed', 'snapshot'], true)) {
                $blockers[] = ['code' => 'formula_type_invalid', 'component_code' => $code, 'formula_type' => $formula];
                continue;
            }

            $amount = round(max(0.0, $amount), 2);
            $amountByCode[$code] = $amount;
            $evaluatedItems[] = array_merge($item, ['amount' => $amount]);
            $description = (string) ($item['component_name'] ?? $code);
            if (!empty($item['level_name'])) {
                $description .= ' - ' . $item['level_name'];
            }
            $treatment = (string) ($item['treatment'] ?? 'employee_earning');
            $type = (string) ($item['type'] ?? 'earning');
            $basisKind = (string) ($formulaDefinition['basis_kind'] ?? 'snapshot');
            $basis = $basisKind === 'component'
                ? 'component:' . (string) ($item['base_component_code'] ?? '')
                : ($basisKind === 'snapshot' ? (string) ($item['calculation_basis'] ?? $formula) : $basisKind);
            $formulaRow = [
                'component_code' => $code,
                'component_name' => $description,
                'formula_type' => $formula,
                'formula' => (string) ($formulaDefinition['formula_expression'] ?? 'assigned amount'),
                'basis' => $basis,
                'rate' => $rate,
                'rate_label' => $rateLabel,
                'quantity' => $quantity,
                'unit' => $unit,
                'target_quantity' => $targetQuantity,
                'target_unit' => $targetQuantity !== null ? 'minute' : null,
                'monthly_nominal' => $monthlyNominal,
                'base_component_code' => $baseCode,
                'base_amount' => $baseAmount,
                'amount' => $amount,
                'assignment_id' => isset($item['assignment_id']) ? (int) $item['assignment_id'] : (isset($item['source_id']) ? (int) $item['source_id'] : null),
                'component_version_id' => isset($item['component_version_id']) ? (int) $item['component_version_id'] : null,
                'assignment_component_version_id' => isset($item['assignment_component_version_id']) ? (int) $item['assignment_component_version_id'] : null,
                'component_version_no' => isset($item['component_version_no']) ? (int) $item['component_version_no'] : null,
                'component_effective_from' => $item['component_effective_from'] ?? null,
                'assignment_effective_from' => $item['effective_from'] ?? null,
                'assignment_effective_until' => $item['effective_until'] ?? null,
                'source_code' => isset($item['quantity_source_code']) ? (string) $item['quantity_source_code'] : ($traceKind === 'paid_minutes' ? 'paid_minutes' : null),
                'source_period' => $source['source_period'] ?? null,
                'source_ids' => $source['source_ids'] ?? [],
                'cutoff' => $source['cutoff'] ?? null,
                'validated_at' => $source['validated_at'] ?? null,
                'approved_at' => $source['approved_at'] ?? null,
                'source_hash' => $source['source_hash'] ?? null,
                'zero_confirmation' => $zeroConfirmation,
            ];
            $trace[] = $formulaRow;
            $detail = [
                'source' => (string) ($item['source_type'] ?? 'salary_compensation'),
                'source_id' => isset($item['source_id']) ? (int) $item['source_id'] : null,
                'component_id' => isset($item['component_id']) ? (int) $item['component_id'] : null,
                'description' => $description,
                'amount' => $amount,
                'quantity' => $quantity,
                'rate' => $rate,
                'metadata' => array_merge($formulaRow, [
                    'category' => (string) ($item['category'] ?? 'other'),
                    'taxable' => (int) ($item['taxable'] ?? 0),
                    'include_in_gross_up' => (int) ($item['include_in_gross_up'] ?? 0),
                    'treatment' => $treatment,
                    'effective_from' => $item['effective_from'] ?? null,
                    'effective_until' => $item['effective_until'] ?? null,
                    'calculation_basis' => (string) ($item['calculation_basis'] ?? 'monthly'),
                    'affects_net' => true,
                ]),
            ];

            if ($treatment === 'employer_contribution') {
                $employerContributions += $amount;
                $detail['metadata']['affects_net'] = false;
                $detail['metadata']['classification'] = 'employer_contribution';
            } elseif ($type === 'deduction' || $treatment === 'employee_deduction') {
                $deductions += $amount;
                if (!empty($item['include_in_gross_up'])) {
                    $this->includeInGrossUp($grossUp, $grossUpBreakdown, (string) ($item['source_type'] ?? 'salary_compensation'), isset($item['component_id']) ? (int) $item['component_id'] : null, $description, $amount);
                    $detail['metadata']['included_in_gross_up'] = true;
                }
                $detail['amount'] = -$amount;
                $detail['metadata']['classification'] = 'employee_deduction';
            } else {
                $gross += $amount;
                $detail['metadata']['classification'] = 'employee_earning';
            }
            $details[] = $detail;
        }

        return [
            'details' => $details,
            'gross' => round($gross, 2),
            'deductions' => round($deductions, 2),
            'employer_contributions' => round($employerContributions, 2),
            'gross_up' => round($grossUp, 2),
            'gross_up_breakdown' => $grossUpBreakdown,
            'formula_trace' => $trace,
            'shortage_base' => round($this->shortageBaseFromItems($evaluatedItems), 2),
            'blockers' => $blockers,
            'evaluated_items' => $evaluatedItems,
        ];
    }

    private function formulaType(array $item): string
    {
        $formula = trim((string) ($item['formula_type'] ?? ''));
        if ($formula !== '') {
            return $formula;
        }
        return SalaryComponentFormulaCatalog::defaultPayrollTypeForCategory((string) ($item['category'] ?? ''));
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

    /** @param list<array{source:string,component_id:?int,description:string,amount:float}> $breakdown */
    private function includeInGrossUp(float &$grossUpAmount, array &$breakdown, string $source, ?int $componentId, string $description, float $amount): void
    {
        if ($amount <= 0) {
            return;
        }
        $grossUpAmount += $amount;
        $breakdown[] = [
            'source' => $source,
            'component_id' => $componentId,
            'description' => $description,
            'amount' => round($amount, 2),
        ];
    }
}
