<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrBusinessTrip extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trips (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, trip_number VARCHAR(60) NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL, purpose TEXT NOT NULL, trip_type VARCHAR(40) NOT NULL DEFAULT 'domestic',
    route_type VARCHAR(40) NOT NULL DEFAULT 'single', start_date DATE NOT NULL, end_date DATE NOT NULL,
    origin VARCHAR(160) NOT NULL, destination VARCHAR(160) NOT NULL, transport_mode VARCHAR(60) NULL,
    hotel_plan VARCHAR(160) NULL, status VARCHAR(30) NOT NULL DEFAULT 'draft', approval_request_id BIGINT UNSIGNED NULL,
    advance_amount DECIMAL(15,2) NOT NULL DEFAULT 0, approved_at DATETIME NULL, completed_at DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_hr_trip_number (trip_number), KEY idx_hr_trip_employee (employee_id,start_date),
    CONSTRAINT fk_hr_trip_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_routes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, trip_id BIGINT UNSIGNED NOT NULL, sequence_no INT UNSIGNED NOT NULL,
    origin VARCHAR(160) NOT NULL, destination VARCHAR(160) NOT NULL, transport_mode VARCHAR(60) NULL,
    distance_km DECIMAL(10,2) NULL, PRIMARY KEY(id), UNIQUE KEY uq_hr_trip_route (trip_id,sequence_no),
    CONSTRAINT fk_hr_trip_route_trip FOREIGN KEY (trip_id) REFERENCES hr_business_trips(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_cost_plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, trip_id BIGINT UNSIGNED NOT NULL, expense_type VARCHAR(60) NOT NULL,
    description VARCHAR(255) NULL, quantity DECIMAL(10,2) NOT NULL DEFAULT 1, unit_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    planned_amount DECIMAL(15,2) NOT NULL DEFAULT 0, PRIMARY KEY(id),
    CONSTRAINT fk_hr_trip_plan_trip FOREIGN KEY (trip_id) REFERENCES hr_business_trips(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_settlements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, trip_id BIGINT UNSIGNED NOT NULL, submitted_at DATETIME NULL,
    verified_by BIGINT NULL, verified_at DATETIME NULL, total_expense DECIMAL(15,2) NOT NULL DEFAULT 0,
    advance_amount DECIMAL(15,2) NOT NULL DEFAULT 0, payable_to_employee DECIMAL(15,2) NOT NULL DEFAULT 0,
    refundable_by_employee DECIMAL(15,2) NOT NULL DEFAULT 0, status VARCHAR(30) NOT NULL DEFAULT 'draft', note TEXT NULL,
    PRIMARY KEY(id), UNIQUE KEY uq_hr_trip_settlement (trip_id),
    CONSTRAINT fk_hr_trip_settlement_trip FOREIGN KEY (trip_id) REFERENCES hr_business_trips(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_expenses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, settlement_id BIGINT UNSIGNED NOT NULL, expense_type VARCHAR(60) NOT NULL,
    description VARCHAR(255) NULL, quantity DECIMAL(10,2) NOT NULL DEFAULT 1, unit_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(15,2) NOT NULL DEFAULT 0, currency CHAR(3) NOT NULL DEFAULT 'IDR', receipt_path VARCHAR(500) NULL,
    occurred_on DATE NOT NULL, PRIMARY KEY(id),
    CONSTRAINT fk_hr_trip_expense_settlement FOREIGN KEY (settlement_id) REFERENCES hr_business_trip_settlements(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $permissions=[['hrd.trip.self','Pengajuan perjalanan dinas'],['hrd.trip.view','Lihat perjalanan dinas'],['hrd.trip.manage','Kelola perjalanan dinas'],['hrd.trip.verify','Verifikasi settlement'],['hrd.trip.cost.view','Lihat biaya perjalanan']];
        foreach($permissions as [$code,$name])$this->execute('INSERT IGNORE INTO hr_permissions (code,name) VALUES (?,?)',[$code,$name]);
        foreach(['employee'=>['hrd.trip.self'],'manager'=>['hrd.trip.self','hrd.trip.view'],'bendahara'=>['hrd.trip.view','hrd.trip.verify','hrd.trip.cost.view'],'super_admin'=>array_column($permissions,0)] as $role=>$codes)foreach($codes as $code)$this->execute('INSERT IGNORE INTO hr_role_permissions (role_id,permission_id) SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p WHERE r.code=? AND p.code=?',[$role,$code]);
    }
    public function down():void{foreach(['hr_business_trip_expenses','hr_business_trip_settlements','hr_business_trip_cost_plans','hr_business_trip_routes','hr_business_trips'] as $table)$this->execute("DROP TABLE IF EXISTS {$table}");$this->execute("DELETE rp FROM hr_role_permissions rp JOIN hr_permissions p ON p.id=rp.permission_id WHERE p.code LIKE 'hrd.trip.%'");$this->execute("DELETE FROM hr_permissions WHERE code LIKE 'hrd.trip.%'");}
}
