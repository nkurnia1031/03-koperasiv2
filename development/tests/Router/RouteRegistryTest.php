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

    public function testUnknownStatusIsRejected(): void
    {
        $route = $this->route();
        $route['status'] = 'unclassified';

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
