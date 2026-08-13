<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrBusinessTripSettlementHistory extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_business_trip_settlement_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    settlement_id BIGINT UNSIGNED NOT NULL,
    trip_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT NULL,
    action VARCHAR(40) NOT NULL,
    status_before VARCHAR(30) NOT NULL,
    status_after VARCHAR(30) NOT NULL,
    total_expense DECIMAL(15,2) NOT NULL DEFAULT 0,
    advance_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    payable_to_employee DECIMAL(15,2) NOT NULL DEFAULT 0,
    refundable_by_employee DECIMAL(15,2) NOT NULL DEFAULT 0,
    note TEXT NULL,
    expenses_json LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hr_trip_settlement_history (trip_id, created_at),
    CONSTRAINT fk_hr_trip_settlement_history_settlement
        FOREIGN KEY (settlement_id) REFERENCES hr_business_trip_settlements(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hr_trip_settlement_history_trip
        FOREIGN KEY (trip_id) REFERENCES hr_business_trips(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS hr_business_trip_settlement_history');
    }
}
