<?php

declare(strict_types=1);

namespace app\Access;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;

final class AccessPolicy
{
    public function __construct(private readonly object $connection)
    {
    }

    public function assertCanManage(int $actorId, string $permission): void
    {
        (new AccessPermissionGate($this->connection))->assertAllowed($actorId, $permission);
    }

    public function assertRoleIsMutable(object $role): void
    {
        if ((int) ($role->is_system ?? 0) === 1) {
            throw new HrAuthorizationException('Role sistem tidak dapat diubah atau diarsipkan.');
        }
        if ((int) ($role->is_active ?? 1) !== 1 || ($role->deleted_at ?? null) !== null) {
            throw new HrConflictException('Role sudah tidak aktif.');
        }
    }

    public function assertAssignmentAllowed(int $actorId, int $targetId, string $roleCode): void
    {
        $role = $this->first($this->connection->run(
            'SELECT id, code, workspace, is_system, is_active, deleted_at FROM hr_roles WHERE code = ? LIMIT 1',
            $roleCode
        ));
        if ($role === null) {
            throw new HrConflictException('Role yang dipilih tidak tersedia.');
        }

        if ($actorId === $targetId) {
            $privileged = $this->connection->run(
                'SELECT 1 FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id
                 WHERE rp.role_id = ? AND p.is_active = 1
                   AND (p.code LIKE \'access.%.manage\' OR p.code IN (\'hrd.role.manage\', \'hrd.employee.manage\')) LIMIT 1',
                (int) $role->id
            );
            if (!empty($privileged) || (string) ($role->code ?? '') === 'super_admin') {
                throw new HrAuthorizationException('Anda tidak dapat menaikkan hak akses akun sendiri.');
            }
        }

        if (in_array((string) ($role->workspace ?? ''), ['hrd', 'global'], true)) {
            $account = $this->first($this->connection->run(
                'SELECT noAnggota FROM anggota WHERE idAnggota = ? LIMIT 1',
                $targetId
            ));
            if ($account !== null && trim((string) ($account->noAnggota ?? '')) !== '') {
                throw new HrAuthorizationException('Anggota koperasi tidak dapat diberi role karyawan HRIS.');
            }
        }
    }

    public function assertNotLastSuperAdmin(int $roleId): void
    {
        $role = $this->first($this->connection->run(
            'SELECT code, is_system FROM hr_roles WHERE id = ? LIMIT 1',
            $roleId
        ));
        if ($role !== null && (string) ($role->code ?? '') === 'super_admin') {
            $active = $this->connection->run(
                'SELECT COUNT(*) AS total FROM hr_account_roles ar
                 JOIN hr_roles r ON r.id = ar.role_id
                 WHERE r.code = \'super_admin\' AND r.is_active = 1 AND r.deleted_at IS NULL
                   AND ar.effective_from <= CURRENT_DATE()
                   AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())'
            );
            $total = (int) (($active[0]->total ?? $active[0]['total'] ?? 0));
            if ($total <= 1) {
                throw new HrAuthorizationException('Super Admin terakhir tidak dapat dihapus.');
            }
        }
    }

    public function assertAssignmentRevocable(int $assignmentId): void
    {
        $assignment = $this->first($this->connection->run(
            'SELECT ar.id, r.code FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id WHERE ar.id = ? LIMIT 1',
            $assignmentId
        ));
        if ($assignment === null || (string) ($assignment->code ?? '') !== 'super_admin') {
            return;
        }

        $active = $this->connection->run(
            'SELECT COUNT(*) AS total FROM hr_account_roles ar
             JOIN hr_roles r ON r.id = ar.role_id
             WHERE r.code = \'super_admin\' AND r.is_active = 1 AND r.deleted_at IS NULL
               AND ar.effective_from <= CURRENT_DATE()
               AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())'
        );
        $total = (int) (($active[0]->total ?? $active[0]['total'] ?? 0));
        if ($total <= 1) {
            throw new HrAuthorizationException('Super Admin terakhir tidak dapat dicabut.');
        }
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        if (is_array($row)) {
            return (object) $row;
        }
        return is_object($row) ? $row : null;
    }
}
