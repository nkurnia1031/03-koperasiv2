<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollScheduledWorkCorrections extends AbstractMigration
{
    private const COLUMNS = [
        'work_date',
        'schedule_assignment_id',
        'schedule_id',
        'scheduled_minutes',
        'supervisor_confirmation_reference',
    ];

    public function up(): void
    {
        $this->assertPrerequisites();

        $this->addColumnIfMissing('hr_payroll_adjustments', 'work_date', 'DATE NULL AFTER minutes_delta');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'schedule_assignment_id', 'BIGINT UNSIGNED NULL AFTER work_date');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'schedule_id', 'BIGINT UNSIGNED NULL AFTER schedule_assignment_id');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'scheduled_minutes', 'INT UNSIGNED NULL AFTER schedule_id');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'supervisor_confirmation_reference', 'VARCHAR(255) NULL AFTER scheduled_minutes');
        $this->addForeignKeyIfMissing(
            'hr_payroll_adjustments',
            'fk_hr_payroll_adjustment_schedule_assignment',
            'schedule_assignment_id',
            'hr_employee_assignments',
            'id'
        );
        $this->addForeignKeyIfMissing(
            'hr_payroll_adjustments',
            'fk_hr_payroll_adjustment_schedule',
            'schedule_id',
            'hr_work_schedules',
            'id'
        );
        $this->addIndexIfMissing(
            'hr_payroll_adjustments',
            'idx_hr_payroll_scheduled_correction_date',
            'employee_id, period_id, work_date, status'
        );
        $this->seedPermissions();
    }

    public function down(): void
    {
        if (!$this->tableExists('hr_payroll_adjustments')) {
            return;
        }

        $correctionData = (int) $this->query(
            'SELECT COUNT(*) FROM hr_payroll_adjustments WHERE work_date IS NOT NULL
                OR schedule_assignment_id IS NOT NULL OR schedule_id IS NOT NULL OR scheduled_minutes IS NOT NULL
                OR supervisor_confirmation_reference IS NOT NULL'
        )->fetchColumn();
        if ($correctionData > 0) {
            throw new RuntimeException('Rollback koreksi menit kerja dihentikan karena data koreksi sudah tersimpan.');
        }

        $this->dropForeignKeyIfExists('hr_payroll_adjustments', 'fk_hr_payroll_adjustment_schedule');
        $this->dropForeignKeyIfExists('hr_payroll_adjustments', 'fk_hr_payroll_adjustment_schedule_assignment');
        $this->dropIndexIfExists('hr_payroll_adjustments', 'idx_hr_payroll_scheduled_correction_date');
        foreach (array_reverse(self::COLUMNS) as $column) {
            $this->dropColumnIfExists('hr_payroll_adjustments', $column);
        }
        $this->removePermissions();
    }

    private function assertPrerequisites(): void
    {
        foreach (['hr_payroll_adjustments', 'hr_payroll_adjustment_events', 'hr_payroll_periods', 'hr_employee_assignments', 'hr_work_schedules', 'hr_audit_logs', 'hr_permissions', 'hr_roles', 'hr_role_permissions'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migrasi koreksi menit kerja membutuhkan tabel {$table}.");
            }
        }
    }

    private function seedPermissions(): void
    {
        $permissions = [
            ['hrd.payroll.correction.create', 'Catat koreksi menit kerja terjadwal'],
            ['hrd.payroll.correction.decide', 'Putuskan koreksi menit kerja terjadwal'],
        ];
        foreach ($permissions as [$code, $name]) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)', [$code, $name]);
        }

        $mapping = [
            'super_admin' => array_column($permissions, 0),
            'payroll_admin' => ['hrd.payroll.correction.create'],
            'bendahara' => ['hrd.payroll.correction.create', 'hrd.payroll.correction.decide'],
        ];
        foreach ($mapping as $role => $codes) {
            foreach ($codes as $code) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
                     SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
                     WHERE r.code = ? AND p.code = ?',
                    [$role, $code]
                );
            }
        }
    }

    private function removePermissions(): void
    {
        $codes = "'hrd.payroll.correction.create','hrd.payroll.correction.decide'";
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code IN ({$codes})");
        $this->execute("DELETE FROM hr_permissions WHERE code IN ({$codes})");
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

    private function addForeignKeyIfMissing(string $table, string $constraint, string $column, string $referencedTable, string $referencedColumn): void
    {
        if (!$this->foreignKeyExists($table, $constraint)) {
            $this->execute(
                "ALTER TABLE `{$table}` ADD CONSTRAINT `{$constraint}` FOREIGN KEY (`{$column}`) REFERENCES `{$referencedTable}` (`{$referencedColumn}`) ON DELETE RESTRICT"
            );
        }
    }

    private function dropForeignKeyIfExists(string $table, string $constraint): void
    {
        if ($this->foreignKeyExists($table, $constraint)) {
            $this->execute("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`");
        }
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table))->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND column_name=' . $this->quote($column))->fetchColumn() > 0;
    }

    private function indexExists(string $table, string $index): bool
    {
        return (int) $this->query('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND index_name=' . $this->quote($index))->fetchColumn() > 0;
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND constraint_name=' . $this->quote($constraint)
        )->fetchColumn() > 0;
    }

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
