<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Tax\Repositories;

use app\HRD\Modules\Payroll\Tax\Contracts\TaxBracketProvider;

final class TaxBracketRepository implements TaxBracketProvider
{
    public function __construct(private readonly object $connection)
    {
    }

    /** @return list<object> */
    public function all(bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : 'WHERE deleted_at IS NULL';

        return $this->connection->run(
            'SELECT id, ptkp_status, gross_min, gross_max, rate_percent,
                    effective_from, effective_until, active, deleted_at,
                    created_by, updated_by, created_at, updated_at
             FROM hr_payroll_tax_brackets ' . $where . '
             ORDER BY ptkp_status, effective_from DESC, gross_min ASC, id ASC'
        ) ?: [];
    }

    public function find(int $id): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, ptkp_status, gross_min, gross_max, rate_percent,
                    effective_from, effective_until, active, deleted_at,
                    created_by, updated_by, created_at, updated_at
             FROM hr_payroll_tax_brackets WHERE id=? LIMIT 1',
            $id
        ));
    }

    public function effective(string $status, float $gross, string $date): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, ptkp_status, gross_min, gross_max, rate_percent,
                    effective_from, effective_until, active
             FROM hr_payroll_tax_brackets
             WHERE ptkp_status=? AND active=1 AND deleted_at IS NULL
               AND effective_from<=?
               AND (effective_until IS NULL OR effective_until>=?)
               AND gross_min<=?
               AND (gross_max IS NULL OR gross_max>=?)
             ORDER BY effective_from DESC, gross_min DESC, id DESC LIMIT 1',
            $status,
            $date,
            $date,
            $gross,
            $gross
        ));
    }

    public function overlapping(
        string $status,
        string $grossMin,
        ?string $grossMax,
        string $from,
        ?string $until,
        ?int $excludeId = null
    ): ?object {
        $sql = 'SELECT id FROM hr_payroll_tax_brackets
                WHERE ptkp_status=? AND active=1 AND deleted_at IS NULL
                  AND effective_from<=COALESCE(?, "9999-12-31")
                  AND COALESCE(effective_until, "9999-12-31")>=?
                  AND gross_min<=COALESCE(?, 999999999999.99)
                  AND COALESCE(gross_max, 999999999999.99)>=?
                LIMIT 1';
        $params = [$status, $until, $from, $grossMax, $grossMin];
        if ($excludeId !== null) {
            $sql = str_replace('LIMIT 1', 'AND id<>? LIMIT 1', $sql);
            $params[] = $excludeId;
        }

        return $this->first($this->connection->run($sql, ...$params));
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
