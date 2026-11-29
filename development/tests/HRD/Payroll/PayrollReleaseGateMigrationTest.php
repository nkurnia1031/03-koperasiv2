<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use PHPUnit\Framework\TestCase;

final class PayrollReleaseGateMigrationTest extends TestCase
{
    public function testReleaseEvidenceAndDecisionsAreAppendOnlyAndStartInactive(): void
    {
        $migration = file_get_contents(dirname(__DIR__, 4) . '/db/migrations/20261129010000_hr_payroll_production_release_gate.php');
        self::assertIsString($migration);

        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS hr_payroll_release_evidence', $migration);
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS hr_payroll_release_decisions', $migration);
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS hr_payroll_release_gate_lock', $migration);
        self::assertStringContainsString('INSERT IGNORE INTO hr_payroll_release_gate_lock (id) VALUES (1)', $migration);
        self::assertStringContainsString('evidence_status', $migration);
        self::assertStringContainsString('reference_url', $migration);
        self::assertStringContainsString('evidence_version', $migration);
        self::assertStringContainsString('evidence_snapshot JSON NOT NULL', $migration);
        self::assertStringContainsString('actor_id BIGINT UNSIGNED NOT NULL', $migration);
        self::assertStringContainsString('created_at DATETIME NOT NULL', $migration);
        self::assertStringContainsString("'hrd.payroll.release.view' =>", $migration);
        self::assertStringContainsString("'hrd.payroll.release.evidence.manage' =>", $migration);
        self::assertStringContainsString("'hrd.payroll.release.accept' =>", $migration);
        self::assertStringContainsString("'hrd.payroll.release.activate' =>", $migration);
        self::assertStringNotContainsString('INSERT IGNORE INTO hr_role_permissions', $migration);
        self::assertStringNotContainsString('production_enabled`=1', $migration);
        self::assertStringNotContainsString("'decision_type' => 'activated'", $migration);
        self::assertStringContainsString('Rollback release payroll ditolak', $migration);
    }
}
