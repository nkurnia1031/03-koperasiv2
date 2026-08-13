<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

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
        $matrixPath = dirname(__DIR__, 2) . '/Rencana/ACCESS/route-permission-matrix.php';
        if (!is_file($matrixPath)) {
            throw new RuntimeException('Katalog route-permission surat tidak ditemukan.');
        }

        $matrix = require $matrixPath;
        foreach (($matrix['routes'] ?? []) as $route) {
            if (!is_array($route) || ($route['workspace'] ?? '') !== 'cooperative') {
                continue;
            }

            $permission = $route['permission'] ?? null;
            if (!is_string($permission) || !in_array($permission, self::PERMISSIONS, true)) {
                continue;
            }

            foreach (($route['legacy_roles'] ?? []) as $legacyRole) {
                $roleCode = $this->roleCodeForLegacy((string) $legacyRole);
                if ($roleCode === null) {
                    continue;
                }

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

    private function roleCodeForLegacy(string $legacyRole): ?string
    {
        return match (strtolower(trim($legacyRole))) {
            'admin' => 'cooperative_admin',
            'ketua' => 'cooperative_ketua',
            'wakil ketua' => 'cooperative_wakil_ketua',
            'sekretaris' => 'cooperative_sekretaris',
            'bendahara i' => 'cooperative_bendahara_1',
            'bendahara ii' => 'cooperative_bendahara_2',
            'bendahara' => 'cooperative_bendahara',
            'pengawas' => 'cooperative_pengawas',
            'manajemen', 'management' => 'cooperative_management',
            'anggota' => 'cooperative_member',
            default => null,
        };
    }
}
