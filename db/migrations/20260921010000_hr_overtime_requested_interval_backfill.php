<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrOvertimeRequestedIntervalBackfill extends AbstractMigration
{
    public function up(): void
    {
        // Only pending requests are recalculated. Approved/final payroll history
        // remains an immutable snapshot of the rule that was used at that time.
        $this->execute(<<<'SQL'
UPDATE hr_overtime_requests r
JOIN hr_overtime_calculations c ON c.overtime_id = r.id
SET r.actual_minutes = TIMESTAMPDIFF(MINUTE, r.planned_start, r.planned_end),
    c.eligible_minutes = TIMESTAMPDIFF(MINUTE, r.planned_start, r.planned_end),
    c.calculation_version = 'hrd-overtime-v3',
    c.calculated_at = CURRENT_TIMESTAMP
WHERE r.status IN ('draft', 'submitted', 'in_approval')
  AND c.eligible_minutes = 0
  AND TIMESTAMPDIFF(MINUTE, r.planned_start, r.planned_end) > 0
SQL);
    }

    public function down(): void
    {
        // The previous zero-minute value is not recoverable without changing
        // the pending request's business meaning; no destructive rollback.
    }
}
