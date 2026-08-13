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

    public function testCatalogClassifiesPublicAndBlockedRoutes(): void
    {
        $catalog = new AccessRouteCatalog();
        $public = $catalog->forRoute('Login', []);
        $blocked = $catalog->forRoute('Master-Anggota-CRUD', []);

        self::assertSame('auth: public', $public['permission']);
        self::assertSame('blocked', $blocked['status']);
        self::assertSame('json', $blocked['response']);
    }

    public function testAllowedLegacyRoutePassesThrough(): void
    {
        $guard = new AccessRouteGuard(new AllowGate());
        $response = $guard->authorize(
            'Beranda',
            ['akses' => ['Admin']],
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
            [],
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
            [],
            [],
            $this->session(),
            'GET'
        );

        self::assertNotNull($response);
        self::assertSame(403, $response->status());
    }

    public function testGuestAndWrongMethodUseRealStatuses(): void
    {
        $guard = new AccessRouteGuard(new AllowGate());
        $guest = $guard->authorize('Beranda', [], [], [], 'GET');
        $wrongMethod = $guard->authorize('Beranda', [], [], $this->session(), 'POST');

        self::assertSame(401, $guest?->status());
        self::assertSame(405, $wrongMethod?->status());
    }

    /** @return array<string, mixed> */
    private function session(): array
    {
        return ['admin' => (object) ['idAnggota' => 1, 'level' => 'Admin', 'nama' => 'Admin']];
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
