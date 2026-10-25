<?php

declare(strict_types=1);

namespace app\Access;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Support\TransactionManager;

final class RoleService
{
    public function __construct(
        private readonly object $connection,
        private readonly ?TransactionManager $transactions = null,
        private readonly ?AccessAuditLogger $audit = null
    ) {
    }

    /** @return list<object> */
    public function list(?string $workspace = null, bool $includeArchived = false): array
    {
        $where = [];
        $parameters = [];
        if ($workspace !== null) {
            $where[] = '(workspace = ? OR workspace = \'global\')';
            $parameters[] = $workspace;
        }
        if (!$includeArchived) {
            $where[] = 'is_active = 1 AND deleted_at IS NULL';
        }
        $sql = 'SELECT * FROM hr_roles' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY is_system DESC, name ASC';
        return $this->connection->run($sql, ...$parameters) ?: [];
    }

    public function create(
        int $actorId,
        string $code,
        string $name,
        string $workspace,
        string $managementPermission = 'access.role.manage',
        ?string $requiredWorkspace = null
    ): int
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        if (!preg_match('/^[a-z][a-z0-9._-]{2,79}$/', $code) || $name === '') {
            throw new HrConflictException('Kode dan nama role tidak valid.');
        }
        if (!in_array($workspace, ['cooperative', 'hrd'], true)) {
            throw new HrConflictException('Workspace role tidak valid.');
        }

