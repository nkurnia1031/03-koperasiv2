<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use router\RouteRegistry;

final class AccessRootRouterPermissions extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Migration permission router membutuhkan tabel ' . $table . '.');
            }
        }

        $path = dirname(__DIR__, 2) . '/router/routes.php';
        if (!is_file($path)) {
            throw new RuntimeException('Registry router production tidak ditemukan.');
        }
        $routes = (new RouteRegistry(require $path))->all();
        $supplementalPath = dirname(__DIR__, 2) . '/router/permissions.php';
        $supplemental = is_file($supplementalPath) ? require $supplementalPath : [];
        $permissionRows = $this->permissionRows($routes, $supplemental);
        $roleCodes = ['super_admin', 'cooperative_admin'];
        foreach ($routes as $route) {
            array_push($roleCodes, ...$route['default_role_codes']);
        }
        foreach ($supplemental as $permission) {
            array_push($roleCodes, ...$this->defaultRoleCodes($permission));
        }
        foreach (array_values(array_unique($roleCodes)) as $roleCode) {
            $this->assertRoleExists($roleCode);
        }

        $this->upsertPermissions($permissionRows);

        foreach ($routes as $route) {
            $permission = (string) $route['permission'];
            if ($permission === 'auth: public') {
                continue;
            }
            foreach ($route['default_role_codes'] as $roleCode) {
                $this->grant($roleCode, $permission);
            }
        }

        foreach ($supplemental as $permission) {
            $code = (string) ($permission['code'] ?? '');
            foreach ($this->defaultRoleCodes($permission) as $roleCode) {
                $this->grant($roleCode, $code);
            }
        }

        // Keep the existing bootstrap contract while grants remain editable
        // through Role & Akses after installation.
        foreach (array_keys($permissionRows) as $permission) {
            $this->grant('super_admin', $permission);
            if ($permissionRows[$permission]['workspace'] === 'cooperative' && $permission !== 'coop.system.migration') {
                $this->grant('cooperative_admin', $permission);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Permission dan grant dapat sudah diedit di Role & Akses; rollback otomatis dapat menghapus konfigurasi aktif.'
        );
    }

    /**
     * @param list<array<string, mixed>> $routes
     * @param list<array<string, mixed>> $supplemental
     * @return array<string, array<string, mixed>>
     */
    private function permissionRows(array $routes, array $supplemental): array
    {
        $rows = [];
        $riskOrder = ['low' => 0, 'medium' => 1, 'high' => 2, 'critical' => 3];

        foreach ($routes as $route) {
            $code = $route['permission'] ?? null;
            if (!is_string($code) || $code === '' || $code === 'auth: public') {
                continue;
            }

            $workspace = (string) ($route['workspace'] ?? '');
            if (!in_array($workspace, ['cooperative', 'hrd'], true)) {
                throw new RuntimeException('Permission root router memiliki workspace yang belum dimigrasikan: ' . $route['route']);
            }

            $risk = (string) ($route['risk'] ?? 'medium');
            if (!isset($riskOrder[$risk])) {
                $risk = 'medium';
            }
            $module = explode('.', $code)[1] ?? 'system';
            $candidate = [
                'code' => $code,
                'name' => ucwords(str_replace(['.', '_', '-'], ' ', $code)),
                'description' => 'Permission ' . $code,
                'workspace' => $workspace,
                'module' => $module,
                'group_label' => ucfirst($module),
                'risk_level' => $risk,
                'sort_order' => $risk === 'critical' ? 0 : 100,
            ];

            if (isset($rows[$code]) && $rows[$code]['workspace'] !== $workspace) {
                throw new RuntimeException('Permission dipakai oleh lebih dari satu workspace: ' . $code);
            }
            if (!isset($rows[$code]) || $riskOrder[$risk] > $riskOrder[$rows[$code]['risk_level']]) {
                $rows[$code] = $candidate;
            }
        }

        foreach ($supplemental as $permission) {
            $code = $permission['code'] ?? null;
            if (!is_string($code) || $code === '' || $code === 'auth: public') {
                throw new RuntimeException('Permission non-route /router memiliki code tidak valid.');
            }
            if (isset($rows[$code])) {
                throw new RuntimeException('Permission non-route duplikat dengan route /router: ' . $code);
            }
            $workspace = (string) ($permission['workspace'] ?? '');
            if (!in_array($workspace, ['cooperative', 'hrd'], true)) {
                throw new RuntimeException('Permission non-route belum didukung di workspace ' . $workspace . ': ' . $code);
            }
            $risk = (string) ($permission['risk'] ?? 'medium');
            if (!isset($riskOrder[$risk])) {
                $risk = 'medium';
            }
            $module = (string) ($permission['module'] ?? (explode('.', $code)[1] ?? 'system'));
            $rows[$code] = [
                'code' => $code,
                'name' => ucwords(str_replace(['.', '_', '-'], ' ', $code)),
                'description' => 'Permission ' . $code,
                'workspace' => $workspace,
                'module' => $module,
                'group_label' => ucfirst($module),
                'risk_level' => $risk,
                'sort_order' => $risk === 'critical' ? 0 : 100,
            ];
        }

        ksort($rows, SORT_STRING);
        return $rows;
    }

    /** @param array<string, mixed> $permission
     *  @return list<string>
     */
    private function defaultRoleCodes(array $permission): array
    {
        $roleCodes = $permission['default_role_codes'] ?? [];
        if (!is_array($roleCodes)) {
            throw new RuntimeException('Default role permission non-route harus berupa daftar.');
        }

        foreach ($roleCodes as $roleCode) {
            if (!is_string($roleCode) || trim($roleCode) === '') {
                throw new RuntimeException('Default role permission non-route tidak valid.');
            }
        }

        return array_values(array_unique($roleCodes));
    }

    /** @param array<string, array<string, mixed>> $rows */
    private function upsertPermissions(array $rows): void
    {
        $sql = 'INSERT INTO hr_permissions
                    (code, name, description, workspace, module, group_label, risk_level, sort_order, is_system, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1)
                ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description),
                    workspace = VALUES(workspace), module = VALUES(module), group_label = VALUES(group_label),
                    risk_level = VALUES(risk_level), sort_order = VALUES(sort_order), is_system = 1, is_active = 1';

        foreach ($rows as $row) {
            $this->execute($sql, [
                $row['code'],
                $row['name'],
                $row['description'],
                $row['workspace'],
                $row['module'],
                $row['group_label'],
                $row['risk_level'],
                $row['sort_order'],
            ]);
        }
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
            throw new RuntimeException('Default role tidak tersedia untuk permission router: ' . $roleCode);
        }
    }
}
