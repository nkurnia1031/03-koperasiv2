<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrLeave extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_leave_types (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(60) NOT NULL, name VARCHAR(120) NOT NULL,
    category VARCHAR(40) NOT NULL, default_days DECIMAL(6,2) NOT NULL DEFAULT 0,
    requires_attachment TINYINT(1) NOT NULL DEFAULT 0, deducts_balance TINYINT(1) NOT NULL DEFAULT 1,
    active TINYINT(1) NOT NULL DEFAULT 1, deleted_at DATETIME NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_leave_type_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_leave_policies (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, leave_type_id BIGINT UNSIGNED NOT NULL,
    employment_type VARCHAR(40) NULL, entitlement_days DECIMAL(6,2) NOT NULL DEFAULT 0,
    carry_limit DECIMAL(6,2) NOT NULL DEFAULT 0, effective_from DATE NOT NULL, effective_until DATE NULL,
    active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (id),
    KEY idx_hr_leave_policy (leave_type_id, effective_from, effective_until),
    CONSTRAINT fk_hr_leave_policy_type FOREIGN KEY (leave_type_id) REFERENCES hr_leave_types(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_leave_balances (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, employee_id BIGINT UNSIGNED NOT NULL,
    leave_type_id BIGINT UNSIGNED NOT NULL, year SMALLINT UNSIGNED NOT NULL,
    opening DECIMAL(6,2) NOT NULL DEFAULT 0, earned DECIMAL(6,2) NOT NULL DEFAULT 0,
    used DECIMAL(6,2) NOT NULL DEFAULT 0, reserved DECIMAL(6,2) NOT NULL DEFAULT 0,
    adjusted DECIMAL(6,2) NOT NULL DEFAULT 0, version INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_leave_balance (employee_id, leave_type_id, year),
    CONSTRAINT fk_hr_leave_balance_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_leave_balance_type FOREIGN KEY (leave_type_id) REFERENCES hr_leave_types(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_leave_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, employee_id BIGINT UNSIGNED NOT NULL,
    leave_type_id BIGINT UNSIGNED NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
    requested_days DECIMAL(6,2) NOT NULL, reason TEXT NOT NULL, attachment_path VARCHAR(500) NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'submitted', approval_request_id BIGINT UNSIGNED NULL,
    submitted_at DATETIME NOT NULL, cancelled_at DATETIME NULL, created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), KEY idx_hr_leave_request_employee (employee_id, start_date, end_date),
    CONSTRAINT fk_hr_leave_request_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_leave_request_type FOREIGN KEY (leave_type_id) REFERENCES hr_leave_types(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_leave_days (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, request_id BIGINT UNSIGNED NOT NULL, leave_date DATE NOT NULL,
    `portion` VARCHAR(20) NOT NULL DEFAULT 'full', minutes SMALLINT UNSIGNED NOT NULL DEFAULT 480,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_leave_day (request_id, leave_date, `portion`),
    CONSTRAINT fk_hr_leave_day_request FOREIGN KEY (request_id) REFERENCES hr_leave_requests(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_permission_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, employee_id BIGINT UNSIGNED NOT NULL,
    kind VARCHAR(30) NOT NULL, permission_date DATE NOT NULL, start_at DATETIME NULL, end_at DATETIME NULL,
    reason TEXT NOT NULL, attachment_path VARCHAR(500) NULL, status VARCHAR(30) NOT NULL DEFAULT 'submitted',
    approval_request_id BIGINT UNSIGNED NULL, submitted_at DATETIME NOT NULL, cancelled_at DATETIME NULL,
    PRIMARY KEY (id), KEY idx_hr_permission_employee (employee_id, permission_date),
    CONSTRAINT fk_hr_permission_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute("INSERT IGNORE INTO hr_leave_types (code, name, category, default_days, deducts_balance) VALUES ('annual', 'Cuti Tahunan', 'annual', 12, 1), ('sick', 'Cuti Sakit', 'sick', 0, 0), ('unpaid', 'Cuti Tanpa Upah', 'unpaid', 0, 0)");
        $this->execute("INSERT IGNORE INTO hr_leave_policies (leave_type_id, entitlement_days, effective_from) SELECT id, default_days, '2026-01-01' FROM hr_leave_types WHERE code='annual'");
        $permissions = [
            ['hrd.leave.self', 'Pengajuan cuti'], ['hrd.leave.view', 'Lihat cuti'], ['hrd.leave.manage', 'Kelola cuti'],
            ['hrd.leave.balance.adjust', 'Penyesuaian saldo cuti'], ['hrd.permission.self', 'Pengajuan izin'], ['hrd.permission.manage', 'Kelola izin'],
        ];
        foreach ($permissions as [$code, $name]) $this->execute('INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)', [$code, $name]);
        foreach (['employee' => ['hrd.leave.self', 'hrd.permission.self'], 'manager' => ['hrd.leave.self', 'hrd.permission.self', 'hrd.leave.view'], 'super_admin' => array_column($permissions, 0)] as $role => $codes) {
            foreach ($codes as $code) $this->execute('INSERT IGNORE INTO hr_role_permissions (role_id, permission_id) SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?', [$role, $code]);
        }
    }

    public function down(): void
    {
        foreach (['hr_permission_requests', 'hr_leave_days', 'hr_leave_requests', 'hr_leave_balances', 'hr_leave_policies', 'hr_leave_types'] as $table) $this->execute("DROP TABLE IF EXISTS {$table}");
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code LIKE 'hrd.leave.%' OR p.code LIKE 'hrd.permission.%'");
        $this->execute("DELETE FROM hr_permissions WHERE code LIKE 'hrd.leave.%' OR code LIKE 'hrd.permission.%'");
    }
}
