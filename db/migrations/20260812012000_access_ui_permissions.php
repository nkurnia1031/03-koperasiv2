<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AccessUiPermissions extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('hr_permissions') || !$this->hasTable('hr_roles') || !$this->hasTable('hr_role_permissions')) {
            throw new RuntimeException('Migration Role & Akses membutuhkan tabel HRD RBAC terlebih dahulu. Jalankan migration identitas dan fondasi dynamic RBAC.');
        }

        $permissions = [
            ['access.role.view', 'Lihat Role & Akses', 'Melihat role, permission, dan assignment.', 'low', 10],
            ['access.role.manage', 'Kelola Role', 'Membuat, mengubah, mengarsipkan, dan memulihkan role.', 'critical', 20],
            ['access.permission.view', 'Lihat Katalog Permission', 'Melihat permission yang boleh didelegasikan.', 'low', 30],
            ['access.assignment.manage', 'Kelola Assignment', 'Memberikan dan mencabut role dari akun.', 'critical', 40],
            ['access.audit.view', 'Lihat Audit Akses', 'Melihat perubahan role, permission, dan assignment.', 'high', 50],
        ];

        foreach ($permissions as [$code, $name, $description, $risk, $sortOrder]) {
            $this->execute(
                "INSERT INTO hr_permissions (code, name, description, workspace, module, group_label, risk_level, sort_order, is_system, is_active)
                 VALUES (?, ?, ?, 'global', 'access', 'Role & Akses', ?, ?, 1, 1)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), workspace = VALUES(workspace), module = VALUES(module), group_label = VALUES(group_label), risk_level = VALUES(risk_level), sort_order = VALUES(sort_order), is_active = 1",
                [$code, $name, $description, $risk, $sortOrder]
            );
        }

        $this->execute(
            "INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = 'super_admin' AND p.code IN ('access.role.view', 'access.role.manage', 'access.permission.view', 'access.assignment.manage', 'access.audit.view')"
        );
    }

    public function down(): void
    {
        if (!$this->hasTable('hr_permissions')) {
            return;
        }

        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE p.code IN ('access.role.view', 'access.role.manage', 'access.permission.view', 'access.assignment.manage', 'access.audit.view')");
        $this->execute("DELETE FROM hr_permissions WHERE code IN ('access.role.view', 'access.role.manage', 'access.permission.view', 'access.assignment.manage', 'access.audit.view')");
    }
}
