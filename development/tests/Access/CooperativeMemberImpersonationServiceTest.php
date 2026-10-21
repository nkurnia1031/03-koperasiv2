<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\CooperativeMemberImpersonationService;
use app\HRD\Contracts\HrAuthorizationException;
use PHPUnit\Framework\TestCase;

final class CooperativeMemberImpersonationServiceTest extends TestCase
{
    public function testLocalDevelopmentRequiresDevelopmentEnvironmentLoopbackAndLocalHost(): void
    {
        self::assertTrue(CooperativeMemberImpersonationService::isLocalDevelopment('development', '127.0.0.1', 'localhost:8080'));
        self::assertTrue(CooperativeMemberImpersonationService::isLocalDevelopment('dev', '::1', 'panel.localhost'));
        self::assertTrue(CooperativeMemberImpersonationService::isLocalDevelopment('development', '127.0.0.2', 'panel.test'));
        self::assertFalse(CooperativeMemberImpersonationService::isLocalDevelopment('production', '127.0.0.1', 'localhost'));
        self::assertFalse(CooperativeMemberImpersonationService::isLocalDevelopment('development', '192.168.1.20', 'localhost'));
        self::assertFalse(CooperativeMemberImpersonationService::isLocalDevelopment('development', '127.0.0.1', 'panel.example.com'));
    }

    public function testBeginSwitchesToVerifiedMemberAndEndRestoresTheOriginalAdminSession(): void
    {
        $connection = new CooperativeMemberImpersonationConnection();
        $service = new CooperativeMemberImpersonationService($connection);
        $admin = (object) [
            'idAnggota' => 12,
            'level' => 'Admin',
            'nama' => 'Admin QA',
            'customSessionValue' => 'preserve me',
        ];
        $session = ['admin' => $admin, 'workspace' => 'cooperative'];

        $started = $service->begin(47, $session, 'development', '127.0.0.1', 'localhost');

        self::assertSame(47, $started['admin']->idAnggota);
        self::assertSame('Anggota', $started['admin']->level);
        self::assertSame('UAT Member', $started['admin']->nama);
        self::assertSame('cooperative', $started['workspace']);
        self::assertSame($admin, $started['cooperative_impersonation']['admin']);
        self::assertSame(47, $started['cooperative_impersonation']['member']['idAnggota']);
        self::assertCount(1, $connection->auditEvents);
        self::assertSame('member.login_as.started', $connection->auditEvents[0]['action']);
        self::assertSame(12, $connection->auditEvents[0]['actor_id']);
        self::assertSame('47', $connection->auditEvents[0]['target_id']);

        $restored = $service->end([
            'admin' => $started['admin'],
            'workspace' => $started['workspace'],
            'cooperative_impersonation' => $started['cooperative_impersonation'],
        ], 'development', '127.0.0.1', 'localhost');

        self::assertSame($admin, $restored['admin']);
        self::assertSame('cooperative', $restored['workspace']);
        self::assertCount(2, $connection->auditEvents);
        self::assertSame('member.login_as.ended', $connection->auditEvents[1]['action']);
        self::assertSame($connection->auditEvents[0]['correlation_id'], $connection->auditEvents[1]['correlation_id']);
    }

    public function testBeginRejectsRequestsOutsideLocalDevelopment(): void
    {
        $connection = new CooperativeMemberImpersonationConnection();
        $service = new CooperativeMemberImpersonationService($connection);

        try {
            $service->begin(47, ['admin' => (object) ['idAnggota' => 12]], 'production', '127.0.0.1', 'localhost');
            self::fail('Production requests must be denied.');
        } catch (HrAuthorizationException) {
            self::assertSame(0, $connection->memberLookups);
        }
    }

    public function testBeginRejectsUnverifiedInactiveOrPrivilegedAccounts(): void
    {
        foreach ([
            ['level' => 'Admin'],
            ['status' => 'Pensiun'],
            ['verified' => false],
            ['login_status' => 'pending'],
            ['roles' => ['cooperative_member', 'cooperative_ketua']],
            ['roles' => []],
            ['super_admin' => true],
        ] as $changes) {
            $connection = new CooperativeMemberImpersonationConnection($changes);
            $service = new CooperativeMemberImpersonationService($connection);

            try {
                $service->begin(47, ['admin' => (object) ['idAnggota' => 12]], 'development', '127.0.0.1', 'localhost');
                self::fail('Ineligible member should be denied.');
            } catch (HrAuthorizationException) {
                self::assertTrue(true);
            }
        }
    }

