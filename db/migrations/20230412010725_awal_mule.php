<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AwalMule extends AbstractMigration
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * https://book.cakephp.org/phinx/0/en/migrations.html#the-change-method
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change(): void
    {
        // Schema dump terbaru sudah memiliki tabel ini. Migration tetap dicatat
        // sebagai applied tanpa mencoba membuat ulang tabel dan menghapus data.
        if ($this->hasTable('surat_masuk')) {
            return;
        }

        $table = $this->table('surat_masuk', ['id' => 'idSuratMasuk']);
        $table
            ->addColumn('tanggal', 'date', ['comment' => "Tanggal", 'null' => true])
            ->addColumn('noBendel', 'string', ['limit' => 50, 'comment' => "Nomor Bendel", 'null' => true])
            ->addColumn('dari', 'string', ['limit' => 50, 'comment' => "Dari Mana", 'null' => true])
            ->addColumn('kepada', 'string', ['limit' => 50, 'comment' => "Kepada", 'null' => true])
            ->addColumn('tanggalSurat', 'date', ['comment' => "Tanggal Surat", 'null' => true])
            ->addColumn('noSurat', 'string', ['limit' => 50, 'comment' => "Nomor Surat", 'null' => true])
            ->addColumn('tanggalKirim', 'date', ['comment' => "Tanggal Dikirim.", 'null' => true])
            ->addColumn('maksudSurat', 'text', ['comment' => "Maksud Surat", 'null' => true])
            ->addColumn('ket', 'text', ['comment' => "Keterangan", 'null' => true])
            ->addColumn('fileSurat', 'string', ['limit' => 255, 'comment' => "File Surat", 'null' => true])
            ->create();
    }
}
