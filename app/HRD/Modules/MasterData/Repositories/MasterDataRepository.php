<?php

declare(strict_types=1);

namespace app\HRD\Modules\MasterData\Repositories;

final class MasterDataRepository
{
    public function __construct(private readonly object $connection) {}

    public function listEmployees(): array
    {
        return $this->connection->run('SELECT e.id, e.employee_number, a.nama, a.email, a.noAnggota FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota WHERE e.deleted_at IS NULL ORDER BY a.nama') ?: [];
    }

    public function listLookups(): array
    {
        return [
            'departments' => $this->connection->run('SELECT id, code, name, parent_id FROM hr_departments WHERE deleted_at IS NULL AND active=1 ORDER BY name') ?: [],
            'positions' => $this->connection->run('SELECT id, code, name, department_id, level_rank FROM hr_positions WHERE deleted_at IS NULL AND active=1 ORDER BY name') ?: [],
            'grades' => $this->connection->run('SELECT id, code, name, sort_order FROM hr_grades WHERE deleted_at IS NULL AND active=1 ORDER BY sort_order, name') ?: [],
            'locations' => $this->connection->run('SELECT id, code, name, timezone FROM hr_work_locations WHERE deleted_at IS NULL AND active=1 ORDER BY name') ?: [],
            'schedules' => $this->connection->run('SELECT id, code, name, start_time, end_time, crosses_midnight FROM hr_work_schedules WHERE deleted_at IS NULL AND active=1 ORDER BY name') ?: [],
        ];
    }

    public function hasDepartment(int $id): bool { return !empty($this->connection->run('SELECT id FROM hr_departments WHERE id=? AND deleted_at IS NULL LIMIT 1', $id)); }
}
