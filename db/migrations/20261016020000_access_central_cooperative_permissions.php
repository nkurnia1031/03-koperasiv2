<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use router\RouteRegistry;

final class AccessCentralCooperativePermissions extends AbstractMigration
{
    /** @var list<string> */
    private const PERMISSIONS = [
        'coop.workspace.access',
        'coop.proxy.view.all',
        'coop.shu.view.all',
        'coop.savings.view.all',
    ];

    public function up(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Migration permission koperasi membutuhkan tabel ' . $table . '.');
            }
        }

        $root = dirname(__DIR__, 2);
        $routes = (new RouteRegistry(require $root . '/router/routes.php'))->all();
        $migrationRoute = null;
        foreach ($routes as $route) {
            if (($route['permission'] ?? null) === 'coop.system.migration') {
                $migrationRoute = $route;
                break;
            }
        }
        if ($migrationRoute === null || ($migrationRoute['workspace'] ?? null) !== 'cooperative') {
            throw new RuntimeException('Permission Migration Web tidak ditemukan di registry route koperasi.');
        }

        $supplemental = require $root . '/router/permissions.php';
        $definitions = [];
        foreach ($supplemental as $permission) {
            $code = (string) ($permission['code'] ?? '');
            if (in_array($code, self::PERMISSIONS, true)) {
                $definitions[$code] = $permission;
            }
        }
        foreach (self::PERMISSIONS as $code) {
            if (!isset($definitions[$code])) {
                throw new RuntimeException('Permission koperasi tidak ditemukan di router/permissions.php: ' . $code);
            }
        }

        foreach ($definitions as $permission) {
            if (($permission['workspace'] ?? null) !== 'cooperative') {
                throw new RuntimeException('Permission tambahan harus berada di workspace koperasi.');
            }
            $roleCodes = $this->defaultRoleCodes($permission);
            foreach (array_unique(array_merge(['super_admin'], $roleCodes)) as $roleCode) {
                $this->assertRoleExists($roleCode);
            }

            $code = (string) $permission['code'];
            $module = (string) ($permission['module'] ?? explode('.', $code)[1] ?? 'system');
            $risk = in_array($permission['risk'] ?? 'medium', ['low', 'medium', 'high', 'critical'], true)
                ? (string) $permission['risk']
                : 'medium';
            $this->upsertPermission($code, $module, $risk);
            foreach ($roleCodes as $roleCode) {
                $this->grant($roleCode, $code);
            }
            $this->grant('super_admin', $code);
        }

        // Migration Web keeps its explicit bootstrap/superadmin rule in the central evaluator.
        // Remove the legacy default admin grant that would make that exception ineffective.
        $this->execute(
            'DELETE rp FROM hr_role_permissions rp
             JOIN hr_roles r ON r.id = rp.role_id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE r.code = ? AND p.code = ?',
            ['cooperative_admin', 'coop.system.migration']
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Permission dan grant koperasi dapat sudah diedit di Role & Akses; rollback otomatis tidak aman.'
        );
    }

    /** @param array<string, mixed> $permission
     *  @return list<string>
     */
    private function defaultRoleCodes(array $permission): array
    {
        $roleCodes = $permission['default_role_codes'] ?? [];
        if (!is_array($roleCodes)) {
            throw new RuntimeException('Default role permission koperasi harus berupa daftar.');
        }
        foreach ($roleCodes as $roleCode) {
            if (!is_string($roleCode) || trim($roleCode) === '') {
                throw new RuntimeException('Default role permission koperasi tidak valid.');
            }
        }

        return array_values(array_unique($roleCodes));
    }

    private function upsertPermission(string $code, string $module, string $risk): void
    {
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
    }

    private function grant(string $roleCode, string $permissionCode): void
    {
        $this->execute(
            'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = ? AND r.is_active = 1 AND r.deleted_at IS NULL
               AND p.code = ? AND p.is_active = 1',
            [$roleCode, $permissionCode]
        );
    }

    private function assertRoleExists(string $roleCode): void
    {
        $statement = $this->query(
            'SELECT id FROM hr_roles WHERE code = ? AND is_active = 1 AND deleted_at IS NULL LIMIT 1',
            [$roleCode]
        );
        if ($statement->fetchColumn() === false) {
            throw new RuntimeException('Default role tidak tersedia untuk permission koperasi: ' . $roleCode);
        }
    }
}
