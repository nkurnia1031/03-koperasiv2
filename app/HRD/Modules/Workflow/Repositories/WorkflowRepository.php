<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workflow\Repositories;

final class WorkflowRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    public function definition(string $entityType, string $date): ?object
    {
        $rows = $this->connection->run(
            'SELECT d.id definition_id, d.code definition_code, d.entity_type, d.version,
                    s.id step_id, s.sequence_no, s.approver_role_code, s.action_label, s.required, s.sla_hours
             FROM hr_workflow_definitions d JOIN hr_workflow_steps s ON s.definition_id=d.id
             WHERE d.entity_type=? AND d.active=1 AND d.effective_from<=?
               AND (d.effective_until IS NULL OR d.effective_until>=?)
             ORDER BY d.version DESC, s.sequence_no ASC',
            $entityType,
            $date,
            $date
        );
        return $this->first($rows);
    }

    public function steps(int $definitionId): array
    {
        return $this->connection->run('SELECT * FROM hr_workflow_steps WHERE definition_id=? ORDER BY sequence_no', $definitionId) ?: [];
    }

    public function request(int $requestId, bool $lock = false): ?object
    {
        $sql = 'SELECT r.*, d.code definition_code, d.entity_type definition_entity,
                       s.id step_id, s.sequence_no, s.approver_role_code, s.action_label
                FROM hr_approval_requests r JOIN hr_workflow_definitions d ON d.id=r.definition_id
                LEFT JOIN hr_workflow_steps s ON s.definition_id=r.definition_id AND s.sequence_no=r.current_sequence
                WHERE r.id=? LIMIT 1';
        if ($lock) $sql .= ' FOR UPDATE';
        return $this->first($this->connection->run($sql, $requestId));
    }

    public function pendingRequest(string $entityType, int $entityId): ?object
    {
        return $this->first($this->connection->run(
            "SELECT id, status FROM hr_approval_requests WHERE entity_type=? AND entity_id=? AND status IN ('submitted','in_progress') ORDER BY id DESC LIMIT 1",
            $entityType,
            $entityId
        ));
    }

    public function decisions(int $requestId): array
    {
        return $this->connection->run(
            'SELECT d.*, a.nama actor_name, s.sequence_no, s.approver_role_code, s.action_label
             FROM hr_approval_decisions d LEFT JOIN anggota a ON a.idAnggota=d.actor_id
             JOIN hr_workflow_steps s ON s.id=d.step_id WHERE d.request_id=? ORDER BY d.decided_at, d.id',
            $requestId
        ) ?: [];
    }

    /** @return list<string> */
    public static function parseRoles(string $roleSpec): array
    {
        $parts = array_map('trim', explode(',', $roleSpec));
        return array_values(array_unique(array_filter($parts, static fn (string $code): bool => $code !== '')));
    }

    /** @param list<string> $actorRoles */
    public static function matchesAnyRole(string $roleSpec, array $actorRoles): bool
    {
        $stepRoles = self::parseRoles($roleSpec);
        if ($stepRoles === [] || $actorRoles === []) {
            return false;
        }
        return array_intersect($stepRoles, $actorRoles) !== [];
    }

    public function inbox(int $actorId, array $roles, int $limit = 100): array
    {
        if ($roles === []) return [];
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $limit = max(1, min($limit, 200));
        $rows = $this->connection->run(
            "SELECT r.id, r.entity_type, r.entity_id, r.status, r.current_sequence, r.submitted_at,
                    r.requester_id, a.nama requester_name, s.action_label, s.approver_role_code,
                    d.code definition_code
             FROM hr_approval_requests r JOIN hr_workflow_definitions d ON d.id=r.definition_id
             JOIN hr_workflow_steps s ON s.definition_id=r.definition_id AND s.sequence_no=r.current_sequence
             LEFT JOIN anggota a ON a.idAnggota=r.requester_id
             WHERE r.status IN ('submitted','in_progress')
               AND (s.approver_role_code IN ({$placeholders}) OR s.approver_role_code LIKE '%,%')
             ORDER BY r.submitted_at ASC LIMIT {$limit}",
            ...$roles
        ) ?: [];

        return array_values(array_filter($rows, static function (mixed $row) use ($roles): bool {
            $roleSpec = is_object($row) ? ($row->approver_role_code ?? null) : ($row['approver_role_code'] ?? null);
            if ($roleSpec === null || $roleSpec === '') {
                return true;
            }
            return self::matchesAnyRole((string) $roleSpec, $roles);
        }));
    }

    public function inboxForSuperAdmin(int $limit = 100): array
    {
        $limit = max(1, min($limit, 200));
        return $this->connection->run(
            "SELECT r.id, r.entity_type, r.entity_id, r.status, r.current_sequence, r.submitted_at,
                    r.requester_id, a.nama requester_name, s.action_label, s.approver_role_code,
                    d.code definition_code
             FROM hr_approval_requests r JOIN hr_workflow_definitions d ON d.id=r.definition_id
             JOIN hr_workflow_steps s ON s.definition_id=r.definition_id AND s.sequence_no=r.current_sequence
             LEFT JOIN anggota a ON a.idAnggota=r.requester_id
             WHERE r.status IN ('submitted','in_progress')
             ORDER BY r.submitted_at ASC LIMIT {$limit}"
        ) ?: [];
    }

    public function notifications(int $recipientId, bool $unreadOnly = false, int $limit = 50): array
    {
        $limit = max(1, min($limit, 100));
        $where = $unreadOnly ? ' AND read_at IS NULL' : '';
        return $this->connection->run("SELECT * FROM hr_notifications WHERE recipient_id=?{$where} ORDER BY created_at DESC, id DESC LIMIT {$limit}", $recipientId) ?: [];
    }

    public function notification(int $id, int $recipientId): ?object
    {
        return $this->first($this->connection->run('SELECT * FROM hr_notifications WHERE id=? AND recipient_id=? LIMIT 1', $id, $recipientId));
    }

    public function accountIdsForRoles(array $roles): array
    {
        if ($roles === []) return [];
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $rows = $this->connection->run(
            "SELECT DISTINCT ar.idAnggota FROM hr_account_roles ar JOIN hr_roles r ON r.id=ar.role_id
             WHERE r.code IN ({$placeholders}) AND ar.effective_from<=CURRENT_DATE()
               AND (ar.effective_until IS NULL OR ar.effective_until>=CURRENT_DATE())",
            ...$roles
        );
        return array_values(array_unique(array_map(static fn ($row): int => (int) ($row->idAnggota ?? 0), $rows ?: [])));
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
