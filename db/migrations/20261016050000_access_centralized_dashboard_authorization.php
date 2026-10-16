<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AccessCentralizedDashboardAuthorization extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Migration dashboard authorization membutuhkan tabel ' . $table . '.');
            }
        }

        $root = dirname(__DIR__, 2);
        $permission = null;
        foreach (require $root . '/router/permissions.php' as $definition) {
            if (($definition['code'] ?? null) === 'coop.dashboard.aggregate.view') {
                $permission = $definition;
                break;
            }
        }
        if (!is_array($permission) || ($permission['workspace'] ?? null) !== 'cooperative') {
            throw new RuntimeException('Permission dashboard agregat tidak terdaftar di router/permissions.php.');
        }

        $code = (string) $permission['code'];
        $module = (string) ($permission['module'] ?? 'dashboard');
        $risk = in_array($permission['risk'] ?? 'medium', ['low', 'medium', 'high', 'critical'], true)
            ? (string) $permission['risk']
            : 'medium';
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
                'cooperative',
                $module,
                ucfirst($module),
                $risk,
                $risk === 'critical' ? 0 : 100,
            ]
        );

        $roles = $permission['default_role_codes'] ?? null;
        if (!is_array($roles)) {
            throw new RuntimeException('Default role dashboard agregat harus berupa daftar.');
        }
        foreach (array_values(array_unique(array_merge(['super_admin'], $roles))) as $roleCode) {
            if (!is_string($roleCode) || preg_match('/^[a-z0-9_]+$/D', $roleCode) !== 1) {
                throw new RuntimeException('Kode role dashboard agregat tidak valid.');
            }
            $statement = $this->query(
                'SELECT id FROM hr_roles WHERE code = ? AND is_active = 1 AND deleted_at IS NULL LIMIT 1',
                [$roleCode]
            );
            if ($statement->fetchColumn() === false) {
                throw new RuntimeException('Role default dashboard agregat tidak ditemukan: ' . $roleCode);
            }
            $this->execute(
                'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
                 SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
                 WHERE r.code = ? AND p.code = ?',
                [$roleCode, $code]
            );
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Grant dashboard agregat dapat diedit di Role & Akses; rollback otomatis tidak aman.'
        );
    }
}
