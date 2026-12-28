<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrLeaveTypesPaidFlagAndSeeds extends AbstractMigration
{
    private const SPECIAL_TYPES = [
        ['maternity', 'Cuti Melahirkan', 'special', 90.0, 1, 0, 1],
        ['marriage', 'Cuti Menikah', 'special', 3.0, 1, 0, 1],
        ['bereavement', 'Cuti Duka', 'special', 2.0, 0, 0, 1],
    ];

    public function up(): void
    {
        if (!$this->columnExists('hr_leave_types', 'is_paid')) {
            $this->execute('ALTER TABLE hr_leave_types ADD COLUMN is_paid TINYINT(1) NOT NULL DEFAULT 1 AFTER deducts_balance');
        }

        $this->execute("UPDATE hr_leave_types SET is_paid = 0 WHERE code IN ('unpaid', 'sick') OR category IN ('unpaid', 'sick')");
        $this->execute("UPDATE hr_leave_types SET is_paid = 1 WHERE code = 'annual' OR category = 'annual'");

        foreach (self::SPECIAL_TYPES as [$code, $name, $category, $defaultDays, $requiresAttachment, $deductsBalance, $isPaid]) {
            $this->execute(
                'INSERT IGNORE INTO hr_leave_types (code, name, category, default_days, requires_attachment, deducts_balance, is_paid, active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)',
                [$code, $name, $category, $defaultDays, $requiresAttachment, $deductsBalance, $isPaid]
            );
        }

        $this->execute(
            'INSERT IGNORE INTO hr_permissions (code, name) VALUES (?, ?)',
            ['hrd.leave.type.manage', 'Kelola master jenis cuti']
        );
        $this->execute(
            "INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
             SELECT r.id, p.id FROM hr_roles r CROSS JOIN hr_permissions p
             WHERE r.code = 'super_admin' AND p.code = 'hrd.leave.type.manage'"
        );
    }

    public function down(): void
    {
        $this->execute(
            "DELETE rp FROM hr_role_permissions rp
             JOIN hr_permissions p ON p.id = rp.permission_id
             WHERE p.code = 'hrd.leave.type.manage'"
        );
        $this->execute("DELETE FROM hr_permissions WHERE code = 'hrd.leave.type.manage'");

        foreach (self::SPECIAL_TYPES as [$code]) {
            $this->execute(
                'DELETE t FROM hr_leave_types t
                 WHERE t.code = ?
                   AND NOT EXISTS (SELECT 1 FROM hr_leave_requests r WHERE r.leave_type_id = t.id)
                   AND NOT EXISTS (SELECT 1 FROM hr_leave_balances b WHERE b.leave_type_id = t.id)
                   AND NOT EXISTS (SELECT 1 FROM hr_leave_policies p WHERE p.leave_type_id = t.id)',
                [$code]
            );
        }

        if ($this->columnExists('hr_leave_types', 'is_paid')) {
            $this->execute('ALTER TABLE hr_leave_types DROP COLUMN is_paid');
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        $row = $this->fetchRow(
            'SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '
            . $this->getAdapter()->getConnection()->quote($table)
            . ' AND COLUMN_NAME = '
            . $this->getAdapter()->getConnection()->quote($column)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }
}
