<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Repositories;

final class IdentityRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    public function findAccount(int $idAnggota): ?object
    {
        $rows = $this->connection->run('SELECT idAnggota, nama, nomorPekerja, noAnggota, level, email FROM anggota WHERE idAnggota = ? LIMIT 1', $idAnggota);
        return $this->first($rows);
    }

    public function findAccountByWorkerNumber(string $workerNumber, ?int $excludeAccountId = null): ?object
    {
        $sql = 'SELECT idAnggota FROM anggota WHERE nomorPekerja = ?';
        $parameters = [$workerNumber];
        if ($excludeAccountId !== null) {
            $sql .= ' AND idAnggota <> ?';
            $parameters[] = $excludeAccountId;
        }
        return $this->first($this->connection->run($sql . ' LIMIT 1', ...$parameters));
    }

    public function findAccountByEmail(string $email): ?object
    {
        return $this->first($this->connection->run(
            'SELECT idAnggota FROM anggota WHERE LOWER(email) = LOWER(?) LIMIT 1',
            $email
        ));
    }

    public function findEmployee(int $idAnggota): ?object
    {
        $rows = $this->connection->run('SELECT * FROM hr_employees WHERE idAnggota = ? AND deleted_at IS NULL LIMIT 1', $idAnggota);
        return $this->first($rows);
    }

    public function findEmployeeByNumber(string $employeeNumber): ?object
    {
        $rows = $this->connection->run('SELECT * FROM hr_employees WHERE employee_number = ? LIMIT 1', $employeeNumber);
        return $this->first($rows);
    }

    public function findEmployeeById(int $employeeId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT e.*, a.nama, a.email, a.nomorPekerja, a.noAnggota, a.level, a.noKTP, a.noTelepon, a.npwp, a.tempatLahir birth_place, a.tanggalLahir birth_date, a.foto,
                    ' . $this->loginStatusExpression() . ' login_status,
                    x.department_id, x.position_id, x.grade_id, x.location_id, x.schedule_id,
                    d.name department_name, p.name position_name, g.name grade_name,
                    l.name location_name, s.name schedule_name
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota = e.idAnggota
             LEFT JOIN hr_employee_assignments x ON x.id = (
                SELECT ax.id FROM hr_employee_assignments ax WHERE ax.employee_id = e.id
                AND ax.effective_from <= CURRENT_DATE
                AND (ax.effective_until IS NULL OR ax.effective_until >= CURRENT_DATE)
                ORDER BY ax.effective_from DESC, ax.id DESC LIMIT 1
             )
             LEFT JOIN hr_departments d ON d.id = x.department_id
             LEFT JOIN hr_positions p ON p.id = x.position_id
             LEFT JOIN hr_grades g ON g.id = x.grade_id
             LEFT JOIN hr_work_locations l ON l.id = x.location_id
             LEFT JOIN hr_work_schedules s ON s.id = x.schedule_id
             WHERE e.id = ? AND e.deleted_at IS NULL LIMIT 1',
            $employeeId
        ));
    }

    /** @return list<object> */
    public function listEmployees(bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : ' WHERE e.deleted_at IS NULL';
        return $this->connection->run(
            'SELECT e.id, e.idAnggota, e.employee_number, e.employment_type, e.employment_status, e.ptkp_status, e.join_date, e.end_date,
                    a.nama, a.email, a.nomorPekerja, a.noAnggota, a.noTelepon, ' . $this->loginStatusExpression() . ' login_status,
                    d.name department_name, p.name position_name, g.name grade_name, s.name schedule_name
             FROM hr_employees e JOIN anggota a ON a.idAnggota = e.idAnggota
             LEFT JOIN hr_employee_assignments x ON x.id = (
                SELECT ax.id FROM hr_employee_assignments ax WHERE ax.employee_id = e.id
                AND ax.effective_from <= CURRENT_DATE
                AND (ax.effective_until IS NULL OR ax.effective_until >= CURRENT_DATE)
                ORDER BY ax.effective_from DESC, ax.id DESC LIMIT 1
             )
             LEFT JOIN hr_departments d ON d.id = x.department_id
             LEFT JOIN hr_positions p ON p.id = x.position_id
             LEFT JOIN hr_grades g ON g.id = x.grade_id
             LEFT JOIN hr_work_schedules s ON s.id = x.schedule_id' . $where . ' ORDER BY a.nama ASC'
        ) ?: [];
    }

    /** @return array<string, list<object>> */
    public function organizationLookups(): array
    {
        return [
            'departments' => $this->connection->run('SELECT id, name FROM hr_departments WHERE active=1 AND deleted_at IS NULL ORDER BY name') ?: [],
            'positions' => $this->connection->run('SELECT id, name, department_id FROM hr_positions WHERE active=1 AND deleted_at IS NULL ORDER BY name') ?: [],
            'grades' => $this->connection->run('SELECT id, name FROM hr_grades WHERE active=1 AND deleted_at IS NULL ORDER BY sort_order, name') ?: [],
            'locations' => $this->connection->run('SELECT id, name FROM hr_work_locations WHERE active=1 AND deleted_at IS NULL ORDER BY name') ?: [],
            'schedules' => $this->connection->run('SELECT id, name, start_time, end_time FROM hr_work_schedules WHERE active=1 AND deleted_at IS NULL ORDER BY name') ?: [],
        ];
    }

    /** @return list<object> */
    public function listAvailableAccounts(string $query = ''): array
    {
        $query = trim($query);
        $like = '%' . $query . '%';
        return $this->connection->run(
            'SELECT a.idAnggota, a.nama, a.nomorPekerja, a.noAnggota, a.email
             FROM anggota a LEFT JOIN hr_employees e ON e.idAnggota = a.idAnggota AND e.deleted_at IS NULL
             WHERE e.id IS NULL AND (? = \'\' OR a.nama LIKE ? OR a.nomorPekerja LIKE ? OR a.email LIKE ?)
             ORDER BY a.nama ASC LIMIT 50',
            $query,
            $like,
            $like,
            $like
        ) ?: [];
    }

    /** @return object|null */
    private function first(mixed $rows): ?object
    {
        if (is_array($rows)) {
            $row = $rows[0] ?? null;
            return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
        }
        if ($rows instanceof \Traversable) {
            foreach ($rows as $row) {
                return is_object($row) ? $row : (object) $row;
            }
        }
        return null;
    }

    private function loginStatusExpression(): string
    {
        if (method_exists($this->connection, 'getDriver') && $this->connection->getDriver() === 'sqlite') {
            $columns = $this->connection->run('PRAGMA table_info(anggota)');
            foreach (is_array($columns) ? $columns : [] as $column) {
                if (is_object($column) && ($column->name ?? null) === 'login_status') {
                    return 'a.login_status';
                }
            }

            return "'active'";
        }

        $rows = $this->connection->run(
            "SELECT COUNT(*) AS total FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='anggota' AND column_name='login_status'"
        );
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        $exists = (int) (is_object($row) ? ($row->total ?? 0) : (is_array($row) ? ($row['total'] ?? 0) : 0)) > 0;
        return $exists ? 'a.login_status' : "'active'";
    }
}
