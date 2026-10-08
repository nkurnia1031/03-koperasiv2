<?php

declare(strict_types=1);

namespace app\HRD\Modules\Attendance\Services;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Attendance\Repositories\AttendanceManagementRepository;
use app\HRD\Support\DataUrlImageStorage;
use app\HRD\Support\TransactionManager;

final class AttendanceManagementService
{
    public function __construct(
        private readonly object $connection,
        private readonly AttendanceManagementRepository $repository,
        private readonly TransactionManager $transactions,
        private readonly PermissionGate $gate,
        private readonly ?DataUrlImageStorage $images = null
    ) {
    }

    /** @return list<object> */
    public function rows(int $actorId, string $from, string $to, string $validity = 'all'): array
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.view');
        return $this->repository->rows($from, $to, $validity);
    }

    /** @return list<object> */
    public function locations(int $actorId): array
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.view');
        return $this->repository->locations();
    }

    public function geofenceEnabled(int $actorId): bool
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.view');
        return $this->repository->geofenceEnabled();
    }

    public function saveGeofenceEnabled(int $actorId, mixed $value): bool
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.manage');
        if (!in_array($value, [true, false, 0, 1, '0', '1'], true)) {
            throw new HrValidationException('Nilai pembatasan radius tidak valid.');
        }
        $enabled = in_array($value, [true, 1, '1'], true);
        $before = $this->repository->geofenceEnabled();
        if ($before === $enabled) return $enabled;
        $now = date('Y-m-d H:i:s');
        $this->transactions->run(function () use ($actorId, $enabled, $before, $now): void {
            $this->repository->saveGeofenceEnabled($enabled, $actorId, $now);
            $this->audit($actorId, 'hr.attendance.geofence_setting_changed', 1, ['geofence_enabled' => $before], [
                'geofence_enabled' => $enabled,
                'gps_still_required' => true,
                'distance_check_skipped_when_disabled' => true,
            ]);
        });
        return $enabled;
    }

    public function invalidate(int $actorId, int $attendanceId, string $reason): void
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.manage');
        $reason = trim($reason);
        if ($attendanceId < 1) {
            throw new HrValidationException('Data absensi tidak valid.');
        }
        if (mb_strlen($reason) < 5) {
            throw new HrValidationException('Alasan pembatalan keabsahan wajib diisi minimal 5 karakter.', ['reason' => ['Jelaskan temuan foto atau jarak absensi.']]);
        }
        if (mb_strlen($reason) > 1000) {
            throw new HrValidationException('Alasan pembatalan terlalu panjang.', ['reason' => ['Maksimal 1000 karakter.']]);
        }

        $attendance = $this->repository->attendance($attendanceId);
        if (!$attendance) {
            throw new HrValidationException('Data absensi tidak ditemukan.');
        }
        $before = $this->reviewPayload($this->repository->review($attendanceId));
        $now = date('Y-m-d H:i:s');

        $this->transactions->run(function () use ($attendanceId, $actorId, $reason, $before, $now): void {
            $review = $this->repository->review($attendanceId);
            $data = [
                'validity_status' => 'invalid',
                'reason' => $reason,
                'reviewed_by' => $actorId,
                'reviewed_at' => $now,
                'updated_at' => $now,
            ];
            if ($review) {
                $this->connection->update('hr_attendance_reviews', $data, ['id' => (int) $review->id]);
            } else {
                $this->connection->insert('hr_attendance_reviews', array_merge([
                    'attendance_id' => $attendanceId,
                    'created_at' => $now,
                ], $data));
            }
            $this->audit($actorId, 'hr.attendance.invalidated', $attendanceId, $before, [
                'validity_status' => 'invalid',
                'reason' => $reason,
                'reviewed_by' => $actorId,
                'reviewed_at' => $now,
            ]);
        });
    }

    public function restore(int $actorId, int $attendanceId, string $reason = ''): void
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.manage');
        if ($attendanceId < 1) {
            throw new HrValidationException('Data absensi tidak valid.');
        }
        $attendance = $this->repository->attendance($attendanceId);
        $review = $this->repository->review($attendanceId);
        if (!$attendance || !$review) {
            throw new HrValidationException('Review absensi tidak ditemukan.');
        }

        $before = $this->reviewPayload($review);
        $now = date('Y-m-d H:i:s');
        $note = trim($reason);
        if (mb_strlen($note) > 1000) {
            throw new HrValidationException('Alasan pemulihan terlalu panjang.', ['reason' => ['Maksimal 1000 karakter.']]);
        }

        $this->transactions->run(function () use ($review, $actorId, $note, $before, $now, $attendanceId): void {
            $this->connection->update('hr_attendance_reviews', [
                'validity_status' => 'accepted',
                'reason' => $note !== '' ? $note : null,
                'reviewed_by' => $actorId,
                'reviewed_at' => $now,
                'updated_at' => $now,
            ], ['id' => (int) $review->id]);
            $this->audit($actorId, 'hr.attendance.validity_restored', $attendanceId, $before, [
                'validity_status' => 'accepted',
                'reason' => $note !== '' ? $note : null,
                'reviewed_by' => $actorId,
                'reviewed_at' => $now,
            ]);
        });
    }

    /** @param list<int> $attendanceIds */
    public function bulkSetValidity(int $actorId, array $attendanceIds, string $validity, string $reason = ''): int
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.manage');
        $ids = array_values(array_unique(array_filter(array_map('intval', $attendanceIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) throw new HrValidationException('Pilih minimal satu absensi.');
        if (!in_array($validity, ['accepted', 'invalid'], true)) throw new HrValidationException('Keabsahan absensi tidak valid.');
        if ($validity === 'invalid' && mb_strlen(trim($reason)) < 5) throw new HrValidationException('Alasan pembatalan keabsahan wajib diisi minimal 5 karakter.');
        $changed = 0;
        foreach ($ids as $id) {
            $review = $this->repository->review($id);
            $current = $review ? (string) $review->validity_status : 'accepted';
            if ($current === $validity) continue;
            if ($validity === 'invalid') $this->invalidate($actorId, $id, $reason);
            else $this->restore($actorId, $id, $reason);
            $changed++;
        }
        return $changed;
    }

    public function saveLocation(int $actorId, array $input): int
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.manage');
        $locationId = (int) ($input['location_id'] ?? 0);
        $location = $this->repository->location($locationId);
        if (!$location) {
            throw new HrValidationException('Lokasi kerja aktif tidak ditemukan.');
        }

        $latitude = $this->number($input['latitude'] ?? null);
        $longitude = $this->number($input['longitude'] ?? null);
        $radius = (int) ($input['geofence_radius_meter'] ?? 0);
        if ($latitude === null || $longitude === null || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw new HrValidationException('Titik tengah harus memiliki latitude dan longitude yang valid.', ['latitude' => ['Koordinat tidak valid.'], 'longitude' => ['Koordinat tidak valid.']]);
        }
        if ($radius < 1 || $radius > 100000) {
            throw new HrValidationException('Radius harus berada antara 1 sampai 100.000 meter.', ['geofence_radius_meter' => ['Radius tidak valid.']]);
        }

        $now = date('Y-m-d H:i:s');
        $before = [
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'geofence_radius_meter' => (int) $location->geofence_radius_meter,
        ];
        $after = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'geofence_radius_meter' => $radius,
        ];
        $this->transactions->run(function () use ($locationId, $actorId, $after, $before, $now): void {
            $this->connection->update('hr_work_locations', array_merge($after, ['updated_at' => $now]), ['id' => $locationId]);
            $this->audit($actorId, 'hr.attendance.location_updated', $locationId, $before, $after);
        });

        return $locationId;
    }

    /** @return array{content:string,mime:string,filename:string} */
    public function proof(int $actorId, int $logId): array
    {
        $this->gate->assertAllowed($actorId, 'hrd.attendance.view');
        $log = $this->repository->log($logId);
        if (!$log) {
            throw new HrValidationException('Bukti foto tidak ditemukan.');
        }
        $path = $this->imageStorage()->absolutePath($log->photo_path ?? null);
        if (!$path || !is_file($path)) {
            throw new HrValidationException('Bukti foto tidak ditemukan.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new HrValidationException('Format bukti foto tidak didukung.');
        }
        $content = file_get_contents($path);
        if ($content === false) {
            throw new HrValidationException('Bukti foto tidak dapat dibaca.');
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'img',
        };
        return ['content' => $content, 'mime' => $mime, 'filename' => 'attendance-' . $logId . '.' . $extension];
    }

    /** @return array<string, mixed> */
    private function reviewPayload(?object $review): array
    {
        if (!$review) {
            return ['validity_status' => 'accepted', 'reason' => null, 'reviewed_by' => null, 'reviewed_at' => null];
        }
        return [
            'validity_status' => (string) $review->validity_status,
            'reason' => $review->reason,
            'reviewed_by' => $review->reviewed_by,
            'reviewed_at' => $review->reviewed_at,
        ];
    }

    /** @param array<string, mixed>|null $before @param array<string, mixed> $after */
    private function audit(int $actorId, string $event, int $aggregateId, ?array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'attendance',
            'aggregate_id' => $aggregateId,
            'correlation_id' => null,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    private function imageStorage(): DataUrlImageStorage
    {
        return $this->images ?? new DataUrlImageStorage();
    }
}
