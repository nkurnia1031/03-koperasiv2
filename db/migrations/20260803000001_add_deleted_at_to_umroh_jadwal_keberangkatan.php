<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddDeletedAtToUmrohJadwalKeberangkatan extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('umroh_jadwal_keberangkatan')) {
            return;
        }

        $table = $this->table('umroh_jadwal_keberangkatan');

        if (!$table->hasColumn('deleted_at')) {
            $table
                ->addColumn('deleted_at', 'datetime', [
                    'null' => true,
                    'default' => null,
                    'comment' => 'Waktu Arsip',
                    'after' => 'status',
                ])
                ->addIndex(['deleted_at'], ['name' => 'idx_umroh_jadwal_deleted_at'])
                ->update();
        }
    }

    public function down(): void
    {
        if (!$this->hasTable('umroh_jadwal_keberangkatan')) {
            return;
        }

        $table = $this->table('umroh_jadwal_keberangkatan');

        if ($table->hasColumn('deleted_at')) {
            $table->removeColumn('deleted_at')->update();
        }
    }
}
