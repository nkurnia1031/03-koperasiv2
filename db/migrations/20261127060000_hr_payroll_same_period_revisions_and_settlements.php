<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollSamePeriodRevisionsAndSettlements extends AbstractMigration
{
    public function up(): void
    {
        foreach ([
            'hr_payroll_periods', 'hr_payroll_finalizations', 'hr_payroll_slips',
            'hr_payrolls', 'hr_payroll_payment_records', 'hr_payroll_payment_statuses',
            'hr_employees', 'hr_audit_logs',
        ] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException('Prasyarat revisi dan settlement payroll tidak tersedia: ' . $table);
            }
        }
        foreach ([
            ['hr_payroll_finalizations', 'calculation_run_id'],
            ['hr_payroll_finalizations', 'revision_no'],
            ['hr_payroll_finalizations', 'approval_request_id'],
            ['hr_payroll_slips', 'finalization_id'],
        ] as [$table, $column]) {
            if (!$this->columnExists($table, $column)) {
                throw new RuntimeException('Kolom revisi payroll tidak tersedia: ' . $table . '.' . $column);
            }
        }

        if ($this->indexExists('hr_payroll_finalizations', 'uq_hr_payroll_finalization_period')) {
            $this->execute('ALTER TABLE hr_payroll_finalizations DROP INDEX uq_hr_payroll_finalization_period');
        }
        if (!$this->indexExists('hr_payroll_finalizations', 'uq_hr_payroll_finalization_period_revision')) {
            $this->execute('ALTER TABLE hr_payroll_finalizations ADD UNIQUE KEY uq_hr_payroll_finalization_period_revision (period_id,revision_no)');
        }
        if (!$this->indexExists('hr_payroll_slips', 'idx_hr_payroll_slip_payroll')) {
            $this->execute('ALTER TABLE hr_payroll_slips ADD KEY idx_hr_payroll_slip_payroll (payroll_id)');
        }
        if ($this->indexExists('hr_payroll_slips', 'uq_hr_payroll_slip_payroll')) {
            $this->execute('ALTER TABLE hr_payroll_slips DROP INDEX uq_hr_payroll_slip_payroll');
        }
        if (!$this->indexExists('hr_payroll_slips', 'uq_hr_payroll_slip_finalization_payroll')) {
            $this->execute('ALTER TABLE hr_payroll_slips ADD UNIQUE KEY uq_hr_payroll_slip_finalization_payroll (finalization_id,payroll_id)');
        }

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_settlement_movements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    period_id BIGINT UNSIGNED NOT NULL,
    finalization_id BIGINT UNSIGNED NOT NULL,
    slip_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    movement_type VARCHAR(32) NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    actual_date DATE NOT NULL,
    transaction_reference VARCHAR(120) NOT NULL,
    storage_path VARCHAR(255) NOT NULL,
    proof_mime_type VARCHAR(100) NOT NULL,
    proof_extension VARCHAR(12) NOT NULL,
    proof_file_size BIGINT UNSIGNED NOT NULL,
    proof_sha256 CHAR(64) NOT NULL,
    idempotency_key CHAR(64) NOT NULL,
    request_hash CHAR(64) NOT NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_payroll_settlement_idempotency (idempotency_key),
    KEY idx_hr_payroll_settlement_period_employee (period_id,employee_id,created_at,id),
    CONSTRAINT fk_hr_payroll_settlement_period FOREIGN KEY (period_id) REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_settlement_finalization FOREIGN KEY (finalization_id) REFERENCES hr_payroll_finalizations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_settlement_slip FOREIGN KEY (slip_id) REFERENCES hr_payroll_slips(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_settlement_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        if ($this->tableExists('hr_payroll_settlement_movements')) {
            $row = $this->fetchRow('SELECT COUNT(*) total FROM hr_payroll_settlement_movements');
            if ($this->total($row) > 0) {
                throw new RuntimeException('Rollback settlement payroll ditolak karena bukti pembayaran/refund harus dipertahankan.');
            }
        }

        $multipleFinalizations = $this->fetchRow(
            'SELECT COUNT(*) total FROM (SELECT period_id FROM hr_payroll_finalizations GROUP BY period_id HAVING COUNT(*)>1) revisions'
        );
        if ($this->total($multipleFinalizations) > 0) {
            throw new RuntimeException('Rollback revisi payroll ditolak karena revisi final tambahan harus dipertahankan.');
        }
        $multipleSlips = $this->fetchRow(
            'SELECT COUNT(*) total FROM (SELECT payroll_id FROM hr_payroll_slips GROUP BY payroll_id HAVING COUNT(*)>1) revisions'
        );
        if ($this->total($multipleSlips) > 0) {
            throw new RuntimeException('Rollback revisi payroll ditolak karena slip historis tambahan harus dipertahankan.');
        }

        $this->execute('DROP TABLE IF EXISTS hr_payroll_settlement_movements');
        if ($this->indexExists('hr_payroll_finalizations', 'uq_hr_payroll_finalization_period_revision')) {
            $this->execute('ALTER TABLE hr_payroll_finalizations DROP INDEX uq_hr_payroll_finalization_period_revision');
        }
        if (!$this->indexExists('hr_payroll_finalizations', 'uq_hr_payroll_finalization_period')) {
            $this->execute('ALTER TABLE hr_payroll_finalizations ADD UNIQUE KEY uq_hr_payroll_finalization_period (period_id)');
        }
        if ($this->indexExists('hr_payroll_slips', 'uq_hr_payroll_slip_finalization_payroll')) {
            $this->execute('ALTER TABLE hr_payroll_slips DROP INDEX uq_hr_payroll_slip_finalization_payroll');
        }
        if (!$this->indexExists('hr_payroll_slips', 'uq_hr_payroll_slip_payroll')) {
            $this->execute('ALTER TABLE hr_payroll_slips ADD UNIQUE KEY uq_hr_payroll_slip_payroll (payroll_id)');
        }
        if ($this->indexExists('hr_payroll_slips', 'idx_hr_payroll_slip_payroll')) {
            $this->execute('ALTER TABLE hr_payroll_slips DROP INDEX idx_hr_payroll_slip_payroll');
        }
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchRow(
            'SELECT COUNT(*) total FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        );

        return $this->total($row) === 1;
    }

    private function columnExists(string $table, string $column): bool
    {
        $row = $this->fetchRow(
            'SELECT COUNT(*) total FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',
            [$table, $column]
        );

        return $this->total($row) === 1;
    }

    private function indexExists(string $table, string $index): bool
    {
        $row = $this->fetchRow(
            'SELECT COUNT(*) total FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=?',
            [$table, $index]
        );

        return $this->total($row) > 0;
    }

    private function total(mixed $row): int
    {
        return is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0);
    }
}
