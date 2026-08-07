<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrIdentityRbac extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS `hr_roles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(80) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `workspace` VARCHAR(30) NOT NULL DEFAULT 'hrd',
    `is_system` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`), UNIQUE KEY `uq_hr_roles_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS `hr_permissions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(120) NOT NULL,
    `name` VARCHAR(160) NOT NULL,
    `description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`), UNIQUE KEY `uq_hr_permissions_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS `hr_role_permissions` (
    `role_id` BIGINT UNSIGNED NOT NULL,
    `permission_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    CONSTRAINT `fk_hr_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `hr_roles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_hr_role_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `hr_permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS `hr_account_roles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `idAnggota` INT UNSIGNED NOT NULL,
    `role_id` BIGINT UNSIGNED NOT NULL,
    `effective_from` DATE NOT NULL,
    `effective_until` DATE NULL,
    `assigned_by` INT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_hr_account_roles_active` (`idAnggota`, `role_id`, `effective_until`),
    KEY `idx_hr_account_roles_effective` (`idAnggota`, `effective_from`, `effective_until`),
    CONSTRAINT `fk_hr_account_roles_account` FOREIGN KEY (`idAnggota`) REFERENCES `anggota` (`idAnggota`) ON DELETE RESTRICT,
    CONSTRAINT `fk_hr_account_roles_role` FOREIGN KEY (`role_id`) REFERENCES `hr_roles` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_hr_account_roles_assigner` FOREIGN KEY (`assigned_by`) REFERENCES `anggota` (`idAnggota`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS `hr_employees` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `idAnggota` INT UNSIGNED NOT NULL,
    `employee_number` VARCHAR(100) NOT NULL,
    `employment_status` VARCHAR(40) NOT NULL DEFAULT 'active',
    `join_date` DATE NULL,
    `end_date` DATE NULL,
    `emergency_name` VARCHAR(160) NULL,
    `emergency_phone` VARCHAR(40) NULL,
    `tax_status` VARCHAR(20) NULL,
    `deleted_at` DATETIME NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`), UNIQUE KEY `uq_hr_employees_account` (`idAnggota`),
    UNIQUE KEY `uq_hr_employees_number` (`employee_number`), KEY `idx_hr_employees_deleted_at` (`deleted_at`),
    CONSTRAINT `fk_hr_employees_account` FOREIGN KEY (`idAnggota`) REFERENCES `anggota` (`idAnggota`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $roles = [
            ['super_admin', 'Super Admin', 1], ['ketua', 'Ketua', 1], ['bendahara', 'Bendahara', 1],
            ['manager', 'Manager', 0], ['employee', 'Karyawan', 0], ['auditor', 'Auditor', 0],
            ['payroll_admin', 'Admin Payroll', 0],
        ];
        foreach ($roles as [$code, $name, $system]) {
            $this->execute('INSERT IGNORE INTO hr_roles (code, name, workspace, is_system) VALUES (?, ?, \'hrd\', ?)', [$code, $name, $system]);
        }

        $permissions = [
            ['hrd.workspace.access', 'Akses workspace HRD', 'Masuk dan memakai workspace HRD'],
            ['hrd.employee.view', 'Lihat karyawan', 'Melihat data karyawan non-sensitif'],
            ['hrd.employee.manage', 'Kelola karyawan', 'Membuat dan memperbarui profil karyawan'],
            ['hrd.employee.sensitive', 'Lihat data sensitif', 'Melihat data sensitif karyawan'],
            ['hrd.role.manage', 'Kelola role', 'Mengatur role dan permission akun'],
            ['hrd.audit.view', 'Lihat audit HRD', 'Melihat audit trail HRD'],
        ];
        foreach ($permissions as [$code, $name, $description]) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code, name, description) VALUES (?, ?, ?)', [$code, $name, $description]);
        }

        $mapping = [
            'super_admin' => ['hrd.workspace.access', 'hrd.employee.view', 'hrd.employee.manage', 'hrd.employee.sensitive', 'hrd.role.manage', 'hrd.audit.view'],
            'ketua' => ['hrd.workspace.access', 'hrd.employee.view', 'hrd.audit.view'],
            'bendahara' => ['hrd.workspace.access', 'hrd.employee.view'],
            'manager' => ['hrd.workspace.access', 'hrd.employee.view'],
            'employee' => ['hrd.workspace.access'],
            'auditor' => ['hrd.workspace.access', 'hrd.employee.view', 'hrd.audit.view'],
            'payroll_admin' => ['hrd.workspace.access', 'hrd.employee.view', 'hrd.employee.sensitive'],
        ];
        foreach ($mapping as $role => $permissionCodes) {
            foreach ($permissionCodes as $permission) {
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
        $this->execute('DROP TABLE IF EXISTS `hr_role_permissions`');
        $this->execute('DROP TABLE IF EXISTS `hr_account_roles`');
        $this->execute('DROP TABLE IF EXISTS `hr_employees`');
        $this->execute('DROP TABLE IF EXISTS `hr_permissions`');
        $this->execute('DROP TABLE IF EXISTS `hr_roles`');
    }
}
