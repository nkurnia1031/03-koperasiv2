<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AccessVerifiedCooperativeMemberAssignments extends AbstractMigration
{
    public function up(): void
    {
        foreach (['anggota', 'verifikasi', 'hr_roles', 'hr_account_roles'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Backfill role anggota membutuhkan tabel ' . $table . '.');
            }
        }

        $role = $this->query(
            "SELECT id FROM hr_roles
             WHERE code = 'cooperative_member' AND workspace = 'cooperative'
               AND is_active = 1
               AND (deleted_at IS NULL OR CAST(deleted_at AS CHAR) = '0000-00-00 00:00:00')
             LIMIT 1"
        )->fetchColumn();
        if ($role === false) {
            throw new RuntimeException('Role koperasi anggota aktif tidak ditemukan.');
        }

        $this->execute(
            "INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
             SELECT DISTINCT a.idAnggota, member_role.id, CURRENT_DATE(), NULL, a.idAnggota
             FROM anggota a
             JOIN verifikasi verified ON verified.idAnggota = a.idAnggota
             JOIN hr_roles member_role
               ON member_role.code = 'cooperative_member'
              AND member_role.workspace = 'cooperative'
              AND member_role.is_active = 1
              AND (member_role.deleted_at IS NULL OR CAST(member_role.deleted_at AS CHAR) = '0000-00-00 00:00:00')
             WHERE COALESCE(TRIM(a.noAnggota), '') <> ''
               AND LOWER(TRIM(COALESCE(a.level, ''))) = 'anggota'
               AND LOWER(TRIM(COALESCE(a.status, ''))) = 'aktif'
               AND NOT EXISTS (
                   SELECT 1 FROM hr_account_roles history
                   WHERE history.idAnggota = a.idAnggota AND history.role_id = member_role.id
               )
               AND NOT EXISTS (
                   SELECT 1
                   FROM hr_account_roles other_assignment
                   JOIN hr_roles other_role ON other_role.id = other_assignment.role_id
                   WHERE other_assignment.idAnggota = a.idAnggota
                     AND other_role.code <> 'cooperative_member'
                     AND other_role.workspace IN ('cooperative', 'global')
                     AND other_role.is_active = 1
                     AND (other_role.deleted_at IS NULL OR CAST(other_role.deleted_at AS CHAR) = '0000-00-00 00:00:00')
                     AND other_assignment.effective_from <= CURRENT_DATE()
                     AND (other_assignment.effective_until IS NULL OR other_assignment.effective_until >= CURRENT_DATE())
               )"
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Assignment role dapat sudah berubah dinamis; rollback otomatis berisiko mengubah akses yang disengaja.'
        );
    }
}
