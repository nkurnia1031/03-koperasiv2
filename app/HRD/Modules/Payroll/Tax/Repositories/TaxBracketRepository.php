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
    public function all(bool $includeArchived = false, bool $includeNonApprovedVersions = false): array
    {
        $conditions = [];
        if (!$includeArchived) {
            $conditions[] = 'b.deleted_at IS NULL';
        }
        if (!$includeNonApprovedVersions) {
            $conditions[] = "v.status='approved'";
        }
        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);

        return $this->connection->run(
            'SELECT b.id, b.tax_rule_version_id, b.ptkp_status, b.gross_min, b.gross_max, b.rate_percent,
                    b.effective_from, b.effective_until, b.active, b.deleted_at,
                    b.created_by, b.updated_by, b.created_at, b.updated_at,
                    v.source_reference, v.source_version, v.status AS version_status,
                    v.approved_by, v.approved_at
             FROM hr_payroll_tax_brackets b
             JOIN hr_payroll_tax_rule_versions v ON v.id=b.tax_rule_version_id ' . $where . '
             ORDER BY v.effective_from DESC, b.ptkp_status, b.gross_min ASC, b.id ASC'
        ) ?: [];
    }

    public function find(int $id): ?object
    {
        return $this->first($this->connection->run(
            'SELECT b.id, b.tax_rule_version_id, b.ptkp_status, b.gross_min, b.gross_max, b.rate_percent,
                    b.effective_from, b.effective_until, b.active, b.deleted_at,
                    b.created_by, b.updated_by, b.created_at, b.updated_at,
                    v.status AS version_status
             FROM hr_payroll_tax_brackets b
             JOIN hr_payroll_tax_rule_versions v ON v.id=b.tax_rule_version_id
             WHERE b.id=? LIMIT 1',
            $id
        ));
    }

    public function effective(string $status, float $gross, string $date): ?object
    {
        return $this->first($this->connection->run(
            'SELECT b.id, b.tax_rule_version_id, b.ptkp_status, b.gross_min, b.gross_max, b.rate_percent,
                    b.effective_from, b.effective_until, v.effective_from AS version_effective_from,
                    v.source_reference, v.source_version, v.approved_by, v.approved_at
             FROM hr_payroll_tax_brackets b
             JOIN hr_payroll_tax_rule_versions v ON v.id=b.tax_rule_version_id
             WHERE b.tax_rule_version_id=(
                    SELECT v2.id FROM hr_payroll_tax_rule_versions v2
                    WHERE v2.status=\'approved\' AND v2.approved_effective_date<=?
                    ORDER BY v2.approved_effective_date DESC LIMIT 1
               )
               AND v.status=\'approved\' AND b.ptkp_status=? AND b.active=1 AND b.deleted_at IS NULL
               AND b.effective_from<=?
               AND (b.effective_until IS NULL OR b.effective_until>=?)
               AND b.gross_min<=?
               AND (b.gross_max IS NULL OR b.gross_max>=?)
             ORDER BY b.gross_min DESC, b.id DESC LIMIT 2',
            $date,
            $status,
            $date,
            $date,
            $gross,
            $gross
        ));
    }

    public function approvedVersionForDate(string $date): ?object
    {
        return $this->first($this->connection->run(
            "SELECT id AS tax_rule_version_id, source_reference, source_version,
                    approved_by, approved_at, effective_from AS version_effective_from
             FROM hr_payroll_tax_rule_versions
             WHERE status='approved' AND approved_effective_date<=?
             ORDER BY approved_effective_date DESC, id DESC LIMIT 1",
            $date
        ));
    }

    public function overlapping(
        string $status,
        string $grossMin,
        ?string $grossMax,
        string $from,
        ?string $until,
        ?int $excludeId = null,
        ?int $versionId = null
    ): ?object {
        $sql = 'SELECT id FROM hr_payroll_tax_brackets
                WHERE ptkp_status=? AND active=1 AND deleted_at IS NULL';
        $params = [$status];
        if ($versionId !== null) {
            $sql .= ' AND tax_rule_version_id=?';
            $params[] = $versionId;
        }
        $sql .= '
                  AND effective_from<=COALESCE(?, "9999-12-31")
                  AND COALESCE(effective_until, "9999-12-31")>=?
                  AND gross_min<=COALESCE(?, 999999999999.99)
                  AND COALESCE(gross_max, 999999999999.99)>=?
                LIMIT 1';
        $params = array_merge($params, [$until, $from, $grossMax, $grossMin]);
        if ($excludeId !== null) {
            $sql = str_replace('LIMIT 1', 'AND id<>? LIMIT 1', $sql);
            $params[] = $excludeId;
        }

        return $this->first($this->connection->run($sql, ...$params));
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        if (is_array($rows) && count($rows) > 1) {
            throw new \app\HRD\Contracts\HrConflictException('Acuan pajak TER bertumpang tindih pada versi yang dipilih.');
        }

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
