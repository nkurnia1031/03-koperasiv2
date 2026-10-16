<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\Http\AccessRouteGuard;
use app\Access\Kernel\AccessRouteCatalog;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use PHPUnit\Framework\TestCase;

final class AccessRouteGuardTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testCatalogClassifiesPublicAndMigratedRootRoutes(): void
    {
        $catalog = new AccessRouteCatalog();
        $public = $catalog->forRoute('Login', []);
        $memberCrud = $catalog->forRoute('Master-Anggota-CRUD', []);

        self::assertSame('auth: public', $public['permission']);
        self::assertSame('active', $memberCrud['status']);
        self::assertSame('html', $memberCrud['response']);
        self::assertSame('coop.member.records.manage', $memberCrud['permission']);
        self::assertSame('router/routes.php', $memberCrud['source']);
    }

    public function testAllowedLegacyRoutePassesThrough(): void
    {
        $guard = new AccessRouteGuard(new AllowGate());
        $response = $guard->authorize(
            'Beranda',
            $this->legacyRoute(['akses' => ['Admin']]),
            [],
            $this->session(),
            'GET'
        );

        self::assertNull($response);
    }

    public function testDeniedJsonRouteUsesForbiddenEnvelope(): void
    {
        $guard = new AccessRouteGuard(new DenyGate());
        $response = $guard->authorize(
            'Simpanan-Api',
            $this->legacyRoute(),
            [],
            $this->session(),
            'GET'
        );

        self::assertNotNull($response);
        self::assertSame(403, $response->status());
        self::assertSame('json', $response->format());
        self::assertFalse($response->body()['status']);
    }

    public function testBlockedRouteCannotBeOpenedEvenWhenGateAllows(): void
    {
        $response = (new AccessRouteGuard(new AllowGate()))->authorize(
            'Laporan',
            $this->legacyRoute(),
            [],
            $this->session(),
            'GET'
        );

        self::assertNotNull($response);
        self::assertSame(403, $response->status());
    }

    public function testRouteWithoutHandlerMetadataFailsClosed(): void
    {
        $route = $this->legacyRoute();
        unset($route['class']);

        $response = (new AccessRouteGuard(new AllowGate()))->authorize(
            'Simpanan-Api',
            $route,
            [],
            $this->session(),
            'GET'
        );

        self::assertNotNull($response);
        self::assertSame(404, $response->status());
        self::assertSame('json', $response->format());
    }

    public function testGuestAndWrongMethodUseRealStatuses(): void
    {
        $guard = new AccessRouteGuard(new AllowGate());
        $guest = $guard->authorize('Beranda', $this->legacyRoute(), [], [], 'GET');
        $wrongMethod = $guard->authorize('Beranda', $this->legacyRoute(), [], $this->session(), 'POST');

        self::assertSame(401, $guest?->status());
        self::assertSame(405, $wrongMethod?->status());
    }

    /** @return array<string, mixed> */
    private function session(): array
    {
        return ['admin' => (object) ['idAnggota' => 1, 'level' => 'Admin', 'nama' => 'Admin']];
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function legacyRoute(array $overrides = []): array
    {
        return array_replace([
            'class' => 'app\\TestController',
            '@' => 'handle',
        ], $overrides);
    }
}

final class AllowGate implements PermissionGate
{
    public function allows(int $actorId, string $permission): bool { return true; }
    public function assertAllowed(int $actorId, string $permission): void {}
}

final class DenyGate implements PermissionGate
{
    public function allows(int $actorId, string $permission): bool { return false; }
    public function assertAllowed(int $actorId, string $permission): void
    {
        throw new HrAuthorizationException('Tidak diizinkan.');
    }
}
