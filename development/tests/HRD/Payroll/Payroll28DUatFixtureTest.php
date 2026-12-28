<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 4) . '/development/scripts/uat/PreparePayroll28DUatFixture.php';

final class Payroll28DUatFixtureTest extends TestCase
{
    public function testOperationParserAcceptsOnlyPrepareAndVerify(): void
    {
        self::assertSame('prepare', \payroll28DOperation(['script.php', '--operation=prepare']));
        self::assertSame('verify', \payroll28DOperation(['script.php', '--operation=verify']));

        $this->expectException(InvalidArgumentException::class);
        \payroll28DOperation(['script.php', '--operation=drop']);
    }

    public function testBendaharaAdjustmentPermissionGrantIsIdempotent(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE hr_roles (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL)');
        $pdo->exec('CREATE TABLE hr_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1)');
        $pdo->exec('CREATE TABLE hr_role_permissions (role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, PRIMARY KEY (role_id, permission_id))');
        $pdo->exec("INSERT INTO hr_roles (code, is_active, deleted_at) VALUES ('bendahara', 1, NULL)");

        \ensurePayroll28DBendaharaAdjustmentPermission($pdo);
        \ensurePayroll28DBendaharaAdjustmentPermission($pdo);

        $codes = $pdo->query(
            "SELECT p.code FROM hr_role_permissions rp
             JOIN hr_roles r ON r.id=rp.role_id
             JOIN hr_permissions p ON p.id=rp.permission_id
             WHERE r.code='bendahara'"
        )->fetchAll(PDO::FETCH_COLUMN);

        self::assertSame(['hrd.payroll.adjustment.one_period.create'], $codes);
    }

    public function testSeedBonusComponentAndLateOvertimeAreIdempotent(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE hr_salary_components (
                id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL, name TEXT NOT NULL, category TEXT NOT NULL,
                assignment_mode TEXT NOT NULL, calculation_basis TEXT NOT NULL, type TEXT NOT NULL, taxable INTEGER NOT NULL,
                include_in_gross_up INTEGER NOT NULL, is_fixed INTEGER NOT NULL, default_amount NUMERIC NOT NULL,
                active INTEGER NOT NULL, is_system_default INTEGER NOT NULL, deleted_at TEXT NULL,
                formula_type TEXT NULL, quantity_source_code TEXT NULL, base_component_code TEXT NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE hr_salary_component_changes (
                id INTEGER PRIMARY KEY AUTOINCREMENT, proposal_type TEXT NOT NULL, component_id INTEGER NULL,
                component_code TEXT NULL, employee_id INTEGER NULL, version_no INTEGER NULL, effective_from TEXT NOT NULL,
                before_payload TEXT NULL, payload TEXT NOT NULL, source_proposal_id INTEGER NULL, status TEXT NOT NULL,
                requested_by INTEGER NOT NULL, workflow_request_id INTEGER NULL, idempotency_key TEXT NULL,
                idempotency_hash TEXT NULL, decided_by INTEGER NULL, decided_at TEXT NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE hr_overtime_requests (
                id INTEGER PRIMARY KEY AUTOINCREMENT, request_number TEXT NOT NULL, employee_id INTEGER NOT NULL,
                work_date TEXT NOT NULL, planned_start TEXT NOT NULL, planned_end TEXT NOT NULL,
                actual_minutes INTEGER NOT NULL, reason TEXT NOT NULL, status TEXT NOT NULL,
                submitted_at TEXT NOT NULL, approved_at TEXT NOT NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE hr_overtime_calculations (
                id INTEGER PRIMARY KEY AUTOINCREMENT, overtime_id INTEGER NOT NULL, rule_snapshot TEXT NOT NULL,
                eligible_minutes INTEGER NOT NULL, calculated_at TEXT NOT NULL, calculation_version TEXT NOT NULL
            )'
        );

        $componentId1 = \seedPayroll28DBonusComponent($pdo);
        $componentId2 = \seedPayroll28DBonusComponent($pdo);
        $overtimeId1 = \seedPayroll28DLateOvertime($pdo, 5);
        $overtimeId2 = \seedPayroll28DLateOvertime($pdo, 5);

        self::assertSame($componentId1, $componentId2);
        self::assertSame($overtimeId1, $overtimeId2);
        self::assertSame(1, (int) $pdo->query("SELECT COUNT(*) FROM hr_salary_component_changes WHERE proposal_type='catalog_version' AND status='approved'")->fetchColumn());
        self::assertSame(120, (int) $pdo->query('SELECT eligible_minutes FROM hr_overtime_calculations WHERE overtime_id=' . $overtimeId1)->fetchColumn());
    }
}
