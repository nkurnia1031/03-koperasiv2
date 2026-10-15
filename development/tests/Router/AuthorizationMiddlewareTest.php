<?php

declare(strict_types=1);

namespace Tests\Router;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;
use router\Authorization\AuthorizationMiddleware;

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
            $this->metadata(['permission' => 'auth: public', 'methods' => ['POST'], 'response' => 'json']),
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
            $this->metadata(['permission' => 'auth: public']),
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
            $this->metadata(['status' => 'blocked']),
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
            $this->metadata(['permission' => 'coop.feature.new_permission']),
            [],
            $this->session(),
            'GET'
        );

        self::assertNull($response);
    }

    public function testGuestCannotReachProtectedRoute(): void
    {
        $response = (new AuthorizationMiddleware(new TestPermissionGate(true)))->authorize(
            'Profile',
            $this->metadata(),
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
            $this->metadata(),
            [],
            $this->session(),
            'POST'
        );

        self::assertNotNull($response);
        self::assertSame(405, $response->status());
        self::assertSame(0, $gate->calls);
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function metadata(array $overrides = []): array
    {
        return array_replace([
            'route' => 'Profile',
            'methods' => ['GET'],
            'response' => 'html',
            'workspace' => 'cooperative',
            'permission' => 'coop.member.view',
            'status' => 'active',
        ], $overrides);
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
