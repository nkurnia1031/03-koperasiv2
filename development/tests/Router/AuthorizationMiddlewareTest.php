<?php

declare(strict_types=1);

namespace Tests\Router;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;
use router\Authorization\AuthorizationMiddleware;
use router\RouteRegistry;

final class AuthorizationMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testPublicMutationStillRequiresCsrf(): void
    {
        $response = (new AuthorizationMiddleware(new TestPermissionGate()))->authorize(
            'PublicRegistration',
            $this->registry('PublicRegistration', ['permission' => 'auth: public', 'methods' => ['POST'], 'response' => 'json']),
            [],
            [],
            'POST'
        );

        self::assertNotNull($response);
        self::assertSame(419, $response->status());
        self::assertSame('json', $response->format());
    }

    public function testPublicGetDoesNotRequireLogin(): void
    {
        $response = (new AuthorizationMiddleware(new TestPermissionGate()))->authorize(
            'PublicPage',
            $this->registry('PublicPage', ['permission' => 'auth: public']),
            [],
            [],
            'GET'
        );

        self::assertNull($response);
    }

    public function testBlockedRouteIsDeniedBeforePermissionEvaluation(): void
    {
        $gate = new TestPermissionGate(true);
        $response = (new AuthorizationMiddleware($gate))->authorize(
            'BlockedRoute',
            $this->registry('BlockedRoute', ['status' => 'blocked']),
            [],
            $this->session(),
            'GET'
        );

        self::assertNotNull($response);
        self::assertSame(403, $response->status());
        self::assertSame(0, $gate->calls);
    }

    public function testRegisteredRouteCanUseANewPermissionCode(): void
    {
        $response = (new AuthorizationMiddleware(new TestPermissionGate(true)))->authorize(
            'NewFeature',
            $this->registry('NewFeature', ['permission' => 'coop.feature.new_permission']),
            [],
            $this->session(),
            'GET'
        );

        self::assertNull($response);
    }

    public function testAuthenticatedZeroIdSuperAdminReachesTheCentralPermissionGate(): void
    {
        $gate = new TestPermissionGate(true);
        $response = (new AuthorizationMiddleware($gate))->authorize(
            'SuperAdminFeature',
            $this->registry('SuperAdminFeature', ['permission' => 'coop.feature.new_permission']),
            [],
            ['admin' => (object) ['idAnggota' => 0, 'level' => 'Superadmin']],
            'GET'
        );

        self::assertNull($response);
        self::assertSame(1, $gate->calls);
    }

    public function testUnregisteredRouteIsRejectedBeforePermissionEvaluation(): void
    {
        $gate = new TestPermissionGate(true);
        $response = (new AuthorizationMiddleware($gate))->authorize(
            'UnknownFeature',
            $this->registry('RegisteredFeature'),
            [],
            $this->session(),
            'GET'
        );

        self::assertNotNull($response);
        self::assertSame(404, $response->status());
        self::assertSame(0, $gate->calls);
    }

    public function testGuestCannotReachProtectedRoute(): void
    {
        $response = (new AuthorizationMiddleware(new TestPermissionGate(true)))->authorize(
            'Profile',
            $this->registry('Profile'),
            [],
            [],
            'GET'
        );

        self::assertNotNull($response);
        self::assertSame(401, $response->status());
    }

    public function testWrongMethodIsRejectedBeforePermissionEvaluation(): void
    {
        $gate = new TestPermissionGate(true);
        $response = (new AuthorizationMiddleware($gate))->authorize(
            'Profile',
            $this->registry('Profile'),
            [],
            $this->session(),
            'POST'
        );

        self::assertNotNull($response);
        self::assertSame(405, $response->status());
        self::assertSame(0, $gate->calls);
    }

    public function testPublicAuthenticationPostRequestsReachCsrfCheckInsteadOfReturning405(): void
    {
        $registry = new RouteRegistry(require dirname(__DIR__, 3) . '/router/routes.php');
        $middleware = new AuthorizationMiddleware(new TestPermissionGate());

        foreach (['OTPLogin', 'ReSentOpt', 'ResetPass', 'TokenReset'] as $routeName) {
            $response = $middleware->authorize($routeName, $registry, [], [], 'POST');

            self::assertNotNull($response, $routeName . ' should reach the CSRF check without a token.');
            self::assertSame(419, $response->status(), $routeName . ' must not be rejected with 405.');
        }
    }

    public function testPermissionGateRuntimeFailureIsNotMisreportedAsWrongMethod(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool
            {
                throw new \RuntimeException('Database unavailable.');
            }

            public function assertAllowed(int $actorId, string $permission): void
            {
                throw new \RuntimeException('Database unavailable.');
            }
        };

        $response = (new AuthorizationMiddleware($gate))->authorize(
            'Profile',
            $this->registry('Profile'),
            [],
            $this->session(),
            'GET'
        );

        self::assertNotNull($response);
        self::assertSame(500, $response->status());
    }

    /** @param array<string, mixed> $overrides */
    private function registry(string $routeName, array $overrides = []): RouteRegistry
    {
        return new RouteRegistry([array_replace([
            'route' => $routeName,
            'handler' => 'TestHandler::handle',
            'methods' => ['GET'],
            'response' => 'html',
            'workspace' => 'cooperative',
            'permission' => 'coop.member.view',
            'status' => 'active',
        ], $overrides)]);
    }

    /** @return array<string, mixed> */
    private function session(): array
    {
        return ['admin' => (object) ['idAnggota' => 7, 'level' => 'Admin', 'nama' => 'Admin']];
    }
}

final class TestPermissionGate implements PermissionGate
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
