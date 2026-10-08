<?php

declare(strict_types=1);

namespace Tests\HRD\Kernel;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrManifestException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Kernel\ModuleRegistry;
use app\HRD\Kernel\ModuleValidator;
use app\HRD\Kernel\NavigationRegistry;
use app\HRD\Kernel\RouteRegistry;
use app\HRD\Support\CsrfGuard;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class KernelTest extends TestCase
{
    /** @var list<string> */
    private array $temporaryDirectories = [];

    protected function tearDown(): void
    {
        foreach (array_reverse($this->temporaryDirectories) as $directory) {
            $this->removeDirectory($directory);
        }
        $this->temporaryDirectories = [];
        parent::tearDown();
    }

    public function testEmptyModuleDirectoryIsValid(): void
    {
        $root = $this->temporaryDirectory();
        $registry = new ModuleRegistry($root);

        self::assertSame([], $registry->all());
        self::assertSame(
            ['modules' => 0, 'routes' => 0, 'permissions' => 0, 'navigation' => 0],
            (new ModuleValidator($registry))->summary()
        );
    }

    public function testManifestsAreLoadedSortedAndNormalized(): void
    {
        $root = $this->temporaryDirectory();
        $this->writeManifest($root, 'zeta', 'hrd.zeta.view', 'HRD-Zeta');
        $this->writeManifest($root, 'alpha', 'hrd.alpha.view', 'HRD-Alpha');

        $modules = (new ModuleRegistry($root))->all();

        self::assertSame(['alpha', 'zeta'], array_column($modules, 'name'));
        self::assertSame(['GET'], $modules[0]['routes']['HRD-Alpha']['methods']);
        self::assertSame('hrd.alpha.view', $modules[0]['navigation'][0]['permission']);
    }

    public function testDuplicatePermissionsAcrossModulesAreRejected(): void
    {
        $root = $this->temporaryDirectory();
        $this->writeManifest($root, 'alpha', 'hrd.shared.view', 'HRD-Alpha');
        $this->writeManifest($root, 'beta', 'hrd.shared.view', 'HRD-Beta');

        $this->expectException(HrManifestException::class);
        (new ModuleRegistry($root))->all();
    }

    public function testPostRouteMustDeclareRegisteredPermission(): void
    {
        $root = $this->temporaryDirectory();
        $directory = $root . DIRECTORY_SEPARATOR . 'broken';
        mkdir($directory, 0777, true);
        file_put_contents($directory . DIRECTORY_SEPARATOR . 'module.php', <<<'PHP'
<?php
return [
    'name' => 'broken',
    'workspace' => 'hrd',
    'permissions' => [],
    'routes' => [
        'HRD-Broken' => [
            'class' => \app\HRD\Kernel\ModuleRegistry::class,
            '@' => 'all',
            'methods' => ['POST'],
            'permission' => '',
        ],
    ],
    'navigation' => [],
];
PHP
        );

        $this->expectException(HrManifestException::class);
        (new ModuleRegistry($root))->all();
    }

    public function testRouteRegistryPreservesLegacyRoutesAndAddsMetadata(): void
    {
        $manifest = [[
            'name' => 'sample',
            'workspace' => 'hrd',
            'routes' => [
                'HRD-Sample' => [
                    'class' => ModuleRegistry::class,
                    '@' => 'all',
                    'methods' => ['GET'],
                    'permission' => 'hrd.sample.view',
                    'response' => 'html',
                ],
            ],
        ]];

        $routes = (new RouteRegistry())->compile(['Legacy' => ['class' => 'Legacy', '@' => 'index', 'akses' => null]], $manifest);

        self::assertArrayHasKey('Legacy', $routes);
        self::assertSame('HRD-Sample', $routes['HRD-Sample']['_hrd']['route']);
        self::assertSame(['GET'], $routes['HRD-Sample']['_hrd']['methods']);
        self::assertSame('hrd.sample.view', $routes['HRD-Sample']['_hrd']['permission']);
        self::assertSame('html', $routes['HRD-Sample']['_hrd']['response']);
    }

    public function testNavigationUsesWorkspaceAndPermission(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool
            {
                return $actorId === 7 && $permission === 'hrd.allowed';
            }

            public function assertAllowed(int $actorId, string $permission): void
            {
                if (!$this->allows($actorId, $permission)) {
                    throw new HrAuthorizationException('Tidak diizinkan.');
                }
            }
        };

        $manifests = [[
            'name' => 'sample',
            'workspace' => 'hrd',
            'navigation' => [
                ['label' => 'Zeta', 'route' => 'HRD-Zeta', 'icon' => 'fa-z', 'permission' => 'hrd.allowed', 'order' => 20],
                ['label' => 'Denied', 'route' => 'HRD-Denied', 'icon' => 'fa-x', 'permission' => 'hrd.denied', 'order' => 1],
            ],
        ], [
            'name' => 'cooperative',
            'workspace' => 'cooperative',
            'navigation' => [
                ['label' => 'Koperasi', 'route' => 'Cooperative', 'icon' => 'fa-k', 'permission' => 'hrd.allowed', 'order' => 1],
            ],
        ]];

        $items = (new NavigationRegistry($gate))->forActor($manifests, 'hrd', 7);

        self::assertCount(1, $items);
        self::assertSame('Zeta', $items[0]['label']);
        self::assertSame('sample', $items[0]['module']);
    }

    public function testAdminNavigationHidesEmployeeSelfServiceItems(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool
            {
                return true;
            }

            public function assertAllowed(int $actorId, string $permission): void
            {
            }
        };

        $manifests = [[
            'name' => 'sample',
            'workspace' => 'hrd',
            'navigation' => [
                ['label' => 'Beranda Saya', 'route' => 'HRD-ESS', 'icon' => 'fa-home', 'permission' => 'hrd.self', 'audience' => 'employee', 'order' => 2],
                ['label' => 'Karyawan', 'route' => 'HRD-Employee', 'icon' => 'fa-users', 'permission' => 'hrd.manage', 'order' => 10],
            ],
        ]];

        $registry = new NavigationRegistry($gate);
        $adminItems = $registry->forActor($manifests, 'hrd', 7, 'Admin');
        $employeeItems = $registry->forActor($manifests, 'hrd', 7, 'Karyawan');

        self::assertSame(['Karyawan'], array_column($adminItems, 'label'));
        self::assertSame(['Beranda Saya', 'Karyawan'], array_column($employeeItems, 'label'));
    }

    public function testCsrfTokenRotatesAndRejectsOldValue(): void
    {
        $_SESSION = [];
        $guard = new CsrfGuard('_test_hrd_csrf');
        $first = $guard->token();

        self::assertTrue($guard->valid($first));
        $second = $guard->rotate();
        self::assertNotSame($first, $second);
        self::assertFalse($guard->valid($first));
        self::assertTrue($guard->valid($second));
    }

    public function testJsonResponderHidesUnexpectedExceptionDetails(): void
    {
        $responder = new JsonResponder();
        $payload = $responder->failure(new RuntimeException('SQLSTATE[23000] raw database detail'));

        self::assertFalse($payload['status']);
        self::assertSame('Terjadi kesalahan. Silakan coba lagi atau hubungi administrator.', $payload['message']);
        self::assertStringNotContainsString('SQLSTATE', $payload['message']);

        $validation = $responder->failure(new HrValidationException('Data belum lengkap.', ['name' => ['Nama wajib diisi.']]));
        self::assertSame(1, count($validation['errors']['name']));
    }

    public function testTransactionManagerCommitsAndRollsBack(): void
    {
        $connection = new class {
            public bool $active = false;
            public int $commits = 0;
            public int $rollbacks = 0;

            public function beginTransaction(): bool { $this->active = true; return true; }
            public function commit(): bool { $this->active = false; $this->commits++; return true; }
            public function inTransaction(): bool { return $this->active; }
            public function rollBack(): bool { $this->active = false; $this->rollbacks++; return true; }
        };
        $manager = new TransactionManager($connection);

        self::assertSame('ok', $manager->run(static fn (): string => 'ok'));
        self::assertSame(1, $connection->commits);

        try {
            $manager->run(static function (): void { throw new RuntimeException('failed'); });
            self::fail('Exception transaksi seharusnya diteruskan.');
        } catch (RuntimeException $exception) {
            self::assertSame('failed', $exception->getMessage());
        }

        self::assertSame(1, $connection->rollbacks);
    }

    private function temporaryDirectory(): string
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrd-kernel-' . bin2hex(random_bytes(6));
        mkdir($directory, 0777, true);
        $this->temporaryDirectories[] = $directory;

        return $directory;
    }

    private function writeManifest(string $root, string $name, string $permission, string $routeName): void
    {
        $directory = $root . DIRECTORY_SEPARATOR . $name;
        mkdir($directory, 0777, true);
        $contents = "<?php\nreturn " . var_export([
            'name' => $name,
            'workspace' => 'hrd',
            'permissions' => [$permission],
            'routes' => [$routeName => [
                'class' => ModuleRegistry::class,
                '@' => 'all',
                'methods' => ['GET'],
                'permission' => $permission,
                'response' => 'html',
            ]],
            'navigation' => [[
                'label' => ucfirst($name),
                'route' => $routeName,
                'icon' => 'fa-test',
                'permission' => $permission,
                'order' => 100,
            ]],
        ], true) . ";\n";
        file_put_contents($directory . DIRECTORY_SEPARATOR . 'module.php', $contents);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $items = scandir($directory) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $directory . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($directory);
    }
}
