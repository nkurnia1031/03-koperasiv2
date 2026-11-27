<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\PermissionCatalog;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;
use router\RouteRegistry;

final class CooperativePublicRouteRegistryTest extends TestCase
{
    public function testRootRegistryCoversLegacyRoutesWithoutDuplicateNamesOrAliases(): void
    {
        $root = dirname(__DIR__, 3);
        $registryPath = $root . '/router/routes.php';
        self::assertFileExists($registryPath, 'Cooperative and public routes must use the root registry.');
        if (!is_file($registryPath)) {
            return;
        }

        $definitions = require $registryPath;
        $registry = new RouteRegistry($definitions);
        $cooperativeDefinitions = array_values(array_filter(
            $definitions,
            static fn (array $definition): bool => in_array(
                $definition['workspace'] ?? '',
                ['cooperative', 'public'],
                true
            )
        ));
        $baseline = $this->legacyBaseline();
        $baselineNames = array_column($baseline, 'route');
        $memberRoutes = require $root . '/router/member-routes.php';
        $memberNames = array_column($memberRoutes, 'route');
        $memberAliases = array_merge(...array_map(
            static fn (array $route): array => $route['aliases'] ?? [],
            $memberRoutes
        ));
        $methodOverrides = [
            'JadwalUmroh-ForceDelete' => ['DELETE'],
            'PaketUmroh-ForceDelete' => ['DELETE'],
            'Migration-Web' => ['GET', 'POST'],
            'Migration-Web-Backup' => ['POST'],
            'Migration-Web-Backup-Download' => ['GET'],
            'Migration-Web-Debug' => ['POST'],
            'Migration-Web-Import-Preview' => ['POST'],
            'Migration-Web-Restore' => ['POST'],
            'Migration-Web-Rollback' => ['POST'],
            'Migration-Web-Run' => ['POST'],
        ];

        $expectedCanonical = array_values(array_diff($baselineNames, $memberNames, $memberAliases));
        $expectedCanonical = array_values(array_unique(array_merge($expectedCanonical, $memberNames)));
        sort($expectedCanonical, SORT_STRING);
        $actualCanonical = array_column($cooperativeDefinitions, 'route');
        sort($actualCanonical, SORT_STRING);
        self::assertSame($expectedCanonical, $actualCanonical);

        $expectedLookups = array_values(array_unique(array_merge($baselineNames, $memberNames, $memberAliases)));
        $actualLookups = [];
        foreach ($cooperativeDefinitions as $definition) {
            $actualLookups[] = $definition['route'];
            foreach (($definition['aliases'] ?? []) as $alias) {
                $actualLookups[] = $alias;
            }
        }
        sort($expectedLookups, SORT_STRING);
        sort($actualLookups, SORT_STRING);
        self::assertSame($expectedLookups, $actualLookups);

        foreach ($baseline as $legacy) {
            $name = (string) $legacy['route'];
            $actual = $registry->resolve($name);
            self::assertIsArray($actual, 'Missing route or alias: ' . $name);
            self::assertSame(
                strtolower($legacy['controller'] . '::' . $legacy['handler']),
                strtolower($actual['handler']),
                $name . ' handler changed'
            );
            if (in_array($name, ['Anggota-CRUD', 'User-CRUD', 'Master-Anggota-CRUD', 'Master-Anggota-Form'], true)) {
                // #31 gives member-record mutations a scope distinct from self-profile updates.
                self::assertSame('coop.member.records.manage', $actual['permission']);
            } elseif (in_array($name, ['Anggota', 'Anggota-Api', 'Master-Anggota'], true)) {
                // The directory view is distinct from the member's own home permission.
                self::assertSame('coop.member.directory.view', $actual['permission']);
            } elseif ($name === 'SuratKuasaOnline-MemberApprove') {
                // Member approval has a dedicated permission, separate from campaign management.
                self::assertSame('coop.proxy.approve', $actual['permission']);
            } elseif ($name === 'Profil-Update') {
                // Self-profile access must not grant the generic member CRUD permission.
                self::assertSame('coop.member.profile.update', $actual['permission']);
            } elseif (in_array($name, ['Simpanan-HapusTahun', 'Simpanan-MassDelete'], true)) {
                // #31 keeps destructive savings operations on their dedicated dynamic permission.
                self::assertSame('coop.savings.hard_delete', $actual['permission']);
            } else {
                self::assertSame($legacy['permission'], $actual['permission'], $name . ' permission changed');
            }
            self::assertSame($legacy['workspace'], $actual['workspace'], $name . ' workspace changed');

            if ($name === 'User-CRUD') {
                self::assertSame('Master-Anggota-CRUD', $actual['route']);
                self::assertSame(['POST'], $actual['methods']);
                self::assertSame('html', $actual['response']);
            } elseif ($name === 'Master-Anggota-CRUD') {
                self::assertSame(['POST'], $actual['methods']);
                self::assertSame('html', $actual['response']);
                self::assertSame('active', $actual['status']);
            } elseif ($name === 'Master-Anggota-Verifikasi') {
                self::assertSame($legacy['methods'], $actual['methods']);
                self::assertSame('html', $actual['response']);
            } elseif ($name === 'Anggota-CRUD') {
                self::assertSame(['POST', 'PUT', 'DELETE'], $actual['methods']);
                self::assertSame('json', $actual['response']);
            } elseif ($name === 'Profil-Update') {
                self::assertSame(['GET'], $actual['methods']);
                self::assertSame('html', $actual['response']);
            } elseif (isset($methodOverrides[$name])) {
                self::assertSame($methodOverrides[$name], $actual['methods'], $name . ' methods changed');
                self::assertSame($legacy['response'], $actual['response'], $name . ' response changed');
            } else {
                self::assertSame($legacy['methods'], $actual['methods'], $name . ' methods changed');
                self::assertSame($legacy['response'], $actual['response'], $name . ' response changed');
            }
            if ($legacy['status'] === 'blocked' && $name !== 'Master-Anggota-CRUD') {
                self::assertSame('blocked', $actual['status'], $name . ' must remain blocked');
            }
        }
    }

