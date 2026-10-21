<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Cooperative\Data\CooperativeDataPolicy;
use PHPUnit\Framework\TestCase;
use router\Authorization\AuthorizationMiddleware;
use router\Authorization\PermissionEvaluator;
use router\RouteRegistry;

final class RouteRoleAuthorizationMatrixTest extends TestCase
{
    public function test_fixture_dynamic_role_grant_is_checked_by_the_production_permission_evaluator(): void
    {
        $fixture = SqliteAuthorizationFixture::create();
        $actors = $fixture['actors'];
        $gate = new PermissionEvaluator($fixture['connection']);

        self::assertTrue(
            $gate->allows($actors[SqliteAuthorizationFixture::DYNAMIC_ROLE], SqliteAuthorizationFixture::DYNAMIC_PERMISSION)
        );
    }

    public function test_whitelisted_superadmin_bypasses_a_permission_not_in_the_catalog(): void
    {
        $fixture = SqliteAuthorizationFixture::create();
        $gate = new PermissionEvaluator($fixture['connection']);

        self::assertTrue($gate->allows($fixture['actors']['super_admin'], 'fixture.permission.not.registered'));
        self::assertFalse($gate->allows($fixture['actors']['ketua'], 'fixture.permission.not.registered'));

        $baseRoute = $this->firstProtectedCooperativeRoute();
        $unknownRoute = array_replace($baseRoute, [
            'route' => 'Fixture-Unknown-Permission',
            'aliases' => [],
            'methods' => ['GET'],
            'permission' => 'fixture.permission.not.registered',
            'status' => 'active',
        ]);
        $registry = new RouteRegistry([$unknownRoute]);
        $middleware = new AuthorizationMiddleware($gate);

        self::assertNull($this->authorize(
            $middleware,
            'Fixture-Unknown-Permission',
            $registry,
            $fixture['actors']['super_admin'],
            'GET'
        ));
        self::assertSame(403, $this->authorize(
            $middleware,
            'Fixture-Unknown-Permission',
            $registry,
            $fixture['actors']['ketua'],
            'GET'
        )?->status());
    }

    public function test_anonymous_actor_can_reach_a_registered_public_route(): void
    {
        $fixture = SqliteAuthorizationFixture::create();
        $registry = $this->liveRegistry();
        $middleware = new AuthorizationMiddleware(new PermissionEvaluator($fixture['connection']));
        $publicGetRoute = $this->firstRoute(static fn (array $route): bool =>
            $route['permission'] === 'auth: public'
            && $route['status'] !== 'blocked'
            && in_array('GET', $route['methods'], true)
        );

        self::assertNull($this->authorize(
            $middleware,
            $publicGetRoute['route'],
            $registry,
            null,
            'GET'
        ));
    }

    public function test_route_by_role_matrix_covers_the_live_registry_and_every_built_in_role(): void
    {
        $fixture = SqliteAuthorizationFixture::create();
        $registry = $this->liveRegistry();
        $middleware = new AuthorizationMiddleware(new PermissionEvaluator($fixture['connection']));
        $roles = array_values(array_filter(
            $fixture['roles'],
            static fn (array $role): bool => $role['is_system'] === 1 || $role['workspace'] === 'hrd'
        ));
        $hrdPolicy = SqliteAuthorizationFixture::hrdRoutePermissionRoles();
        $cooperativePolicy = SqliteAuthorizationFixture::cooperativeRoutePermissionRoles();

        $liveHrdPermissions = [];
        foreach ($registry->all() as $route) {
            if ($route['workspace'] === 'hrd' && $route['permission'] !== 'auth: public') {
                $liveHrdPermissions[$route['permission']] = true;
            }
        }
        $expectedHrdPermissions = array_keys($hrdPolicy);
        $actualHrdPermissions = array_keys($liveHrdPermissions);
        sort($expectedHrdPermissions, SORT_STRING);
        sort($actualHrdPermissions, SORT_STRING);
        self::assertSame($expectedHrdPermissions, $actualHrdPermissions, 'Every current HRD route permission needs an explicit role policy.');

        $testedPairs = 0;
        foreach ($registry->all() as $route) {
            $method = $route['methods'][0];
            foreach ($roles as $role) {
                $actorId = $fixture['actors'][$role['code']] ?? null;
                self::assertIsInt($actorId, 'Every built-in role needs a synthetic actor: ' . $role['code']);

                $expected = $this->expectedRouteAccess($route, $role, $hrdPolicy, $cooperativePolicy);
                $response = $this->authorize($middleware, $route['route'], $registry, $actorId, $method);

                self::assertSame(
                    $expected,
                    $response === null,
                    sprintf('%s expected %s for %s on %s, received %s.',
                        $role['code'],
                        $expected ? 'allow' : 'deny',
                        $route['permission'],
                        $route['route'],
                        $response === null ? 'allow' : 'HTTP ' . $response->status()
                    )
                );
                $testedPairs++;
            }
        }

        self::assertSame(count($registry->all()) * count($roles), $testedPairs);
    }

