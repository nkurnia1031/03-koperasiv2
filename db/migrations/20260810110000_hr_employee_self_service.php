<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrEmployeeSelfService extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(
            'INSERT IGNORE INTO hr_permissions (code, name, description) VALUES (?, ?, ?)',
            ['hrd.ess.self', 'Akses beranda pribadi HRIS', 'Melihat ringkasan data HRD milik sendiri']
        );

        foreach (['employee', 'manager', 'super_admin'] as $role) {
            $this->execute(
                'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id) '
                . 'SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code = ? AND p.code = ?',
                [$role, 'hrd.ess.self']
            );
        }
    }

    public function down(): void
    {
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE p.code = 'hrd.ess.self'"
        );
        $this->execute("DELETE FROM hr_permissions WHERE code = 'hrd.ess.self'");
    }
}
