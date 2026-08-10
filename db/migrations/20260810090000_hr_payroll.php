<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayroll extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_salary_components (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(60) NOT NULL, name VARCHAR(120) NOT NULL,
 type ENUM('earning','deduction') NOT NULL, taxable TINYINT(1) NOT NULL DEFAULT 0, is_fixed TINYINT(1) NOT NULL DEFAULT 1,
 active TINYINT(1) NOT NULL DEFAULT 1, deleted_at DATETIME NULL, PRIMARY KEY(id), UNIQUE KEY uq_hr_salary_component(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_employee_compensations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, employee_id BIGINT UNSIGNED NOT NULL, component_id BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(15,2) NOT NULL DEFAULT 0, formula_key VARCHAR(80) NULL, effective_from DATE NOT NULL, effective_until DATE NULL,
 status VARCHAR(30) NOT NULL DEFAULT 'active', PRIMARY KEY(id), KEY idx_hr_comp_employee_date(employee_id,effective_from,effective_until),
 CONSTRAINT fk_hr_comp_employee FOREIGN KEY(employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT,
 CONSTRAINT fk_hr_comp_component FOREIGN KEY(component_id) REFERENCES hr_salary_components(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_policies (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(60) NOT NULL, version INT UNSIGNED NOT NULL,
 effective_from DATE NOT NULL, effective_until DATE NULL, config JSON NOT NULL, locked_at DATETIME NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_hr_payroll_policy(code,version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_periods (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(40) NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
 attendance_cutoff DATE NOT NULL, payment_date DATE NOT NULL, status VARCHAR(30) NOT NULL DEFAULT 'draft',
 policy_id BIGINT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 1, created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id), UNIQUE KEY uq_hr_payroll_period_code(code), KEY idx_hr_payroll_period_dates(start_date,end_date),
 CONSTRAINT fk_hr_payroll_period_policy FOREIGN KEY(policy_id) REFERENCES hr_payroll_policies(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payrolls (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, period_id BIGINT UNSIGNED NOT NULL, employee_id BIGINT UNSIGNED NOT NULL,
 gross DECIMAL(15,2) NOT NULL DEFAULT 0, deductions DECIMAL(15,2) NOT NULL DEFAULT 0, net DECIMAL(15,2) NOT NULL DEFAULT 0,
 status VARCHAR(30) NOT NULL DEFAULT 'draft', input_hash CHAR(64) NOT NULL, calculated_at DATETIME NULL, finalized_at DATETIME NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_hr_payroll_period_employee(period_id,employee_id),
 CONSTRAINT fk_hr_payroll_period FOREIGN KEY(period_id) REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT,
 CONSTRAINT fk_hr_payroll_employee FOREIGN KEY(employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_details (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, payroll_id BIGINT UNSIGNED NOT NULL, component_id BIGINT UNSIGNED NULL,
 source_type VARCHAR(60) NULL, source_id BIGINT NULL, description VARCHAR(255) NOT NULL, quantity DECIMAL(12,2) NULL,
 rate DECIMAL(15,2) NULL, amount DECIMAL(15,2) NOT NULL, metadata JSON NULL, PRIMARY KEY(id),
 CONSTRAINT fk_hr_payroll_detail_payroll FOREIGN KEY(payroll_id) REFERENCES hr_payrolls(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_input_snapshots (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, payroll_id BIGINT UNSIGNED NOT NULL, source VARCHAR(60) NOT NULL,
 payload JSON NOT NULL, source_hash CHAR(64) NOT NULL, captured_at DATETIME NOT NULL, PRIMARY KEY(id),
 CONSTRAINT fk_hr_payroll_snapshot_payroll FOREIGN KEY(payroll_id) REFERENCES hr_payrolls(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_adjustments (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, employee_id BIGINT UNSIGNED NOT NULL, target_period VARCHAR(40) NOT NULL,
 component VARCHAR(80) NOT NULL, amount DECIMAL(15,2) NOT NULL, reason TEXT NOT NULL, reference_payroll_id BIGINT UNSIGNED NULL,
 approved_by BIGINT NULL, approved_at DATETIME NULL, created_at DATETIME NOT NULL, PRIMARY KEY(id),
 CONSTRAINT fk_hr_payroll_adjustment_employee FOREIGN KEY(employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute("INSERT IGNORE INTO hr_salary_components(code,name,type,taxable,is_fixed) VALUES ('base_salary','Gaji Pokok','earning',1,1),('fixed_allowance','Tunjangan Tetap','earning',1,1),('other_allowance','Tunjangan Lain','earning',1,1)");
        $config = json_encode(['production_enabled'=>false,'finalization_enabled'=>false,'bpjs'=>['enabled'=>false],'pph21'=>['enabled'=>false]], JSON_UNESCAPED_UNICODE);
        $this->execute('INSERT IGNORE INTO hr_payroll_policies(code,version,effective_from,config) VALUES (?,?,?,?)',['draft-default',1,'2026-01-01',$config]);
        $permissions=[['hrd.payroll.prepare','Siapkan payroll'],['hrd.payroll.review','Review payroll'],['hrd.payroll.finalize','Finalisasi payroll'],['hrd.payroll.policy.manage','Kelola kebijakan payroll'],['hrd.payroll.self','Lihat slip sendiri'],['hrd.payroll.sensitive','Lihat rincian payroll sensitif']];
        foreach($permissions as [$code,$name])$this->execute('INSERT IGNORE INTO hr_permissions(code,name) VALUES (?,?)',[$code,$name]);
        foreach(['super_admin'=>array_column($permissions,0),'payroll_admin'=>['hrd.payroll.prepare','hrd.payroll.review','hrd.payroll.sensitive'],'bendahara'=>['hrd.payroll.review','hrd.payroll.sensitive'],'employee'=>['hrd.payroll.self']] as $role=>$codes)foreach($codes as $code)$this->execute('INSERT IGNORE INTO hr_role_permissions(role_id,permission_id) SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?',[$role,$code]);
    }
    public function down():void{foreach(['hr_payroll_input_snapshots','hr_payroll_details','hr_payroll_adjustments','hr_payrolls','hr_payroll_periods','hr_employee_compensations','hr_payroll_policies','hr_salary_components'] as $table)$this->execute("DROP TABLE IF EXISTS {$table}");$this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code LIKE 'hrd.payroll.%'");$this->execute("DELETE FROM hr_permissions WHERE code LIKE 'hrd.payroll.%'");}
}
