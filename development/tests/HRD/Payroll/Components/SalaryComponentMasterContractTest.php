<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components;

use app\HRD\Kernel\ModuleRegistry;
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
        self::assertSame('hrd.employee.manage', $navigation[0]['permission']);
        self::assertSame(11, $navigation[0]['order']);
    }

    public function testTaxBracketManagementUsesEmployeePermissionWhileLegacyComponentRoutesRemain(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'payroll'));

        self::assertSame('hrd.employee.manage', $payroll['routes']['HRD-Payroll-Tax-Bracket-CRUD']['permission']);
        self::assertSame('hrd.employee.manage', $payroll['routes']['HRD-Payroll-Tax-Brackets-Api']['permission']);
        self::assertSame('hrd.payroll.component.view', $payroll['routes']['HRD-Payroll-Components']['permission']);
        self::assertSame('hrd.payroll.component.manage', $payroll['routes']['HRD-Payroll-Component-CRUD']['permission']);
    }
}
