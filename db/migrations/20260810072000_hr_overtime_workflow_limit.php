<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrOvertimeWorkflowLimit extends AbstractMigration
{
    public function up(): void
    {
        // The base overtime migration may already provide this column. Keep this migration
        // safe for databases created from either schema version.
        if (!$this->table('hr_overtime_rules')->hasColumn('maximum_minutes_per_month')) {
            $this->execute("ALTER TABLE hr_overtime_rules ADD COLUMN maximum_minutes_per_month SMALLINT UNSIGNED NULL DEFAULT 3600 AFTER maximum_minutes");
        }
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
        // maximum_minutes_per_month belongs to the base overtime schema and must not be
        // removed when this workflow-only migration is rolled back.
    }
}
