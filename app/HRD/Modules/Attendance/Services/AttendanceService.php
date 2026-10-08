<?php

declare(strict_types=1);

namespace app\HRD\Modules\Attendance\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Attendance\Repositories\AttendanceRepository;
use app\HRD\Support\DataUrlImageStorage;
use app\HRD\Support\TransactionManager;
use DateTimeImmutable;
use DateTimeZone;

final class AttendanceService
{
    private const ZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly object $connection,
        private readonly AttendanceRepository $repository,
        private readonly TransactionManager $transactions,
        private readonly PermissionGate $gate,
        private readonly ?DateTimeImmutable $fixedNow = null,
        private readonly ?DataUrlImageStorage $images = null,
        private readonly ?AttendanceCalculator $calculator = null,
        private readonly ?bool $geofenceEnabledOverride = null
    ) {}

    /** @return array<string, mixed> */
    public function status(int $actorId): array
    {
        $employee = $this->repository->employeeForAccount($actorId);
        if (!$employee) return ['employee' => null, 'today' => null, 'history' => [], 'next_action' => null];
        $now = $this->now();
        $today = $now->format('Y-m-d');
        $attendance = $this->repository->findForDate((int) $employee->id, $today)
            ?: $this->repository->findOpen((int) $employee->id, $now->modify('-1 day')->format('Y-m-d'));
        $scheduleDate = $attendance && !empty($attendance->work_date)
            ? (string) $attendance->work_date
            : $today;
        return [
            'employee' => $employee,
            'today' => $attendance,
            'next_action' => $this->nextAction($attendance),
            'schedule' => $this->repository->scheduleContext((int) $employee->id, $scheduleDate),
            'history' => $this->repository->history((int) $employee->id),
            'monthly' => $this->repository->monthlySummary((int) $employee->id, $now->format('Y-m')),
            'server_now' => $now->format('Y-m-d H:i:s'),
        ];
    }

    /** @return array{eligible:bool,next_action:string,location_status:string} */
    public function validateLocation(int $actorId, array $metadata = []): array
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.self');
        $employee = $this->requireEmployee($actorId);
        $now = $this->now();
        $today = $now->format('Y-m-d');
        $attendance = $this->repository->findForDate((int) $employee->id, $today)
            ?: $this->repository->findOpen((int) $employee->id, $now->modify('-1 day')->format('Y-m-d'));
        $nextAction = $this->nextAction($attendance);
        if ($nextAction === 'complete') {
            throw new HrConflictException('Absensi hari ini sudah lengkap.');
        }

        $workDate = $nextAction === 'check_out' && $attendance
            ? (string) $attendance->work_date
            : $today;
        $schedule = $this->repository->scheduleContext((int) $employee->id, $workDate);
        $geofence = $this->validateGeofence($schedule, $metadata);
        $this->validateAccuracy($metadata);

        return [
            'eligible' => true,
            'next_action' => $nextAction,
            'location_status' => $geofence['status'],
        ];
    }

    public function checkIn(int $actorId, array $metadata = []): object
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.self');
        $employee = $this->requireEmployee($actorId);
        $now = $this->now();
        $workDate = $now->format('Y-m-d');
        $open = $this->repository->findOpen((int) $employee->id, $now->modify('-1 day')->format('Y-m-d'));
        if ($open) {
            $message = (string) ($open->work_date ?? '') === $workDate
                ? 'Anda sudah melakukan check-in hari ini.'
                : 'Absensi sebelumnya belum ditutup. Lakukan check-out terlebih dahulu.';
            throw new HrConflictException($message);
        }
        $schedule = $this->repository->scheduleContext((int) $employee->id, $workDate);
        if ($schedule && (int) ($schedule->is_workday ?? 1) !== 1) {
            throw new HrValidationException('Hari ini bukan hari kerja sesuai jadwal Anda.');
        }
        $holiday = $this->repository->holiday($workDate, isset($schedule->location_id) ? (int) $schedule->location_id : null);
        if ($holiday) {
            throw new HrValidationException('Absensi tidak dibuka karena hari libur: ' . (string) $holiday->name . '.');
        }
        $times = $this->scheduleTimes($schedule, $workDate);
        $geofence = $this->validateGeofence($schedule, $metadata);
        $photo = $this->storeProof($metadata, $actorId, 'check-in', $now);

        try {
            return $this->transactions->run(function () use ($employee, $actorId, $metadata, $now, $workDate, $schedule, $times, $geofence, $photo): object {
                $open = $this->repository->findOpen((int) $employee->id, $now->modify('-1 day')->format('Y-m-d'), true);
                if ($open) {
                    $message = (string) ($open->work_date ?? '') === $workDate
                        ? 'Anda sudah melakukan check-in hari ini.'
                        : 'Absensi sebelumnya belum ditutup. Lakukan check-out terlebih dahulu.';
                    throw new HrConflictException($message);
                }
                if ($this->repository->findForDate((int) $employee->id, $workDate, true)) {
                    throw new HrConflictException('Anda sudah melakukan check-in hari ini.');
                }
                $late = $this->calculator()->lateMinutes($now, $times['start'], (int) ($schedule->tolerance_minutes ?? 0));
                $this->connection->insert('hr_attendances', [
                    'employee_id' => (int) $employee->id, 'work_date' => $workDate,
                    'schedule_id' => $schedule ? (int) $schedule->id : null,
                    'schedule_snapshot' => $schedule ? json_encode($this->scheduleSnapshot($schedule), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    'scheduled_start_at' => $times['start']?->format('Y-m-d H:i:s'),
                    'scheduled_end_at' => $times['end']?->format('Y-m-d H:i:s'),
                    'break_minutes' => (int) ($schedule->break_minutes ?? 0),
                    'check_in_at' => $now->format('Y-m-d H:i:s'), 'status' => 'present',
                    'late_minutes' => $late, 'calculation_version' => 'kjppt-v1',
                ]);
                $attendanceId = (int) $this->connection->lastInsertId();
                $this->appendLog($attendanceId, 'check_in', $actorId, $metadata, $now, $photo, $geofence, $schedule);
                return $this->repository->findForDate((int) $employee->id, $workDate);
            });
        } catch (\Throwable $exception) {
            $this->imageStorage()->delete($photo);
            throw $exception;
        }
    }

    public function checkOut(int $actorId, array $metadata = []): object
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.self');
        $employee = $this->requireEmployee($actorId);
        $now = $this->now();
        $attendance = $this->repository->findForDate((int) $employee->id, $now->format('Y-m-d'))
            ?: $this->repository->findOpen((int) $employee->id, $now->modify('-1 day')->format('Y-m-d'));
        if (!$attendance) throw new HrValidationException('Lakukan check-in terlebih dahulu.');
        $schedule = $this->repository->scheduleContext((int) $employee->id, (string) $attendance->work_date);
        $geofence = $this->validateGeofence($schedule, $metadata);
        $photo = $this->storeProof($metadata, $actorId, 'check-out', $now);

        try {
            return $this->transactions->run(function () use ($employee, $actorId, $metadata, $now, $attendance, $schedule, $geofence, $photo): object {
                $locked = $this->repository->findForDate((int) $employee->id, (string) $attendance->work_date, true);
                if (!$locked) throw new HrValidationException('Data check-in tidak ditemukan.');
                if (!empty($locked->check_out_at)) throw new HrConflictException('Anda sudah melakukan check-out.');
                $checkIn = new DateTimeImmutable((string) $locked->check_in_at, new DateTimeZone(self::ZONE));
                $scheduledEnd = !empty($locked->scheduled_end_at) ? new DateTimeImmutable((string) $locked->scheduled_end_at, new DateTimeZone(self::ZONE)) : null;
                $calculation = $this->calculator()->checkout($checkIn, $now, $scheduledEnd, (int) ($locked->break_minutes ?? 0));
                $this->connection->update('hr_attendances', [
                    'check_out_at' => $now->format('Y-m-d H:i:s'), 'work_minutes' => $calculation['effective'],
                    'effective_work_minutes' => $calculation['effective'], 'early_leave_minutes' => $calculation['early'],
                    'overtime_evidence_minutes' => $calculation['overtime'],
                ], ['id' => (int) $locked->id]);
                $this->appendLog((int) $locked->id, 'check_out', $actorId, $metadata, $now, $photo, $geofence, $schedule);
                return $this->repository->findForDate((int) $employee->id, (string) $attendance->work_date);
            });
        } catch (\Throwable $exception) {
            $this->imageStorage()->delete($photo);
            throw $exception;
        }
    }

    private function requireEmployee(int $actorId): object
    {
        $employee = $this->repository->employeeForAccount($actorId);
        if (!$employee) throw new HrValidationException('Akun Anda belum memiliki profil karyawan aktif. Hubungi admin HRD.');
        return $employee;
    }

    private function nextAction(?object $attendance): string
    {
        if (!$attendance || empty($attendance->check_in_at)) return 'check_in';
        return empty($attendance->check_out_at) ? 'check_out' : 'complete';
    }

    private function now(): DateTimeImmutable
    {
        return ($this->fixedNow ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone(self::ZONE));
    }

    /** @return array{start:?DateTimeImmutable,end:?DateTimeImmutable} */
    private function scheduleTimes(?object $schedule, string $workDate): array
    {
        if (!$schedule) return ['start' => null, 'end' => null];
        $zone = new DateTimeZone(self::ZONE);
        $start = new DateTimeImmutable($workDate . ' ' . $schedule->start_time, $zone);
        $endDate = !empty($schedule->crosses_midnight) ? (new DateTimeImmutable($workDate, $zone))->modify('+1 day')->format('Y-m-d') : $workDate;
        return ['start' => $start, 'end' => new DateTimeImmutable($endDate . ' ' . $schedule->end_time, $zone)];
    }

    /** @return array<string, mixed> */
    private function scheduleSnapshot(object $schedule): array
    {
        return [
            'code' => $schedule->code, 'name' => $schedule->name, 'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time, 'break_minutes' => (int) $schedule->break_minutes,
            'tolerance_minutes' => (int) $schedule->tolerance_minutes, 'crosses_midnight' => (bool) $schedule->crosses_midnight,
            'location_id' => $schedule->location_id ?? null, 'location_name' => $schedule->location_name ?? null,
            'geofence_radius_meter' => $schedule->geofence_radius_meter ?? null,
        ];
    }

    /** @return array{status:string,distance:?float} */
    private function validateGeofence(?object $schedule, array $metadata): array
    {
        // Koordinat wajib dicatat untuk setiap absensi. Geofence hanya menjadi
        // pemeriksaan tambahan bila lokasi kerja sudah dikonfigurasi HRD.
        $lat = $this->coordinate($metadata['latitude'] ?? null, -90, 90);
        $lng = $this->coordinate($metadata['longitude'] ?? null, -180, 180);
        if ($lat === null || $lng === null) {
            throw new HrValidationException('Lokasi wajib diaktifkan untuk absensi.', ['location' => ['Izinkan akses lokasi perangkat lalu coba lagi.']]);
        }

        if (!$this->geofenceEnabled()) {
            return ['status' => 'distance_check_disabled', 'distance' => null];
        }

        $targetLat = isset($schedule->latitude) ? (float) $schedule->latitude : null;
        $targetLng = isset($schedule->longitude) ? (float) $schedule->longitude : null;
        $radius = isset($schedule->geofence_radius_meter) ? (float) $schedule->geofence_radius_meter : null;
        if ($targetLat === null || $targetLng === null || !$radius) return ['status' => 'location_recorded', 'distance' => null];
        $distance = $this->distanceMeters($targetLat, $targetLng, $lat, $lng);
        if ($distance > $radius) throw new HrValidationException('Anda berada di luar area absensi.', ['location' => ['Jarak ke lokasi kerja ' . round($distance) . ' meter; batas ' . round($radius) . ' meter.']]);
        return ['status' => 'inside', 'distance' => round($distance, 2)];
    }

    private function geofenceEnabled(): bool
    {
        if ($this->geofenceEnabledOverride !== null) return $this->geofenceEnabledOverride;
        try {
            $rows = $this->connection->run('SELECT geofence_enabled FROM hr_attendance_settings WHERE id=1 LIMIT 1') ?: [];
            return !isset($rows[0]) || (int) ($rows[0]->geofence_enabled ?? 1) === 1;
        } catch (\Throwable) {
            // Missing config must not weaken the current geofence behavior.
            return true;
        }
    }

    private function storeProof(array $metadata, int $actorId, string $event, DateTimeImmutable $now): string
    {
        $photo = $this->imageStorage()->store(
            is_string($metadata['photo_data'] ?? null) ? $metadata['photo_data'] : null,
            'storage/hrd/attendance/' . $now->format('Y/m'),
            $event . '-' . $actorId . '-' . $now->format('Ymd-His')
        );
        if (!$photo) throw new HrValidationException('Foto selfie wajib diambil sebelum absensi.', ['photo' => ['Ambil foto lalu kirim kembali.']]);
        return $photo;
    }

    private function appendLog(int $attendanceId, string $event, int $actorId, array $metadata, DateTimeImmutable $serverAt, string $photo, array $geofence, ?object $schedule): void
    {
        $latitude = $this->coordinate($metadata['latitude'] ?? null, -90, 90);
        $longitude = $this->coordinate($metadata['longitude'] ?? null, -180, 180);
        $accuracy = isset($metadata['accuracy']) && is_numeric($metadata['accuracy']) ? max(0, (float) $metadata['accuracy']) : null;
        $this->validateAccuracy($metadata);
        $qrAction = in_array($metadata['qr_action'] ?? null, ['check_in','check_out'], true) ? $metadata['qr_action'] : null;
        $qrSource = $qrAction !== null || ($metadata['qr_source'] ?? null) === 'qr';
        $this->connection->insert('hr_attendance_logs', [
            'attendance_id' => $attendanceId, 'event' => $event, 'server_at' => $serverAt->format('Y-m-d H:i:s'),
            'device_at' => $this->deviceAt($metadata['device_at'] ?? null), 'latitude' => $latitude, 'longitude' => $longitude,
            'accuracy_meter' => $accuracy, 'photo_path' => $photo, 'geofence_status' => $geofence['status'],
            'distance_meter' => $geofence['distance'], 'source' => $qrSource ? 'qr_web' : 'web_self', 'actor_id' => $actorId,
            'location_id' => isset($schedule->location_id) ? (int) $schedule->location_id : null,
            'target_latitude' => isset($schedule->latitude) ? (float) $schedule->latitude : null,
            'target_longitude' => isset($schedule->longitude) ? (float) $schedule->longitude : null,
            'target_radius_meter' => isset($schedule->geofence_radius_meter) ? (int) $schedule->geofence_radius_meter : null,
            'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
            'user_agent_hash' => hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown')),
            'device_id_hash' => !empty($metadata['device_id']) ? hash('sha256', (string) $metadata['device_id']) : null,
            'qr_action' => $qrAction,
            'metadata' => json_encode(['gps_available'=>$latitude!==null&&$longitude!==null,'schedule'=>$schedule->code??null,'location'=>$schedule->location_name??null], JSON_UNESCAPED_SLASHES),
        ]);
    }

    private function coordinate(mixed $value, float $min, float $max): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) return null;
        $value = (float) $value;
        if ($value < $min || $value > $max) throw new HrValidationException('Koordinat perangkat tidak valid.');
        return $value;
    }

    private function validateAccuracy(array $metadata): void
    {
        $accuracy = isset($metadata['accuracy']) && is_numeric($metadata['accuracy'])
            ? max(0, (float) $metadata['accuracy'])
            : null;
        $maxAccuracy = (float) ($_ENV['HRD_MAX_GPS_ACCURACY'] ?? getenv('HRD_MAX_GPS_ACCURACY') ?: 100);
        if ($accuracy !== null && $accuracy > $maxAccuracy) {
            throw new HrValidationException(
                'Akurasi lokasi terlalu rendah untuk absensi.',
                ['location' => ['Akurasi saat ini ' . round($accuracy) . ' meter; maksimum ' . round($maxAccuracy) . ' meter.']]
            );
        }
    }

    private function deviceAt(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') return null;
        try { return (new DateTimeImmutable($value))->setTimezone(new DateTimeZone(self::ZONE))->format('Y-m-d H:i:s'); }
        catch (\Throwable) { return null; }
    }

    private function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000;
        $latDelta = deg2rad($lat2 - $lat1); $lngDelta = deg2rad($lng2 - $lng1);
        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;
        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function imageStorage(): DataUrlImageStorage
    {
        return $this->images ?? new DataUrlImageStorage();
    }

    private function calculator(): AttendanceCalculator
    {
        return $this->calculator ?? new AttendanceCalculator();
    }
}
