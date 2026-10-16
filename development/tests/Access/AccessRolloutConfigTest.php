<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\AccessConfig;
use app\Access\Kernel\AccessRouteCatalog;
use app\Access\Kernel\NavigationProvider;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;

final class AccessRolloutConfigTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $environment = [];

    protected function setUp(): void
    {
        foreach (['ACCESS_DYNAMIC_AUTHORIZATION', 'ACCESS_DYNAMIC_GROUPS'] as $key) {
            $this->environment[$key] = [
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
                'getenv' => getenv($key),
            ];
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->environment as $key => $values) {
            unset($_ENV[$key], $_SERVER[$key]);
            if ($values['env'] !== null) {
                $_ENV[$key] = $values['env'];
            }
            if ($values['server'] !== null) {
                $_SERVER[$key] = $values['server'];
            }
            putenv($values['getenv'] === false ? $key : $key . '=' . $values['getenv']);
        }
    }

    public function testRolloutSettingsRemainReadableForTheLegacyGrantAdapter(): void
    {
        self::assertFalse(AccessConfig::dynamicAuthorizationEnabled());
        self::assertSame([], AccessConfig::dynamicAuthorizationGroups());

        putenv('ACCESS_DYNAMIC_GROUPS=profile, session; members');
        self::assertSame(['profile', 'session', 'members'], AccessConfig::dynamicAuthorizationGroups());

        putenv('ACCESS_DYNAMIC_AUTHORIZATION=true');
        self::assertSame(['*'], AccessConfig::dynamicAuthorizationGroups());
    }

    public function testEveryRootRouteIsGatedRegardlessOfRolloutFlags(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/router/routes.php';

        foreach (['', 'members', 'governance', 'profile,session'] as $groups) {
            putenv('ACCESS_DYNAMIC_AUTHORIZATION=false');
            putenv('ACCESS_DYNAMIC_GROUPS=' . $groups);
            foreach ($definitions as $definition) {
                $route = (string) $definition['route'];
                self::assertTrue(AccessConfig::shouldGuardRoute($route), $groups . '/' . $route);
                foreach (($definition['aliases'] ?? []) as $alias) {
                    self::assertTrue(AccessConfig::shouldGuardRoute($alias), $groups . '/' . $alias);
                }
            }
        }
    }

    public function testUnregisteredAndHrdDispatcherRoutesDoNotEnterTheCooperativeGate(): void
    {
        putenv('ACCESS_DYNAMIC_AUTHORIZATION=true');

        self::assertFalse(AccessConfig::shouldGuardRoute('Unregistered-Test-Route'));
        self::assertFalse(AccessConfig::shouldGuardRoute(
            'HRD-Dashboard',
            ['_hrd' => ['response' => 'html']]
        ));
    }

    public function testNavigationUsesRootRegistryPermissionOutsideItsFormerRolloutGroup(): void
    {
        $gate = new RolloutPermissionGate();
        $navigation = new NavigationProvider($gate);
        putenv('ACCESS_DYNAMIC_GROUPS=governance');

        self::assertTrue($navigation->allowsCooperativeRoute('Master-Anggota', 1));
        self::assertSame(['coop.member.view'], $gate->permissions);

        $gate->permissions = [];
        self::assertTrue($navigation->allowsCooperativeRoute('Simpanan', 1));
        self::assertSame(['coop.savings.view'], $gate->permissions);
    }

    public function testRolloutGroupsAreStillReadFromRootRouteMetadata(): void
    {
        $catalog = new AccessRouteCatalog();
        $groups = $catalog->rolloutGroups();

        self::assertArrayHasKey('members', $groups);
        self::assertArrayHasKey('savings', $groups);
        self::assertContains('Anggota', $groups['members']);
        self::assertContains('Simpanan', $groups['savings']);
        self::assertSame($groups, AccessConfig::rolloutRouteGroups());

        $allRoutes = array_merge(...array_values($groups));
        self::assertCount(count($allRoutes), array_unique($allRoutes));
    }
}

final class RolloutPermissionGate implements PermissionGate
{
    /** @var list<string> */
    public array $permissions = [];

    public function allows(int $actorId, string $permission): bool
    {
        $this->permissions[] = $permission;
        return true;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
    }
}
