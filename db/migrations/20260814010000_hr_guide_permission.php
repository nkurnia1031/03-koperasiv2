<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrGuidePermission extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("INSERT IGNORE INTO hr_permissions (code, name, description) VALUES ('hrd.guide.view', 'Lihat panduan HRIS', 'Membuka panduan penggunaan HRIS dan alur demo')");
        $this->execute("INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
            SELECT r.id, p.id
            FROM hr_roles r CROSS JOIN hr_permissions p
            WHERE p.code = 'hrd.guide.view'
              AND (r.workspace = 'hrd' OR r.workspace = 'global')");
    }

    public function down(): void
    {
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE p.code = 'hrd.guide.view'");
        $this->execute("DELETE FROM hr_permissions WHERE code = 'hrd.guide.view'");
    }
}
