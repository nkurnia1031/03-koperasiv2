<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components;

use app\HRD\Modules\Payroll\Components\SalaryComponentFormulaCatalog;
use PHPUnit\Framework\TestCase;

final class SalaryComponentFormulaCatalogTest extends TestCase
{
    public function testDefinitionsCoverPayrollFormulaTypesAndExposePresentationMetadata(): void
    {
        $definitions = SalaryComponentFormulaCatalog::all();

        self::assertSame([
            'protected_base_salary',
            'protected_position_allowance',
            'protected_attendance_allowance',
            'protected_overtime_rate',
            'fixed_monthly',
            'one_off_adjustment',
            'hourly_rate',
            'daily_rate',
            'percentage',
        ], array_keys($definitions));
        self::assertSame('paid_minutes', $definitions['protected_base_salary']['trace_kind']);
        self::assertSame('percentage', $definitions['protected_position_allowance']['amount_kind']);
        self::assertSame('%', $definitions['percentage']['amount_suffix']);
        self::assertSame('hour', $definitions['hourly_rate']['quantity_unit']);
        self::assertSame('day', $definitions['daily_rate']['quantity_unit']);
        self::assertSame('bulan', $definitions['fixed_monthly']['amount_unit']);
        self::assertSame('paid_minutes', $definitions['protected_base_salary']['basis_kind']);
        self::assertSame('component', $definitions['protected_position_allowance']['basis_kind']);
        self::assertSame('day', $definitions['protected_attendance_allowance']['basis_kind']);
        self::assertSame('hour', $definitions['protected_overtime_rate']['basis_kind']);
        self::assertSame('monthly', $definitions['fixed_monthly']['basis_kind']);
        self::assertSame('component', $definitions['percentage']['basis_kind']);
        self::assertTrue($definitions['fixed_monthly']['dynamic_assignable']);
        self::assertFalse($definitions['protected_base_salary']['dynamic_assignable']);
        self::assertTrue($definitions['percentage']['requires_base_component']);
        self::assertFalse($definitions['hourly_rate']['requires_base_component']);
        self::assertSame('hourly', $definitions['hourly_rate']['calculation_basis']);
        self::assertSame('daily', $definitions['daily_rate']['calculation_basis']);
        self::assertSame(['approved_overtime_hours_previous_month'], $definitions['hourly_rate']['quantity_source_codes']);
        self::assertSame(['validated_attendance_days'], $definitions['daily_rate']['quantity_source_codes']);
        self::assertSame('protected_base_salary', SalaryComponentFormulaCatalog::defaultPayrollTypeForCategory('base_salary'));
        self::assertSame('protected_overtime_rate', SalaryComponentFormulaCatalog::defaultPayrollTypeForCategory('overtime'));
        self::assertSame('hourly_rate', SalaryComponentFormulaCatalog::defaultAssignmentTypeForCategory('overtime'));
        self::assertTrue($definitions['fixed_monthly']['default_is_fixed']);
        self::assertTrue($definitions['protected_overtime_rate']['quantity_source_context_optional']);
        self::assertSame('monthly_nominal * paid_minutes / target_period_minutes', $definitions['protected_base_salary']['formula_expression']);
        self::assertSame('percentage * named_component / 100', $definitions['percentage']['formula_expression']);
        self::assertSame('rate * validated_quantity', $definitions['hourly_rate']['formula_expression']);
        self::assertSame('fixed monthly amount', $definitions['fixed_monthly']['formula_expression']);
        self::assertSame('Persentase × {base_component} / 100', $definitions['percentage']['description']);
    }

    public function testCatalogOwnsProtectedMappingsAssignmentAllowlistAndQuantitySources(): void
    {
        self::assertSame([
            'base_salary',
            'position_allowance',
            'attendance_allowance',
            'overtime_rate',
        ], SalaryComponentFormulaCatalog::protectedComponentCodes());
        self::assertSame('protected_base_salary', SalaryComponentFormulaCatalog::protectedFormulaForComponentCode('base_salary'));
        self::assertSame('protected_position_allowance', SalaryComponentFormulaCatalog::protectedFormulaForComponentCode('position_allowance'));
        self::assertNull(SalaryComponentFormulaCatalog::protectedFormulaForComponentCode('custom_allowance'));
        self::assertSame(['fixed_monthly', 'hourly_rate', 'daily_rate', 'percentage'], SalaryComponentFormulaCatalog::dynamicAssignmentTypes());
        self::assertSame('hourly_rate', SalaryComponentFormulaCatalog::defaultAssignmentTypeForBasis('hourly'));
        self::assertSame('fixed_monthly', SalaryComponentFormulaCatalog::defaultAssignmentTypeForBasis('monthly'));
        self::assertSame(['approved_overtime_hours_previous_month'], SalaryComponentFormulaCatalog::quantitySourceCodesFor('hourly_rate'));
        self::assertTrue(SalaryComponentFormulaCatalog::allowsQuantitySource('daily_rate', 'validated_attendance_days'));
        self::assertFalse(SalaryComponentFormulaCatalog::allowsQuantitySource('daily_rate', 'unvalidated_source'));
        self::assertTrue(SalaryComponentFormulaCatalog::usesQuantitySourceRegistry('hourly_rate'));
        self::assertFalse(SalaryComponentFormulaCatalog::usesQuantitySourceRegistry('protected_overtime_rate'));
        self::assertSame('percentage:base_salary', SalaryComponentFormulaCatalog::assignmentFormulaKey('protected_position_allowance', ''));
        self::assertSame('percentage:transport_allowance', SalaryComponentFormulaCatalog::assignmentFormulaKey('percentage', 'transport_allowance'));
    }
}
