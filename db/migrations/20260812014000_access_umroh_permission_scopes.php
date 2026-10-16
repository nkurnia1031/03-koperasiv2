<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use router\RouteRegistry;

final class AccessUmrohPermissionScopes extends AbstractMigration
{
    /** @var array<string, array{0: string, 1: string, 2: string, 3: int}> */
    private const PERMISSIONS = [
        'coop.umroh.member.view' => [
            'Lihat data Umroh pribadi',
            'Melihat detail tiket dan proses Umroh milik akun sendiri.',
            'low',
            710,
        ],
        'coop.umroh.member.manage' => [
            'Kelola pengajuan Umroh pribadi',
            'Membuat komitmen, tiket, dan pesan Umroh untuk akun sendiri.',
            'medium',
            720,
        ],
        'coop.umroh.member.approve' => [
            'Setujui proposal Umroh pribadi',
            'Menyetujui atau menolak proposal tiket Umroh milik akun sendiri.',
            'high',
            730,
        ],
        'coop.umroh.brochure.view' => [
            'Lihat brosur paket Umroh',
            'Mengunduh brosur paket Umroh yang tersedia untuk transaksi baru.',
            'low',
            740,
        ],
    ];

    public function up(): void
    {
        $this->assertPrerequisites();
        $this->seedPermissions();
        $this->seedRoutePermissions();
        $this->revokeBroadMemberPermissions();
    }

    public function down(): void
    {
        if (!$this->hasTable('hr_permissions')) {
            return;
        }

        $codes = array_keys(self::PERMISSIONS);
        $placeholders = implode(',', array_fill(0, count($codes), '?'));
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE p.code IN ({$placeholders})",
            $codes
        );
        $this->execute("DELETE FROM hr_permissions WHERE code IN ({$placeholders})", $codes);

        // Mengembalikan mapping lama hanya untuk fase rollback sebelum rollout Umroh.
        if ($this->hasTable('hr_roles') && $this->hasTable('hr_role_permissions')) {
            $this->execute(
                "INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
                 SELECT r.id, p.id
                 FROM hr_roles r CROSS JOIN hr_permissions p
                 WHERE r.code = 'cooperative_member'
                   AND p.code IN ('coop.umroh.manage', 'coop.umroh.approve', 'coop.umroh.export')"
            );
        }
    }

    private function assertPrerequisites(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException("Prasyarat permission Umroh tidak ditemukan: {$table}");
            }
        }
    }

    private function seedPermissions(): void
    {
        foreach (self::PERMISSIONS as $code => [$name, $description, $risk, $sortOrder]) {
            $this->execute(
                "INSERT INTO hr_permissions
                    (code, name, description, workspace, module, group_label, risk_level, sort_order, is_system, is_active)
                 VALUES (?, ?, ?, 'cooperative', 'umroh', 'Umroh', ?, ?, 1, 1)
                 ON DUPLICATE KEY UPDATE
                    name = VALUES(name), description = VALUES(description), workspace = VALUES(workspace),
                    module = VALUES(module), group_label = VALUES(group_label), risk_level = VALUES(risk_level),
                    sort_order = VALUES(sort_order), is_active = 1",
                [$code, $name, $description, $risk, $sortOrder]
            );
        }
    }

    private function seedRoutePermissions(): void
    {
        $routePath = dirname(__DIR__, 2) . '/router/routes.php';
        if (!is_file($routePath)) {
            throw new RuntimeException('Registry route-permission Umroh tidak ditemukan.');
        }

        $routes = (new RouteRegistry(require $routePath))->all();
        foreach ($routes as $route) {
            $permission = $route['permission'] ?? null;
            if (!is_string($permission) || !array_key_exists($permission, self::PERMISSIONS)) {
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

    private function revokeBroadMemberPermissions(): void
    {
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp
             JOIN hr_roles r ON r.id = rp.role_id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE r.code = 'cooperative_member'
               AND p.code IN ('coop.umroh.manage', 'coop.umroh.approve', 'coop.umroh.export')"
        );
    }

}
