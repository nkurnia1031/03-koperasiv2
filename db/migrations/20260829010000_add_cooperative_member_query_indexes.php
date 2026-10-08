<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddCooperativeMemberQueryIndexes extends AbstractMigration
{
    private const INDEXES = [
        'anggota' => [
            'idx_anggota_status_noanggota' => ['status', 'noAnggota'],
        ],
        'rekening' => [
            'idx_rekening_idanggota' => ['idAnggota'],
        ],
        'verifikasi' => [
            'idx_verifikasi_idanggota' => ['idAnggota'],
        ],
        'simpanan' => [
            'idx_simpanan_idanggota' => ['idAnggota'],
        ],
        'shu' => [
            'idx_shu_idanggota' => ['idAnggota'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            if (!$this->hasTable($tableName)) {
                continue;
            }

            $table = $this->table($tableName);
            foreach ($indexes as $indexName => $columns) {
                // Some legacy installations do not have every optional column
                // (for example anggota.status). Do not make an otherwise
                // additive/index-only migration fail on those schemas.
                foreach ($columns as $column) {
                    if (!$table->hasColumn($column)) {
                        continue 2;
                    }
                }
                if (!$table->hasIndexByName($indexName)) {
                    $table->addIndex($columns, ['name' => $indexName]);
                }
            }
            $table->save();
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            if (!$this->hasTable($tableName)) {
                continue;
            }

            $table = $this->table($tableName);
            foreach (array_keys($indexes) as $indexName) {
                if ($table->hasIndexByName($indexName)) {
                    $table->removeIndexByName($indexName);
                }
            }
            $table->save();
        }
    }
}
