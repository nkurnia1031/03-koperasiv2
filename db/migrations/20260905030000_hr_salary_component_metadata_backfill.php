<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class HrSalaryComponentMetadataBackfill extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(
            "UPDATE hr_salary_components
             SET category = CASE code
                 WHEN 'base_salary' THEN 'base_salary'
                 WHEN 'position_allowance' THEN 'position_allowance'
                 WHEN 'transport_allowance' THEN 'transport_allowance'
                 WHEN 'bpjs' THEN 'bpjs'
                 WHEN 'jamsostek' THEN 'jamsostek'
                 ELSE category
             END,
             assignment_mode = CASE
                 WHEN code IN ('base_salary', 'position_allowance', 'transport_allowance') THEN 'level'
                 ELSE 'employee_amount'
             END
             WHERE code IN ('base_salary', 'position_allowance', 'transport_allowance', 'bpjs', 'jamsostek')"
        );
    }

    public function down(): void
    {
        // Metadata correction is intentionally retained. Reverting it could
        // make existing assignments invalid and cannot safely restore unknown
        // pre-migration values.
    }
}
