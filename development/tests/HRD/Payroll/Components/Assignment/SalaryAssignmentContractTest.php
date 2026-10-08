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
            'HRD-Payroll-Employee-Compensation-CRUD',
            'HRD-Payroll-Employee-Compensation-Archive',
        ] as $route) {
            self::assertSame('json', $payroll['routes'][$route]['response']);
            self::assertSame('hrd.payroll.component.assign', $payroll['routes'][$route]['permission']);
        }

        self::assertSame(['GET'], $payroll['routes']['HRD-Payroll-Employee-Options-Api']['methods']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Employee-Compensation-CRUD']['methods']);
    }

    public function testEmployeeManagementAliasCanManageSalaryAssignments(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn (array $module): bool => $module['name'] === 'payroll'));

        foreach (['HRD-Karyawan-Salary-Api', 'HRD-Karyawan-Salary-Options-Api', 'HRD-Karyawan-Salary-CRUD', 'HRD-Karyawan-Salary-Archive'] as $route) {
            self::assertSame('hrd.employee.manage', $payroll['routes'][$route]['permission']);
            self::assertSame('json', $payroll['routes'][$route]['response']);
        }
    }
}
