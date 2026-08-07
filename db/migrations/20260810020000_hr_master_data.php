<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrMasterData extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_departments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(80) NOT NULL, name VARCHAR(160) NOT NULL,
    parent_id BIGINT UNSIGNED NULL, manager_employee_id BIGINT UNSIGNED NULL, active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL, created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_departments_code (code), KEY idx_hr_departments_parent (parent_id), KEY idx_hr_departments_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_positions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(80) NOT NULL, name VARCHAR(160) NOT NULL,
    department_id BIGINT UNSIGNED NULL, level_rank SMALLINT NULL, active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL, created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_positions_code (code), KEY idx_hr_positions_department (department_id), KEY idx_hr_positions_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_grades (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(80) NOT NULL, name VARCHAR(160) NOT NULL,
    sort_order SMALLINT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, deleted_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_grades_code (code), KEY idx_hr_grades_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_work_locations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(80) NOT NULL, name VARCHAR(160) NOT NULL,
    address VARCHAR(255) NULL, latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL, geofence_radius_meter INT UNSIGNED NULL,
    timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Jakarta', active TINYINT(1) NOT NULL DEFAULT 1, deleted_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_work_locations_code (code), KEY idx_hr_work_locations_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_work_schedules (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(80) NOT NULL, name VARCHAR(160) NOT NULL,
    start_time TIME NOT NULL, end_time TIME NOT NULL, break_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    tolerance_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0, crosses_midnight TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1, deleted_at DATETIME NULL, created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY (id),
    UNIQUE KEY uq_hr_work_schedules_code (code), KEY idx_hr_work_schedules_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_schedule_days (
    schedule_id BIGINT UNSIGNED NOT NULL, weekday TINYINT UNSIGNED NOT NULL, is_workday TINYINT(1) NOT NULL DEFAULT 1,
    start_time TIME NULL, end_time TIME NULL, break_minutes SMALLINT UNSIGNED NULL, PRIMARY KEY (schedule_id, weekday),
    CONSTRAINT fk_hr_schedule_days_schedule FOREIGN KEY (schedule_id) REFERENCES hr_work_schedules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_holidays (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, holiday_date DATE NOT NULL, name VARCHAR(160) NOT NULL,
    location_id BIGINT UNSIGNED NULL, is_collective_leave TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_holidays_date_location (holiday_date, location_id), KEY idx_hr_holidays_location (location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_employee_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, employee_id BIGINT UNSIGNED NOT NULL, department_id BIGINT UNSIGNED NULL,
    position_id BIGINT UNSIGNED NULL, grade_id BIGINT UNSIGNED NULL, location_id BIGINT UNSIGNED NULL,
    supervisor_employee_id BIGINT UNSIGNED NULL, schedule_id BIGINT UNSIGNED NULL, effective_from DATE NOT NULL,
    effective_until DATE NULL, employment_type ENUM('permanent','contract','intern') NOT NULL DEFAULT 'permanent',
    status VARCHAR(40) NOT NULL DEFAULT 'active', created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY (id),
    KEY idx_hr_assignments_employee_dates (employee_id, effective_from, effective_until),
    CONSTRAINT fk_hr_assignments_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_assignments_department FOREIGN KEY (department_id) REFERENCES hr_departments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_assignments_position FOREIGN KEY (position_id) REFERENCES hr_positions(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_assignments_grade FOREIGN KEY (grade_id) REFERENCES hr_grades(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_assignments_location FOREIGN KEY (location_id) REFERENCES hr_work_locations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_assignments_supervisor FOREIGN KEY (supervisor_employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_assignments_schedule FOREIGN KEY (schedule_id) REFERENCES hr_work_schedules(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute('ALTER TABLE hr_departments ADD CONSTRAINT fk_hr_departments_parent FOREIGN KEY (parent_id) REFERENCES hr_departments(id) ON DELETE RESTRICT');
        $this->execute('ALTER TABLE hr_departments ADD CONSTRAINT fk_hr_departments_manager FOREIGN KEY (manager_employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT');
        $this->execute('ALTER TABLE hr_positions ADD CONSTRAINT fk_hr_positions_department FOREIGN KEY (department_id) REFERENCES hr_departments(id) ON DELETE RESTRICT');
        $this->execute('ALTER TABLE hr_holidays ADD CONSTRAINT fk_hr_holidays_location FOREIGN KEY (location_id) REFERENCES hr_work_locations(id) ON DELETE RESTRICT');

        $permissions = [
            ['hrd.master.view', 'Lihat master organisasi'], ['hrd.master.manage', 'Kelola master organisasi'],
            ['hrd.assignment.view', 'Lihat penempatan karyawan'], ['hrd.assignment.manage', 'Kelola penempatan karyawan'],
        ];
        foreach ($permissions as [$code, $name]) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)', [$code, $name]);
        }
        foreach (['super_admin', 'ketua', 'manager'] as $role) {
            foreach (array_column($permissions, 0) as $permission) {
                $this->execute('INSERT IGNORE INTO hr_role_permissions (role_id, permission_id) SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code = ? AND p.code = ?', [$role, $permission]);
            }
        }
    }

    public function down(): void
    {
        $this->execute('ALTER TABLE hr_holidays DROP FOREIGN KEY fk_hr_holidays_location');
        $this->execute('ALTER TABLE hr_positions DROP FOREIGN KEY fk_hr_positions_department');
        $this->execute('ALTER TABLE hr_departments DROP FOREIGN KEY fk_hr_departments_manager');
        $this->execute('ALTER TABLE hr_departments DROP FOREIGN KEY fk_hr_departments_parent');
        foreach (['hr_employee_assignments', 'hr_holidays', 'hr_schedule_days', 'hr_work_schedules', 'hr_work_locations', 'hr_grades', 'hr_positions', 'hr_departments'] as $table) {
            $this->execute("DROP TABLE IF EXISTS {$table}");
        }
    }
}
