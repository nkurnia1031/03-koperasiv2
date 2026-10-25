<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class SuratKuasaApprovalRevocation extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('sk_approvals')) {
            throw new RuntimeException('Migration pencabutan Surat Kuasa membutuhkan tabel sk_approvals.');
        }

        $this->execute(<<<'SQL'
ALTER TABLE sk_approvals
    ADD COLUMN revoked_at DATETIME NULL AFTER created_at,
    ADD COLUMN revoked_by BIGINT UNSIGNED NULL AFTER revoked_at,
    ADD COLUMN revocation_reason VARCHAR(1000) NULL AFTER revoked_by,
    ADD COLUMN active_approval_no VARCHAR(64)
        GENERATED ALWAYS AS (CASE WHEN revoked_at IS NULL THEN approval_no ELSE NULL END) STORED,
    ADD COLUMN active_campaign_id BIGINT UNSIGNED
        GENERATED ALWAYS AS (CASE WHEN revoked_at IS NULL THEN campaign_id ELSE NULL END) STORED,
    ADD COLUMN active_member_id BIGINT UNSIGNED
        GENERATED ALWAYS AS (CASE WHEN revoked_at IS NULL THEN idAnggota ELSE NULL END) STORED,
    DROP INDEX uq_sk_approval_number,
    DROP INDEX uq_sk_approval_campaign_member,
    ADD UNIQUE KEY uq_sk_active_approval_number (active_approval_no),
    ADD UNIQUE KEY uq_sk_active_approval_campaign_member (active_campaign_id, active_member_id),
    ADD KEY idx_sk_approval_campaign_revoked (campaign_id, revoked_at, approved_at)
SQL);

        $this->getOutput()?->writeln('Pencabutan persetujuan Surat Kuasa kini menyimpan bukti lama dan melepas nomor hanya untuk periode yang sama.');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migration pencabutan Surat Kuasa tidak dapat di-rollback otomatis karena rollback akan menghapus alasan, pelaku, waktu, dan dapat menghilangkan bukti persetujuan yang telah dicabut.'
        );
    }
}
