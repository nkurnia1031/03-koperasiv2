<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components;

/** Single allowlist and metadata source for salary-component formulas. */
final class SalaryComponentFormulaCatalog
{
    private const DEFINITIONS = [
        'protected_base_salary' => [
            'protected_component_code' => 'base_salary',
            'description' => 'Nominal bulanan × menit hadir dibayar / menit target',
            'amount_kind' => 'currency',
            'amount_unit' => 'bulan',
            'amount_label' => 'Nominal bulanan *',
            'quantity_unit' => 'minute',
            'trace_kind' => 'paid_minutes',
            'basis_kind' => 'paid_minutes',
            'formula_expression' => 'monthly_nominal * paid_minutes / target_period_minutes',
            'default_quantity_source_code' => 'paid_minutes',
            'protected' => true,
            'dynamic_assignable' => false,
            'requires_base_component' => false,
        ],
        'protected_position_allowance' => [
            'protected_component_code' => 'position_allowance',
            'description' => 'Persentase × Upah Tetap Awal periode / 100',
            'amount_kind' => 'percentage',
            'amount_suffix' => '%',
            'amount_label' => 'Tarif persentase (%) *',
            'trace_kind' => 'percentage',
            'basis_kind' => 'component',
            'formula_expression' => 'percentage * named_component / 100',
            'protected' => true,
            'dynamic_assignable' => false,
            'requires_base_component' => true,
            'default_base_component_code' => 'base_salary',
            'assignment_formula_key' => 'percentage:base_salary',
            'position_period_preview' => true,
        ],
        'protected_attendance_allowance' => [
            'protected_component_code' => 'attendance_allowance',
            'description' => 'Tarif harian × {quantity_source}',
            'amount_kind' => 'currency',
            'amount_unit' => 'hari',
            'amount_label' => 'Tarif per hari *',
            'quantity_unit' => 'day',
            'trace_kind' => 'quantity',
            'basis_kind' => 'day',
            'formula_expression' => 'rate * validated_quantity',
            'default_quantity_source_code' => 'validated_attendance_days',
            'protected' => true,
            'dynamic_assignable' => false,
            'requires_base_component' => false,
        ],
        'protected_overtime_rate' => [
            'protected_component_code' => 'overtime_rate',
            'description' => 'Tarif per jam × {quantity_source}',
            'amount_kind' => 'currency',
            'amount_unit' => 'jam',
            'amount_label' => 'Tarif per jam *',
            'quantity_unit' => 'hour',
            'trace_kind' => 'quantity',
            'basis_kind' => 'hour',
            'formula_expression' => 'rate * validated_quantity',
            'default_quantity_source_code' => 'approved_overtime_hours_previous_month',
            'quantity_source_context_optional' => true,
            'protected' => true,
            'dynamic_assignable' => false,
            'requires_base_component' => false,
        ],
        'fixed_monthly' => [
            'description' => 'Nominal tetap per bulan',
            'amount_kind' => 'currency',
            'amount_unit' => 'bulan',
            'amount_label' => 'Nominal per bulan *',
            'trace_kind' => 'monthly_fixed',
            'basis_kind' => 'monthly',
            'formula_expression' => 'fixed monthly amount',
            'protected' => false,
            'dynamic_assignable' => true,
            'calculation_basis' => 'monthly',
            'requires_base_component' => false,
            'quantity_source_codes' => [],
            'default_is_fixed' => true,
        ],
        'one_off_adjustment' => [
            'description' => 'Nominal tetap satu periode',
            'amount_kind' => 'currency',
            'amount_unit' => 'one_off',
            'amount_label' => 'Nominal adjustment',
            'trace_kind' => 'snapshot',
            'basis_kind' => 'snapshot',
            'formula_expression' => 'fixed one-off amount',
            'protected' => false,
            'dynamic_assignable' => false,
            'calculation_basis' => 'one_off',
            'requires_base_component' => false,
            'quantity_source_codes' => [],
        ],
        'hourly_rate' => [
            'description' => 'Tarif per jam × {quantity_source}',
            'amount_kind' => 'currency',
            'amount_unit' => 'jam',
            'amount_label' => 'Tarif per jam *',
            'quantity_unit' => 'hour',
            'trace_kind' => 'quantity',
            'basis_kind' => 'hour',
            'formula_expression' => 'rate * validated_quantity',
            'protected' => false,
            'dynamic_assignable' => true,
            'calculation_basis' => 'hourly',
            'requires_base_component' => false,
            'quantity_source_codes' => ['approved_overtime_hours_previous_month'],
            'resolve_quantity_source' => true,
            'default_is_fixed' => false,
        ],
        'daily_rate' => [
            'description' => 'Tarif per hari × {quantity_source}',
            'amount_kind' => 'currency',
            'amount_unit' => 'hari',
            'amount_label' => 'Tarif per hari *',
            'quantity_unit' => 'day',
            'trace_kind' => 'quantity',
            'basis_kind' => 'day',
            'formula_expression' => 'rate * validated_quantity',
            'protected' => false,
            'dynamic_assignable' => true,
            'calculation_basis' => 'daily',
            'requires_base_component' => false,
            'quantity_source_codes' => ['validated_attendance_days'],
            'resolve_quantity_source' => true,
            'default_is_fixed' => false,
        ],
        'percentage' => [
            'description' => 'Persentase × {base_component} / 100',
            'amount_kind' => 'percentage',
            'amount_suffix' => '%',
            'amount_label' => 'Tarif persentase (%) *',
            'trace_kind' => 'percentage',
            'basis_kind' => 'component',
            'formula_expression' => 'percentage * named_component / 100',
            'protected' => false,
            'dynamic_assignable' => true,
            'calculation_basis' => 'component',
            'requires_base_component' => true,
            'quantity_source_codes' => [],
            'default_is_fixed' => false,
        ],
    ];

