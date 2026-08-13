<?php

declare(strict_types=1);

namespace app\Access;

use app\HRD\Contracts\HrConflictException;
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

    public function create(int $actorId, string $code, string $name, string $workspace): int
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        if (!preg_match('/^[a-z][a-z0-9._-]{2,79}$/', $code) || $name === '') {
            throw new HrConflictException('Kode dan nama role tidak valid.');
        }
        if (!in_array($workspace, ['cooperative', 'hrd'], true)) {
            throw new HrConflictException('Workspace role tidak valid.');
        }

        (new AccessPolicy($this->connection))->assertCanManage($actorId, 'access.role.manage');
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

    public function updateCustom(int $actorId, int $roleId, string $code, string $name, string $workspace, ?string $expectedCode = null, ?string $expectedName = null): void
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        if (!preg_match('/^[a-z][a-z0-9._-]{2,79}$/', $code) || $name === '') {
            throw new HrConflictException('Kode dan nama role tidak valid.');
        }
        if (!in_array($workspace, ['cooperative', 'hrd'], true)) {
            throw new HrConflictException('Workspace role tidak valid.');
        }

        (new AccessPolicy($this->connection))->assertCanManage($actorId, 'access.role.manage');
        $role = $this->first($this->connection->run('SELECT * FROM hr_roles WHERE id = ? LIMIT 1', $roleId));
        if ($role === null) {
            throw new HrConflictException('Role tidak ditemukan.');
        }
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
    public function replacePermissions(int $actorId, int $roleId, array $permissionCodes, ?array $expectedPermissionCodes = null): void
    {
        (new AccessPolicy($this->connection))->assertCanManage($actorId, 'access.role.manage');
        $role = $this->first($this->connection->run('SELECT * FROM hr_roles WHERE id = ? LIMIT 1', $roleId));
        if ($role === null) {
            throw new HrConflictException('Role tidak ditemukan.');
        }
        (new AccessPolicy($this->connection))->assertRoleIsMutable($role);
        $permissionCodes = array_values(array_unique(array_filter(array_map('strval', $permissionCodes))));
        $this->assertPermissionWorkspaceBoundary($role, $permissionCodes);
        if ($expectedPermissionCodes !== null) {
            $currentRows = $this->connection->run(
                'SELECT p.code FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? AND p.is_active = 1',
                $roleId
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
        $runner->run(function () use ($actorId, $roleId, $permissionCodes, $role): void {
            $this->connection->delete('hr_role_permissions', ['role_id' => $roleId]);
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

    public function archive(int $actorId, int $roleId): void
    {
        (new AccessPolicy($this->connection))->assertCanManage($actorId, 'access.role.manage');
        $role = $this->first($this->connection->run('SELECT * FROM hr_roles WHERE id = ? LIMIT 1', $roleId));
        if ($role === null) {
            throw new HrConflictException('Role tidak ditemukan.');
        }
        $policy = new AccessPolicy($this->connection);
        $policy->assertRoleIsMutable($role);
        $policy->assertNotLastSuperAdmin($roleId);
        $this->connection->update('hr_roles', ['is_active' => 0, 'deleted_at' => date('Y-m-d H:i:s')], ['id' => $roleId]);
        $this->audit?->record($actorId, (string) $role->workspace, 'role.archived', 'role', $roleId, ['is_active' => 1], ['is_active' => 0]);
    }

    public function restore(int $actorId, int $roleId): void
    {
        (new AccessPolicy($this->connection))->assertCanManage($actorId, 'access.role.manage');
        $role = $this->first($this->connection->run('SELECT * FROM hr_roles WHERE id = ? LIMIT 1', $roleId));
        if ($role === null) {
            throw new HrConflictException('Role tidak ditemukan.');
        }
        (new AccessPolicy($this->connection))->assertRoleIsMutable($role);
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
    private function assertPermissionWorkspaceBoundary(object $role, array $permissionCodes): void
    {
        $roleWorkspace = (string) ($role->workspace ?? '');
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
            if ($permissionWorkspace !== 'global' && $permissionWorkspace !== $roleWorkspace) {
                throw new HrConflictException('Permission ' . $code . ' tidak sesuai dengan workspace role.');
            }
        }
    }
}
