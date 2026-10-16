<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AccessDataScopePermissions extends AbstractMigration
{
    /** @var list<string> */
    private const PERMISSIONS = [
        'coop.member.view.all',
        'coop.member.profile.manage',
        'coop.feedback.respond',
        'coop.demo.readiness.view',
        'hrd.demo.readiness.view',
    ];

    public function up(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Migration scope authorization membutuhkan tabel ' . $table . '.');
            }
        }

        $root = dirname(__DIR__, 2);
        $permissionPath = $root . '/router/permissions.php';
        if (!is_file($permissionPath)) {
            throw new RuntimeException('Katalog permission /router tidak ditemukan.');
        }

        $definitions = [];
        foreach (require $permissionPath as $permission) {
            $code = (string) ($permission['code'] ?? '');
            if (in_array($code, self::PERMISSIONS, true)) {
                $definitions[$code] = $permission;
            }
        }
        foreach (self::PERMISSIONS as $code) {
            if (!isset($definitions[$code])) {
                throw new RuntimeException('Permission scope tidak ditemukan di router/permissions.php: ' . $code);
            }
        }

        foreach ($definitions as $permission) {
            $code = (string) $permission['code'];
            $workspace = (string) ($permission['workspace'] ?? '');
            if (!in_array($workspace, ['cooperative', 'hrd'], true)) {
                throw new RuntimeException('Workspace permission scope tidak valid: ' . $code);
            }

            $roleCodes = $this->roleCodes($permission);
            foreach (array_unique(array_merge(['super_admin'], $roleCodes)) as $roleCode) {
                $this->assertRoleWorkspace($roleCode, $workspace);
            }

            $this->upsertPermission($permission, $workspace, $code);
            foreach ($roleCodes as $roleCode) {
                $this->grant($roleCode, $code);
            }
            $this->grant('super_admin', $code);
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Permission scope dan grant dapat sudah diedit di Role & Akses; rollback otomatis tidak aman.'
        );
    }

    /** @param array<string, mixed> $permission
     *  @return list<string>
     */
    private function roleCodes(array $permission): array
    {
        $roleCodes = $permission['default_role_codes'] ?? [];
        if (!is_array($roleCodes)) {
            throw new RuntimeException('Default role scope harus berupa daftar.');
        }
        foreach ($roleCodes as $roleCode) {
            if (!is_string($roleCode) || trim($roleCode) === '') {
                throw new RuntimeException('Default role scope tidak valid.');
            }
        }

        return array_values(array_unique($roleCodes));
    }

    private function assertRoleWorkspace(string $roleCode, string $permissionWorkspace): void
    {
        if (!preg_match('/^[a-z0-9_]+$/D', $roleCode)) {
            throw new RuntimeException('Kode role scope authorization tidak valid.');
        }
        $role = $this->fetchRow("SELECT workspace FROM hr_roles WHERE code = '{$roleCode}'");
        if (!$role) {
            throw new RuntimeException('Role scope authorization tidak ditemukan: ' . $roleCode);
        }
        $roleWorkspace = (string) ($role['workspace'] ?? '');
        if ($roleWorkspace !== 'global' && $roleWorkspace !== $permissionWorkspace) {
            throw new RuntimeException('Workspace role tidak cocok untuk permission scope: ' . $roleCode);
        }
    }

    /** @param array<string, mixed> $permission */
    private function upsertPermission(array $permission, string $workspace, string $code): void
    {
        $module = (string) ($permission['module'] ?? explode('.', $code)[1] ?? 'system');
        $risk = (string) ($permission['risk'] ?? 'medium');
        if (!in_array($risk, ['low', 'medium', 'high', 'critical'], true)) {
            $risk = 'medium';
        }
        $this->execute(
            'INSERT INTO hr_permissions
                (code, name, description, workspace, module, group_label, risk_level, sort_order, is_system, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1)
             ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description),
                workspace = VALUES(workspace), module = VALUES(module), group_label = VALUES(group_label),
                risk_level = VALUES(risk_level), sort_order = VALUES(sort_order), is_system = 1, is_active = 1',
            [
                $code,
                ucwords(str_replace(['.', '_', '-'], ' ', $code)),
                'Permission ' . $code,
                $workspace,
                $module,
                ucfirst($module),
                $risk,
                $risk === 'critical' ? 0 : 100,
            ]
        );
    }

    private function grant(string $roleCode, string $permissionCode): void
    {
        $this->execute(
            'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = ? AND p.code = ?',
            [$roleCode, $permissionCode]
        );
    }
}
