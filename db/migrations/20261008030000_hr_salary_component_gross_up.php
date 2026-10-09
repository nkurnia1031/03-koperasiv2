<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrSalaryComponentGrossUp extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->tableExists('hr_salary_components')) {
            throw new RuntimeException('Migration gross-up membutuhkan tabel hr_salary_components.');
        }

        if (!$this->columnExists('hr_salary_components', 'include_in_gross_up')) {
            $this->execute(
                'ALTER TABLE hr_salary_components
                 ADD COLUMN include_in_gross_up TINYINT(1) NOT NULL DEFAULT 0 AFTER taxable'
            );
        }
    }

    public function down(): void
    {
        if ($this->columnExists('hr_salary_components', 'include_in_gross_up')) {
            $this->execute('ALTER TABLE hr_salary_components DROP COLUMN include_in_gross_up');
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

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
