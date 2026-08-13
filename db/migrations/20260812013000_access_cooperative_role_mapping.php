<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AccessCooperativeRoleMapping extends AbstractMigration
{
    /** @var array<string, array{0: string, 1: string, 2: int}> */
    private const ROLES = [
        'cooperative_admin' => ['Admin Koperasi', 'cooperative', 1],
        'cooperative_ketua' => ['Ketua Koperasi', 'cooperative', 1],
        'cooperative_wakil_ketua' => ['Wakil Ketua Koperasi', 'cooperative', 1],
        'cooperative_sekretaris' => ['Sekretaris Koperasi', 'cooperative', 1],
        'cooperative_bendahara_1' => ['Bendahara I Koperasi', 'cooperative', 1],
        'cooperative_bendahara_2' => ['Bendahara II Koperasi', 'cooperative', 1],
        'cooperative_bendahara' => ['Bendahara Koperasi', 'cooperative', 1],
        'cooperative_pengawas' => ['Pengawas Koperasi', 'cooperative', 1],
        'cooperative_management' => ['Manajemen Koperasi', 'cooperative', 0],
        'cooperative_member' => ['Anggota Koperasi', 'cooperative', 0],
    ];

    public function up(): void
    {
        $this->assertPrerequisites();
        $this->seedRoles();
        $this->seedRolePermissions();
        $this->seedAccountAssignments();
    }

    public function down(): void
    {
        if (!$this->hasTable('hr_roles')) {
            return;
        }

        foreach (array_keys(self::ROLES) as $roleCode) {
            // Jangan mencabut assignment akun saat rollback. Assignment adalah
            // data administrasi dan harus dipertahankan untuk audit/restore.
            $this->execute(
                'DELETE rp FROM hr_role_permissions rp JOIN hr_roles r ON r.id = rp.role_id
                 WHERE r.code = ?',
                [$roleCode]
            );
            $this->execute(
                'DELETE r FROM hr_roles r
                 WHERE r.code = ? AND NOT EXISTS (
                    SELECT 1 FROM hr_account_roles ar WHERE ar.role_id = r.id
                 )',
                [$roleCode]
            );
        }
    }

    private function assertPrerequisites(): void
    {
        foreach (['anggota', 'hr_roles', 'hr_permissions', 'hr_role_permissions', 'hr_account_roles'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException("Prasyarat migrasi akses tidak ditemukan: {$table}");
            }
        }
    }

    private function seedRoles(): void
    {
        foreach (self::ROLES as $code => [$name, $workspace, $isSystem]) {
            $this->execute(
                'INSERT INTO hr_roles (code, name, workspace, is_system, is_active, deleted_at)
                 VALUES (?, ?, ?, ?, 1, NULL)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), workspace = VALUES(workspace), is_active = 1',
                [$code, $name, $workspace, $isSystem]
            );
        }
    }

    private function seedRolePermissions(): void
    {
        $path = dirname(__DIR__, 2) . '/Rencana/ACCESS/route-permission-matrix.php';
        if (!is_file($path)) {
            throw new RuntimeException('Katalog route-permission tidak ditemukan.');
        }

        $matrix = require $path;
        foreach (($matrix['routes'] ?? []) as $route) {
            if (!is_array($route) || ($route['workspace'] ?? '') !== 'cooperative') {
                continue;
            }
            if (($route['status'] ?? '') === 'blocked') {
                continue;
            }

            $permission = $route['permission'] ?? null;
            if (!is_string($permission) || $permission === '' || $permission === 'auth: public') {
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

    private function seedAccountAssignments(): void
    {
        $mapping = [
            'admin' => ['cooperative_admin', false],
            'ketua' => ['cooperative_ketua', false],
            'wakil ketua' => ['cooperative_wakil_ketua', false],
            'sekretaris' => ['cooperative_sekretaris', false],
            'bendahara i' => ['cooperative_bendahara_1', false],
            'bendahara ii' => ['cooperative_bendahara_2', false],
            'bendahara' => ['cooperative_bendahara', false],
            'pengawas' => ['cooperative_pengawas', false],
            'manajemen' => ['cooperative_management', false],
            'management' => ['cooperative_management', false],
            'anggota' => ['cooperative_member', true],
        ];

        foreach ($mapping as $level => [$roleCode, $requiresMembership]) {
            $membershipClause = $requiresMembership
                ? " AND a.noAnggota IS NOT NULL AND TRIM(a.noAnggota) <> ''"
                : '';
            $this->execute(
                "INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
                 SELECT a.idAnggota, r.id, CURRENT_DATE(), NULL, a.idAnggota
                 FROM anggota a JOIN hr_roles r ON r.code = ?
                 WHERE LOWER(TRIM(a.level)) = ?{$membershipClause}
                   AND NOT EXISTS (
                       SELECT 1 FROM hr_account_roles ar
                       WHERE ar.idAnggota = a.idAnggota AND ar.role_id = r.id
                         AND ar.effective_until IS NULL
                   )",
                [$roleCode, $level]
            );
        }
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
