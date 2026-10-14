<?php

declare(strict_types=1);

namespace Tests\Migration;

use PDO;
use Phinx\Db\Adapter\MysqlAdapter;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Output\NullOutput;

final class PayrollComponentGlobalStatusMigrationDatabaseTest extends TestCase
{
    private const DATABASE_PREFIX = 'kjppt_payroll_component_global_status_28b_test_';
    private const MIGRATION_VERSION = 20261014010000;

    private ?PDO $connection = null;
    private string $database = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->database = trim((string) getenv('KJPPT_COMPONENT_28B_MIGRATION_TEST_DB_NAME'));
        if ($this->database === '') {
            self::markTestSkipped('Set KJPPT_COMPONENT_28B_MIGRATION_TEST_DB_NAME ke schema MySQL disposable untuk migration payroll 28B.');
        }
        if (!str_starts_with($this->database, self::DATABASE_PREFIX)) {
            self::fail('Tes migration payroll 28B hanya boleh memakai database dengan prefix task 28B yang ditetapkan.');
        }

        \Dotenv\Dotenv::createImmutable(dirname(__DIR__, 3))->safeLoad();
        $host = trim((string) (getenv('KJPPT_COMPONENT_28B_MIGRATION_TEST_DB_HOST') ?: getenv('KJPPT_MIGRATION_TEST_DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1')));
        if (!in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
            self::fail('Tes migration payroll 28B hanya boleh tersambung ke MySQL lokal.');
        }

        try {
            $port = (int) (getenv('KJPPT_COMPONENT_28B_MIGRATION_TEST_DB_PORT') ?: getenv('KJPPT_MIGRATION_TEST_DB_PORT') ?: ($_ENV['DB_PORT'] ?? 3306));
            $user = (string) (getenv('KJPPT_COMPONENT_28B_MIGRATION_TEST_DB_USER') ?: getenv('KJPPT_MIGRATION_TEST_DB_USER') ?: ($_ENV['DB_USER'] ?? 'root'));
            $password = (string) (getenv('KJPPT_COMPONENT_28B_MIGRATION_TEST_DB_PASS') ?: getenv('KJPPT_MIGRATION_TEST_DB_PASS') ?: ($_ENV['DB_PASS'] ?? ''));
            $this->connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$this->database};charset=utf8mb4",
                $user,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (\Throwable $exception) {
            self::markTestSkipped('Schema MySQL disposable untuk tes migration payroll 28B tidak tersedia: ' . $exception->getMessage());
        }

