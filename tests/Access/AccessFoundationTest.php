<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\AccessAuditLogger;
use app\Access\AccessPermissionGate;
use app\Access\AccessPolicy;
use app\Access\RoleService;
use app\Access\PermissionCatalog;
use app\HRD\Contracts\HrAuthorizationException;
use PHPUnit\Framework\TestCase;

final class AccessFoundationTest extends TestCase
{
    public function testDynamicAssignmentAllowsMatchingPermission(): void
    {
        $connection = new AccessFakeConnection([
            'permission' => [(object) ['id' => 10]],
        ]);

        self::assertTrue((new AccessPermissionGate($connection))->allows(5, 'coop.member.view'));
    }

    public function testDynamicAssignmentDeniesPermissionNotAssigned(): void
    {
        $connection = new AccessFakeConnection([
            'permission' => [],
            'assignment' => [(object) ['id' => 2]],
        ]);

        self::assertFalse((new AccessPermissionGate($connection))->allows(5, 'coop.member.delete'));
    }

    public function testLegacyAdminFallbackRequiresDatabaseConfirmation(): void
    {
        $admin = new AccessFakeConnection(['legacy_admin' => [(object) ['ok' => 1]]]);
        $member = new AccessFakeConnection();

        self::assertTrue((new AccessPermissionGate($admin))->allows(0, 'coop.member.view'));
        self::assertFalse((new AccessPermissionGate($member))->allows(0, 'coop.member.view'));
    }

    public function testMemberCannotReceiveHrdRole(): void
    {
        $connection = new AccessFakeConnection([
            'role' => [(object) ['id' => 3, 'code' => 'employee', 'workspace' => 'hrd', 'is_system' => 0, 'is_active' => 1, 'deleted_at' => null]],
            'member' => [(object) ['noAnggota' => 'KJPPT-001']],
        ]);

        $this->expectException(HrAuthorizationException::class);
        (new AccessPolicy($connection))->assertAssignmentAllowed(9, 5, 'employee');
    }

    public function testRoleCannotMixPermissionFromAnotherWorkspace(): void
    {
        $connection = new AccessFakeConnection([
            'permission' => [(object) ['id' => 10]],
            'role' => [(object) ['id' => 3, 'code' => 'employee', 'workspace' => 'hrd', 'is_system' => 0, 'is_active' => 1, 'deleted_at' => null]],
            'permission_workspace' => [(object) ['code' => 'coop.member.view', 'workspace' => 'cooperative']],
        ]);

        $this->expectException(\app\HRD\Contracts\HrConflictException::class);
        (new RoleService($connection))->replacePermissions(1, 3, ['coop.member.view']);
    }

    public function testLastSuperAdminAssignmentCannotBeRevoked(): void
    {
        $connection = new AccessFakeConnection([
            'revocable_assignment' => [(object) ['id' => 8, 'code' => 'super_admin']],
            'active_super_admins' => [(object) ['total' => 1]],
        ]);

        $this->expectException(HrAuthorizationException::class);
        (new AccessPolicy($connection))->assertAssignmentRevocable(8);
    }

    public function testSuperAdminAssignmentCanBeRevokedWhenAnotherActiveAdminExists(): void
    {
        $connection = new AccessFakeConnection([
            'revocable_assignment' => [(object) ['id' => 8, 'code' => 'super_admin']],
            'active_super_admins' => [(object) ['total' => 2]],
        ]);

        (new AccessPolicy($connection))->assertAssignmentRevocable(8);
        self::assertTrue(true);
    }

    public function testAuditLoggerRedactsCredentials(): void
    {
        $connection = new AccessFakeConnection();
        (new AccessAuditLogger($connection))->record(
            1,
            'hrd',
            'role.created',
            'role',
            8,
            null,
            ['password' => 'secret', 'name' => 'Demo']
        );

        self::assertCount(1, $connection->inserts);
        self::assertStringContainsString('[REDACTED]', (string) $connection->inserts[0]['after_payload']);
        self::assertStringNotContainsString('secret', (string) $connection->inserts[0]['after_payload']);
    }

    public function testCatalogRecordUsesStablePermissionMetadata(): void
    {
        $record = PermissionCatalog::record('coop.member.export', 'cooperative', 'member', 20, 'high');

        self::assertSame('cooperative', $record['workspace']);
        self::assertSame('member', $record['module']);
        self::assertSame('high', $record['risk_level']);
        self::assertSame(1, $record['is_system']);
    }
}

final class AccessFakeConnection
{
    /** @var array<string, list<object>> */
    private array $responses;

    /** @var list<array<string, mixed>> */
    public array $inserts = [];

    /** @param array<string, list<object>> $responses */
    public function __construct(array $responses = [])
    {
        $this->responses = $responses;
    }

    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'SELECT code, workspace FROM hr_permissions')) return $this->responses['permission_workspace'] ?? [];
        if (str_contains($sql, 'SELECT ar.id, r.code FROM hr_account_roles')) return $this->responses['revocable_assignment'] ?? [];
        if (str_contains($sql, 'SELECT COUNT(*) AS total FROM hr_account_roles')) return $this->responses['active_super_admins'] ?? [];
        if (str_contains($sql, 'p.code = ?')) return $this->responses['permission'] ?? [];
        if (str_contains($sql, 'FROM hr_account_roles ar JOIN hr_roles')) return $this->responses['assignment'] ?? [];
        if (str_contains($sql, 'idAnggota = 0')) return $this->responses['legacy_admin'] ?? [];
        if (str_contains($sql, 'SELECT noAnggota FROM anggota')) return $this->responses['member'] ?? [];
        if (str_contains($sql, 'SELECT id, code, workspace') || str_contains($sql, 'SELECT * FROM hr_roles WHERE id = ?')) return $this->responses['role'] ?? [];
        return [];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = $data;
    }
}
