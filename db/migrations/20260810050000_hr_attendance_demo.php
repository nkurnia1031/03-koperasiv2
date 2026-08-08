<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrAttendanceDemo extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS `hr_attendances` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `employee_id` BIGINT UNSIGNED NOT NULL,
    `work_date` DATE NOT NULL,
    `schedule_id` BIGINT UNSIGNED NULL,
    `schedule_snapshot` JSON NULL,
    `check_in_at` DATETIME NULL,
    `check_out_at` DATETIME NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'present',
    `work_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
    `calculation_version` VARCHAR(30) NOT NULL DEFAULT 'demo-v1',
    `locked_at` DATETIME NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_hr_attendance_employee_date` (`employee_id`, `work_date`),
    KEY `idx_hr_attendance_work_date` (`work_date`),
    CONSTRAINT `fk_hr_attendance_employee` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_hr_attendance_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `hr_work_schedules` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS `hr_attendance_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `attendance_id` BIGINT UNSIGNED NOT NULL,
    `event` VARCHAR(30) NOT NULL,
    `server_at` DATETIME NOT NULL,
    `device_at` DATETIME NULL,
    `latitude` DECIMAL(10,7) NULL,
    `longitude` DECIMAL(10,7) NULL,
    `accuracy_meter` DECIMAL(10,2) NULL,
    `source` VARCHAR(30) NOT NULL DEFAULT 'web_self',
    `actor_id` INT UNSIGNED NOT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent_hash` CHAR(64) NULL,
    `metadata` JSON NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_hr_attendance_logs_attendance` (`attendance_id`, `server_at`),
    CONSTRAINT `fk_hr_attendance_logs_attendance` FOREIGN KEY (`attendance_id`) REFERENCES `hr_attendances` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_hr_attendance_logs_actor` FOREIGN KEY (`actor_id`) REFERENCES `anggota` (`idAnggota`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $permissions = [
            ['hrd.attendance.self', 'Absensi mandiri', 'Check-in, check-out, dan melihat absensi sendiri'],
            ['hrd.attendance.view', 'Lihat absensi', 'Melihat absensi karyawan'],
            ['hrd.attendance.manage', 'Kelola absensi', 'Mengelola konfigurasi dan monitoring absensi'],
        ];
        foreach ($permissions as [$code, $name, $description]) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code, name, description) VALUES (?, ?, ?)', [$code, $name, $description]);
        }

        $mapping = [
            'employee' => ['hrd.attendance.self'],
            'super_admin' => ['hrd.attendance.self', 'hrd.attendance.view', 'hrd.attendance.manage'],
            'manager' => ['hrd.attendance.self', 'hrd.attendance.view'],
        ];
        foreach ($mapping as $role => $permissions) {
            foreach ($permissions as $permission) {
                $this->execute(<<<'SQL'
INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
WHERE r.code = ? AND p.code = ?
SQL, [$role, $permission]);
            }
        }
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS `hr_attendance_logs`');
        $this->execute('DROP TABLE IF EXISTS `hr_attendances`');
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE p.code LIKE 'hrd.attendance.%'");
        $this->execute("DELETE FROM hr_permissions WHERE code LIKE 'hrd.attendance.%'");
    }
}
