<?php

declare(strict_types=1);

namespace app\Access;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Support\TransactionManager;

final class AccountRoleService
{
    public function __construct(
        private readonly object $connection,
        private readonly ?TransactionManager $transactions = null,
        private readonly ?AccessAuditLogger $audit = null
    ) {
    }

    public function assign(
        int $actorId,
        int $targetId,
        string $roleCode,
        string $effectiveFrom,
        ?string $effectiveUntil = null,
        ?string $requiredWorkspace = null,
        string $managementPermission = 'access.assignment.manage'
    ): int
    {
        if ($managementPermission === 'coop.access.manage' && $requiredWorkspace !== 'cooperative') {
            throw new \app\HRD\Contracts\HrAuthorizationException('Permission pengelolaan Koperasi hanya berlaku pada workspace Koperasi.');
        }
        (new AccessPolicy($this->connection))->assertCanManage($actorId, $managementPermission);
        (new AccessPolicy($this->connection))->assertAssignmentAllowed($actorId, $targetId, $roleCode, $requiredWorkspace);
        if ($effectiveUntil !== null && $effectiveUntil < $effectiveFrom) {
            throw new HrConflictException('Tanggal akhir assignment tidak boleh sebelum tanggal mulai.');
        }
        $role = $this->first($this->connection->run('SELECT id, workspace FROM hr_roles WHERE code = ? AND is_active = 1 AND deleted_at IS NULL LIMIT 1', $roleCode));
        if ($role === null) {
            throw new HrConflictException('Role tidak ditemukan atau sudah diarsipkan.');
        }

        $runner = $this->transactions ?? new TransactionManager($this->connection);
        return (int) $runner->run(function () use ($actorId, $targetId, $roleCode, $effectiveFrom, $effectiveUntil, $role): int {
            $this->connection->run(
                'UPDATE hr_account_roles SET effective_until = ?
                 WHERE idAnggota = ? AND role_id = ? AND effective_until IS NULL AND effective_from <= ? ',
                date('Y-m-d', strtotime($effectiveFrom . ' -1 day')),
                $targetId,
                (int) $role->id,
                $effectiveFrom
            );
            $this->connection->insert('hr_account_roles', [
                'idAnggota' => $targetId,
                'role_id' => (int) $role->id,
                'effective_from' => $effectiveFrom,
                'effective_until' => $effectiveUntil,
                'assigned_by' => $actorId,
            ]);
            $row = $this->connection->run('SELECT id FROM hr_account_roles WHERE idAnggota = ? AND role_id = ? ORDER BY id DESC LIMIT 1', $targetId, (int) $role->id);
            $id = (int) (($row[0]->id ?? $row[0]['id'] ?? 0));
            $this->audit?->record($actorId, (string) $role->workspace, 'assignment.created', 'account_role', $id, null, ['account_id' => $targetId, 'role' => $roleCode, 'effective_from' => $effectiveFrom, 'effective_until' => $effectiveUntil]);
            return $id;
        });
    }

    public function revoke(
        int $actorId,
        int $assignmentId,
        ?string $requiredWorkspace = null,
        string $managementPermission = 'access.assignment.manage'
    ): void
    {
        if ($managementPermission === 'coop.access.manage' && $requiredWorkspace !== 'cooperative') {
            throw new \app\HRD\Contracts\HrAuthorizationException('Permission pengelolaan Koperasi hanya berlaku pada workspace Koperasi.');
        }
        (new AccessPolicy($this->connection))->assertCanManage($actorId, $managementPermission);
        $assignment = $this->first($this->connection->run(
            'SELECT ar.id, ar.idAnggota, ar.effective_from, ar.effective_until, r.code, r.workspace
             FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id WHERE ar.id = ? LIMIT 1',
            $assignmentId
        ));
        if ($assignment === null) {
            throw new HrConflictException('Assignment tidak ditemukan.');
        }
        if ($requiredWorkspace !== null && (string) ($assignment->workspace ?? '') !== $requiredWorkspace) {
            throw new \app\HRD\Contracts\HrAuthorizationException('Assignment di luar workspace Koperasi tidak dapat dicabut dari konteks ini.');
        }

        $today = date('Y-m-d');
        $isCooperativeAssignment = (string) ($assignment->workspace ?? '') === 'cooperative';
        $effectiveFrom = (string) ($assignment->effective_from ?? '');
        $currentEffectiveUntil = $assignment->effective_until === null
            ? null
            : (string) $assignment->effective_until;
        $revocationAudit = $isCooperativeAssignment
            ? $this->connection->run(
                "SELECT 1 FROM access_audit_logs
                 WHERE target_type = 'account_role' AND target_id = ? AND action = 'assignment.revoked'
                 LIMIT 1",
                (string) $assignmentId
            )
            : [];
        $alreadyEnded = $effectiveFrom <= $today
            && $currentEffectiveUntil !== null
            && $currentEffectiveUntil < $today;
        if ($isCooperativeAssignment && (!empty($revocationAudit) || $alreadyEnded)) {
            throw new HrConflictException('Assignment sudah tidak aktif.');
        }

        (new AccessPolicy($this->connection))->assertAssignmentRevocable($assignmentId, $actorId, $requiredWorkspace);

        if ($isCooperativeAssignment) {
            // Date-only Koperasi assignments remain active through effective_until.
            // End active assignments yesterday so revoke takes effect immediately;
            // cancel future assignments the day before they would start.
            $effectiveUntil = $effectiveFrom > $today
                ? date('Y-m-d', strtotime($effectiveFrom . ' -1 day'))
                : date('Y-m-d', strtotime('yesterday'));
        } else {
            // Keep the existing HRIS/global period semantics outside this scope.
            $effectiveUntil = $today;
        }
        $this->connection->update('hr_account_roles', ['effective_until' => $effectiveUntil], ['id' => $assignmentId]);
        $this->audit?->record($actorId, (string) $assignment->workspace, 'assignment.revoked', 'account_role', $assignmentId, ['account_id' => (int) $assignment->idAnggota, 'role' => $assignment->code], ['effective_until' => $effectiveUntil]);
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        if (is_array($row)) return (object) $row;
        return is_object($row) ? $row : null;
    }
}
