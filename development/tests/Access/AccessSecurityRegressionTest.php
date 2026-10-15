<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\AccessConfig;
use app\Access\Http\AccessRouteGuard;
use app\Access\Kernel\AccessRouteCatalog;
use app\HRD\Support\CsrfGuard;
use PHPUnit\Framework\TestCase;

final class AccessSecurityRegressionTest extends TestCase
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
            if ($values['env'] !== null) $_ENV[$key] = $values['env'];
            if ($values['server'] !== null) $_SERVER[$key] = $values['server'];
            putenv($values['getenv'] === false ? $key : $key . '=' . $values['getenv']);
        }
    }

    public function testCompiledCatalogCoversTheRuntimeRegistryExactlyOnce(): void
    {
        $route = [];
        require dirname(__DIR__, 3) . '/Link.php';
        $runtime = (new \app\HRD\Kernel\HrdBootstrap())->register($route);
        $matrix = require dirname(__DIR__, 3) . '/app/Access/route-permission-matrix.php';
        $matrixNames = array_map(static fn (array $row): string => (string) $row['route'], $matrix['routes']);

        self::assertSame([], array_values(array_diff(array_keys($runtime), $matrixNames)), 'Route runtime belum masuk catalog.');
        self::assertSame([], array_values(array_diff($matrixNames, array_keys($runtime))), 'Catalog memiliki route yang tidak ada di runtime.');
        self::assertSame(count($matrixNames), count(array_unique($matrixNames)), 'Nama route duplikat di catalog.');
    }

    public function testEveryCatalogEntryHasSafeResponseAndPermissionMetadata(): void
    {
        $matrix = require dirname(__DIR__, 3) . '/app/Access/route-permission-matrix.php';
        $responses = ['html', 'json', 'download', 'redirect'];
        $workspaces = ['public', 'cooperative', 'hrd'];
        $methods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

        foreach ($matrix['routes'] as $row) {
            $route = (string) $row['route'];
            self::assertNotSame('', (string) ($row['permission'] ?? ''), $route);
            self::assertContains((string) ($row['response'] ?? ''), $responses, $route);
            self::assertContains((string) ($row['workspace'] ?? ''), $workspaces, $route);
            self::assertNotEmpty($row['methods'] ?? [], $route);
            foreach ($row['methods'] as $method) {
                self::assertContains($method, $methods, $route);
            }
            if (array_intersect($row['methods'], ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                self::assertNotSame('html', $row['response'], $route . ' mutation cannot render HTML.');
            }
            if (preg_match('/api/i', $route) === 1) {
                self::assertSame('json', $row['response'], $route . ' API must remain JSON.');
            }
        }
    }

    public function testFeatureGroupsAreIsolatedAndEveryGroupRouteIsCatalogued(): void
    {
        $catalog = new AccessRouteCatalog();
        $groups = AccessConfig::rolloutRouteGroups();
        $allRoutes = [];

        foreach ($groups as $group => $routes) {
            foreach ($routes as $route) {
                self::assertNotContains($route, $allRoutes, 'Route masuk lebih dari satu rollout group: ' . $route);
                $allRoutes[] = $route;
                $metadata = $catalog->forRoute($route);
                self::assertNotSame('', $metadata['permission'], $group . '/' . $route);
                self::assertNotSame('unclassified', $metadata['status'], $group . '/' . $route);
                self::assertSame('cooperative', $metadata['workspace'], $group . '/' . $route);
            }
            putenv('ACCESS_DYNAMIC_GROUPS=' . $group);
            foreach ($routes as $route) {
                self::assertTrue(AccessConfig::shouldGuardRoute($route), $group . '/' . $route);
            }
        }
    }

    public function testRolloutGroupsComeFromCatalogMetadata(): void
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

    public function testGuardKeepsHtmlJsonAndCsrfStatusesDistinct(): void
    {
        $_SESSION = [];
        $guard = new AccessRouteGuard(new RegressionAllowGate());
        $session = ['admin' => (object) ['idAnggota' => 1, 'level' => 'Admin', 'nama' => 'Admin']];

        $wrongMethod = $guard->authorize('Upload-data', $this->legacyRoute(), [], $session, 'POST');
        self::assertNotNull($wrongMethod);
        self::assertSame(405, $wrongMethod->status());
        self::assertSame('html', $wrongMethod->format());

        $csrfFailure = $guard->authorize('Proses-Upload', $this->legacyRoute(), [], $session, 'POST');
        self::assertNotNull($csrfFailure);
        self::assertSame(419, $csrfFailure->status());

        $denied = (new AccessRouteGuard(new RegressionDenyGate()))->authorize('Upload-data', $this->legacyRoute(), [], $session, 'GET');
        self::assertNotNull($denied);
        self::assertSame(403, $denied->status());
        self::assertSame('html', $denied->format());
    }

    public function testProfileRolloutUsesCatalogPermissionAndMutationContract(): void
    {
        putenv('ACCESS_DYNAMIC_GROUPS=profile');
        $catalog = new AccessRouteCatalog();

        $profile = $catalog->forRoute('Profil');
        self::assertSame(['GET'], $profile['methods']);
        self::assertSame('html', $profile['response']);
        self::assertSame('coop.member.view', $profile['permission']);

        $update = $catalog->forRoute('Profil-Update');
        self::assertSame(['POST'], $update['methods']);
        self::assertSame('json', $update['response']);
        self::assertSame('coop.member.manage', $update['permission']);

        $session = ['admin' => (object) ['idAnggota' => 1, 'level' => 'Admin', 'nama' => 'Admin']];
        self::assertNull((new AccessRouteGuard(new RegressionAllowGate()))->authorize(
            'Profil',
            $this->legacyRoute(),
            [],
            $session,
            'GET'
        ));

        $denied = (new AccessRouteGuard(new RegressionDenyGate()))->authorize(
            'Profil',
            $this->legacyRoute(),
            [],
            $session,
            'GET'
        );
        self::assertNotNull($denied);
        self::assertSame(403, $denied->status());
        self::assertSame('html', $denied->format());

        $csrfFailure = (new AccessRouteGuard(new RegressionAllowGate()))->authorize(
            'Profil-Update',
            $this->legacyRoute(),
            [],
            $session,
            'POST'
        );
        self::assertNotNull($csrfFailure);
        self::assertSame(419, $csrfFailure->status());
        self::assertSame('json', $csrfFailure->format());
    }

    /** @return array<string, string> */
    private function legacyRoute(): array
    {
        return ['class' => 'app\\TestController', '@' => 'handle'];
    }
}

final class RegressionAllowGate implements \app\HRD\Contracts\PermissionGate
{
    public function allows(int $actorId, string $permission): bool { return true; }
    public function assertAllowed(int $actorId, string $permission): void {}
}

final class RegressionDenyGate implements \app\HRD\Contracts\PermissionGate
{
    public function allows(int $actorId, string $permission): bool { return false; }
    public function assertAllowed(int $actorId, string $permission): void
    {
        throw new \app\HRD\Contracts\HrAuthorizationException('Tidak diizinkan.');
    }
}
