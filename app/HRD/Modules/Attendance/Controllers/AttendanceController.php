<?php

declare(strict_types=1);

namespace app\HRD\Modules\Attendance\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Attendance\Repositories\AttendanceManagementRepository;
use app\HRD\Modules\Attendance\Repositories\AttendanceRepository;
use app\HRD\Modules\Attendance\Services\AttendanceManagementService;
use app\HRD\Modules\Attendance\Services\AttendanceService;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\CsrfGuard;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class AttendanceController extends HrdController
{
    public function Index(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $actorId = $this->actorId($session);
        if ($actorId > 0 && (new RbacPermissionGate(DB::con()))->allows($actorId, 'hrd.attendance.view')) {
            return $this->Management($request, $session, $blade);
        }
        return parent::Index($request, $session, $blade);
    }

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

    public function Management(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $input = $this->input($request);
        [$from, $to, $validity] = $this->period($input);
        $actorId = $this->actorId($session);
        $payload = [
            'rows' => $this->managementService()->rows($actorId, $from, $to, $validity),
            'locations' => $this->managementService()->locations($actorId),
            'geofenceEnabled' => $this->managementService()->geofenceEnabled($actorId),
            'filters' => ['from' => $from, 'to' => $to, 'validity' => $validity],
            'canManageAttendance' => (new RbacPermissionGate(DB::con()))->allows($actorId, 'hrd.attendance.manage'),
            'csrf' => (new CsrfGuard())->token(),
        ];
        return $this->renderCustomPage($blade, $session, [
            'title' => 'Manajemen Absensi',
            'view' => 'Pages.HRD.Attendance.Management',
            'route' => 'HRD-Absensi-Management',
            'icon' => 'fa fa-clipboard-check',
        ], $payload);
    }

    public function ManagementApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        [$from, $to, $validity] = $this->period($this->input($request));
        $actorId = $this->actorId($session);
        return (new JsonResponder())->success([
            'rows' => $this->managementService()->rows($actorId, $from, $to, $validity),
            'filters' => ['from' => $from, 'to' => $to, 'validity' => $validity],
        ], 'Data manajemen absensi berhasil dimuat.');
    }

    public function Invalidate(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $this->managementService()->invalidate(
            $this->actorId($session),
            (int) ($input['attendance_id'] ?? 0),
            (string) ($input['reason'] ?? '')
        );
        return (new JsonResponder())->success(null, 'Keabsahan absensi dibatalkan dan dicatat di audit.');
    }

    public function Restore(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $this->managementService()->restore(
            $this->actorId($session),
            (int) ($input['attendance_id'] ?? 0),
            (string) ($input['reason'] ?? '')
        );
        return (new JsonResponder())->success(null, 'Keabsahan absensi dipulihkan dan dicatat di audit.');
    }

    public function BulkValidity(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $ids = $input['attendance_ids'] ?? [];
        $ids = is_array($ids) ? $ids : [$ids];
        $count = $this->managementService()->bulkSetValidity($this->actorId($session), $ids, (string) ($input['validity'] ?? ''), (string) ($input['reason'] ?? ''));
        return (new JsonResponder())->success(['count' => $count], $count . ' absensi berhasil diperbarui.');
    }

    public function SaveLocation(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $id = $this->managementService()->saveLocation($this->actorId($session), $this->input($request));
        return (new JsonResponder())->success(['id' => $id], 'Titik tengah dan radius lokasi absensi berhasil disimpan.');
    }

    public function SaveGeofenceSetting(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $enabled = $this->managementService()->saveGeofenceEnabled($this->actorId($session), $input['geofence_enabled'] ?? null);
        return (new JsonResponder())->success(['geofence_enabled' => $enabled], $enabled
            ? 'Pemeriksaan batas radius diaktifkan. GPS tetap wajib dicatat.'
            : 'Pemeriksaan batas radius dinonaktifkan. GPS tetap wajib dicatat.');
    }

    public function Proof(mixed $request = null, mixed $session = null, mixed $blade = null): HrdResponse
    {
        $logId = (int) ($this->input($request)['log_id'] ?? 0);
        $proof = $this->managementService()->proof($this->actorId($session), $logId);
        return HrdResponse::inlineFile($proof['content'], $proof['mime'], $proof['filename']);
    }

    public function StatusApi(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success($this->service()->status($this->actorId($session)), 'Status absensi berhasil dimuat.');
    }

    public function ValidateLocation(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        return (new JsonResponder())->success(
            $this->service()->validateLocation($this->actorId($session), $this->input($request)),
            'Lokasi memenuhi syarat untuk absensi.'
        );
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

    private function managementService(): AttendanceManagementService
    {
        $db = DB::con();
        return new AttendanceManagementService(
            $db,
            new AttendanceManagementRepository($db),
            new TransactionManager($db),
            new RbacPermissionGate($db)
        );
    }

    /** @return array{0:string,1:string,2:string} */
    private function period(array $input): array
    {
        $from = $this->date((string) ($input['from'] ?? date('Y-m-01')));
        $to = $this->date((string) ($input['to'] ?? date('Y-m-d')));
        if (!$from || !$to || $to < $from || strtotime($to) - strtotime($from) > 93 * 86400) {
            throw new \app\HRD\Contracts\HrValidationException('Periode manajemen absensi maksimal 93 hari.');
        }
        $validity = (string) ($input['validity'] ?? 'all');
        if (!in_array($validity, ['all', 'accepted', 'invalid'], true)) {
            $validity = 'all';
        }
        return [$from, $to, $validity];
    }

    private function date(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
            && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))
            ? $value
            : null;
    }
}
