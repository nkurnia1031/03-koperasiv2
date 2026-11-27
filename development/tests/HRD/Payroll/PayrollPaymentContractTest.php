<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;
use router\RouteRegistry;

final class PayrollPaymentContractTest extends TestCase
{
    public function testPaymentRoutesArePublishedWithRoleScopedPermissions(): void
    {
        $registry = new RouteRegistry(require dirname(__DIR__, 4) . '/router/routes.php');
        $modules = (new ModuleRegistry())->all();
        $payroll = current(array_filter($modules, static fn(array $module): bool => $module['name'] === 'payroll'));

        self::assertIsArray($payroll);
        self::assertSame('hrd.payroll.payment.view', $registry->resolve('HRD-Payroll-Payments')['permission']);
        self::assertContains('payroll_admin', $registry->resolve('HRD-Payroll-Payments')['default_role_codes']);
        self::assertSame(['POST'], $registry->resolve('HRD-Payroll-Payment-Record')['methods']);
        self::assertSame('hrd.payroll.payment.record', $registry->resolve('HRD-Payroll-Payment-Record')['permission']);
        self::assertSame('file', $registry->resolve('HRD-Payroll-Transfer-Export')['response']);
        self::assertSame('hrd.payroll.payment.export', $registry->resolve('HRD-Payroll-Transfer-Export')['permission']);
        self::assertSame('hrd.payroll.payment.view', $registry->resolve('HRD-Payroll-Payment-Proof')['permission']);
        self::assertSame(['POST'], $registry->resolve('HRD-Payroll-Payment-Settlement-Record')['methods']);
        self::assertSame('hrd.payroll.payment.record', $registry->resolve('HRD-Payroll-Payment-Settlement-Record')['permission']);
        self::assertSame('hrd.payroll.payment.view', $registry->resolve('HRD-Payroll-Payment-Settlement-Proof')['permission']);
        self::assertSame('HRD-Payroll-Payments', $payroll['navigation'][5]['route']);
        self::assertContains('hrd.payroll.payment.record', $payroll['permissions']);
    }

    public function testPaymentMigrationKeepsStatusAndEvidenceReferencesAndGrantsReadOnlyRoles(): void
    {
        $migration = file_get_contents(dirname(__DIR__, 4) . '/db/migrations/20261127050000_hr_payroll_manual_payments.php');
        self::assertIsString($migration);
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS hr_payroll_payment_records', $migration);
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS hr_payroll_payment_statuses', $migration);
        self::assertStringContainsString('proof_sha256', $migration);
        self::assertStringContainsString('idempotency_key', $migration);
        self::assertStringContainsString("'ketua' => ['hrd.payroll.payment.view']", $migration);
        self::assertStringContainsString("'auditor' => ['hrd.payroll.payment.view']", $migration);
        self::assertStringContainsString("'payroll_admin' => ['hrd.payroll.payment.view']", $migration);
        self::assertStringContainsString("'bendahara' => array_keys(\$permissions)", $migration);
        self::assertStringContainsString('Rollback pembayaran payroll ditolak', $migration);
    }

    public function testPaymentPageConsumesSelectedPeriodAndStatusCountsFromService(): void
    {
        $service = file_get_contents(dirname(__DIR__, 4) . '/app/HRD/Modules/Payroll/Services/PayrollPaymentService.php');
        $view = file_get_contents(dirname(__DIR__, 4) . '/views/Pages/HRD/Payroll/Payments.blade.php');
        self::assertIsString($service);
        self::assertIsString($view);
        self::assertStringContainsString("'selectedPeriod' => \$selected", $service);
        self::assertStringContainsString("'paidCount' => \$paidCount", $service);
        self::assertStringContainsString("'unpaidCount' => \$unpaidCount", $service);
        self::assertStringContainsString("'settlementDueCount' => \$settlementDueCount", $service);
        self::assertStringContainsString('data-settlement-form', $view);
        self::assertStringContainsString('$selectedPeriod = $selectedPeriod ?? $period ?? null;', $view);
    }

    public function testSamePeriodSettlementMigrationPreservesRevisionsAndEvidenceOnRollback(): void
    {
        $migration = file_get_contents(dirname(__DIR__, 4) . '/db/migrations/20261127060000_hr_payroll_same_period_revisions_and_settlements.php');
        self::assertIsString($migration);
        self::assertStringContainsString('uq_hr_payroll_finalization_period_revision', $migration);
        self::assertStringContainsString('uq_hr_payroll_slip_finalization_payroll', $migration);
        self::assertStringContainsString('idx_hr_payroll_slip_payroll (payroll_id)', $migration);
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS hr_payroll_settlement_movements', $migration);
        self::assertStringContainsString('movement_type VARCHAR(32)', $migration);
        self::assertStringContainsString('proof_sha256 CHAR(64)', $migration);
        self::assertStringContainsString(<<<'PHP'
private function tableExists(string $table): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        )->fetchColumn() > 0;
    }
PHP, $migration);
        self::assertStringContainsString(<<<'PHP'
private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',
            [$table, $column]
        )->fetchColumn() > 0;
    }
PHP, $migration);
        self::assertStringContainsString(<<<'PHP'
private function indexExists(string $table, string $index): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=?',
            [$table, $index]
        )->fetchColumn() > 0;
    }
PHP, $migration);
        self::assertStringContainsString('Rollback settlement payroll ditolak', $migration);
        self::assertStringContainsString('Rollback revisi payroll ditolak', $migration);
    }
}
