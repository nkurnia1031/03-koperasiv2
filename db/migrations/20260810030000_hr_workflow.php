<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrWorkflow extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_workflow_definitions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    effective_from DATE NOT NULL,
    effective_until DATE NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_workflow_definition (entity_type, version),
    KEY idx_hr_workflow_effective (entity_type, effective_from, effective_until, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_workflow_steps (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    definition_id BIGINT UNSIGNED NOT NULL,
    sequence_no INT UNSIGNED NOT NULL,
    approver_role_code VARCHAR(80) NOT NULL,
    action_label VARCHAR(120) NOT NULL,
    required TINYINT(1) NOT NULL DEFAULT 1,
    sla_hours INT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_workflow_step (definition_id, sequence_no),
    CONSTRAINT fk_hr_workflow_step_definition FOREIGN KEY (definition_id) REFERENCES hr_workflow_definitions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_approval_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    entity_type VARCHAR(80) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    definition_id BIGINT UNSIGNED NOT NULL,
    requester_id BIGINT NOT NULL,
    status ENUM('submitted','in_progress','approved','rejected','returned') NOT NULL DEFAULT 'submitted',
    current_sequence INT UNSIGNED NOT NULL DEFAULT 1,
    submitted_at DATETIME NOT NULL,
    completed_at DATETIME NULL,
    correlation_id CHAR(36) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_approval_correlation (correlation_id),
    KEY idx_hr_approval_inbox (status, current_sequence), KEY idx_hr_approval_entity (entity_type, entity_id),
    CONSTRAINT fk_hr_approval_definition FOREIGN KEY (definition_id) REFERENCES hr_workflow_definitions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_approval_decisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id BIGINT UNSIGNED NOT NULL,
    step_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT NOT NULL,
    decision ENUM('approved','rejected','returned') NOT NULL,
    note TEXT NULL,
    decided_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_approval_decision_step (request_id, step_id),
    CONSTRAINT fk_hr_decision_request FOREIGN KEY (request_id) REFERENCES hr_approval_requests(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_decision_step FOREIGN KEY (step_id) REFERENCES hr_workflow_steps(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id BIGINT NOT NULL,
    event_name VARCHAR(120) NOT NULL,
    aggregate_type VARCHAR(80) NOT NULL,
    aggregate_id BIGINT NOT NULL,
    correlation_id CHAR(36) NULL,
    before_payload JSON NULL,
    after_payload JSON NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_hr_audit_aggregate (aggregate_type, aggregate_id), KEY idx_hr_audit_actor (actor_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient_id BIGINT NOT NULL,
    type VARCHAR(80) NOT NULL,
    title VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    route VARCHAR(180) NULL,
    payload JSON NULL,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_hr_notifications_recipient (recipient_id, read_at, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_outbox_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_id CHAR(36) NOT NULL,
    event_name VARCHAR(120) NOT NULL,
    aggregate_type VARCHAR(80) NOT NULL,
    aggregate_id BIGINT NOT NULL,
    correlation_id CHAR(36) NOT NULL,
    payload JSON NOT NULL,
    occurred_at DATETIME NOT NULL,
    processed_at DATETIME NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_outbox_event (event_id), KEY idx_hr_outbox_pending (processed_at, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $definitions = [
            ['overtime', 'OVERTIME-V1', '2026-01-01'],
            ['business_trip', 'BUSINESS-TRIP-V1', '2026-01-01'],
            ['leave', 'LEAVE-V1', '2026-01-01'],
        ];
        foreach ($definitions as [$entity, $code, $effectiveFrom]) {
            $this->execute('INSERT IGNORE INTO hr_workflow_definitions (code, entity_type, version, effective_from) VALUES (?, ?, 1, ?)', [$code, $entity, $effectiveFrom]);
        }
        $steps = [
            ['overtime', 1, 'manager', 'Persetujuan Manager'], ['overtime', 2, 'bendahara', 'Persetujuan Bendahara'], ['overtime', 3, 'payroll_admin', 'Finalisasi Admin Payroll'],
            ['business_trip', 1, 'manager', 'Persetujuan Manager'], ['business_trip', 2, 'bendahara', 'Persetujuan Bendahara'],
            ['leave', 1, 'manager', 'Persetujuan Manager'],
        ];
        foreach ($steps as [$entity, $sequence, $role, $label]) {
            $this->execute('INSERT IGNORE INTO hr_workflow_steps (definition_id, sequence_no, approver_role_code, action_label) SELECT id, ?, ?, ? FROM hr_workflow_definitions WHERE entity_type=? AND version=1', [$sequence, $role, $label, $entity]);
        }
        $permissions = [
            ['hrd.approval.inbox', 'Inbox approval'], ['hrd.approval.decide', 'Memutuskan approval'],
            ['hrd.workflow.manage', 'Mengelola workflow'], ['hrd.audit.view', 'Melihat audit HRD'],
            ['hrd.notification.view', 'Melihat notifikasi HRD'],
        ];
        foreach ($permissions as [$code, $name]) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)', [$code, $name]);
        }
        $rolePermissions = [
            'super_admin' => array_column($permissions, 0), 'ketua' => ['hrd.approval.inbox', 'hrd.approval.decide', 'hrd.audit.view'],
            'manager' => ['hrd.approval.inbox', 'hrd.approval.decide'], 'bendahara' => ['hrd.approval.inbox', 'hrd.approval.decide'],
            'payroll_admin' => ['hrd.approval.inbox', 'hrd.approval.decide'], 'employee' => ['hrd.notification.view'],
        ];
        foreach ($rolePermissions as $role => $codes) {
            foreach ($codes as $code) {
                $this->execute('INSERT IGNORE INTO hr_role_permissions (role_id, permission_id) SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?', [$role, $code]);
            }
        }
    }

    public function down(): void
    {
        foreach (['hr_outbox_events', 'hr_notifications', 'hr_audit_logs', 'hr_approval_decisions', 'hr_approval_requests', 'hr_workflow_steps', 'hr_workflow_definitions'] as $table) {
            $this->execute("DROP TABLE IF EXISTS {$table}");
        }
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code LIKE 'hrd.approval.%' OR p.code IN ('hrd.workflow.manage','hrd.notification.view')");
        $this->execute("DELETE FROM hr_permissions WHERE code LIKE 'hrd.approval.%' OR code IN ('hrd.workflow.manage','hrd.notification.view')");
    }
}
