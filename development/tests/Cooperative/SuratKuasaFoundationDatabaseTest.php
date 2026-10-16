<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use PDO;
use Phinx\Db\Adapter\MysqlAdapter;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use app\Cooperative\SuratKuasa\SuratKuasaService;
use Symfony\Component\Console\Output\NullOutput;

final class SuratKuasaFoundationDatabaseTest extends TestCase
{
    private const DATABASE_PREFIX = 'kjppt_surat_kuasa_multirapat_test_';
    private const MIGRATION_VERSION = 20261015010000;
    private const RAT_NAME = 'Rapat Anggota Tahunan';

    private ?PDO $connection = null;
    private ?SuratKuasaService $service = null;

    protected function setUp(): void
    {
        parent::setUp();

        $database = trim((string) getenv('KJPPT_MIGRATION_TEST_DB_NAME'));
        if ($database === '') {
            self::markTestSkipped('Set KJPPT_MIGRATION_TEST_DB_NAME ke schema MySQL disposable berprefix task Surat Kuasa.');
        }
        if (!str_starts_with($database, self::DATABASE_PREFIX)) {
            self::fail('Tes Surat Kuasa hanya boleh memakai schema disposable berprefix task yang ditetapkan.');
        }

        try {
            $host = trim((string) (getenv('KJPPT_MIGRATION_TEST_DB_HOST') ?: '127.0.0.1'));
            $port = (int) (getenv('KJPPT_MIGRATION_TEST_DB_PORT') ?: 3306);
            $user = (string) (getenv('KJPPT_MIGRATION_TEST_DB_USER') ?: 'root');
            $password = (string) (getenv('KJPPT_MIGRATION_TEST_DB_PASS') ?: '');
            $this->connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
                $user,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (\Throwable) {
            self::markTestSkipped('Schema MySQL disposable Surat Kuasa tidak tersedia pada environment ini.');
        }

        $this->dropFixtureTables();
        $this->createLegacyFixtureSchema();
        $this->seedLegacyFixtureData();
        $this->runMigration('up');
        $this->service = new SuratKuasaService(new \ParagonIE\EasyDB\EasyDB($this->connection, 'mysql'));
    }

    protected function tearDown(): void
    {
        if ($this->connection !== null) {
            $this->dropFixtureTables();
        }
        $this->service = null;
        $this->connection = null;
        parent::tearDown();
    }

    public function testMigrationBackfillsBookYearRetroactiveNumbersAndMigrationTimeCohort(): void
    {
        self::assertSame(4, (int) $this->scalar('SELECT COUNT(*) FROM sk_meeting_types'));
        self::assertSame(2, (int) $this->scalar("SELECT COUNT(*) FROM sk_campaigns WHERE source='legacy_backfill'"));

        $decemberApproval = $this->row("SELECT approval_no,campaign_id,approved_at,signature_snapshot FROM sk_approvals WHERE idAnggota=1");
        self::assertSame('001/SK-A/12/2024', $decemberApproval['approval_no']);
        self::assertSame('2024-12-31 23:59:00', $decemberApproval['approved_at']);
        self::assertSame('synthetic-signature-001', $decemberApproval['signature_snapshot']);
        self::assertSame(2023, (int) $this->scalar('SELECT campaign_year FROM sk_campaigns WHERE id=' . (int) $decemberApproval['campaign_id']));

        self::assertSame('001/SK-A/01/2025', (string) $this->scalar('SELECT approval_no FROM sk_approvals WHERE idAnggota=2'));
        self::assertSame('002/SK-A/01/2025', (string) $this->scalar('SELECT approval_no FROM sk_approvals WHERE idAnggota=3'));
        self::assertSame('003/SK-A/12/2025', (string) $this->scalar('SELECT approval_no FROM sk_approvals WHERE idAnggota=5'));

        $campaign2024 = (int) $this->scalar('SELECT id FROM sk_campaigns WHERE campaign_year=2024');
        self::assertSame(5, (int) $this->scalar('SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id=' . $campaign2024));
        self::assertSame(3, (int) $this->scalar("SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id={$campaign2024} AND status='approved'"));
        self::assertSame(2, (int) $this->scalar("SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id={$campaign2024} AND status='pending'"));
        self::assertSame(1, (int) $this->scalar("SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id={$campaign2024} AND idAnggota=5 AND status='approved'"));
        self::assertSame(0, (int) $this->scalar("SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id={$campaign2024} AND idAnggota IN (6,7,8,9,10)"));

        $snapshot = json_decode((string) $this->scalar('SELECT document_snapshot FROM sk_approvals WHERE idAnggota=2'), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(self::RAT_NAME, $snapshot['meeting_name']);
        self::assertSame(2024, $snapshot['campaign_year']);
        self::assertSame('001/SK-A/01/2025', $snapshot['approval_no']);
        self::assertStringContainsString('tahun buku 2024', $snapshot['letter_body']);
        self::assertStringContainsString('Tata Tertib Rapat Anggota Tahunan', $snapshot['letter_body']);
        self::assertStringContainsString('MENYETUJUI segala Keputusan Rapat Anggota Tahunan Tahun Buku 2024', $snapshot['letter_body']);
        self::assertStringNotContainsString('(RAT)', $snapshot['letter_body']);
        self::assertStringNotContainsString('{{campaign_year}}', $snapshot['letter_body']);
    }

    public function testDefaultLetterBodyPreservesExistingRATWordingWithDynamicPlaceholders(): void
    {
        $template = $this->service()->defaultLetterBody();

        self::assertStringContainsString('tahun buku {{campaign_year}}', $template);
        self::assertStringContainsString('Tata Tertib {{meeting_name}}', $template);
        self::assertStringContainsString('MENYETUJUI segala Keputusan {{meeting_name}} Tahun Buku {{campaign_year}}', $template);
        self::assertStringNotContainsString('(RAT)', $template);
    }

    public function testSuperAdminZeroIdIsStoredAsCampaignAuditActor(): void
    {
        $campaignId = $this->service()->createCampaign(
            $this->meetingTypeId('Rapat Anggota Khusus'),
            2026,
            'Surat untuk superadmin',
            'Isi surat',
            0
        );

        self::assertSame(0, (int) $this->scalar(
            'SELECT actor_id FROM sk_campaign_audits WHERE campaign_id=' . $campaignId . " AND event_type='created'"
        ));
    }

    public function testMigrationIsIdempotentAndDoesNotExpandAnExistingLegacyCohort(): void
    {
        $campaignId = (int) $this->scalar('SELECT id FROM sk_campaigns WHERE campaign_year=2024');
        $memberCount = (int) $this->scalar('SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id=' . $campaignId);
        $approvalNumbers = $this->connection->query('SELECT idAnggota,approval_no FROM sk_approvals ORDER BY idAnggota')->fetchAll(PDO::FETCH_KEY_PAIR);

        $this->connection->exec("INSERT INTO anggota (idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan,status,level) VALUES (11,'Synthetic Member 11','TEST-011','WORKER-011','Test Unit','Synthetic Address','synthetic-signature-011','Aktif','Anggota')");
        $this->connection->exec('INSERT INTO verifikasi (idAnggota) VALUES (11)');
        $this->runMigration('up');

        self::assertSame(2, (int) $this->scalar('SELECT COUNT(*) FROM sk_campaigns WHERE source=\'legacy_backfill\''));
        self::assertSame(4, (int) $this->scalar('SELECT COUNT(*) FROM sk_meeting_types'));
        self::assertSame($memberCount, (int) $this->scalar('SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id=' . $campaignId));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id=' . $campaignId . ' AND idAnggota=11'));
        self::assertSame($approvalNumbers, $this->connection->query('SELECT idAnggota,approval_no FROM sk_approvals ORDER BY idAnggota')->fetchAll(PDO::FETCH_KEY_PAIR));

        try {
            $this->runMigration('down');
            self::fail('Migration dengan bukti persetujuan seharusnya menolak rollback otomatis.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('tidak dapat di-rollback otomatis', $exception->getMessage());
        }
        self::assertSame(4, (int) $this->scalar('SELECT COUNT(*) FROM sk_meeting_types'));
    }

    public function testNewCampaignFreezesEligibleMembersAndEditsKeepConsentSnapshotAndHistory(): void
    {
        $service = $this->service();
        $meetingTypeId = $this->meetingTypeId('Rapat Anggota Khusus');
        $campaignId = $service->createCampaign($meetingTypeId, 2026, 'SURAT KUASA', 'Isi {{meeting_name}} {{campaign_year}}', 90);
        $this->connection->exec("INSERT INTO anggota (idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan,status,level) VALUES (12,'Synthetic Member 12','TEST-012','WORKER-012','Test Unit','Synthetic Address','synthetic-signature-012','Aktif','Anggota')");
        $this->connection->exec('INSERT INTO verifikasi (idAnggota) VALUES (12)');

        self::assertSame(['total' => 4, 'approved' => 0, 'pending' => 4], $service->campaignProgress($campaignId));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id=' . $campaignId . ' AND idAnggota IN (10,11)'));

        $firstApproval = $service->approveCampaign($campaignId, 1, 1);
        self::assertMatchesRegularExpression('/^001\/SK-A\/\d{2}\/\d{4}$/', $firstApproval['approval_no']);
        self::assertSame('synthetic-signature-001', $this->scalar('SELECT signature_snapshot FROM sk_approvals WHERE campaign_id=' . $campaignId . ' AND idAnggota=1'));
        self::assertSame(['total' => 4, 'approved' => 1, 'pending' => 3], $service->campaignProgress($campaignId));

        $service->updateCampaign($campaignId, ['campaign_year' => 2027, 'letter_body' => 'Versi baru {{meeting_name}} {{campaign_year}}'], 90);
        $memberCampaign = $service->campaignsForMember(1)[0];
        $approvedDocument = json_decode((string) $memberCampaign->document_snapshot, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(2026, $approvedDocument['campaign_year']);
        self::assertSame('Isi {{meeting_name}} {{campaign_year}}', $approvedDocument['letter_body_template']);
        self::assertSame('Isi Rapat Anggota Khusus 2026', $approvedDocument['letter_body']);
        self::assertSame(2027, (int) $memberCampaign->campaign_year);
        self::assertSame('Versi baru Rapat Anggota Khusus 2027', $memberCampaign->letter_body_preview);

        $history = $service->historyForMember($campaignId, 1);
        self::assertCount(2, $history);
        self::assertSame(90, (int) $history[1]->actor_id);
        self::assertNotSame('', (string) $history[1]->created_at);
        self::assertStringContainsString('hubungi Pengurus', $service->objectionNoteForMember($campaignId, 1));
        self::assertCount(2, $service->historyForAdmin($campaignId));
        $change = json_decode((string) $history[1]->changes_payload, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(2026, $change['fields']['campaign_year']['before']);
        self::assertSame(2027, $change['fields']['campaign_year']['after']);
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM sk_approvals WHERE campaign_id=' . $campaignId . ' AND idAnggota=1'));
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id=' . $campaignId . " AND idAnggota=1 AND status='approved'"));
    }

    public function testMemberIdentityAndCampaignHistoryAreScopedToTheCampaignCohort(): void
    {
        $service = $this->service();
        $campaignId = $service->createCampaign($this->meetingTypeId('Rapat Anggota Khusus'), 2029, 'SURAT KUASA', 'Isi', 90);
        $identity = $service->memberIdentity(1);

        self::assertSame(1, $identity['idAnggota']);
        self::assertSame('Synthetic Member 1', $identity['nama']);
        self::assertSame('synthetic-signature-001', $identity['tandaTangan']);
        self::assertContains($campaignId, array_map(static fn (object $campaign): int => (int) $campaign->id, $service->campaignsForMember(1)));
        self::assertSame([], $service->campaignsForMember(6));

        try {
            $service->historyForMember($campaignId, 6);
            self::fail('Anggota di luar cohort tidak boleh membaca riwayat campaign.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('tidak tersedia', $exception->getMessage());
        }
    }

    public function testAnnualNumbersAreGlobalAcrossCampaignsAndDuplicateOrOutOfCohortConsentIsRejected(): void
    {
        $service = $this->service();
        $firstCampaign = $service->createCampaign($this->meetingTypeId('Rapat Anggota Khusus'), 2026, 'Surat A', 'Isi A', 90);
        $secondCampaign = $service->createCampaign($this->meetingTypeId('Rapat Anggota Luar Biasa'), 2027, 'Surat B', 'Isi B', 90);

        $this->connection->exec("UPDATE anggota SET tandaTangan='' WHERE idAnggota=3");
        try {
            $service->approveCampaign($firstCampaign, 3, 3);
            self::fail('Persetujuan tanpa tanda tangan server seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Tanda tangan', $exception->getMessage());
        }
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM sk_annual_sequences WHERE approval_year=2026'));

        $first = $service->approveCampaign($firstCampaign, 1, 1);
        $second = $service->approveCampaign($secondCampaign, 2, 2);
        $numberYear = substr($first['approval_no'], -4);
        self::assertSame('001/SK-A/' . substr($first['approval_no'], 9, 2) . '/' . $numberYear, $first['approval_no']);
        self::assertSame(1, (int) substr($first['approval_no'], 0, 3));
        self::assertSame(2, (int) substr($second['approval_no'], 0, 3));
        self::assertSame($numberYear, substr($second['approval_no'], -4));

        try {
            $service->approveCampaign($firstCampaign, 1, 1);
            self::fail('Persetujuan ganda seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('sudah tersimpan', $exception->getMessage());
        }

        try {
            $service->approveCampaign($firstCampaign, 6, 6);
            self::fail('Anggota di luar cohort seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('cohort', $exception->getMessage());
        }

        self::assertSame(2, (int) $this->scalar('SELECT last_serial FROM sk_annual_sequences WHERE approval_year=' . (int) $numberYear));
    }

    public function testUsedMeetingTypeAndApprovedCampaignCanOnlyBeArchived(): void
    {
        $service = $this->service();
        $meetingTypeId = $this->meetingTypeId('Rapat Anggota Khusus');
        $campaignId = $service->createCampaign($meetingTypeId, 2026, 'Surat', 'Isi', 90);
        $service->approveCampaign($campaignId, 1, 1);

        try {
            $service->updateUnusedMeetingType($meetingTypeId, 'Nama Baru', 90);
            self::fail('Jenis rapat terpakai seharusnya tidak dapat diganti namanya.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('sudah dipakai', $exception->getMessage());
        }

        $service->archiveMeetingType($meetingTypeId, 90);
        $service->archiveCampaign($campaignId, 90);
        self::assertSame(['total' => 4, 'approved' => 1, 'pending' => 3], $service->campaignProgress($campaignId));
        self::assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM sk_approvals WHERE campaign_id=' . $campaignId));

        try {
            $service->deleteCampaignWithoutApprovals($campaignId);
            self::fail('Campaign yang berisi persetujuan seharusnya tidak dapat dihapus.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('tidak dapat dihapus', $exception->getMessage());
        }
    }

    public function testUnusedCampaignAndMeetingTypeCanBeDeleted(): void
    {
        $service = $this->service();
        $meetingTypeId = $service->createMeetingType('Synthetic Meeting Type', 90);
        $campaignId = $service->createCampaign($meetingTypeId, 2028, 'Surat', 'Isi', 90);

        try {
            $service->deleteUnusedMeetingType($meetingTypeId);
            self::fail('Jenis rapat yang direferensikan campaign seharusnya tidak dapat dihapus.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('sudah dipakai', $exception->getMessage());
        }

        $service->deleteCampaignWithoutApprovals($campaignId);
        $service->deleteUnusedMeetingType($meetingTypeId);
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM sk_campaigns WHERE id=' . $campaignId));
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM sk_meeting_types WHERE id=' . $meetingTypeId));
    }

    private function service(): SuratKuasaService
    {
        if ($this->service === null) {
            throw new RuntimeException('Database service fixture belum tersedia.');
        }

        return $this->service;
    }

    private function meetingTypeId(string $name): int
    {
        return (int) $this->scalar('SELECT id FROM sk_meeting_types WHERE name=' . $this->connection->quote($name));
    }

    private function runMigration(string $direction): void
    {
        $path = dirname(__DIR__, 3) . '/db/migrations/' . self::MIGRATION_VERSION . '_surat_kuasa_multi_meeting_foundation.php';
        if (!is_file($path)) {
            throw new RuntimeException('Migration fondasi Surat Kuasa belum dibuat.');
        }
        require_once $path;

        $adapter = new MysqlAdapter([
            'connection' => $this->connection,
            'name' => trim((string) getenv('KJPPT_MIGRATION_TEST_DB_NAME')),
        ]);
        $migration = new \SuratKuasaMultiMeetingFoundation('migration_test', self::MIGRATION_VERSION);
        $migration->setAdapter($adapter);
        $migration->setOutput(new NullOutput());
        $migration->{$direction}();
    }

    private function createLegacyFixtureSchema(): void
    {
        foreach ([
            'CREATE TABLE anggota (idAnggota BIGINT UNSIGNED NOT NULL PRIMARY KEY,nama VARCHAR(120) NOT NULL,noAnggota VARCHAR(40) NULL,nomorPekerja VARCHAR(40) NULL,bagian VARCHAR(120) NULL,alamat VARCHAR(255) NULL,tandaTangan LONGTEXT NULL,status VARCHAR(24) NOT NULL,level VARCHAR(32) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            'CREATE TABLE verifikasi (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,idAnggota BIGINT UNSIGNED NOT NULL,KEY idx_test_verifikasi_member (idAnggota)) ENGINE=InnoDB',
            'CREATE TABLE surat_kuasa (idAnggota BIGINT UNSIGNED NOT NULL PRIMARY KEY,created_at DATETIME NOT NULL,ttd LONGTEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        ] as $sql) {
            $this->connection->exec($sql);
        }
    }

    private function seedLegacyFixtureData(): void
    {
        $insertMember = $this->connection->prepare(
            'INSERT INTO anggota (idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan,status,level) VALUES (?,?,?,?,?,?,?,?,?)'
        );
        foreach ([
            [1, 'Synthetic Member 1', 'TEST-001', 'WORKER-001', 'Test Unit', 'Synthetic Address', 'synthetic-signature-001', 'Aktif', 'Anggota'],
            [2, 'Synthetic Member 2', 'TEST-002', 'WORKER-002', 'Test Unit', 'Synthetic Address', 'synthetic-signature-002', 'Aktif', 'Anggota'],
            [3, 'Synthetic Member 3', 'TEST-003', 'WORKER-003', 'Test Unit', 'Synthetic Address', 'synthetic-signature-003', 'Aktif', 'Anggota'],
            [4, 'Synthetic Member 4', 'TEST-004', 'WORKER-004', 'Test Unit', 'Synthetic Address', 'synthetic-signature-004', 'Aktif', 'Anggota'],
            [5, 'Synthetic Member 5', 'TEST-005', 'WORKER-005', 'Test Unit', 'Synthetic Address', 'synthetic-signature-005', 'Pensiun', 'Anggota'],
            [6, 'Synthetic Member 6', 'TEST-006', 'WORKER-006', 'Test Unit', 'Synthetic Address', 'synthetic-signature-006', 'Aktif', 'Anggota'],
            [7, 'Synthetic Member 7', 'TEST-007', 'WORKER-007', 'Test Unit', 'Synthetic Address', 'synthetic-signature-007', 'Aktif', 'Admin'],
            [8, 'Synthetic Member 8', '', 'WORKER-008', 'Test Unit', 'Synthetic Address', 'synthetic-signature-008', 'Aktif', 'Anggota'],
            [9, 'Synthetic Member 9', 'TEST-009', 'WORKER-009', 'Test Unit', 'Synthetic Address', 'synthetic-signature-009', 'Aktif', 'Management'],
            [10, 'Synthetic Management 10', 'TEST-010', 'WORKER-010', 'Test Unit', 'Synthetic Address', 'synthetic-signature-010', 'Aktif', 'Manajemen'],
        ] as $member) {
            $insertMember->execute($member);
        }
        $this->connection->exec('INSERT INTO verifikasi (idAnggota) VALUES (1),(2),(3),(4),(5),(7),(8),(9),(10)');
        $this->connection->exec("INSERT INTO surat_kuasa (idAnggota,created_at,ttd) VALUES (1,'2024-12-31 23:59:00','synthetic-signature-001'),(2,'2025-01-02 09:00:00','synthetic-signature-002'),(3,'2025-01-02 09:00:00','synthetic-signature-003'),(5,'2025-12-03 10:00:00','synthetic-signature-005')");
    }

    private function dropFixtureTables(): void
    {
        foreach ([
            'sk_campaign_audits', 'sk_approvals', 'sk_annual_sequences', 'sk_campaign_members',
            'sk_campaigns', 'sk_meeting_types', 'surat_kuasa', 'verifikasi', 'anggota',
        ] as $table) {
            $this->connection?->exec("DROP TABLE IF EXISTS `{$table}`");
        }
    }

    private function scalar(string $sql): mixed
    {
        return $this->connection->query($sql)->fetchColumn();
    }

    /** @return array<string,mixed> */
    private function row(string $sql): array
    {
        return $this->connection->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}
