<?php

declare(strict_types=1);

namespace Tests\Migration;

use PDO;
use Phinx\Db\Adapter\MysqlAdapter;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Output\NullOutput;

final class AccessCentralCooperativePermissionsMigrationDatabaseTest extends TestCase
{
    private const DATABASE_PREFIX = 'kjppt_auth_31_migration_test_';

    private ?PDO $server = null;
    private ?PDO $connection = null;
    private string $database = '';
    private int $port = 3306;
    private string $host = '127.0.0.1';

    protected function setUp(): void
    {
        parent::setUp();
        $root = dirname(__DIR__, 3);
        \Dotenv\Dotenv::createImmutable($root)->safeLoad();
        $this->host = trim((string) (getenv('KJPPT_AUTH_31_MIGRATION_TEST_DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1')));
        if (!in_array(strtolower($this->host), ['localhost', '127.0.0.1', '::1'], true)) {
            self::markTestSkipped('Migration authorization hanya dijalankan pada MySQL lokal disposable.');
        }
        $this->port = (int) (getenv('KJPPT_AUTH_31_MIGRATION_TEST_DB_PORT') ?: ($_ENV['DB_PORT'] ?? 3306));
        $user = (string) (getenv('KJPPT_AUTH_31_MIGRATION_TEST_DB_USER') ?: ($_ENV['DB_USER'] ?? 'root'));
        $password = (string) (getenv('KJPPT_AUTH_31_MIGRATION_TEST_DB_PASS') ?: ($_ENV['DB_PASS'] ?? ''));

        try {
            $this->server = new PDO(
                "mysql:host={$this->host};port={$this->port};charset=utf8mb4",
                $user,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
            $this->database = self::DATABASE_PREFIX . bin2hex(random_bytes(5));
            if (!preg_match('/^kjppt_auth_31_migration_test_[a-f0-9]{10}$/', $this->database)) {
                self::fail('Nama database fixture authorization tidak valid.');
            }
            $this->server->exec("CREATE DATABASE `{$this->database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->connection = new PDO(
                "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4",
                $user,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (\Throwable) {
            $this->dropFixtureDatabase();
            self::markTestSkipped('MySQL lokal tidak menyediakan database fixture authorization yang diperlukan.');
        }

        $this->createFixtureSchema();
        $this->seedRoles();
    }

    protected function tearDown(): void
    {
        $this->connection = null;
        $this->dropFixtureDatabase();
        $this->server = null;
        parent::tearDown();
    }

    public function testUpgradeIsIdempotentAndKeepsDynamicGrantsWhileRemovingMigrationAdminDefault(): void
    {
        $this->runMigration(20261016010000, 'AccessRootRouterPermissions');
        $this->runMigration(20261016020000, 'AccessCentralCooperativePermissions');
        $this->runMigration(20261016030000, 'AccessDataScopePermissions');
        $this->runMigration(20261016040000, 'AccessMemberCrudProfilePermissions');
        $this->runMigration(20261016050000, 'AccessCentralizedDashboardAuthorization');

        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_permissions WHERE code='coop.workspace.access' AND workspace='cooperative' AND is_active=1"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_permissions WHERE code='coop.savings.view.all' AND workspace='cooperative' AND is_active=1"));
        self::assertSame(1, $this->grantCount('cooperative_member', 'coop.workspace.access'));
        self::assertSame(0, $this->grantCount('cooperative_member', 'coop.savings.view.all'));
        self::assertSame(1, $this->grantCount('cooperative_pengawas', 'coop.savings.view.all'));
        self::assertSame(1, $this->grantCount('super_admin', 'coop.savings.view.all'));
        self::assertSame(0, $this->grantCount('cooperative_member', 'coop.member.records.manage'));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_permissions WHERE code='coop.dashboard.aggregate.view' AND workspace='cooperative' AND is_active=1"));
        self::assertSame(0, $this->grantCount('cooperative_member', 'coop.dashboard.aggregate.view'));
        self::assertSame(1, $this->grantCount('cooperative_admin', 'coop.dashboard.aggregate.view'));
        self::assertSame(1, $this->grantCount('super_admin', 'coop.dashboard.aggregate.view'));
        self::assertSame(0, $this->grantCount('cooperative_admin', 'coop.system.migration'));
        self::assertSame(1, $this->grantCount('super_admin', 'coop.system.migration'));

        $this->grant('cooperative_member', 'coop.proxy.view.all');
        $this->grant('cooperative_admin', 'coop.system.migration');
        $this->runMigration(20261016010000, 'AccessRootRouterPermissions');
        $this->runMigration(20261016020000, 'AccessCentralCooperativePermissions');
        $this->runMigration(20261016030000, 'AccessDataScopePermissions');
        $this->grant('cooperative_member', 'coop.member.records.manage');
        $this->runMigration(20261016040000, 'AccessMemberCrudProfilePermissions');
        $this->runMigration(20261016040000, 'AccessMemberCrudProfilePermissions');
        $this->runMigration(20261016050000, 'AccessCentralizedDashboardAuthorization');
        $this->grant('cooperative_member', 'coop.dashboard.aggregate.view');
        $this->runMigration(20261016050000, 'AccessCentralizedDashboardAuthorization');

        self::assertSame(1, $this->grantCount('cooperative_member', 'coop.proxy.view.all'), 'An explicit dynamic grant must survive an idempotent upgrade.');
        self::assertSame(1, $this->grantCount('cooperative_member', 'coop.member.records.manage'), 'An explicit role grant must survive an idempotent upgrade.');
        self::assertSame(0, $this->grantCount('cooperative_admin', 'coop.system.migration'), 'Migration Web stays on the explicit central bootstrap/superadmin rule.');
        self::assertSame(1, $this->grantCount('cooperative_admin', 'coop.member.view.all'));
        self::assertSame(0, $this->grantCount('cooperative_member', 'coop.member.view.all'));
        self::assertSame(1, $this->grantCount('cooperative_admin', 'coop.member.profile.manage'));
        self::assertSame(0, $this->grantCount('cooperative_member', 'coop.member.profile.manage'));
        self::assertSame(1, $this->grantCount('cooperative_member', 'coop.member.profile.update'));
        self::assertSame(1, $this->grantCount('cooperative_member', 'coop.member.records.manage'), 'Explicit role changes must remain editable after migration.');
        self::assertSame(1, $this->grantCount('cooperative_admin', 'coop.member.records.manage'));
        self::assertSame(1, $this->grantCount('cooperative_sekretaris', 'coop.member.records.manage'));
        self::assertSame(1, $this->grantCount('cooperative_member', 'coop.dashboard.aggregate.view'), 'Manual dashboard grants remain editable and are not removed by migration reruns.');
        self::assertSame(1, $this->grantCount('cooperative_admin', 'coop.feedback.respond'));
        self::assertSame(0, $this->grantCount('cooperative_member', 'coop.feedback.respond'));
        self::assertSame(1, $this->grantCount('manager', 'hrd.demo.readiness.view'));
        self::assertSame(0, $this->grantCount('manager', 'coop.demo.readiness.view'));
    }

    public function testSuratKuasaMemberApprovalDoesNotGrantCampaignManagement(): void
    {
        $this->runMigration(20261016010000, 'AccessRootRouterPermissions');
        $this->runMigration(20261016020000, 'AccessCentralCooperativePermissions');
        $this->runMigration(20261016030000, 'AccessDataScopePermissions');
        $this->runMigration(20261016040000, 'AccessMemberCrudProfilePermissions');
        $this->runMigration(20261016050000, 'AccessCentralizedDashboardAuthorization');

        // These represent the broad grants seeded by the previous shared permission.
        $this->grant('cooperative_member', 'coop.proxy.manage');
        $this->grant('cooperative_sekretaris', 'coop.proxy.manage');
        $this->connection?->exec("INSERT INTO hr_roles (code,workspace) VALUES ('cooperative_custom_manager','cooperative')");
        $this->grant('cooperative_custom_manager', 'coop.proxy.manage');

        $this->runMigration(20261016060000, 'AccessSuratKuasaMemberApproval');

        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM hr_permissions WHERE code='coop.proxy.approve' AND workspace='cooperative' AND is_active=1"));
        self::assertSame(1, $this->grantCount('cooperative_member', 'coop.proxy.approve'));
        self::assertSame(1, $this->grantCount('cooperative_sekretaris', 'coop.proxy.approve'));
        self::assertSame(0, $this->grantCount('cooperative_member', 'coop.proxy.manage'));
        self::assertSame(0, $this->grantCount('cooperative_sekretaris', 'coop.proxy.manage'));
        self::assertSame(1, $this->grantCount('cooperative_admin', 'coop.proxy.manage'));
        self::assertSame(1, $this->grantCount('super_admin', 'coop.proxy.manage'));
        self::assertSame(1, $this->grantCount('cooperative_custom_manager', 'coop.proxy.manage'), 'Custom dynamic role grants remain configurable.');
    }

    private function createFixtureSchema(): void
    {
        foreach ([
            'CREATE TABLE hr_roles (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(80) NOT NULL UNIQUE,
                workspace VARCHAR(30) NOT NULL DEFAULT \'hrd\',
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

    private function seedRoles(): void
    {
        $root = dirname(__DIR__, 3);
        $roleWorkspaces = ['super_admin' => 'global', 'cooperative_admin' => 'cooperative'];
        foreach ((new \router\RouteRegistry(require $root . '/router/routes.php'))->all() as $route) {
            foreach ($route['default_role_codes'] as $roleCode) {
                $roleWorkspaces[$roleCode] ??= (string) $route['workspace'];
            }
        }
        foreach (require $root . '/router/permissions.php' as $permission) {
            foreach (($permission['default_role_codes'] ?? []) as $roleCode) {
                $roleWorkspaces[$roleCode] ??= (string) $permission['workspace'];
            }
        }
        $insert = $this->connection?->prepare('INSERT IGNORE INTO hr_roles (code, workspace) VALUES (?, ?)');
        foreach ($roleWorkspaces as $roleCode => $workspace) {
            $insert?->execute([$roleCode, $workspace]);
        }
    }

    private function runMigration(int $version, string $class): void
    {
        $migrationFiles = [
            20261016010000 => 'root_router_permissions',
            20261016020000 => 'central_cooperative_permissions',
            20261016030000 => 'data_scope_permissions',
            20261016040000 => 'member_crud_profile_permissions',
            20261016050000 => 'centralized_dashboard_authorization',
            20261016060000 => 'surat_kuasa_member_approval',
        ];
        $fileSuffix = $migrationFiles[$version] ?? null;
        if ($fileSuffix === null) {
            throw new RuntimeException('Versi migration authorization tidak dikenal.');
        }
        $path = dirname(__DIR__, 3) . '/db/migrations/' . $version . '_access_' . $fileSuffix . '.php';
        if (!is_file($path)) {
            throw new RuntimeException('Migration authorization tidak ditemukan.');
        }
        require_once $path;
        $adapter = new MysqlAdapter(['connection' => $this->connection, 'name' => $this->database]);
        $migration = new $class('migration_test', $version);
        $migration->setAdapter($adapter);
        $migration->setOutput(new NullOutput());
        $migration->up();
    }

    private function grant(string $roleCode, string $permissionCode): void
    {
        $this->connection?->exec(
            "INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = " . $this->connection->quote($roleCode) . " AND p.code = " . $this->connection->quote($permissionCode)
        );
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

    private function scalar(string $sql): mixed
    {
        return $this->connection?->query($sql)->fetchColumn();
    }

    private function dropFixtureDatabase(): void
    {
        if ($this->server === null || !preg_match('/^kjppt_auth_31_migration_test_[a-f0-9]{10}$/', $this->database)) {
            return;
        }
        $this->server->exec("DROP DATABASE IF EXISTS `{$this->database}`");
        $this->database = '';
    }
}