    public function testLegacyDispatcherAndAuthorizationAdapterFilesAreRemoved(): void
    {
        $root = dirname(__DIR__, 3);
        foreach ([
            '/Link.php',
            '/app/Access/AccessConfig.php',
            '/app/Access/Http/AccessRouteGuard.php',
            '/app/Access/Kernel/AccessRouteCatalog.php',
        ] as $relativePath) {
            self::assertFileDoesNotExist($root . $relativePath, $relativePath . ' is obsolete after Auth-6.');
        }
    }

    public function testRoleUiPermissionCatalogProjectsPermissionsFromTheRootRegistry(): void
    {
        $root = dirname(__DIR__, 3);
        $definitions = require $root . '/router/routes.php';
        $registry = new RouteRegistry($definitions);

        foreach ($definitions as $definition) {
            $name = (string) $definition['route'];
            self::assertSame($definition['handler'], $registry->resolve($name)['handler'] ?? null, $name);
            foreach (($definition['aliases'] ?? []) as $alias) {
                self::assertSame($name, $registry->resolve($alias)['route'] ?? null, $alias);
            }
        }
    }

    public function testRoleUiPermissionCatalogIncludesTheRootRoutePermissions(): void
    {
        $root = dirname(__DIR__, 3);
        $definitions = require $root . '/router/routes.php';
        $permissionCodes = array_column(PermissionCatalog::fromRuntime(), 'code');

        foreach ($definitions as $definition) {
            $permission = (string) $definition['permission'];
            if ($permission === 'auth: public') {
                continue;
            }
            self::assertContains($permission, $permissionCodes, $definition['route']);
        }
    }

    public function testEveryRootRouteHasAPublicCallableHandler(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/router/routes.php';
        foreach ($definitions as $definition) {
            [$class, $method] = explode('::', $definition['handler'], 2);
            self::assertTrue(class_exists($class), $definition['route'] . ' class');
            self::assertTrue(method_exists($class, $method), $definition['route'] . ' method');
            self::assertTrue((new \ReflectionMethod($class, $method))->isPublic(), $definition['route'] . ' visibility');
        }
    }

    public function testBootstrapRoleDefaultsAreValidAndDoNotGrantBlockedOrPublicRoutes(): void
    {
        $registry = new RouteRegistry(require dirname(__DIR__, 3) . '/router/routes.php');
        $definitions = $registry->all();
        self::assertSame(['cooperative_admin'], $registry->resolve('Master-Anggota-CRUD')['default_role_codes']);
        self::assertSame(
            $registry->resolve('Master-Anggota-CRUD')['default_role_codes'],
            $registry->resolve('User-CRUD')['default_role_codes']
        );
        foreach ($definitions as $definition) {
            $roles = $definition['default_role_codes'];
            self::assertCount(count($roles), array_unique($roles), $definition['route']);
            if (($definition['status'] ?? '') === 'blocked' || ($definition['workspace'] ?? '') === 'public') {
                self::assertSame([], $roles, $definition['route']);
            }
            foreach ($roles as $roleCode) {
                self::assertMatchesRegularExpression('/^[a-z][a-z0-9_]{0,63}$/D', $roleCode, $definition['route']);
                if (($definition['workspace'] ?? '') === 'cooperative') {
                    self::assertMatchesRegularExpression('/^cooperative_[a-z0-9_]+$/D', $roleCode, $definition['route']);
                }
            }
        }
    }

