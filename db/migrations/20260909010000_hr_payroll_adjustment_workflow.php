<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollAdjustmentWorkflow extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_workflow_definitions', 'hr_workflow_steps', 'hr_payroll_periods'] as $table) {
            $exists = $this->fetchRow(
                "SELECT COUNT(*) total FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='" . $table . "'"
            );
            if ((int) ($exists['total'] ?? $exists->total ?? 0) !== 1) {
                throw new RuntimeException('Prerequisite payroll workflow tidak tersedia: ' . $table);
            }
        }

        $this->execute(
            "INSERT IGNORE INTO hr_workflow_definitions (code,entity_type,version,effective_from,effective_until,active)
             VALUES ('PAYROLL-ADJUSTMENT-V1','payroll_period',1,'2026-01-01',NULL,1)"
        );
        $steps = [
            [1, 'bendahara', 'Review dan penyesuaian Bendahara'],
            [2, 'ketua', 'Persetujuan Pimpinan'],
        ];
        foreach ($steps as [$sequence, $role, $label]) {
            $this->execute(
                'INSERT IGNORE INTO hr_workflow_steps (definition_id,sequence_no,approver_role_code,action_label,required)
                 SELECT id,?,?,?,1 FROM hr_workflow_definitions WHERE entity_type=? AND version=1',
                [$sequence, $role, $label, 'payroll_period']
            );
        }
    }

    public function down(): void
    {
        $this->execute(
            "DELETE s FROM hr_workflow_steps s JOIN hr_workflow_definitions d ON d.id=s.definition_id
             WHERE d.entity_type='payroll_period' AND d.version=1"
        );
        $this->execute("DELETE FROM hr_workflow_definitions WHERE entity_type='payroll_period' AND version=1");
    }
}
