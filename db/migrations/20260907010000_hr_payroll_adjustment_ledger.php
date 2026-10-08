<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollAdjustmentLedger extends AbstractMigration
{
    private const ADDED_COLUMNS = [
        'payroll_id', 'period_id', 'adjustment_type', 'direction', 'component_id', 'component_code',
        'minutes_delta', 'evidence_reference', 'source_reference', 'status', 'version', 'created_by',
        'updated_by', 'updated_at', 'reviewed_by', 'reviewed_at', 'voided_at', 'idempotency_key',
        'correlation_id',
    ];

    public function up(): void
    {
        $this->assertPrerequisites();

        $this->addColumnIfMissing('hr_payroll_adjustments', 'payroll_id', 'BIGINT UNSIGNED NULL AFTER employee_id');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'period_id', 'BIGINT UNSIGNED NULL AFTER payroll_id');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'adjustment_type', "VARCHAR(40) NOT NULL DEFAULT 'legacy' AFTER period_id");
        $this->addColumnIfMissing('hr_payroll_adjustments', 'direction', "VARCHAR(20) NOT NULL DEFAULT 'legacy' AFTER adjustment_type");
        $this->addColumnIfMissing('hr_payroll_adjustments', 'component_id', 'BIGINT UNSIGNED NULL AFTER direction');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'component_code', 'VARCHAR(80) NULL AFTER component_id');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'minutes_delta', 'INT NULL AFTER amount');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'evidence_reference', 'VARCHAR(255) NULL AFTER reason');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'source_reference', 'VARCHAR(255) NULL AFTER evidence_reference');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'status', "VARCHAR(20) NOT NULL DEFAULT 'legacy' AFTER source_reference");
        $this->addColumnIfMissing('hr_payroll_adjustments', 'version', 'INT UNSIGNED NOT NULL DEFAULT 1 AFTER status');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'created_by', 'BIGINT NULL AFTER version');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'updated_by', 'BIGINT NULL AFTER created_by');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'updated_at', 'DATETIME NULL AFTER updated_by');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'reviewed_by', 'BIGINT NULL AFTER updated_at');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'reviewed_at', 'DATETIME NULL AFTER reviewed_by');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'voided_at', 'DATETIME NULL AFTER reviewed_at');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'idempotency_key', 'VARCHAR(120) NULL AFTER voided_at');
        $this->addColumnIfMissing('hr_payroll_adjustments', 'correlation_id', 'CHAR(36) NULL AFTER idempotency_key');

        // Hanya mapping exact dari referensi yang sudah tersimpan; status legacy tidak ditebak.
        $this->execute(
            'UPDATE hr_payroll_adjustments a
             JOIN hr_payrolls p ON p.id = a.reference_payroll_id
             SET a.payroll_id = p.id, a.period_id = p.period_id
             WHERE a.payroll_id IS NULL AND a.period_id IS NULL AND a.reference_payroll_id IS NOT NULL'
        );
        $this->execute(
            'UPDATE hr_payroll_adjustments a
             JOIN hr_payroll_periods p ON p.code = a.target_period
             SET a.period_id = p.id
             WHERE a.period_id IS NULL'
        );
        $this->execute(
            'UPDATE hr_payroll_adjustments a
             JOIN hr_salary_components c ON c.code = a.component
             SET a.component_id = c.id, a.component_code = c.code
             WHERE a.component_id IS NULL'
        );

        // Dedicated employee index keeps legacy employee FK independent from ledger indexes.
        $this->addIndexIfMissing('hr_payroll_adjustments', 'idx_hr_payroll_adjustment_employee', 'employee_id');
        $this->addIndexIfMissing('hr_payroll_adjustments', 'idx_hr_payroll_adjustment_period_employee_status', 'period_id, employee_id, status');
        $this->addIndexIfMissing('hr_payroll_adjustments', 'idx_hr_payroll_adjustment_source', 'employee_id, period_id, adjustment_type, source_reference');
        $this->addIndexIfMissing('hr_payroll_adjustments', 'idx_hr_payroll_adjustment_review', 'status, reviewed_at');
        $this->addUniqueIndexIfMissing('hr_payroll_adjustments', 'uq_hr_payroll_adjustment_idempotency', 'idempotency_key');

        $this->addForeignKeyIfMissing('hr_payroll_adjustments', 'fk_hr_payroll_adjustment_payroll', 'payroll_id', 'hr_payrolls', 'id');
        $this->addForeignKeyIfMissing('hr_payroll_adjustments', 'fk_hr_payroll_adjustment_period', 'period_id', 'hr_payroll_periods', 'id');
        $this->addForeignKeyIfMissing('hr_payroll_adjustments', 'fk_hr_payroll_adjustment_component', 'component_id', 'hr_salary_components', 'id');

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_adjustment_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    adjustment_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(40) NOT NULL,
    actor_id BIGINT NOT NULL,
    from_status VARCHAR(20) NULL,
    to_status VARCHAR(20) NULL,
    before_payload JSON NULL,
    after_payload JSON NULL,
    reason VARCHAR(255) NULL,
    correlation_id CHAR(36) NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_hr_payroll_adjustment_event_adjustment (adjustment_id, created_at),
    KEY idx_hr_payroll_adjustment_event_actor (actor_id, created_at),
    CONSTRAINT fk_hr_payroll_adjustment_event_adjustment
        FOREIGN KEY (adjustment_id) REFERENCES hr_payroll_adjustments(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->seedPermissions();
    }

    public function down(): void
    {
        if (!$this->tableExists('hr_payroll_adjustments')) {
            return;
        }

        $newData = (int) $this->query(
            "SELECT COUNT(*) FROM hr_payroll_adjustments
             WHERE adjustment_type <> 'legacy' OR direction <> 'legacy' OR status <> 'legacy'
                OR minutes_delta IS NOT NULL OR evidence_reference IS NOT NULL
                OR source_reference IS NOT NULL OR created_by IS NOT NULL OR updated_by IS NOT NULL
                OR updated_at IS NOT NULL OR reviewed_by IS NOT NULL OR reviewed_at IS NOT NULL
                OR voided_at IS NOT NULL OR idempotency_key IS NOT NULL OR correlation_id IS NOT NULL"
        )->fetchColumn();
        if ($newData > 0) {
            throw new RuntimeException('Rollback ledger adjustment dihentikan karena data ledger baru sudah tersimpan.');
        }
        if ($this->tableExists('hr_payroll_adjustment_events')) {
            $eventCount = (int) $this->query('SELECT COUNT(*) FROM hr_payroll_adjustment_events')->fetchColumn();
            if ($eventCount > 0) {
                throw new RuntimeException('Rollback ledger adjustment dihentikan karena event history sudah berisi data.');
            }
            $this->execute('DROP TABLE hr_payroll_adjustment_events');
        }

        foreach (['fk_hr_payroll_adjustment_component', 'fk_hr_payroll_adjustment_period', 'fk_hr_payroll_adjustment_payroll'] as $constraint) {
            $this->dropForeignKeyIfExists('hr_payroll_adjustments', $constraint);
        }
        // Index employee dipertahankan karena dapat menjadi dukungan FK legacy employee_id.
        foreach (['uq_hr_payroll_adjustment_idempotency', 'idx_hr_payroll_adjustment_review', 'idx_hr_payroll_adjustment_source', 'idx_hr_payroll_adjustment_period_employee_status'] as $index) {
            $this->dropIndexIfExists('hr_payroll_adjustments', $index);
        }
        foreach (array_reverse(self::ADDED_COLUMNS) as $column) {
            $this->dropColumnIfExists('hr_payroll_adjustments', $column);
        }

        $this->removePermissions();
    }

    private function assertPrerequisites(): void
    {
        foreach (['hr_payroll_adjustments', 'hr_payrolls', 'hr_payroll_periods', 'hr_employees', 'hr_salary_components', 'hr_permissions', 'hr_roles', 'hr_role_permissions'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration ledger adjustment membutuhkan tabel {$table}. Jalankan migration payroll terkait terlebih dahulu.");
            }
        }
    }

    private function seedPermissions(): void
    {
        $permissions = [
            ['hrd.payroll.adjustment.view', 'Lihat penyesuaian payroll'],
            ['hrd.payroll.adjustment.create', 'Buat penyesuaian payroll'],
            ['hrd.payroll.adjustment.review', 'Review penyesuaian payroll'],
            ['hrd.payroll.approve', 'Setujui payroll'],
        ];
        foreach ($permissions as [$code, $name]) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)', [$code, $name]);
        }

        $mapping = [
            'super_admin' => array_column($permissions, 0),
            'payroll_admin' => ['hrd.payroll.adjustment.view', 'hrd.payroll.adjustment.create', 'hrd.payroll.review'],
            'bendahara' => ['hrd.payroll.adjustment.view', 'hrd.payroll.adjustment.create', 'hrd.payroll.adjustment.review', 'hrd.payroll.review', 'hrd.payroll.approve'],
            'ketua' => ['hrd.payroll.adjustment.view', 'hrd.payroll.approve', 'hrd.payroll.review'],
            'auditor' => ['hrd.payroll.adjustment.view'],
        ];
        foreach ($mapping as $role => $codes) {
            foreach ($codes as $code) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
                     SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
                     WHERE r.code = ? AND p.code = ?',
                    [$role, $code]
                );
            }
        }
    }

    private function removePermissions(): void
    {
        $codes = "'hrd.payroll.adjustment.view','hrd.payroll.adjustment.create','hrd.payroll.adjustment.review','hrd.payroll.approve'";
        $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE p.code IN ({$codes})");
        $this->execute("DELETE FROM hr_permissions WHERE code IN ({$codes})");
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

    private function addIndexIfMissing(string $table, string $index, string $columns): void
    {
        if (!$this->indexExists($table, $index)) {
            $this->execute("ALTER TABLE `{$table}` ADD KEY `{$index}` ({$columns})");
        }
    }

    private function addUniqueIndexIfMissing(string $table, string $index, string $columns): void
    {
        if (!$this->indexExists($table, $index)) {
            $this->execute("ALTER TABLE `{$table}` ADD UNIQUE KEY `{$index}` ({$columns})");
        }
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        if ($this->indexExists($table, $index)) {
            $this->execute("ALTER TABLE `{$table}` DROP INDEX `{$index}`");
        }
    }

    private function addForeignKeyIfMissing(string $table, string $constraint, string $column, string $referencedTable, string $referencedColumn): void
    {
        if (!$this->constraintExists($table, $constraint)) {
            $this->execute("ALTER TABLE `{$table}` ADD CONSTRAINT `{$constraint}` FOREIGN KEY (`{$column}`) REFERENCES `{$referencedTable}` (`{$referencedColumn}`) ON DELETE RESTRICT");
        }
    }

    private function dropForeignKeyIfExists(string $table, string $constraint): void
    {
        if ($this->constraintExists($table, $constraint)) {
            $this->execute("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`");
        }
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table))->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND column_name=' . $this->quote($column))->fetchColumn() > 0;
    }

    private function indexExists(string $table, string $index): bool
    {
        return (int) $this->query('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND index_name=' . $this->quote($index))->fetchColumn() > 0;
    }

    private function constraintExists(string $table, string $constraint): bool
    {
        return (int) $this->query('SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema=DATABASE() AND table_name=' . $this->quote($table) . ' AND constraint_name=' . $this->quote($constraint))->fetchColumn() > 0;
    }

    private function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
