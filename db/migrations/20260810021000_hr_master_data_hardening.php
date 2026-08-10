<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrMasterDataHardening extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("ALTER TABLE hr_holidays ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER is_collective_leave, ADD COLUMN deleted_at DATETIME NULL AFTER active, ADD KEY idx_hr_holidays_deleted (deleted_at)");
    }

    public function down(): void
    {
        $this->execute('ALTER TABLE hr_holidays DROP INDEX idx_hr_holidays_deleted, DROP COLUMN deleted_at, DROP COLUMN active');
    }
}
