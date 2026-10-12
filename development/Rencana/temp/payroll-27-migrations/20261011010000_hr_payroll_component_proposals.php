<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollComponentProposals extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_salary_components', 'hr_employee_compensations', 'hr_workflow_definitions', 'hr_workflow_steps', 'hr_audit_logs'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration payroll component proposals membutuhkan tabel {$table}.");
            }
        }

        $this->addColumnIfMissing('hr_salary_components', 'is_system_default', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumnIfMissing('hr_salary_components', 'formula_type', "VARCHAR(40) NOT NULL DEFAULT 'fixed_monthly'");
        $this->addColumnIfMissing('hr_salary_components', 'quantity_source_code', 'VARCHAR(80) NULL');
        $this->addColumnIfMissing('hr_salary_components', 'base_component_code', 'VARCHAR(60) NULL');
        $this->addColumnIfMissing('hr_employee_compensations', 'component_version_id', 'BIGINT UNSIGNED NULL');
        $this->addColumnIfMissing('hr_employee_compensations', 'proposal_id', 'BIGINT UNSIGNED NULL');
        $this->addColumnIfMissing('hr_employee_compensations', 'created_by', 'INT UNSIGNED NULL');
        $this->addColumnIfMissing('hr_employee_compensations', 'approved_by', 'INT UNSIGNED NULL');
        $this->addColumnIfMissing('hr_employee_compensations', 'approved_at', 'DATETIME NULL');

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_salary_component_changes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    proposal_type VARCHAR(32) NOT NULL,
    component_id BIGINT UNSIGNED NULL,
    component_code VARCHAR(60) NULL,
    employee_id BIGINT UNSIGNED NULL,
    version_no INT UNSIGNED NULL,
    effective_from DATE NOT NULL,
    before_payload LONGTEXT NULL,
    payload LONGTEXT NOT NULL,
    source_proposal_id BIGINT UNSIGNED NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'draft',
    requested_by INT UNSIGNED NOT NULL,
    workflow_request_id BIGINT UNSIGNED NULL,
    idempotency_key CHAR(64) NULL,
    idempotency_hash CHAR(64) NULL,
    decided_by INT UNSIGNED NULL,
    decided_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_salary_component_change_version (component_id, version_no),
    UNIQUE KEY uq_hr_salary_component_change_idempotency (idempotency_key),
    UNIQUE KEY uq_hr_salary_component_change_workflow (workflow_request_id),
    KEY idx_hr_salary_component_change_status (status, created_at),
    KEY idx_hr_salary_component_change_employee (employee_id, status, effective_from),
    KEY idx_hr_salary_component_change_component (component_id, status, effective_from),
    KEY idx_hr_salary_component_change_code (component_code, status),
    UNIQUE KEY uq_hr_salary_component_change_source (source_proposal_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute("INSERT IGNORE INTO hr_salary_components (code, name, type, taxable, is_fixed, active, deleted_at, default_amount, category, assignment_mode, calculation_basis, include_in_gross_up, is_system_default, formula_type, quantity_source_code, base_component_code)
            VALUES ('base_salary', 'Gaji Pokok', 'earning', 1, 1, 1, NULL, 0, 'base_salary', 'employee_amount', 'monthly', 0, 1, 'protected_base_salary', 'paid_minutes', NULL),
                   ('position_allowance', 'Tunjangan Jabatan', 'earning', 1, 1, 1, NULL, 0, 'position_allowance', 'employee_amount', 'component', 0, 1, 'protected_position_allowance', NULL, 'base_salary'),
                   ('overtime_rate', 'Tarif Lembur', 'earning', 1, 0, 1, NULL, 0, 'overtime', 'employee_amount', 'hourly', 0, 1, 'protected_overtime_rate', 'approved_overtime_hours_previous_month', NULL),
                   ('attendance_allowance', 'Tunjangan Kehadiran', 'earning', 1, 1, 1, NULL, 0, 'attendance_allowance', 'employee_amount', 'daily', 0, 1, 'protected_attendance_allowance', 'validated_attendance_days', NULL)");

        $this->execute("UPDATE hr_salary_components SET is_system_default=1, active=1, deleted_at=NULL, formula_type='protected_base_salary', quantity_source_code='paid_minutes', base_component_code=NULL, type='earning', category='base_salary', assignment_mode='employee_amount', calculation_basis='monthly', is_fixed=1, include_in_gross_up=0 WHERE code='base_salary'");
        $this->execute("UPDATE hr_salary_components SET is_system_default=1, active=1, deleted_at=NULL, formula_type='protected_position_allowance', quantity_source_code=NULL, base_component_code='base_salary', type='earning', category='position_allowance', assignment_mode='employee_amount', calculation_basis='component', is_fixed=1, include_in_gross_up=0 WHERE code='position_allowance'");
        $this->execute("UPDATE hr_salary_components SET is_system_default=1, active=1, deleted_at=NULL, formula_type='protected_attendance_allowance', quantity_source_code='validated_attendance_days', base_component_code=NULL, type='earning', category='attendance_allowance', assignment_mode='employee_amount', calculation_basis='daily', is_fixed=1, include_in_gross_up=0 WHERE code='attendance_allowance'");
        $this->execute("UPDATE hr_salary_components SET is_system_default=1, active=1, deleted_at=NULL, formula_type='protected_overtime_rate', quantity_source_code='approved_overtime_hours_previous_month', base_component_code=NULL, type='earning', category='overtime', assignment_mode='employee_amount', calculation_basis='hourly', is_fixed=0, include_in_gross_up=0 WHERE code='overtime_rate'");
        $this->execute("UPDATE hr_salary_components SET
            formula_type=CASE
                WHEN calculation_basis='hourly' THEN 'hourly_rate'
                WHEN calculation_basis='daily' THEN 'daily_rate'
                WHEN calculation_basis='component' AND category='position_allowance' THEN 'percentage'
                ELSE 'fixed_monthly'
            END,
            quantity_source_code=NULL,
            base_component_code=CASE WHEN calculation_basis='component' AND category='position_allowance' THEN 'base_salary' ELSE NULL END
            WHERE is_system_default=0");

        $this->migratePositionAllowanceLevelsToRates();
        $this->normalizeProtectedAssignments();

        $this->execute(<<<'SQL'
INSERT IGNORE INTO hr_salary_component_changes
    (proposal_type, component_id, component_code, version_no, effective_from, payload, status, requested_by, created_at)
SELECT 'catalog_version', c.id, c.code, 1, '1900-01-01',
       JSON_OBJECT(
           'code', c.code, 'name', c.name, 'type', c.type, 'taxable', c.taxable,
           'include_in_gross_up', c.include_in_gross_up, 'is_fixed', c.is_fixed,
           'default_amount', c.default_amount, 'category', c.category,
           'assignment_mode', c.assignment_mode, 'calculation_basis', c.calculation_basis,
           'formula_type', c.formula_type, 'quantity_source_code', c.quantity_source_code,
           'base_component_code', c.base_component_code, 'active', c.active
       ), 'approved', 0, CURRENT_TIMESTAMP
FROM hr_salary_components c
SQL);

        $this->execute("UPDATE hr_employee_compensations ec
            JOIN hr_salary_component_changes v ON v.component_id=ec.component_id AND v.proposal_type='catalog_version' AND v.version_no=1
            SET ec.component_version_id=v.id WHERE ec.component_version_id IS NULL");

        $this->execute("INSERT IGNORE INTO hr_workflow_definitions (code, entity_type, version, effective_from, active)
            VALUES ('PAYROLL-COMPONENT-ADMIN-BENDAHARA-KETUA-V1', 'payroll_component_change', 1, CURRENT_DATE(), 1)");
        $this->execute("INSERT IGNORE INTO hr_workflow_steps (definition_id, sequence_no, approver_role_code, action_label)
            SELECT id, 1, 'bendahara', 'Pemeriksaan Bendahara' FROM hr_workflow_definitions WHERE entity_type='payroll_component_change' AND version=1");
        $this->execute("INSERT IGNORE INTO hr_workflow_steps (definition_id, sequence_no, approver_role_code, action_label)
            SELECT id, 2, 'ketua', 'Persetujuan Pimpinan' FROM hr_workflow_definitions WHERE entity_type='payroll_component_change' AND version=1");
    }

    public function down(): void
    {
        $changes = $this->tableExists('hr_salary_component_changes')
            ? (int) $this->query("SELECT COUNT(*) FROM hr_salary_component_changes WHERE proposal_type <> 'catalog_version' OR source_proposal_id IS NOT NULL")->fetchColumn()
            : 0;
        if ($changes > 0) {
            throw new RuntimeException('Migration tidak dapat dibatalkan setelah proposal atau versi komponen dipakai.');
        }

        $versionedAssignments = $this->tableExists('hr_employee_compensations') && $this->columnExists('hr_employee_compensations', 'component_version_id')
            ? (int) $this->query('SELECT COUNT(*) FROM hr_employee_compensations WHERE component_version_id IS NOT NULL')->fetchColumn()
            : 0;
        if ($versionedAssignments > 0) {
            throw new RuntimeException('Migration tidak dapat dibatalkan setelah assignment ditautkan ke versi katalog.');
        }

        $attendanceUsage = (int) $this->query("SELECT COUNT(*) FROM hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id WHERE c.code='attendance_allowance'")->fetchColumn();
        if ($attendanceUsage > 0) {
            throw new RuntimeException('Komponen Tunjangan Kehadiran sudah dipakai assignment dan tidak dapat dihapus saat rollback.');
        }

        $this->execute("DELETE s FROM hr_workflow_steps s JOIN hr_workflow_definitions d ON d.id=s.definition_id WHERE d.entity_type='payroll_component_change' AND d.version=1");
        $this->execute("DELETE FROM hr_workflow_definitions WHERE entity_type='payroll_component_change' AND version=1");
        $this->execute('DROP TABLE IF EXISTS hr_salary_component_changes');
        // Keep the seeded attendance component as legacy data on rollback; deleting a
        // catalog row here could erase data that predated this migration.
        foreach (['component_version_id', 'proposal_id', 'created_by', 'approved_by', 'approved_at'] as $column) {
            if ($this->columnExists('hr_employee_compensations', $column)) {
                $this->execute("ALTER TABLE hr_employee_compensations DROP COLUMN {$column}");
            }
        }
        foreach (['is_system_default', 'formula_type', 'quantity_source_code', 'base_component_code'] as $column) {
            if ($this->columnExists('hr_salary_components', $column)) {
                $this->execute("ALTER TABLE hr_salary_components DROP COLUMN {$column}");
            }
        }
    }

    private function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        if (!$this->columnExists($table, $column)) {
            $this->execute("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',
            [$table, $column]
        )->fetchColumn() > 0;
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        )->fetchColumn() > 0;
    }

    private function migratePositionAllowanceLevelsToRates(): void
    {
        $ambiguousBaseRows = (int) $this->query(<<<'SQL'
SELECT COUNT(*) FROM (
    SELECT p.id, COUNT(b.id) base_matches
    FROM hr_employee_compensations p
    JOIN hr_salary_components pc ON pc.id=p.component_id AND pc.code='position_allowance'
    LEFT JOIN hr_salary_components bc ON bc.code='base_salary'
    LEFT JOIN hr_employee_compensations b
      ON b.employee_id=p.employee_id AND b.component_id=bc.id AND b.status='active'
     AND b.effective_from<=p.effective_from AND COALESCE(b.effective_until,'9999-12-31')>=p.effective_from
    WHERE p.status='active'
    GROUP BY p.id
    HAVING COUNT(b.id)>1
) duplicate_base_assignments
SQL)->fetchColumn();
        if ($ambiguousBaseRows > 0) {
            throw new RuntimeException('Konversi persentase Tunjangan Jabatan dihentikan karena ditemukan lebih dari satu Upah Tetap Awal efektif untuk karyawan yang sama.');
        }

        $unconvertibleRows = (int) $this->query(<<<'SQL'
SELECT COUNT(*) FROM hr_employee_compensations p
JOIN hr_salary_components pc ON pc.id=p.component_id AND pc.code='position_allowance'
LEFT JOIN hr_salary_components bc ON bc.code='base_salary'
LEFT JOIN hr_employee_compensations b
  ON b.employee_id=p.employee_id AND b.component_id=bc.id AND b.status='active'
 AND b.effective_from<=p.effective_from AND COALESCE(b.effective_until,'9999-12-31')>=p.effective_from
WHERE p.status='active' AND p.amount>0 AND (b.id IS NULL OR b.amount<=0)
SQL)->fetchColumn();
        if ($unconvertibleRows > 0) {
            throw new RuntimeException('Konversi Tunjangan Jabatan dihentikan karena ada nominal aktif tanpa Upah Tetap Awal positif pada tanggal efektifnya. Perbaiki assignment sumber sebelum menjalankan migration.');
        }

        $this->execute(<<<'SQL'
CREATE TEMPORARY TABLE tmp_hr_position_allowance_rate_migration AS
SELECT p.id, p.employee_id, p.amount before_amount, p.level_id before_level_id,
       p.formula_key before_formula_key, b.amount base_amount
FROM hr_employee_compensations p
JOIN hr_salary_components pc ON pc.id=p.component_id AND pc.code='position_allowance'
LEFT JOIN hr_salary_components bc ON bc.code='base_salary'
LEFT JOIN hr_employee_compensations b
  ON b.employee_id=p.employee_id AND b.component_id=bc.id AND b.status='active'
 AND b.effective_from<=p.effective_from AND COALESCE(b.effective_until,'9999-12-31')>=p.effective_from
WHERE p.status='active'
SQL);

        $this->execute(<<<'SQL'
UPDATE hr_employee_compensations p
JOIN hr_salary_components pc ON pc.id=p.component_id AND pc.code='position_allowance'
LEFT JOIN hr_salary_components bc ON bc.code='base_salary'
LEFT JOIN hr_employee_compensations b
  ON b.employee_id=p.employee_id AND b.component_id=bc.id AND b.status='active'
 AND b.effective_from<=p.effective_from AND COALESCE(b.effective_until,'9999-12-31')>=p.effective_from
SET p.amount=CASE WHEN b.id IS NULL OR b.amount<=0 THEN 0.00 ELSE ROUND(p.amount*100.0/b.amount,2) END,
    p.level_id=NULL,
    p.formula_key='percentage:base_salary'
WHERE p.status='active'
SQL);

        $this->execute(<<<'SQL'
INSERT INTO hr_audit_logs (actor_id,event_name,aggregate_type,aggregate_id,correlation_id,before_payload,after_payload,created_at)
SELECT 0, 'hr.payroll.component.position_allowance_rate_migrated', 'salary_compensation', p.id, NULL,
       JSON_OBJECT('amount',t.before_amount,'level_id',t.before_level_id,'formula_key',t.before_formula_key),
       JSON_OBJECT('amount',p.amount,'level_id',p.level_id,'formula_key',p.formula_key,'base_salary_amount',t.base_amount),
       CURRENT_TIMESTAMP
FROM tmp_hr_position_allowance_rate_migration t
JOIN hr_employee_compensations p ON p.id=t.id
SQL);
        $this->execute('DROP TEMPORARY TABLE tmp_hr_position_allowance_rate_migration');
    }

    private function normalizeProtectedAssignments(): void
    {
        $this->execute(<<<'SQL'
CREATE TEMPORARY TABLE tmp_hr_protected_assignment_migration AS
SELECT ec.id, ec.level_id before_level_id, ec.formula_key before_formula_key, c.code component_code
FROM hr_employee_compensations ec
JOIN hr_salary_components c ON c.id=ec.component_id
WHERE ec.status='active' AND c.code IN ('base_salary','attendance_allowance','overtime_rate')
SQL);

        $this->execute(<<<'SQL'
UPDATE hr_employee_compensations ec
JOIN hr_salary_components c ON c.id=ec.component_id
SET ec.level_id=NULL,
    ec.formula_key=CASE c.code
        WHEN 'base_salary' THEN 'protected_base_salary'
        WHEN 'attendance_allowance' THEN 'protected_attendance_allowance'
        WHEN 'overtime_rate' THEN 'protected_overtime_rate'
    END
WHERE ec.status='active' AND c.code IN ('base_salary','attendance_allowance','overtime_rate')
SQL);

        $this->execute(<<<'SQL'
INSERT INTO hr_audit_logs (actor_id,event_name,aggregate_type,aggregate_id,correlation_id,before_payload,after_payload,created_at)
SELECT 0, 'hr.payroll.component.protected_assignment_migrated', 'salary_compensation', ec.id, NULL,
       JSON_OBJECT('level_id',t.before_level_id,'formula_key',t.before_formula_key),
       JSON_OBJECT('level_id',ec.level_id,'formula_key',ec.formula_key,'component_code',t.component_code),
       CURRENT_TIMESTAMP
FROM tmp_hr_protected_assignment_migration t
JOIN hr_employee_compensations ec ON ec.id=t.id
SQL);
        $this->execute('DROP TEMPORARY TABLE tmp_hr_protected_assignment_migration');
    }
}
