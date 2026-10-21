<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AccessMemberDirectoryDynamicGrants extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Migrasi grant direktori anggota membutuhkan tabel ' . $table . '.');
            }
        }

        $this->execute(
            "INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT old_grant.role_id, directory_permission.id
             FROM hr_role_permissions old_grant
             JOIN hr_permissions old_permission ON old_permission.id = old_grant.permission_id
             JOIN hr_permissions directory_permission
               ON directory_permission.code = 'coop.member.directory.view'
              AND directory_permission.workspace = 'cooperative'
              AND directory_permission.is_active = 1
             JOIN hr_roles role ON role.id = old_grant.role_id
             WHERE old_permission.code = 'coop.member.view'
               AND old_permission.workspace = 'cooperative'
               AND old_permission.is_active = 1
               AND role.code <> 'cooperative_member'
               AND role.workspace IN ('cooperative', 'global')"
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Grant role bersifat dinamis; rollback otomatis dapat mencabut izin direktori yang diberikan kemudian.'
        );
    }
}
