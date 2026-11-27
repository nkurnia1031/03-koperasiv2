<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components;

use app\HRD\Kernel\ModuleRegistry;
use app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController;
use PHPUnit\Framework\TestCase;

final class SalaryComponentMasterContractTest extends TestCase
{
    public function testPayrollManifestPublishesSeparateViewAndManagePermissions(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'payroll'));

        self::assertIsArray($payroll);
        self::assertContains('hrd.payroll.component.view', $payroll['permissions']);
        self::assertContains('hrd.payroll.component.manage', $payroll['permissions']);
        self::assertSame('html', $payroll['routes']['HRD-Payroll-Components']['response']);
        self::assertSame('json', $payroll['routes']['HRD-Payroll-Components-Api']['response']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Level-CRUD']['methods']);
        self::assertSame('hrd.payroll.component.manage', $payroll['routes']['HRD-Payroll-Component-Archive']['permission']);
        self::assertSame('hrd.payroll.component.manage', $payroll['routes']['HRD-Payroll-Component-Toggle-System']['permission']);
        self::assertArrayNotHasKey('HRD-Payroll-Component-Change-Submit', $payroll['routes']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Component-CRUD']['methods']);
    }

    public function testPayrollManifestPublishesComponentManagementNavigation(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'payroll'));
        $navigation = array_values(array_filter(
            $payroll['navigation'] ?? [],
            static fn (array $item): bool => ($item['label'] ?? null) === 'Komponen Gaji'
        ));

        self::assertCount(1, $navigation);
        self::assertSame('Komponen Gaji', $navigation[0]['label']);
        self::assertSame('HRD-Karyawan-Komponen-Gaji', $navigation[0]['route']);
        self::assertSame('hrd.payroll.component.assign', $navigation[0]['permission']);
        self::assertSame(11, $navigation[0]['order']);
    }

    public function testTaxRuleManagementUsesDedicatedPermissionsWhileLegacyComponentRoutesRemain(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'payroll'));

        self::assertSame('hrd.payroll.tax.manage', $payroll['routes']['HRD-Payroll-Tax-Bracket-CRUD']['permission']);
        self::assertSame('hrd.employee.manage', $payroll['routes']['HRD-Payroll-Tax-Brackets-Api']['permission']);
        self::assertSame('hrd.payroll.tax.view', $payroll['routes']['HRD-Payroll-Tax-Rules']['permission']);
        self::assertSame('hrd.payroll.tax.manage', $payroll['routes']['HRD-Payroll-Tax-Version-Save']['permission']);
        self::assertSame('hrd.payroll.tax.approve', $payroll['routes']['HRD-Payroll-Tax-Version-Approve']['permission']);
        self::assertSame('hrd.payroll.component.view', $payroll['routes']['HRD-Payroll-Components']['permission']);
        self::assertSame('hrd.payroll.component.manage', $payroll['routes']['HRD-Payroll-Component-CRUD']['permission']);
    }

    public function testCatalogViewSupportsDirectManagementAndGlobalToggleWithoutProposalSubmit(): void
    {
        $viewPath = dirname(__DIR__, 5) . '/views/Pages/HRD/Payroll/Components/Index.blade.php';
        $view = file_get_contents($viewPath);

        self::assertIsString($view);
        self::assertStringContainsString('toggle-system-component', $view);
        self::assertStringContainsString('name="formula_type" required', $view);
        self::assertStringContainsString('name="effective_from" required', $view);
        self::assertStringContainsString("component_code", $view);
        self::assertStringContainsString('name="quantity_source_code"', $view);
        self::assertStringContainsString('name="base_component_code"', $view);
        self::assertStringNotContainsString('Kirim draf ke Approval', $view);
        self::assertStringNotContainsString('Buka Approval', $view);

        $script = file_get_contents(dirname(__DIR__, 5) . '/assets/mine/kjppt-payroll-components.js');
        self::assertIsString($script);
        self::assertStringContainsString('HRD-Payroll-Component-Toggle-System', $script);
        self::assertStringNotContainsString('HRD-Payroll-Component-Change-Submit', $script);
    }

    public function testDraftRetryCapabilityIsLimitedToItsMakerAndComponentManagers(): void
    {
        $controller = (new \ReflectionClass(SalaryComponentController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(SalaryComponentController::class, 'pendingChangesForActor');
        $method->setAccessible(true);
        $pending = [
            '7' => ['proposal_id' => 91, 'proposal_type' => 'catalog_edit', 'status' => 'draft', 'requested_by' => 14],
            '8' => ['proposal_id' => 92, 'proposal_type' => 'catalog_edit', 'status' => 'draft', 'requested_by' => 15],
        ];

        $visible = $method->invoke($controller, $pending, 14, true);
        self::assertTrue($visible['7']['can_retry']);
        self::assertFalse($visible['8']['can_retry']);
        self::assertArrayNotHasKey('requested_by', $visible['7']);

        $readOnly = $method->invoke($controller, $pending, 14, false);
        self::assertFalse($readOnly['7']['can_retry']);
    }
}
