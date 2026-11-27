<?php

declare(strict_types=1);

namespace Tests\Access;

use app\HRD\Kernel\ModuleRegistry;
use app\Access\PermissionCatalog;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;
use router\Authorization\AuthorizationMiddleware;
use router\RouteRegistry;

final class HrdRouteRegistryTest extends TestCase
{
    /** @return list<array<string, mixed>> */
    private function baseline(): array
    {
        $path = __DIR__ . '/fixtures/legacy-hrd-route-baseline.json';
        $decoded = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        self::assertIsArray($decoded['routes'] ?? null);

        return $decoded['routes'];
    }

    public function testRootRegistryPreservesEveryHrdRouteDispatchContract(): void
    {
        $root = dirname(__DIR__, 3);
        $registry = new RouteRegistry(require $root . '/router/routes.php');
        $actual = [];

        foreach ($registry->all() as $route) {
            if ($route['workspace'] !== 'hrd') {
                continue;
            }

            [$class, $method] = explode('::', $route['handler'], 2);
            self::assertTrue(class_exists($class), $route['route'] . ' handler class');
            self::assertTrue(method_exists($class, $method), $route['route'] . ' handler method');
            self::assertTrue((new \ReflectionMethod($class, $method))->isPublic(), $route['route'] . ' handler visibility');

            $actual[] = [
                'route' => $route['route'],
                'aliases' => $route['aliases'],
                'handler' => $route['handler'],
                'methods' => $route['methods'],
                'response' => $route['response'],
                'workspace' => $route['workspace'],
                'permission' => $route['permission'],
                'status' => $route['status'],
                'module' => $route['module'] ?? null,
            ];
        }

        usort($actual, static fn (array $left, array $right): int => strcmp($left['route'], $right['route']));

        self::assertCount(198, $actual, 'Every HRD route must be owned by the root registry.');
        self::assertSame($this->baseline(), $actual);
    }

    public function testModuleMetadataDoesNotDuplicateRouteDefinitionsOrPermissions(): void
    {
        $root = dirname(__DIR__, 3);
        $manifests = glob($root . '/app/HRD/Modules/*/module.php') ?: [];
        self::assertNotEmpty($manifests);

        foreach ($manifests as $manifestPath) {
            $manifest = require $manifestPath;
            self::assertArrayNotHasKey('routes', $manifest, basename(dirname($manifestPath)));
            self::assertArrayNotHasKey('permissions', $manifest, basename(dirname($manifestPath)));
            self::assertArrayNotHasKey('shared_permissions', $manifest, basename(dirname($manifestPath)));

            foreach ($manifest['navigation'] as $item) {
                self::assertArrayNotHasKey('permission', $item, basename(dirname($manifestPath)) . '/' . $item['route']);
            }
        }

        self::assertFileDoesNotExist($root . '/app/Access/route-permission-matrix.php');
    }

    public function testCentralPermissionCatalogContainsRouteAndServicePermissionsOnce(): void
    {
        $root = dirname(__DIR__, 3);
        $registry = new RouteRegistry(require $root . '/router/routes.php');
        $supplemental = require $root . '/router/permissions.php';
        $codes = array_column(PermissionCatalog::fromRuntime(), 'code');

        foreach ($registry->all() as $route) {
            if ($route['permission'] !== 'auth: public') {
                self::assertContains($route['permission'], $codes, $route['route']);
            }
        }
        foreach ($supplemental as $permission) {
            self::assertContains($permission['code'], $codes, $permission['code']);
            self::assertContains($permission['workspace'], ['cooperative', 'hrd'], $permission['code']);
            foreach (($permission['default_role_codes'] ?? []) as $roleCode) {
                self::assertIsString($roleCode, $permission['code']);
                self::assertNotSame('', trim($roleCode), $permission['code']);
            }
        }

        self::assertCount(count($codes), array_unique($codes), 'Central permission catalog must not duplicate codes.');
    }

