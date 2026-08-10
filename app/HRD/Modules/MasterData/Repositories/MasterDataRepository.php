<?php

declare(strict_types=1);

namespace app\HRD\Modules\MasterData\Repositories;

final class MasterDataRepository
{
    public function __construct(private readonly object $connection) {}

    public function listEmployees(): array
    {
        return $this->connection->run(
            'SELECT e.id, e.idAnggota, e.employee_number, a.nama, a.email, a.nomorPekerja, a.noAnggota,
                    x.department_id, x.position_id, x.grade_id, x.location_id, x.schedule_id,
                    x.supervisor_employee_id, x.effective_from, x.effective_until, x.status assignment_status,
                    d.name department_name, p.name position_name, g.name grade_name,
                    l.name location_name, s.name schedule_name
             FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota
             LEFT JOIN hr_employee_assignments x ON x.id = (
                SELECT ax.id FROM hr_employee_assignments ax WHERE ax.employee_id=e.id
                AND ax.effective_from <= CURRENT_DATE()
                AND (ax.effective_until IS NULL OR ax.effective_until >= CURRENT_DATE())
                ORDER BY ax.effective_from DESC, ax.id DESC LIMIT 1
             )
             LEFT JOIN hr_departments d ON d.id=x.department_id
             LEFT JOIN hr_positions p ON p.id=x.position_id
             LEFT JOIN hr_grades g ON g.id=x.grade_id
             LEFT JOIN hr_work_locations l ON l.id=x.location_id
             LEFT JOIN hr_work_schedules s ON s.id=x.schedule_id
             WHERE e.deleted_at IS NULL ORDER BY a.nama'
        ) ?: [];
    }

    public function listLookups(): array
    {
        return [
            'departments' => $this->connection->run('SELECT id, code, name, parent_id, active, deleted_at FROM hr_departments ORDER BY deleted_at IS NOT NULL, name') ?: [],
            'positions' => $this->connection->run('SELECT id, code, name, department_id, level_rank, active, deleted_at FROM hr_positions ORDER BY deleted_at IS NOT NULL, name') ?: [],
            'grades' => $this->connection->run('SELECT id, code, name, sort_order, active, deleted_at FROM hr_grades ORDER BY deleted_at IS NOT NULL, sort_order, name') ?: [],
            'locations' => $this->connection->run('SELECT id, code, name, address, latitude, longitude, geofence_radius_meter, timezone, active, deleted_at FROM hr_work_locations ORDER BY deleted_at IS NOT NULL, name') ?: [],
            'schedules' => $this->connection->run('SELECT id, code, name, start_time, end_time, break_minutes, tolerance_minutes, crosses_midnight, active, deleted_at FROM hr_work_schedules ORDER BY deleted_at IS NOT NULL, name') ?: [],
            'holidays' => $this->connection->run('SELECT id, holiday_date, name, location_id, is_collective_leave, active, deleted_at FROM hr_holidays ORDER BY deleted_at IS NOT NULL, holiday_date DESC') ?: [],
        ];
    }

    public function findEmployee(int $id): ?object
    {
        $rows = $this->connection->run(
            'SELECT e.id, e.idAnggota, e.employee_number, a.nama, a.email, a.nomorPekerja
             FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota
             WHERE e.id=? AND e.deleted_at IS NULL LIMIT 1',
            $id
        );
        return $this->first($rows);
    }

    public function assignmentHistory(int $employeeId): array
    {
        return $this->connection->run(
            'SELECT x.*, d.name department_name, p.name position_name, g.name grade_name,
                    l.name location_name, s.name schedule_name, a.nama supervisor_name
             FROM hr_employee_assignments x
             LEFT JOIN hr_departments d ON d.id=x.department_id
             LEFT JOIN hr_positions p ON p.id=x.position_id
             LEFT JOIN hr_grades g ON g.id=x.grade_id
             LEFT JOIN hr_work_locations l ON l.id=x.location_id
             LEFT JOIN hr_work_schedules s ON s.id=x.schedule_id
             LEFT JOIN hr_employees se ON se.id=x.supervisor_employee_id
             LEFT JOIN anggota a ON a.idAnggota=se.idAnggota
             WHERE x.employee_id=? ORDER BY x.effective_from DESC, x.id DESC',
            $employeeId
        ) ?: [];
    }

    private function first(mixed $rows): ?object
    {
        if (is_array($rows)) {
            $row = $rows[0] ?? null;
            return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
        }
        return null;
    }
}
