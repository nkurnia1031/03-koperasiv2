<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollCalculationRevisions extends AbstractMigration
{
    public function up(): void
    {
        foreach ([
            'hr_payroll_periods',
            'hr_payrolls',
            'hr_payroll_details',
            'hr_payroll_input_snapshots',
            'hr_overtime_requests',
            'hr_overtime_calculations',
            'hr_salary_component_changes',
            'hr_roles',
            'hr_permissions',
            'hr_role_permissions',
        ] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration payroll calculation revisions membutuhkan tabel {$table}.");
            }
        }

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_calculation_runs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    period_id BIGINT UNSIGNED NOT NULL,
    revision_no INT UNSIGNED NOT NULL,
    operation VARCHAR(24) NOT NULL,
    expected_revision INT UNSIGNED NULL,
    status VARCHAR(24) NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    options_payload LONGTEXT NOT NULL,
    input_hash CHAR(64) NOT NULL,
    source_hash CHAR(64) NOT NULL,
    blockers_payload LONGTEXT NULL,
    requested_at DATETIME NOT NULL,
    completed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_payroll_calculation_run_revision (period_id, revision_no),
    KEY idx_hr_payroll_calculation_run_status (period_id, status, revision_no),
    CONSTRAINT fk_hr_payroll_calculation_run_period FOREIGN KEY (period_id)
        REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_calculation_run_employees (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    run_id BIGINT UNSIGNED NOT NULL,
    payroll_id BIGINT UNSIGNED NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(24) NOT NULL,
    gross DECIMAL(15,2) NULL,
    deductions DECIMAL(15,2) NULL,
    net DECIMAL(15,2) NULL,
    employer_contributions DECIMAL(15,2) NULL,
    input_payload LONGTEXT NOT NULL,
    details_payload LONGTEXT NOT NULL,
    input_hash CHAR(64) NOT NULL,
    source_hash CHAR(64) NOT NULL,
    blockers_payload LONGTEXT NULL,
    captured_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_payroll_calculation_run_employee (run_id, employee_id),
    KEY idx_hr_payroll_calculation_run_employee_payroll (payroll_id, run_id),
    CONSTRAINT fk_hr_payroll_calculation_run_employee_run FOREIGN KEY (run_id)
        REFERENCES hr_payroll_calculation_runs(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_calculation_run_employee_payroll FOREIGN KEY (payroll_id)
        REFERENCES hr_payrolls(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_calculation_run_employee_employee FOREIGN KEY (employee_id)
        REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_calculation_run_details (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    run_id BIGINT UNSIGNED NOT NULL,
    payroll_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    component_id BIGINT UNSIGNED NULL,
    source_type VARCHAR(60) NULL,
    source_id BIGINT NULL,
    description VARCHAR(255) NOT NULL,
    quantity DECIMAL(12,2) NULL,
    rate DECIMAL(15,2) NULL,
    amount DECIMAL(15,2) NOT NULL,
    metadata JSON NULL,
    PRIMARY KEY (id),
    KEY idx_hr_payroll_calculation_run_detail (run_id, payroll_id, id),
    KEY idx_hr_payroll_calculation_run_detail_source (source_type, source_id),
    CONSTRAINT fk_hr_payroll_calculation_run_detail_run FOREIGN KEY (run_id)
        REFERENCES hr_payroll_calculation_runs(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_calculation_run_detail_payroll FOREIGN KEY (payroll_id)
        REFERENCES hr_payrolls(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_calculation_run_detail_employee FOREIGN KEY (employee_id)
        REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_overtime_allocations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    overtime_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    source_month CHAR(7) NOT NULL,
    target_period_id BIGINT UNSIGNED NOT NULL,
    run_id BIGINT UNSIGNED NOT NULL,
    revision_no INT UNSIGNED NOT NULL,
    rate DECIMAL(15,2) NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    allocated_at DATETIME NOT NULL,
    review_required TINYINT(1) NOT NULL DEFAULT 0,
    allocation_history_payload LONGTEXT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_payroll_overtime_source (overtime_id),
    KEY idx_hr_payroll_overtime_target (target_period_id, employee_id),
    CONSTRAINT fk_hr_payroll_overtime_allocation_employee FOREIGN KEY (employee_id)
        REFERENCES hr_employees(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_overtime_allocation_period FOREIGN KEY (target_period_id)
        REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_overtime_allocation_run FOREIGN KEY (run_id)
        REFERENCES hr_payroll_calculation_runs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_zero_confirmations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    period_id BIGINT UNSIGNED NOT NULL,
    run_id BIGINT UNSIGNED NOT NULL,
    revision_no INT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    component_code VARCHAR(60) NOT NULL,
    source_code VARCHAR(80) NOT NULL,
    source_hash CHAR(64) NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    confirmed_at DATETIME NOT NULL,
    consumed_by_run_id BIGINT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_payroll_zero_confirmation_scope
        (run_id, employee_id, component_code, source_code, source_hash),
    KEY idx_hr_payroll_zero_confirmation_consumed (consumed_by_run_id),
    CONSTRAINT fk_hr_payroll_zero_confirmation_period FOREIGN KEY (period_id)
        REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_zero_confirmation_run FOREIGN KEY (run_id)
        REFERENCES hr_payroll_calculation_runs(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_zero_confirmation_consumed_run FOREIGN KEY (consumed_by_run_id)
        REFERENCES hr_payroll_calculation_runs(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_zero_confirmation_employee FOREIGN KEY (employee_id)
        REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->addColumnIfMissing('hr_payroll_periods', 'active_calculation_run_id', 'BIGINT UNSIGNED NULL');
        $this->addColumnIfMissing('hr_payrolls', 'active_calculation_run_id', 'BIGINT UNSIGNED NULL');
        $this->addColumnIfMissing('hr_payroll_input_snapshots', 'calculation_run_id', 'BIGINT UNSIGNED NULL');
        $this->addIndexIfMissing('hr_payroll_input_snapshots', ['calculation_run_id', 'payroll_id'], 'idx_hr_payroll_snapshot_run');
        $this->seedRunPermissions();
        $this->backfillLegacyRuns();
    }

    public function down(): void
    {
        foreach ([
            'hr_payroll_calculation_runs',
            'hr_payroll_calculation_run_employees',
            'hr_payroll_calculation_run_details',
            'hr_payroll_overtime_allocations',
            'hr_payroll_zero_confirmations',
        ] as $table) {
            if ($this->tableExists($table) && (int) $this->query("SELECT COUNT(*) FROM {$table}")->fetchColumn() > 0) {
                throw new RuntimeException('Migration revisi payroll tidak dapat dibatalkan setelah run, alokasi, atau konfirmasi tercatat.');
            }
        }

        if ($this->tableExists('hr_role_permissions') && $this->tableExists('hr_permissions')) {
            $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code IN ('hrd.payroll.recalculate','hrd.payroll.zero.confirm')");
            $this->execute("DELETE FROM hr_permissions WHERE code IN ('hrd.payroll.recalculate','hrd.payroll.zero.confirm')");
        }
        if ($this->tableExists('hr_payroll_input_snapshots')) {
            if ($this->indexExists('hr_payroll_input_snapshots', 'idx_hr_payroll_snapshot_run')) {
                $this->execute('ALTER TABLE hr_payroll_input_snapshots DROP INDEX idx_hr_payroll_snapshot_run');
            }
            if ($this->columnExists('hr_payroll_input_snapshots', 'calculation_run_id')) {
                $this->execute('ALTER TABLE hr_payroll_input_snapshots DROP COLUMN calculation_run_id');
            }
        }
        if ($this->tableExists('hr_payrolls') && $this->columnExists('hr_payrolls', 'active_calculation_run_id')) {
            $this->execute('ALTER TABLE hr_payrolls DROP COLUMN active_calculation_run_id');
        }
        if ($this->tableExists('hr_payroll_periods') && $this->columnExists('hr_payroll_periods', 'active_calculation_run_id')) {
            $this->execute('ALTER TABLE hr_payroll_periods DROP COLUMN active_calculation_run_id');
        }

        foreach ([
            'hr_payroll_zero_confirmations',
            'hr_payroll_overtime_allocations',
            'hr_payroll_calculation_run_details',
            'hr_payroll_calculation_run_employees',
            'hr_payroll_calculation_runs',
        ] as $table) {
            $this->execute("DROP TABLE IF EXISTS {$table}");
        }
    }

    private function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        if (!$this->columnExists($table, $column)) {
            $this->execute("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    }

    private function addIndexIfMissing(string $table, array $columns, string $name): void
    {
        if (!$this->indexExists($table, $name)) {
            $columnSql = implode(',', array_map(static fn (string $column): string => '`' . $column . '`', $columns));
            $this->execute("ALTER TABLE {$table} ADD INDEX {$name} ({$columnSql})");
        }
    }

    private function indexExists(string $table, string $name): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=?',
            [$table, $name]
        )->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',
            [$table, $column]
        )->fetchColumn() > 0;
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        )->fetchColumn() > 0;
    }

    private function seedRunPermissions(): void
    {
        foreach ([
            ['hrd.payroll.recalculate', 'Hitung ulang draft payroll', 'Membuat revisi snapshot payroll baru dengan pilihan sumber lembur.', 110],
            ['hrd.payroll.zero.confirm', 'Konfirmasi kuantitas payroll nol', 'Mengonfirmasi kuantitas sumber tervalidasi bernilai nol pada draft payroll.', 111],
        ] as [$code, $name, $description, $sortOrder]) {
            $this->execute(
                "INSERT IGNORE INTO hr_permissions
                    (code,name,description,workspace,module,group_label,risk_level,sort_order,is_system,is_active)
                 VALUES (?,?,?,'hrd','payroll','Payroll','high',?,1,1)",
                [$code, $name, $description, $sortOrder]
            );
            foreach (['bendahara', 'super_admin'] as $role) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions (role_id,permission_id)
                     SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?',
                    [$role, $code]
                );
            }
        }
    }

    private function backfillLegacyRuns(): void
    {
        $periods = $this->query(
            'SELECT DISTINCT p.id,p.created_at FROM hr_payroll_periods p JOIN hr_payrolls pr ON pr.period_id=p.id ORDER BY p.id'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($periods as $period) {
            $periodId = (int) $period['id'];
            $existingRun = $this->query(
                'SELECT id,operation FROM hr_payroll_calculation_runs WHERE period_id=? AND revision_no=1 LIMIT 1',
                [$periodId]
            )->fetch(PDO::FETCH_ASSOC);
            if ($existingRun !== false && (string) $existingRun['operation'] !== 'legacy_import') {
                throw new RuntimeException('Revisi payroll pertama pada periode legacy bukan hasil backfill; migrasi dihentikan.');
            }
            $payrolls = $this->query(
                'SELECT * FROM hr_payrolls WHERE period_id=? ORDER BY employee_id',
                [$periodId]
            )->fetchAll(PDO::FETCH_ASSOC);
            $legacyInputHashes = [];
            $legacySourceHashes = [];
            $snapshotRowsByPayroll = [];
            $detailsByPayroll = [];

            foreach ($payrolls as $payroll) {
                $payrollId = (int) $payroll['id'];
                $snapshots = $this->query(
                    'SELECT id,source,payload,source_hash,captured_at FROM hr_payroll_input_snapshots WHERE payroll_id=? ORDER BY id',
                    [$payrollId]
                )->fetchAll(PDO::FETCH_ASSOC);
                $details = $this->query(
                    'SELECT id,payroll_id,component_id,source_type,source_id,description,quantity,rate,amount,metadata FROM hr_payroll_details WHERE payroll_id=? ORDER BY id',
                    [$payrollId]
                )->fetchAll(PDO::FETCH_ASSOC);
                $snapshotRowsByPayroll[$payrollId] = $snapshots;
                $detailsByPayroll[$payrollId] = $details;
                $legacyInputHashes[] = (string) ($payroll['input_hash'] ?? '');
                $legacySourceHashes[] = hash('sha256', json_encode($snapshots, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');
            }

            $capturedAt = (string) ($period['created_at'] ?? date('Y-m-d H:i:s'));
            if ($existingRun === false) {
                $this->execute(
                    "INSERT INTO hr_payroll_calculation_runs
                        (period_id,revision_no,operation,expected_revision,status,actor_id,options_payload,input_hash,source_hash,blockers_payload,requested_at,completed_at)
                     VALUES (?,1,'legacy_import',NULL,'legacy_import_pending',0,?,?,?,?,?,?)",
                    [
                        $periodId,
                        '{"source":"existing_payroll_snapshot"}',
                        hash('sha256', json_encode($legacyInputHashes, JSON_UNESCAPED_UNICODE) ?: '[]'),
                        hash('sha256', json_encode($legacySourceHashes, JSON_UNESCAPED_UNICODE) ?: '[]'),
                        null,
                        $capturedAt,
                        null,
                    ]
                );
                $runId = (int) $this->query(
                    'SELECT id FROM hr_payroll_calculation_runs WHERE period_id=? AND revision_no=1 LIMIT 1',
                    [$periodId]
                )->fetchColumn();
            } else {
                $runId = (int) $existingRun['id'];
            }

            foreach ($payrolls as $payroll) {
                $payrollId = (int) $payroll['id'];
                $employeeId = (int) $payroll['employee_id'];
                $snapshots = $snapshotRowsByPayroll[$payrollId] ?? [];
                $details = $detailsByPayroll[$payrollId] ?? [];
                $inputPayload = json_encode(['legacy' => true, 'snapshots' => $snapshots], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
                $detailsPayload = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
                $sourceHash = hash('sha256', json_encode($snapshots, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');
                $employeeSnapshotExists = (int) $this->query(
                    'SELECT COUNT(*) FROM hr_payroll_calculation_run_employees WHERE run_id=? AND employee_id=?',
                    [$runId, $employeeId]
                )->fetchColumn() > 0;
                if (!$employeeSnapshotExists) {
                    $this->execute(
                        "INSERT INTO hr_payroll_calculation_run_employees
                            (run_id,payroll_id,employee_id,status,gross,deductions,net,employer_contributions,input_payload,details_payload,input_hash,source_hash,blockers_payload,captured_at)
                         VALUES (?,?,?,'legacy',?,?,?,?,?,?,?,?,NULL,?)",
                        [
                            $runId,
                            $payrollId,
                            $employeeId,
                            $payroll['gross'],
                            $payroll['deductions'],
                            $payroll['net'],
                            0,
                            $inputPayload,
                            $detailsPayload,
                            (string) ($payroll['input_hash'] ?? ''),
                            $sourceHash,
                            $capturedAt,
                        ]
                    );
                }
                $this->execute('UPDATE hr_payrolls SET active_calculation_run_id=? WHERE id=?', [$runId, $payrollId]);
                $this->execute('UPDATE hr_payroll_input_snapshots SET calculation_run_id=? WHERE payroll_id=?', [$runId, $payrollId]);

                $this->execute('DELETE FROM hr_payroll_calculation_run_details WHERE run_id=? AND payroll_id=?', [$runId, $payrollId]);
                foreach ($details as $detail) {
                    $this->execute(
                        'INSERT INTO hr_payroll_calculation_run_details
                            (run_id,payroll_id,employee_id,component_id,source_type,source_id,description,quantity,rate,amount,metadata)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                        [
                            $runId,
                            $payrollId,
                            $employeeId,
                            $detail['component_id'] ?? null,
                            $detail['source_type'] ?? null,
                            $detail['source_id'] ?? null,
                            $detail['description'] ?? '',
                            $detail['quantity'] ?? null,
                            $detail['rate'] ?? null,
                            $detail['amount'] ?? 0,
                            $detail['metadata'] ?? null,
                        ]
                    );
                }

                $this->backfillOvertimeAllocations($periodId, $runId, $employeeId, $snapshots, $capturedAt);
            }
            $this->execute('UPDATE hr_payroll_periods SET active_calculation_run_id=? WHERE id=?', [$runId, $periodId]);
            $this->execute("UPDATE hr_payroll_calculation_runs SET status='legacy',completed_at=? WHERE id=?", [$capturedAt, $runId]);
        }
    }

    private function backfillOvertimeAllocations(int $periodId, int $runId, int $employeeId, array $snapshots, string $capturedAt): void
    {
        foreach ($snapshots as $snapshot) {
            if ((string) ($snapshot['source'] ?? '') !== 'overtime_approved') {
                continue;
            }
            $payload = json_decode((string) ($snapshot['payload'] ?? '{}'), true) ?: [];
            $source = is_array($payload['source'] ?? null) ? $payload['source'] : [];
            $rows = $source['source_metadata']['rows'] ?? [];
            $trace = $payload['formula'] ?? [];
            $rate = (float) ($trace[0]['rate'] ?? 0);
            foreach ($rows as $row) {
                $overtimeId = (int) ($row['id'] ?? 0);
                if ($overtimeId <= 0) {
                    continue;
                }
                $existing = (int) $this->query(
                    'SELECT id FROM hr_payroll_overtime_allocations WHERE overtime_id=? LIMIT 1',
                    [$overtimeId]
                )->fetchColumn();
                $workDate = (string) ($row['work_date'] ?? ($source['source_period']['start'] ?? ''));
                $hasValidWorkDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate) === 1
                    && checkdate((int) substr($workDate, 5, 2), (int) substr($workDate, 8, 2), (int) substr($workDate, 0, 4));
                $sourceMonth = $hasValidWorkDate ? substr($workDate, 0, 7) : '1900-01';
                $minutes = max(0, (int) ($row['eligible_minutes'] ?? 0));
                $amount = round($minutes / 60 * $rate, 2);
                if ($existing === 0) {
                    $reviewRequired = !$hasValidWorkDate || $rate <= 0;
                    $history = $reviewRequired ? json_encode([[
                        'period_id' => $periodId,
                        'run_id' => $runId,
                        'employee_id' => $employeeId,
                        'revision_no' => 1,
                        'reason' => !$hasValidWorkDate ? 'legacy_source_month_unavailable' : 'legacy_overtime_rate_unavailable',
                    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
                    $this->execute(
                        'INSERT INTO hr_payroll_overtime_allocations
                            (overtime_id,employee_id,source_month,target_period_id,run_id,revision_no,rate,amount,actor_id,allocated_at,review_required,allocation_history_payload)
                         VALUES (?,?,?,?,?,1,?,?,0,?,?,?)',
                        [$overtimeId, $employeeId, $sourceMonth, $periodId, $runId, $rate, $amount, $capturedAt, (int) $reviewRequired, $history]
                    );
                    continue;
                }

                $allocation = $this->query(
                    'SELECT allocation_history_payload FROM hr_payroll_overtime_allocations WHERE overtime_id=? LIMIT 1',
                    [$overtimeId]
                )->fetch(PDO::FETCH_ASSOC);
                $history = json_decode((string) ($allocation['allocation_history_payload'] ?? '[]'), true) ?: [];
                $legacyAllocation = ['period_id' => $periodId, 'run_id' => $runId, 'employee_id' => $employeeId, 'revision_no' => 1];
                $historyAlreadyRecorded = false;
                foreach ($history as $entry) {
                    if (is_array($entry)
                        && (int) ($entry['period_id'] ?? 0) === $periodId
                        && (int) ($entry['run_id'] ?? 0) === $runId
                        && (int) ($entry['employee_id'] ?? 0) === $employeeId
                        && (int) ($entry['revision_no'] ?? 0) === 1) {
                        $historyAlreadyRecorded = true;
                        break;
                    }
                }
                if (!$historyAlreadyRecorded) {
                    $history[] = $legacyAllocation;
                }
                $this->execute(
                    'UPDATE hr_payroll_overtime_allocations SET review_required=1,allocation_history_payload=? WHERE overtime_id=?',
                    [json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $overtimeId]
                );
            }
        }
    }
}
