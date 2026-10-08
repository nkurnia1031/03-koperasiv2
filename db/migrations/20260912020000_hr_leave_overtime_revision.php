<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrLeaveOvertimeRevision extends AbstractMigration
{
    public function up(): void
    {
        // Jenis sakit dan tanpa upah sekarang diajukan sebagai izin. Data lama tetap
        // disimpan untuk menjaga histori dan foreign key laporan.
        $this->execute("UPDATE hr_leave_types SET active=0, deleted_at=COALESCE(deleted_at, NOW()) WHERE code IN ('sick','unpaid')");

        if (!$this->table('hr_permission_requests')->hasColumn('payroll_status')) {
            $this->execute("ALTER TABLE hr_permission_requests ADD COLUMN payroll_status VARCHAR(20) NOT NULL DEFAULT 'pending' AFTER status");
        }
        // Canonicalize legacy labels so payroll treats old absent permissions
        // with the same semantics as the new Izin tanpa upah.
        $this->execute("UPDATE hr_permission_requests SET kind='unpaid' WHERE kind='absent'");
        $this->execute("UPDATE hr_permission_requests SET kind='early_leave' WHERE kind='early'");
        $this->execute("UPDATE hr_permission_requests SET payroll_status='valid' WHERE status='approved' AND payroll_status='pending'");
        $this->execute("UPDATE hr_permission_requests SET payroll_status='invalid' WHERE status IN ('rejected','returned') AND payroll_status='pending'");

        if (!$this->table('hr_overtime_requests')->hasColumn('justification_codes')) {
            $this->execute("ALTER TABLE hr_overtime_requests ADD COLUMN justification_codes TEXT NULL AFTER reason");
        }
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_overtime_justifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(60) NOT NULL,
    label VARCHAR(160) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_overtime_justification_code (code),
    KEY idx_hr_overtime_justification_active (active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        foreach ([
            ['operasional', 'Kebutuhan operasional', 10],
            ['target', 'Penyelesaian target pekerjaan', 20],
            ['mendesak', 'Pekerjaan mendesak', 30],
        ] as [$code, $label, $sort]) {
            $this->execute('INSERT IGNORE INTO hr_overtime_justifications (code, label, sort_order) VALUES (?, ?, ?)', [$code, $label, $sort]);
        }

        // Versi baru hanya dipakai untuk pengajuan setelah revisi. Definisi lama
        // sengaja dipertahankan agar approval yang sedang berjalan tetap terbaca.
        $definitions = [
            ['LEAVE-V2-ADMIN-KETUA', 'leave'],
            ['PERMISSION-V2-ADMIN-KETUA', 'permission'],
        ];
        foreach ($definitions as [$code, $entity]) {
            $this->execute(
                'INSERT IGNORE INTO hr_workflow_definitions (code, entity_type, version, effective_from) VALUES (?, ?, 2, ?)',
                [$code, $entity, '2026-09-12']
            );
        }
        foreach ([
            ['super_admin', 'Validasi Admin HRD'],
            ['ketua', 'Validasi Ketua'],
        ] as $sequence => [$role, $label]) {
            $this->execute(
                'INSERT IGNORE INTO hr_workflow_steps (definition_id, sequence_no, approver_role_code, action_label) SELECT id, ?, ?, ? FROM hr_workflow_definitions WHERE entity_type IN (\'leave\', \'permission\') AND version=2',
                [$sequence + 1, $role, $label]
            );
        }

        foreach (['super_admin', 'ketua'] as $role) {
            foreach (['hrd.leave.manage', 'hrd.permission.manage'] as $permission) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id) SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?',
                    [$role, $permission]
                );
            }
        }
    }

    public function down(): void
    {
        $this->execute("UPDATE hr_leave_types SET active=1, deleted_at=NULL WHERE code IN ('sick','unpaid')");
        $this->execute("DELETE s FROM hr_workflow_steps s JOIN hr_workflow_definitions d ON d.id=s.definition_id WHERE d.version=2 AND d.entity_type IN ('leave','permission')");
        $this->execute("DELETE FROM hr_workflow_definitions WHERE version=2 AND entity_type IN ('leave','permission')");
        if ($this->table('hr_overtime_requests')->hasColumn('justification_codes')) {
            $this->execute('ALTER TABLE hr_overtime_requests DROP COLUMN justification_codes');
        }
        $this->execute('DROP TABLE IF EXISTS hr_overtime_justifications');
        if ($this->table('hr_permission_requests')->hasColumn('payroll_status')) {
            $this->execute('ALTER TABLE hr_permission_requests DROP COLUMN payroll_status');
        }
    }
}
