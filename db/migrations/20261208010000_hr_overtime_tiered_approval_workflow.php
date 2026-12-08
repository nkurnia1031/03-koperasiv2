<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrOvertimeTieredApprovalWorkflow extends AbstractMigration
{
    private const DEFINITION_CODE = 'OVERTIME-MANAGER-BENDAHARA-KETUA-ADMIN-V2';

    public function up(): void
    {
        $existing = $this->query(
            "SELECT id FROM hr_workflow_definitions WHERE entity_type='overtime' AND code=? LIMIT 1",
            [self::DEFINITION_CODE]
        )->fetch();

        if ($existing) {
            $definitionId = (int) $existing['id'];
            $this->execute("UPDATE hr_workflow_definitions SET active=0 WHERE entity_type='overtime' AND id<>?", [$definitionId]);
            $this->execute('UPDATE hr_workflow_definitions SET active=1 WHERE id=?', [$definitionId]);
            return;
        }

        $maxVersionRow = $this->query(
            "SELECT COALESCE(MAX(version), 0) AS max_version FROM hr_workflow_definitions WHERE entity_type='overtime'"
        )->fetch();
        $nextVersion = ((int) ($maxVersionRow['max_version'] ?? 0)) + 1;

        $this->execute("UPDATE hr_workflow_definitions SET active=0 WHERE entity_type='overtime'");
        $this->execute(
            "INSERT INTO hr_workflow_definitions (code, entity_type, version, effective_from, active) VALUES (?, 'overtime', ?, CURRENT_DATE(), 1)",
            [self::DEFINITION_CODE, $nextVersion]
        );

        $definition = $this->query(
            "SELECT id FROM hr_workflow_definitions WHERE entity_type='overtime' AND code=? LIMIT 1",
            [self::DEFINITION_CODE]
        )->fetch();
        if (!$definition) {
            return;
        }

        $definitionId = (int) $definition['id'];
        $steps = [
            [1, 'manager', 'Persetujuan Manager SDM'],
            [2, 'bendahara', 'Persetujuan Bendahara (I / II)'],
            [3, 'ketua,super_admin', 'Persetujuan Ketua / Admin'],
        ];
        foreach ($steps as [$sequence, $roleSpec, $label]) {
            $this->execute(
                'INSERT IGNORE INTO hr_workflow_steps (definition_id, sequence_no, approver_role_code, action_label) VALUES (?, ?, ?, ?)',
                [$definitionId, $sequence, $roleSpec, $label]
            );
        }
    }

    public function down(): void
    {
        $existing = $this->query(
            "SELECT id FROM hr_workflow_definitions WHERE entity_type='overtime' AND code=? LIMIT 1",
            [self::DEFINITION_CODE]
        )->fetch();
        if ($existing) {
            $this->execute('UPDATE hr_workflow_definitions SET active=0 WHERE id=?', [(int) $existing['id']]);
        }
        $previous = $this->query(
            "SELECT id FROM hr_workflow_definitions WHERE entity_type='overtime' AND code<>? ORDER BY version DESC LIMIT 1",
            [self::DEFINITION_CODE]
        )->fetch();
        if ($previous) {
            $this->execute('UPDATE hr_workflow_definitions SET active=1 WHERE id=?', [(int) $previous['id']]);
        }
    }
}
