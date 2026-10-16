<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use router\RouteRegistry;

final class AccessCorrespondencePermissionScopes extends AbstractMigration
{
    private const PERMISSIONS = [
        'coop.correspondence.view',
        'coop.correspondence.manage',
        'coop.correspondence.export',
        'coop.proxy.view',
        'coop.proxy.manage',
        'coop.proxy.export',
        'coop.proxy.delete',
    ];

    public function up(): void
    {
        $this->assertPrerequisites();
        $this->seedRoutePermissions();
        $this->restrictMemberScope();
    }

    public function down(): void
    {
        if (!$this->hasTable('hr_roles') || !$this->hasTable('hr_role_permissions')) {
            return;
        }

        // Pulihkan mapping legacy anggota sebelum rollout Surat diaktifkan.
        $this->execute(
            "INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id
             FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = 'cooperative_member'
               AND p.code IN (
                 'coop.correspondence.view', 'coop.correspondence.manage',
                 'coop.correspondence.export', 'coop.proxy.view',
                 'coop.proxy.manage', 'coop.proxy.export', 'coop.proxy.delete'
               )"
        );
    }

    private function assertPrerequisites(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException("Prasyarat permission surat tidak ditemukan: {$table}");
            }
        }
    }

    private function seedRoutePermissions(): void
    {
        $routePath = dirname(__DIR__, 2) . '/router/routes.php';
        if (!is_file($routePath)) {
            throw new RuntimeException('Registry route-permission surat tidak ditemukan.');
        }

        $routes = (new RouteRegistry(require $routePath))->all();
        foreach ($routes as $route) {
            if (($route['workspace'] ?? '') !== 'cooperative') {
                continue;
            }

            $permission = $route['permission'] ?? null;
            if (!is_string($permission) || !in_array($permission, self::PERMISSIONS, true)) {
                continue;
            }

            foreach (($route['default_role_codes'] ?? []) as $roleCode) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
                     SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
                     WHERE r.code = ? AND p.code = ? AND p.is_active = 1',
                    [$roleCode, $permission]
                );
            }
        }
    }

    private function restrictMemberScope(): void
    {
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp
             JOIN hr_roles r ON r.id = rp.role_id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE r.code = 'cooperative_member'
               AND p.code IN (
                 'coop.correspondence.manage', 'coop.correspondence.export',
                 'coop.proxy.export', 'coop.proxy.delete'
               )"
        );
    }

}
