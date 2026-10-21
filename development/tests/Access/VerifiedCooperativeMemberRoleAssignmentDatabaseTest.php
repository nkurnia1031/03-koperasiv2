<?php

declare(strict_types=1);

namespace Tests\Access;

use PDO;
use Phinx\Db\Adapter\MysqlAdapter;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Output\NullOutput;

final class VerifiedCooperativeMemberRoleAssignmentDatabaseTest extends TestCase
{
    private const DATABASE_PREFIX = 'kjppt_verified_member_role_test_';

    private ?PDO $server = null;
    private ?PDO $connection = null;
    private string $database = '';
    private string $host = '127.0.0.1';
    private int $port = 3306;
    private string $user = 'root';
    private string $password = '';

    protected function setUp(): void
    {
        parent::setUp();
        $root = dirname(__DIR__, 3);
        \Dotenv\Dotenv::createImmutable($root)->safeLoad();
        $this->host = trim((string) (getenv('KJPPT_MEMBER_ROLE_TEST_DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1')));
        if (!in_array(strtolower($this->host), ['localhost', '127.0.0.1', '::1'], true)) {
            self::markTestSkipped('Role anggota hanya diuji pada MySQL lokal disposable.');
        }
        $this->port = (int) (getenv('KJPPT_MEMBER_ROLE_TEST_DB_PORT') ?: ($_ENV['DB_PORT'] ?? 3306));
        $this->user = (string) (getenv('KJPPT_MEMBER_ROLE_TEST_DB_USER') ?: ($_ENV['DB_USER'] ?? 'root'));
        $this->password = (string) (getenv('KJPPT_MEMBER_ROLE_TEST_DB_PASS') ?: ($_ENV['DB_PASS'] ?? ''));

        try {
            $this->server = new PDO(
                "mysql:host={$this->host};port={$this->port};charset=utf8mb4",
                $this->user,
                $this->password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
            $this->database = self::DATABASE_PREFIX . bin2hex(random_bytes(5));
            $this->server->exec("CREATE DATABASE `{$this->database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->connection = new PDO(
                "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4",
                $this->user,
                $this->password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (\Throwable) {
            $this->dropFixtureDatabase();
            self::markTestSkipped('MySQL lokal tidak menyediakan database fixture role anggota.');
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

    public function testMigrationBackfillsOnlyVerifiedActiveMembersWithoutPriorOrConflictingRoles(): void
    {
        $this->seedMember(101, true, 'Aktif', 'Anggota');
        $this->seedMember(102, false, 'Aktif', 'Anggota');
        $this->seedMember(103, true, 'Aktif', 'Anggota');
        $this->seedMember(104, true, 'Aktif', 'Anggota');
        $this->seedMember(105, true, 'Aktif', 'Anggota');
        $this->seedMember(106, true, 'Nonaktif', 'Anggota');
        $this->seedMember(107, true, 'Aktif', 'Admin');
        $this->seedAssignment(103, 'cooperative_member', '2000-01-01', date('Y-m-d', strtotime('yesterday')));
        $this->seedAssignment(104, 'cooperative_admin', date('Y-m-d'), null);
        $this->seedAssignment(105, 'cooperative_member', date('Y-m-d'), null);

        $this->runMigration();

        self::assertSame(1, $this->assignmentCount(101, 'cooperative_member'));
        self::assertSame(0, $this->assignmentCount(102, 'cooperative_member'));
        self::assertSame(1, $this->assignmentCount(103, 'cooperative_member'), 'An intentionally ended assignment is preserved.');
        self::assertSame(0, $this->activeAssignmentCount(103, 'cooperative_member'));
        self::assertSame(0, $this->assignmentCount(104, 'cooperative_member'), 'An existing operator role is not combined with the member role.');
        self::assertSame(1, $this->assignmentCount(105, 'cooperative_member'));
        self::assertSame(0, $this->assignmentCount(106, 'cooperative_member'));
        self::assertSame(0, $this->assignmentCount(107, 'cooperative_member'));

        $this->runMigration();
        self::assertSame(1, $this->assignmentCount(101, 'cooperative_member'), 'Running the backfill twice does not duplicate assignments.');
    }

    public function testVerificationProvisionerAddsRoleForNewVerifiedMembersAndIsIdempotent(): void
    {
        $this->seedMember(201, true, 'Aktif', 'Anggota');
        $this->seedMember(202, false, 'Aktif', 'Anggota');
        $this->seedMember(203, true, 'Aktif', 'Anggota');
        $this->seedAssignment(203, 'cooperative_admin', date('Y-m-d'), null);
        $connection = new VerifiedMemberRoleTestConnection($this->connection);
        $provisioner = new \app\Cooperative\Membership\VerifiedMemberRoleProvisioner($connection);

        $provisioner->ensure(201, 900);
        $provisioner->ensure(201, 900);
        $provisioner->ensure(202, 900);
        $provisioner->ensure(203, 900);

        self::assertSame(1, $this->assignmentCount(201, 'cooperative_member'));
        self::assertSame(900, $this->assignedBy(201, 'cooperative_member'));
        self::assertSame(0, $this->assignmentCount(202, 'cooperative_member'));
        self::assertSame(0, $this->assignmentCount(203, 'cooperative_member'));
    }

    private function createFixtureSchema(): void
    {
        foreach ([
            "CREATE TABLE anggota (idAnggota BIGINT UNSIGNED NOT NULL PRIMARY KEY, noAnggota VARCHAR(40) NULL, level VARCHAR(40) NULL, status VARCHAR(40) NULL) ENGINE=InnoDB",
            'CREATE TABLE verifikasi (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, idAnggota BIGINT UNSIGNED NOT NULL, oleh BIGINT UNSIGNED NULL, created_at DATETIME NULL, KEY idx_test_verified_member (idAnggota)) ENGINE=InnoDB',
            "CREATE TABLE hr_roles (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, code VARCHAR(80) NOT NULL UNIQUE, workspace VARCHAR(30) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, deleted_at DATETIME NULL) ENGINE=InnoDB",
            'CREATE TABLE hr_account_roles (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, idAnggota BIGINT UNSIGNED NOT NULL, role_id BIGINT UNSIGNED NOT NULL, effective_from DATE NOT NULL, effective_until DATE NULL, assigned_by BIGINT UNSIGNED NULL, KEY idx_test_account_role (idAnggota, role_id)) ENGINE=InnoDB',
        ] as $sql) {
            $this->connection?->exec($sql);
        }
    }

    private function seedRoles(): void
    {
        $this->connection?->exec(
            "INSERT INTO hr_roles (code, workspace) VALUES ('cooperative_member', 'cooperative'), ('cooperative_admin', 'cooperative')"
        );
    }

    private function seedMember(int $id, bool $verified, string $status, string $level): void
    {
        $insert = $this->connection?->prepare('INSERT INTO anggota (idAnggota, noAnggota, level, status) VALUES (?, ?, ?, ?)');
        $insert?->execute([$id, 'TEST-' . $id, $level, $status]);
        if ($verified) {
            $this->connection?->prepare('INSERT INTO verifikasi (idAnggota, oleh, created_at) VALUES (?, ?, NOW())')?->execute([$id, 900]);
        }
    }

    private function seedAssignment(int $memberId, string $roleCode, string $from, ?string $until): void
    {
        $statement = $this->connection?->prepare(
            'INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
             SELECT ?, id, ?, ?, ? FROM hr_roles WHERE code = ?'
        );
        $statement?->execute([$memberId, $from, $until, 900, $roleCode]);
    }

    private function runMigration(): void
    {
        $path = dirname(__DIR__, 3) . '/db/migrations/20261021030000_access_verified_cooperative_member_assignments.php';
        if (!is_file($path)) {
            throw new RuntimeException('Migration role anggota terverifikasi belum tersedia.');
        }
        require_once $path;
        $adapter = new MysqlAdapter(['connection' => $this->connection, 'name' => $this->database]);
        $migration = new \AccessVerifiedCooperativeMemberAssignments('verified_member_role_test', 20261021030000);
        $migration->setAdapter($adapter);
        $migration->setOutput(new NullOutput());
        $migration->up();
    }

    private function assignmentCount(int $memberId, string $roleCode): int
    {
        $statement = $this->connection?->prepare(
            'SELECT COUNT(*) FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id WHERE ar.idAnggota = ? AND r.code = ?'
        );
        $statement?->execute([$memberId, $roleCode]);
        return (int) $statement?->fetchColumn();
    }

    private function activeAssignmentCount(int $memberId, string $roleCode): int
    {
        $statement = $this->connection?->prepare(
            'SELECT COUNT(*) FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id
             WHERE ar.idAnggota = ? AND r.code = ? AND ar.effective_from <= CURRENT_DATE()
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())'
        );
        $statement?->execute([$memberId, $roleCode]);
        return (int) $statement?->fetchColumn();
    }

    private function assignedBy(int $memberId, string $roleCode): int
    {
        $statement = $this->connection?->prepare(
            'SELECT ar.assigned_by FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id WHERE ar.idAnggota = ? AND r.code = ?'
        );
        $statement?->execute([$memberId, $roleCode]);
        return (int) $statement?->fetchColumn();
    }

    private function dropFixtureDatabase(): void
    {
        if ($this->server === null || !preg_match('/^kjppt_verified_member_role_test_[a-f0-9]{10}$/', $this->database)) {
            return;
        }
        $this->server->exec("DROP DATABASE IF EXISTS `{$this->database}`");
        $this->database = '';
    }
}

final class VerifiedMemberRoleTestConnection
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function run(string $sql, mixed ...$parameters): int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement->rowCount();
    }

    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }
}
