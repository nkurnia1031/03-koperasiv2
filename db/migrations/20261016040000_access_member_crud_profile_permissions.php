<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use router\RouteRegistry;

final class AccessMemberCrudProfilePermissions extends AbstractMigration
{
    /** @var list<string> */
    private const ROUTES = [
        'Anggota-CRUD',
        'Master-Anggota-Form',
        'Master-Anggota-CRUD',
        'Profil-Update',
        'Profil-Update-Simpan',
    ];

    public function up(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Migration izin profil anggota membutuhkan tabel ' . $table . '.');
            }
        }

        $root = dirname(__DIR__, 2);
        $registryPath = $root . '/router/routes.php';
        if (!is_file($registryPath)) {
            throw new RuntimeException('Registry route tidak ditemukan untuk migration izin profil anggota.');
        }

        $registry = new RouteRegistry(require $registryPath);
        $permissions = [];
        foreach (self::ROUTES as $routeName) {
            $route = $registry->resolve($routeName);
            if (!is_array($route) || ($route['workspace'] ?? null) !== 'cooperative') {
                throw new RuntimeException('Route izin profil anggota tidak ditemukan: ' . $routeName);
            }
            $permissionCode = (string) $route['permission'];
            $permissions[$permissionCode] ??= [
                'workspace' => 'cooperative',
                'module' => explode('.', $permissionCode)[1] ?? 'member',
                'risk' => (string) ($route['risk'] ?? 'medium'),
                'roles' => [],
            ];
            if ($permissions[$permissionCode]['workspace'] !== $route['workspace']) {
                throw new RuntimeException('Permission route anggota dipakai lintas workspace: ' . $permissionCode);
            }
            array_push($permissions[$permissionCode]['roles'], ...$route['default_role_codes']);
        }

        foreach ($permissions as $code => $definition) {
            $roles = array_values(array_unique(array_merge(['super_admin', 'cooperative_admin'], $definition['roles'])));
            foreach ($roles as $roleCode) {
                $this->assertRoleExists($roleCode, $code);
            }
            $this->upsertPermission($code, $definition);
            foreach ($roles as $roleCode) {
                $this->grant($roleCode, $code);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Grant route anggota dapat diedit di Role & Akses; rollback otomatis tidak aman.'
        );
    }

    /** @param array{workspace:string,module:string,risk:string,roles:list<string>} $definition */
    private function upsertPermission(string $code, array $definition): void
    {
        $risk = in_array($definition['risk'], ['low', 'medium', 'high', 'critical'], true)
            ? $definition['risk']
            : 'medium';
        $module = $definition['module'];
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
                $definition['workspace'],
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

    private function assertRoleExists(string $roleCode, string $permissionCode): void
    {
        if (preg_match('/^[a-z0-9_]+$/D', $roleCode) !== 1) {
            throw new RuntimeException('Kode role izin profil anggota tidak valid.');
        }
        $statement = $this->query('SELECT id FROM hr_roles WHERE code = ? LIMIT 1', [$roleCode]);
        if ($statement->fetchColumn() === false) {
            throw new RuntimeException('Role tidak ditemukan untuk permission anggota: ' . $permissionCode);
        }
    }
}
