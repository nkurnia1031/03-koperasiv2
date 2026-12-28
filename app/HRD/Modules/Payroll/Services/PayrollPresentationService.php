<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Modules\Payroll\Components\SalaryComponentFormulaCatalog;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;

/** Read-only view models for calculation runs and immutable final slips. */
final class PayrollPresentationService
{
    public function __construct(private readonly PayrollRepository $repository)
    {
    }

    /** @return array<string,mixed> */
    public function calculationRunsForPeriod(int $periodId): array
    {
        $period = $this->repository->period($periodId);
        if ($period === null) {
            return ['active' => null, 'latest' => null, 'active_employees' => [], 'latest_employees' => []];
        }

        $activeRunId = (int) ($period->active_calculation_run_id ?? 0);
        $activeRun = $activeRunId > 0 ? $this->repository->calculationRunById($activeRunId) : null;
        $latestRun = $this->repository->latestCalculationRun($periodId);

        return [
            'active' => $this->runSummary($activeRun),
            'latest' => $this->runSummary($latestRun),
            'active_employees' => $this->runEmployees($activeRun),
            'latest_employees' => $activeRun !== null && $latestRun !== null && (int) $activeRun->id === (int) $latestRun->id
                ? $this->runEmployees($activeRun)
                : $this->runEmployees($latestRun),
        ];
    }

    /** @return list<array<string,int|string>> */
    public function lateOvertimeCandidatesForPeriod(int $periodId): array
    {
        $period = $this->repository->period($periodId);
        if ($period === null) {
            return [];
        }

        return array_map(static fn (object $row): array => [
            'id' => (int) ($row->id ?? 0),
            'employee_id' => (int) ($row->employee_id ?? 0),
            'employee_number' => (string) ($row->employee_number ?? ''),
            'work_date' => (string) ($row->work_date ?? ''),
            'approved_at' => (string) ($row->approved_at ?? ''),
            'eligible_minutes' => (int) ($row->eligible_minutes ?? 0),
            'allocated_period_id' => isset($row->allocated_period_id) ? (int) $row->allocated_period_id : null,
            'allocated_review_required' => (int) ($row->allocated_review_required ?? 0),
        ], $this->repository->lateApprovedOvertimeCandidatesForPeriod($period));
    }

