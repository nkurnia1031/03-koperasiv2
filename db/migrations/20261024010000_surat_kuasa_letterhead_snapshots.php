<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use app\Cooperative\SuratKuasa\SuratKuasaLetterheadSnapshotStore;

final class SuratKuasaLetterheadSnapshots extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('sk_approvals')) {
            throw new RuntimeException('Migration snapshot kop Surat Kuasa membutuhkan tabel sk_approvals.');
        }

        $snapshotData = SuratKuasaLetterheadSnapshotStore::currentSnapshotData(dirname(__DIR__, 2));

        $this->execute(<<<'SQL'
CREATE TABLE sk_approval_letterhead_snapshots (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    snapshot_key CHAR(64) NOT NULL,
    snapshot_json LONGTEXT NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sk_letterhead_snapshot_key (snapshot_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(
            'INSERT INTO sk_approval_letterhead_snapshots (id,snapshot_key,snapshot_json,created_at) VALUES (1,?,?,CURRENT_TIMESTAMP)',
            [$snapshotData['snapshot_key'], $snapshotData['snapshot_json']]
        );
        $this->execute('ALTER TABLE sk_approvals ADD COLUMN letterhead_snapshot_id BIGINT UNSIGNED NULL AFTER signature_snapshot');
        $this->execute('UPDATE sk_approvals SET letterhead_snapshot_id=1 WHERE letterhead_snapshot_id IS NULL');
        $this->execute('ALTER TABLE sk_approvals MODIFY COLUMN letterhead_snapshot_id BIGINT UNSIGNED NOT NULL, ADD KEY idx_sk_approval_letterhead_snapshot (letterhead_snapshot_id)');

        $this->getOutput()?->writeln('Kop Surat Kuasa dibekukan sebagai snapshot bersama; approval lama tetap memakai versi kop saat migrasi.');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migration snapshot kop Surat Kuasa tidak dapat di-rollback otomatis karena rollback akan menghilangkan aset historis approval.'
        );
    }
}
