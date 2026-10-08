<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use Phinx\Migration\IrreversibleMigrationException;

final class HrEmployeeProfileMaternalName extends AbstractMigration
{
    public function up(): void
    {
        $anggota = $this->table('anggota');
        if (!$anggota->hasColumn('namaIbuKandung')) {
            $anggota->addColumn('namaIbuKandung', 'string', [
                'limit' => 255,
                'null' => true,
            ])->update();
        }
    }

    public function down(): void
    {
        throw new IrreversibleMigrationException(
            'Rollback ditahan untuk mencegah hilangnya nama ibu yang mungkin sudah diisi lewat Profil Saya.'
        );
    }
}
