<?php

declare(strict_types=1);

namespace Tests\Migration;

use PDO;
use Phinx\Db\Adapter\MysqlAdapter;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Output\NullOutput;

final class AccessMemberDirectoryDynamicGrantsMigrationTest extends TestCase
{
    private const DATABASE_PREFIX = 'kjppt_login_as_migration_test_';

    private ?PDO $server = null;
    private ?PDO $connection = null;
    private string $database = '';
    private string $host = '127.0.0.1';
    private int $port = 3306;

    protected function setUp(): void
    {
        parent::setUp();
        $root = dirname(__DIR__, 3);
        \Dotenv\Dotenv::createImmutable($root)->safeLoad();
        $this->host = trim((string) (getenv('KJPPT_LOGIN_AS_MIGRATION_TEST_DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1')));
        if (!in_array(strtolower($this->host), ['localhost', '127.0.0.1', '::1'], true)) {
            self::markTestSkipped('Migrasi login-as hanya dijalankan pada MySQL lokal disposable.');
        }
        $this->port = (int) (getenv('KJPPT_LOGIN_AS_MIGRATION_TEST_DB_PORT') ?: ($_ENV['DB_PORT'] ?? 3306));
        $user = (string) (getenv('KJPPT_LOGIN_AS_MIGRATION_TEST_DB_USER') ?: ($_ENV['DB_USER'] ?? 'root'));
        $password = (string) (getenv('KJPPT_LOGIN_AS_MIGRATION_TEST_DB_PASS') ?: ($_ENV['DB_PASS'] ?? ''));

        try {
            $this->server = new PDO(
                "mysql:host={$this->host};port={$this->port};charset=utf8mb4",
                $user,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
            $this->database = self::DATABASE_PREFIX . bin2hex(random_bytes(5));
            $this->server->exec("CREATE DATABASE `{$this->database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->connection = new PDO(
                "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4",
                $user,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (\Throwable) {
            $this->dropFixtureDatabase();
            self::markTestSkipped('MySQL lokal tidak menyediakan database fixture migrasi login-as.');
        }

        $this->createFixtureSchema();
        $this->seedRolesAndLegacyPermission();
    }

    protected function tearDown(): void
    {
        $this->connection = null;
        $this->dropFixtureDatabase();
        $this->server = null;
        parent::tearDown();
    }

    public function testDirectoryPermissionPreservesCustomRoleGrantsButKeepsMembersOut(): void
    {
        $this->runMigration(
            20261021010000,
            'AccessCooperativeMemberImpersonation',
            'access_cooperative_member_impersonation'
        );
        $this->runMigration(
            20261021020000,
            'AccessMemberDirectoryDynamicGrants',
            'access_member_directory_dynamic_grants'
        );

        self::assertSame(1, $this->grantCount('cooperative_admin', 'coop.member.directory.view'));
        self::assertSame(1, $this->grantCount('cooperative_custom_manager', 'coop.member.directory.view'));
        self::assertSame(0, $this->grantCount('cooperative_member', 'coop.member.directory.view'));

        $this->runMigration(
            20261021020000,
            'AccessMemberDirectoryDynamicGrants',
            'access_member_directory_dynamic_grants'
        );
        self::assertSame(1, $this->grantCount('cooperative_custom_manager', 'coop.member.directory.view'));
    }

    private function createFixtureSchema(): void
    {
        foreach ([
            'CREATE TABLE hr_roles (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(80) NOT NULL UNIQUE,
                workspace VARCHAR(30) NOT NULL DEFAULT \'cooperative\',
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                deleted_at DATETIME NULL
            ) ENGINE=InnoDB',
            'CREATE TABLE hr_permissions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(120) NOT NULL UNIQUE,
                name VARCHAR(160) NOT NULL,
                description VARCHAR(255) NOT NULL,
                workspace VARCHAR(30) NOT NULL,
                module VARCHAR(80) NOT NULL,
                group_label VARCHAR(80) NOT NULL,
                risk_level VARCHAR(20) NOT NULL,
                sort_order INT NOT NULL DEFAULT 100,
                is_system TINYINT(1) NOT NULL DEFAULT 1,
                is_active TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB',
            'CREATE TABLE hr_role_permissions (
                role_id BIGINT UNSIGNED NOT NULL,
                permission_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (role_id, permission_id)
            ) ENGINE=InnoDB',
        ] as $sql) {
            $this->connection?->exec($sql);
        }
    }

    private function seedRolesAndLegacyPermission(): void
    {
        $this->connection?->exec(
            "INSERT INTO hr_roles (code, workspace) VALUES
                ('cooperative_admin', 'cooperative'),
                ('cooperative_member', 'cooperative'),
                ('cooperative_custom_manager', 'cooperative')"
        );
        $this->connection?->exec(
            "INSERT INTO hr_permissions
                (code, name, description, workspace, module, group_label, risk_level, sort_order, is_system, is_active)
             VALUES ('coop.member.view', 'Melihat Anggota', 'Akses lama yang diberikan secara dinamis',
                'cooperative', 'member', 'Data Anggota', 'medium', 100, 1, 1)"
        );
        $this->connection?->exec(
            "INSERT INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code IN ('cooperative_member', 'cooperative_custom_manager')
               AND p.code = 'coop.member.view'"
        );
    }

    private function runMigration(int $version, string $class, string $suffix): void
    {
        $path = dirname(__DIR__, 3) . '/db/migrations/' . $version . '_' . $suffix . '.php';
        if (!is_file($path)) {
            throw new RuntimeException('Migration direktori anggota tidak ditemukan.');
        }
        require_once $path;
        $adapter = new MysqlAdapter(['connection' => $this->connection, 'name' => $this->database]);
        $migration = new $class('login_as_migration_test', $version);
        $migration->setAdapter($adapter);
        $migration->setOutput(new NullOutput());
        $migration->up();
    }

    private function grantCount(string $roleCode, string $permissionCode): int
    {
        $statement = $this->connection?->prepare(
            'SELECT COUNT(*) FROM hr_role_permissions rp
             JOIN hr_roles r ON r.id = rp.role_id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE r.code = ? AND p.code = ?'
        );
        $statement?->execute([$roleCode, $permissionCode]);
        return (int) $statement?->fetchColumn();
    }

    private function dropFixtureDatabase(): void
    {
        if ($this->server === null || !preg_match('/^kjppt_login_as_migration_test_[a-f0-9]{10}$/', $this->database)) {
            return;
        }
        $this->server->exec("DROP DATABASE IF EXISTS `{$this->database}`");
        $this->database = '';
    }
}
