<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollApprovalRevisionBinding extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_approval_requests', 'hr_payroll_periods', 'hr_payroll_calculation_runs', 'hr_payroll_calculation_run_employees', 'hr_payroll_adjustments', 'hr_payroll_finalizations'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration payroll approval revision binding membutuhkan tabel {$table}.");
            }
        }

        $this->addColumnIfMissing('hr_payroll_finalizations', 'calculation_run_id', 'BIGINT UNSIGNED NULL AFTER approval_request_id');
        $this->addColumnIfMissing('hr_payroll_finalizations', 'revision_no', 'INT UNSIGNED NULL AFTER calculation_run_id');
        $this->addColumnIfMissing('hr_payroll_finalizations', 'approval_fingerprint', 'CHAR(64) NULL AFTER revision_no');
        if (!$this->indexExists('hr_payroll_finalizations', 'idx_hr_payroll_finalization_run')) {
            $this->execute('ALTER TABLE hr_payroll_finalizations ADD KEY idx_hr_payroll_finalization_run (period_id, calculation_run_id)');
        }
        if (!$this->constraintExists('hr_payroll_finalizations', 'fk_hr_payroll_finalization_run')) {
            $this->execute('ALTER TABLE hr_payroll_finalizations ADD CONSTRAINT fk_hr_payroll_finalization_run FOREIGN KEY (calculation_run_id) REFERENCES hr_payroll_calculation_runs(id) ON DELETE RESTRICT');
        }

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_approval_revisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    approval_request_id BIGINT UNSIGNED NOT NULL,
    period_id BIGINT UNSIGNED NOT NULL,
    calculation_run_id BIGINT UNSIGNED NOT NULL,
    revision_no INT UNSIGNED NOT NULL,
    run_input_hash CHAR(64) NOT NULL,
    run_source_hash CHAR(64) NOT NULL,
    employee_count INT UNSIGNED NOT NULL,
    adjustment_count INT UNSIGNED NOT NULL,
    adjustment_hash CHAR(64) NOT NULL,
    adjustment_snapshot JSON NOT NULL,
    binding_fingerprint CHAR(64) NOT NULL,
    actor_id BIGINT NOT NULL,
    captured_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_payroll_approval_revision_request (approval_request_id),
    KEY idx_hr_payroll_approval_revision_period (period_id, calculation_run_id),
    CONSTRAINT fk_hr_payroll_approval_revision_request FOREIGN KEY (approval_request_id)
        REFERENCES hr_approval_requests(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_approval_revision_period FOREIGN KEY (period_id)
        REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_approval_revision_run FOREIGN KEY (calculation_run_id)
        REFERENCES hr_payroll_calculation_runs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        if ($this->tableExists('hr_payroll_approval_revisions')) {
            $row = $this->fetchRow('SELECT COUNT(*) total FROM hr_payroll_approval_revisions');
            $count = is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0);
            if ($count > 0) {
                throw new RuntimeException('Rollback ditolak karena binding approval revisi payroll sudah menjadi jejak audit.');
            }
        }

        if ($this->tableExists('hr_payroll_finalizations')) {
            $columns = array_values(array_filter(
                ['calculation_run_id', 'revision_no', 'approval_fingerprint'],
                fn(string $column): bool => $this->columnExists('hr_payroll_finalizations', $column)
            ));
            if ($columns !== []) {
                $checks = implode(' OR ', array_map(static fn(string $column): string => "`{$column}` IS NOT NULL", $columns));
                $row = $this->fetchRow("SELECT COUNT(*) total FROM hr_payroll_finalizations WHERE {$checks}");
                $count = is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0);
                if ($count > 0) {
                    throw new RuntimeException('Rollback ditolak karena finalisasi sudah menyimpan revisi approval yang terikat.');
                }
            }
        }

        if ($this->tableExists('hr_payroll_approval_revisions')) {
            $this->execute('DROP TABLE hr_payroll_approval_revisions');
        }
        if ($this->constraintExists('hr_payroll_finalizations', 'fk_hr_payroll_finalization_run')) {
            $this->execute('ALTER TABLE hr_payroll_finalizations DROP FOREIGN KEY fk_hr_payroll_finalization_run');
        }
        if ($this->indexExists('hr_payroll_finalizations', 'idx_hr_payroll_finalization_run')) {
            $this->execute('ALTER TABLE hr_payroll_finalizations DROP INDEX idx_hr_payroll_finalization_run');
        }
        foreach (['approval_fingerprint', 'revision_no', 'calculation_run_id'] as $column) {
            if ($this->columnExists('hr_payroll_finalizations', $column)) {
                $this->execute("ALTER TABLE hr_payroll_finalizations DROP COLUMN {$column}");
            }
        }
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchRow("SELECT COUNT(*) total FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='{$table}'");

        return (is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0)) === 1;
    }

    private function columnExists(string $table, string $column): bool
    {
        $row = $this->fetchRow("SELECT COUNT(*) total FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='{$table}' AND column_name='{$column}'");

        return (is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0)) === 1;
    }

    private function indexExists(string $table, string $index): bool
    {
        $row = $this->fetchRow("SELECT COUNT(*) total FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='{$table}' AND index_name='{$index}'");

        return (is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0)) > 0;
    }

    private function constraintExists(string $table, string $constraint): bool
    {
        $row = $this->fetchRow("SELECT COUNT(*) total FROM information_schema.table_constraints WHERE constraint_schema=DATABASE() AND table_name='{$table}' AND constraint_name='{$constraint}'");

        return (is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0)) > 0;
    }

    private function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        if (!$this->columnExists($table, $column)) {
            $this->execute("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    }
}
