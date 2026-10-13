<?php

declare(strict_types=1);

namespace Tests\Migration;

use PDO;
use Phinx\Db\Adapter\MysqlAdapter;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\NullOutput;

final class PayrollComponentArchiveCleanupDatabaseTest extends TestCase
{
    private const DATABASE_PREFIX = 'kjppt_payroll_component_archive_28a_test_';
    private const MIGRATION_VERSION = 20261013010000;

    private ?PDO $connection = null;

    protected function setUp(): void
    {
        parent::setUp();
        $database = trim((string) getenv('KJPPT_MIGRATION_TEST_DB_NAME'));
        if ($database === '') {
            self::markTestSkipped('Set KJPPT_MIGRATION_TEST_DB_NAME ke schema MySQL disposable untuk cleanup payroll 28A.');
        }
        if (!str_starts_with($database, self::DATABASE_PREFIX)) {
            self::fail('Tes migration payroll cleanup hanya boleh memakai database dengan prefix task 28A yang ditetapkan.');
        }

        try {
            $host = trim((string) (getenv('KJPPT_MIGRATION_TEST_DB_HOST') ?: '127.0.0.1'));
            $port = (int) (getenv('KJPPT_MIGRATION_TEST_DB_PORT') ?: 3306);
            $user = (string) (getenv('KJPPT_MIGRATION_TEST_DB_USER') ?: 'root');
            $password = (string) (getenv('KJPPT_MIGRATION_TEST_DB_PASS') ?: '');
            $this->connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
                $user,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (\Throwable $exception) {
            self::markTestSkipped('Schema MySQL disposable untuk tes migration payroll 28A tidak tersedia: ' . $exception->getMessage());
        }

        $this->resetFixtureSchema();
        $this->seedFixtureData();
    }

    protected function tearDown(): void
    {
        $this->connection = null;
        parent::tearDown();
    }

    public function testCleanupArchivesNonDefaultRowsCancelsPendingComponentWorkflowAndPreservesPayrollHistory(): void
    {
        $payrollBefore = $this->payrollHistory();
        $preflightOutput = new BufferedOutput();

        $this->runMigration('up', $preflightOutput);

        self::assertStringContainsString('approval pending=4', $preflightOutput->fetch());
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_components WHERE code='base_salary' AND active=1 AND deleted_at IS NULL AND is_system_default=1"));
        self::assertSame(4, (int) $this->scalar('SELECT COUNT(*) FROM hr_salary_components WHERE is_system_default=1 AND active=1 AND deleted_at IS NULL'));
        self::assertSame(0, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_components WHERE code='transport_allowance' AND active=1 AND deleted_at IS NULL"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_components WHERE code='transport_allowance' AND active=0 AND deleted_at IS NOT NULL"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_component_levels WHERE component_id=5 AND active=0 AND deleted_at IS NOT NULL"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_employee_compensations WHERE id=101 AND status='cancelled'"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_employee_compensations WHERE id=102 AND status='cancelled' AND effective_until='2025-12-31'"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_employee_compensations WHERE id=103 AND status='active'"));
        self::assertSame(3, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_component_changes WHERE id IN (201,202,204) AND status='cancelled' AND decided_by=0 AND decided_at IS NOT NULL"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_component_changes WHERE id=203 AND status='approved'"));
        self::assertSame(4, (int) $this->scalar("SELECT COUNT(*) FROM hr_approval_requests WHERE id IN (301,302,304,305) AND status='cancelled' AND completed_at IS NOT NULL"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_component_changes WHERE id=205 AND status='cancelled'"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_approval_requests WHERE id=303 AND status='submitted'"));
        self::assertSame(2, (int) $this->scalar("SELECT COUNT(*) FROM hr_audit_logs WHERE event_name='hr.payroll.component.archive_cleanup'"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_audit_logs WHERE event_name='hr.payroll.component_level.archive_cleanup'"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_audit_logs WHERE event_name='hr.payroll.compensation.archive_cleanup'"));
        self::assertSame(3, (int) $this->scalar("SELECT COUNT(*) FROM hr_audit_logs WHERE event_name='hr.payroll.component_change.cancelled_cleanup'"));
        self::assertSame(4, (int) $this->scalar("SELECT COUNT(*) FROM hr_audit_logs WHERE event_name='hr.payroll.component_approval.cancelled_cleanup'"));
        self::assertSame($payrollBefore, $this->payrollHistory());

