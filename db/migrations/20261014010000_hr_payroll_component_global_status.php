<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrPayrollComponentGlobalStatus extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_salary_components', 'hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration status global komponen membutuhkan tabel {$table}.");
            }
        }

        $protectedDefaults = (int) $this->query(
            "SELECT COUNT(DISTINCT code) FROM hr_salary_components
             WHERE code IN ('base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate')"
        )->fetchColumn();
        if ($protectedDefaults !== 4) {
            throw new RuntimeException('Migration status global komponen membutuhkan empat komponen default terlindungi.');
        }

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_salary_component_global_statuses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    component_id BIGINT UNSIGNED NOT NULL,
    is_enabled TINYINT(1) NOT NULL,
    effective_from DATE NOT NULL,
    actor_id INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hr_salary_component_global_status_effective (component_id, effective_from, id),
    CONSTRAINT fk_hr_salary_component_global_status_component FOREIGN KEY (component_id)
        REFERENCES hr_salary_components(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
INSERT INTO hr_salary_component_global_statuses (component_id, is_enabled, effective_from, actor_id)
SELECT id, 1, '1900-01-01', 0
FROM hr_salary_components
WHERE code IN ('base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate')
  AND NOT EXISTS (
      SELECT 1 FROM hr_salary_component_global_statuses s WHERE s.component_id = hr_salary_components.id
  )
SQL);

        $this->execute("INSERT IGNORE INTO hr_permissions (code, name) VALUES ('hrd.payroll.component.manage', 'Kelola komponen gaji')");
        $this->execute("INSERT IGNORE INTO hr_permissions (code, name) VALUES ('hrd.payroll.component.assign', 'Tetapkan komponen gaji karyawan')");
        foreach (['super_admin', 'payroll_admin', 'bendahara'] as $role) {
            foreach (['hrd.payroll.component.manage', 'hrd.payroll.component.assign'] as $permission) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
                     SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
                     WHERE r.code = ? AND p.code = ?',
                    [$role, $permission]
                );
            }
        }
    }

    public function down(): void
    {
        if ($this->tableExists('hr_salary_component_global_statuses')) {
            $customStatusCount = (int) $this->query(
                "SELECT COUNT(*) FROM hr_salary_component_global_statuses WHERE actor_id <> 0 OR effective_from <> '1900-01-01'"
            )->fetchColumn();
            if ($customStatusCount > 0) {
                throw new RuntimeException('Status global komponen sudah memiliki histori dan tidak dapat dihapus melalui rollback.');
            }
            $this->execute('DROP TABLE hr_salary_component_global_statuses');
        }
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        )->fetchColumn() > 0;
    }
}
