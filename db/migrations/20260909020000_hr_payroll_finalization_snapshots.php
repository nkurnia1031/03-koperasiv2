<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollFinalizationSnapshots extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_payroll_periods', 'hr_payrolls', 'hr_approval_requests'] as $table) {
            $row = $this->fetchRow("SELECT COUNT(*) total FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='" . $table . "'");
            $total = is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0);
            if ($total !== 1) {
                throw new RuntimeException('Prerequisite finalisasi payroll tidak tersedia: ' . $table);
            }
        }
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_finalizations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    period_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT NOT NULL,
    approval_request_id BIGINT UNSIGNED NOT NULL,
    policy_id BIGINT UNSIGNED NOT NULL,
    policy_version INT UNSIGNED NOT NULL,
    final_hash CHAR(64) NOT NULL,
    correlation_id CHAR(36) NOT NULL,
    finalized_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_payroll_finalization_period (period_id),
    UNIQUE KEY uq_hr_payroll_finalization_correlation (correlation_id),
    CONSTRAINT fk_hr_payroll_finalization_period FOREIGN KEY (period_id) REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_slips (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    finalization_id BIGINT UNSIGNED NOT NULL,
    period_id BIGINT UNSIGNED NOT NULL,
    payroll_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    gross DECIMAL(15,2) NOT NULL,
    deductions DECIMAL(15,2) NOT NULL,
    net DECIMAL(15,2) NOT NULL,
    snapshot JSON NOT NULL,
    slip_hash CHAR(64) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'final',
    finalized_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_payroll_slip_payroll (payroll_id),
    CONSTRAINT fk_hr_payroll_slip_finalization FOREIGN KEY (finalization_id) REFERENCES hr_payroll_finalizations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_slip_period FOREIGN KEY (period_id) REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_slip_payroll FOREIGN KEY (payroll_id) REFERENCES hr_payrolls(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS hr_payroll_slips');
        $this->execute('DROP TABLE IF EXISTS hr_payroll_finalizations');
    }
}
