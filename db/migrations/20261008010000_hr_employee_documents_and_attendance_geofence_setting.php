<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrEmployeeDocumentsAndAttendanceGeofenceSetting extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_employee_documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id BIGINT UNSIGNED NOT NULL,
    original_name VARCHAR(180) NOT NULL,
    storage_path VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    extension VARCHAR(10) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    sha256 CHAR(64) NOT NULL,
    uploaded_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    archived_at DATETIME NULL,
    archived_by INT UNSIGNED NULL,
    PRIMARY KEY (id),
    KEY idx_hr_employee_documents_owner (employee_id, archived_at, created_at),
    CONSTRAINT fk_hr_employee_documents_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_employee_documents_uploader FOREIGN KEY (uploaded_by) REFERENCES anggota(idAnggota) ON DELETE SET NULL,
    CONSTRAINT fk_hr_employee_documents_archiver FOREIGN KEY (archived_by) REFERENCES anggota(idAnggota) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_attendance_settings (
    id TINYINT UNSIGNED NOT NULL,
    geofence_enabled TINYINT(1) NOT NULL DEFAULT 1,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_hr_attendance_settings_actor FOREIGN KEY (updated_by) REFERENCES anggota(idAnggota) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute('INSERT IGNORE INTO hr_attendance_settings (id, geofence_enabled, created_at, updated_at) VALUES (1, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS hr_attendance_settings');
        $this->execute('DROP TABLE IF EXISTS hr_employee_documents');
    }
}
