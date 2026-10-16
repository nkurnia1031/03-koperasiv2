<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\Kernel\NavigationProvider;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;
use router\RouteRegistry;

final class NavigationProviderTest extends TestCase
{
    public function testCooperativeNavigationUsesTheRootRegistryPermission(): void
    {
        $gate = new NavigationProviderTestPermissionGate(true);
        $provider = new NavigationProvider($gate, $this->registry());

        self::assertTrue($provider->allowsCooperativeRoute('Master-Anggota', 12));
        self::assertSame([[12, 'coop.member.view']], $gate->checks);

        $gate->allowed = false;
        self::assertFalse($provider->allowsCooperativeRoute('Master-Anggota', 12));
        self::assertSame([[12, 'coop.member.view'], [12, 'coop.member.view']], $gate->checks);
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

    private function registry(): RouteRegistry
    {
        return new RouteRegistry(require dirname(__DIR__, 3) . '/router/routes.php');
    }
}

final class NavigationProviderTestPermissionGate implements PermissionGate
{
    /** @var list<array{int, string}> */
    public array $checks = [];

    public function __construct(public bool $allowed)
    {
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
