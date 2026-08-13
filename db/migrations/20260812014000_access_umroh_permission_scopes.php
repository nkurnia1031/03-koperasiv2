<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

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
        $matrixPath = dirname(__DIR__, 2) . '/Rencana/ACCESS/route-permission-matrix.php';
        if (!is_file($matrixPath)) {
            throw new RuntimeException('Katalog route-permission Umroh tidak ditemukan.');
        }

        $matrix = require $matrixPath;
        foreach (($matrix['routes'] ?? []) as $route) {
            $permission = is_array($route) ? ($route['permission'] ?? null) : null;
            if (!is_string($permission) || !array_key_exists($permission, self::PERMISSIONS)) {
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
