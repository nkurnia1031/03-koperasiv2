<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddBrosurToUmrohPaket extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('umroh_paket')) {
            return;
        }

        $table = $this->table('umroh_paket');

        if (!$table->hasColumn('brosur')) {
            $table
                ->addColumn('brosur', 'string', [
                    'limit' => 255,
                    'null' => true,
                    'default' => null,
                    'comment' => 'Brosur Paket PDF',
                    'after' => 'gambar',
                ])
                ->update();
        }
    }

    public function down(): void
    {
        if (!$this->hasTable('umroh_paket')) {
            return;
        }

        $table = $this->table('umroh_paket');

        if ($table->hasColumn('brosur')) {
            $table->removeColumn('brosur')->update();
        }
    }
}