        $this->resetFixtureSchema();
        $this->seedFixtureData();
    }

    protected function tearDown(): void
    {
        $this->connection = null;
        parent::tearDown();
    }

    public function testMigrationSeedsOnlyProtectedDefaultsAndGrantsAdminAndBendahara(): void
    {
        $this->runMigration('up');

        self::assertSame(4, (int) $this->scalar('SELECT COUNT(*) FROM hr_salary_component_global_statuses'));
        self::assertSame(4, (int) $this->scalar('SELECT COUNT(*) FROM hr_salary_component_global_statuses WHERE is_enabled=1 AND effective_from=\'1900-01-01\' AND actor_id=0'));
        self::assertSame(0, (int) $this->scalar("SELECT COUNT(*) FROM hr_salary_component_global_statuses s JOIN hr_salary_components c ON c.id=s.component_id WHERE c.code='dynamic_allowance'"));
        self::assertSame(6, (int) $this->scalar('SELECT COUNT(*) FROM hr_role_permissions'));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_role_permissions rp JOIN hr_roles r ON r.id=rp.role_id JOIN hr_permissions p ON p.id=rp.permission_id WHERE r.code='bendahara' AND p.code='hrd.payroll.component.assign'"));

        $this->runMigration('up');
        self::assertSame(4, (int) $this->scalar('SELECT COUNT(*) FROM hr_salary_component_global_statuses'));
        self::assertSame(6, (int) $this->scalar('SELECT COUNT(*) FROM hr_role_permissions'));
    }

    public function testMigrationFailsBeforeCreatingStatusTableWhenProtectedDefaultIsMissing(): void
    {
        $this->connection->exec("DELETE FROM hr_salary_components WHERE code='overtime_rate'");

        try {
            $this->runMigration('up');
            self::fail('Migration harus berhenti jika salah satu komponen default terlindungi tidak ada.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('empat komponen default', $exception->getMessage());
        }

        self::assertSame(0, (int) $this->scalar("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hr_salary_component_global_statuses'"));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM hr_permissions'));
    }

    public function testMigrationRollbackRefusesToDeleteRealStatusHistory(): void
    {
        $this->runMigration('up');
        $this->connection->exec("INSERT INTO hr_salary_component_global_statuses (component_id,is_enabled,effective_from,actor_id) VALUES (2,0,'2026-10-01',77)");

        try {
            $this->runMigration('down');
            self::fail('Rollback seharusnya menolak penghapusan status yang memiliki histori nyata.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('tidak dapat dihapus', $exception->getMessage());
        }

        self::assertSame(5, (int) $this->scalar('SELECT COUNT(*) FROM hr_salary_component_global_statuses'));
        self::assertSame(4, (int) $this->scalar('SELECT COUNT(*) FROM hr_salary_component_global_statuses WHERE actor_id=0'));
    }

    public function testMigrationRollbackDropsOnlySeedStatusesWhenNoChangesExist(): void
    {
        $this->runMigration('up');
        $this->runMigration('down');

        self::assertSame(0, (int) $this->scalar("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hr_salary_component_global_statuses'"));
        self::assertSame(5, (int) $this->scalar('SELECT COUNT(*) FROM hr_salary_components'));
        self::assertSame(2, (int) $this->scalar('SELECT COUNT(*) FROM hr_permissions'));
    }

    private function runMigration(string $direction): void
    {
        $path = dirname(__DIR__, 3) . '/db/migrations/' . self::MIGRATION_VERSION . '_hr_payroll_component_global_status.php';
        if (!is_file($path)) {
            throw new RuntimeException('Migration payroll component global status belum dibuat.');
        }
        require_once $path;

        $adapter = new MysqlAdapter(['connection' => $this->connection, 'name' => $this->database]);
        $migration = new \HrPayrollComponentGlobalStatus('migration_test', self::MIGRATION_VERSION);
        $migration->setAdapter($adapter);
        $migration->setOutput(new NullOutput());
        $migration->{$direction}();
    }

    private function resetFixtureSchema(): void
    {
        foreach (['hr_role_permissions', 'hr_permissions', 'hr_roles', 'hr_salary_component_global_statuses', 'hr_salary_components'] as $table) {
            $this->connection->exec("DROP TABLE IF EXISTS `{$table}`");
        }

        foreach ([
            'CREATE TABLE hr_salary_components (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, code VARCHAR(60) NOT NULL UNIQUE, is_system_default TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB',
            'CREATE TABLE hr_roles (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, code VARCHAR(60) NOT NULL UNIQUE) ENGINE=InnoDB',
            'CREATE TABLE hr_permissions (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, code VARCHAR(120) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE hr_role_permissions (role_id BIGINT UNSIGNED NOT NULL, permission_id BIGINT UNSIGNED NOT NULL, PRIMARY KEY (role_id, permission_id), FOREIGN KEY (role_id) REFERENCES hr_roles(id), FOREIGN KEY (permission_id) REFERENCES hr_permissions(id)) ENGINE=InnoDB',
        ] as $schema) {
            $this->connection->exec($schema);
        }
    }

    private function seedFixtureData(): void
    {
        $this->connection->exec("INSERT INTO hr_salary_components (id,code,is_system_default) VALUES (1,'base_salary',1),(2,'position_allowance',1),(3,'attendance_allowance',1),(4,'overtime_rate',1),(5,'dynamic_allowance',0)");
        $this->connection->exec("INSERT INTO hr_roles (id,code) VALUES (1,'super_admin'),(2,'payroll_admin'),(3,'bendahara'),(4,'employee')");
    }

    private function scalar(string $sql): mixed
    {
        return $this->connection->query($sql)->fetchColumn();
    }
}
