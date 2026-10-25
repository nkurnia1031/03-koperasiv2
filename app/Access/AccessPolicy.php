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

    public function assertRoleIsRestorable(object $role): void
    {
        if ((int) ($role->is_system ?? 0) === 1) {
            throw new HrAuthorizationException('Role sistem tidak dapat diubah atau dipulihkan.');
        }
        if ((int) ($role->is_active ?? 1) === 1 && ($role->deleted_at ?? null) === null) {
            throw new HrConflictException('Role masih aktif.');
        }
    }

    public function assertAssignmentAllowed(int $actorId, int $targetId, string $roleCode, ?string $requiredWorkspace = null): void
    {
        $role = $this->first($this->connection->run(
            'SELECT id, code, workspace, is_system, is_active, deleted_at FROM hr_roles WHERE code = ? LIMIT 1',
            $roleCode
        ));
        if ($role === null) {
            throw new HrConflictException('Role yang dipilih tidak tersedia.');
        }

        if ($requiredWorkspace !== null && (string) ($role->workspace ?? '') !== $requiredWorkspace) {
            throw new HrAuthorizationException('Role di luar workspace Koperasi tidak dapat diberikan dari konteks ini.');
        }

        if ($roleCode === 'cooperative_access_manager') {
            if ($targetId === $actorId) {
                throw new HrAuthorizationException('Admin pengelola akses Koperasi tidak dapat menunjuk dirinya sendiri.');
            }
            if (!(new SuperAdminResolver($this->connection))->isSuperAdmin($actorId)) {
                throw new HrAuthorizationException('Hanya Super Admin yang dapat menunjuk Admin Pengelola Akses Koperasi.');
            }
        }

        $managementGrant = $this->connection->run(
            'SELECT 1 FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = ? AND p.code = ? AND p.is_active = 1 LIMIT 1',
            (int) $role->id,
            'coop.access.manage'
        );
        if (!empty($managementGrant) && $roleCode !== 'cooperative_access_manager') {
            throw new HrAuthorizationException('Hak pengelolaan akses Koperasi hanya dapat diberikan melalui penunjukan Super Admin.');
        }

        if ($actorId === $targetId) {
            $privileged = $this->connection->run(
                'SELECT 1 FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id
                 WHERE rp.role_id = ? AND p.is_active = 1
                   AND (p.code LIKE \'access.%.manage\' OR p.code IN (\'hrd.role.manage\', \'hrd.employee.manage\', \'coop.access.manage\')) LIMIT 1',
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

    public function assertAssignmentRevocable(int $assignmentId, ?int $actorId = null, ?string $requiredWorkspace = null): void
    {
        $assignment = $this->first($this->connection->run(
            'SELECT ar.id, ar.idAnggota, r.code, r.workspace FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id WHERE ar.id = ? LIMIT 1',
            $assignmentId
        ));
        if ($assignment === null) {
            return;
        }

        if ($requiredWorkspace !== null && (string) ($assignment->workspace ?? '') !== $requiredWorkspace) {
            throw new HrAuthorizationException('Assignment di luar workspace Koperasi tidak dapat dicabut dari konteks ini.');
        }

        if ((string) ($assignment->code ?? '') === 'cooperative_access_manager') {
            if ($actorId === null || !(new SuperAdminResolver($this->connection))->isSuperAdmin($actorId)) {
                throw new HrAuthorizationException('Hanya Super Admin yang dapat mencabut Admin Pengelola Akses Koperasi.');
            }
            $activeManagers = $this->activeAssignmentCount('cooperative_access_manager');
            if ($activeManagers <= 1) {
                throw new HrAuthorizationException('Admin Pengelola Akses Koperasi terakhir tidak dapat dicabut.');
            }
            return;
        }

        if ((string) ($assignment->code ?? '') !== 'super_admin') {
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

    private function activeAssignmentCount(string $roleCode): int
    {
        $today = date('Y-m-d');
        $rows = $this->connection->run(
            'SELECT COUNT(*) AS total FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id
             WHERE r.code = ? AND r.is_active = 1 AND r.deleted_at IS NULL
               AND ar.effective_from <= ? AND (ar.effective_until IS NULL OR ar.effective_until >= ?)
               AND NOT EXISTS (
                   SELECT 1 FROM access_audit_logs revoked
                   WHERE revoked.target_type = \'account_role\'
                     AND revoked.target_id = ar.id
                     AND revoked.action = \'assignment.revoked\'
               )',
            $roleCode,
            $today,
            $today
        );
        return (int) (($rows[0]->total ?? $rows[0]['total'] ?? 0));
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
