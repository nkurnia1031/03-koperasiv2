<?php

declare(strict_types=1);

namespace app\HRD\Modules\Attendance\Repositories;

final class AttendanceRepository
{
    public function __construct(private readonly object $connection) {}

    public function employeeForAccount(int $accountId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT e.id, e.idAnggota, e.employee_number, e.employment_type, e.employment_status, a.nama
             FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota
             WHERE e.idAnggota = ? AND e.deleted_at IS NULL AND e.employment_status = \'active\' LIMIT 1',
            $accountId
        ));
    }

    public function findForDate(int $employeeId, string $workDate, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_attendances WHERE employee_id = ? AND work_date = ? LIMIT 1';
        if ($lock) $sql .= ' FOR UPDATE';
        return $this->first($this->connection->run($sql, $employeeId, $workDate));
    }

    public function findOpen(int $employeeId, string $fromDate, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_attendances WHERE employee_id=? AND work_date>=? AND check_in_at IS NOT NULL '
            . 'AND check_out_at IS NULL ORDER BY work_date DESC LIMIT 1';
        if ($lock) $sql .= ' FOR UPDATE';
        return $this->first($this->connection->run($sql, $employeeId, $fromDate));
    }

    public function scheduleContext(int $employeeId, string $workDate): ?object
    {
        $assignment = $this->first($this->connection->run(
            'SELECT x.schedule_id, x.location_id, l.name location_name, l.latitude, l.longitude, l.geofence_radius_meter, l.timezone
             FROM hr_employee_assignments x
             LEFT JOIN hr_work_locations l ON l.id=x.location_id AND l.deleted_at IS NULL
             WHERE x.employee_id=? AND x.effective_from<=? AND (x.effective_until IS NULL OR x.effective_until>=?)
             ORDER BY x.effective_from DESC, x.id DESC LIMIT 1',
            $employeeId, $workDate, $workDate
        ));
        $scheduleId = (int) ($assignment->schedule_id ?? 0);
        $schedule = $scheduleId > 0
            ? $this->first($this->connection->run('SELECT * FROM hr_work_schedules WHERE id=? AND active=1 AND deleted_at IS NULL LIMIT 1', $scheduleId))
            : $this->first($this->connection->run("SELECT * FROM hr_work_schedules WHERE code='NORMAL-0800' AND active=1 AND deleted_at IS NULL LIMIT 1"));
        if (!$schedule) return null;

        $weekday = (int) (new \DateTimeImmutable($workDate))->format('N');
        $day = $this->first($this->connection->run('SELECT * FROM hr_schedule_days WHERE schedule_id=? AND weekday=? LIMIT 1', $schedule->id, $weekday));
        $schedule->start_time = $day->start_time ?? $schedule->start_time;
        $schedule->end_time = $day->end_time ?? $schedule->end_time;
        $schedule->break_minutes = $day->break_minutes ?? $schedule->break_minutes;
        $schedule->is_workday = $day ? (int) $day->is_workday : ($weekday <= 5 ? 1 : 0);
        foreach (['location_id','location_name','latitude','longitude','geofence_radius_meter','timezone'] as $field) {
            $schedule->{$field} = $assignment->{$field} ?? null;
        }
        return $schedule;
    }

    public function holiday(string $workDate, ?int $locationId = null): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, holiday_date, name, location_id, is_collective_leave FROM hr_holidays
             WHERE holiday_date = ? AND active = 1 AND deleted_at IS NULL
             AND (location_id IS NULL OR location_id = ?) ORDER BY location_id IS NOT NULL DESC LIMIT 1',
            $workDate,
            $locationId
        ));
    }

    /** @return list<object> */
    public function history(int $employeeId, int $limit = 31): array
    {
        $limit = max(1, min($limit, 90));
        return $this->connection->run(
            'SELECT id, work_date, check_in_at, check_out_at, status, work_minutes, effective_work_minutes,
                    late_minutes, early_leave_minutes, overtime_evidence_minutes
             FROM hr_attendances WHERE employee_id = ? ORDER BY work_date DESC LIMIT ' . $limit,
            $employeeId
        ) ?: [];
    }

    public function monthlySummary(int $employeeId, string $month): object
    {
        return $this->first($this->connection->run(
            'SELECT COUNT(*) attendance_days, COALESCE(SUM(effective_work_minutes),0) work_minutes,
                    COALESCE(SUM(late_minutes),0) late_minutes, COALESCE(SUM(early_leave_minutes),0) early_leave_minutes,
                    COALESCE(SUM(overtime_evidence_minutes),0) overtime_evidence_minutes
             FROM hr_attendances WHERE employee_id=? AND DATE_FORMAT(work_date, \'%Y-%m\')=?',
            $employeeId, $month
        )) ?: (object) ['attendance_days'=>0,'work_minutes'=>0,'late_minutes'=>0,'early_leave_minutes'=>0,'overtime_evidence_minutes'=>0];
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