    public function testMigratedRouteRoleDefaultsMatchTheLegacyRoleBaselineWithScopedOverrides(): void
    {
        $root = dirname(__DIR__, 3);
        $registry = new RouteRegistry(require $root . '/router/routes.php');
        $memberRoutes = require $root . '/router/member-routes.php';
        $memberNames = array_column($memberRoutes, 'route');
        $memberAliases = array_merge(...array_map(
            static fn (array $route): array => $route['aliases'] ?? [],
            $memberRoutes
        ));
        $roleMap = [
            'admin' => 'cooperative_admin',
            'ketua' => 'cooperative_ketua',
            'wakil ketua' => 'cooperative_wakil_ketua',
            'sekretaris' => 'cooperative_sekretaris',
            'bendahara i' => 'cooperative_bendahara_1',
            'bendahara ii' => 'cooperative_bendahara_2',
            'bendahara' => 'cooperative_bendahara',
            'pengawas' => 'cooperative_pengawas',
            'manajemen' => 'cooperative_management',
            'management' => 'cooperative_management',
            'anggota' => 'cooperative_member',
        ];
        $roleOverrides = [
            // #31 moves campaign CRUD to Admin while members use approval-specific routes.
            'SuratKuasaOnline-CRUD' => ['cooperative_admin'],
        ];

        foreach ($this->legacyBaseline() as $legacy) {
            $name = (string) $legacy['route'];
            if (in_array($name, $memberNames, true) || in_array($name, $memberAliases, true)) {
                continue;
            }

            $expected = [];
            if (isset($roleOverrides[$name])) {
                $expected = $roleOverrides[$name];
            } elseif (in_array($name, ['Simpanan-HapusTahun', 'Simpanan-MassDelete'], true)) {
                $expected = ['cooperative_admin'];
            } elseif (!str_starts_with($name, 'Migration-Web')) {
                foreach (($legacy['legacy_roles'] ?? []) as $legacyRole) {
                    $legacyRoleCode = strtolower(trim((string) $legacyRole));
                    self::assertArrayHasKey($legacyRoleCode, $roleMap, $name . ' has an unmapped legacy role.');
                    $expected[] = $roleMap[$legacyRoleCode];
                }
            }
            $expected = array_values(array_unique($expected));
            $actual = $registry->resolve($name);
            self::assertIsArray($actual, $name . ' must resolve in the root registry.');
            $actualRoles = $actual['default_role_codes'];
            sort($expected, SORT_STRING);
            sort($actualRoles, SORT_STRING);
            self::assertSame($expected, $actualRoles, $name . ' bootstrap role grants differ from the legacy baseline.');
        }
    }

    public function testRootAliasesPublicRoutesAndUnknownNamesUseTheCentralMiddleware(): void
    {
        $_SESSION = [];
        $root = dirname(__DIR__, 3);
        $registry = new RouteRegistry(require $root . '/router/routes.php');
        $gate = new class implements PermissionGate {
            /** @var list<string> */
            public array $permissions = [];

            public function allows(int $actorId, string $permission): bool
            {
                $this->permissions[] = $permission;
                return true;
            }

            public function assertAllowed(int $actorId, string $permission): void
            {
                $this->permissions[] = $permission;
            }
        };
        $middleware = new \router\Authorization\AuthorizationMiddleware($gate);
        $session = ['admin' => (object) ['idAnggota' => 12, 'level' => 'Admin', 'nama' => 'Synthetic Admin']];

        self::assertNull($middleware->authorize('Master-Anggota-Form', $registry, [], $session, 'GET'));
        self::assertSame(['coop.member.records.manage'], $gate->permissions);

        $aliasMutation = $middleware->authorize('User-CRUD', $registry, [], $session, 'POST');
        self::assertNotNull($aliasMutation);
        self::assertSame(419, $aliasMutation->status());
        self::assertSame('coop.member.records.manage', $gate->permissions[1]);

        $publicMutation = $middleware->authorize('Daftar-Anggota', $registry, [], [], 'POST');
        self::assertNotNull($publicMutation);
        self::assertSame(419, $publicMutation->status());
        self::assertCount(2, $gate->permissions, 'Public routes must not be checked as role permissions.');

        $unknown = $middleware->authorize('Unknown-Root-Route', $registry, [], $session, 'GET');
        self::assertNotNull($unknown);
        self::assertSame(404, $unknown->status());
        self::assertCount(2, $gate->permissions);
    }

    /** @return list<array<string, mixed>> */
    private function legacyBaseline(): array
    {
        $path = __DIR__ . '/fixtures/legacy-cooperative-public-route-baseline.json';
        $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded['routes'] ?? null);

        return $decoded['routes'];
    }
}
