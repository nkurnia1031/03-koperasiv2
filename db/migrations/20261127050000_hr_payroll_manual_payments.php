<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollManualPayments extends AbstractMigration
{
    public function up(): void
    {
        foreach ([
            'hr_payroll_periods', 'hr_payroll_finalizations', 'hr_payroll_slips',
            'hr_employees', 'hr_audit_logs', 'hr_permissions', 'hr_roles', 'hr_role_permissions',
        ] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException('Prasyarat pencatatan pembayaran payroll tidak tersedia: ' . $table);
            }
        }

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_payment_records (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    period_id BIGINT UNSIGNED NOT NULL,
    finalization_id BIGINT UNSIGNED NOT NULL,
    slip_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    revision_no INT UNSIGNED NOT NULL DEFAULT 0,
    amount DECIMAL(15,2) NOT NULL,
    payment_date DATE NOT NULL,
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
    UNIQUE KEY uq_hr_payroll_payment_idempotency (idempotency_key),
    KEY idx_hr_payroll_payment_period_employee (period_id,employee_id,created_at),
    CONSTRAINT fk_hr_payroll_payment_period FOREIGN KEY (period_id) REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_payment_finalization FOREIGN KEY (finalization_id) REFERENCES hr_payroll_finalizations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_payment_slip FOREIGN KEY (slip_id) REFERENCES hr_payroll_slips(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_payment_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_payment_statuses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    period_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    slip_id BIGINT UNSIGNED NOT NULL,
    payment_status VARCHAR(16) NOT NULL,
    payment_record_id BIGINT UNSIGNED NULL,
    idempotency_key CHAR(64) NOT NULL,
    request_hash CHAR(64) NOT NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_payroll_payment_status_period_employee (period_id,employee_id),
    KEY idx_hr_payroll_payment_status_slip (slip_id),
    CONSTRAINT fk_hr_payroll_payment_status_period FOREIGN KEY (period_id) REFERENCES hr_payroll_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_payment_status_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_payment_status_slip FOREIGN KEY (slip_id) REFERENCES hr_payroll_slips(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_payroll_payment_status_record FOREIGN KEY (payment_record_id) REFERENCES hr_payroll_payment_records(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $permissions = [
            'hrd.payroll.payment.view' => 'Lihat status pembayaran payroll',
            'hrd.payroll.payment.record' => 'Catat pembayaran payroll manual',
            'hrd.payroll.payment.export' => 'Ekspor transfer payroll sensitif',
        ];
        foreach ($permissions as $code => $name) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code,name) VALUES (?,?)', [$code, $name]);
        }

        $grants = [
            'bendahara' => array_keys($permissions),
            'payroll_admin' => ['hrd.payroll.payment.view'],
            'ketua' => ['hrd.payroll.payment.view'],
            'auditor' => ['hrd.payroll.payment.view'],
            'super_admin' => ['hrd.payroll.payment.view'],
        ];
        foreach ($grants as $role => $codes) {
            foreach ($codes as $code) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions(role_id,permission_id)
                     SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?',
                    [$role, $code]
                );
            }
        }
    }

    public function down(): void
    {
        foreach (['hr_payroll_payment_statuses', 'hr_payroll_payment_records'] as $table) {
            if (!$this->tableExists($table)) continue;
            $row = $this->fetchRow('SELECT COUNT(*) total FROM ' . $table);
            $total = is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0);
            if ($total > 0) {
                throw new RuntimeException('Rollback pembayaran payroll ditolak karena status atau bukti audit harus dipertahankan.');
            }
        }

        $codes = [
            'hrd.payroll.payment.view',
            'hrd.payroll.payment.record',
            'hrd.payroll.payment.export',
        ];
        $placeholders = implode(',', array_fill(0, count($codes), '?'));
        $this->execute('DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code IN (' . $placeholders . ')', $codes);
        $this->execute('DELETE FROM hr_permissions WHERE code IN (' . $placeholders . ')', $codes);
        $this->execute('DROP TABLE IF EXISTS hr_payroll_payment_statuses');
        $this->execute('DROP TABLE IF EXISTS hr_payroll_payment_records');
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchRow("SELECT COUNT(*) total FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='" . $table . "'");

        $total = is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0);

        return $total === 1;
    }
}
