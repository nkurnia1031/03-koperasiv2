<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollTaxRuleVersions extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_employees', 'hr_payroll_tax_brackets', 'hr_audit_logs', 'hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migrasi versi pajak membutuhkan tabel {$table}.");
            }
        }

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_payroll_tax_rule_versions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    source_reference VARCHAR(512) NOT NULL DEFAULT '',
    source_version VARCHAR(160) NOT NULL,
    effective_from DATE NOT NULL,
    draft_effective_date DATE NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'draft',
    approved_effective_date DATE NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    superseded_by_version_id BIGINT UNSIGNED NULL,
    superseded_at DATETIME NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_payroll_tax_draft_effective_date (draft_effective_date),
    UNIQUE KEY uq_hr_payroll_tax_approved_effective_date (approved_effective_date),
    KEY idx_hr_payroll_tax_source_version_date (source_version, effective_from),
    KEY idx_hr_payroll_tax_version_status_date (status, effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        if (!$this->columnExists('hr_payroll_tax_brackets', 'tax_rule_version_id')) {
            $this->execute('ALTER TABLE hr_payroll_tax_brackets ADD COLUMN tax_rule_version_id BIGINT UNSIGNED NULL AFTER id');
        }

        foreach ($this->query('SELECT DISTINCT effective_from FROM hr_payroll_tax_brackets ORDER BY effective_from')->fetchAll() as $row) {
            $effectiveFrom = (string) $row['effective_from'];
            $existingVersion = $this->fetchColumnValue(
                'SELECT id FROM hr_payroll_tax_rule_versions WHERE effective_from=? LIMIT 1',
                [$effectiveFrom]
            );
            if ($existingVersion !== false) {
                continue;
            }
            $sourceVersion = 'legacy-import-unverified-' . $effectiveFrom;
            $this->execute(
                'INSERT INTO hr_payroll_tax_rule_versions (source_reference, source_version, effective_from, draft_effective_date, status) VALUES (?, ?, ?, ?, \'draft\')',
                ['', $sourceVersion, $effectiveFrom, $effectiveFrom]
            );
        }
        $this->execute(<<<'SQL'
UPDATE hr_payroll_tax_brackets b
JOIN hr_payroll_tax_rule_versions v
  ON v.source_version=CONCAT('legacy-import-unverified-', DATE_FORMAT(b.effective_from, '%Y-%m-%d'))
SET b.tax_rule_version_id=v.id
WHERE b.tax_rule_version_id IS NULL
SQL);

        $unassigned = (int) $this->query('SELECT COUNT(*) FROM hr_payroll_tax_brackets WHERE tax_rule_version_id IS NULL')->fetchColumn();
        if ($unassigned > 0) {
            throw new RuntimeException('Sebagian bracket pajak belum dapat dipasangkan ke versi draft.');
        }
        $this->execute('ALTER TABLE hr_payroll_tax_brackets MODIFY tax_rule_version_id BIGINT UNSIGNED NOT NULL');
        $this->execute('ALTER TABLE hr_payroll_tax_brackets ADD KEY idx_hr_payroll_tax_bracket_version (tax_rule_version_id, ptkp_status, active, gross_min)');
        $this->execute('ALTER TABLE hr_payroll_tax_brackets ADD CONSTRAINT fk_hr_payroll_tax_bracket_version FOREIGN KEY (tax_rule_version_id) REFERENCES hr_payroll_tax_rule_versions (id) ON DELETE RESTRICT');

        $permissions = [
            ['hrd.payroll.tax.view', 'Lihat aturan pajak payroll', 'Melihat sumber, versi, dan bracket PPh21 payroll'],
            ['hrd.payroll.tax.manage', 'Kelola draft aturan pajak', 'Membuat dan memperbarui draft sumber serta bracket PPh21'],
            ['hrd.payroll.tax.approve', 'Setujui aturan pajak payroll', 'Menyetujui versi aturan PPh21 yang efektif untuk payroll'],
        ];
        foreach ($permissions as [$code, $name, $description]) {
            $this->execute('INSERT IGNORE INTO hr_permissions (code, name, description) VALUES (?, ?, ?)', [$code, $name, $description]);
        }

        $mapping = [
            'super_admin' => ['hrd.payroll.tax.view', 'hrd.payroll.tax.manage', 'hrd.payroll.tax.approve'],
            'payroll_admin' => ['hrd.payroll.tax.view', 'hrd.payroll.tax.manage'],
            'bendahara' => ['hrd.payroll.tax.view', 'hrd.payroll.tax.approve'],
        ];
        foreach ($mapping as $role => $permissionCodes) {
            foreach ($permissionCodes as $permission) {
                $this->execute(<<<'SQL'
INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
WHERE r.code=? AND p.code=?
SQL, [$role, $permission]);
            }
        }

        if (!$this->columnExists('hr_employees', 'ptkp_status')) {
            throw new RuntimeException('Migrasi versi pajak membutuhkan kolom hr_employees.ptkp_status.');
        }
        $this->execute("UPDATE hr_employees SET ptkp_status='' WHERE ptkp_status='0'");
        $this->execute("ALTER TABLE hr_employees MODIFY ptkp_status VARCHAR(20) NOT NULL DEFAULT ''");
    }

    public function down(): void
    {
        if ($this->tableExists('hr_payroll_tax_rule_versions')) {
            $unsafe = (int) $this->query(
                "SELECT COUNT(*) FROM hr_payroll_tax_rule_versions
                 WHERE status<>'draft'
                    OR source_reference<>''
                    OR source_version<>CONCAT('legacy-import-unverified-', DATE_FORMAT(effective_from, '%Y-%m-%d'))"
            )->fetchColumn();
            if ($unsafe > 0) {
                throw new RuntimeException('Rollback ditolak karena versi pajak sudah dikonfigurasi atau disetujui.');
            }
        }

        if ($this->tableExists('hr_employees') && $this->columnExists('hr_employees', 'ptkp_status')) {
            $unverifiedStatusCount = (int) $this->query(
                "SELECT COUNT(*) FROM hr_employees WHERE ptkp_status=''"
            )->fetchColumn();
            if ($unverifiedStatusCount > 0) {
                throw new RuntimeException('Rollback ditolak karena masih ada status PTKP yang belum diverifikasi. Tetapkan status melalui halaman pajak sebelum rollback.');
            }
            $this->execute("ALTER TABLE hr_employees MODIFY ptkp_status VARCHAR(20) NOT NULL DEFAULT '0'");
        }

        if ($this->tableExists('hr_payroll_tax_brackets') && $this->columnExists('hr_payroll_tax_brackets', 'tax_rule_version_id')) {
            $this->execute('ALTER TABLE hr_payroll_tax_brackets DROP FOREIGN KEY fk_hr_payroll_tax_bracket_version');
            $this->execute('ALTER TABLE hr_payroll_tax_brackets DROP INDEX idx_hr_payroll_tax_bracket_version');
            $this->execute('ALTER TABLE hr_payroll_tax_brackets DROP COLUMN tax_rule_version_id');
        }
        $this->execute('DROP TABLE IF EXISTS hr_payroll_tax_rule_versions');

        if ($this->tableExists('hr_role_permissions') && $this->tableExists('hr_permissions')) {
            $this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code IN ('hrd.payroll.tax.view','hrd.payroll.tax.manage','hrd.payroll.tax.approve')");
            $this->execute("DELETE FROM hr_permissions WHERE code IN ('hrd.payroll.tax.view','hrd.payroll.tax.manage','hrd.payroll.tax.approve')");
        }
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->fetchColumnValue(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        ) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->fetchColumnValue(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',
            [$table, $column]
        ) > 0;
    }

    private function fetchColumnValue(string $sql, array $params = []): mixed
    {
        $statement = $this->getAdapter()->getConnection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchColumn();
    }
}
