<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;

final class PayrollAdjustmentReviewContractTest extends TestCase
{
    public function testReviewAndFinalizationRoutesUseDedicatedPermissions(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn(array $module): bool => $module['name'] === 'payroll'));
        self::assertIsArray($payroll);
        self::assertSame('hrd.payroll.review', $payroll['routes']['HRD-Payroll-Review']['permission']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Preview']['methods']);
        self::assertSame('hrd.payroll.adjustment.one_period.create', $payroll['routes']['HRD-Payroll-Adjustment-Create']['permission']);
        self::assertContains('hrd.payroll.adjustment.one_period.create', $payroll['permissions']);
        self::assertSame('hrd.payroll.adjustment.review', $payroll['routes']['HRD-Payroll-Adjustment-Review']['permission']);
        self::assertSame('hrd.payroll.correction.create', $payroll['routes']['HRD-Payroll-Work-Time-Correction-Create']['permission']);
        self::assertSame('hrd.payroll.correction.decide', $payroll['routes']['HRD-Payroll-Work-Time-Correction-Decide']['permission']);
        self::assertContains('hrd.payroll.correction.create', $payroll['permissions']);
        self::assertContains('hrd.payroll.correction.decide', $payroll['permissions']);
        self::assertSame('hrd.payroll.approve', $payroll['routes']['HRD-Payroll-Approval-Decision']['permission']);
        self::assertSame('hrd.payroll.finalize', $payroll['routes']['HRD-Payroll-Finalize']['permission']);
        self::assertSame(['POST'], $payroll['routes']['HRD-Payroll-Finalize']['methods']);
        self::assertSame('hrd.payroll.review', $payroll['routes']['HRD-Payroll-Slip']['permission']);
    }

    public function testProductionReleaseActionsHaveSeparatePermissionGates(): void
    {
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn(array $module): bool => $module['name'] === 'payroll'));
        self::assertIsArray($payroll);

        $expected = [
            'HRD-Payroll-Release-Gate' => ['GET', 'hrd.payroll.release.view'],
            'HRD-Payroll-Release-Evidence' => ['POST', 'hrd.payroll.release.evidence.manage'],
            'HRD-Payroll-Release-Accept' => ['POST', 'hrd.payroll.release.accept'],
            'HRD-Payroll-Release-Activate' => ['POST', 'hrd.payroll.release.activate'],
        ];
        $centralRoutes = require dirname(__DIR__, 4) . '/router/hrd-routes.php';
        $centralByName = [];
        foreach ($centralRoutes as $route) {
            $centralByName[(string) ($route['route'] ?? '')] = $route;
        }
        foreach ($expected as $routeName => [$method, $permission]) {
            self::assertSame([$method], $payroll['routes'][$routeName]['methods'], $routeName);
            self::assertSame($permission, $payroll['routes'][$routeName]['permission'], $routeName);
            self::assertSame([], $centralByName[$routeName]['default_role_codes'] ?? null, $routeName);
            self::assertContains($permission, $payroll['permissions']);
        }
    }

    public function testFinalizationSchemaIsAdditiveAndLedgerWorkflowIsIdempotent(): void
    {
        $workflow = file_get_contents(dirname(__DIR__, 4) . '/db/migrations/20260909010000_hr_payroll_adjustment_workflow.php');
        $finalization = file_get_contents(dirname(__DIR__, 4) . '/db/migrations/20260909020000_hr_payroll_finalization_snapshots.php');
        $integrity = file_get_contents(dirname(__DIR__, 4) . '/db/migrations/20260909030000_hr_payroll_finalization_integrity.php');
        $slipView = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/Payroll/Slip.blade.php');
        $employeeSlipView = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/Payroll/MySlip.blade.php');
        $employeeSlipsView = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/Payroll/MySlips.blade.php');
        self::assertIsString($workflow);
        self::assertIsString($finalization);
        self::assertIsString($integrity);
        self::assertIsString($slipView);
        self::assertIsString($employeeSlipView);
        self::assertIsString($employeeSlipsView);
        self::assertStringContainsString('INSERT IGNORE', $workflow);
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS hr_payroll_finalizations', $finalization);
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS hr_payroll_slips', $finalization);
        self::assertStringNotContainsString('DROP TABLE hr_payroll_periods', $finalization);
        self::assertStringNotContainsString('DELETE FROM hr_payroll_adjustments', $finalization);
        self::assertStringContainsString('policy_snapshot', $integrity);
        self::assertStringContainsString('source_snapshot_hash', $integrity);
        self::assertStringContainsString('approval_snapshot', $integrity);
        self::assertStringContainsString('Rollback finalization integrity dihentikan', $integrity);
        self::assertStringContainsString('Slip berasal dari snapshot immutable finalisasi', $slipView);
        self::assertStringContainsString('Status slip:', $employeeSlipView);
        self::assertStringContainsString('Status transfer:', $employeeSlipView);
        self::assertStringContainsString('Belum dicatat', $employeeSlipView);
        self::assertStringContainsString('Belum dicatat', $employeeSlipsView);
    }

    public function testOnePeriodAdjustmentMigrationSnapshotsDetailsAndGrantsBendaharaOnly(): void
    {
        $migration = file_get_contents(dirname(__DIR__, 4) . '/db/migrations/20261014020000_hr_payroll_component_adjustment_snapshot.php');
        self::assertIsString($migration);
        self::assertStringContainsString('ADD COLUMN description TEXT NULL', $migration);
        self::assertStringContainsString('ADD COLUMN component_snapshot JSON NULL', $migration);
        self::assertStringContainsString('hrd.payroll.adjustment.one_period.create', $migration);
        self::assertStringContainsString("['bendahara', \$permission]", $migration);
        self::assertStringContainsString('Rollback adjustment komponen dihentikan', $migration);
    }

    public function testScheduledCorrectionMigrationAddsEvidenceFieldsAndFailClosedRollback(): void
    {
        $migration = file_get_contents(dirname(__DIR__, 4) . '/db/migrations/20261127030000_hr_payroll_scheduled_work_corrections.php');
        self::assertIsString($migration);
        self::assertStringContainsString("'schedule_assignment_id'", $migration);
        self::assertStringContainsString("'schedule_id'", $migration);
        self::assertStringContainsString('ON DELETE RESTRICT', $migration);
        self::assertStringContainsString("'supervisor_confirmation_reference'", $migration);
        self::assertStringContainsString('hrd.payroll.correction.create', $migration);
        self::assertStringContainsString('hrd.payroll.correction.decide', $migration);
        self::assertStringContainsString('Rollback koreksi menit kerja dihentikan', $migration);
    }
}
