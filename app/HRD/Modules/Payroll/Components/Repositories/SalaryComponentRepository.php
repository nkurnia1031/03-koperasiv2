<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Repositories;

final class SalaryComponentRepository
{
    private const ARCHIVE_HISTORY_EVENTS = [
        'hr.payroll.component.archive_cleanup' => ['label' => 'Komponen', 'reference_type' => 'Komponen'],
        'hr.payroll.component.archived' => ['label' => 'Komponen', 'reference_type' => 'Komponen'],
        'hr.payroll.component_level.archive_cleanup' => ['label' => 'Level komponen', 'reference_type' => 'Level'],
        'hr.payroll.component.level.archived' => ['label' => 'Level komponen', 'reference_type' => 'Level'],
        'hr.payroll.compensation.archive_cleanup' => ['label' => 'Penugasan', 'reference_type' => 'Penugasan'],
        'hr.payroll.compensation.archived' => ['label' => 'Penugasan', 'reference_type' => 'Penugasan'],
        'hr.payroll.component.global_status.changed' => ['label' => 'Status global', 'reference_type' => 'Status'],
        'hr.payroll.component_change.cancelled_cleanup' => ['label' => 'Pengajuan komponen', 'reference_type' => 'Pengajuan'],
        'hr.payroll.component_approval.cancelled_cleanup' => ['label' => 'Approval komponen', 'reference_type' => 'Approval'],
    ];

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

    /** @return list<array{event_type:string,reference:string,before_status:string,after_status:string,actor:string,recorded_at:string,source:string}> */
    public function archiveHistory(int $limit = 25, int $offset = 0): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $events = "'" . implode("','", array_keys(self::ARCHIVE_HISTORY_EVENTS)) . "'";
        $rows = $this->connection->run(<<<SQL
SELECT actor_id, event_name, aggregate_type, aggregate_id, before_payload, after_payload, created_at
FROM hr_audit_logs
WHERE event_name IN ({$events})
ORDER BY id DESC
LIMIT {$limit} OFFSET {$offset}
SQL) ?: [];

        $statusLabels = [
            'active' => 'Aktif',
            'inactive' => 'Nonaktif',
            'archived' => 'Diarsipkan',
            'cancelled' => 'Dibatalkan',
            'draft' => 'Draf',
            'submitted' => 'Diajukan',
            'in_progress' => 'Diproses',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'returned' => 'Dikembalikan',
        ];

