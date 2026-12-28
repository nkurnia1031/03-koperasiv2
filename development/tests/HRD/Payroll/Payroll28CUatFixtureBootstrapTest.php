<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use PDO;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 4) . '/development/scripts/uat/PreparePayroll28CUatFixture.php';

final class Payroll28CUatFixtureBootstrapTest extends TestCase
{
    private string|false $previousExpectedGross;

    protected function setUp(): void
    {
        $this->previousExpectedGross = getenv('PAYROLL_UAT_28C_EXPECTED_TAXABLE_GROSS');
    }

    protected function tearDown(): void
    {
        if ($this->previousExpectedGross === false) {
            putenv('PAYROLL_UAT_28C_EXPECTED_TAXABLE_GROSS');
        } else {
            putenv('PAYROLL_UAT_28C_EXPECTED_TAXABLE_GROSS=' . $this->previousExpectedGross);
        }
    }

    public function testSeedApprovedTaxVersionResolvesTerBracketForReviewPeriod(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE anggota (idAnggota INTEGER PRIMARY KEY, nomorPekerja TEXT NOT NULL)');
        $pdo->exec("INSERT INTO anggota (idAnggota, nomorPekerja) VALUES (99, 'UAT-ADMIN')");
        $pdo->exec('CREATE TABLE hr_payroll_periods (id INTEGER PRIMARY KEY, start_date TEXT NOT NULL, status TEXT NOT NULL)');
        $pdo->exec("INSERT INTO hr_payroll_periods (id, start_date, status) VALUES (1, '2026-08-01', 'review')");
        $pdo->exec(
            'CREATE TABLE hr_payroll_tax_rule_versions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                source_reference TEXT NOT NULL,
                source_version TEXT NOT NULL,
                effective_from TEXT NOT NULL,
                draft_effective_date TEXT NULL,
                status TEXT NOT NULL,
                approved_effective_date TEXT NULL,
                approved_by INTEGER NULL,
                approved_at TEXT NULL,
                created_by INTEGER NULL,
                updated_by INTEGER NULL
            )'
        );
        $pdo->exec(
            'CREATE TABLE hr_payroll_tax_brackets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tax_rule_version_id INTEGER NOT NULL,
                ptkp_status TEXT NOT NULL,
                gross_min NUMERIC NOT NULL,
                gross_max NUMERIC NULL,
                rate_percent NUMERIC NOT NULL,
                effective_from TEXT NOT NULL,
                effective_until TEXT NULL,
                active INTEGER NOT NULL,
                deleted_at TEXT NULL,
                created_by INTEGER NULL,
                updated_by INTEGER NULL
            )'
        );

        \seedPayroll28CApprovedTaxVersion($pdo, '2026-08-01');
        putenv('PAYROLL_UAT_28C_EXPECTED_TAXABLE_GROSS=6700000.00');

        $bracket = \expectedPayroll28CTerBracket($pdo, 1);

        self::assertSame(1.0, $bracket['rate']);
        self::assertSame(6300000.01, $bracket['gross_min']);
        self::assertSame(6750000.0, $bracket['gross_max']);
        self::assertSame('2026-01-01', $bracket['effective_from']);
    }

    public function testSeedPayroll28CComponentsSeedsApprovedCatalogVersions(): void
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
        $pdo->exec(
            'CREATE TABLE hr_employee_compensations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                employee_id INTEGER NOT NULL,
                component_id INTEGER NOT NULL,
                amount NUMERIC NOT NULL,
                formula_key TEXT NULL,
                effective_from TEXT NOT NULL,
                effective_until TEXT NULL,
                status TEXT NOT NULL,
                treatment TEXT NOT NULL
            )'
        );

        \seedPayroll28CComponents($pdo, 10, '2026-08-01');

        $versionCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM hr_salary_component_changes WHERE proposal_type='catalog_version' AND status='approved'"
        )->fetchColumn();
        $assignmentCount = (int) $pdo->query('SELECT COUNT(*) FROM hr_employee_compensations')->fetchColumn();

        self::assertSame(7, $versionCount);
        self::assertSame(7, $assignmentCount);
    }

    public function testEnsurePayroll28CBendaharaPermissionsGrantsAndIsIdempotent(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE hr_roles (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL)');
        $pdo->exec('CREATE TABLE hr_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1)');
        $pdo->exec('CREATE TABLE hr_role_permissions (role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, PRIMARY KEY (role_id, permission_id))');
        $pdo->exec("INSERT INTO hr_roles (code, is_active, deleted_at) VALUES ('bendahara', 1, NULL)");

        \ensurePayroll28CBendaharaPermissions($pdo);
        \ensurePayroll28CBendaharaPermissions($pdo);

        $granted = $pdo->query(
            "SELECT p.code FROM hr_role_permissions rp
             JOIN hr_roles r ON r.id=rp.role_id
             JOIN hr_permissions p ON p.id=rp.permission_id
             WHERE r.code='bendahara' ORDER BY p.code"
        )->fetchAll(PDO::FETCH_COLUMN);

        self::assertSame([
            'hrd.payroll.recalculate',
            'hrd.payroll.review',
            'hrd.payroll.sensitive',
            'hrd.payroll.zero.confirm',
        ], $granted);
    }

    public function testPayrollSlipViewsCompileToValidPhp(): void
    {
        $root = dirname(__DIR__, 4);
        $cacheDir = sys_get_temp_dir() . '/kjppt-blade-compile-' . bin2hex(random_bytes(4));
        mkdir($cacheDir, 0700, true);
        try {
            $blade = new \eftec\bladeone\BladeOne($root . '/views', $cacheDir);
            foreach (['Slip.blade.php', 'MySlips.blade.php', 'MySlip.blade.php', 'SlipDetails.blade.php'] as $view) {
                $source = (string) file_get_contents($root . '/views/Pages/HRD/Payroll/' . $view);
                $compiled = $blade->compileString($source);
                self::assertStringNotContainsString('@if(', $compiled, $view . ' contains uncompiled @if directive.');
                $tempPhp = $cacheDir . '/' . $view . '.php';
                file_put_contents($tempPhp, $compiled);
                $output = [];
                $exitCode = 0;
                exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($tempPhp), $output, $exitCode);
                self::assertSame(0, $exitCode, $view . ' failed PHP lint: ' . implode("\n", $output));
            }
        } finally {
            foreach (glob($cacheDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($cacheDir);
        }
    }

    public function testPreviewPayrollPreservesCalculatedBreakdownWithoutAdjustments(): void
    {
        $service = new \app\HRD\Modules\Payroll\Services\PayrollAdjustmentPreviewService(
            new \app\HRD\Modules\Payroll\Services\PayrollCalculator()
        );
        $input = [
            'ptkp_status' => '0',
            'payroll_date' => '2026-08-31',
            'paid_minutes' => 9600,
            'paid_minutes_target' => 9600,
            'compensation_items' => [
                [
                    'component_code' => 'base_salary',
                    'component_name' => 'Gaji Pokok',
                    'category' => 'base_salary',
                    'type' => 'earning',
                    'treatment' => 'employee_earning',
                    'formula_type' => 'fixed_monthly',
                    'taxable' => 1,
                    'include_in_gross_up' => 0,
                    'amount' => 6000000.0,
                ],
                [
                    'component_code' => 'bpjs_employer',
                    'component_name' => 'BPJS Perusahaan',
                    'category' => 'bpjs_kesehatan',
                    'type' => 'earning',
                    'treatment' => 'employer_contribution',
                    'formula_type' => 'fixed_monthly',
                    'taxable' => 0,
                    'include_in_gross_up' => 0,
                    'amount' => 75000.0,
                ],
            ],
        ];
        $policy = ['pph21' => ['enabled' => false], 'hourly_payroll' => ['enabled' => false]];
        $payroll = (object) ['gross' => 6000000.0, 'deductions' => 0.0, 'net' => 6000000.0];

        $preview = $service->previewPayroll($input, $policy, [], $payroll);

        self::assertSame(6000000.0, $preview['adjusted']['taxable_gross']);
        self::assertSame(75000.0, $preview['adjusted']['employer_contributions']);
        self::assertSame(0.0, $preview['adjusted']['gross_up']);
        self::assertNotEmpty($preview['adjusted']['details']);
        self::assertNotEmpty($preview['adjusted']['formula_trace']);
    }
}
