<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddDeletedAtToUmrohPaket extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('umroh_paket')) {
            return;
        }

        $table = $this->table('umroh_paket');

        if (!$table->hasColumn('deleted_at')) {
            $table
                ->addColumn('deleted_at', 'datetime', [
                    'null' => true,
                    'default' => null,
                    'comment' => 'Waktu Arsip',
                    'after' => 'status',
                ])
                ->addIndex(['deleted_at'], ['name' => 'idx_umroh_paket_deleted_at'])
                ->update();
        }
    }

    public function down(): void
    {
        if (!$this->hasTable('umroh_paket')) {
            return;
        }

        $table = $this->table('umroh_paket');

        if ($table->hasColumn('deleted_at')) {
            $table->removeColumn('deleted_at')->update();
        }
    }
}