        return array_values(array_map(static function (mixed $row) use ($statusLabels): array {
            $value = static fn (string $key): mixed => is_object($row)
                ? ($row->{$key} ?? null)
                : (is_array($row) ? ($row[$key] ?? null) : null);
            $decode = static function (mixed $json): array {
                if (is_array($json)) {
                    return $json;
                }
                if (!is_string($json) || $json === '') {
                    return [];
                }
                $decoded = json_decode($json, true);

                return is_array($decoded) ? $decoded : [];
            };
            $before = $decode($value('before_payload'));
            $after = $decode($value('after_payload'));
            $eventName = (string) ($value('event_name') ?? '');
            $eventDefinition = self::ARCHIVE_HISTORY_EVENTS[$eventName] ?? null;
            $componentCode = trim((string) ($after['component_code'] ?? $before['component_code'] ?? $after['code'] ?? $before['code'] ?? ''));
            $componentName = trim((string) ($after['component_name'] ?? $before['component_name'] ?? $after['name'] ?? $before['name'] ?? ''));
            $employeeId = (int) ($after['employee_id'] ?? $before['employee_id'] ?? 0);
            $aggregateId = (int) ($value('aggregate_id') ?? 0);
            $referenceParts = [];

            if (in_array($eventName, ['hr.payroll.compensation.archive_cleanup', 'hr.payroll.compensation.archived'], true) && $employeeId > 0) {
                $referenceParts[] = 'Karyawan #' . $employeeId;
            }
            if ($eventName === 'hr.payroll.component_level.archive_cleanup') {
                $levelName = trim((string) ($after['level_name'] ?? $before['level_name'] ?? ''));
                $levelReference = 'Level ' . ($levelName !== '' ? $levelName : 'komponen');
                if ($componentCode !== '') {
                    $levelReference .= ' (' . $componentCode . ')';
                }
                $referenceParts[] = $levelReference;
            } else {
                $componentReference = $componentName;
                if ($componentCode !== '') {
                    $componentReference = $componentReference !== ''
                        ? $componentReference . ' (' . $componentCode . ')'
                        : $componentCode;
                }
                if ($componentReference !== '') {
                    $referenceParts[] = $componentReference;
                }
            }
            if ($aggregateId > 0) {
                $recordType = $eventDefinition['reference_type'] ?? 'Riwayat';
                $referenceParts[] = $recordType . ' #' . $aggregateId;
            }

            $beforeStatus = $before['status'] ?? null;
            if ($beforeStatus === null && array_key_exists('active', $before)) {
                $beforeStatus = (int) $before['active'] === 1 ? 'active' : 'inactive';
            }
            $afterStatus = $after['status'] ?? null;
            if ($afterStatus === null && array_key_exists('active', $after)) {
                $afterStatus = (int) $after['active'] === 1 ? 'active' : 'inactive';
            }
            if ($afterStatus === null && array_key_exists('is_enabled', $after)) {
                $afterStatus = (int) $after['is_enabled'] === 1 ? 'active' : 'inactive';
            }
            $actorId = (int) ($value('actor_id') ?? 0);
            $migration = trim((string) ($after['migration'] ?? ''));

            return [
                'event_type' => $eventDefinition['label'] ?? 'Riwayat komponen',
                'reference' => implode(' · ', $referenceParts),
                'before_status' => $statusLabels[(string) $beforeStatus] ?? (string) ($beforeStatus ?? '—'),
                'after_status' => $statusLabels[(string) $afterStatus] ?? (string) ($afterStatus ?? '—'),
                'actor' => $actorId === 0 ? 'Sistem (migration)' : 'Pengguna #' . $actorId,
                'recorded_at' => (string) ($value('created_at') ?? ''),
                'source' => $migration !== '' ? 'Migration ' . $migration : 'Audit payroll',
            ];
        }, is_array($rows) ? $rows : []));
    }

    public function archiveHistoryCount(): int
    {
        $events = "'" . implode("','", array_keys(self::ARCHIVE_HISTORY_EVENTS)) . "'";
        $rows = $this->connection->run(<<<SQL
SELECT COUNT(*) total
FROM hr_audit_logs
WHERE event_name IN ({$events})
SQL) ?: [];
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        $value = is_object($row) ? ($row->total ?? 0) : (is_array($row) ? ($row['total'] ?? 0) : 0);

        return max(0, (int) $value);
    }

    /** @return array<string,array{component_id:int,is_enabled:bool,effective_from:string,actor_id:int,created_at:string}> */
    public function globalStatuses(string $asOf): array
    {
        $rows = $this->connection->run(
            "SELECT s.component_id, c.code, s.is_enabled, s.effective_from, s.actor_id, s.created_at
             FROM hr_salary_component_global_statuses s
             JOIN hr_salary_components c ON c.id = s.component_id
             WHERE c.code IN ('base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate')
               AND s.effective_from <= ?
               AND s.id = (
                   SELECT latest.id FROM hr_salary_component_global_statuses latest
                   WHERE latest.component_id = s.component_id AND latest.effective_from <= ?
                   ORDER BY latest.effective_from DESC, latest.id DESC LIMIT 1
               )
             ORDER BY c.code",
            $asOf,
            $asOf
        ) ?: [];
        $statuses = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? (object) $row : $row;
            if (!is_object($row)) {
                continue;
            }
            $statuses[(string) $row->code] = [
                'component_id' => (int) $row->component_id,
                'is_enabled' => (int) $row->is_enabled === 1,
                'effective_from' => (string) $row->effective_from,
                'actor_id' => (int) $row->actor_id,
                'created_at' => (string) $row->created_at,
            ];
        }

        return $statuses;
    }

    public function globalStatusForDate(int $componentId, string $asOf): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id, component_id, is_enabled, effective_from, actor_id, created_at
             FROM hr_salary_component_global_statuses
             WHERE component_id = ? AND effective_from <= ?
             ORDER BY effective_from DESC, id DESC LIMIT 1',
            $componentId,
            $asOf
        ));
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
        if (method_exists($this->connection, 'getDriver') && $this->connection->getDriver() === 'sqlite') {
            $columns = $this->connection->run('PRAGMA table_info(hr_salary_components)');
            foreach (is_array($columns) ? $columns : [] as $column) {
                if (is_object($column) && ($column->name ?? null) === 'is_system_default') {
                    return 'c.is_system_default';
                }
            }

            return '0';
        }

        $rows = $this->connection->run(
            "SELECT COUNT(*) AS total FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='hr_salary_components' AND column_name='is_system_default'"
        );
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        $exists = (int) (is_object($row) ? ($row->total ?? 0) : (is_array($row) ? ($row['total'] ?? 0) : 0)) > 0;
        return $exists ? 'c.is_system_default' : '0';
    }
}
