<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrSalaryCompensationAssignment extends AbstractMigration
{
    public function up(): void
    {
        $this->assertPrerequisites();
        $this->addColumnIfMissing('hr_employee_compensations', 'level_id', 'BIGINT UNSIGNED NULL AFTER component_id');
        $this->addColumnIfMissing('hr_employee_compensations', 'treatment', "VARCHAR(32) NOT NULL DEFAULT 'employee_earning' AFTER formula_key");
        $this->addColumnIfMissing('hr_employee_compensations', 'idempotency_key', 'CHAR(64) NULL AFTER treatment');
        $this->addColumnIfMissing('hr_employee_compensations', 'idempotency_hash', 'CHAR(64) NULL AFTER idempotency_key');
        $this->addIndexIfMissing(
            'hr_employee_compensations',
            'idx_hr_comp_employee_scope_date',
            'employee_id, component_id, treatment, status, effective_from, effective_until'
        );
        $this->addIndexIfMissing(
            'hr_employee_compensations',
            'idx_hr_comp_preset_lookup',
            'status, component_id, amount'
        );
        $this->addIndexIfMissing('hr_employee_compensations', 'uq_hr_comp_employee_idempotency', 'employee_id, idempotency_key', true);
        $this->addForeignKeyIfMissing();
        $this->normalizeTreatment();
        $this->seedPermission();
    }

    public function down(): void
    {
        if (!$this->tableExists('hr_employee_compensations')) {
            return;
        }

        $this->dropForeignKeyIfExists();
        $this->dropIndexIfExists('hr_employee_compensations', 'uq_hr_comp_employee_idempotency');
        $this->dropIndexIfExists('hr_employee_compensations', 'idx_hr_comp_preset_lookup');
        $this->dropIndexIfExists('hr_employee_compensations', 'idx_hr_comp_employee_scope_date');
        $this->dropColumnIfExists('hr_employee_compensations', 'idempotency_hash');
        $this->dropColumnIfExists('hr_employee_compensations', 'idempotency_key');
        $this->dropColumnIfExists('hr_employee_compensations', 'treatment');
        $this->dropColumnIfExists('hr_employee_compensations', 'level_id');
        $this->removePermission();
    }

    private function assertPrerequisites(): void
    {
        foreach ([
            'hr_employee_compensations',
            'hr_employees',
            'hr_salary_components',
            'hr_salary_component_levels',
            'hr_payroll_periods',
            'hr_audit_logs',
            'hr_permissions',
            'hr_roles',
            'hr_role_permissions',
        ] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration assignment komponen gaji membutuhkan tabel {$table}. Jalankan migration payroll/master terlebih dahulu.");
            }
        }
    }

    private function normalizeTreatment(): void
    {
        $this->execute(
            "UPDATE hr_employee_compensations ec
             JOIN hr_salary_components c ON c.id = ec.component_id
             SET ec.treatment = CASE WHEN c.type = 'deduction' THEN 'employee_deduction' ELSE 'employee_earning' END"
        );
    }

    private function seedPermission(): void
    {
        $this->execute(
            'INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)',
            ['hrd.payroll.component.assign', 'Tetapkan komponen gaji karyawan']
        );
        foreach (['super_admin', 'payroll_admin'] as $role) {
            $this->execute(
                'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
                 SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
                 WHERE r.code = ? AND p.code = ?',
                [$role, 'hrd.payroll.component.assign']
            );
        }
    }

    private function removePermission(): void
    {
        if (!$this->tableExists('hr_role_permissions') || !$this->tableExists('hr_permissions')) {
            return;
        }
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE p.code = 'hrd.payroll.component.assign'"
        );
        $this->execute("DELETE FROM hr_permissions WHERE code = 'hrd.payroll.component.assign'");
    }

    private function addForeignKeyIfMissing(): void
    {
        if ($this->constraintExists('hr_employee_compensations', 'fk_hr_comp_level')) {
            return;
        }

        $this->execute(
            'ALTER TABLE `hr_employee_compensations`
             ADD CONSTRAINT `fk_hr_comp_level` FOREIGN KEY (`level_id`)
             REFERENCES `hr_salary_component_levels` (`id`) ON DELETE RESTRICT'
        );
    }

    private function dropForeignKeyIfExists(): void
    {
        if ($this->constraintExists('hr_employee_compensations', 'fk_hr_comp_level')) {
            $this->execute('ALTER TABLE `hr_employee_compensations` DROP FOREIGN KEY `fk_hr_comp_level`');
        }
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

    private function addIndexIfMissing(string $table, string $index, string $columns, bool $unique = false): void
    {
        if (!$this->indexExists($table, $index)) {
            $type = $unique ? 'ADD UNIQUE KEY' : 'ADD KEY';
            $this->execute("ALTER TABLE `{$table}` {$type} `{$index}` ({$columns})");
        }
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        if ($this->indexExists($table, $index)) {
            $this->execute("ALTER TABLE `{$table}` DROP INDEX `{$index}`");
        }
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table)
        )->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND column_name=' . $this->quote($column)
        )->fetchColumn() > 0;
    }

    private function indexExists(string $table, string $index): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND index_name=' . $this->quote($index)
        )->fetchColumn() > 0;
    }

    private function constraintExists(string $table, string $constraint): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND constraint_name=' . $this->quote($constraint)
        )->fetchColumn() > 0;
    }

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
