<?php

declare(strict_types=1);

use app\HRD\Modules\Payroll\Import\SalaryProposalImportApplier;
use Phinx\Migration\AbstractMigration;

final class HrSalaryProposalMergeImport extends AbstractMigration
{
    public function up(): void
    {
        (new SalaryProposalImportApplier())->apply($this);
    }

    public function down(): void
    {
        throw new \RuntimeException('Import data karyawan dan assignment gaji tidak dapat dihapus melalui rollback. Lakukan koreksi melalui Admin HRIS atau migration lanjutan.');
    }
}
