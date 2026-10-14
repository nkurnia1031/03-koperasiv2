<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components\Assignment;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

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
        $matrix = require dirname(__DIR__, 6) . '/app/Access/route-permission-matrix.php';
        $rows = $matrix['routes'] ?? [];
        $expected = [
            'HRD-Payroll-Employee-Overview-Api' => 'hrd.payroll.component.assign',
            'HRD-Karyawan-Salary-Overview-Api' => 'hrd.payroll.component.assign',
        ];

        foreach ($expected as $route => $permission) {
            $matches = array_values(array_filter($rows, static fn (array $item): bool => ($item['route'] ?? '') === $route));
            $row = $matches[0] ?? null;
            self::assertIsArray($row, $route . ' must exist in the runtime permission catalog.');
            self::assertSame($permission, $row['permission']);
            self::assertSame('GET', $row['methods'][0]);
            self::assertSame('json', $row['response']);
        }
    }

    public function testComponentManagementUsesDedicatedPermissionsWithoutApprovalSubmissionRoute(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'payroll'));
        $matrix = require dirname(__DIR__, 6) . '/app/Access/route-permission-matrix.php';
        $rows = $matrix['routes'] ?? [];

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
            $matches = array_values(array_filter($rows, static fn (array $item): bool => ($item['route'] ?? '') === $route));
            self::assertNotEmpty($matches, $route . ' must be in the runtime permission catalog.');
            self::assertSame($permission, $matches[0]['permission']);
        }

        self::assertArrayNotHasKey('HRD-Payroll-Component-Change-Submit', $payroll['routes']);
    }
}
