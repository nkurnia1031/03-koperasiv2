<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrOvertimeOrders extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_overtime_orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_number VARCHAR(50) NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    work_date DATE NOT NULL,
    description TEXT NOT NULL,
    issued_by BIGINT UNSIGNED NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hr_overtime_order_number (order_number),
    KEY idx_hr_overtime_order_employee_date (employee_id, work_date, status),
    CONSTRAINT fk_hr_overtime_order_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        if (!$this->table('hr_overtime_requests')->hasColumn('order_id')) {
            $this->execute("ALTER TABLE hr_overtime_requests ADD COLUMN order_id BIGINT UNSIGNED NULL AFTER employee_id");
        }
        if (!$this->table('hr_overtime_requests')->hasColumn('evidence_notes')) {
            $this->execute("ALTER TABLE hr_overtime_requests ADD COLUMN evidence_notes VARCHAR(255) NULL AFTER project");
        }
    }

    public function down(): void
    {
        if ($this->table('hr_overtime_requests')->hasColumn('evidence_notes')) {
            $this->execute("ALTER TABLE hr_overtime_requests DROP COLUMN evidence_notes");
        }
        if ($this->table('hr_overtime_requests')->hasColumn('order_id')) {
            $this->execute("ALTER TABLE hr_overtime_requests DROP COLUMN order_id");
        }
        $this->execute("DROP TABLE IF EXISTS hr_overtime_orders");
    }
}
