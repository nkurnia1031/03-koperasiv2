<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

final class EffectiveCompensationResolver
{
    /**
     * @param list<object> $assignments
     * @return array{items:list<array<string,mixed>>,snapshot:array<string,mixed>,assigned_contribution_categories:array<string,bool>,shortage_base:string}
     */
    public function resolve(object $employee, array $assignments, string $asOfDate): array
    {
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
        $hasBaseSalary = (bool) array_filter($items, static fn (array $item): bool => $item['category'] === 'base_salary' && (float) $item['amount'] > 0);

        $snapshotItems = array_map(static function (array $item): array {
            return [
                'assignment_id' => $item['assignment_id'],
                'component_id' => $item['component_id'],
                'component_code' => $item['component_code'],
                'component_name' => $item['component_name'],
                'category' => $item['category'],
                'type' => $item['type'],
                'taxable' => $item['taxable'],
                'include_in_gross_up' => $item['include_in_gross_up'],
                'calculation_basis' => $item['calculation_basis'],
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
                'as_of_date' => $asOfDate,
                'items' => $snapshotItems,
                'assigned_contribution_categories' => $assignedContributionCategories,
                'missing_base_salary' => !$hasBaseSalary,
            ],
            'assigned_contribution_categories' => $assignedContributionCategories,
            'shortage_base' => $this->money($this->shortageBase($items)),
            'missing_base_salary' => !$hasBaseSalary,
        ];
    }

    /** @return array<string,mixed> */
    private function assignmentItem(object $assignment): array
    {
        return [
            'assignment_id' => (int) ($assignment->assignment_id ?? $assignment->id ?? 0),
            'component_id' => (int) ($assignment->component_id ?? 0),
            'component_code' => (string) ($assignment->component_code ?? ''),
            'component_name' => (string) ($assignment->component_name ?? $assignment->component_code ?? 'Komponen gaji'),
            'category' => (string) ($assignment->category ?? 'other'),
            'type' => (string) ($assignment->type ?? 'earning'),
            'taxable' => (int) ($assignment->taxable ?? 0),
            'include_in_gross_up' => (int) ($assignment->include_in_gross_up ?? 0),
            'calculation_basis' => (string) ($assignment->calculation_basis ?? 'monthly'),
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
