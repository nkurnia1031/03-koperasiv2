<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use router\RouteRegistry;

final class AccessSuratKuasaMemberApproval extends AbstractMigration
{
    /** @var list<string> */
    private const LEGACY_MEMBER_MANAGE_ROLES = [
        'cooperative_bendahara_1',
        'cooperative_bendahara_2',
        'cooperative_ketua',
        'cooperative_management',
        'cooperative_member',
        'cooperative_pengawas',
        'cooperative_sekretaris',
        'cooperative_wakil_ketua',
    ];

    public function up(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Migration persetujuan Surat Kuasa membutuhkan tabel ' . $table . '.');
            }
        }

        $routesPath = dirname(__DIR__, 2) . '/router/routes.php';
        if (!is_file($routesPath)) {
            throw new RuntimeException('Registry route-permission tidak ditemukan: /router/routes.php.');
        }

        $route = null;
        foreach ((new RouteRegistry(require $routesPath))->all() as $candidate) {
            if (($candidate['route'] ?? null) === 'SuratKuasaOnline-MemberApprove') {
                $route = $candidate;
                break;
            }
        }

        if ($route === null || ($route['permission'] ?? null) !== 'coop.proxy.approve') {
            throw new RuntimeException('Route persetujuan anggota harus memakai permission coop.proxy.approve.');
        }

        $permission = (string) $route['permission'];
        $risk = in_array($route['risk'] ?? null, ['low', 'medium', 'high', 'critical'], true)
            ? (string) $route['risk']
            : 'medium';
        $this->execute(
            'INSERT INTO hr_permissions
                (code,name,description,workspace,module,group_label,risk_level,sort_order,is_system,is_active)
             VALUES (?,?,?,?,?,?,?,?,1,1)
             ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),
                workspace=VALUES(workspace),module=VALUES(module),group_label=VALUES(group_label),
                risk_level=VALUES(risk_level),sort_order=VALUES(sort_order),is_system=1,is_active=1',
            [
                $permission,
                'Persetujuan Surat Kuasa Anggota',
                'Anggota menyetujui surat kuasa campaign miliknya sendiri.',
                'cooperative',
                'proxy',
                'Surat Kuasa',
                $risk,
                100,
            ]
        );

        foreach (($route['default_role_codes'] ?? []) as $roleCode) {
            $this->execute(
                'INSERT IGNORE INTO hr_role_permissions (role_id,permission_id)
                 SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p
                 WHERE r.code=? AND r.is_active=1 AND r.deleted_at IS NULL
                   AND p.code=? AND p.is_active=1',
                [(string) $roleCode, $permission]
            );
        }

        $placeholders = implode(',', array_fill(0, count(self::LEGACY_MEMBER_MANAGE_ROLES), '?'));
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp
             JOIN hr_roles r ON r.id=rp.role_id
             JOIN hr_permissions p ON p.id=rp.permission_id
             WHERE p.code='coop.proxy.manage' AND r.code IN ({$placeholders})",
            self::LEGACY_MEMBER_MANAGE_ROLES
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Grant Role & Akses dapat sudah diedit; rollback otomatis dapat mencabut permission dan memulihkan grant lama yang tidak lagi sesuai.'
        );
    }
}
