<?php

declare(strict_types=1);

namespace app\HRD\Modules\Attendance\Repositories;

final class AttendanceManagementRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    /** @return list<object> */
    public function rows(string $from, string $to, string $validity = 'all', int $limit = 200): array
    {
        $where = 'a.work_date BETWEEN ? AND ?';
        $parameters = [$from, $to];
        if (in_array($validity, ['accepted', 'invalid'], true)) {
            $where .= " AND COALESCE(v.validity_status, 'accepted') = ?";
            $parameters[] = $validity;
        }

        $limit = max(1, min($limit, 500));
        return $this->connection->run(
            "SELECT a.id attendance_id, a.work_date, a.check_in_at, a.check_out_at, a.status attendance_status,
                    a.work_minutes, a.late_minutes, a.early_leave_minutes,
                    e.id employee_id, e.employee_number, m.nama employee_name,
                    COALESCE(v.validity_status, 'accepted') validity_status, v.reason invalid_reason,
                    v.reviewed_at, reviewer.nama reviewer_name,
                    ci.id check_in_log_id, ci.server_at check_in_server_at, ci.device_at check_in_device_at,
                    ci.latitude check_in_latitude, ci.longitude check_in_longitude, ci.accuracy_meter check_in_accuracy,
                    ci.photo_path check_in_photo_path, ci.geofence_status check_in_geofence_status,
                    ci.distance_meter check_in_distance, ci.location_id check_in_location_id,
                    ci.target_latitude check_in_target_latitude, ci.target_longitude check_in_target_longitude,
                    ci.target_radius_meter check_in_target_radius,
                    co.id check_out_log_id, co.server_at check_out_server_at, co.device_at check_out_device_at,
                    co.latitude check_out_latitude, co.longitude check_out_longitude, co.accuracy_meter check_out_accuracy,
                    co.photo_path check_out_photo_path, co.geofence_status check_out_geofence_status,
                    co.distance_meter check_out_distance, co.location_id check_out_location_id,
                    co.target_latitude check_out_target_latitude, co.target_longitude check_out_target_longitude,
                    co.target_radius_meter check_out_target_radius
             FROM hr_attendances a
             JOIN hr_employees e ON e.id = a.employee_id
             JOIN anggota m ON m.idAnggota = e.idAnggota
             LEFT JOIN hr_attendance_reviews v ON v.attendance_id = a.id
             LEFT JOIN anggota reviewer ON reviewer.idAnggota = v.reviewed_by
             LEFT JOIN hr_attendance_logs ci ON ci.id = (
                SELECT l.id FROM hr_attendance_logs l
                WHERE l.attendance_id = a.id AND l.event = 'check_in'
                ORDER BY l.server_at DESC, l.id DESC LIMIT 1
             )
             LEFT JOIN hr_attendance_logs co ON co.id = (
                SELECT l.id FROM hr_attendance_logs l
                WHERE l.attendance_id = a.id AND l.event = 'check_out'
                ORDER BY l.server_at DESC, l.id DESC LIMIT 1
             )
             WHERE {$where}
             ORDER BY a.work_date DESC, m.nama ASC, a.id DESC
             LIMIT {$limit}",
            ...$parameters
        ) ?: [];
    }

    /** @return list<object> */
    public function locations(): array
    {
        return $this->connection->run(
            'SELECT l.id, l.code, l.name, l.address, l.latitude, l.longitude, l.geofence_radius_meter,
                    l.timezone, COUNT(DISTINCT x.employee_id) assigned_employee_count
             FROM hr_work_locations l
             LEFT JOIN hr_employee_assignments x ON x.location_id = l.id
                AND x.status = \'active\'
                AND x.effective_from <= CURRENT_DATE()
                AND (x.effective_until IS NULL OR x.effective_until >= CURRENT_DATE())
             WHERE l.active = 1 AND l.deleted_at IS NULL
             GROUP BY l.id, l.code, l.name, l.address, l.latitude, l.longitude, l.geofence_radius_meter, l.timezone
             ORDER BY l.name ASC'
        ) ?: [];
    }

    public function attendance(int $attendanceId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, employee_id, work_date FROM hr_attendances WHERE id = ? LIMIT 1',
            $attendanceId
        ));
    }

    public function review(int $attendanceId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, attendance_id, validity_status, reason, reviewed_by, reviewed_at
             FROM hr_attendance_reviews WHERE attendance_id = ? LIMIT 1',
            $attendanceId
        ));
    }

    public function log(int $logId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, attendance_id, event, photo_path FROM hr_attendance_logs WHERE id = ? LIMIT 1',
            $logId
        ));
    }

    public function location(int $locationId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, code, name, latitude, longitude, geofence_radius_meter
             FROM hr_work_locations WHERE id = ? AND active = 1 AND deleted_at IS NULL LIMIT 1',
            $locationId
        ));
    }

    public function geofenceEnabled(): bool
    {
        try {
            $row = $this->first($this->connection->run('SELECT geofence_enabled FROM hr_attendance_settings WHERE id=1 LIMIT 1'));
            return $row === null || (int) $row->geofence_enabled === 1;
        } catch (\Throwable) {
            // If the setting is unavailable, preserve the existing restricted behavior.
            return true;
        }
    }

    public function saveGeofenceEnabled(bool $enabled, int $actorId, string $now): void
    {
        $this->connection->run(
            'INSERT INTO hr_attendance_settings (id, geofence_enabled, updated_by, created_at, updated_at)
             VALUES (1, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE geofence_enabled=VALUES(geofence_enabled), updated_by=VALUES(updated_by), updated_at=VALUES(updated_at)',
            $enabled ? 1 : 0,
            $actorId,
            $now,
            $now
        );
    }

    private function first(mixed $rows): ?object
    {
        if (!is_array($rows)) {
            return null;
        }
        $row = $rows[0] ?? null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
