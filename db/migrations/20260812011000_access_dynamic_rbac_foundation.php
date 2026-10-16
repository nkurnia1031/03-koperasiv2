<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use router\RouteRegistry;

final class AccessDynamicRbacFoundation extends AbstractMigration
{
    public function up(): void
    {
        $this->addRoleMetadata();
        $this->addPermissionMetadata();
        $this->addRolePermissionMetadata();
        $this->createAuditTable();
        $this->seedRoles();
        $this->seedPermissionsFromCatalog();
        $this->seedBootstrapAssignments();
    }

    public function down(): void
    {
        if ($this->hasTable('access_audit_logs')) {
            $this->table('access_audit_logs')->drop()->save();
        }

        $rolePermissions = $this->table('hr_role_permissions');
        if ($rolePermissions->hasIndexByName('idx_hr_role_permissions_assigned_by')) {
            $rolePermissions->removeIndexByName('idx_hr_role_permissions_assigned_by');
        }
        if ($rolePermissions->hasColumn('assigned_by')) {
            $rolePermissions->removeColumn('assigned_by')->save();
        }

        $permissions = $this->table('hr_permissions');
        if ($permissions->hasIndexByName('idx_hr_permissions_workspace_active')) {
            $permissions->removeIndexByName('idx_hr_permissions_workspace_active');
        }
        foreach (['workspace', 'module', 'group_label', 'risk_level', 'sort_order', 'is_system', 'is_active'] as $column) {
            if ($permissions->hasColumn($column)) {
                $permissions->removeColumn($column);
            }
        }
        $permissions->save();

        $roles = $this->table('hr_roles');
        if ($roles->hasIndexByName('idx_hr_roles_active_deleted')) {
            $roles->removeIndexByName('idx_hr_roles_active_deleted');
        }
        foreach (['is_active', 'deleted_at'] as $column) {
            if ($roles->hasColumn($column)) {
                $roles->removeColumn($column);
            }
        }
        $roles->save();

        // Hanya hapus role/permission bootstrap yang diperkenalkan migration ini.
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_roles r ON r.id = rp.role_id WHERE r.code IN ('cooperative_admin','cooperative_ketua','cooperative_bendahara','cooperative_pengawas','cooperative_management','cooperative_member')");
        $this->execute("DELETE FROM hr_roles WHERE code IN ('cooperative_admin','cooperative_ketua','cooperative_bendahara','cooperative_pengawas','cooperative_management','cooperative_member')");
    }

    private function addRoleMetadata(): void
    {
        $table = $this->table('hr_roles');
        if (!$table->hasColumn('is_active')) {
            $table->addColumn('is_active', 'boolean', ['default' => true, 'null' => false, 'after' => 'is_system']);
        }
        if (!$table->hasColumn('deleted_at')) {
            $table->addColumn('deleted_at', 'datetime', ['null' => true, 'after' => 'is_active']);
        }
        if (!$table->hasIndexByName('idx_hr_roles_active_deleted')) {
            $table->addIndex(['is_active', 'deleted_at'], ['name' => 'idx_hr_roles_active_deleted']);
        }
        $table->save();
    }

    private function addPermissionMetadata(): void
    {
        $table = $this->table('hr_permissions');
        $columns = [
            'workspace' => ['string', ['limit' => 30, 'default' => 'hrd', 'null' => false, 'after' => 'description']],
            'module' => ['string', ['limit' => 80, 'null' => true, 'after' => 'workspace']],
            'group_label' => ['string', ['limit' => 120, 'null' => true, 'after' => 'module']],
            'risk_level' => ['string', ['limit' => 20, 'default' => 'medium', 'null' => false, 'after' => 'group_label']],
            'sort_order' => ['integer', ['default' => 100, 'null' => false, 'after' => 'risk_level']],
            'is_system' => ['boolean', ['default' => true, 'null' => false, 'after' => 'sort_order']],
            'is_active' => ['boolean', ['default' => true, 'null' => false, 'after' => 'is_system']],
        ];
        foreach ($columns as $name => [$type, $options]) {
            if (!$table->hasColumn($name)) {
                $table->addColumn($name, $type, $options);
            }
        }
        if (!$table->hasIndexByName('idx_hr_permissions_workspace_active')) {
            $table->addIndex(['workspace', 'is_active'], ['name' => 'idx_hr_permissions_workspace_active']);
        }
        $table->save();
    }

    private function addRolePermissionMetadata(): void
    {
        $table = $this->table('hr_role_permissions');
        if (!$table->hasColumn('assigned_by')) {
            $table->addColumn('assigned_by', 'integer', ['null' => true, 'signed' => false, 'after' => 'permission_id']);
        }
        if (!$table->hasIndexByName('idx_hr_role_permissions_assigned_by')) {
            $table->addIndex(['assigned_by'], ['name' => 'idx_hr_role_permissions_assigned_by']);
        }
        $table->save();
    }

