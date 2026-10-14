<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

final class EffectiveCompensationResolver
{
    private const REQUIRED_COMPONENTS = [
        'base_salary',
        'position_allowance',
        'attendance_allowance',
        'overtime_rate',
    ];

    /**
     * @param list<object> $assignments
     * @param array<string,array{is_enabled:bool,effective_from?:string,actor_id?:int,created_at?:string}> $globalStatuses
     * @return array{items:list<array<string,mixed>>,snapshot:array<string,mixed>,assigned_contribution_categories:array<string,bool>,shortage_base:string,missing_components:list<string>,missing_base_salary:bool,is_complete:bool}
     */
    public function resolve(object $employee, array $assignments, string $periodStart, ?string $periodEnd = null, array $globalStatuses = []): array
    {
        $periodEnd ??= $periodStart;
        $assignments = $this->selectPeriodAssignments($assignments, $periodStart, $periodEnd);
        foreach ($globalStatuses as $code => &$status) {
            $status['is_enabled'] = $code === 'base_salary' || (bool) ($status['is_enabled'] ?? true);
        }
        unset($status);
        if (!isset($globalStatuses['base_salary'])) {
            $globalStatuses['base_salary'] = ['is_enabled' => true, 'effective_from' => '1900-01-01', 'actor_id' => 0, 'created_at' => ''];
        }
        $assignments = array_values(array_filter($assignments, static function (object $assignment) use ($globalStatuses): bool {
            $code = (string) ($assignment->component_code ?? '');
            return !isset($globalStatuses[$code]) || (bool) $globalStatuses[$code]['is_enabled'];
        }));
        $items = [];
        $assignedContributionCategories = ['bpjs' => false, 'jamsostek' => false];

        foreach ($assignments as $assignment) {
            $item = $this->assignmentItem($assignment);
            $items[] = $item;

            $category = $item['category'];
            if (array_key_exists($category, $assignedContributionCategories)) {
                $assignedContributionCategories[$category] = true;
            }
        }
        $assignedCodes = array_fill_keys(array_column($items, 'component_code'), true);
        $hasBaseSalary = isset($assignedCodes['base_salary'])
            && (bool) array_filter($items, static fn (array $item): bool => $item['component_code'] === 'base_salary' && (float) $item['amount'] > 0);
        $missingComponents = array_values(array_filter(self::REQUIRED_COMPONENTS, static function (string $code) use ($assignedCodes, $hasBaseSalary, $globalStatuses): bool {
            if ($code !== 'base_salary' && isset($globalStatuses[$code]) && !$globalStatuses[$code]['is_enabled']) {
                return false;
            }
            return !isset($assignedCodes[$code]) || ($code === 'base_salary' && !$hasBaseSalary);
        }));

        $snapshotItems = array_map(static function (array $item): array {
            return [
                'assignment_id' => $item['assignment_id'],
                'component_id' => $item['component_id'],
                'component_version_id' => $item['component_version_id'],
                'assignment_component_version_id' => $item['assignment_component_version_id'],
                'component_version_no' => $item['component_version_no'],
                'component_effective_from' => $item['component_effective_from'],
                'component_code' => $item['component_code'],
                'component_name' => $item['component_name'],
                'category' => $item['category'],
                'type' => $item['type'],
                'taxable' => $item['taxable'],
                'include_in_gross_up' => $item['include_in_gross_up'],
                'calculation_basis' => $item['calculation_basis'],
                'formula_type' => $item['formula_type'],
                'quantity_source_code' => $item['quantity_source_code'],
                'base_component_code' => $item['base_component_code'],
                'level_id' => $item['level_id'],
                'level_code' => $item['level_code'],
                'level_name' => $item['level_name'],
                'amount' => $item['amount'],
                'treatment' => $item['treatment'],
                'source_type' => $item['source_type'],
                'source_id' => $item['source_id'],
                'effective_from' => $item['effective_from'],
                'effective_until' => $item['effective_until'],
            ];
        }, $items);

        return [
            'items' => $items,
            'snapshot' => [
                'as_of_date' => $periodStart,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'items' => $snapshotItems,
                'assigned_contribution_categories' => $assignedContributionCategories,
                'global_statuses' => $globalStatuses,
                'missing_components' => $missingComponents,
                'is_complete' => $missingComponents === [],
                'missing_base_salary' => !$hasBaseSalary,
            ],
            'assigned_contribution_categories' => $assignedContributionCategories,
            'shortage_base' => $this->money($this->shortageBase($items)),
            'missing_components' => $missingComponents,
            'missing_base_salary' => !$hasBaseSalary,
            'is_complete' => $missingComponents === [],
        ];
    }

