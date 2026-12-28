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
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);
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
        self::assertStringContainsString('<picture', (string) $detail->body());
        self::assertStringContainsString('assets/guides/hrd-attendance/08-riwayat-absensi.mobile.png', (string) $detail->body());
        self::assertStringNotContainsString('Screenshot panduan sedang disiapkan', (string) $detail->body());
        self::assertStringNotContainsString($this->cacheDirectory, (string) $detail->body());

        $overtimeDetail = $controller->detail((object) ['key' => 'hrd-overtime'], $session, $blade);
        self::assertSame(200, $overtimeDetail->status());
        self::assertStringContainsString('Cara mengajukan dan mencatat lembur', (string) $overtimeDetail->body());
        self::assertStringContainsString('Lengkapi uraian pekerjaan dan alasan lembur', (string) $overtimeDetail->body());
        self::assertStringContainsString('Kalau mengalami kendala', (string) $overtimeDetail->body());
        self::assertStringNotContainsString($this->cacheDirectory, (string) $overtimeDetail->body());

        $workflowDetail = $controller->detail((object) ['key' => 'hrd-payroll-workflow'], $session, $blade);
        self::assertSame(200, $workflowDetail->status());
        self::assertStringContainsString('Alur payroll dari draft sampai pembayaran', (string) $workflowDetail->body());
        self::assertStringContainsString('Buat periode dan hitung draft', (string) $workflowDetail->body());
        self::assertStringNotContainsString($this->cacheDirectory, (string) $workflowDetail->body());

        $calendarDetail = $controller->detail((object) ['key' => 'hrd-payroll-calendar'], $session, $blade);
        self::assertSame(200, $calendarDetail->status());
        self::assertStringContainsString('Cara mengelola kalender payroll', (string) $calendarDetail->body());
        self::assertStringContainsString('Ambil pembaruan hari libur', (string) $calendarDetail->body());
        self::assertStringContainsString('Jika pembaruan tidak berhasil', (string) $calendarDetail->body());
        self::assertStringNotContainsString('HR_HOLIDAY_API_URL', (string) $calendarDetail->body());
        self::assertStringNotContainsString($this->cacheDirectory, (string) $calendarDetail->body());

        $adminUmrahDetail = $controller->detail((object) ['key' => 'coop-admin-umrah'], $session, $blade);
        self::assertSame(200, $adminUmrahDetail->status());
        self::assertStringContainsString('Cara memeriksa tabungan Umroh anggota', (string) $adminUmrahDetail->body());
        self::assertStringContainsString('Buka detail dan baca tiket/setoran', (string) $adminUmrahDetail->body());
        self::assertStringContainsString('assets/guides/coop-admin-umrah/04-status-dan-keamanan.mobile.png', (string) $adminUmrahDetail->body());
        self::assertStringNotContainsString('Setoran anggota berhasil diverifikasi', (string) $adminUmrahDetail->body());
        self::assertStringContainsString('Kalau mengalami kendala', (string) $adminUmrahDetail->body());
        self::assertStringNotContainsString($this->cacheDirectory, (string) $adminUmrahDetail->body());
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