    public function testCooperativeSupplementalPermissionsPreserveTheExistingDataScopes(): void
    {
        $supplemental = require dirname(__DIR__, 3) . '/router/permissions.php';
        $byCode = [];
        foreach ($supplemental as $permission) {
            $byCode[$permission['code']] = $permission;
        }

        $allCooperativeRoles = [
            'cooperative_admin', 'cooperative_bendahara', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas',
            'cooperative_sekretaris', 'cooperative_wakil_ketua',
        ];
        $operatorRoles = array_values(array_diff($allCooperativeRoles, ['cooperative_member']));
        $profileReaders = [
            'cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_sekretaris',
        ];
        $demoReadinessCooperativeRoles = [
            'cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2',
            'cooperative_ketua', 'cooperative_management',
        ];

        self::assertSame($allCooperativeRoles, $byCode['coop.workspace.access']['default_role_codes']);
        foreach (['coop.proxy.view.all', 'coop.shu.view.all', 'coop.savings.view.all'] as $code) {
            self::assertSame($operatorRoles, $byCode[$code]['default_role_codes'], $code);
            self::assertSame('cooperative', $byCode[$code]['workspace'], $code);
        }
        self::assertSame($profileReaders, $byCode['coop.member.view.all']['default_role_codes']);
        self::assertSame($operatorRoles, $byCode['coop.member.profile.manage']['default_role_codes']);
        self::assertSame($operatorRoles, $byCode['coop.feedback.respond']['default_role_codes']);
        self::assertSame($demoReadinessCooperativeRoles, $byCode['coop.demo.readiness.view']['default_role_codes']);
        self::assertSame(['manager', 'auditor'], $byCode['hrd.demo.readiness.view']['default_role_codes']);
    }

    public function testMigrationWebUsesOnlyTheCentralRouteGateAndItsRealRequestMethods(): void
    {
        $root = dirname(__DIR__, 3);
        $routes = (new RouteRegistry(require $root . '/router/routes.php'))->all();
        $expectedMethods = [
            'Migration-Web' => ['GET', 'POST'],
            'Migration-Web-Backup' => ['POST'],
            'Migration-Web-Backup-Download' => ['GET'],
            'Migration-Web-Debug' => ['POST'],
            'Migration-Web-Import-Preview' => ['POST'],
            'Migration-Web-Restore' => ['POST'],
            'Migration-Web-Rollback' => ['POST'],
            'Migration-Web-Run' => ['POST'],
        ];
        $byName = [];
        foreach ($routes as $route) {
            $byName[$route['route']] = $route;
        }

        foreach ($expectedMethods as $name => $methods) {
            self::assertSame('coop.system.migration', $byName[$name]['permission'], $name);
            self::assertSame([], $byName[$name]['default_role_codes'], $name);
            self::assertSame($methods, $byName[$name]['methods'], $name);
        }

        $controller = file_get_contents($root . '/app/MigrationWebController.php');
        self::assertIsString($controller);
        self::assertStringNotContainsString('requireMigrationAccess', $controller);
        self::assertStringNotContainsString('canAccessMigration', $controller);
    }

    public function testEmployeeImpersonationCallerAccessComesFromTheCentralRoutePermission(): void
    {
        $routes = (new RouteRegistry(require dirname(__DIR__, 3) . '/router/routes.php'))->all();
        $route = array_values(array_filter(
            $routes,
            static fn (array $route): bool => str_ends_with(
                (string) ($route['handler'] ?? ''),
                'IdentityController::loginAs'
            )
        ));

        self::assertCount(1, $route);
        self::assertSame('hrd.employee.manage', $route[0]['permission']);
    }

