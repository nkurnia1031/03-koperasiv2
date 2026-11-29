<?php

declare(strict_types=1);

namespace Tests\Migration;

use PHPUnit\Framework\TestCase;

final class PayrollTaxRuleVersionMigrationContractTest extends TestCase
{
    public function testRollbackRefusesToConvertUnverifiedPtkpToExplicitNonTaxableStatus(): void
    {
        $path = dirname(__DIR__, 3) . '/db/migrations/20261127010000_hr_payroll_tax_rule_versions.php';
        $source = file_get_contents($path);
        self::assertIsString($source);

        $downOffset = strpos($source, 'public function down(): void');
        self::assertNotFalse($downOffset);
        $down = substr($source, $downOffset);
        $guardOffset = strpos($down, "SELECT COUNT(*) FROM hr_employees WHERE ptkp_status=''");
        $schemaChangeOffset = strpos($down, 'ALTER TABLE hr_employees MODIFY ptkp_status');

        self::assertNotFalse($guardOffset);
        self::assertNotFalse($schemaChangeOffset);
        self::assertLessThan($schemaChangeOffset, $guardOffset);
        self::assertStringContainsString('Rollback ditolak karena masih ada status PTKP yang belum diverifikasi.', $down);
        self::assertStringNotContainsString("UPDATE hr_employees SET ptkp_status='0' WHERE ptkp_status=''", $down);
    }
}
