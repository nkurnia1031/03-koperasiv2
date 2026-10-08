<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Adds the immutable policy/source/approval evidence used by final payroll
 * snapshots. This migration is additive and never rewrites source payroll.
 */
final class HrPayrollFinalizationIntegrity extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_payroll_finalizations', 'hr_payroll_slips'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException('Prerequisite finalization snapshot tidak tersedia: ' . $table);
            }
        }

        $this->addColumnIfMissing('hr_payroll_finalizations', 'policy_snapshot', 'JSON NULL AFTER policy_version');
        $this->addColumnIfMissing('hr_payroll_finalizations', 'source_snapshot_hash', 'CHAR(64) NULL AFTER policy_snapshot');
        $this->addColumnIfMissing('hr_payroll_finalizations', 'approval_snapshot', 'JSON NULL AFTER source_snapshot_hash');
        $this->addColumnIfMissing('hr_payroll_slips', 'source_snapshot_hash', 'CHAR(64) NULL AFTER slip_hash');
    }

    public function down(): void
    {
        foreach (['hr_payroll_finalizations', 'hr_payroll_slips'] as $table) {
            if (!$this->tableExists($table)) {
                continue;
            }
            $count = (int) $this->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            if ($count > 0) {
                throw new RuntimeException('Rollback finalization integrity dihentikan karena snapshot sudah tersimpan: ' . $table);
            }
        }

        $this->dropColumnIfExists('hr_payroll_slips', 'source_snapshot_hash');
        $this->dropColumnIfExists('hr_payroll_finalizations', 'approval_snapshot');
        $this->dropColumnIfExists('hr_payroll_finalizations', 'source_snapshot_hash');
        $this->dropColumnIfExists('hr_payroll_finalizations', 'policy_snapshot');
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

    private function tableExists(string $table): bool
    {
        return (int) $this->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='" . str_replace("'", "''", $table) . "'")->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='" . str_replace("'", "''", $table) . "' AND column_name='" . str_replace("'", "''", $column) . "'")->fetchColumn() > 0;
    }
}