        $this->assertManagementScope($actorId, $managementPermission, $workspace, $requiredWorkspace);
        $runner = $this->transactions ?? new TransactionManager($this->connection);
        return (int) $runner->run(function () use ($actorId, $code, $name, $workspace): int {
            if ($this->connection->run('SELECT id FROM hr_roles WHERE code = ? LIMIT 1', $code)) {
                throw new HrConflictException('Kode role sudah digunakan.');
            }
            $this->connection->insert('hr_roles', [
                'code' => $code,
                'name' => $name,
                'workspace' => $workspace,
                'is_system' => 0,
                'is_active' => 1,
                'deleted_at' => null,
            ]);
            $role = $this->connection->run('SELECT id FROM hr_roles WHERE code = ? LIMIT 1', $code);
            $id = (int) (($role[0]->id ?? $role[0]['id'] ?? 0));
            $this->audit?->record($actorId, $workspace, 'role.created', 'role', $id, null, ['code' => $code, 'name' => $name]);
            return $id;
        });
    }

    public function updateCustom(
        int $actorId,
        int $roleId,
        string $code,
        string $name,
        string $workspace,
        ?string $expectedCode = null,
        ?string $expectedName = null,
        string $managementPermission = 'access.role.manage',
        ?string $requiredWorkspace = null
    ): void
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        if (!preg_match('/^[a-z][a-z0-9._-]{2,79}$/', $code) || $name === '') {
            throw new HrConflictException('Kode dan nama role tidak valid.');
        }
        if (!in_array($workspace, ['cooperative', 'hrd'], true)) {
            throw new HrConflictException('Workspace role tidak valid.');
        }

        $this->assertManagementScope($actorId, $managementPermission, $workspace, $requiredWorkspace);
        $role = $this->first($this->connection->run('SELECT * FROM hr_roles WHERE id = ? LIMIT 1', $roleId));
        if ($role === null) {
            throw new HrConflictException('Role tidak ditemukan.');
        }
        $this->assertRoleWorkspace($role, $requiredWorkspace);
        (new AccessPolicy($this->connection))->assertRoleIsMutable($role);
        if (($expectedCode !== null && (string) $role->code !== $expectedCode)
            || ($expectedName !== null && (string) $role->name !== $expectedName)) {
            throw new HrConflictException('Role berubah di tab lain. Muat ulang data sebelum menyimpan.');
        }
        $duplicate = $this->first($this->connection->run('SELECT id FROM hr_roles WHERE code = ? AND id <> ? LIMIT 1', $code, $roleId));
        if ($duplicate !== null) {
            throw new HrConflictException('Kode role sudah digunakan.');
        }

        $this->connection->update('hr_roles', [
            'code' => $code,
            'name' => $name,
            'workspace' => $workspace,
        ], ['id' => $roleId]);
        $this->audit?->record($actorId, $workspace, 'role.updated', 'role', $roleId, [
            'code' => (string) $role->code,
            'name' => (string) $role->name,
            'workspace' => (string) $role->workspace,
        ], ['code' => $code, 'name' => $name, 'workspace' => $workspace]);
    }

    /** @param list<string> $permissionCodes */
    public function replacePermissions(
        int $actorId,
        int $roleId,
        array $permissionCodes,
        ?array $expectedPermissionCodes = null,
        string $managementPermission = 'access.role.manage',
        ?string $requiredWorkspace = null
    ): void
    {
        $this->assertManagementScope($actorId, $managementPermission, $requiredWorkspace, $requiredWorkspace);
        $role = $this->first($this->connection->run('SELECT * FROM hr_roles WHERE id = ? LIMIT 1', $roleId));
        if ($role === null) {
            throw new HrConflictException('Role tidak ditemukan.');
        }
        $this->assertRoleWorkspace($role, $requiredWorkspace);
        (new AccessPolicy($this->connection))->assertRoleIsMutable($role);
        $permissionCodes = array_values(array_unique(array_filter(array_map('strval', $permissionCodes))));
        $this->assertPermissionWorkspaceBoundary($role, $permissionCodes, $requiredWorkspace);
        if ($requiredWorkspace !== null) {
            $this->assertPermissionsDelegableByActor($actorId, $permissionCodes, $requiredWorkspace);
        }
        if ($expectedPermissionCodes !== null) {
            $scopeFilter = $requiredWorkspace !== null ? ' AND p.workspace = ?' : '';
            $currentRows = $this->connection->run(
                'SELECT p.code FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? AND p.is_active = 1' . $scopeFilter,
                ...array_values(array_filter([$roleId, $requiredWorkspace], static fn (mixed $value): bool => $value !== null))
            ) ?: [];
            $current = array_values(array_unique(array_map(static fn (mixed $row): string => (string) (is_object($row) ? ($row->code ?? '') : ($row['code'] ?? '')), $currentRows)));
            sort($current);
            $expected = array_values(array_unique(array_filter(array_map('strval', $expectedPermissionCodes))));
            sort($expected);
            if ($current !== $expected) {
                throw new HrConflictException('Permission role berubah di tab lain. Muat ulang data sebelum menyimpan.');
            }
        }
        $runner = $this->transactions ?? new TransactionManager($this->connection);
        $runner->run(function () use ($actorId, $roleId, $permissionCodes, $role, $requiredWorkspace): void {
            if ($requiredWorkspace === null) {
                $this->connection->delete('hr_role_permissions', ['role_id' => $roleId]);
            } else {
                $this->connection->run(
                    'DELETE FROM hr_role_permissions WHERE role_id = ? AND permission_id IN
                     (SELECT id FROM hr_permissions WHERE workspace = ?
                       AND code NOT IN (\'coop.access.manage\', \'coop.system.migration\', \'coop.member.impersonate\'))',
                    $roleId,
                    $requiredWorkspace
                );
            }
            foreach ($permissionCodes as $code) {
                $permission = $this->first($this->connection->run('SELECT id FROM hr_permissions WHERE code = ? AND is_active = 1 LIMIT 1', $code));
                if ($permission === null) {
                    throw new HrConflictException('Permission tidak tersedia: ' . $code);
                }
                $this->connection->insert('hr_role_permissions', [
                    'role_id' => $roleId,
                    'permission_id' => (int) $permission->id,
                    'assigned_by' => $actorId,
                ]);
            }
            $this->audit?->record($actorId, (string) $role->workspace, 'role.permissions.replaced', 'role', $roleId, null, ['permissions' => $permissionCodes]);
        });
    }

    public function archive(int $actorId, int $roleId, string $managementPermission = 'access.role.manage', ?string $requiredWorkspace = null): void
    {
        $this->assertManagementScope($actorId, $managementPermission, $requiredWorkspace, $requiredWorkspace);
        $role = $this->first($this->connection->run('SELECT * FROM hr_roles WHERE id = ? LIMIT 1', $roleId));
        if ($role === null) {
            throw new HrConflictException('Role tidak ditemukan.');
        }
        $policy = new AccessPolicy($this->connection);
        $this->assertRoleWorkspace($role, $requiredWorkspace);
        $policy->assertRoleIsMutable($role);
        $policy->assertNotLastSuperAdmin($roleId);
        $this->connection->update('hr_roles', ['is_active' => 0, 'deleted_at' => date('Y-m-d H:i:s')], ['id' => $roleId]);
        $this->audit?->record($actorId, (string) $role->workspace, 'role.archived', 'role', $roleId, ['is_active' => 1], ['is_active' => 0]);
    }

    public function restore(int $actorId, int $roleId, string $managementPermission = 'access.role.manage', ?string $requiredWorkspace = null): void
    {
        $this->assertManagementScope($actorId, $managementPermission, $requiredWorkspace, $requiredWorkspace);
        $role = $this->first($this->connection->run('SELECT * FROM hr_roles WHERE id = ? LIMIT 1', $roleId));
        if ($role === null) {
            throw new HrConflictException('Role tidak ditemukan.');
        }
        $this->assertRoleWorkspace($role, $requiredWorkspace);
        (new AccessPolicy($this->connection))->assertRoleIsRestorable($role);
        $this->connection->update('hr_roles', ['is_active' => 1, 'deleted_at' => null], ['id' => $roleId]);
        $this->audit?->record($actorId, (string) $role->workspace, 'role.restored', 'role', $roleId, ['is_active' => 0], ['is_active' => 1]);
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        if (is_array($row)) return (object) $row;
        return is_object($row) ? $row : null;
    }

    /** @param list<string> $permissionCodes */
    private function assertPermissionWorkspaceBoundary(object $role, array $permissionCodes, ?string $requiredWorkspace): void
    {
        $roleWorkspace = (string) ($role->workspace ?? '');
        if ($requiredWorkspace !== null && in_array(self::normalizeRequiredWorkspace($requiredWorkspace), ['cooperative', 'hrd'], true)) {
            $requiredWorkspace = self::normalizeRequiredWorkspace($requiredWorkspace);
        }
        if ($roleWorkspace === 'global' || $permissionCodes === []) {
            return;
        }

        foreach ($permissionCodes as $code) {
            $permission = $this->first($this->connection->run(
                'SELECT code, workspace FROM hr_permissions WHERE code = ? AND is_active = 1 LIMIT 1',
                $code
            ));
            if ($permission === null) {
                throw new HrConflictException('Permission tidak tersedia: ' . $code);
            }
            $permissionWorkspace = (string) ($permission->workspace ?? '');
            if ($code === 'coop.access.manage') {
                throw new HrAuthorizationException('Hak pengelolaan akses hanya dapat diberikan melalui penunjukan Super Admin.');
            }
            if ($requiredWorkspace !== null && $permissionWorkspace !== $requiredWorkspace) {
                throw new HrAuthorizationException('Permission di luar workspace tidak dapat diubah dari konteks Koperasi.');
            }
            if ($requiredWorkspace === 'cooperative'
                && in_array($code, ['coop.access.manage', 'coop.system.migration', 'coop.member.impersonate'], true)
            ) {
                throw new HrAuthorizationException('Permission pengelolaan atau sistem tidak dapat didelegasikan sebagai akses menu.');
            }
            if ($permissionWorkspace !== 'global' && $permissionWorkspace !== $roleWorkspace) {
                throw new HrConflictException('Permission ' . $code . ' tidak sesuai dengan workspace role.');
            }
        }
    }

    private function assertManagementScope(int $actorId, string $permission, ?string $workspace, ?string $requiredWorkspace): void
    {
        if ($permission === 'coop.access.manage' && $requiredWorkspace !== 'cooperative') {
            throw new HrAuthorizationException('Permission pengelolaan Koperasi hanya berlaku pada workspace Koperasi.');
        }
        if ($requiredWorkspace !== null && $workspace !== $requiredWorkspace) {
            throw new HrAuthorizationException('Konteks Koperasi tidak dapat mengelola role workspace lain.');
        }
        (new AccessPolicy($this->connection))->assertCanManage($actorId, $permission);
    }

    private function assertRoleWorkspace(object $role, ?string $requiredWorkspace): void
    {
        if ($requiredWorkspace !== null && (string) ($role->workspace ?? '') !== $requiredWorkspace) {
            throw new HrAuthorizationException('Role di luar workspace Koperasi tidak dapat diubah dari konteks ini.');
        }
    }

    /** @param list<string> $permissionCodes */
    private function assertPermissionsDelegableByActor(int $actorId, array $permissionCodes, string $workspace): void
    {
        if ($permissionCodes === []) {
            return;
        }
        $today = date('Y-m-d');
        $rows = $this->connection->run(
            'SELECT DISTINCT p.code FROM hr_account_roles ar
             JOIN hr_roles r ON r.id = ar.role_id
             JOIN hr_role_permissions rp ON rp.role_id = r.id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE ar.idAnggota = ? AND ar.effective_from <= ? AND (ar.effective_until IS NULL OR ar.effective_until >= ?)
               AND r.is_active = 1 AND r.deleted_at IS NULL AND p.is_active = 1 AND p.workspace = ?
               AND (
                    p.workspace <> \'cooperative\'
                    OR NOT EXISTS (
                        SELECT 1 FROM access_audit_logs revoked
                        WHERE revoked.target_type = \'account_role\'
                          AND revoked.target_id = ar.id
                          AND revoked.action = \'assignment.revoked\'
                    )
               )',
            $actorId,
            $today,
            $today,
            $workspace
        ) ?: [];
        $allowed = array_map(static fn (mixed $row): string => (string) (is_object($row) ? ($row->code ?? '') : ($row['code'] ?? '')), $rows);
        $unknown = array_values(array_diff($permissionCodes, $allowed));
        if ($unknown !== []) {
            throw new HrAuthorizationException('Anda tidak dapat memberikan permission yang tidak dimiliki.');
        }
    }

    private static function normalizeRequiredWorkspace(string $workspace): string
    {
        return trim($workspace);
    }
}
