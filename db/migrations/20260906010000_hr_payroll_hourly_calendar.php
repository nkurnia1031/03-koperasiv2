<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollHourlyCalendar extends AbstractMigration
{
    public function up(): void
    {
        $this->assertTable('hr_holidays');
        $this->assertTable('hr_salary_components');

        $this->addColumnIfMissing('hr_holidays', 'day_type', "VARCHAR(32) NOT NULL DEFAULT 'national_holiday' AFTER is_collective_leave");
        $this->addColumnIfMissing('hr_holidays', 'paid_minutes', 'SMALLINT UNSIGNED NOT NULL DEFAULT 480 AFTER day_type');
        $this->addColumnIfMissing('hr_holidays', 'source', "VARCHAR(40) NOT NULL DEFAULT 'manual' AFTER paid_minutes");
        $this->addColumnIfMissing('hr_holidays', 'source_reference', 'VARCHAR(255) NULL AFTER source');
        $this->addColumnIfMissing('hr_holidays', 'is_override', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER source_reference');
        $this->addColumnIfMissing('hr_holidays', 'override_reason', 'VARCHAR(255) NULL AFTER is_override');
        $this->addColumnIfMissing('hr_holidays', 'created_by', 'BIGINT UNSIGNED NULL AFTER override_reason');
        $this->addColumnIfMissing('hr_holidays', 'updated_by', 'BIGINT UNSIGNED NULL AFTER created_by');
        $this->addIndexIfMissing('hr_holidays', 'idx_hr_holidays_payroll_date', 'holiday_date, day_type, active, deleted_at');

        $this->execute(
            "UPDATE hr_holidays
             SET day_type = CASE WHEN is_collective_leave = 1 THEN 'collective_leave' ELSE 'national_holiday' END,
                 paid_minutes = 480,
                 source = 'legacy'
             WHERE source = 'manual' AND day_type = 'national_holiday'"
        );

        $this->addColumnIfMissing('hr_salary_components', 'calculation_basis', "VARCHAR(16) NOT NULL DEFAULT 'monthly' AFTER assignment_mode");
        $this->execute("UPDATE hr_salary_components SET calculation_basis = 'monthly' WHERE calculation_basis IS NULL OR calculation_basis = ''");
        $this->execute(
            "INSERT IGNORE INTO hr_salary_components
                (code, name, type, taxable, is_fixed, default_amount, category, assignment_mode, calculation_basis, active)
             VALUES ('overtime_rate', 'Upah Lembur per Jam', 'earning', 1, 0, 0, 'overtime', 'employee_amount', 'hourly', 1)"
        );
    }

    public function down(): void
    {
        if ($this->tableExists('hr_holidays')) {
            $this->dropIndexIfExists('hr_holidays', 'idx_hr_holidays_payroll_date');
            foreach (['updated_by', 'created_by', 'override_reason', 'is_override', 'source_reference', 'source', 'paid_minutes', 'day_type'] as $column) {
                $this->dropColumnIfExists('hr_holidays', $column);
            }
        }
        if ($this->tableExists('hr_salary_components')) {
            $this->execute("DELETE FROM hr_salary_components WHERE code = 'overtime_rate' AND NOT EXISTS (SELECT 1 FROM hr_employee_compensations ec WHERE ec.component_id = hr_salary_components.id)");
            $this->dropColumnIfExists('hr_salary_components', 'calculation_basis');
        }
    }

    private function assertTable(string $table): void
    {
        if (!$this->tableExists($table)) {
            throw new RuntimeException("Migration hourly payroll membutuhkan tabel {$table}. Jalankan migration master terkait terlebih dahulu.");
        }
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='" . $this->escape($table) . "'"
        )->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query(
            "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='" . $this->escape($table) . "' AND column_name='" . $this->escape($column) . "'"
        )->fetchColumn() > 0;
    }

    private function indexExists(string $table, string $index): bool
    {
        return (int) $this->query(
            "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='" . $this->escape($table) . "' AND index_name='" . $this->escape($index) . "'"
        )->fetchColumn() > 0;
    }

    private function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        if (!$this->columnExists($table, $column)) {
            $this->execute("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    private function dropColumnIfExists(string $table, string $column): void
    {
        if ($this->columnExists($table, $column)) {
            $this->execute("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
        }
    }

    private function addIndexIfMissing(string $table, string $index, string $columns): void
    {
        if (!$this->indexExists($table, $index)) {
            $this->execute("ALTER TABLE `{$table}` ADD KEY `{$index}` ({$columns})");
        }
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        if ($this->indexExists($table, $index)) {
            $this->execute("ALTER TABLE `{$table}` DROP INDEX `{$index}`");
        }
    }

    private function escape(string $value): string
    {
        return str_replace("'", "''", $value);
    }
}
