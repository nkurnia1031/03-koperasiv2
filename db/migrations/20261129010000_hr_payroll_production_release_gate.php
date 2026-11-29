<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollProductionReleaseGate extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_permissions', 'hr_roles', 'hr_role_permissions'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException('Prasyarat permission gate release payroll tidak tersedia: ' . $table);
            }
        }

        foreach ([
            'hrd.payroll.release.view' => 'Lihat gate kesiapan payroll produksi',
            'hrd.payroll.release.evidence.manage' => 'Kelola bukti gate payroll produksi',
            'hrd.payroll.release.accept' => 'Terima gate kesiapan payroll produksi',
            'hrd.payroll.release.activate' => 'Aktifkan gate finalisasi payroll produksi',
        ] as $code => $name) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code,name) VALUES (?,?)', [$code, $name]);
        }

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_release_evidence (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    evidence_key VARCHAR(64) NOT NULL,
    evidence_status ENUM('accepted','failed') NOT NULL,
    reference_url VARCHAR(1024) NOT NULL,
    evidence_version VARCHAR(160) NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_hr_payroll_release_evidence_key_id (evidence_key,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_release_decisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    decision_type ENUM('accepted','activated') NOT NULL,
    accepted_decision_id BIGINT UNSIGNED NULL,
    evidence_snapshot JSON NOT NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_hr_payroll_release_decision_type_id (decision_type,id),
    KEY idx_hr_payroll_release_acceptance (accepted_decision_id),
    CONSTRAINT fk_hr_payroll_release_acceptance FOREIGN KEY (accepted_decision_id)
        REFERENCES hr_payroll_release_decisions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_release_gate_lock (
    id TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute('INSERT IGNORE INTO hr_payroll_release_gate_lock (id) VALUES (1)');
    }

    public function down(): void
    {
        foreach (['hr_payroll_release_decisions', 'hr_payroll_release_evidence'] as $table) {
            if ($this->tableExists($table)) {
                $row = $this->fetchRow('SELECT COUNT(*) total FROM ' . $table);
                if ($this->total($row) > 0) {
                    throw new RuntimeException('Rollback release payroll ditolak karena riwayat bukti dan keputusan harus dipertahankan.');
                }
            }
        }

        $permissionCodes = [
            'hrd.payroll.release.view',
            'hrd.payroll.release.evidence.manage',
            'hrd.payroll.release.accept',
            'hrd.payroll.release.activate',
        ];
        $placeholders = implode(',', array_fill(0, count($permissionCodes), '?'));
        $grantCount = $this->fetchRow(
            'SELECT COUNT(*) total FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code IN (' . $placeholders . ')',
            $permissionCodes
        );
        if ($this->total($grantCount) > 0) {
            throw new RuntimeException('Rollback release payroll ditolak karena permission sudah diberikan ke role.');
        }

        $this->execute('DROP TABLE IF EXISTS hr_payroll_release_decisions');
        $this->execute('DROP TABLE IF EXISTS hr_payroll_release_evidence');
        $this->execute('DROP TABLE IF EXISTS hr_payroll_release_gate_lock');
        $this->execute('DELETE FROM hr_permissions WHERE code IN (' . $placeholders . ')', $permissionCodes);
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        )->fetchColumn() > 0;
    }

    private function total(mixed $row): int
    {
        return is_array($row) ? (int) ($row['total'] ?? 0) : (int) ($row->total ?? 0);
    }
}
