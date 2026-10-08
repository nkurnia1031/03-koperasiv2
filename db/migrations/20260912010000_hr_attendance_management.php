<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrAttendanceManagement extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_attendance_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    attendance_id BIGINT UNSIGNED NOT NULL,
    validity_status VARCHAR(20) NOT NULL DEFAULT 'accepted',
    reason VARCHAR(1000) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_attendance_review_attendance (attendance_id),
    KEY idx_hr_attendance_review_status (validity_status, reviewed_at),
    CONSTRAINT fk_hr_attendance_review_attendance FOREIGN KEY (attendance_id) REFERENCES hr_attendances(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_attendance_review_actor FOREIGN KEY (reviewed_by) REFERENCES anggota(idAnggota) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->addColumnIfMissing('hr_attendance_logs', 'location_id', 'BIGINT UNSIGNED NULL AFTER actor_id');
        $this->addColumnIfMissing('hr_attendance_logs', 'target_latitude', 'DECIMAL(10,7) NULL AFTER location_id');
        $this->addColumnIfMissing('hr_attendance_logs', 'target_longitude', 'DECIMAL(10,7) NULL AFTER target_latitude');
        $this->addColumnIfMissing('hr_attendance_logs', 'target_radius_meter', 'INT UNSIGNED NULL AFTER target_longitude');
        $this->addForeignKeyIfMissing(
            'hr_attendance_logs',
            'fk_hr_attendance_logs_location',
            'FOREIGN KEY (location_id) REFERENCES hr_work_locations(id) ON DELETE RESTRICT'
        );
    }

    public function down(): void
    {
        $this->dropForeignKeyIfExists('hr_attendance_logs', 'fk_hr_attendance_logs_location');
        $this->dropColumnIfExists('hr_attendance_logs', 'target_radius_meter');
        $this->dropColumnIfExists('hr_attendance_logs', 'target_longitude');
        $this->dropColumnIfExists('hr_attendance_logs', 'target_latitude');
        $this->dropColumnIfExists('hr_attendance_logs', 'location_id');
        $this->execute('DROP TABLE IF EXISTS hr_attendance_reviews');
    }

    private function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        $exists = $this->query("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '{$table}' AND column_name = '{$column}' LIMIT 1")->fetchColumn() !== false;
        if (!$exists) {
            $this->execute("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    }

    private function addForeignKeyIfMissing(string $table, string $name, string $definition): void
    {
        $exists = $this->query("SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = '{$table}' AND constraint_name = '{$name}' LIMIT 1")->fetchColumn() !== false;
        if (!$exists) {
            $this->execute("ALTER TABLE {$table} ADD CONSTRAINT {$name} {$definition}");
        }
    }

    private function dropForeignKeyIfExists(string $table, string $name): void
    {
        $exists = $this->query("SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = '{$table}' AND constraint_name = '{$name}' LIMIT 1")->fetchColumn() !== false;
        if ($exists) {
            $this->execute("ALTER TABLE {$table} DROP FOREIGN KEY {$name}");
        }
    }

    private function dropColumnIfExists(string $table, string $column): void
    {
        $exists = $this->query("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '{$table}' AND column_name = '{$column}' LIMIT 1")->fetchColumn() !== false;
        if ($exists) {
            $this->execute("ALTER TABLE {$table} DROP COLUMN {$column}");
        }
    }
}
