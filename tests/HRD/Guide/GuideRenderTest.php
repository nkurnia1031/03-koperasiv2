<?php

declare(strict_types=1);

namespace Tests\HRD\Guide;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Http\HrdPageContext;
use app\HRD\Modules\Guide\Controllers\GuideController;
use eftec\bladeone\BladeOne;
use PHPUnit\Framework\TestCase;

final class GuideRenderTest extends TestCase
{
    private string $cacheDirectory;

    protected function setUp(): void
    {
        $this->cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrd-guide-' . bin2hex(random_bytes(5));
        mkdir($this->cacheDirectory, 0777, true);
        $GLOBALS['msg'] = new class { public function display(): string { return ''; } };
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->cacheDirectory);
        unset($GLOBALS['msg']);
    }

    public function testGuideIndexAndDetailRenderHtmlWithNavigation(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $blade = new BladeOne(dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);
        $controller = new GuideController(new HrdPageContext($gate));
        $session = ['admin' => (object) ['idAnggota' => 1, 'level' => 'Admin', 'nama' => 'Admin']];

        $index = $controller->Index((object) ['q' => 'absensi', 'category' => 'Absensi'], $session, $blade);
        $detail = $controller->detail((object) ['key' => 'hrd-attendance'], $session, $blade);

        self::assertSame(200, $index->status());
        self::assertStringContainsString('Cara melakukan absensi', (string) $index->body());
        self::assertStringContainsString('Izinkan kamera', (string) $detail->body());
        self::assertStringContainsString('Izinkan lokasi', (string) $detail->body());
        self::assertStringContainsString('Kalau mengalami kendala', (string) $detail->body());
        self::assertStringContainsString('Panduan', (string) $detail->body());
        self::assertStringNotContainsString('Screenshot panduan sedang disiapkan', (string) $detail->body());
        self::assertStringNotContainsString($this->cacheDirectory, (string) $detail->body());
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
