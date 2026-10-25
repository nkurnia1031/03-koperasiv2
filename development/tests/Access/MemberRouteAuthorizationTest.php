<?php

declare(strict_types=1);

namespace Tests\Access;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use app\Access\PermissionCatalog;
use app\Cooperative\Data\CooperativeDataPolicy;
use PHPUnit\Framework\TestCase;
use router\Authorization\AuthorizationMiddleware;
use router\RouteRegistry;

final class MemberRouteAuthorizationTest extends TestCase
{
    private bool $startedSession = false;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->startedSession = false;
    }

    protected function tearDown(): void
    {
        if ($this->startedSession && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
    }

    public function testPublicRegistrationHasItsOwnPostOnlyRouteAndRequiresCsrf(): void
    {
        $registry = $this->registry();
        $route = $registry->resolve('Daftar-Anggota');

        self::assertNotNull($route);
        self::assertSame(['POST'], $route['methods']);
        self::assertSame('auth: public', $route['permission']);
        self::assertSame('app\\Anggota::PublicRegistration', $route['handler']);
        self::assertSame([], $route['aliases']);

        $response = (new AuthorizationMiddleware(new MemberRouteTestPermissionGate()))->authorize(
            'Daftar-Anggota',
            $registry,
            [],
            [],
            'POST'
        );

        self::assertNotNull($response);
        self::assertSame(419, $response->status());
    }

    public function testMemberListActionVisibilityFollowsEffectivePermissionGrants(): void
    {
        $limitedRole = new MemberActionPermissionGate(['coop.member.directory.view']);
        self::assertSame([
            'canCreateMemberRecords' => false,
            'canManageMemberRecords' => false,
            'canEditMemberProfiles' => false,
            'canApproveMembers' => false,
            'canExportMemberData' => false,
        ], CooperativeDataPolicy::memberPageActionAccess($limitedRole, 44));

        $manager = new MemberActionPermissionGate([
            'coop.member.records.manage',
            'coop.member.profile.update',
            'coop.member.view.all',
            'coop.member.approve',
            'coop.member.export',
        ]);
        self::assertSame([
            'canCreateMemberRecords' => true,
            'canManageMemberRecords' => true,
            'canEditMemberProfiles' => true,
            'canApproveMembers' => true,
            'canExportMemberData' => true,
        ], CooperativeDataPolicy::memberPageActionAccess($manager, 44));
        self::assertSame([
            'canCreateMemberRecords' => false,
            'canManageMemberRecords' => false,
            'canEditMemberProfiles' => false,
            'canApproveMembers' => false,
            'canExportMemberData' => false,
        ], CooperativeDataPolicy::memberPageActionAccess($manager, null));
    }

    public function testCrudAliasAndCanonicalRouteUseAdminPermission(): void
    {
        $registry = $this->registry();

        self::assertSame('Master-Anggota-CRUD', $registry->resolve('User-CRUD')['route']);
        self::assertSame('coop.member.records.manage', $registry->resolve('User-CRUD')['permission']);
        self::assertSame('coop.member.records.manage', $registry->resolve('Master-Anggota-CRUD')['permission']);
        self::assertSame('coop.member.records.manage', $registry->resolve('Anggota-CRUD')['permission']);
    }

    public function testSelfProfilePageAndSaveUseSeparateProfilePermission(): void
    {
        $registry = $this->registry();
        $profile = $registry->resolve('Profil-Update');
        $save = $registry->resolve('Profil-Update-Simpan');

        self::assertNotNull($profile);
        self::assertSame(['GET'], $profile['methods']);
        self::assertSame('coop.member.profile.update', $profile['permission']);
        self::assertNotNull($save);
        self::assertSame(['POST'], $save['methods']);
        self::assertSame('coop.member.profile.update', $save['permission']);
    }

    public function testMemberSelfServiceFormsHaveTheirOwnMemberRoleGrants(): void
    {
        $registry = $this->registry();
        $routes = [
            'Profil-Update' => 'coop.member.profile.update',
            'Profil-Update-Simpan' => 'coop.member.profile.update',
            'SaranAnggota' => 'coop.feedback.view',
            'SaranAnggota-Api' => 'coop.feedback.view',
            'SaranAnggota-CRUD' => 'coop.feedback.manage',
            'TabunganUmroh' => 'coop.umroh.view',
            'TabunganUmroh-Api' => 'coop.umroh.view',
            'TabunganUmroh-Komit' => 'coop.umroh.member.manage',
            'TabunganUmroh-Tiket' => 'coop.umroh.member.manage',
            'TabunganUmroh-Tiket-Approval' => 'coop.umroh.member.approve',
            'TabunganUmroh-Tiket-Detail' => 'coop.umroh.member.view',
            'TabunganUmroh-Tiket-Pesan' => 'coop.umroh.member.view',
        ];

        foreach ($routes as $name => $permission) {
            $route = $registry->resolve($name);
            self::assertNotNull($route, $name . ' must be registered.');
            self::assertSame($permission, $route['permission'], $name . ' must use its scoped permission.');
            self::assertContains('cooperative_member', $route['default_role_codes'], $name . ' must include the member role.');
        }
    }

    public function testMemberApiCrudAndExportsAreRegisteredWithSpecificPermissions(): void
    {
        $registry = $this->registry();

        self::assertSame('coop.member.directory.view', $registry->resolve('Anggota')['permission']);
        self::assertSame('coop.member.directory.view', $registry->resolve('Anggota-Api')['permission']);
        self::assertSame('coop.member.view', $registry->resolve('Beranda')['permission']);
        self::assertSame('coop.member.directory.view', $registry->resolve('Master-Anggota')['permission']);
        self::assertSame(['POST', 'PUT', 'DELETE'], $registry->resolve('Anggota-CRUD')['methods']);
        self::assertSame('coop.member.records.manage', $registry->resolve('Anggota-CRUD')['permission']);
        self::assertSame('json', $registry->resolve('Anggota-CRUD')['response']);
        self::assertSame('coop.member.export', $registry->resolve('Anggota-Cetak')['permission']);
        self::assertSame('coop.member.export', $registry->resolve('Anggota-XLSX')['permission']);
        self::assertSame(['POST'], $registry->resolve('Master-Anggota-Verifikasi')['methods']);
        self::assertSame('coop.member.approve', $registry->resolve('Master-Anggota-Verifikasi')['permission']);
        self::assertSame('html', $registry->resolve('Master-Anggota-Verifikasi')['response']);
        self::assertSame('coop.member.export', $registry->resolve('Master-Anggota-Cetak')['permission']);
        self::assertSame('coop.member.export', $registry->resolve('Master-Anggota-CetakPendaftaran')['permission']);
        self::assertSame(['POST'], $registry->resolve('Master-Anggota-CRUD')['methods']);
        self::assertSame('html', $registry->resolve('Master-Anggota-CRUD')['response']);
    }

    public function testMemberImpersonationRoutesArePostOnlyAndUseCentralAuthorization(): void
    {
        $registry = $this->registry();
        $start = $registry->resolve('Anggota-Login-As');
        $stop = $registry->resolve('Anggota-Stop-Login-As');

        self::assertNotNull($start);
        self::assertSame(['POST'], $start['methods']);
        self::assertSame('cooperative', $start['workspace']);
        self::assertSame('coop.member.impersonate', $start['permission']);
        self::assertSame(['cooperative_admin'], $start['default_role_codes']);
        self::assertSame('high', $start['risk']);
        self::assertContains('coop.member.impersonate', array_column(PermissionCatalog::fromRuntime(), 'code'));

        self::assertNotNull($stop);
        self::assertSame(['POST'], $stop['methods']);
        self::assertSame('public', $stop['workspace']);
        self::assertSame('auth: public', $stop['permission']);
        self::assertSame([], $stop['default_role_codes']);

        $deniedStart = (new AuthorizationMiddleware(new MemberRouteTestPermissionGate(false)))->authorize(
            'Anggota-Login-As',
            $registry,
            [],
            ['admin' => (object) ['idAnggota' => 44, 'level' => 'Anggota']],
            'POST'
        );
        self::assertNotNull($deniedStart);
        self::assertSame(403, $deniedStart->status());

        $stopWithoutCsrf = (new AuthorizationMiddleware(new MemberRouteTestPermissionGate(false)))->authorize(
            'Anggota-Stop-Login-As',
            $registry,
            [],
            [],
            'POST'
        );
        self::assertNotNull($stopWithoutCsrf);
        self::assertSame(419, $stopWithoutCsrf->status());
    }

    public function testCapturedMemberRouteNamesResolveThroughTheRootRegistry(): void
    {
        $path = __DIR__ . '/fixtures/legacy-member-route-names.json';
        $baseline = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($baseline['routes'] ?? null);
        $registry = $this->registry();
        $actual = [];

        foreach ($registry->all() as $definition) {
            $names = array_merge([$definition['route']], $definition['aliases']);
            foreach ($names as $routeName) {
                if (!in_array($routeName, $baseline['routes'], true)) {
                    continue;
                }
                if ($routeName !== 'User-CRUD'
                    && !str_starts_with($routeName, 'Anggota')
                    && !str_starts_with($routeName, 'Master-Anggota')
                    && !str_starts_with($routeName, 'Profil')
                ) {
                    continue;
                }
                $actual[] = $routeName;
                self::assertNotNull($registry->resolve($routeName), $routeName);
            }
        }

        $expected = $baseline['routes'];
        sort($expected, SORT_STRING);
        sort($actual, SORT_STRING);
        self::assertSame($expected, $actual);
    }

    public function testGuestAndOrdinaryMemberAreDeniedFromMemberCrud(): void
    {
        $middleware = new AuthorizationMiddleware(new MemberRouteTestPermissionGate(false));

        $guest = $middleware->authorize(
            'Master-Anggota-CRUD',
            $this->registry(),
            [],
            [],
            'POST'
        );
        self::assertNotNull($guest);
        self::assertSame(401, $guest->status());

        $member = $middleware->authorize(
            'User-CRUD',
            $this->registry(),
            [],
            ['admin' => (object) ['idAnggota' => 44, 'level' => 'Anggota']],
            'POST'
        );
        self::assertNotNull($member);
        self::assertSame(403, $member->status());
    }

    public function testOrdinaryMemberCannotOpenTheAdminMemberList(): void
    {
        $response = (new AuthorizationMiddleware(new MemberRouteTestPermissionGate(false)))->authorize(
            'Master-Anggota',
            $this->registry(),
            [],
            ['admin' => (object) ['idAnggota' => 44, 'level' => 'Anggota']],
            'GET'
        );

        self::assertNotNull($response);
        self::assertSame(403, $response->status());
    }

    public function testAdminGrantAllowsCrudAfterCsrfAndMethodChecks(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_id('member-route-test-' . bin2hex(random_bytes(12)));
            session_start();
            $this->startedSession = true;
        }
        $_SESSION['_hrd_csrf'] = 'csrf-test-token';
        $gate = new MemberRouteTestPermissionGate(true);

        $response = (new AuthorizationMiddleware($gate))->authorize(
            'Master-Anggota-CRUD',
            $this->registry(),
            ['_hrd_csrf' => 'csrf-test-token'],
            ['admin' => (object) ['idAnggota' => 7, 'level' => 'Admin']],
            'POST'
        );

        self::assertNull($response);
        self::assertSame(1, $gate->calls);
    }

    public function testMemberCrudGrantCannotUpdateAnotherMembersProfile(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_id('member-route-owner-test-' . bin2hex(random_bytes(12)));
            session_start();
            $this->startedSession = true;
        }
        $_SESSION['_hrd_csrf'] = 'csrf-test-token';
        $routeGate = new MemberRouteTestPermissionGate(true);

        $response = (new AuthorizationMiddleware($routeGate))->authorize(
            'Master-Anggota-CRUD',
            $this->registry(),
            ['_hrd_csrf' => 'csrf-test-token'],
            ['admin' => (object) ['idAnggota' => 44, 'level' => 'Anggota']],
            'POST'
        );

        self::assertNull($response, 'The existing route grant reaches the handler; target ownership is checked there.');
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile(
            new MemberProfileMutationTestPermissionGate(),
            44,
            84,
            'update',
            ['nama']
        ));
    }

    public function testCrudRejectsGetAndMissingCsrfBeforeHandlerCanRun(): void
    {
        $gate = new MemberRouteTestPermissionGate(true);
        $middleware = new AuthorizationMiddleware($gate);
        $session = ['admin' => (object) ['idAnggota' => 7, 'level' => 'Admin']];

        $wrongMethod = $middleware->authorize(
            'Master-Anggota-CRUD',
            $this->registry(),
            [],
            $session,
            'GET'
        );
        self::assertNotNull($wrongMethod);
        self::assertSame(405, $wrongMethod->status());
        self::assertSame(0, $gate->calls);

        $missingCsrf = $middleware->authorize(
            'Master-Anggota-CRUD',
            $this->registry(),
            [],
            $session,
            'POST'
        );
        self::assertNotNull($missingCsrf);
        self::assertSame(419, $missingCsrf->status());
        self::assertSame(1, $gate->calls);
    }

    public function testUnsupportedMutationMethodsAreRejectedBeforePermissionCheck(): void
    {
        $gate = new MemberRouteTestPermissionGate(true);
        $middleware = new AuthorizationMiddleware($gate);

        foreach ([
            ['Anggota-CRUD', 'PATCH'],
            ['Master-Anggota-CRUD', 'PUT'],
            ['Master-Anggota-CRUD', 'PATCH'],
            ['Master-Anggota-CRUD', 'DELETE'],
        ] as [$route, $method]) {
            $response = $middleware->authorize(
                $route,
                $this->registry(),
                [],
                ['admin' => (object) ['idAnggota' => 7, 'level' => 'Admin']],
                $method
            );

            self::assertNotNull($response, $route . ' ' . $method);
            self::assertSame(405, $response->status(), $route . ' ' . $method);
        }

        self::assertSame(0, $gate->calls);
    }

    private function registry(): RouteRegistry
    {
        return new RouteRegistry(require dirname(__DIR__, 3) . '/router/routes.php');
    }
}

final class MemberRouteTestPermissionGate implements PermissionGate
{
    public int $calls = 0;

    public function __construct(private readonly bool $allowed = false)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        $this->calls++;
        return $this->allowed;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) {
            throw new HrAuthorizationException('Tidak diizinkan.');
        }
    }
}

final class MemberActionPermissionGate implements PermissionGate
{
    /** @param list<string> $permissions */
    public function __construct(private readonly array $permissions)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) {
            throw new HrAuthorizationException('Tidak diizinkan.');
        }
    }
}

final class MemberProfileMutationTestPermissionGate implements PermissionGate
{
    public function allows(int $actorId, string $permission): bool
    {
        return false;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) {
            throw new HrAuthorizationException('Tidak diizinkan.');
        }
    }
}