    public function test_dynamic_role_grant_can_be_added_revoked_and_expired_in_sqlite(): void
    {
        $fixture = SqliteAuthorizationFixture::create();
        $connection = $fixture['connection'];
        $pdo = $connection->getPdo();
        $gate = new PermissionEvaluator($connection);
        $actorId = $fixture['actors'][SqliteAuthorizationFixture::DYNAMIC_ROLE];

        $deleteGrant = $pdo->prepare(
            'DELETE FROM hr_role_permissions
             WHERE role_id = (SELECT id FROM hr_roles WHERE code = ?)
               AND permission_id = (SELECT id FROM hr_permissions WHERE code = ?)'
        );
        $deleteGrant->execute([SqliteAuthorizationFixture::DYNAMIC_ROLE, SqliteAuthorizationFixture::DYNAMIC_PERMISSION]);
        self::assertFalse($gate->allows($actorId, SqliteAuthorizationFixture::DYNAMIC_PERMISSION));

        $addGrant = $pdo->prepare(
            'INSERT INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code = ? AND p.code = ?'
        );
        $addGrant->execute([SqliteAuthorizationFixture::DYNAMIC_ROLE, SqliteAuthorizationFixture::DYNAMIC_PERMISSION]);
        self::assertTrue($gate->allows($actorId, SqliteAuthorizationFixture::DYNAMIC_PERMISSION));

        $expiredAssignment = $pdo->prepare('UPDATE hr_account_roles SET effective_until = ? WHERE idAnggota = ?');
        $expiredAssignment->execute([date('Y-m-d', strtotime('-1 day')), $actorId]);
        self::assertFalse($gate->allows($actorId, SqliteAuthorizationFixture::DYNAMIC_PERMISSION));
    }

    public function test_permissions_do_not_cross_cooperative_and_hrd_workspaces(): void
    {
        $fixture = SqliteAuthorizationFixture::create();
        $pdo = $fixture['connection']->getPdo();
        $gate = new PermissionEvaluator($fixture['connection']);

        $grant = $pdo->prepare(
            'INSERT INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code = ? AND p.code = ?'
        );
        $grant->execute([SqliteAuthorizationFixture::DYNAMIC_ROLE, 'hrd.workspace.access']);
        $grant->execute(['employee', SqliteAuthorizationFixture::DYNAMIC_PERMISSION]);

        self::assertFalse($gate->allows(
            $fixture['actors'][SqliteAuthorizationFixture::DYNAMIC_ROLE],
            'hrd.workspace.access'
        ));
        self::assertFalse($gate->allows($fixture['actors']['employee'], SqliteAuthorizationFixture::DYNAMIC_PERMISSION));
    }

