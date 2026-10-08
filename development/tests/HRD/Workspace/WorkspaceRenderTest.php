<?php

declare(strict_types=1);

namespace Tests\HRD\Workspace;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdPageContext;
use eftec\bladeone\BladeOne;
use PHPUnit\Framework\TestCase;

final class WorkspaceRenderTest extends TestCase
{
    private string $cacheDirectory;

    protected function setUp(): void
    {
        $this->cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrd-workspace-' . bin2hex(random_bytes(5));
        mkdir($this->cacheDirectory, 0777, true);
        $GLOBALS['msg'] = new class { public function display(): string { return ''; } };
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->cacheDirectory);
        unset($GLOBALS['msg']);
    }

    public function testDashboardRendersWorkspaceShellAndCards(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $controller = new class(new HrdPageContext($gate)) extends HrdController {
            protected function pageDefinition(): array
            {
                return ['title' => 'HRIS KJPPT', 'view' => 'Pages.HRD.Workspace.Dashboard', 'route' => 'HRD-Dashboard', 'icon' => 'fa fa-th-large'];
            }

            protected function pagePayload(mixed $request, array $session): array
            {
                return ['availableWorkspaces' => ['cooperative', 'hrd'], 'navigation' => [
                    ['route' => 'HRD-Dashboard', 'label' => 'Dashboard HRD', 'icon' => 'fa fa-th-large', 'permission' => 'hrd.workspace.access', 'order' => 1],
                    ['route' => 'HRD-Karyawan', 'label' => 'Karyawan', 'icon' => 'fa fa-users', 'permission' => 'hrd.employee.view', 'order' => 10],
                ]];
            }
        };
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);
        $html = (string) $controller->Index(null, ['admin' => (object) ['idAnggota' => 0, 'level' => 'Admin', 'nama' => 'Admin']], $blade)->body();

        self::assertStringContainsString('HRIS KJPPT', $html);
        self::assertStringContainsString('Kembali ke Kelola Koperasi', $html);
        self::assertStringContainsString('HRD-Karyawan', $html);
        self::assertStringContainsString('hrd-admin-hero', $html);
        self::assertStringContainsString('Modul kerja Anda', $html);
        self::assertStringContainsString('hrd-module-card', $html);
        self::assertStringNotContainsString($this->cacheDirectory, $html);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) return;
        foreach (scandir($directory) ?: [] as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $directory . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($directory);
    }
}
