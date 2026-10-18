<?php

declare(strict_types=1);

namespace Tests\HRD\UAT;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/scripts/uat/Payroll28BProvisioningPolicy.php';

final class Payroll28BProvisioningPolicyTest extends TestCase
{
    public function testProvisioningDefaultsToDryRun(): void
    {
        self::assertFalse(\Payroll28BProvisioningPolicy::writeRequested([]));
        self::assertFalse(\Payroll28BProvisioningPolicy::writeRequested(['--target=kjppt_28b_uat_test_20261018']));
        self::assertTrue(\Payroll28BProvisioningPolicy::writeRequested(['--write']));
    }

    public function testOnlyIssueScopedTargetsAreAllowed(): void
    {
        self::assertTrue(\Payroll28BProvisioningPolicy::validTarget('kjppt_28b_uat_run_20261018_a1b2'));
        self::assertFalse(\Payroll28BProvisioningPolicy::validTarget('testing_db'));
        self::assertFalse(\Payroll28BProvisioningPolicy::validTarget('kjppt_28b_uat_run'));
        self::assertFalse(\Payroll28BProvisioningPolicy::validTarget('kjppt_28b_uat_run_20261018;DROP_DATABASE'));
    }

    public function testOnlyLocalNonproductionEndpointsAreAllowed(): void
    {
        foreach (['localhost', '127.0.0.1', '::1'] as $host) {
            self::assertTrue(\Payroll28BProvisioningPolicy::localEndpointAllowed($host, 'development'));
        }

        self::assertFalse(\Payroll28BProvisioningPolicy::localEndpointAllowed('db.example.invalid', 'development'));
        self::assertFalse(\Payroll28BProvisioningPolicy::localEndpointAllowed('localhost', 'production'));
        self::assertFalse(\Payroll28BProvisioningPolicy::localEndpointAllowed('localhost', 'prod-shadow'));
        self::assertFalse(\Payroll28BProvisioningPolicy::localEndpointAllowed('localhost', 'development', 3307));
        self::assertTrue(\Payroll28BProvisioningPolicy::developmentSourceSchemaAllowed('2023_03_koperasi_hartas'));
        self::assertFalse(\Payroll28BProvisioningPolicy::developmentSourceSchemaAllowed('production_db'));
        self::assertFalse(\Payroll28BProvisioningPolicy::developmentSourceSchemaAllowed('testing_db'));
    }

    public function testWritesRequireExactTargetConfirmationAndDistinctAbsentTarget(): void
    {
        $target = 'kjppt_28b_uat_run_20261018_a1b2';

        self::assertNull(\Payroll28BProvisioningPolicy::validateWrite($target, 'development_db', 'localhost', 3306, 'development', false, $target));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validateWrite($target, 'development_db', 'localhost', 3306, 'development', false, null));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validateWrite($target, 'development_db', 'localhost', 3306, 'development', false, 'other_target'));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validateWrite($target, $target, 'localhost', 3306, 'development', false, $target));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validateWrite($target, 'development_db', 'localhost', 3306, 'development', true, $target));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validateWrite('testing_db', 'development_db', 'localhost', 3306, 'development', false, 'testing_db'));
    }

    public function testCurrentSchemaAndSyntheticFixtureContractArePinned(): void
    {
        self::assertSame('20261015010000', \Payroll28BProvisioningPolicy::SOURCE_BASELINE_VERSION);
        self::assertSame('20261016050000', \Payroll28BProvisioningPolicy::EXPECTED_MIGRATION_VERSION);
        self::assertSame([
            'base_salary',
            'position_allowance',
            'attendance_allowance',
            'overtime_rate',
        ], \Payroll28BProvisioningPolicy::requiredPayrollComponents());

        $contract = \Payroll28BProvisioningPolicy::fixtureContract();
        self::assertSame(1, $contract['employee_count']);
        self::assertSame('draft', $contract['period_status']);
        self::assertContains('position_allowance', $contract['snapshot_component_codes']);
        self::assertTrue($contract['position_allowance_global_enabled']);
        self::assertTrue($contract['assignment_component_is_active_non_system_unassigned']);
        self::assertSame(['paid_minutes', 'validated_attendance_days', 'approved_overtime_hours_previous_month'], $contract['valid_quantity_sources']);
        self::assertSame(['super_admin', 'bendahara', 'employee'], $contract['roles']);
        self::assertFalse($contract['reads_source_application_rows']);
    }

    public function testMigrationCatchUpAcceptsOnlyTheVerifiedSourceBaseline(): void
    {
        \Payroll28BProvisioningPolicy::validateMigrationBaseline(
            '20261015010000',
            ['20261015010000'],
            ['20261015010000', '20261016050000']
        );

        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validateMigrationBaseline(
            '20261014010000',
            ['20261014010000'],
            ['20261014010000', '20261016050000']
        ));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validateMigrationBaseline(
            '20261015010000',
            [],
            ['20261015010000', '20261016040000']
        ));
    }

    private static function assertGuardRejects(callable $operation): void
    {
        try {
            $operation();
            self::fail('Expected provisioning guard to reject the unsafe request.');
        } catch (\InvalidArgumentException | \RuntimeException) {
            self::assertTrue(true);
        }
    }
}