    public function test_superadmin_permission_bypass_keeps_auth_method_csrf_and_blocked_route_gates(): void
    {
        $fixture = SqliteAuthorizationFixture::create();
        $registry = $this->liveRegistry();
        $middleware = new AuthorizationMiddleware(new PermissionEvaluator($fixture['connection']));
        $superAdmin = $fixture['actors']['super_admin'];

        self::assertSame(401, $this->authorize($middleware, $this->firstProtectedCooperativeRoute()['route'], $registry, null, 'GET')?->status());

        $getOnlyRoute = $this->firstRoute(static fn (array $route): bool =>
            $route['workspace'] === 'cooperative'
            && $route['permission'] !== 'auth: public'
            && $route['status'] !== 'blocked'
            && $route['methods'] === ['GET']
        );
        self::assertSame(405, $this->authorize($middleware, $getOnlyRoute['route'], $registry, $superAdmin, 'POST')?->status());

        $postRoute = $this->firstRoute(static fn (array $route): bool =>
            $route['permission'] !== 'auth: public'
            && $route['status'] !== 'blocked'
            && in_array('POST', $route['methods'], true)
        );
        self::assertSame(419, $this->authorize($middleware, $postRoute['route'], $registry, $superAdmin, 'POST', false)?->status());

        $blockedRoute = $this->firstRoute(static fn (array $route): bool => $route['status'] === 'blocked');
        self::assertSame(403, $this->authorize($middleware, $blockedRoute['route'], $registry, $superAdmin, $blockedRoute['methods'][0])?->status());
        self::assertSame(404, $this->authorize($middleware, 'Fixture-Not-Registered', $registry, $superAdmin, 'GET')?->status());
    }

    public function test_superadmin_permission_bypass_does_not_override_member_ownership(): void
    {
        $fixture = SqliteAuthorizationFixture::create();
        $gate = new PermissionEvaluator($fixture['connection']);
        $actorId = $fixture['actors']['super_admin'];

        self::assertTrue($gate->allows($actorId, 'coop.member.records.manage'));
        self::assertFalse(CooperativeDataPolicy::canWriteMemberProfile(
            $gate,
            $actorId,
            $fixture['actors']['cooperative_member'],
            'update',
            ['email'],
            true
        ));
    }

    /** @param array<string, mixed> $route @param array{code:string,workspace:string,is_system:int} $role
     *  @param array<string,list<string>> $hrdPolicy
     *  @param array<string,list<string>> $cooperativePolicy
     */
    private function expectedRouteAccess(array $route, array $role, array $hrdPolicy, array $cooperativePolicy): bool
    {
        if ($route['status'] === 'blocked' || $route['permission'] === 'auth: public') {
            return $route['status'] !== 'blocked';
        }
        if ($role['code'] === 'super_admin') {
            return true;
        }
        if ($route['workspace'] !== $role['workspace']) {
            return false;
        }
        if ($route['workspace'] === 'cooperative') {
            return in_array($role['code'], $cooperativePolicy[$route['permission']] ?? [], true);
        }

        return in_array($role['code'], $hrdPolicy[$route['permission']] ?? [], true);
    }

    /** @return array<string, mixed> */
    private function firstProtectedCooperativeRoute(): array
    {
        return $this->firstRoute(static fn (array $route): bool =>
            $route['workspace'] === 'cooperative' && $route['permission'] !== 'auth: public'
        );
    }

    /** @param callable(array<string, mixed>):bool $predicate @return array<string, mixed> */
    private function firstRoute(callable $predicate): array
    {
        foreach ($this->liveRegistry()->all() as $route) {
            if ($predicate($route)) {
                return $route;
            }
        }

        self::fail('The live route registry does not include the route required by this test.');
    }

    private function liveRegistry(): RouteRegistry
    {
        return new RouteRegistry(require dirname(__DIR__, 3) . '/router/routes.php');
    }

    private function authorize(
        AuthorizationMiddleware $middleware,
        string $routeName,
        RouteRegistry $registry,
        ?int $actorId,
        string $method,
        bool $validCsrf = true
    ): ?\app\HRD\Http\HrdResponse {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $token = 'synthetic-authorization-matrix-token';
        $_SESSION['_hrd_csrf'] = $token;
        $request = in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true) && $validCsrf
            ? ['_hrd_csrf' => $token]
            : [];
        $session = $actorId === null
            ? []
            : ['admin' => (object) ['idAnggota' => $actorId, 'level' => 'Admin']];

        return $middleware->authorize($routeName, $registry, $request, $session, $method);
    }
}
