<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Assignment\Repositories;

final class SalaryAssignmentRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    public function employee(int $employeeId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT e.id, e.idAnggota, e.employee_number, e.employment_status, e.join_date,
                    a.nama, a.email, a.nomorPekerja, a.noAnggota
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota = e.idAnggota
             WHERE e.id = ? AND e.deleted_at IS NULL AND e.employment_status = ?
             LIMIT 1',
            $employeeId,
            'active'
        ));
    }

    /** @return list<object> */
    public function employees(string $query, int $limit, int $offset): array
    {
        $like = '%' . trim($query) . '%';
        return $this->connection->run(
            "SELECT e.id, e.employee_number, e.employment_status, a.nama, a.email, a.nomorPekerja
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota = e.idAnggota
             WHERE e.deleted_at IS NULL AND e.employment_status = ?
               AND (? = '' OR a.nama LIKE ? OR e.employee_number LIKE ? OR a.email LIKE ?)
             ORDER BY a.nama ASC, e.id ASC
             LIMIT {$limit} OFFSET {$offset}",
            'active',
            trim($query),
            $like,
            $like,
            $like
        ) ?: [];
    }

    public function employeeCount(string $query): int
    {
        $like = '%' . trim($query) . '%';
        $rows = $this->connection->run(
            "SELECT COUNT(*) total
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota = e.idAnggota
             WHERE e.deleted_at IS NULL AND e.employment_status = ?
               AND (? = '' OR a.nama LIKE ? OR e.employee_number LIKE ? OR a.email LIKE ?)",
            'active',
            trim($query),
            $like,
            $like,
            $like
        );

        return (int) ($rows[0]->total ?? 0);
    }

    /** @return list<object> */
    public function overviewEmployees(string $query, int $limit, int $offset): array
    {
        $like = '%' . trim($query) . '%';
        return $this->connection->run(
            "SELECT e.id, e.employee_number, e.employment_status, a.nama, a.nomorPekerja
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota = e.idAnggota
             WHERE e.deleted_at IS NULL AND e.employment_status = ?
               AND (? = '' OR a.nama LIKE ? OR e.employee_number LIKE ? OR a.nomorPekerja LIKE ?)
             ORDER BY a.nama ASC, e.id ASC
             LIMIT {$limit} OFFSET {$offset}",
            'active',
            trim($query),
            $like,
            $like,
            $like
        ) ?: [];
    }

    public function overviewEmployeeCount(string $query): int
    {
        $like = '%' . trim($query) . '%';
        $rows = $this->connection->run(
            "SELECT COUNT(*) total
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota = e.idAnggota
             WHERE e.deleted_at IS NULL AND e.employment_status = ?
               AND (? = '' OR a.nama LIKE ? OR e.employee_number LIKE ? OR a.nomorPekerja LIKE ?)",
            'active',
            trim($query),
            $like,
            $like,
            $like
        );

        return (int) ($rows[0]->total ?? 0);
    }

    /** @param list<int> $employeeIds @return list<object> */
    public function effectiveAssignmentsForEmployees(array $employeeIds, string $asOf): array
    {
        $employeeIds = array_values(array_unique(array_filter(array_map('intval', $employeeIds), static fn (int $id): bool => $id > 0)));
        if ($employeeIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
        return $this->connection->run(
            'SELECT ec.id, ec.employee_id, ec.component_id, ec.component_version_id, ec.proposal_id,
                    ec.created_by, ec.approved_by, ec.approved_at, ec.level_id, ec.amount,
                    ec.treatment, ec.effective_from, ec.effective_until, ec.status,
                    c.code component_code, c.name component_name, c.category, c.type,
                    c.include_in_gross_up, c.assignment_mode, c.calculation_basis,
                    c.is_system_default, c.formula_type, c.quantity_source_code, c.base_component_code,
                    l.level_code, l.level_name
             FROM hr_employee_compensations ec
             JOIN hr_salary_components c ON c.id = ec.component_id
             LEFT JOIN hr_salary_component_levels l ON l.id = ec.level_id
             WHERE ec.employee_id IN (' . $placeholders . ')
               AND ec.status = ? AND ec.effective_from <= ?
               AND COALESCE(ec.effective_until, ?) >= ?
             ORDER BY ec.employee_id ASC, c.name ASC, ec.id ASC',
            ...array_merge($employeeIds, ['active', $asOf, '9999-12-31', $asOf])
        ) ?: [];
    }

    /** @return list<object> */
    public function assignments(int $employeeId): array
    {
        return $this->connection->run(
            'SELECT ec.id, ec.employee_id, ec.component_id, ec.component_version_id, ec.proposal_id,
                    ec.created_by, ec.approved_by, ec.approved_at, ec.level_id, ec.amount,
                    ec.formula_key, ec.treatment, ec.effective_from, ec.effective_until,
                    ec.status, ec.idempotency_hash,
                    c.code component_code, c.name component_name, c.category, c.type, c.taxable, c.include_in_gross_up,
                    c.assignment_mode, c.calculation_basis, c.is_system_default,
                    c.formula_type, c.quantity_source_code, c.base_component_code,
                    l.level_code, l.level_name
             FROM hr_employee_compensations ec
             JOIN hr_salary_components c ON c.id = ec.component_id
             LEFT JOIN hr_salary_component_levels l ON l.id = ec.level_id
             WHERE ec.employee_id = ?
             ORDER BY ec.effective_from DESC, ec.id DESC',
            $employeeId
        ) ?: [];
    }

    public function assignment(int $id, int $employeeId, bool $lock = false): ?object
    {
        $sql = 'SELECT ec.id, ec.employee_id, ec.component_id, ec.component_version_id, ec.proposal_id,
                       ec.created_by, ec.approved_by, ec.approved_at, ec.level_id, ec.amount,
                       ec.formula_key, ec.treatment, ec.effective_from, ec.effective_until,
                       ec.status, ec.idempotency_key, ec.idempotency_hash,
                        c.code component_code, c.category, c.type, c.include_in_gross_up,
                        c.assignment_mode, c.calculation_basis, c.is_system_default,
                        c.formula_type, c.quantity_source_code, c.base_component_code
                FROM hr_employee_compensations ec
                JOIN hr_salary_components c ON c.id = ec.component_id
                WHERE ec.id = ? AND ec.employee_id = ? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $id, $employeeId));
    }

    public function byIdempotency(int $employeeId, string $key): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, idempotency_key, idempotency_hash, component_id, level_id,
                    amount, treatment, effective_from, effective_until, status
             FROM hr_employee_compensations
             WHERE employee_id = ? AND idempotency_key = ? LIMIT 1',
            $employeeId,
            $key
        ));
    }

    /** @return list<object> */
    public function overlappingComponentAssignments(
        int $employeeId,
        int $componentId,
        string $from,
        ?string $until,
        ?int $excludeId = null,
        bool $lock = false
    ): array {
        $end = $until ?? '9999-12-31';
        $sql = "SELECT id, employee_id, component_id, level_id, amount, treatment,
                       effective_from, effective_until, status
                FROM hr_employee_compensations
                WHERE employee_id=? AND component_id=? AND status='active'
                  AND effective_from<=? AND COALESCE(effective_until, ?)>=?";
        $params = [$employeeId, $componentId, $end, '9999-12-31', $from];
        if ($excludeId !== null) {
            $sql .= ' AND id<>?';
            $params[] = $excludeId;
        }
        $sql .= ' ORDER BY effective_from ASC, id ASC';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->connection->run($sql, ...$params) ?: [];
    }

    public function lockedPayrollPeriod(string $from, ?string $until): ?object
    {
        return $this->first($this->connection->run(
            "SELECT id, code, status, start_date, end_date
             FROM hr_payroll_periods
             WHERE status NOT IN ('draft', 'cancelled')
               AND start_date <= ?
               AND end_date >= ?
             ORDER BY start_date ASC, id ASC LIMIT 1",
            $until ?? '9999-12-31',
            $from
        ));
    }

    /** @return list<object> */
    public function frequentAmounts(): array
    {
        return $this->connection->run(
            "SELECT ec.component_id, c.code component_code, c.name component_name,
                    ec.amount, COUNT(*) usage_count
             FROM hr_employee_compensations ec
             JOIN hr_salary_components c ON c.id = ec.component_id
             WHERE ec.status IN ('active', 'cancelled')
               AND ec.amount >= 0 AND c.deleted_at IS NULL
             GROUP BY ec.component_id, c.code, c.name, ec.amount
             ORDER BY ec.component_id ASC, usage_count DESC, ec.amount ASC"
        ) ?: [];
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
