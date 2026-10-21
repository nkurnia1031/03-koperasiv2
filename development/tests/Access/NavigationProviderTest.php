<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\Kernel\NavigationProvider;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Contracts\RoleAuthorizationGate;
use app\HRD\Kernel\ModuleRegistry;
use app\HRD\Kernel\NavigationRegistry;
use PHPUnit\Framework\TestCase;
use router\RouteRegistry;

final class NavigationProviderTest extends TestCase
{
    public function testCooperativeNavigationUsesTheRootRegistryPermission(): void
    {
        $gate = new NavigationProviderTestPermissionGate(true);
        $provider = new NavigationProvider($gate, $this->registry());

        self::assertTrue($provider->allowsCooperativeRoute('Master-Anggota', 12));
        self::assertSame([[12, 'coop.member.directory.view']], $gate->checks);

        $gate->allowed = false;
        self::assertFalse($provider->allowsCooperativeRoute('Master-Anggota', 12));
        self::assertSame(
            [[12, 'coop.member.directory.view'], [12, 'coop.member.directory.view']],
            $gate->checks
        );
    }

    public function testUnknownBlockedAndOtherWorkspaceRoutesHaveNoCooperativeFallback(): void
    {
        $registry = $this->registry();
        $blocked = null;
        foreach ($registry->all() as $route) {
            if (($route['workspace'] ?? null) === 'cooperative' && ($route['status'] ?? null) === 'blocked') {
                $blocked = $route['route'];
                break;
            }
        }
        self::assertIsString($blocked, 'The central registry must retain its blocked cooperative routes.');

        $gate = new NavigationProviderTestPermissionGate(true);
        $provider = new NavigationProvider($gate, $registry);

        self::assertFalse($provider->allowsCooperativeRoute('Unknown-Cooperative-Route', 12));
        self::assertFalse($provider->allowsCooperativeRoute($blocked, 12));
        self::assertFalse($provider->allowsCooperativeRoute('Login', 12));
        self::assertSame([], $gate->checks);
    }

    public function testSuperAdminNavigationHidesEmployeeAudienceMenusAndKeepsManagementMenus(): void
    {
        $gate = new NavigationProviderTestPermissionGate(true, true);
        $manifests = (new ModuleRegistry())->all();
        $employeeRoutes = [];
        foreach ($manifests as $manifest) {
            foreach ($manifest['navigation'] as $item) {
                if (($item['audience'] ?? null) === 'employee') {
                    $employeeRoutes[] = $item['route'];
                }
            }
        }

        $navigation = (new NavigationRegistry($gate))->forActor($manifests, 'hrd', 9001);
        $visibleRoutes = array_column($navigation, 'route');

        self::assertNotEmpty($employeeRoutes, 'The HRD manifests must declare employee-only navigation.');
        foreach ($employeeRoutes as $route) {
            self::assertNotContains($route, $visibleRoutes, $route . ' is employee-only navigation.');
        }
        self::assertContains('HRD-Karyawan', $visibleRoutes);
        self::assertContains('HRD-ESS-Documents-Admin', $visibleRoutes);
    }

    public function testNonSuperAdminNavigationKeepsEmployeeAudienceMenus(): void
    {
        $navigation = (new NavigationRegistry(new NavigationProviderTestPermissionGate(true)))
            ->forActor((new ModuleRegistry())->all(), 'hrd', 12);

        self::assertContains('HRD-ESS', array_column($navigation, 'route'));
    }

    private function registry(): RouteRegistry
    {
        return new RouteRegistry(require dirname(__DIR__, 3) . '/router/routes.php');
    }
}

final class NavigationProviderTestPermissionGate implements PermissionGate, RoleAuthorizationGate
{
    /** @var list<array{int, string}> */
    public array $checks = [];

    public function __construct(public bool $allowed, public bool $superAdmin = false)
    {
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return $this->superAdmin && $actorId === 9001;
    }

    public function allowsRole(int $actorId, string $roleCode): bool
    {
        return false;
    }

    public function roleCodesForActor(int $actorId): array
    {
        return [];
    }

    public function allows(int $actorId, string $permission): bool
    {
        $this->checks[] = [$actorId, $permission];
        return $this->allowed;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) {
            throw new \app\HRD\Contracts\HrAuthorizationException('Tidak diizinkan.');
        }
    }
}
