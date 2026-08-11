<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollBendaharaAudit extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(
            'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = ? AND p.code = ?',
            ['bendahara', 'hrd.payroll.prepare']
        );
    }

    public function down(): void
    {
        $this->execute(
            'DELETE rp FROM hr_role_permissions rp
             JOIN hr_roles r ON r.id = rp.role_id
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE r.code = ? AND p.code = ?',
            ['bendahara', 'hrd.payroll.prepare']
        );
    }
}
