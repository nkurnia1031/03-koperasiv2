<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrSalaryComponentMaster extends AbstractMigration
{
    public function up(): void
    {
        $this->assertPrerequisites();
        $this->addColumnIfMissing('hr_salary_components', 'category', "VARCHAR(40) NOT NULL DEFAULT 'other' AFTER name");
        $this->addColumnIfMissing('hr_salary_components', 'assignment_mode', "VARCHAR(30) NOT NULL DEFAULT 'employee_amount' AFTER category");
        $this->addColumnIfMissing('hr_salary_components', 'default_amount', 'DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER is_fixed');

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_salary_component_levels (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    component_id BIGINT UNSIGNED NOT NULL,
    level_code VARCHAR(60) NOT NULL,
    level_name VARCHAR(120) NOT NULL,
    amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    effective_from DATE NOT NULL,
    effective_until DATE NULL,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_salary_level_code_effective (component_id, level_code, effective_from),
    KEY idx_hr_salary_level_component_dates (component_id, effective_from, effective_until),
    KEY idx_hr_salary_level_active (active, deleted_at),
    CONSTRAINT fk_hr_salary_level_component FOREIGN KEY (component_id)
        REFERENCES hr_salary_components(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->addIndexIfMissing('hr_salary_components', 'idx_hr_salary_component_category', 'category, active, deleted_at');
        $this->normalizeExistingComponentMetadata();
        $this->seedComponents();
        $this->seedPermission();
    }

    public function down(): void
    {
        $this->removePermission();
        $this->execute('DROP TABLE IF EXISTS hr_salary_component_levels');
        $this->dropColumnIfExists('hr_salary_components', 'default_amount');
        $this->dropColumnIfExists('hr_salary_components', 'assignment_mode');
        $this->dropColumnIfExists('hr_salary_components', 'category');
        $this->dropIndexIfExists('hr_salary_components', 'idx_hr_salary_component_category');
    }

    private function assertPrerequisites(): void
    {
        foreach (['hr_salary_components', 'hr_employee_compensations', 'hr_payroll_details', 'hr_permissions', 'hr_roles', 'hr_role_permissions'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration komponen gaji membutuhkan tabel {$table}. Jalankan migration payroll terlebih dahulu.");
            }
        }
    }

    private function normalizeExistingComponentMetadata(): void
    {
        $this->execute(
            "UPDATE hr_salary_components
             SET category = 'base_salary', assignment_mode = 'level'
             WHERE code = 'base_salary' AND deleted_at IS NULL"
        );
        $this->execute(
            "UPDATE hr_salary_components
             SET category = 'other', assignment_mode = 'employee_amount'
             WHERE code IN ('fixed_allowance', 'other_allowance') AND deleted_at IS NULL"
        );
    }

    private function seedComponents(): void
    {
        $components = [
            ['position_allowance', 'Tunjangan Jabatan', 'earning', 1, 1, 'position_allowance', 'level'],
            ['transport_allowance', 'Tunjangan Transport', 'earning', 1, 1, 'transport_allowance', 'level'],
            ['bpjs', 'BPJS', 'deduction', 0, 0, 'bpjs', 'employee_amount'],
            ['jamsostek', 'Jamsostek', 'deduction', 0, 0, 'jamsostek', 'employee_amount'],
        ];

        foreach ($components as [$code, $name, $type, $taxable, $isFixed, $category, $assignmentMode]) {
            $this->execute(
                'INSERT IGNORE INTO hr_salary_components
                    (code, name, type, taxable, is_fixed, default_amount, category, assignment_mode)
                 VALUES (?, ?, ?, ?, ?, 0, ?, ?)',
                [$code, $name, $type, $taxable, $isFixed, $category, $assignmentMode]
            );
        }
    }

    private function seedPermission(): void
    {
        $this->execute(
            'INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)',
            ['hrd.payroll.component.view', 'Lihat komponen gaji']
        );
        $this->execute(
            'INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)',
            ['hrd.payroll.component.manage', 'Kelola komponen gaji']
        );

        foreach (['super_admin', 'payroll_admin'] as $role) {
            foreach (['hrd.payroll.component.view', 'hrd.payroll.component.manage'] as $permission) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
                     SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
                     WHERE r.code = ? AND p.code = ?',
                    [$role, $permission]
                );
            }
        }

        $this->execute(
            'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = ? AND p.code = ?',
            ['bendahara', 'hrd.payroll.component.view']
        );
    }

    private function removePermission(): void
    {
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE p.code IN ('hrd.payroll.component.view', 'hrd.payroll.component.manage')"
        );
        $this->execute(
            "DELETE FROM hr_permissions WHERE code IN ('hrd.payroll.component.view', 'hrd.payroll.component.manage')"
        );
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

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
