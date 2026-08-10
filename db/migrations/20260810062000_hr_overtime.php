<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrOvertime extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_overtime_rules (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(60) NOT NULL, name VARCHAR(120) NOT NULL,
    base_component VARCHAR(40) NOT NULL DEFAULT 'base_plus_fixed', divisor DECIMAL(8,2) NOT NULL DEFAULT 173,
    multiplier DECIMAL(6,3) NOT NULL DEFAULT 1.500, rounding_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    minimum_minutes SMALLINT UNSIGNED NULL, maximum_minutes SMALLINT UNSIGNED NULL, maximum_minutes_per_month SMALLINT UNSIGNED NULL DEFAULT 3600,
    effective_from DATE NOT NULL, effective_until DATE NULL, active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_overtime_rule_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_overtime_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, request_number VARCHAR(50) NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL, work_date DATE NOT NULL, planned_start DATETIME NOT NULL,
    planned_end DATETIME NOT NULL, actual_minutes INT UNSIGNED NULL, reason TEXT NOT NULL, project VARCHAR(160) NULL,
    attendance_id BIGINT UNSIGNED NULL, status VARCHAR(30) NOT NULL DEFAULT 'draft',
    approval_request_id BIGINT UNSIGNED NULL, submitted_at DATETIME NULL, approved_at DATETIME NULL,
    cancelled_at DATETIME NULL, created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_overtime_request_number (request_number),
    KEY idx_hr_overtime_employee_date (employee_id, work_date),
    CONSTRAINT fk_hr_overtime_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_overtime_attendance FOREIGN KEY (attendance_id) REFERENCES hr_attendances(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_overtime_calculations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, overtime_id BIGINT UNSIGNED NOT NULL,
    rule_snapshot JSON NOT NULL, eligible_minutes INT UNSIGNED NOT NULL DEFAULT 0,
    base_amount DECIMAL(15,2) NOT NULL DEFAULT 0, amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    calculated_at DATETIME NOT NULL, calculation_version VARCHAR(30) NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_overtime_calculation (overtime_id),
    CONSTRAINT fk_hr_overtime_calculation_request FOREIGN KEY (overtime_id) REFERENCES hr_overtime_requests(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute("INSERT IGNORE INTO hr_overtime_rules (code, name, base_component, divisor, multiplier, maximum_minutes_per_month, effective_from) VALUES ('default-173', 'Lembur standar', 'base_plus_fixed', 173, 1.5, 3600, '2026-01-01')");
        $permissions=[['hrd.overtime.self','Pengajuan lembur'],['hrd.overtime.view','Lihat lembur'],['hrd.overtime.manage','Kelola lembur'],['hrd.overtime.rule.manage','Kelola aturan lembur'],['hrd.overtime.payroll','Lembur untuk payroll']];
        foreach($permissions as [$code,$name])$this->execute('INSERT IGNORE INTO hr_permissions (code,name) VALUES (?,?)',[$code,$name]);
        foreach(['employee'=>['hrd.overtime.self'],'manager'=>['hrd.overtime.self','hrd.overtime.view'],'bendahara'=>['hrd.overtime.view'],'payroll_admin'=>['hrd.overtime.view','hrd.overtime.payroll'],'super_admin'=>array_column($permissions,0)] as $role=>$codes)foreach($codes as $code)$this->execute('INSERT IGNORE INTO hr_role_permissions (role_id,permission_id) SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?',[$role,$code]);
    }
    public function down():void
    {
        foreach(['hr_overtime_calculations','hr_overtime_requests','hr_overtime_rules'] as $table)$this->execute("DROP TABLE IF EXISTS {$table}");
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code LIKE 'hrd.overtime.%'");
        $this->execute("DELETE FROM hr_permissions WHERE code LIKE 'hrd.overtime.%'");
    }
}
