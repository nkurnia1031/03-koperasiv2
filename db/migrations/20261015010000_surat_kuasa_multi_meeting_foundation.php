<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class SuratKuasaMultiMeetingFoundation extends AbstractMigration
{
    private const VERSION = '20261015010000';
    private const RAT_NAME = 'Rapat Anggota Tahunan';
    private const DEFAULT_MEETING_TYPES = [
        self::RAT_NAME,
        'Rapat Anggota Rencana Kerja dan Rencana Anggaran Pendapatan dan Belanja Koperasi',
        'Rapat Anggota Khusus',
        'Rapat Anggota Luar Biasa',
    ];

    public function up(): void
    {
        $this->assertLegacySchema();
        $this->assertLegacyRowsAreBackfillable();
        $this->createTables();
        $this->seedMeetingTypes();
        $this->backfillCampaigns();
        $this->snapshotLegacyCohorts();
        $this->backfillApprovals();

        $this->getOutput()?->writeln('Fondasi Surat Kuasa multi-rapat siap; data legacy dipertahankan dan dibackfill secara idempoten.');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migration Surat Kuasa multi-rapat tidak dapat di-rollback otomatis karena menyimpan ulang bukti persetujuan, nomor surat, cohort, dan audit.'
        );
    }

    private function assertLegacySchema(): void
    {
        foreach (['surat_kuasa', 'anggota', 'verifikasi'] as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException("Migration Surat Kuasa membutuhkan tabel {$table}; tidak ada perubahan dilakukan.");
            }
        }

        $requiredColumns = [
            'surat_kuasa' => ['idAnggota', 'created_at', 'ttd'],
            'anggota' => ['idAnggota', 'nama', 'noAnggota', 'nomorPekerja', 'bagian', 'alamat', 'tandaTangan', 'status', 'level'],
            'verifikasi' => ['idAnggota'],
        ];
        foreach ($requiredColumns as $table => $columns) {
            foreach ($columns as $column) {
                if (!$this->columnExists($table, $column)) {
                    throw new RuntimeException("Migration Surat Kuasa membutuhkan kolom {$table}.{$column}; tidak ada perubahan dilakukan.");
                }
            }
        }
    }

    private function assertLegacyRowsAreBackfillable(): void
    {
        $invalidCount = (int) $this->query(
            "SELECT COUNT(*) FROM surat_kuasa WHERE idAnggota IS NULL OR idAnggota <= 0 OR created_at IS NULL OR YEAR(created_at) < 1000 OR YEAR(created_at) > 9999"
        )->fetchColumn();

        if ($invalidCount > 0) {
            throw new RuntimeException(
                'Preflight Surat Kuasa dihentikan: ada persetujuan lama dengan anggota atau timestamp yang tidak dapat diberi nomor secara aman.'
            );
        }
    }

    private function createTables(): void
    {
        $statements = [
            <<<'SQL'
CREATE TABLE IF NOT EXISTS sk_meeting_types (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sk_meeting_type_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS sk_campaigns (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    meeting_type_id BIGINT UNSIGNED NOT NULL,
    campaign_year SMALLINT UNSIGNED NOT NULL,
    letter_title VARCHAR(200) NOT NULL,
    letter_body LONGTEXT NOT NULL,
    status ENUM('open','archived') NOT NULL DEFAULT 'open',
    source VARCHAR(30) NOT NULL DEFAULT 'admin',
    cohort_snapshot_at DATETIME NOT NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sk_campaign_meeting_year (meeting_type_id, campaign_year),
    KEY idx_sk_campaign_status_year (status, campaign_year),
    CONSTRAINT fk_sk_campaign_meeting_type FOREIGN KEY (meeting_type_id)
        REFERENCES sk_meeting_types(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS sk_campaign_members (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    campaign_id BIGINT UNSIGNED NOT NULL,
    idAnggota BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','approved') NOT NULL DEFAULT 'pending',
    snapshotted_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sk_campaign_member (campaign_id, idAnggota),
    KEY idx_sk_campaign_member_status (campaign_id, status),
    CONSTRAINT fk_sk_campaign_member_campaign FOREIGN KEY (campaign_id)
        REFERENCES sk_campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS sk_annual_sequences (
    approval_year SMALLINT UNSIGNED NOT NULL,
    last_serial BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (approval_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS sk_approvals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    campaign_id BIGINT UNSIGNED NOT NULL,
    idAnggota BIGINT UNSIGNED NOT NULL,
    approval_no VARCHAR(64) NOT NULL,
    approved_at DATETIME NOT NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    document_snapshot LONGTEXT NOT NULL,
    member_snapshot LONGTEXT NOT NULL,
    signature_snapshot LONGTEXT NULL,
    is_legacy TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sk_approval_number (approval_no),
    UNIQUE KEY uq_sk_approval_campaign_member (campaign_id, idAnggota),
    KEY idx_sk_approval_year_time (approved_at, idAnggota),
    CONSTRAINT fk_sk_approval_campaign FOREIGN KEY (campaign_id)
        REFERENCES sk_campaigns(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS sk_campaign_audits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    campaign_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    event_type VARCHAR(32) NOT NULL,
    changes_payload LONGTEXT NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_sk_campaign_audit_history (campaign_id, created_at, id),
    CONSTRAINT fk_sk_campaign_audit_campaign FOREIGN KEY (campaign_id)
        REFERENCES sk_campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ];

        foreach ($statements as $statement) {
            $this->execute($statement);
        }
    }

    private function seedMeetingTypes(): void
    {
        foreach (self::DEFAULT_MEETING_TYPES as $name) {
            $this->execute(
                'INSERT IGNORE INTO sk_meeting_types (name,created_at,updated_at) VALUES (?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)',
                [$name]
            );
        }
    }

    private function backfillCampaigns(): void
    {
        $meetingTypeId = $this->meetingTypeId(self::RAT_NAME);
        $this->execute(
            "INSERT IGNORE INTO sk_campaigns (meeting_type_id,campaign_year,letter_title,letter_body,status,source,cohort_snapshot_at,created_at,updated_at)
             SELECT {$meetingTypeId}, YEAR(s.created_at)-1, 'SURAT KUASA', ?, 'open', 'legacy_backfill', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
             FROM surat_kuasa s
             WHERE YEAR(s.created_at) BETWEEN 1001 AND 9999
             GROUP BY YEAR(s.created_at)",
            [self::legacyLetterBody()]
        );
    }

    private function snapshotLegacyCohorts(): void
    {
        $campaigns = $this->query(
            "SELECT id,campaign_year,cohort_snapshot_at FROM sk_campaigns WHERE source='legacy_backfill' ORDER BY campaign_year"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($campaigns as $campaign) {
            $campaignId = (int) $campaign['id'];
            if ((int) $this->query(
                'SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id=?',
                [$campaignId]
            )->fetchColumn() > 0) {
                continue;
            }

            $campaignYear = (int) $campaign['campaign_year'];
            $snapshotAt = (string) $campaign['cohort_snapshot_at'];
            $this->execute(
                "INSERT IGNORE INTO sk_campaign_members (campaign_id,idAnggota,status,snapshotted_at)
                 SELECT ?,a.idAnggota,IF(s.idAnggota IS NULL,'pending','approved'),?
                 FROM anggota a
                 LEFT JOIN surat_kuasa s ON s.idAnggota=a.idAnggota AND YEAR(s.created_at)=?
                 WHERE LOWER(TRIM(COALESCE(a.status,'')))='aktif'
                   AND COALESCE(TRIM(a.noAnggota),'')<>''
                   AND LOWER(TRIM(COALESCE(a.level,''))) NOT IN ('admin','management','manajemen')
                   AND EXISTS (SELECT 1 FROM verifikasi v WHERE v.idAnggota=a.idAnggota)
                 UNION
                 SELECT ?,s.idAnggota,'approved',? FROM surat_kuasa s WHERE YEAR(s.created_at)=?",
                [$campaignId, $snapshotAt, $campaignYear + 1, $campaignId, $snapshotAt, $campaignYear + 1]
            );
        }
    }

    private function backfillApprovals(): void
    {
        $legacyRows = $this->query(
            'SELECT s.idAnggota,s.created_at,s.ttd,a.nama,a.noAnggota,a.nomorPekerja,a.bagian,a.alamat
             FROM surat_kuasa s
             LEFT JOIN anggota a ON a.idAnggota=s.idAnggota
             ORDER BY s.created_at ASC,s.idAnggota ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $nextByYear = [];
        $sequenceRows = $this->query('SELECT approval_year,last_serial FROM sk_annual_sequences')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($sequenceRows as $sequenceRow) {
            $nextByYear[(int) $sequenceRow['approval_year']] = (int) $sequenceRow['last_serial'];
        }
        $approvalMaxima = $this->query(
            "SELECT YEAR(approved_at) AS approval_year, MAX(CAST(SUBSTRING_INDEX(approval_no,'/',1) AS UNSIGNED)) AS last_serial
             FROM sk_approvals GROUP BY YEAR(approved_at)"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($approvalMaxima as $approvalMaximum) {
            $year = (int) $approvalMaximum['approval_year'];
            $nextByYear[$year] = max($nextByYear[$year] ?? 0, (int) $approvalMaximum['last_serial']);
        }

        foreach ($legacyRows as $legacyRow) {
            $memberId = (int) $legacyRow['idAnggota'];
            $approvedAt = (string) $legacyRow['created_at'];
            $approvalYear = (int) substr($approvedAt, 0, 4);
            $campaignYear = $approvalYear - 1;
            $campaignId = $this->campaignId($campaignYear);

            $existing = $this->query(
                'SELECT id FROM sk_approvals WHERE campaign_id=? AND idAnggota=? LIMIT 1',
                [$campaignId, $memberId]
            )->fetch(PDO::FETCH_ASSOC);
            if (is_array($existing)) {
                $this->markMemberApproved($campaignId, $memberId);
                continue;
            }

            $serial = ($nextByYear[$approvalYear] ?? 0) + 1;
            $approvalNumber = sprintf('%03d/SK-A/%s/%04d', $serial, substr($approvedAt, 5, 2), $approvalYear);
            $letterBodyTemplate = self::legacyLetterBody();
            $letterBody = strtr($letterBodyTemplate, [
                '{{meeting_name}}' => self::RAT_NAME,
                '{{campaign_year}}' => (string) $campaignYear,
            ]);
            $documentSnapshot = [
                'letter_title' => 'SURAT KUASA',
                'meeting_name' => self::RAT_NAME,
                'campaign_year' => $campaignYear,
                'letter_body_template' => $letterBodyTemplate,
                'letter_body' => $letterBody,
                'approval_no' => $approvalNumber,
                'approved_at' => $approvedAt,
                'legacy' => true,
            ];
            $memberSnapshot = [
                'idAnggota' => $memberId,
                'nama' => (string) ($legacyRow['nama'] ?? ''),
                'noAnggota' => (string) ($legacyRow['noAnggota'] ?? ''),
                'nomorPekerja' => (string) ($legacyRow['nomorPekerja'] ?? ''),
                'bagian' => (string) ($legacyRow['bagian'] ?? ''),
                'alamat' => (string) ($legacyRow['alamat'] ?? ''),
                'snapshot_source' => 'profile_at_migration',
            ];

            $signature = (string) ($legacyRow['ttd'] ?? '');
            $this->execute(
                'INSERT INTO sk_approvals (campaign_id,idAnggota,approval_no,approved_at,actor_id,document_snapshot,member_snapshot,signature_snapshot,is_legacy,created_at) VALUES (?,?,?,?,?,?,?,?,1,CURRENT_TIMESTAMP)',
                [
                    $campaignId,
                    $memberId,
                    $approvalNumber,
                    $approvedAt,
                    $memberId,
                    $this->json($documentSnapshot),
                    $this->json($memberSnapshot),
                    $signature === '' ? null : $signature,
                ]
            );

            $this->execute(
                'INSERT INTO sk_annual_sequences (approval_year,last_serial,updated_at) VALUES (?,?,CURRENT_TIMESTAMP) '
                . 'ON DUPLICATE KEY UPDATE last_serial=GREATEST(last_serial,VALUES(last_serial)),updated_at=VALUES(updated_at)',
                [$approvalYear, $serial]
            );
            $nextByYear[$approvalYear] = $serial;
            $this->markMemberApproved($campaignId, $memberId);
        }
    }

    private function markMemberApproved(int $campaignId, int $memberId): void
    {
        $this->execute(
            "UPDATE sk_campaign_members SET status='approved' WHERE campaign_id=? AND idAnggota=?",
            [$campaignId, $memberId]
        );
    }

    private function campaignId(int $campaignYear): int
    {
        $row = $this->query(
            "SELECT id FROM sk_campaigns WHERE campaign_year=? AND source='legacy_backfill' LIMIT 1",
            [$campaignYear]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw new RuntimeException('Campaign RAT untuk backfill persetujuan lama tidak ditemukan.');
        }

        return (int) $row['id'];
    }

    private function meetingTypeId(string $name): int
    {
        $row = $this->query(
            'SELECT id FROM sk_meeting_types WHERE name=? LIMIT 1',
            [$name]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw new RuntimeException('Jenis rapat RAT tidak tersedia setelah seed.');
        }

        return (int) $row['id'];
    }

    private function tableExists(string $table): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        )->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',
            [$table, $column]
        )->fetchColumn() > 0;
    }

    private function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function legacyLetterBody(): string
    {
        return "Dalam rangka pelaksanaan {{meeting_name}} (RAT) Koperasi Jasa Pekerja Putri Tujuh tahun buku {{campaign_year}}, sebagai pemenuhan persyaratan keanggotaan atas kehadiran yang ditetapkan pada Tata Tertib Rapat Anggota Tahunan, Saya yang bertanda tangan dibawah ini:\n\nMelalui surat kuasa ini menyatakan MENYETUJUI segala Keputusan {{meeting_name}} (RAT) Tahun Buku {{campaign_year}} Koperasi Jasa Pekerja Putri Tujuh.";
    }
}
