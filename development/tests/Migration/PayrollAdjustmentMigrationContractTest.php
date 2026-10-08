<?php

declare(strict_types=1);

namespace Tests\Migration;

use PHPUnit\Framework\TestCase;

final class PayrollAdjustmentMigrationContractTest extends TestCase
{
    public function testLedgerMigrationIsAdditiveIdempotentAndSafeToRollback(): void
    {
        $path = dirname(__DIR__, 3) . '/db/migrations/20260907010000_hr_payroll_adjustment_ledger.php';
        $source = file_get_contents($path);

        self::assertIsString($source);
        foreach ([
            'final class HrPayrollAdjustmentLedger',
            'hr_payroll_adjustment_events',
            'payroll_id',
            'period_id',
            'adjustment_type',
            'direction',
            'minutes_delta',
            'evidence_reference',
            'source_reference',
            'idempotency_key',
            'fk_hr_payroll_adjustment_payroll',
            'fk_hr_payroll_adjustment_period',
            'fk_hr_payroll_adjustment_component',
            'INSERT IGNORE INTO hr_permissions',
            'addColumnIfMissing',
            'addIndexIfMissing',
            'addForeignKeyIfMissing',
            'Rollback ledger adjustment dihentikan',
        ] as $fragment) {
            self::assertStringContainsString($fragment, $source);
        }
        self::assertStringNotContainsString('DROP TABLE hr_payroll_adjustments', $source);
        self::assertStringNotContainsString('DELETE FROM hr_payroll_adjustments', $source);
    }
}
