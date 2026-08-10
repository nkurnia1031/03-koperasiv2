<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrOvertimeWorkflowLimit extends AbstractMigration
{
    public function up(): void
    {
        // Add max limit per month column
        $this->execute("ALTER TABLE hr_overtime_rules ADD COLUMN maximum_minutes_per_month SMALLINT UNSIGNED NULL DEFAULT 3600 AFTER maximum_minutes");
        $this->execute("UPDATE hr_overtime_rules SET maximum_minutes_per_month = 3600");

        // Update workflow to Manager -> Bendahara -> Ketua KJPPT
        // Check if there is an overtime definition
        $def = $this->query("SELECT id FROM hr_workflow_definitions WHERE entity_type='overtime' ORDER BY version DESC LIMIT 1")->fetch();
        if ($def) {
            $defId = $def['id'];
            // Remove old steps
            $this->execute("DELETE FROM hr_workflow_steps WHERE definition_id=?", [$defId]);

            // Insert new steps
            $steps = [
                [$defId, 1, 'manager', 'Persetujuan Manager'],
                [$defId, 2, 'bendahara', 'Persetujuan Bendahara'],
                [$defId, 3, 'ketua', 'Persetujuan Ketua KJPPT']
            ];
            foreach ($steps as [$dId, $sequence, $role, $label]) {
                $this->execute('INSERT INTO hr_workflow_steps (definition_id, sequence_no, approver_role_code, action_label) VALUES (?, ?, ?, ?)', [$dId, $sequence, $role, $label]);
            }
        }
    }

    public function down(): void
    {
        $this->execute("ALTER TABLE hr_overtime_rules DROP COLUMN maximum_minutes_per_month");

        $def = $this->query("SELECT id FROM hr_workflow_definitions WHERE entity_type='overtime' ORDER BY version DESC LIMIT 1")->fetch();
        if ($def) {
            $defId = $def['id'];
            $this->execute("DELETE FROM hr_workflow_steps WHERE definition_id=?", [$defId]);

            $steps = [
                [$defId, 1, 'manager', 'Persetujuan Manager'],
                [$defId, 2, 'bendahara', 'Persetujuan Bendahara'],
                [$defId, 3, 'payroll_admin', 'Finalisasi Admin Payroll']
            ];
            foreach ($steps as [$dId, $sequence, $role, $label]) {
                $this->execute('INSERT INTO hr_workflow_steps (definition_id, sequence_no, approver_role_code, action_label) VALUES (?, ?, ?, ?)', [$dId, $sequence, $role, $label]);
            }
        }
    }
}
