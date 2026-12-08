<?php

declare(strict_types=1);

namespace Tests\HRD\UAT;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/scripts/uat/Payroll28BProvisioningPolicy.php';
require_once dirname(__DIR__, 3) . '/scripts/uat/Payroll28BIsolatedSchemaProvisioner.php';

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

    public function testCiProvisioningRequiresTheGitHubRunnerAndExactSyntheticScope(): void
    {
        $target = 'kjppt_28b_uat_ci_123456789_2';
        self::assertTrue(\Payroll28BProvisioningPolicy::validCiTarget($target));
        self::assertTrue(\Payroll28BProvisioningPolicy::ciProvisioningAllowed(
            $target,
            'payroll_ci_source',
            '127.0.0.1',
            3306,
            'development',
            'true'
        ));

        self::assertFalse(\Payroll28BProvisioningPolicy::ciProvisioningAllowed(
            $target,
            'development_db',
            '127.0.0.1',
            3306,
            'development',
            'true'
        ));
        self::assertFalse(\Payroll28BProvisioningPolicy::ciProvisioningAllowed(
            $target,
            'payroll_ci_source',
            'db.example.invalid',
            3306,
            'development',
            'true'
        ));
        self::assertFalse(\Payroll28BProvisioningPolicy::ciProvisioningAllowed(
            'kjppt_28b_uat_other_123456789_2',
            'payroll_ci_source',
            '127.0.0.1',
            3306,
            'development',
            'true'
        ));
        self::assertFalse(\Payroll28BProvisioningPolicy::ciProvisioningAllowed(
            $target,
            'payroll_ci_source',
            '127.0.0.1',
            3306,
            'development',
            null
        ));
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
        self::assertSame('20261208010000', \Payroll28BProvisioningPolicy::EXPECTED_MIGRATION_VERSION);
        self::assertSame(64, strlen(\Payroll28BProvisioningPolicy::EXPECTED_SOURCE_SCHEMA_FINGERPRINT));
        self::assertSame(64, strlen(\Payroll28BProvisioningPolicy::EXPECTED_CI_SOURCE_SCHEMA_FINGERPRINT));
        self::assertSame(64, strlen(\Payroll28BProvisioningPolicy::EXPECTED_TARGET_SCHEMA_FINGERPRINT));
        self::assertSame(64, strlen(\Payroll28BProvisioningPolicy::EXPECTED_CI_TARGET_SCHEMA_FINGERPRINT));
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
        self::assertSame([
            'hrd.workspace.access' => 'Akses workspace HRD',
            'hrd.payroll.component.view' => 'Lihat komponen gaji',
            'hrd.payroll.component.manage' => 'Kelola komponen gaji',
            'hrd.payroll.component.assign' => 'Tetapkan komponen gaji karyawan',
        ], $contract['permissions']);
        self::assertSame([
            'super_admin' => ['hrd.workspace.access', 'hrd.payroll.component.manage', 'hrd.payroll.component.assign'],
            'bendahara' => ['hrd.workspace.access', 'hrd.payroll.component.view', 'hrd.payroll.component.manage', 'hrd.payroll.component.assign'],
            'employee' => ['hrd.workspace.access'],
        ], $contract['role_permission_codes']);
        self::assertFalse($contract['reads_source_application_rows']);
    }

    public function testMigrationCatchUpAcceptsOnlyTheVerifiedSourceBaseline(): void
    {
        \Payroll28BProvisioningPolicy::validateMigrationBaseline(
            '20261015010000',
            ['20261015010000'],
            [
                '20261015010000',
                '20261016050000',
                '20261025010000',
                '20261127010000',
                '20261127020000',
                '20261127030000',
                '20261127040000',
                '20261127050000',
                '20261127060000',
                '20261129010000',
                '20261206010000',
                '20261206020000',
                '20261208010000',
            ]
        );

        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validateMigrationBaseline(
            '20261014010000',
            ['20261014010000'],
            ['20261014010000', '20261025010000']
        ));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validateMigrationBaseline(
            '20261015010000',
            [],
            ['20261015010000', '20261016040000']
        ));
    }

    public function testMigrationFailureSummaryReportsLastStartedVersionAndRedactsRawValue(): void
    {
        $summary = \Payroll28BMigrationFailureSummary::fromProcessOutput(
            "== 20261016010000 AccessRootRouterPermissions: migrating\n"
                . "== 20261017010000 AffectedPayrollMigration: migrating\n"
                . "PDOException: SQLSTATE[HY000] [1525] Incorrect DATETIME value: 'sensitive-value'",
            '',
            1
        );

        self::assertStringContainsString('migration_version=20261017010000', $summary);
        self::assertStringNotContainsString('migration_version=20261016010000', $summary);
        self::assertStringNotContainsString('sensitive-value', $summary);
        self::assertStringContainsString('wrong_value_type=datetime', $summary);

        $syntaxSummary = \Payroll28BMigrationFailureSummary::fromProcessOutput(
            "PDOException: SQLSTATE[42000]: Syntax error or access violation: 1064 SQL statement: amount: 4500\n"
                . "#0 /repo/vendor/phinx/PdoAdapter.php(88): PdoAdapter->execute('/repo/db/migrations/FakeMigration.php(999): private-value')\n"
                . "#1 /repo/db/migrations/20261127060000_hr_payroll_same_period_revisions_and_settlements.php(74): PdoAdapter->execute()",
            '',
            1
        );

        self::assertStringContainsString('driver_code=1064', $syntaxSummary);
        self::assertStringContainsString('migration_php_line=74', $syntaxSummary);
        self::assertStringNotContainsString('migration_php_line=999', $syntaxSummary);
        self::assertStringNotContainsString('driver_code=4500', $syntaxSummary);
        self::assertStringNotContainsString('amount: 4500', $syntaxSummary);
        self::assertStringNotContainsString('/repo/db/migrations', $syntaxSummary);
        self::assertStringNotContainsString('private-value', $syntaxSummary);

        $fakeMigrationPathSummary = \Payroll28BMigrationFailureSummary::fromProcessOutput(
            "PDOException: SQLSTATE[42000]: Syntax error text mentions /repo/db/migrations/FakeMigration.php(999) as user input\n"
                . "#0 /repo/vendor/phinx/PdoAdapter.php(88): PdoAdapter->execute('/repo/db/migrations/FakeMigration.php(999):')",
            '',
            1
        );
        self::assertStringNotContainsString('migration_php_line=', $fakeMigrationPathSummary);

        $unrecognizedSummary = \Payroll28BMigrationFailureSummary::fromProcessOutput(
            'PDOException: SQLSTATE[HY000]: Vendor diagnostic: error: 4500 confidential amount',
            '',
            1
        );

        self::assertStringNotContainsString('driver_code=', $unrecognizedSummary);
        self::assertStringNotContainsString('confidential amount', $unrecognizedSummary);

        $phaseSummary = \Payroll28BMigrationFailureSummary::fromProcessOutput(
            "[DEBUG-payroll-2501] phase=cooperative_grants\nPDOException: SQLSTATE[42000]: Syntax error or access violation: 1064 sensitive-query-text",
            '',
            1
        );

        self::assertStringContainsString('migration_phase=cooperative_grants', $phaseSummary);
        self::assertStringNotContainsString('[DEBUG-payroll-2501]', $phaseSummary);
        self::assertStringNotContainsString('sensitive-query-text', $phaseSummary);

        $stalePhaseSummary = \Payroll28BMigrationFailureSummary::fromProcessOutput(
            "== 20261025010000 CooperativeAccessManager: migrating\n"
                . "[DEBUG-payroll-2501] phase=manager_grant\n"
                . "== 20261127010000 HrPayrollTaxRuleVersions: migrating\n"
                . "PHP Fatal error: Uncaught Error: Call to undefined method X::y() in /private/path/migration.php:47",
            '',
            1
        );

        self::assertStringContainsString('migration_version=20261127010000', $stalePhaseSummary);
        self::assertStringNotContainsString('migration_phase=manager_grant', $stalePhaseSummary);
        self::assertStringContainsString('php_error_line=47', $stalePhaseSummary);
        self::assertStringNotContainsString('/private/path', $stalePhaseSummary);
    }

    public function testPhysicalSchemaMustMatchTheVerifiedFingerprint(): void
    {
        \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint(
            \Payroll28BProvisioningPolicy::EXPECTED_SOURCE_SCHEMA_FINGERPRINT
        );
        \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint(
            \Payroll28BProvisioningPolicy::EXPECTED_CI_SOURCE_SCHEMA_FINGERPRINT,
            true
        );
        \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint(
            \Payroll28BProvisioningPolicy::EXPECTED_TARGET_SCHEMA_FINGERPRINT,
            false,
            true
        );
        \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint(
            \Payroll28BProvisioningPolicy::EXPECTED_CI_TARGET_SCHEMA_FINGERPRINT,
            true,
            true
        );

        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint(str_repeat('0', 64)));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint(
            \Payroll28BProvisioningPolicy::EXPECTED_CI_SOURCE_SCHEMA_FINGERPRINT
        ));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint(
            \Payroll28BProvisioningPolicy::EXPECTED_SOURCE_SCHEMA_FINGERPRINT,
            true
        ));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint(
            \Payroll28BProvisioningPolicy::EXPECTED_CI_TARGET_SCHEMA_FINGERPRINT,
            true
        ));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint(
            \Payroll28BProvisioningPolicy::EXPECTED_CI_SOURCE_SCHEMA_FINGERPRINT,
            true,
            true
        ));
        self::assertGuardRejects(fn () => \Payroll28BProvisioningPolicy::validatePhysicalSchemaFingerprint('not-a-fingerprint'));
    }

    public function testCreateTableFingerprintKeepsConstraintsAndNormalizesOnlyAutoIncrementCounter(): void
    {
        $source = "CREATE TABLE sample (\n  id int NOT NULL AUTO_INCREMENT,\n  value int,\n  CHECK ((value > 0))\n) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COMMENT='counter AUTO_INCREMENT=99'";
        $emptyClone = "CREATE TABLE sample (\n  id int NOT NULL AUTO_INCREMENT,\n  value int,\n  CHECK ((value > 0))\n) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COMMENT='counter AUTO_INCREMENT=99'";
        $changedConstraint = str_replace('value > 0', 'value >= 0', $emptyClone);

        self::assertSame(
            \Payroll28BProvisioningPolicy::normalizeCreateTableDefinition($source),
            \Payroll28BProvisioningPolicy::normalizeCreateTableDefinition($emptyClone)
        );
        self::assertNotSame(
            \Payroll28BProvisioningPolicy::normalizeCreateTableDefinition($source),
            \Payroll28BProvisioningPolicy::normalizeCreateTableDefinition($changedConstraint)
        );
        self::assertStringContainsString(
            "COMMENT='counter AUTO_INCREMENT=99'",
            \Payroll28BProvisioningPolicy::normalizeCreateTableDefinition($source)
        );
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
