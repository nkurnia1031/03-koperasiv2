<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrBusinessTripReimbursementPayments extends AbstractMigration
{
    private const PERMISSIONS = [
        ['hrd.trip.reimbursement.view', 'Lihat status dan bukti pembayaran reimbursement dinas'],
        ['hrd.trip.reimbursement.pay', 'Catat pembayaran manual reimbursement dinas'],
    ];

    private const ROLE_GRANTS = [
        'super_admin' => ['hrd.trip.reimbursement.view', 'hrd.trip.reimbursement.pay'],
        'bendahara' => ['hrd.trip.reimbursement.view', 'hrd.trip.reimbursement.pay'],
        'ketua' => ['hrd.trip.reimbursement.view'],
        'auditor' => ['hrd.trip.reimbursement.view'],
    ];

    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_reimbursement_payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    trip_id BIGINT UNSIGNED NOT NULL,
    settlement_id BIGINT UNSIGNED NOT NULL,
    payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
    paid_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    paid_date DATE NULL,
    transaction_reference VARCHAR(120) NULL,
    proof_storage_path VARCHAR(500) NULL,
    proof_sha256 CHAR(64) NULL,
    proof_mime_type VARCHAR(100) NULL,
    proof_extension VARCHAR(16) NULL,
    proof_file_size BIGINT UNSIGNED NULL,
    note TEXT NULL,
    paid_by BIGINT NULL,
    paid_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_trip_reimb_payment_trip (trip_id),
    UNIQUE KEY uq_hr_trip_reimb_payment_settlement (settlement_id),
    KEY idx_hr_trip_reimb_payment_status (payment_status, paid_date),
    CONSTRAINT fk_hr_trip_reimb_payment_trip FOREIGN KEY (trip_id) REFERENCES hr_business_trips(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_trip_reimb_payment_settlement FOREIGN KEY (settlement_id) REFERENCES hr_business_trip_settlements(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        foreach (self::PERMISSIONS as [$code, $name]) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)', [$code, $name]);
        }

        foreach (self::ROLE_GRANTS as $roleCode => $codes) {
            foreach ($codes as $permissionCode) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
                     SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
                     WHERE r.code = ? AND p.code = ?',
                    [$roleCode, $permissionCode]
                );
            }
        }
    }

    public function down(): void
    {
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE p.code IN ('hrd.trip.reimbursement.view', 'hrd.trip.reimbursement.pay')"
        );
        $this->execute("DELETE FROM hr_permissions WHERE code IN ('hrd.trip.reimbursement.view', 'hrd.trip.reimbursement.pay')");
        $this->execute('DROP TABLE IF EXISTS hr_business_trip_reimbursement_payments');
    }
}
