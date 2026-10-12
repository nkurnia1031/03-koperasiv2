<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Repositories;

final class SalaryComponentRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    /** @return list<object> */
    public function components(bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : 'WHERE c.deleted_at IS NULL';
        $systemDefault = $this->systemDefaultExpression();

        return $this->connection->run(
            "SELECT c.id, c.code, c.name, c.type, c.taxable, c.include_in_gross_up, c.is_fixed, c.default_amount,
                    c.category, c.assignment_mode, c.calculation_basis, c.formula_type, c.quantity_source_code,
                    c.base_component_code, c.active, {$systemDefault} is_system_default, c.deleted_at,
                    (SELECT COUNT(*) FROM hr_salary_component_levels l
                     WHERE l.component_id = c.id AND l.deleted_at IS NULL) level_count
             FROM hr_salary_components c
             {$where}
             ORDER BY c.deleted_at IS NOT NULL, c.category, c.name, c.id"
        ) ?: [];
    }

    /** @return list<object> */
    public function levels(?int $componentId = null, bool $includeArchived = false): array
    {
        $conditions = $includeArchived ? ['1=1'] : ['l.deleted_at IS NULL'];
        $params = [];
        if ($componentId !== null) {
            $conditions[] = 'l.component_id = ?';
            $params[] = $componentId;
        }

        return $this->connection->run(
            'SELECT l.id, l.component_id, c.code component_code, c.name component_name,
                    l.level_code, l.level_name, l.amount, l.effective_from, l.effective_until,
                    l.sort_order, l.active, l.deleted_at
             FROM hr_salary_component_levels l
             JOIN hr_salary_components c ON c.id = l.component_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY c.category, c.name, l.sort_order, l.level_code, l.effective_from DESC',
            ...$params
        ) ?: [];
    }

    public function component(int $id): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, code, name, type, taxable, include_in_gross_up, is_fixed, default_amount, category, assignment_mode, calculation_basis, formula_type, quantity_source_code, base_component_code, active, ' . $this->systemDefaultExpression() . ' is_system_default, deleted_at
             FROM hr_salary_components c WHERE c.id = ? LIMIT 1',
            $id
        ));
    }

    public function componentByCode(string $code, ?int $excludeId = null): ?object
    {
        $sql = 'SELECT id, code, name, type, taxable, include_in_gross_up, is_fixed, default_amount, category,
                       assignment_mode, calculation_basis, formula_type, quantity_source_code, base_component_code,
                       active, deleted_at, ' . $this->systemDefaultExpression() . ' is_system_default
                FROM hr_salary_components c WHERE c.code = ?';
        $params = [$code];
        if ($excludeId !== null) {
            $sql .= ' AND c.id <> ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        return $this->first($this->connection->run($sql, ...$params));
    }

    public function level(int $id): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, component_id, level_code, level_name, amount, effective_from, effective_until, sort_order, active, deleted_at
             FROM hr_salary_component_levels WHERE id = ? LIMIT 1',
            $id
        ));
    }

    public function overlappingLevel(int $componentId, string $levelCode, string $from, ?string $until, ?int $excludeId = null): ?object
    {
        $end = $until ?? '9999-12-31';
        $sql = 'SELECT id, level_code, effective_from, effective_until
                FROM hr_salary_component_levels
                WHERE component_id = ? AND level_code = ? AND active = 1 AND deleted_at IS NULL
                  AND effective_from <= ? AND COALESCE(effective_until, ?) >= ?';
        $params = [$componentId, $levelCode, $end, '9999-12-31', $from];
        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        return $this->first($this->connection->run($sql, ...$params));
    }

    /** @return array{compensations:int,payroll_details:int} */
    public function usage(int $componentId): array
    {
        $rows = $this->connection->run(
            'SELECT
                (SELECT COUNT(*) FROM hr_employee_compensations WHERE component_id = ?) compensations,
                (SELECT COUNT(*) FROM hr_payroll_details WHERE component_id = ?) payroll_details',
            $componentId,
            $componentId
        );
        $row = $rows[0] ?? null;

        return [
            'compensations' => (int) ($row->compensations ?? 0),
            'payroll_details' => (int) ($row->payroll_details ?? 0),
        ];
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }

    private function systemDefaultExpression(): string
    {
        $rows = $this->connection->run(
            "SELECT COUNT(*) AS total FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='hr_salary_components' AND column_name='is_system_default'"
        );
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        $exists = (int) (is_object($row) ? ($row->total ?? 0) : (is_array($row) ? ($row['total'] ?? 0) : 0)) > 0;
        return $exists ? 'c.is_system_default' : '0';
    }
}
