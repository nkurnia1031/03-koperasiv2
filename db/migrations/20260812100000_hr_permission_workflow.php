<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPermissionWorkflow extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("INSERT IGNORE INTO hr_workflow_definitions (code, entity_type, version, effective_from) VALUES ('PERMISSION-V1', 'permission', 1, '2026-01-01')");
        $this->execute("INSERT IGNORE INTO hr_workflow_steps (definition_id, sequence_no, approver_role_code, action_label) SELECT id, 1, 'manager', 'Persetujuan Manager' FROM hr_workflow_definitions WHERE entity_type='permission' AND version=1");
    }

    public function down(): void
    {
        $this->execute("DELETE s FROM hr_workflow_steps s JOIN hr_workflow_definitions d ON d.id=s.definition_id WHERE d.entity_type='permission' AND d.version=1");
        $this->execute("DELETE FROM hr_workflow_definitions WHERE entity_type='permission' AND version=1");
    }
}