    public function testBeginRejectsNestedAndSelfImpersonation(): void
    {
        $service = new CooperativeMemberImpersonationService(new CooperativeMemberImpersonationConnection());

        foreach ([
            [47, ['admin' => (object) ['idAnggota' => 12], 'cooperative_impersonation' => ['admin' => (object) ['idAnggota' => 5]]]],
            [47, ['admin' => (object) ['idAnggota' => 47]]],
        ] as [$memberId, $session]) {
            try {
                $service->begin($memberId, $session, 'development', '127.0.0.1', 'localhost');
                self::fail('Nested and self impersonation must be denied.');
            } catch (HrAuthorizationException) {
                self::assertTrue(true);
            }
        }
    }

    public function testEndRejectsMissingOrMismatchedImpersonationSession(): void
    {
        $service = new CooperativeMemberImpersonationService(new CooperativeMemberImpersonationConnection());
        $this->expectException(HrAuthorizationException::class);
        $service->end([
            'admin' => (object) ['idAnggota' => 99, 'level' => 'Anggota'],
            'cooperative_impersonation' => [
                'admin' => (object) ['idAnggota' => 12, 'level' => 'Admin'],
                'member' => ['idAnggota' => 47],
            ],
        ], 'development', '127.0.0.1', 'localhost');
    }

    public function testEndRejectsEvenAValidImpersonationSessionOutsideLocalDevelopment(): void
    {
        $service = new CooperativeMemberImpersonationService(new CooperativeMemberImpersonationConnection());
        $this->expectException(HrAuthorizationException::class);
        $service->end([
            'admin' => (object) ['idAnggota' => 47, 'level' => 'Anggota'],
            'cooperative_impersonation' => [
                'admin' => (object) ['idAnggota' => 12, 'level' => 'Admin'],
                'member' => ['idAnggota' => 47],
            ],
        ], 'production', '127.0.0.1', 'localhost');
    }
}

final class CooperativeMemberImpersonationConnection
{
    public int $memberLookups = 0;

    /** @var list<array<string, mixed>> */
    public array $auditEvents = [];

    private object $member;

    private bool $superAdmin;

    /** @var list<string> */
    private array $roles;

    /** @param array<string, mixed> $changes */
    public function __construct(array $changes = [])
    {
        $this->superAdmin = (bool) ($changes['super_admin'] ?? false);
        $this->member = (object) array_merge([
            'idAnggota' => 47,
            'noAnggota' => 'UAT-047',
            'nama' => 'UAT Member',
            'email' => 'member@example.test',
            'nomorPekerja' => 'UAT-047',
            'level' => 'Anggota',
            'status' => 'Aktif',
            'login_status' => 'active',
            'verified' => true,
        ], array_intersect_key($changes, array_flip([
            'noAnggota', 'nama', 'email', 'nomorPekerja', 'level', 'status', 'login_status', 'verified',
        ])));
        $this->roles = $changes['roles'] ?? ['cooperative_member'];
    }

    /** @return list<object> */
    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'information_schema.columns')) {
            return [(object) ['present' => 1]];
        }

        if (str_contains($sql, 'FROM anggota a') && str_contains($sql, 'JOIN hr_superadmin_whitelist')) {
            $targetId = (int) ($parameters[0] ?? 0);
            return $this->superAdmin && $targetId === (int) $this->member->idAnggota
                ? [(object) ['allowed' => 1]]
                : [];
        }

        if (str_contains($sql, 'FROM anggota a')) {
            $this->memberLookups++;
            $memberId = (int) ($parameters[0] ?? 0);
            if ($memberId !== (int) $this->member->idAnggota
                || trim((string) $this->member->noAnggota) === ''
                || strcasecmp((string) $this->member->level, 'Anggota') !== 0
                || strcasecmp((string) $this->member->status, 'Aktif') !== 0
                || strcasecmp((string) $this->member->login_status, 'active') !== 0
                || !$this->member->verified) {
                return [];
            }

            return [$this->member];
        }

        if (str_contains($sql, 'FROM hr_account_roles ar')) {
            return array_map(static fn (string $code): object => (object) ['code' => $code], $this->roles);
        }

        throw new \LogicException('Unexpected query in impersonation test fixture.');
    }

    /** @param array<string, mixed> $values */
    public function insert(string $table, array $values): void
    {
        if ($table !== 'access_audit_logs') {
            throw new \LogicException('Unexpected audit table in impersonation test fixture.');
        }
        $this->auditEvents[] = $values;
    }
}
