<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CooperativeAccessManager extends AbstractMigration
{
    private const ROLE_CODE = 'cooperative_access_manager';
    private const PERMISSION_CODE = 'coop.access.manage';

    public function up(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions', 'hr_account_roles'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Migration pengelola akses Koperasi membutuhkan tabel RBAC: ' . $table);
            }
        }

        $this->getOutput()?->writeln('[DEBUG-payroll-2501] phase=permission_upsert');
        $this->execute(
            "INSERT INTO hr_permissions (code, name, description, workspace, module, group_label, risk_level, sort_order, is_system, is_active)
             VALUES (?, ?, ?, 'cooperative', 'access', 'Role & Akses Koperasi', 'critical', 10, 1, 1)
             ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), workspace = VALUES(workspace), module = VALUES(module), group_label = VALUES(group_label), risk_level = VALUES(risk_level), sort_order = VALUES(sort_order), is_system = 1, is_active = 1",
            [self::PERMISSION_CODE, 'Kelola Akses Koperasi', 'Membuka pengelolaan role, permission, assignment, dan audit Koperasi.']
        );

        $this->getOutput()?->writeln('[DEBUG-payroll-2501] phase=role_seed');
        $this->execute(
            "INSERT IGNORE INTO hr_roles (code, name, workspace, is_system, is_active, deleted_at)
             VALUES (?, 'Admin Pengelola Akses Koperasi', 'cooperative', 1, 1, NULL)",
            [self::ROLE_CODE]
        );
        $this->getOutput()?->writeln('[DEBUG-payroll-2501] phase=role_validation');
        $role = $this->query(
            'SELECT workspace, is_system FROM hr_roles WHERE code = ?',
            [self::ROLE_CODE]
        )->fetch();
        if ($role === false || (string) $role['workspace'] !== 'cooperative' || (int) $role['is_system'] !== 1) {
            throw new RuntimeException('Kode role cooperative_access_manager sudah dipakai oleh role yang bukan sistem Koperasi.');
        }

        $this->getOutput()?->writeln('[DEBUG-payroll-2501] phase=cooperative_grants');
        $this->execute(
            "INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = ? AND p.workspace = 'cooperative' AND p.is_active = 1
               AND p.code NOT IN ('coop.access.manage', 'coop.system.migration', 'coop.member.impersonate')",
            [self::ROLE_CODE]
        );
        $this->getOutput()?->writeln('[DEBUG-payroll-2501] phase=manager_grant');
        $this->execute(
            "INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code IN ('super_admin', ?) AND p.code = ? AND p.is_active = 1",
            [self::ROLE_CODE, self::PERMISSION_CODE]
        );
    }

    public function down(): void
    {
        if (!$this->hasTable('hr_roles') || !$this->hasTable('hr_permissions') || !$this->hasTable('hr_role_permissions')) {
            return;
        }

        $this->execute(
            'DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE p.code = ?',
            [self::PERMISSION_CODE]
        );
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp JOIN hr_roles r ON r.id = rp.role_id WHERE r.code = ?",
            [self::ROLE_CODE]
        );
        $this->execute(
            "UPDATE hr_roles SET is_active = 0, deleted_at = CURRENT_TIMESTAMP WHERE code = ? AND is_system = 1",
            [self::ROLE_CODE]
        );
        $this->execute('DELETE FROM hr_permissions WHERE code = ?', [self::PERMISSION_CODE]);
    }
}
