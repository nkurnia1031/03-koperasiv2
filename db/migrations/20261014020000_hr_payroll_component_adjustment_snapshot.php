<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollComponentAdjustmentSnapshot extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_payroll_adjustments', 'hr_permissions', 'hr_roles', 'hr_role_permissions'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration adjustment komponen membutuhkan tabel {$table}.");
            }
        }

        if (!$this->columnExists('hr_payroll_adjustments', 'description')) {
            $this->execute('ALTER TABLE hr_payroll_adjustments ADD COLUMN description TEXT NULL AFTER reason');
        }
        if (!$this->columnExists('hr_payroll_adjustments', 'component_snapshot')) {
            $this->execute('ALTER TABLE hr_payroll_adjustments ADD COLUMN component_snapshot JSON NULL AFTER component_code');
        }

        $permission = 'hrd.payroll.adjustment.one_period.create';
        $this->execute('INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)', [$permission, 'Buat adjustment payroll satu periode']);
        $this->execute(
            'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = ? AND p.code = ?',
            ['bendahara', $permission]
        );
    }

    public function down(): void
    {
        if (!$this->tableExists('hr_payroll_adjustments')) {
            return;
        }

        $hasAdjustmentSnapshots = 0;
        if ($this->columnExists('hr_payroll_adjustments', 'component_snapshot')) {
            $hasAdjustmentSnapshots += (int) $this->query(
                'SELECT COUNT(*) FROM hr_payroll_adjustments WHERE component_snapshot IS NOT NULL'
            )->fetchColumn();
        }
        if ($this->columnExists('hr_payroll_adjustments', 'description')) {
            $hasAdjustmentSnapshots += (int) $this->query(
                'SELECT COUNT(*) FROM hr_payroll_adjustments WHERE description IS NOT NULL'
            )->fetchColumn();
        }
        if ($hasAdjustmentSnapshots > 0) {
            throw new RuntimeException('Rollback adjustment komponen dihentikan karena detail adjustment sudah tersimpan.');
        }

        $permission = 'hrd.payroll.adjustment.one_period.create';
        $this->execute(
            'DELETE rp FROM hr_role_permissions rp
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE p.code = ' . $this->quote($permission)
        );
        $this->execute('DELETE FROM hr_permissions WHERE code = ' . $this->quote($permission));
        $this->dropColumnIfExists('hr_payroll_adjustments', 'component_snapshot');
        $this->dropColumnIfExists('hr_payroll_adjustments', 'description');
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

    private function dropColumnIfExists(string $table, string $column): void
    {
        if ($this->columnExists($table, $column)) {
            $this->execute("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
        }
    }

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
