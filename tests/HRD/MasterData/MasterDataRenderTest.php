<?php

declare(strict_types=1);

namespace Tests\HRD\MasterData;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdPageContext;
use eftec\bladeone\BladeOne;
use PHPUnit\Framework\TestCase;

final class MasterDataRenderTest extends TestCase
{
    private string $cacheDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrd-master-' . bin2hex(random_bytes(5));
        mkdir($this->cacheDirectory, 0777, true);
        $GLOBALS['msg'] = new class { public function display(): string { return ''; } };
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->cacheDirectory);
        unset($GLOBALS['msg']);
        parent::tearDown();
    }

    public function testOrganizationPageRendersMasterAndAssignmentControls(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $controller = new class(new HrdPageContext($gate)) extends HrdController {
            protected function pageDefinition(): array { return ['title' => 'Organisasi', 'view' => 'Pages.HRD.MasterData.Index', 'route' => 'HRD-Organisasi', 'icon' => 'fa fa-sitemap']; }
            protected function pagePayload(mixed $request, array $session): array
            {
                return [
                    'employees' => [(object) ['id' => 1, 'employee_number' => 'EMP-1', 'nama' => 'Demo']],
                    'lookups' => ['departments' => [], 'positions' => [], 'grades' => [], 'locations' => [], 'schedules' => [], 'holidays' => []],
                    'canManageMaster' => true, 'canManageAssignment' => true,
                ];
            }
        };
        $blade = new BladeOne(dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);
        $html = (string) $controller->Index(null, ['admin' => (object) ['idAnggota' => 0, 'level' => 'Admin', 'nama' => 'Admin']], $blade)->body();

        self::assertStringContainsString('Organisasi', $html);
        self::assertStringContainsString('Tambah Master', $html);
        self::assertStringContainsString('Penempatan Karyawan', $html);
        self::assertStringContainsString('HRD-Organisasi-Assignment', $html);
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
