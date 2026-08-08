<?php

declare(strict_types=1);

namespace app\HRD\Modules\Attendance\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Attendance\Repositories\AttendanceRepository;
use app\HRD\Modules\Attendance\Services\AttendanceService;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class AttendanceController extends HrdController
{
    protected function pageDefinition(): array
    {
        return ['title' => 'Absensi', 'view' => 'Pages.HRD.Attendance.Index', 'route' => 'HRD-Absensi', 'icon' => 'fa fa-clock'];
    }

    protected function pagePayload(mixed $request, array $session): array
    {
        $actorId = $this->actorId($session);
        return [
            'attendance' => $this->service()->status($actorId),
            'canManageAttendance' => (new RbacPermissionGate(DB::con()))->allows($actorId, 'hrd.attendance.manage'),
        ];
    }

    public function QrPage(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        if ($blade === null) throw new \RuntimeException('Renderer QR absensi tidak tersedia.');
        return HrdResponse::html($blade->run('Pages.HRD.Attendance.Qr', []));
    }

    public function StatusApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->service()->status($this->actorId($session)), 'Status absensi berhasil dimuat.');
    }

    public function checkIn(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(
            $this->service()->checkIn($this->actorId($session), $this->input($request)),
            'Check-in berhasil dicatat menggunakan waktu server.'
        );
    }

    public function checkOut(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(
            $this->service()->checkOut($this->actorId($session), $this->input($request)),
            'Check-out berhasil dicatat menggunakan waktu server.'
        );
    }

    private function service(): AttendanceService
    {
        $db = DB::con();
        return new AttendanceService(
            $db,
            new AttendanceRepository($db),
            new TransactionManager($db),
            new RbacPermissionGate($db)
        );
    }
}
