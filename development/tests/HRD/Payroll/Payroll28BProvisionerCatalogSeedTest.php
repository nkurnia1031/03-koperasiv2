<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

require_once dirname(__DIR__, 4) . '/development/scripts/uat/Payroll28BProvisioningPolicy.php';
require_once dirname(__DIR__, 4) . '/development/scripts/uat/Payroll28BIsolatedSchemaProvisioner.php';

final class Payroll28BProvisionerCatalogSeedTest extends TestCase
{
    public function testSeedPayrollComponentsSeedsApprovedCatalogVersionForEveryComponent(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE hr_salary_components (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT NOT NULL,
                name TEXT NOT NULL,
                category TEXT NOT NULL,
                assignment_mode TEXT NOT NULL,
                calculation_basis TEXT NOT NULL,
                type TEXT NOT NULL,
                taxable INTEGER NOT NULL,
                include_in_gross_up INTEGER NOT NULL,
                is_fixed INTEGER NOT NULL,
                default_amount NUMERIC NOT NULL,
                active INTEGER NOT NULL,
                is_system_default INTEGER NOT NULL,
                deleted_at TEXT NULL,
                formula_type TEXT NULL,
                quantity_source_code TEXT NULL,
                base_component_code TEXT NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE hr_salary_component_changes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                proposal_type TEXT NOT NULL,
                component_id INTEGER NULL,
                component_code TEXT NULL,
                employee_id INTEGER NULL,
                version_no INTEGER NULL,
                effective_from TEXT NOT NULL,
                before_payload TEXT NULL,
                payload TEXT NOT NULL,
                source_proposal_id INTEGER NULL,
                status TEXT NOT NULL,
                requested_by INTEGER NOT NULL,
                workflow_request_id INTEGER NULL,
                idempotency_key TEXT NULL,
                idempotency_hash TEXT NULL,
                decided_by INTEGER NULL,
                decided_at TEXT NULL
            )'
        );

        $reflection = new ReflectionClass(\Payroll28BIsolatedSchemaProvisioner::class);
        $provisioner = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('seedPayrollComponents');
        $method->setAccessible(true);
        $method->invoke($provisioner, $pdo);

        $rows = $pdo->query(
            "SELECT c.code, v.proposal_type, v.version_no, v.effective_from, v.status, v.payload
             FROM hr_salary_components c
             JOIN hr_salary_component_changes v ON v.component_id = c.id
             ORDER BY c.id"
        )->fetchAll(PDO::FETCH_ASSOC);

        self::assertCount(5, $rows);
        $codes = array_column($rows, 'code');
        self::assertSame(
            ['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate', 'uat_28b_extra'],
            $codes
        );
        foreach ($rows as $row) {
            self::assertSame('catalog_version', $row['proposal_type']);
            self::assertSame(1, (int) $row['version_no']);
            self::assertSame('1900-01-01', $row['effective_from']);
            self::assertSame('approved', $row['status']);
            $payload = json_decode((string) $row['payload'], true);
            self::assertIsArray($payload);
            self::assertSame($row['code'], $payload['code'] ?? null);
            self::assertSame(1, $payload['active'] ?? null);
        }
    }
}
