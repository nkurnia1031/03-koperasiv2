<?php

declare(strict_types=1);

namespace Tests\HRD\Runtime;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdPageContext;
use eftec\bladeone\BladeOne;
use PHPUnit\Framework\TestCase;

final class HrdPageRenderTest extends TestCase
{
    private string $cacheDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrd-blade-' . bin2hex(random_bytes(5));
        mkdir($this->cacheDirectory, 0777, true);
        $GLOBALS['msg'] = new class {
            public function display(): string { return ''; }
        };
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->cacheDirectory);
        unset($GLOBALS['msg']);
        parent::tearDown();
    }

    public function testRenderedHrdPageKeepsOnlyPublishedNavigation(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $controller = new class(new HrdPageContext($gate)) extends HrdController {
            protected function pageDefinition(): array
            {
                return ['title' => 'Karyawan', 'view' => 'Pages.HRD.Identity.Index', 'route' => 'HRD-Karyawan', 'icon' => 'fa fa-users'];
            }
            protected function pagePayload(mixed $request, array $session): array { return ['employees' => [], 'canManageEmployees' => true]; }
        };
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);
        $session = ['admin' => (object) ['idAnggota' => 1, 'level' => 'Admin', 'nama' => 'Admin']];

        $response = $controller->Index(null, $session, $blade);
        $html = (string) $response->body();

        self::assertSame(200, $response->status());
        self::assertStringContainsString('Dashboard HRD', $html);
        self::assertStringContainsString('HRD-Karyawan', $html);
        self::assertStringContainsString('Tambah Karyawan', $html);
        self::assertStringNotContainsString('HRD-MasterData-Index', $html);
        self::assertStringNotContainsString($this->cacheDirectory, $html);
    }

    public function testEmployeeSelfServicePageRedirectsManagementOnlyAdmin(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $controller = new class(new HrdPageContext($gate)) extends HrdController {
            protected function isEmployeeSelfServicePage(): bool { return true; }
            protected function pageDefinition(): array
            {
                return ['title' => 'Beranda Saya', 'view' => 'Pages.HRD.ESS.Index', 'route' => 'HRD-ESS', 'icon' => 'fa fa-home'];
            }
            protected function pagePayload(mixed $request, array $session): array
            {
                throw new \RuntimeException('Self-service tidak boleh dirender untuk Admin.');
            }
        };
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);
        $session = ['admin' => (object) ['idAnggota' => 1, 'level' => 'Admin', 'nama' => 'Admin']];

        $response = $controller->Index(null, $session, $blade);

        self::assertSame(303, $response->status());
        self::assertSame('redirect', $response->format());
        self::assertSame('HRD-Dashboard', $response->headers()['Location']);
    }

    public function testAttendancePageRendersActionsAndKeepsNavigation(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $controller = new class(new HrdPageContext($gate)) extends HrdController {
            protected function pageDefinition(): array
            {
                return ['title' => 'Absensi', 'view' => 'Pages.HRD.Attendance.Index', 'route' => 'HRD-Absensi', 'icon' => 'fa fa-clock'];
            }
            protected function pagePayload(mixed $request, array $session): array
            {
                return ['attendance' => [
                    'employee' => (object) ['employee_number' => 'EMP-1', 'employment_status' => 'active'],
                    'today' => null,
                    'history' => [],
                    'next_action' => 'check_in',
                    'server_now' => '2026-08-08 08:00:00',
                ]];
            }
        };
        $blade = new BladeOne(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'views', $this->cacheDirectory, BladeOne::MODE_DEBUG);
        $session = ['admin' => (object) ['idAnggota' => 7, 'level' => 'Karyawan', 'nama' => 'Demo']];

        $html = (string) $controller->Index(null, $session, $blade)->body();

        self::assertStringContainsString('Absensi Saya', $html);
        self::assertStringContainsString('Absen Masuk', $html);
        self::assertStringContainsString('Foto webcam bukti absensi', $html);
        self::assertStringContainsString('Lokasi perangkat', $html);
        self::assertStringContainsString('getUserMedia', $html);
        self::assertStringContainsString('attendanceHistoryTable', $html);
        self::assertStringContainsString('id="attendanceHistoryTable"', $html);
        self::assertStringContainsString('js-hrd-datatable', $html);
        self::assertStringContainsString("fetch('HRD-Absensi-Api'", $html);
        self::assertStringNotContainsString("window.location.href='HRD-Absensi'", $html);
        self::assertStringContainsString('HRD-Absensi', $html);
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
