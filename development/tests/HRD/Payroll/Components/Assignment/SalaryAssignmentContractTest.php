<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components\Assignment;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;
use router\RouteRegistry;

final class SalaryAssignmentContractTest extends TestCase
{
    public function testAssignmentRoutesAreJsonAndUseAssignmentPermission(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'payroll'));

        self::assertIsArray($payroll);
        self::assertContains('hrd.payroll.component.assign', $payroll['permissions']);

        foreach ([
            'HRD-Payroll-Employee-Compensation-Api',
            'HRD-Payroll-Employee-Options-Api',
            'HRD-Payroll-Employee-Overview-Api',
            'HRD-Payroll-Employee-Compensation-CRUD',
            'HRD-Payroll-Employee-Compensation-Archive',
        ] as $route) {
            self::assertSame('json', $payroll['routes'][$route]['response']);
            self::assertSame('hrd.payroll.component.assign', $payroll['routes'][$route]['permission']);
        }

        self::assertSame(['GET'], $payroll['routes']['HRD-Payroll-Employee-Options-Api']['methods']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Employee-Compensation-CRUD']['methods']);
    }

    public function testEmployeeSalaryAliasesUseTheDedicatedAssignmentPermission(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'payroll'));

        foreach (['HRD-Karyawan-Salary-Api', 'HRD-Karyawan-Salary-Options-Api', 'HRD-Karyawan-Salary-Overview-Api', 'HRD-Karyawan-Salary-CRUD', 'HRD-Karyawan-Salary-Archive'] as $route) {
            self::assertSame('hrd.payroll.component.assign', $payroll['routes'][$route]['permission']);
            self::assertSame('json', $payroll['routes'][$route]['response']);
        }
    }

    public function testOverviewAliasesAreRegisteredInTheRuntimePermissionCatalog(): void
    {
        $registry = new RouteRegistry(require dirname(__DIR__, 6) . '/router/routes.php');
        $expected = [
            'HRD-Payroll-Employee-Overview-Api' => 'hrd.payroll.component.assign',
            'HRD-Karyawan-Salary-Overview-Api' => 'hrd.payroll.component.assign',
        ];

        foreach ($expected as $route => $permission) {
            $row = $registry->resolve($route);
            self::assertIsArray($row, $route . ' must exist in the root route registry.');
            self::assertSame($permission, $row['permission']);
            self::assertSame(['GET'], $row['methods']);
            self::assertSame('json', $row['response']);
        }
    }

    public function testComponentManagementUsesDedicatedPermissionsWithoutApprovalSubmissionRoute(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'payroll'));
        $registry = new RouteRegistry(require dirname(__DIR__, 6) . '/router/routes.php');

        foreach ([
            'HRD-Karyawan-Komponen-Gaji' => 'hrd.payroll.component.assign',
            'HRD-Karyawan-Komponen-Gaji-Api' => 'hrd.payroll.component.assign',
            'HRD-Karyawan-Komponen-Gaji-Options-Api' => 'hrd.payroll.component.assign',
            'HRD-Karyawan-Salary-CRUD' => 'hrd.payroll.component.assign',
            'HRD-Karyawan-Salary-Archive' => 'hrd.payroll.component.assign',
            'HRD-Payroll-Component-CRUD' => 'hrd.payroll.component.manage',
            'HRD-Payroll-Component-Toggle-System' => 'hrd.payroll.component.manage',
        ] as $route => $permission) {
            self::assertSame($permission, $payroll['routes'][$route]['permission'], $route . ' must use its dedicated permission.');
            self::assertSame($permission, $registry->resolve($route)['permission'] ?? null, $route . ' root permission.');
        }

        self::assertArrayNotHasKey('HRD-Payroll-Component-Change-Submit', $payroll['routes']);
    }
}