        $audit = $this->row("SELECT before_payload, after_payload FROM hr_audit_logs WHERE event_name='hr.payroll.compensation.archive_cleanup' LIMIT 1");
        self::assertStringNotContainsString('amount', strtolower((string) $audit['before_payload'] . (string) $audit['after_payload']));
    }

    public function testCleanupIsIdempotentAndDownLeavesArchiveHistoryAndStatusesIntact(): void
    {
        $this->runMigration('up');
        $auditCount = (int) $this->scalar('SELECT COUNT(*) FROM hr_audit_logs');

        $this->runMigration('up');
        self::assertSame($auditCount, (int) $this->scalar('SELECT COUNT(*) FROM hr_audit_logs'));

        try {
            $this->runMigration('down');
            self::fail('Migration irreversible seharusnya menolak rollback otomatis.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('tidak dapat di-rollback otomatis', $exception->getMessage());
        }
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_components WHERE code='transport_allowance' AND active=0 AND deleted_at IS NOT NULL"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_employee_compensations WHERE id=101 AND status='cancelled'"));
        self::assertSame($auditCount, (int) $this->scalar('SELECT COUNT(*) FROM hr_audit_logs'));
    }

    public function testCleanupFailsBeforeMutationWhenProtectedDefaultClassificationIsAmbiguous(): void
    {
        $this->connection->exec("UPDATE hr_salary_components SET is_system_default=0 WHERE code='base_salary'");

        try {
            $this->runMigration('up');
            self::fail('Migration seharusnya berhenti ketika base_salary tidak ditandai sebagai default terlindungi.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('default', strtolower($exception->getMessage()));
        }

        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_components WHERE code='transport_allowance' AND active=1 AND deleted_at IS NULL"));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM hr_audit_logs'));
        $statusType = (string) $this->scalar("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hr_approval_requests' AND COLUMN_NAME='status'");
        self::assertStringNotContainsString('cancelled', $statusType);
    }

    private function runMigration(string $direction, ?BufferedOutput $output = null): void
    {
        $path = dirname(__DIR__, 3) . '/db/migrations/' . self::MIGRATION_VERSION . '_hr_payroll_component_archive_cleanup.php';
        if (!is_file($path)) {
            throw new RuntimeException('Migration payroll component archive cleanup belum dibuat.');
        }
        require_once $path;

        $adapter = new MysqlAdapter([
            'connection' => $this->connection,
            'name' => trim((string) getenv('KJPPT_MIGRATION_TEST_DB_NAME')),
        ]);
        $migration = new \HrPayrollComponentArchiveCleanup('migration_test', self::MIGRATION_VERSION);
        $migration->setAdapter($adapter);
        $migration->setOutput($output ?? new NullOutput());
        $migration->{$direction}();
    }

    private function resetFixtureSchema(): void
    {
        foreach ([
            'phinxlog', 'hr_payroll_slips', 'hr_payroll_finalizations', 'hr_payroll_input_snapshots',
            'hr_payroll_details', 'hr_payrolls', 'hr_audit_logs', 'hr_approval_requests',
            'hr_salary_component_changes', 'hr_employee_compensations', 'hr_salary_component_levels',
            'hr_salary_components',
        ] as $table) {
            $this->connection->exec("DROP TABLE IF EXISTS `{$table}`");
        }

        $schemas = [
            "CREATE TABLE hr_salary_components (id BIGINT UNSIGNED PRIMARY KEY, code VARCHAR(60) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL, type VARCHAR(30) NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, deleted_at DATETIME NULL, is_system_default TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB",
            "CREATE TABLE hr_salary_component_levels (id BIGINT UNSIGNED PRIMARY KEY, component_id BIGINT UNSIGNED NOT NULL, level_code VARCHAR(60) NOT NULL, level_name VARCHAR(120) NOT NULL, amount DECIMAL(15,2) NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, deleted_at DATETIME NULL) ENGINE=InnoDB",
            "CREATE TABLE hr_employee_compensations (id BIGINT UNSIGNED PRIMARY KEY, employee_id BIGINT UNSIGNED NOT NULL, component_id BIGINT UNSIGNED NOT NULL, amount DECIMAL(15,2) NOT NULL, status VARCHAR(30) NOT NULL, effective_from DATE NOT NULL, effective_until DATE NULL) ENGINE=InnoDB",
            "CREATE TABLE hr_salary_component_changes (id BIGINT UNSIGNED PRIMARY KEY, proposal_type VARCHAR(32) NOT NULL, component_id BIGINT UNSIGNED NULL, component_code VARCHAR(60) NULL, employee_id BIGINT UNSIGNED NULL, workflow_request_id BIGINT UNSIGNED NULL, status VARCHAR(24) NOT NULL, requested_by INT UNSIGNED NOT NULL, decided_by INT UNSIGNED NULL, decided_at DATETIME NULL) ENGINE=InnoDB",
            "CREATE TABLE hr_approval_requests (id BIGINT UNSIGNED PRIMARY KEY, entity_type VARCHAR(80) NOT NULL, entity_id BIGINT UNSIGNED NOT NULL, status ENUM('submitted','in_progress','approved','rejected','returned') NOT NULL DEFAULT 'submitted', completed_at DATETIME NULL) ENGINE=InnoDB",
            "CREATE TABLE hr_audit_logs (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT NOT NULL, event_name VARCHAR(120) NOT NULL, aggregate_type VARCHAR(80) NOT NULL, aggregate_id BIGINT NOT NULL, correlation_id CHAR(36) NULL, before_payload JSON NULL, after_payload JSON NULL, created_at DATETIME NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE hr_payrolls (id BIGINT UNSIGNED PRIMARY KEY, status VARCHAR(30) NOT NULL, input_hash CHAR(64) NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE hr_payroll_details (id BIGINT UNSIGNED PRIMARY KEY, payroll_id BIGINT UNSIGNED NOT NULL, description VARCHAR(255) NOT NULL, amount DECIMAL(15,2) NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE hr_payroll_input_snapshots (id BIGINT UNSIGNED PRIMARY KEY, payroll_id BIGINT UNSIGNED NOT NULL, payload JSON NOT NULL, source_hash CHAR(64) NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE hr_payroll_finalizations (id BIGINT UNSIGNED PRIMARY KEY, payroll_id BIGINT UNSIGNED NOT NULL, status VARCHAR(30) NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE hr_payroll_slips (id BIGINT UNSIGNED PRIMARY KEY, payroll_id BIGINT UNSIGNED NOT NULL, snapshot JSON NOT NULL) ENGINE=InnoDB",
        ];
        foreach ($schemas as $sql) {
            $this->connection->exec($sql);
        }
    }

    private function seedFixtureData(): void
    {
        $components = [
            [1, 'base_salary', 'Gaji Pokok', 1, 1, null],
            [2, 'position_allowance', 'Tunjangan Jabatan', 1, 1, null],
            [3, 'attendance_allowance', 'Tunjangan Kehadiran', 1, 1, null],
            [4, 'overtime_rate', 'Tarif Lembur', 1, 1, null],
            [5, 'transport_allowance', 'Tunjangan Transport', 0, 1, null],
            [6, 'legacy_extra', 'Komponen Lama', 0, 0, null],
        ];
        $insertComponent = $this->connection->prepare('INSERT INTO hr_salary_components (id,code,name,type,active,deleted_at,is_system_default) VALUES (?,?,?,\'earning\',?,?,?)');
        foreach ($components as [$id, $code, $name, $systemDefault, $active, $deletedAt]) {
            $insertComponent->execute([$id, $code, $name, $active, $deletedAt, $systemDefault]);
        }

        $this->connection->exec("INSERT INTO hr_salary_component_levels (id,component_id,level_code,level_name,amount,active,deleted_at) VALUES (501,5,'L1','Level 1',1000,1,NULL)");
        $this->connection->exec("INSERT INTO hr_employee_compensations (id,employee_id,component_id,amount,status,effective_from,effective_until) VALUES (101,71,5,1000,'active','2026-01-01',NULL),(102,71,5,500,'cancelled','2025-01-01','2025-12-31'),(103,71,1,3000,'active','2026-01-01',NULL)");
        $this->connection->exec("INSERT INTO hr_salary_component_changes (id,proposal_type,component_id,component_code,employee_id,workflow_request_id,status,requested_by) VALUES (201,'catalog_update',5,'transport_allowance',NULL,301,'draft',11),(202,'employee_assignment_create',5,'transport_allowance',71,302,'submitted',12),(203,'catalog_update',5,'transport_allowance',NULL,NULL,'approved',13),(204,'catalog_update',1,'base_salary',NULL,304,'submitted',14),(205,'catalog_update',5,'transport_allowance',NULL,305,'cancelled',15)");
        $this->connection->exec("INSERT INTO hr_approval_requests (id,entity_type,entity_id,status) VALUES (301,'payroll_component_change',201,'submitted'),(302,'payroll_component_change',202,'in_progress'),(303,'overtime',9001,'submitted'),(304,'payroll_component_change',204,'submitted'),(305,'payroll_component_change',205,'in_progress')");
        $this->connection->exec("INSERT INTO hr_payrolls (id,status,input_hash) VALUES (801,'draft',REPEAT('a',64))");
        $this->connection->exec("INSERT INTO hr_payroll_details (id,payroll_id,description,amount) VALUES (802,801,'Snapshot detail',4000)");
        $this->connection->exec("INSERT INTO hr_payroll_input_snapshots (id,payroll_id,payload,source_hash) VALUES (803,801,'{\"source\":\"synthetic\"}',REPEAT('b',64))");
        $this->connection->exec("INSERT INTO hr_payroll_finalizations (id,payroll_id,status) VALUES (804,801,'historical')");
        $this->connection->exec("INSERT INTO hr_payroll_slips (id,payroll_id,snapshot) VALUES (805,801,'{\"synthetic\":true}')");
    }

    /** @return array<string,list<array<string,mixed>>> */
    private function payrollHistory(): array
    {
        $history = [];
        foreach (['hr_payrolls', 'hr_payroll_details', 'hr_payroll_input_snapshots', 'hr_payroll_finalizations', 'hr_payroll_slips'] as $table) {
            $history[$table] = $this->connection->query("SELECT * FROM `{$table}` ORDER BY id")->fetchAll();
        }

        return $history;
    }

    private function scalar(string $sql): mixed
    {
        return $this->connection->query($sql)->fetchColumn();
    }

    /** @return array<string,mixed> */
    private function row(string $sql): array
    {
        return $this->connection->query($sql)->fetch() ?: [];
    }
}