    /** @return array{employee_details:list<array<string,mixed>>,employee_earnings:list<array<string,mixed>>,employee_deductions:list<array<string,mixed>>,employer_contributions:list<array<string,mixed>>,formula_trace:list<array<string,mixed>>} */
    public function finalSlipDetails(mixed $snapshot): array
    {
        $payload = $this->toArray($snapshot);
        $source = $this->toArray($payload['source'] ?? []);
        $input = $this->toArray($source['input'] ?? []);
        $employeeDetails = [];
        $employeeEarnings = [];
        $employeeDeductions = [];
        $employerContributions = [];
        $componentNames = [];

        foreach (($payload['details'] ?? []) as $detail) {
            if (!is_array($detail)) {
                continue;
            }
            $metadata = $this->toArray($detail['metadata'] ?? []);
            $code = (string) ($metadata['component_code'] ?? '');
            $name = (string) ($metadata['component_name'] ?? '');
            if ($code !== '' && $name !== '') {
                $componentNames[$code] = $name;
            }
        }

        foreach (($payload['details'] ?? []) as $detail) {
            if (!is_array($detail)) {
                continue;
            }

            $metadata = $this->toArray($detail['metadata'] ?? []);
            $detail['metadata'] = $metadata;
            $baseCode = (string) ($metadata['base_component_code'] ?? '');
            if ($baseCode !== '' && isset($componentNames[$baseCode])) {
                $metadata['base_component_name'] = $componentNames[$baseCode];
            }
            $detail['formula_expression'] = $this->formulaExpression($metadata, $detail);
            $detail['metadata'] = $metadata;
            $detail['source_summary'] = $this->sourceSummary($metadata);
            $classification = (string) ($metadata['classification'] ?? '');
            $treatment = (string) ($metadata['treatment'] ?? '');

            if ($classification === 'employer_contribution' || $treatment === 'employer_contribution') {
                $employerContributions[] = $detail;
            } else {
                $employeeDetails[] = $detail;
                $isEmployeeDeduction = $classification === 'employee_deduction'
                    || $treatment === 'employee_deduction'
                    || ($classification === '' && $treatment === '' && (float) ($detail['amount'] ?? 0) < 0);
                if ($isEmployeeDeduction) {
                    $employeeDeductions[] = $detail;
                } else {
                    $employeeEarnings[] = $detail;
                }
            }
        }

        $hasTaxDetail = false;
        foreach ($payload['details'] ?? [] as $detail) {
            if (is_array($detail) && ($detail['source'] ?? '') === 'pph21_ter') {
                $hasTaxDetail = true;
                break;
            }
        }
        $formulaTrace = [];
        $traces = $input['formula_trace'] ?? $payload['formula_trace'] ?? [];
        foreach (is_array($traces) ? $traces : [] as $trace) {
            if (!is_array($trace)) {
                continue;
            }
            if ($hasTaxDetail && ($trace['component_code'] ?? '') === 'pph21_ter') {
                continue;
            }
            $baseCode = (string) ($trace['base_component_code'] ?? '');
            if ($baseCode !== '' && isset($componentNames[$baseCode])) {
                $trace['base_component_name'] = $componentNames[$baseCode];
            }
            $trace['formula_expression'] = $this->formulaExpression($trace);
            $trace['source_summary'] = $this->sourceSummary($trace);
            $formulaTrace[] = $trace;
        }

        foreach ($payload['details'] ?? [] as $detail) {
            if (!is_array($detail)) {
                continue;
            }
            $metadata = $this->toArray($detail['metadata'] ?? []);
            if (($metadata['classification'] ?? '') === 'gross_up') {
                $formulaTrace[] = [
                    'component_code' => 'payroll_gross_up',
                    'component_name' => (string) ($detail['description'] ?? 'Penggantian potongan (gross-up)'),
                    'formula_type' => 'gross_up',
                    'classification' => 'gross_up',
                    'amount' => (float) ($detail['amount'] ?? 0),
                    'included_deductions' => is_array($metadata['included_deductions'] ?? null) ? $metadata['included_deductions'] : [],
                    'formula_expression' => $this->formulaExpression([
                        'classification' => 'gross_up',
                        'included_deductions' => $metadata['included_deductions'] ?? [],
                        'amount' => $detail['amount'] ?? 0,
                    ]),
                    'source_summary' => [],
                ];
            }
            if (($detail['source'] ?? '') === 'pph21_ter') {
                $formulaTrace[] = $this->pph21Trace($detail, $input, $payload['details'] ?? []);
            }
        }

        return [
            'employee_details' => $employeeDetails,
            'employee_earnings' => $employeeEarnings,
            'employee_deductions' => $employeeDeductions,
            'employer_contributions' => $employerContributions,
            'formula_trace' => $formulaTrace,
        ];
    }