    /**
     * Selects one approved assignment version per component. A version effective
     * anywhere inside the payroll period is applied to the whole period; ties
     * are resolved by assignment ID so the result is stable across queries.
     *
     * @param list<object> $assignments
     * @return list<object>
     */
    private function selectPeriodAssignments(array $assignments, string $periodStart, string $periodEnd): array
    {
        $selected = [];
        foreach ($assignments as $assignment) {
            $code = (string) ($assignment->component_code ?? '');
            $effectiveFrom = (string) ($assignment->effective_from ?? '');
            $effectiveUntil = isset($assignment->effective_until) && $assignment->effective_until !== ''
                ? (string) $assignment->effective_until
                : null;
            if ($code === '' || $effectiveFrom === '' || $effectiveFrom > $periodEnd || ($effectiveUntil !== null && $effectiveUntil < $periodStart)) {
                continue;
            }

            $current = $selected[$code] ?? null;
            if ($current === null
                || $effectiveFrom > (string) ($current->effective_from ?? '')
                || ($effectiveFrom === (string) ($current->effective_from ?? '')
                    && (int) ($assignment->assignment_id ?? $assignment->id ?? 0) > (int) ($current->assignment_id ?? $current->id ?? 0))
            ) {
                $selected[$code] = $assignment;
            }
        }

        ksort($selected, SORT_STRING);
        return array_values($selected);
    }

    /** @return array<string,mixed> */
    private function assignmentItem(object $assignment): array
    {
        return [
            'assignment_id' => (int) ($assignment->assignment_id ?? $assignment->id ?? 0),
            'component_id' => (int) ($assignment->component_id ?? 0),
            'component_version_id' => isset($assignment->component_version_id) ? (int) $assignment->component_version_id : null,
            'assignment_component_version_id' => isset($assignment->assignment_component_version_id) ? (int) $assignment->assignment_component_version_id : (isset($assignment->component_version_id) ? (int) $assignment->component_version_id : null),
            'component_version_no' => isset($assignment->component_version_no) ? (int) $assignment->component_version_no : null,
            'component_effective_from' => isset($assignment->component_effective_from) ? (string) $assignment->component_effective_from : null,
            'component_code' => (string) ($assignment->component_code ?? ''),
            'component_name' => (string) ($assignment->component_name ?? $assignment->component_code ?? 'Komponen gaji'),
            'category' => (string) ($assignment->category ?? 'other'),
            'type' => (string) ($assignment->type ?? 'earning'),
            'taxable' => (int) ($assignment->taxable ?? 0),
            'include_in_gross_up' => (int) ($assignment->include_in_gross_up ?? 0),
            'calculation_basis' => (string) ($assignment->calculation_basis ?? 'monthly'),
            'formula_type' => isset($assignment->formula_type) ? (string) $assignment->formula_type : null,
            'quantity_source_code' => isset($assignment->quantity_source_code) ? (string) $assignment->quantity_source_code : null,
            'base_component_code' => isset($assignment->base_component_code) ? (string) $assignment->base_component_code : null,
            'is_fixed' => (int) ($assignment->is_fixed ?? 0),
            'level_id' => isset($assignment->level_id) ? (int) $assignment->level_id : null,
            'level_code' => isset($assignment->level_code) ? (string) $assignment->level_code : null,
            'level_name' => isset($assignment->level_name) ? (string) $assignment->level_name : null,
            'amount' => $this->money($assignment->amount ?? 0),
            'treatment' => (string) ($assignment->treatment ?? 'employee_earning'),
            'source_type' => 'salary_compensation',
            'source_id' => (int) ($assignment->assignment_id ?? $assignment->id ?? 0),
            'effective_from' => (string) ($assignment->effective_from ?? ''),
            'effective_until' => isset($assignment->effective_until) ? (string) $assignment->effective_until : null,
        ];
    }

    /** @param list<array<string,mixed>> $items */
    private function shortageBase(array $items): float
    {
        $total = 0.0;
        foreach ($items as $item) {
            if (!$this->isEmployeeEarning($item)) {
                continue;
            }
            if ($item['category'] === 'base_salary' || in_array($item['category'], ['position_allowance', 'transport_allowance'], true) || (int) $item['is_fixed'] === 1) {
                $total += (float) $item['amount'];
            }
        }

        return $total;
    }

    /** @param array<string,mixed> $item */
    private function isEmployeeEarning(array $item): bool
    {
        return $item['treatment'] !== 'employer_contribution'
            && $item['type'] !== 'deduction'
            && $item['treatment'] !== 'employee_deduction';
    }

    private function money(mixed $value): string
    {
        return number_format(max(0, (float) $value), 2, '.', '');
    }
}