    public function testModuleRegistryProjectsRoutesFromTheRootRegistry(): void
    {
        $modules = (new ModuleRegistry())->all();
        $rootRegistry = new RouteRegistry(require dirname(__DIR__, 3) . '/router/routes.php');
        $routesByModule = [];
        $permissionsByModule = [];

        foreach ($rootRegistry->all() as $route) {
            if ($route['workspace'] === 'hrd') {
                $routesByModule[$route['module']][$route['route']] = $route;
                $permissionsByModule[$route['module']][$route['permission']] = true;
            }
        }
        foreach (require dirname(__DIR__, 3) . '/router/permissions.php' as $permission) {
            if (($permission['workspace'] ?? 'hrd') === 'hrd') {
                $permissionsByModule[$permission['module']][$permission['code']] = true;
            }
        }

        foreach ($modules as $module) {
            self::assertSame(
                array_keys($routesByModule[$module['name']] ?? []),
                array_keys($module['routes']),
                'Module route projection must come from /router: ' . $module['name']
            );
            self::assertEqualsCanonicalizing(
                array_keys($permissionsByModule[$module['name']] ?? []),
                $module['permissions'],
                'Module permission projection must come from /router: ' . $module['name']
            );

            foreach ($module['navigation'] as $item) {
                self::assertSame(
                    $rootRegistry->resolve($item['route'])['permission'] ?? null,
                    $item['permission'] ?? null,
                    'Navigation permission must be derived from its central route: ' . $item['route']
                );
            }
        }
    }

    public function testCentralMiddlewareHandlesHrdGuestPermissionMethodAndCsrfChecks(): void
    {
        $_SESSION = [];
        $root = dirname(__DIR__, 3);
        $registry = new RouteRegistry(require $root . '/router/routes.php');
        $middleware = new AuthorizationMiddleware(new HrdRouteTestPermissionGate(false));

        $guest = $middleware->authorize('HRD-Absensi', $registry, ['via' => 'qr'], [], 'GET');
        self::assertNotNull($guest);
        self::assertSame(302, $guest->status());
        self::assertSame('Login', $guest->headers()['Location']);
        self::assertSame(
            'HRD-Absensi?via=qr',
            $_SESSION[\app\HRD\Modules\Identity\Services\LoginRedirectIntent::SESSION_KEY] ?? null
        );

        $session = ['admin' => (object) ['idAnggota' => 18, 'level' => 'Admin', 'nama' => 'Synthetic Admin']];
        $denied = $middleware->authorize('HRD-ESS', $registry, [], $session, 'GET');
        self::assertNotNull($denied);
        self::assertSame(403, $denied->status());
        self::assertSame('html', $denied->format());

        $getOnly = $this->firstHrdRoute($registry, static fn (array $route): bool => $route['methods'] === ['GET']);
        $wrongMethod = $middleware->authorize($getOnly['route'], $registry, [], $session, 'POST');
        self::assertNotNull($wrongMethod);
        self::assertSame(405, $wrongMethod->status());

        $postRoute = $this->firstHrdRoute(
            $registry,
            static fn (array $route): bool => in_array('POST', $route['methods'], true)
        );
        $allowedMiddleware = new AuthorizationMiddleware(new HrdRouteTestPermissionGate(true));
        $csrfFailure = $allowedMiddleware->authorize($postRoute['route'], $registry, [], $session, 'POST');
        self::assertNotNull($csrfFailure);
        self::assertSame(419, $csrfFailure->status());
    }

    /** @param callable(array<string, mixed>): bool $predicate
     *  @return array<string, mixed>
     */
    private function firstHrdRoute(RouteRegistry $registry, callable $predicate): array
    {
        foreach ($registry->all() as $route) {
            if ($route['workspace'] === 'hrd' && $predicate($route)) {
                return $route;
            }
        }

        self::fail('Expected HRD route was not found in the root registry.');
    }
}

final class HrdRouteTestPermissionGate implements PermissionGate
{
    public function __construct(private readonly bool $allowed)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        return $this->allowed;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allowed) {
            throw new HrAuthorizationException('Tidak diizinkan.');
        }
    }
}
