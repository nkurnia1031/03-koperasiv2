<?php

declare(strict_types=1);

namespace Tests\Router;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use router\RouteRegistry;

final class RouteRegistryTest extends TestCase
{
    public function testCanonicalNameAndAliasResolveToTheSameValidatedRoute(): void
    {
        $registry = new RouteRegistry([$this->route()]);

        self::assertSame('Profile', $registry->resolve('Profile')['route']);
        self::assertSame('Profile', $registry->resolve('Profil')['route']);
        self::assertSame('app\\ProfileController::show', $registry->resolve('Profil')['handler']);
    }

    public function testUnknownRouteDoesNotResolve(): void
    {
        self::assertNull((new RouteRegistry([$this->route()]))->resolve('NotRegistered'));
    }

    public function testDuplicateRouteNamesAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new RouteRegistry([$this->route(), $this->route()]);
    }

    public function testAliasCannotShadowAnotherRouteOrAlias(): void
    {
        $second = $this->route();
        $second['route'] = 'Account';
        $second['aliases'] = ['Profil'];

        $this->expectException(InvalidArgumentException::class);
        new RouteRegistry([$this->route(), $second]);
    }

    public function testIncompleteDispatchMetadataIsRejected(): void
    {
        $route = $this->route();
        unset($route['handler']);

        $this->expectException(InvalidArgumentException::class);
        new RouteRegistry([$route]);
    }

    public function testHandlerMustProvideAClassAndMethodForDispatch(): void
    {
        $route = $this->route();
        $route['handler'] = 'app\\ProfileController';

        $this->expectException(InvalidArgumentException::class);
        new RouteRegistry([$route]);
    }

    public function testUnknownStatusIsRejected(): void
    {
        $route = $this->route();
        $route['status'] = 'unclassified';

        $this->expectException(InvalidArgumentException::class);
        new RouteRegistry([$route]);
    }

    public function testRootRouteBootstrapRolesAreValidatedAndNormalized(): void
    {
        $routes = require dirname(__DIR__, 3) . '/router/routes.php';
        $registry = new RouteRegistry($routes);

        foreach ($registry->all() as $route) {
            self::assertIsArray($route['default_role_codes']);
            self::assertCount(count($route['default_role_codes']), array_unique($route['default_role_codes']));
            foreach ($route['default_role_codes'] as $roleCode) {
                self::assertMatchesRegularExpression('/^[a-z][a-z0-9_]{0,63}$/D', $roleCode, $route['route']);
                if ($route['workspace'] === 'cooperative') {
                    self::assertMatchesRegularExpression('/^cooperative_[a-z0-9_]+$/D', $roleCode, $route['route']);
                }
            }
        }
    }

    public function testInvalidBootstrapRoleCodeIsRejected(): void
    {
        $route = $this->route();
        $route['default_role_codes'] = ['super admin'];

        $this->expectException(InvalidArgumentException::class);
        new RouteRegistry([$route]);
    }

    /** @return array<string, mixed> */
    private function route(): array
    {
        return [
            'route' => 'Profile',
            'aliases' => ['Profil'],
            'handler' => 'app\\ProfileController::show',
            'methods' => ['GET'],
            'response' => 'html',
            'workspace' => 'cooperative',
            'permission' => 'coop.member.view',
            'status' => 'migrated',
        ];
    }
}
