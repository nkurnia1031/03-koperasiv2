<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Repositories;

final class SalaryComponentChangeRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    /** @param array<string,mixed> $proposal */
    public function create(array $proposal): int
    {
        $this->connection->insert('hr_salary_component_changes', $proposal);

        return (int) $this->connection->lastInsertId();
    }

    public function byIdempotencyKey(string $key): ?object
    {
        return $this->first($this->connection->run(
            'SELECT * FROM hr_salary_component_changes WHERE idempotency_key=? LIMIT 1',
            $key
        ));
    }

    public function proposal(int $id, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_salary_component_changes WHERE id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $id));
    }

    public function hasPendingComponentCode(string $code, ?int $excludeId = null): bool
    {
        $sql = "SELECT id FROM hr_salary_component_changes WHERE component_code=? AND proposal_type IN ('catalog_create','catalog_update') AND status IN ('draft','submitted')";
        $params = [$code];
        if ($excludeId !== null) {
            $sql .= ' AND id<>?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        return $this->first($this->connection->run($sql, ...$params)) !== null;
    }

    public function hasPendingComponent(int $componentId): bool
    {
        return $this->first($this->connection->run(
            "SELECT id FROM hr_salary_component_changes
             WHERE component_id=? AND proposal_type LIKE 'catalog_%' AND status IN ('draft','submitted')
             LIMIT 1",
            $componentId
        )) !== null;
    }

    /** @return list<array{proposal_id:int,component_id:?int,component_code:string,proposal_type:string,status:string,requested_by:int}> */
    public function pendingCatalogChanges(): array
    {
        $rows = $this->connection->run(
            "SELECT id, component_id, component_code, proposal_type, status, requested_by FROM hr_salary_component_changes
             WHERE proposal_type LIKE 'catalog_%' AND status IN ('draft','submitted')
             ORDER BY id DESC"
        );
        $pending = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row)) {
                $row = (object) $row;
            }
            if (!is_object($row)) {
                continue;
            }
            $pending[] = [
                'proposal_id' => (int) ($row->id ?? 0),
                'component_id' => isset($row->component_id) ? (int) $row->component_id : null,
                'component_code' => (string) ($row->component_code ?? ''),
                'proposal_type' => (string) ($row->proposal_type ?? ''),
                'status' => (string) ($row->status ?? ''),
                'requested_by' => (int) ($row->requested_by ?? 0),
            ];
        }

        return $pending;
    }

    public function draftSystemActivationProposalId(int $componentId): ?int
    {
        $proposal = $this->first($this->connection->run(
            "SELECT id FROM hr_salary_component_changes
             WHERE component_id=? AND proposal_type='catalog_system_activate' AND status='draft'
             ORDER BY id DESC LIMIT 1",
            $componentId
        ));
        $proposalId = (int) ($proposal->id ?? 0);

        return $proposalId > 0 ? $proposalId : null;
    }

    public function catalogVersionForDate(int $componentId, string $date): ?object
    {
        return $this->first($this->connection->run(
            "SELECT * FROM hr_salary_component_changes
             WHERE component_id=? AND proposal_type='catalog_version' AND status='approved' AND effective_from<=?
             ORDER BY effective_from DESC, version_no DESC, id DESC LIMIT 1",
            $componentId,
            $date
        ));
    }

    public function nextCatalogVersion(int $componentId): int
    {
        $rows = $this->connection->run(
            "SELECT COALESCE(MAX(version_no),0)+1 AS next_version FROM hr_salary_component_changes
             WHERE component_id=? AND proposal_type='catalog_version'",
            $componentId
        );

        return (int) ($rows[0]->next_version ?? 1);
    }

    public function workflowRequest(int $proposalId): ?object
    {
        return $this->first($this->connection->run(
            "SELECT id, status FROM hr_approval_requests WHERE entity_type='payroll_component_change' AND entity_id=? ORDER BY id DESC LIMIT 1",
            $proposalId
        ));
    }

    public function markSubmitted(int $proposalId, int $workflowRequestId): void
    {
        $this->connection->update('hr_salary_component_changes', [
            'status' => 'submitted',
            'workflow_request_id' => $workflowRequestId,
        ], ['id' => $proposalId]);
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