    private function createAuditTable(): void
    {
        if ($this->hasTable('access_audit_logs')) {
            return;
        }
        $this->table('access_audit_logs')
            ->addColumn('actor_id', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('workspace', 'string', ['limit' => 30, 'null' => false])
            ->addColumn('action', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('target_type', 'string', ['limit' => 80, 'null' => false])
            ->addColumn('target_id', 'string', ['limit' => 80, 'null' => true])
            ->addColumn('before_payload', 'text', ['null' => true])
            ->addColumn('after_payload', 'text', ['null' => true])
            ->addColumn('ip_address', 'string', ['limit' => 45, 'null' => true])
            ->addColumn('user_agent', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('correlation_id', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => false])
            ->addIndex(['actor_id', 'created_at'], ['name' => 'idx_access_audit_actor'])
            ->addIndex(['workspace', 'action', 'created_at'], ['name' => 'idx_access_audit_scope'])
            ->create();
    }

    private function seedRoles(): void
    {
        $this->execute("UPDATE hr_roles SET workspace = 'global' WHERE code = 'super_admin'");
        $roles = [
            ['cooperative_admin', 'Admin Koperasi', 'cooperative', 1],
            ['cooperative_ketua', 'Ketua Koperasi', 'cooperative', 1],
            ['cooperative_bendahara', 'Bendahara Koperasi', 'cooperative', 1],
            ['cooperative_pengawas', 'Pengawas Koperasi', 'cooperative', 1],
            ['cooperative_management', 'Manajemen Koperasi', 'cooperative', 0],
            ['cooperative_member', 'Anggota Koperasi', 'cooperative', 0],
        ];
        foreach ($roles as [$code, $name, $workspace, $system]) {
            $this->execute(
                "INSERT INTO hr_roles (code, name, workspace, is_system, is_active, deleted_at)
                 VALUES (?, ?, ?, ?, 1, NULL)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), workspace = VALUES(workspace), is_active = 1",
                [$code, $name, $workspace, $system]
            );
        }
    }

    private function seedPermissionsFromCatalog(): void
    {
        $path = dirname(__DIR__, 2) . '/router/routes.php';
        if (!is_file($path)) {
            throw new RuntimeException('Registry permission tidak ditemukan: /router/routes.php');
        }
        $routes = (new RouteRegistry(require $path))->all();
        $catalog = [];
        foreach ($routes as $route) {
            $code = $route['permission'] ?? null;
            if (!is_string($code) || $code === '' || $code === 'auth: public') {
                continue;
            }
            $catalog[$code] = [
                'name' => ucwords(str_replace(['.', '_', '-'], ' ', $code)),
                'description' => 'Permission ' . $code,
                'workspace' => (string) ($route['workspace'] ?? (str_starts_with($code, 'coop.') ? 'cooperative' : 'hrd')),
                'module' => explode('.', $code)[1] ?? 'system',
                'group_label' => ucfirst(explode('.', $code)[1] ?? 'system'),
                'risk_level' => (string) ($route['risk'] ?? 'medium'),
                'sort_order' => (string) (($route['risk'] ?? '') === 'critical' ? 0 : 100),
            ];
        }
        $supplementalPath = dirname(__DIR__, 2) . '/router/permissions.php';
        if (is_file($supplementalPath)) {
            foreach (require $supplementalPath as $permission) {
                $code = $permission['code'] ?? null;
                if (!is_string($code) || $code === '' || $code === 'auth: public') {
                    throw new RuntimeException('Permission non-route /router memiliki code tidak valid.');
                }
                if (isset($catalog[$code])) {
                    throw new RuntimeException('Permission non-route duplikat dengan route /router: ' . $code);
                }
                $catalog[$code] = [
                    'name' => ucwords(str_replace(['.', '_', '-'], ' ', $code)),
                    'description' => 'Permission ' . $code,
                    'workspace' => (string) ($permission['workspace'] ?? 'hrd'),
                    'module' => (string) ($permission['module'] ?? (explode('.', $code)[1] ?? 'system')),
                    'group_label' => ucfirst((string) ($permission['module'] ?? (explode('.', $code)[1] ?? 'system'))),
                    'risk_level' => (string) ($permission['risk'] ?? 'medium'),
                    'sort_order' => (string) (($permission['risk'] ?? '') === 'critical' ? 0 : 100),
                ];
            }
        }
        foreach ($catalog as $code => $permission) {
            $this->execute(
                "INSERT INTO hr_permissions (code, name, description, workspace, module, group_label, risk_level, sort_order, is_system, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), workspace = VALUES(workspace), module = VALUES(module), group_label = VALUES(group_label), risk_level = VALUES(risk_level), sort_order = VALUES(sort_order), is_active = 1",
                [$code, $permission['name'], $permission['description'], $permission['workspace'], $permission['module'], $permission['group_label'], $permission['risk_level'], (int) $permission['sort_order']]
            );
        }
        $this->execute("UPDATE hr_permissions SET workspace = 'hrd' WHERE code LIKE 'hrd.%'");
        $this->execute("UPDATE hr_permissions SET workspace = 'cooperative' WHERE code LIKE 'coop.%'");
        $this->execute("UPDATE hr_permissions SET is_active = 0 WHERE code NOT LIKE 'hrd.%' AND code NOT LIKE 'coop.%'");

        $this->execute("INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
            WHERE r.code = 'super_admin' AND p.is_active = 1");
        $this->execute("INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
            SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
            WHERE r.code = 'cooperative_admin' AND p.workspace = 'cooperative' AND p.is_active = 1");
    }

    private function seedBootstrapAssignments(): void
    {
        $this->execute("INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
            SELECT a.idAnggota, r.id, CURRENT_DATE(), NULL, a.idAnggota
            FROM anggota a JOIN hr_roles r ON r.code = 'super_admin'
            WHERE LOWER(a.level) = 'admin'
              AND NOT EXISTS (
                SELECT 1 FROM hr_account_roles ar WHERE ar.idAnggota = a.idAnggota AND ar.role_id = r.id
                  AND ar.effective_until IS NULL
              )");
    }
}
