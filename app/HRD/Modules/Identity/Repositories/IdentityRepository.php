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

    /** @return list<object> */
    public function listEmployees(bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : ' WHERE e.deleted_at IS NULL';
        return $this->connection->run(
            'SELECT e.id, e.idAnggota, e.employee_number, e.employment_status, e.join_date, e.end_date, a.nama, a.email, a.noAnggota
             FROM hr_employees e JOIN anggota a ON a.idAnggota = e.idAnggota' . $where . ' ORDER BY a.nama ASC'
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
}