    private const QUANTITY_SOURCE_LABELS = [
        'paid_minutes' => 'menit hadir yang dibayar',
        'validated_attendance_days' => 'hari hadir tervalidasi',
        'approved_overtime_hours_previous_month' => 'jam lembur bulan sebelumnya yang disetujui',
    ];

    private const CATEGORY_DEFAULT_TYPES = [
        'base_salary' => [
            'payroll' => 'protected_base_salary',
            'assignment' => 'fixed_monthly',
        ],
        'overtime' => [
            'payroll' => 'protected_overtime_rate',
            'assignment' => 'hourly_rate',
        ],
    ];

    /** @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        return self::DEFINITIONS;
    }

    /** @return array<string,mixed> */
    public static function forType(string $formulaType): array
    {
        return self::DEFINITIONS[$formulaType] ?? [
            'description' => 'Formula tersimpan pada katalog komponen',
            'amount_kind' => 'currency',
            'amount_label' => 'Nominal khusus karyawan *',
            'trace_kind' => 'snapshot',
            'basis_kind' => 'snapshot',
            'formula_expression' => 'assigned amount',
            'protected' => false,
            'dynamic_assignable' => false,
            'calculation_basis' => 'snapshot',
            'requires_base_component' => false,
            'quantity_source_codes' => [],
        ];
    }

    public static function defaultPayrollTypeForCategory(string $category): string
    {
        return (string) (self::CATEGORY_DEFAULT_TYPES[$category]['payroll'] ?? 'legacy_amount');
    }

    public static function defaultAssignmentTypeForCategory(string $category): string
    {
        return (string) (self::CATEGORY_DEFAULT_TYPES[$category]['assignment'] ?? 'fixed_monthly');
    }

    /** @return list<string> */
    public static function protectedComponentCodes(): array
    {
        $codes = [];
        foreach (self::DEFINITIONS as $definition) {
            $code = $definition['protected_component_code'] ?? null;
            if (is_string($code) && $code !== '') {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    public static function protectedFormulaForComponentCode(string $componentCode): ?string
    {
        foreach (self::DEFINITIONS as $formulaType => $definition) {
            if (($definition['protected_component_code'] ?? null) === $componentCode) {
                return $formulaType;
            }
        }

        return null;
    }

    /** @return list<string> */
    public static function dynamicAssignmentTypes(): array
    {
        $types = [];
        foreach (self::DEFINITIONS as $formulaType => $definition) {
            if (($definition['dynamic_assignable'] ?? false) === true) {
                $types[] = $formulaType;
            }
        }

        return $types;
    }

    public static function defaultAssignmentTypeForBasis(string $basis): string
    {
        foreach (self::DEFINITIONS as $formulaType => $definition) {
            if (($definition['dynamic_assignable'] ?? false) === true && ($definition['calculation_basis'] ?? null) === $basis) {
                return $formulaType;
            }
        }

        return 'fixed_monthly';
    }

    /** @return list<string> */
    public static function quantitySourceCodesFor(string $formulaType): array
    {
        $definition = self::DEFINITIONS[$formulaType] ?? [];
        $sources = $definition['quantity_source_codes'] ?? null;
        if (is_array($sources)) {
            return array_values(array_filter($sources, 'is_string'));
        }
        $default = $definition['default_quantity_source_code'] ?? null;

        return is_string($default) && $default !== '' ? [$default] : [];
    }

    public static function allowsQuantitySource(string $formulaType, string $sourceCode): bool
    {
        return in_array($sourceCode, self::quantitySourceCodesFor($formulaType), true);
    }

    public static function usesQuantitySourceRegistry(string $formulaType): bool
    {
        return (bool) (self::DEFINITIONS[$formulaType]['resolve_quantity_source'] ?? false);
    }

    public static function assignmentFormulaKey(string $formulaType, string $baseComponentCode): string
    {
        $definition = self::DEFINITIONS[$formulaType] ?? [];
        $protectedKey = $definition['assignment_formula_key'] ?? null;
        if (is_string($protectedKey) && $protectedKey !== '') {
            return $protectedKey;
        }
        if (($definition['requires_base_component'] ?? false) === true) {
            return 'percentage:' . $baseComponentCode;
        }

        return $formulaType;
    }

    /** @return array<string,string> */
    public static function quantitySourceLabels(): array
    {
        return self::QUANTITY_SOURCE_LABELS;
    }
}
