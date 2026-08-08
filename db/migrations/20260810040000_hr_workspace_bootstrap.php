<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrWorkspaceBootstrap extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("INSERT IGNORE INTO hr_permissions (code, name, description) VALUES ('hrd.workspace.switch', 'Pindah workspace', 'Berpindah antara workspace koperasi dan HRD')");
        $this->execute("INSERT IGNORE INTO hr_role_permissions (role_id, permission_id) SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code = 'super_admin' AND p.code = 'hrd.workspace.switch'");
        $this->execute("INSERT IGNORE INTO hr_account_roles (idAnggota, role_id, effective_from, assigned_by) SELECT a.idAnggota, r.id, CURRENT_DATE(), a.idAnggota FROM anggota a JOIN hr_roles r ON r.code = 'super_admin' WHERE LOWER(a.level) = 'admin'");
    }

    public function down(): void
    {
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_roles r ON r.id = rp.role_id JOIN hr_permissions p ON p.id = rp.permission_id WHERE r.code = 'super_admin' AND p.code = 'hrd.workspace.switch'");
        $this->execute("DELETE FROM hr_permissions WHERE code = 'hrd.workspace.switch'");
    }
}