    /** @return array<string,mixed>|null */
    private function runSummary(?object $run): ?array
    {
        if ($run === null) {
            return null;
        }

        $blockers = $this->toArray($run->blockers_payload ?? null);

        return [
            'run_id' => (int) $run->id,
            'revision' => (int) ($run->revision_no ?? 0),
            'status' => (string) ($run->status ?? 'unknown'),
            'operation' => (string) ($run->operation ?? ''),
            'expected_revision' => isset($run->expected_revision) ? (int) $run->expected_revision : null,
            'requested_at' => (string) ($run->requested_at ?? ''),
            'completed_at' => (string) ($run->completed_at ?? ''),
            'input_hash' => (string) ($run->input_hash ?? ''),
            'source_hash' => (string) ($run->source_hash ?? ''),
            'blocker_count' => count($blockers),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    private function runEmployees(?object $run): array
    {
        if ($run === null) {
            return [];
        }

        $employees = [];
        foreach ($this->repository->calculationRunEmployees((int) $run->id) as $row) {
            $input = $this->toArray($row->input_payload ?? null);
            $detailsPayload = $this->toArray($row->details_payload ?? null);
            $blockers = $this->toArray($row->blockers_payload ?? null);
            $details = is_array($detailsPayload['details'] ?? null) ? $detailsPayload['details'] : [];
            $quantitySources = $this->quantitySources($input['quantity_sources'] ?? []);
            $sourcesByCode = [];
            foreach ($quantitySources as $source) {
                $sourcesByCode[$source['code']] = $source;
            }
            $employerDetails = [];
            $grossUpTraces = [];
            $taxTraces = [];
            $componentNames = [];
            foreach ($details as $detail) {
                if (!is_array($detail)) {
                    continue;
                }
                $metadata = $this->toArray($detail['metadata'] ?? []);
                $componentCode = (string) ($metadata['component_code'] ?? '');
                $componentName = (string) ($metadata['component_name'] ?? '');
                if ($componentCode !== '' && $componentName !== '') {
                    $componentNames[$componentCode] = $componentName;
                }
                if (($metadata['classification'] ?? '') === 'employer_contribution'
                    || ($metadata['treatment'] ?? '') === 'employer_contribution') {
                    $employerDetails[] = $detail;
                }
                if (($metadata['classification'] ?? '') === 'gross_up') {
                    $grossUpTraces[] = [
                        'component_code' => 'payroll_gross_up',
                        'component_name' => (string) ($detail['description'] ?? 'Penggantian potongan (gross-up)'),
                        'formula_type' => 'gross_up',
                        'classification' => 'gross_up',
                        'amount' => (float) ($detail['amount'] ?? 0),
                        'included_deductions' => is_array($metadata['included_deductions'] ?? null) ? $metadata['included_deductions'] : [],
                        'source_code' => 'Potongan karyawan yang ditandai',
                        'source_ids' => [],
                        'unit' => '',
                    ];
                }
                if (($detail['source'] ?? '') === 'pph21_ter') {
                    $taxTraces[] = $this->pph21Trace($detail, $input, $details);
                }
            }
            $formulaTrace = [];
            $componentTraces = is_array($detailsPayload['formula_trace'] ?? null) ? $detailsPayload['formula_trace'] : [];
            if ($taxTraces !== []) {
                $componentTraces = array_values(array_filter(
                    $componentTraces,
                    static fn (mixed $trace): bool => !is_array($trace) || ($trace['component_code'] ?? '') !== 'pph21_ter'
                ));
            }
            foreach (array_merge($componentTraces, $taxTraces, $grossUpTraces) as $trace) {
                if (!is_array($trace)) {
                    continue;
                }
                $trace['formula_expression'] = $this->formulaExpression($trace);
                $formulaDefinition = SalaryComponentFormulaCatalog::forType((string) ($trace['formula_type'] ?? ''));
                $trace['rate_suffix'] = (string) ($formulaDefinition['amount_suffix'] ?? '');
                $baseCode = (string) ($trace['base_component_code'] ?? '');
                if ($baseCode !== '' && isset($componentNames[$baseCode])) {
                    $trace['base_component_name'] = $componentNames[$baseCode];
                    $trace['formula_expression'] = $this->formulaExpression($trace);
                }
                $traceSummary = $this->sourceSummary($trace);
                $providerSource = $sourcesByCode[(string) ($trace['source_code'] ?? '')] ?? [];
                foreach (['status', 'period', 'cutoff', 'source_ids', 'source_hash', 'quantity', 'unit'] as $key) {
                    if (empty($traceSummary[$key]) && !empty($providerSource[$key])) {
                        $traceSummary[$key] = $providerSource[$key];
                    }
                }
                $trace['source_summary'] = $traceSummary;
                $formulaTrace[] = $trace;
            }

            $employeeId = (int) $row->employee_id;
            $employees[$employeeId] = [
                'employee_id' => $employeeId,
                'status' => (string) ($row->status ?? 'unknown'),
                'gross' => (float) ($row->gross ?? 0),
                'deductions' => (float) ($row->deductions ?? 0),
                'net' => (float) ($row->net ?? 0),
                'employer_contributions' => (float) ($row->employer_contributions ?? 0),
                'captured_at' => (string) ($row->captured_at ?? ''),
                'source_hash' => (string) ($row->source_hash ?? ''),
                'formula_trace' => $formulaTrace,
                'details' => $details,
                'employer_contribution_details' => $employerDetails,
                'quantity_sources' => $quantitySources,
                'blockers' => $this->blockerMessages($blockers),
                'zero_confirmation_actions' => $this->zeroConfirmationActions(
                    (int) $run->id,
                    (int) ($run->revision_no ?? 0),
                    $employeeId,
                    $input,
                    $blockers
                ),
            ];
        }

        return $employees;
    }

    /** @return list<array<string,int|string|bool>> */
    private function zeroConfirmationActions(int $runId, int $revision, int $employeeId, array $input, array $blockers): array
    {
        $zeroBlockers = array_values(array_filter(
            $blockers,
            static fn (mixed $blocker): bool => is_array($blocker)
                && ($blocker['code'] ?? '') === 'zero_quantity_confirmation_required'
        ));
        if ($zeroBlockers === []) {
            return [];
        }

        $itemsByCode = [];
        foreach (($input['compensation_items'] ?? []) as $item) {
            if (is_array($item)) {
                $itemsByCode[(string) ($item['component_code'] ?? '')] = $item;
            }
        }

        $confirmations = [];
        foreach ($this->repository->zeroConfirmationsForRun($runId, $employeeId) as $confirmation) {
            $key = implode('|', [
                (string) ($confirmation->component_code ?? ''),
                (string) ($confirmation->source_code ?? ''),
                (string) ($confirmation->source_hash ?? ''),
            ]);
            $confirmations[$key] = $confirmation;
        }

        $actions = [];
        foreach ($zeroBlockers as $blocker) {
            $componentCode = (string) ($blocker['component_code'] ?? '');
            $sourceCode = (string) ($blocker['source_code'] ?? '');
            $sourceHash = (string) ($blocker['source_hash'] ?? '');
            $item = $itemsByCode[$componentCode] ?? null;
            $source = $input['quantity_sources'][$sourceCode] ?? null;
            if (!is_array($item)
                || (string) ($item['quantity_source_code'] ?? '') !== $sourceCode
                || !is_array($source)
                || ($source['status'] ?? '') !== 'valid'
                || (float) ($source['quantity'] ?? -1) !== 0.0
                || !hash_equals((string) ($source['source_hash'] ?? ''), $sourceHash)
            ) {
                continue;
            }

            $confirmation = $confirmations[implode('|', [$componentCode, $sourceCode, $sourceHash])] ?? null;
            $actions[] = [
                'employee_id' => $employeeId,
                'component_code' => $componentCode,
                'component_name' => (string) ($item['component_name'] ?? $componentCode),
                'source_code' => $sourceCode,
                'source_hash' => $sourceHash,
                'revision' => $revision,
                'confirmed' => $confirmation !== null,
                'confirmed_by' => (int) ($confirmation->actor_id ?? 0),
                'confirmed_at' => (string) ($confirmation->confirmed_at ?? ''),
            ];
        }

        return $actions;
    }

    /** @return list<array<string,mixed>> */
    private function quantitySources(mixed $sources): array
    {
        if (!is_array($sources)) {
            return [];
        }

        $result = [];
        foreach ($sources as $code => $source) {
            if (!is_array($source)) {
                continue;
            }
            $metadata = $this->toArray($source['source_metadata'] ?? []);
            $result[] = [
                'code' => (string) $code,
                'status' => (string) ($source['status'] ?? 'unavailable'),
                'quantity' => $source['quantity'] ?? null,
                'unit' => (string) ($source['unit'] ?? ''),
                'period' => $source['source_period'] ?? $metadata['source_period'] ?? null,
                'cutoff' => $source['cutoff'] ?? $metadata['cutoff'] ?? null,
                'source_ids' => is_array($source['source_ids'] ?? null) ? $source['source_ids'] : [],
                'source_hash' => (string) ($source['source_hash'] ?? ''),
            ];
        }

        return $result;
    }

    /** @return list<string> */
    private function blockerMessages(array $blockers): array
    {
        $messages = [];
        foreach ($blockers as $blocker) {
            if (!is_array($blocker)) {
                continue;
            }
            $code = (string) ($blocker['code'] ?? 'payroll_blocker');
            if ($code === 'missing_mandatory_components') {
                $names = array_map($this->componentName(...), (array) ($blocker['component_codes'] ?? []));
                $messages[] = 'Komponen wajib belum lengkap: ' . implode(', ', $names) . '.';
            } elseif ($code === 'zero_quantity_confirmation_required') {
                $messages[] = 'Kuantitas nol untuk ' . $this->componentName((string) ($blocker['component_code'] ?? '')) . ' perlu dikonfirmasi Bendahara.';
            } elseif ($code === 'quantity_source_unavailable' || $code === 'quantity_source_invalid') {
                $messages[] = 'Sumber kuantitas untuk ' . $this->componentName((string) ($blocker['component_code'] ?? '')) . ' belum tervalidasi.';
            } elseif ($code === 'formula_base_component_missing') {
                $messages[] = 'Komponen dasar formula ' . $this->componentName((string) ($blocker['component_code'] ?? '')) . ' belum tersedia.';
            } else {
                $messages[] = ucfirst(str_replace('_', ' ', $code)) . '.';
            }
        }

        return array_values(array_unique($messages));
    }

    private function componentName(string $code): string
    {
        return match ($code) {
            'base_salary' => 'Gaji Pokok',
            'position_allowance' => 'Tunjangan Jabatan',
            'attendance_allowance' => 'Tunjangan Kehadiran',
            'overtime_rate' => 'Tarif Lembur',
            default => $code !== '' ? $code : 'komponen payroll',
        };
    }

    private function formulaExpression(array $trace, array $detail = []): string
    {
        $amount = $this->rupiah($trace['amount'] ?? $detail['amount'] ?? 0);
        $formula = (string) ($trace['formula_type'] ?? '');
        $traceKind = (string) (SalaryComponentFormulaCatalog::forType($formula)['trace_kind'] ?? 'snapshot');

        if (($trace['classification'] ?? '') === 'gross_up') {
            $count = count((array) ($trace['included_deductions'] ?? []));
            $sources = $count > 0 ? $count . ' potongan yang ditandai' : 'potongan yang ditandai';
            return 'Penggantian ' . $sources . ' setelah TER = ' . $amount;
        }

        if ($traceKind === 'percentage') {
            $baseCode = trim((string) ($trace['base_component_name'] ?? ''));
            if ($baseCode === '') {
                $baseCode = $this->componentName((string) ($trace['base_component_code'] ?? ''));
            }
            return $this->number($trace['rate'] ?? 0) . '% × ' . $baseCode . ' (' . $this->rupiah($trace['base_amount'] ?? 0) . ') / 100 = ' . $amount;
        }
        if ($traceKind === 'paid_minutes') {
            return $this->rupiah($trace['monthly_nominal'] ?? 0) . ' × ' . $this->number($trace['quantity'] ?? 0)
                . ' / ' . $this->number($trace['target_quantity'] ?? 0) . ' menit = ' . $amount;
        }
        if ($traceKind === 'quantity') {
            $unit = (string) ($trace['unit'] ?? '');
            $quantity = $trace['quantity'] ?? 0;
            return $this->rupiah($trace['rate'] ?? 0) . ' / ' . $unit . ' × ' . $this->number($quantity) . ' ' . $unit . ' = ' . $amount;
        }
        if ($traceKind === 'monthly_fixed') {
            return 'Tarif bulanan ' . $amount;
        }

        return (string) ($trace['formula'] ?? 'Nilai snapshot ' . $amount);
    }

    /** @param list<array<string,mixed>> $details @return array<string,mixed> */
    private function pph21Trace(array $detail, array $input, array $details): array
    {
        $metadata = $this->toArray($detail['metadata'] ?? []);
        $taxableBase = $this->taxableEarningsBase($input, $details);
        $rate = (float) ($metadata['rate_percent'] ?? 0);
        $taxAmount = abs((float) ($detail['amount'] ?? 0));
        $status = $taxableBase === null ? 'basis_unavailable' : 'calculated';
        $expression = $taxableBase === null
            ? 'Basis TER tidak tersedia pada snapshot; nominal PPh21 tersimpan ' . $this->rupiah($taxAmount)
            : $this->rupiah($taxableBase) . ' × ' . $this->number($rate) . '% = ' . $this->rupiah($taxAmount);

        return [
            'component_code' => 'pph21_ter',
            'component_name' => (string) ($detail['description'] ?? 'PPh21 TER'),
            'formula_type' => 'pph21_ter',
            'formula' => $expression,
            'formula_expression' => $expression,
            'amount' => $taxAmount,
            'rate' => $rate,
            'source_code' => 'pph21_ter',
            'source_status' => $status,
            'source_ids' => [],
            'unit' => '',
            'source_summary' => [
                'code' => 'pph21_ter',
                'status' => $status,
                'rate_percent' => $rate,
                'effective_from' => (string) ($metadata['effective_from'] ?? ''),
                'effective_until' => (string) ($metadata['effective_until'] ?? ''),
                'tax_rule_version_id' => $metadata['tax_rule_version_id'] ?? null,
                'tax_source_version' => (string) ($metadata['source_version'] ?? ''),
                'tax_source_reference' => (string) ($metadata['source_reference'] ?? ''),
                'tax_approved_by' => $metadata['approved_by'] ?? null,
                'tax_approved_at' => (string) ($metadata['approved_at'] ?? ''),
                'tax_version_effective_from' => (string) ($metadata['version_effective_from'] ?? ''),
            ],
        ];
    }

    /** @param list<array<string,mixed>> $details */
    private function taxableEarningsBase(array $input, array $details): ?float
    {
        $items = $input['compensation_items'] ?? null;
        if (!is_array($items) || $items === []) {
            return null;
        }

        $taxableCodes = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $code = trim((string) ($item['component_code'] ?? ''));
            if ($code === '') {
                return null;
            }
            $type = (string) ($item['type'] ?? 'earning');
            $treatment = (string) ($item['treatment'] ?? 'employee_earning');
            if ($type === 'deduction' || $treatment === 'employee_deduction' || $treatment === 'employer_contribution') {
                continue;
            }
            if (!array_key_exists('taxable', $item) || (int) $item['taxable'] === 1) {
                $taxableCodes[$code] = true;
            }
        }

        $foundCodes = [];
        $taxableBase = 0.0;
        foreach ($details as $earning) {
            if (!is_array($earning)) {
                continue;
            }
            $earningMetadata = $this->toArray($earning['metadata'] ?? []);
            $code = trim((string) ($earningMetadata['component_code'] ?? ''));
            if ($code === '' || !isset($taxableCodes[$code])) {
                continue;
            }
            if (in_array((string) ($earningMetadata['classification'] ?? ''), ['employee_deduction', 'employer_contribution'], true)
                || in_array((string) ($earningMetadata['treatment'] ?? ''), ['employee_deduction', 'employer_contribution'], true)) {
                return null;
            }
            $taxableBase += (float) ($earning['amount'] ?? 0);
            $foundCodes[$code] = true;
        }
        if (array_diff_key($taxableCodes, $foundCodes) !== []) {
            return null;
        }

        return round($taxableBase, 2);
    }

    /** @return array<string,mixed> */
    private function sourceSummary(array $trace): array
    {
        return [
            'code' => (string) ($trace['source_code'] ?? ''),
            'status' => (string) ($trace['source_status'] ?? ''),
            'quantity' => $trace['quantity'] ?? null,
            'unit' => (string) ($trace['unit'] ?? ''),
            'period' => $trace['source_period'] ?? null,
            'cutoff' => $trace['cutoff'] ?? null,
            'source_ids' => is_array($trace['source_ids'] ?? null) ? $trace['source_ids'] : [],
            'source_hash' => (string) ($trace['source_hash'] ?? ''),
        ];
    }

    private function rupiah(mixed $value): string
    {
        return 'Rp ' . $this->number($value);
    }

    private function number(mixed $value): string
    {
        return number_format((float) $value, 2, ',', '.');
    }

    /** @return array<string,mixed> */
    private function toArray(mixed $payload): array
    {
        if (is_array($payload)) {
            return $payload;
        }
        if (is_object($payload)) {
            return json_decode(json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}', true) ?: [];
        }
        if (!is_string($payload) || trim($payload) === '') {
            return [];
        }

        return json_decode($payload, true) ?: [];
    }
}
