<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrBusinessTripManualReimbursement extends AbstractMigration
{
    public function up(): void
    {
        $this->addColumnIfMissing('hr_business_trips', 'trip_name', "ALTER TABLE hr_business_trips ADD COLUMN trip_name VARCHAR(160) NULL AFTER trip_number");
        $this->addColumnIfMissing('hr_business_trips', 'transport_land', "ALTER TABLE hr_business_trips ADD COLUMN transport_land VARCHAR(160) NULL AFTER transport_mode");
        $this->addColumnIfMissing('hr_business_trips', 'transport_sea', "ALTER TABLE hr_business_trips ADD COLUMN transport_sea VARCHAR(160) NULL AFTER transport_land");
        $this->addColumnIfMissing('hr_business_trips', 'transport_air', "ALTER TABLE hr_business_trips ADD COLUMN transport_air VARCHAR(160) NULL AFTER transport_sea");
        $this->addColumnIfMissing('hr_business_trips', 'claim_status', "ALTER TABLE hr_business_trips ADD COLUMN claim_status VARCHAR(30) NOT NULL DEFAULT 'not_ready' AFTER completed_at");
        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'entered_by', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN entered_by BIGINT NULL AFTER planned_amount");
        $this->addColumnIfMissing('hr_business_trip_cost_plans', 'entered_at', "ALTER TABLE hr_business_trip_cost_plans ADD COLUMN entered_at DATETIME NULL AFTER entered_by");
    }

    public function down(): void
    {
        $this->dropColumnIfExists('hr_business_trip_cost_plans', 'entered_at');
        $this->dropColumnIfExists('hr_business_trip_cost_plans', 'entered_by');
        $this->dropColumnIfExists('hr_business_trips', 'claim_status');
        $this->dropColumnIfExists('hr_business_trips', 'transport_air');
        $this->dropColumnIfExists('hr_business_trips', 'transport_sea');
        $this->dropColumnIfExists('hr_business_trips', 'transport_land');
        $this->dropColumnIfExists('hr_business_trips', 'trip_name');
    }

    private function addColumnIfMissing(string $table, string $column, string $sql): void
    {
        if (!$this->table($table)->hasColumn($column)) {
            $this->execute($sql);
        }
    }

    private function dropColumnIfExists(string $table, string $column): void
    {
        if ($this->table($table)->hasColumn($column)) {
            $this->execute("ALTER TABLE {$table} DROP COLUMN {$column}");
        }
    }
}
