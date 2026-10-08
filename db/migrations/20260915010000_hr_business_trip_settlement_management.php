<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrBusinessTripSettlementManagement extends AbstractMigration
{
    public function up(): void
    {
        $this->addColumnIfMissing('hr_business_trips', 'version', "ALTER TABLE hr_business_trips ADD COLUMN version INT UNSIGNED NOT NULL DEFAULT 1 AFTER status");
        $this->addColumnIfMissing('hr_business_trips', 'submitted_payload', "ALTER TABLE hr_business_trips ADD COLUMN submitted_payload LONGTEXT NULL AFTER version");
        $this->addColumnIfMissing('hr_business_trips', 'last_edited_by', "ALTER TABLE hr_business_trips ADD COLUMN last_edited_by BIGINT NULL AFTER submitted_payload");

        $this->addColumnIfMissing('hr_business_trip_settlements', 'version', "ALTER TABLE hr_business_trip_settlements ADD COLUMN version INT UNSIGNED NOT NULL DEFAULT 1 AFTER status");
        $this->addColumnIfMissing('hr_business_trip_settlements', 'last_edited_by', "ALTER TABLE hr_business_trip_settlements ADD COLUMN last_edited_by BIGINT NULL AFTER version");

        $this->addColumnIfMissing('hr_business_trip_routes', 'departure_date', "ALTER TABLE hr_business_trip_routes ADD COLUMN departure_date DATE NULL AFTER sequence_no");
        $this->addColumnIfMissing('hr_business_trip_routes', 'departure_time', "ALTER TABLE hr_business_trip_routes ADD COLUMN departure_time TIME NULL AFTER departure_date");
        $this->addColumnIfMissing('hr_business_trip_routes', 'transport_class', "ALTER TABLE hr_business_trip_routes ADD COLUMN transport_class VARCHAR(40) NULL AFTER transport_mode");
        $this->addColumnIfMissing('hr_business_trip_routes', 'booking_mode', "ALTER TABLE hr_business_trip_routes ADD COLUMN booking_mode VARCHAR(30) NOT NULL DEFAULT 'self_reimburse' AFTER transport_class");
        $this->addColumnIfMissing('hr_business_trip_routes', 'is_trip_destination', "ALTER TABLE hr_business_trip_routes ADD COLUMN is_trip_destination TINYINT(1) NOT NULL DEFAULT 0 AFTER booking_mode");
        $this->addColumnIfMissing('hr_business_trip_routes', 'notes', "ALTER TABLE hr_business_trip_routes ADD COLUMN notes VARCHAR(500) NULL AFTER is_trip_destination");
        $this->addColumnIfMissing('hr_business_trip_routes', 'version', "ALTER TABLE hr_business_trip_routes ADD COLUMN version INT UNSIGNED NOT NULL DEFAULT 1 AFTER notes");
        $this->addColumnIfMissing('hr_business_trip_routes', 'updated_by', "ALTER TABLE hr_business_trip_routes ADD COLUMN updated_by BIGINT NULL AFTER version");

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_expense_defaults (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(80) NOT NULL,
    label VARCHAR(160) NOT NULL,
    category VARCHAR(40) NOT NULL,
    amount_idr DECIMAL(15,2) NULL,
    unit VARCHAR(30) NOT NULL,
    role_code VARCHAR(60) NULL,
    transport_mode VARCHAR(40) NULL,
    transport_class VARCHAR(40) NULL,
    booking_mode VARCHAR(30) NOT NULL DEFAULT 'self_reimburse',
    receipt_required TINYINT(1) NOT NULL DEFAULT 0,
    max_amount_idr DECIMAL(15,2) NULL,
    effective_from DATE NOT NULL,
    effective_until DATE NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    needs_business_review TINYINT(1) NOT NULL DEFAULT 0,
    seed_key VARCHAR(100) NULL,
    archived_at DATETIME NULL,
    created_by BIGINT NULL,
    updated_by BIGINT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_trip_expense_default_seed (seed_key),
    KEY idx_hr_trip_expense_default_lookup (code, role_code, transport_mode, effective_from, effective_until, active),
    KEY idx_hr_trip_expense_default_archive (active, archived_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'default_id', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN default_id BIGINT UNSIGNED NULL AFTER expense_type");
        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'unit', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN unit VARCHAR(30) NOT NULL DEFAULT 'claim' AFTER description");
        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'source', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN source VARCHAR(30) NOT NULL DEFAULT 'manual' AFTER unit");
        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'rate_snapshot', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN rate_snapshot DECIMAL(15,2) NULL AFTER unit_amount");
        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'approval_status', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN approval_status VARCHAR(30) NOT NULL DEFAULT 'pending' AFTER entered_at");
        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'approved_amount', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN approved_amount DECIMAL(15,2) NULL AFTER approval_status");
        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'rejection_reason', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN rejection_reason TEXT NULL AFTER approved_amount");
        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'version', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN version INT UNSIGNED NOT NULL DEFAULT 1 AFTER rejection_reason");

        $this->addColumnIfMissing('hr_business_trip_expenses', 'default_id', "ALTER TABLE hr_business_trip_expenses ADD COLUMN default_id BIGINT UNSIGNED NULL AFTER expense_type");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'unit', "ALTER TABLE hr_business_trip_expenses ADD COLUMN unit VARCHAR(30) NOT NULL DEFAULT 'claim' AFTER description");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'booking_mode', "ALTER TABLE hr_business_trip_expenses ADD COLUMN booking_mode VARCHAR(30) NOT NULL DEFAULT 'self_reimburse' AFTER unit");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'rate_snapshot', "ALTER TABLE hr_business_trip_expenses ADD COLUMN rate_snapshot DECIMAL(15,2) NULL AFTER unit_amount");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'approved_amount', "ALTER TABLE hr_business_trip_expenses ADD COLUMN approved_amount DECIMAL(15,2) NULL AFTER total_amount");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'approval_status', "ALTER TABLE hr_business_trip_expenses ADD COLUMN approval_status VARCHAR(30) NOT NULL DEFAULT 'pending' AFTER approved_amount");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'rejection_reason', "ALTER TABLE hr_business_trip_expenses ADD COLUMN rejection_reason TEXT NULL AFTER approval_status");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'route_id', "ALTER TABLE hr_business_trip_expenses ADD COLUMN route_id BIGINT UNSIGNED NULL AFTER rejection_reason");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'entered_by', "ALTER TABLE hr_business_trip_expenses ADD COLUMN entered_by BIGINT NULL AFTER route_id");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'entered_at', "ALTER TABLE hr_business_trip_expenses ADD COLUMN entered_at DATETIME NULL AFTER entered_by");
        $this->addColumnIfMissing('hr_business_trip_expenses', 'version', "ALTER TABLE hr_business_trip_expenses ADD COLUMN version INT UNSIGNED NOT NULL DEFAULT 1 AFTER entered_at");

        $this->addColumnIfMissing('hr_business_trip_documents', 'owner_type', "ALTER TABLE hr_business_trip_documents ADD COLUMN owner_type VARCHAR(30) NOT NULL DEFAULT 'trip' AFTER trip_id");
        $this->addColumnIfMissing('hr_business_trip_documents', 'owner_id', "ALTER TABLE hr_business_trip_documents ADD COLUMN owner_id BIGINT UNSIGNED NULL AFTER owner_type");
        $this->addColumnIfMissing('hr_business_trip_documents', 'original_name', "ALTER TABLE hr_business_trip_documents ADD COLUMN original_name VARCHAR(255) NULL AFTER path");
        $this->addColumnIfMissing('hr_business_trip_documents', 'mime_type', "ALTER TABLE hr_business_trip_documents ADD COLUMN mime_type VARCHAR(120) NULL AFTER original_name");
        $this->addColumnIfMissing('hr_business_trip_documents', 'size_bytes', "ALTER TABLE hr_business_trip_documents ADD COLUMN size_bytes BIGINT UNSIGNED NULL AFTER mime_type");
        $this->addColumnIfMissing('hr_business_trip_documents', 'uploaded_by', "ALTER TABLE hr_business_trip_documents ADD COLUMN uploaded_by BIGINT NULL AFTER size_bytes");
        $this->addColumnIfMissing('hr_business_trip_documents', 'uploaded_at', "ALTER TABLE hr_business_trip_documents ADD COLUMN uploaded_at DATETIME NULL AFTER uploaded_by");
        $this->addColumnIfMissing('hr_business_trip_documents', 'is_active', "ALTER TABLE hr_business_trip_documents ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER uploaded_at");
        $this->addColumnIfMissing('hr_business_trip_documents', 'archived_at', "ALTER TABLE hr_business_trip_documents ADD COLUMN archived_at DATETIME NULL AFTER is_active");
        $this->addColumnIfMissing('hr_business_trip_documents', 'metadata_json', "ALTER TABLE hr_business_trip_documents ADD COLUMN metadata_json LONGTEXT NULL AFTER archived_at");

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_comments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    trip_id BIGINT UNSIGNED NOT NULL,
    settlement_id BIGINT UNSIGNED NULL,
    expense_id BIGINT UNSIGNED NULL,
    parent_comment_id BIGINT UNSIGNED NULL,
    actor_id BIGINT NULL,
    actor_role VARCHAR(80) NULL,
    stage VARCHAR(40) NULL,
    comment_type VARCHAR(40) NOT NULL DEFAULT 'review_note',
    body TEXT NOT NULL,
    correlation_id VARCHAR(80) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hr_trip_comments_target (trip_id, created_at),
    KEY idx_hr_trip_comments_stage (trip_id, stage, comment_type),
    CONSTRAINT fk_hr_trip_comments_trip FOREIGN KEY (trip_id) REFERENCES hr_business_trips(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_trip_comments_parent FOREIGN KEY (parent_comment_id) REFERENCES hr_business_trip_comments(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_change_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    trip_id BIGINT UNSIGNED NOT NULL,
    settlement_id BIGINT UNSIGNED NULL,
    entity_type VARCHAR(40) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT NULL,
    actor_role VARCHAR(80) NULL,
    action VARCHAR(40) NOT NULL,
    approval_stage VARCHAR(40) NULL,
    version_before INT UNSIGNED NULL,
    version_after INT UNSIGNED NULL,
    reason TEXT NOT NULL,
    defense TEXT NULL,
    before_payload LONGTEXT NULL,
    after_payload LONGTEXT NULL,
    diff_payload LONGTEXT NULL,
    correlation_id VARCHAR(80) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hr_trip_change_history (trip_id, created_at),
    KEY idx_hr_trip_change_entity (entity_type, entity_id, created_at),
    CONSTRAINT fk_hr_trip_change_trip FOREIGN KEY (trip_id) REFERENCES hr_business_trips(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->addColumnIfMissing('hr_business_trip_expense_defaults', 'seed_key', "ALTER TABLE hr_business_trip_expense_defaults ADD COLUMN seed_key VARCHAR(100) NULL AFTER needs_business_review");
        $this->addUniqueKeyIfMissing('hr_business_trip_expense_defaults', 'uq_hr_trip_expense_default_seed', 'seed_key');

        $permissions = [
            ['hrd.trip.review', 'Review dan edit perjalanan dinas'],
            ['hrd.trip.approve', 'Approval perjalanan dinas'],
            ['hrd.trip.expense.manage', 'Kelola default expense perjalanan dinas'],
            ['hrd.trip.comment', 'Komentar perjalanan dinas'],
        ];
        foreach ($permissions as [$code, $name]) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)', [$code, $name]);
        }
        $rolePermissions = [
            'super_admin' => array_column($permissions, 0),
            'bendahara' => ['hrd.trip.view', 'hrd.trip.verify', 'hrd.trip.cost.view', 'hrd.trip.review', 'hrd.trip.approve', 'hrd.trip.comment'],
            'ketua' => ['hrd.trip.view', 'hrd.trip.review', 'hrd.trip.approve', 'hrd.trip.comment'],
            'manager' => ['hrd.trip.view', 'hrd.trip.review', 'hrd.trip.comment'],
        ];
        foreach ($rolePermissions as $role => $codes) {
            foreach ($codes as $code) {
                $this->execute('INSERT IGNORE INTO hr_role_permissions (role_id, permission_id) SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?', [$role, $code]);
            }
        }

        $defaults = [
            ['transport', 'Transport', 'transport', 250000, 'trip', null, null, null, 'self_reimburse', 1, null, 1],
            ['daily_allowance', 'Daily allowance', 'allowance', 100000, 'day', null, null, null, 'self_reimburse', 0, null, 1],
            ['hotel_manager', 'Hotel Manager', 'hotel', 750000, 'night', 'manager', null, null, 'office', 0, 750000, 1],
            ['hotel_employee', 'Hotel Karyawan', 'hotel', 650000, 'night', 'employee', null, null, 'office', 0, 650000, 1],
            ['hotel_officer_supervisor', 'Hotel Pengurus/Pengawas', 'hotel', 1000000, 'night', 'pengurus_pengawas', null, null, 'office', 0, 1000000, 1],
            ['air_economy', 'Pesawat kelas ekonomi', 'airfare', null, 'ticket', null, 'air', 'economy', 'office', 1, null, 1],
            ['rail_executive', 'Kereta api kelas eksekutif', 'rail', null, 'ticket', null, 'rail', 'executive', 'on_the_spot', 1, null, 1],
            ['laundry', 'Laundry', 'laundry', 25000, 'claim', null, null, null, 'self_reimburse', 1, 25000, 1],
        ];
        foreach ($defaults as [$code, $label, $category, $amount, $unit, $role, $mode, $class, $booking, $receipt, $max, $needsReview]) {
            $this->execute(
                'INSERT IGNORE INTO hr_business_trip_expense_defaults (code,label,category,amount_idr,unit,role_code,transport_mode,transport_class,booking_mode,receipt_required,max_amount_idr,effective_from,active,needs_business_review,seed_key) VALUES (?,?,?,?,?,?,?,?,?,?,?,CURRENT_DATE(),1,?,?)',
                [$code, $label, $category, $amount, $unit, $role, $mode, $class, $booking, $receipt, $max, $needsReview, 'initial-' . $code]
            );
        }

        $this->execute("INSERT IGNORE INTO hr_workflow_definitions (code, entity_type, version, effective_from, active) VALUES ('BUSINESS-TRIP-ADMIN-FINANCE-KETUA-V2', 'business_trip', 2, CURRENT_DATE(), 1)");
        $steps = [
            [1, 'super_admin', 'Pemeriksaan Admin'],
            [2, 'bendahara', 'Pemeriksaan Bendahara'],
            [3, 'ketua', 'Persetujuan Ketua'],
        ];
        foreach ($steps as [$sequence, $role, $label]) {
            $this->execute('INSERT IGNORE INTO hr_workflow_steps (definition_id, sequence_no, approver_role_code, action_label) SELECT id, ?, ?, ? FROM hr_workflow_definitions WHERE entity_type=? AND version=2', [$sequence, $role, $label, 'business_trip']);
        }
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS hr_business_trip_change_history');
        $this->execute('DROP TABLE IF EXISTS hr_business_trip_comments');
        $this->execute('DROP TABLE IF EXISTS hr_business_trip_expense_defaults');
        foreach ([
            ['hr_business_trip_documents', ['metadata_json', 'archived_at', 'is_active', 'uploaded_at', 'uploaded_by', 'size_bytes', 'mime_type', 'original_name', 'owner_id', 'owner_type']],
            ['hr_business_trip_settlements', ['last_edited_by', 'version']],
            ['hr_business_trip_expenses', ['version', 'entered_at', 'entered_by', 'route_id', 'rejection_reason', 'approval_status', 'approved_amount', 'rate_snapshot', 'booking_mode', 'unit', 'default_id']],
            ['hr_business_trip_cost_plans', ['version', 'rejection_reason', 'approved_amount', 'approval_status', 'rate_snapshot', 'source', 'unit', 'default_id']],
            ['hr_business_trip_routes', ['updated_by', 'version', 'notes', 'is_trip_destination', 'booking_mode', 'transport_class', 'departure_time', 'departure_date']],
            ['hr_business_trips', ['last_edited_by', 'submitted_payload', 'version']],
        ] as [$table, $columns]) {
            foreach ($columns as $column) {
                $this->dropColumnIfExists($table, $column);
            }
        }
        $this->execute("DELETE s FROM hr_workflow_steps s JOIN hr_workflow_definitions d ON d.id=s.definition_id WHERE d.entity_type='business_trip' AND d.version=2");
        $this->execute("DELETE FROM hr_workflow_definitions WHERE entity_type='business_trip' AND version=2");
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code IN ('hrd.trip.review','hrd.trip.approve','hrd.trip.expense.manage','hrd.trip.comment')");
        $this->execute("DELETE FROM hr_permissions WHERE code IN ('hrd.trip.review','hrd.trip.approve','hrd.trip.expense.manage','hrd.trip.comment')");
    }

    private function addColumnIfMissing(string $table, string $column, string $sql): void
    {
        if (!$this->table($table)->hasColumn($column)) {
            $this->execute($sql);
        }
    }

    private function dropColumnIfExists(string $table, string $column): void
    {
        if ($this->table($table)->hasColumn($column)) {
            $this->execute("ALTER TABLE {$table} DROP COLUMN {$column}");
        }
    }

    private function addUniqueKeyIfMissing(string $table, string $name, string $column): void
    {
        $exists = (bool) $this->query(
            "SELECT 1 FROM information_schema.table_constraints WHERE constraint_schema=DATABASE() AND table_name=? AND constraint_name=? LIMIT 1",
            [$table, $name]
        )->fetchColumn();
        if (!$exists) {
            $this->execute("ALTER TABLE {$table} ADD UNIQUE KEY {$name} ({$column})");
        }
    }
}
