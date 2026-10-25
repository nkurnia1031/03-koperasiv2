<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use DateTimeImmutable;
use InvalidArgumentException;
use ParagonIE\EasyDB\EasyDB;
use PDO;
use PHPUnit\Framework\TestCase;
use app\Cooperative\SuratKuasa\SuratKuasaService;

final class SuratKuasaRevocationTest extends TestCase
{
    private PDO $pdo;
    private SuratKuasaService $service;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
        $this->createSchema();
        $this->seedCurrentPeriodApprovals();
        $this->service = new SuratKuasaService(new EasyDB($this->pdo, 'sqlite'));
    }

    public function testAdminCanRevokeAndReapproveWithoutLosingTheOriginalEvidenceOrNumber(): void
    {
        $original = $this->pdo->query('SELECT * FROM sk_approvals WHERE id=91001')->fetch(PDO::FETCH_ASSOC);
        $originalDocument = (string) $original['document_snapshot'];
        $originalMember = (string) $original['member_snapshot'];
        $originalSignature = (string) $original['signature_snapshot'];

        $revoked = $this->service->revokeApproval(804020, 91001, 99, 'Persetujuan perlu dikoreksi');

        self::assertSame(91001, $revoked['approval_id']);
        self::assertSame($original['approval_no'], $revoked['approval_no']);
        self::assertNotSame('', $revoked['revoked_at']);
        self::assertSame(99, (int) $revoked['revoked_by']);
        self::assertSame('Persetujuan perlu dikoreksi', $revoked['reason']);
        self::assertSame(['total' => 3, 'approved' => 1, 'pending' => 2], $this->service->campaignProgress(804020));
        $activeApprovals = $this->service->approvedMembersForAdmin(804020);
        self::assertCount(1, $activeApprovals);
        self::assertSame('Synthetic Member 3', $activeApprovals[0]['member_name']);
        self::assertSame('pending', $this->service->campaignsForMember(1)[0]->member_status);
        self::assertNull($this->service->campaignsForMember(1)[0]->approval_no);
        $campaignSummary = $this->service->campaignsForAdmin()[0];
        self::assertSame(1, (int) $campaignSummary->approved_total);
        self::assertSame(2, (int) $campaignSummary->approval_history_total);
        self::assertSame(3, (int) $campaignSummary->member_total);

        $afterRevoke = $this->pdo->query('SELECT * FROM sk_approvals WHERE id=91001')->fetch(PDO::FETCH_ASSOC);
        self::assertSame($original['approval_no'], $afterRevoke['approval_no']);
        self::assertSame($originalDocument, $afterRevoke['document_snapshot']);
        self::assertSame($originalMember, $afterRevoke['member_snapshot']);
        self::assertSame($originalSignature, $afterRevoke['signature_snapshot']);
        self::assertSame('Persetujuan perlu dikoreksi', $afterRevoke['revocation_reason']);

        $audit = $this->pdo->query("SELECT * FROM sk_campaign_audits WHERE event_type='approval_revoked'")->fetch(PDO::FETCH_ASSOC);
        self::assertSame(99, (int) $audit['actor_id']);
        self::assertSame($afterRevoke['revoked_at'], $audit['created_at']);
        self::assertSame([], $this->service->historyForMember(804020, 1));
        $adminHistory = $this->service->historyForAdmin(804020);
        self::assertCount(3, $adminHistory);
        $approvalEvents = array_values(array_filter(
            $adminHistory,
            static fn (object $entry): bool => $entry->event_type === 'approval_created'
        ));
        self::assertCount(2, $approvalEvents);
        $firstApprovalEvent = array_values(array_filter(
            $approvalEvents,
            static fn (object $entry): bool => (int) $entry->approval_id === 91001
        ))[0];
        self::assertSame('approval-91001', $firstApprovalEvent->event_id);
        self::assertSame('revoked', $firstApprovalEvent->current_status);
        self::assertSame($original['approved_at'], $firstApprovalEvent->created_at);
        self::assertSame('Synthetic Member 1', $firstApprovalEvent->member_name);

        $this->service->revokeApproval(804020, 91003, 99, 'Persetujuan lama perlu dikoreksi');
        $emptyActiveSummary = $this->service->campaignsForAdmin()[0];
        self::assertSame(0, (int) $emptyActiveSummary->approved_total);
        self::assertSame(2, (int) $emptyActiveSummary->approval_history_total);
        try {
            $this->service->deleteCampaignWithoutApprovals(804020);
            self::fail('A campaign with revoked approval evidence cannot be deleted.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('tidak dapat dihapus', $exception->getMessage());
        }

        $newApproval = $this->service->approveCampaign(804020, 2, 2);
        self::assertSame($original['approval_no'], $newApproval['approval_no'], 'A released number remains reusable within the same month and year, even by a different member.');
        self::assertSame(91001, (int) $this->pdo->query("SELECT id FROM sk_approvals WHERE idAnggota=1 AND revoked_at IS NOT NULL")->fetchColumn());
        self::assertSame(1, (int) $this->pdo->query("SELECT COUNT(*) FROM sk_approvals WHERE idAnggota=2 AND revoked_at IS NULL")->fetchColumn());
        try {
            $this->service->approveCampaign(804020, 2, 2);
            self::fail('A replayed approval must not create a second active event.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('sudah tersimpan', $exception->getMessage());
        }
        self::assertSame(1, (int) $this->pdo->query("SELECT COUNT(*) FROM sk_approvals WHERE campaign_id=804020 AND idAnggota=2 AND revoked_at IS NULL")->fetchColumn());

        $this->service->revokeApproval(804020, (int) $this->pdo->query("SELECT id FROM sk_approvals WHERE idAnggota=2 AND revoked_at IS NULL")->fetchColumn(), 99, 'Koreksi lanjutan');
        $memberReapproval = $this->service->approveCampaign(804020, 1, 1);
        self::assertSame($original['approval_no'], $memberReapproval['approval_no'], 'The original member may also approve again after the number is released.');
        self::assertSame(3, (int) $this->pdo->query('SELECT COUNT(*) FROM sk_approvals WHERE approval_no=' . $this->pdo->quote($original['approval_no']))->fetchColumn());
        self::assertSame(4, (int) $this->pdo->query('SELECT last_serial FROM sk_annual_sequences WHERE approval_year=' . (int) (new DateTimeImmutable())->format('Y'))->fetchColumn());
        self::assertSame(['total' => 3, 'approved' => 1, 'pending' => 2], $this->service->campaignProgress(804020));

        $finalHistory = $this->service->historyForAdmin(804020);
        $finalApprovalEvents = array_values(array_filter(
            $finalHistory,
            static fn (object $entry): bool => $entry->event_type === 'approval_created'
        ));
        self::assertCount(4, $finalApprovalEvents);
        $memberOneApprovals = array_values(array_filter(
            $finalApprovalEvents,
            static fn (object $entry): bool => $entry->member_name === 'Synthetic Member 1'
        ));
        self::assertCount(2, $memberOneApprovals);
        self::assertSame(['revoked', 'active'], array_column($memberOneApprovals, 'current_status'));
        self::assertCount(2, array_unique(array_column($memberOneApprovals, 'event_id')));
        self::assertCount(7, $finalHistory, 'Original approvals, each revocation, and reapprovals remain independently visible.');

        $this->service->revokeApproval(804020, (int) $this->pdo->query("SELECT id FROM sk_approvals WHERE idAnggota=1 AND revoked_at IS NULL")->fetchColumn(), 99, 'Nomor dilepas untuk campaign lain');
        $this->seedSecondCampaignForMemberFour();
        $otherCampaignApproval = $this->service->approveCampaign(804021, 4, 4);
        self::assertSame($original['approval_no'], $otherCampaignApproval['approval_no'], 'A released number remains reusable in the same month across campaigns.');
        self::assertSame(1, (int) $this->pdo->query("SELECT COUNT(*) FROM sk_approvals WHERE campaign_id=804021 AND idAnggota=4 AND revoked_at IS NULL")->fetchColumn());
        self::assertCount(8, $this->service->historyForAdmin(804020));
        self::assertCount(1, $this->service->historyForAdmin(804021));
        self::assertSame(0, $this->service->campaignProgress(804020)['approved']);
    }

    public function testApprovalNumberUsesNewMonthlySegmentAndResetsSequenceInJanuary(): void
    {
        $allocate = new \ReflectionMethod(SuratKuasaService::class, 'allocateApprovalNumber');
        $year = (int) (new DateTimeImmutable())->format('Y') + 1;

        self::assertSame(sprintf('001/SK-A/01/%04d', $year), $allocate->invoke($this->service, $year, 1));
        self::assertSame(sprintf('002/SK-A/12/%04d', $year), $allocate->invoke($this->service, $year, 12));
        self::assertSame(sprintf('001/SK-A/01/%04d', $year + 1), $allocate->invoke($this->service, $year + 1, 1));
    }

    public function testRevocationRequiresAReasonAndLeavesTheApprovalActiveWhenRejected(): void
    {
        try {
            $this->service->revokeApproval(804020, 91001, 99, '  ');
            self::fail('A blank reason must not revoke an approval.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('alasan', strtolower($exception->getMessage()));
        }

        self::assertNull($this->pdo->query('SELECT revoked_at FROM sk_approvals WHERE id=91001')->fetchColumn());
        self::assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM sk_campaign_audits WHERE event_type='approval_revoked'")->fetchColumn());
        self::assertSame(['total' => 3, 'approved' => 2, 'pending' => 1], $this->service->campaignProgress(804020));
    }

    public function testRevocationRollsBackWhenTheAuditEventCannotBeWritten(): void
    {
        $this->pdo->exec(<<<'SQL'
CREATE TRIGGER fail_approval_revocation_audit
BEFORE INSERT ON sk_campaign_audits
WHEN NEW.event_type = 'approval_revoked'
BEGIN
    SELECT RAISE(ABORT, 'synthetic audit write failure');
END
SQL);

        try {
            $this->service->revokeApproval(804020, 91001, 99, 'Alasan sintetis');
            self::fail('A failed audit insert must abort the revocation transaction.');
        } catch (\PDOException $exception) {
            self::assertStringContainsString('synthetic audit write failure', $exception->getMessage());
        }

        self::assertNull($this->pdo->query('SELECT revoked_at FROM sk_approvals WHERE id=91001')->fetchColumn());
        self::assertNull($this->pdo->query('SELECT revocation_reason FROM sk_approvals WHERE id=91001')->fetchColumn());
        self::assertSame('approved', $this->pdo->query('SELECT status FROM sk_campaign_members WHERE campaign_id=804020 AND idAnggota=1')->fetchColumn());
        self::assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM sk_campaign_audits WHERE event_type='approval_revoked'")->fetchColumn());
    }

    public function testReleasedNumberFromAnotherMonthIsNotReused(): void
    {
        $now = new DateTimeImmutable();
        $previousPeriod = $now->modify('first day of previous month');
        $previousNumber = sprintf('099/SK-A/%s/%s', $previousPeriod->format('m'), $previousPeriod->format('Y'));
        $snapshot = json_encode([
            'letter_title' => 'SURAT KUASA',
            'meeting_name' => 'Rapat Anggota Khusus',
            'campaign_year' => (int) $now->format('Y'),
            'letter_body_template' => 'Isi',
            'letter_body' => 'Isi',
            'approval_no' => $previousNumber,
            'approved_at' => $previousPeriod->format('Y-m-d H:i:s'),
            'legacy' => false,
        ], JSON_THROW_ON_ERROR);
        $memberSnapshot = json_encode(['idAnggota' => 99, 'nama' => 'Synthetic Historical Member'], JSON_THROW_ON_ERROR);
        $this->pdo->prepare(
            'INSERT INTO sk_approvals (id,campaign_id,idAnggota,approval_no,approved_at,actor_id,document_snapshot,member_snapshot,signature_snapshot,is_legacy,created_at,revoked_at,revoked_by,revocation_reason) VALUES (91009,804020,99,?,?,?,?,?,?,0,?,?,99,?)'
        )->execute([
            $previousNumber,
            $previousPeriod->format('Y-m-d H:i:s'),
            99,
            $snapshot,
            $memberSnapshot,
            'synthetic-old-signature',
            $previousPeriod->format('Y-m-d H:i:s'),
            $previousPeriod->format('Y-m-d H:i:s'),
            'Released in the previous month',
        ]);

        $newApproval = $this->service->approveCampaign(804020, 2, 2);
        self::assertSame(
            sprintf('005/SK-A/%s/%s', $now->format('m'), $now->format('Y')),
            $newApproval['approval_no']
        );
        self::assertNotSame($previousNumber, $newApproval['approval_no']);
    }

    private function createSchema(): void
    {
        $this->pdo->exec(<<<'SQL'
CREATE TABLE anggota (
    idAnggota INTEGER PRIMARY KEY,
    nama TEXT NOT NULL,
    noAnggota TEXT,
    nomorPekerja TEXT,
    bagian TEXT,
    alamat TEXT,
    tandaTangan TEXT
);
CREATE TABLE sk_meeting_types (id INTEGER PRIMARY KEY, name TEXT NOT NULL);
CREATE TABLE sk_campaigns (
    id INTEGER PRIMARY KEY,
    meeting_type_id INTEGER NOT NULL,
    campaign_year INTEGER NOT NULL,
    letter_title TEXT NOT NULL,
    letter_body TEXT NOT NULL,
    status TEXT NOT NULL,
    source TEXT NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    archived_at TEXT NULL
);
CREATE TABLE sk_campaign_members (
    campaign_id INTEGER NOT NULL,
    idAnggota INTEGER NOT NULL,
    status TEXT NOT NULL,
    snapshotted_at TEXT NOT NULL,
    PRIMARY KEY (campaign_id,idAnggota)
);
CREATE TABLE sk_annual_sequences (
    approval_year INTEGER PRIMARY KEY,
    last_serial INTEGER NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE TABLE sk_approval_letterhead_snapshots (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    snapshot_key TEXT NOT NULL UNIQUE,
    snapshot_json TEXT NOT NULL,
    created_at TEXT NOT NULL
);
CREATE TABLE sk_approvals (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    campaign_id INTEGER NOT NULL,
    idAnggota INTEGER NOT NULL,
    approval_no TEXT NOT NULL,
    approved_at TEXT NOT NULL,
    actor_id INTEGER NOT NULL,
    document_snapshot TEXT NOT NULL,
    member_snapshot TEXT NOT NULL,
    signature_snapshot TEXT,
    letterhead_snapshot_id INTEGER NULL,
    is_legacy INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL,
    revoked_at TEXT NULL,
    revoked_by INTEGER NULL,
    revocation_reason TEXT NULL
);
CREATE UNIQUE INDEX uq_test_active_approval_number ON sk_approvals(approval_no) WHERE revoked_at IS NULL;
CREATE UNIQUE INDEX uq_test_active_approval_campaign_member ON sk_approvals(campaign_id,idAnggota) WHERE revoked_at IS NULL;
CREATE TABLE sk_campaign_audits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    campaign_id INTEGER NOT NULL,
    actor_id INTEGER NOT NULL,
    event_type TEXT NOT NULL,
    changes_payload TEXT NOT NULL,
    created_at TEXT NOT NULL
);
SQL);
    }

    private function seedCurrentPeriodApprovals(): void
    {
        $now = new DateTimeImmutable();
        $year = (int) $now->format('Y');
        $month = (int) $now->format('m');
        $approvedAt = $now->format('Y-m-d H:i:s');
        $this->pdo->exec("INSERT INTO sk_meeting_types (id,name) VALUES (3,'Rapat Anggota Khusus')");
        $this->pdo->exec("INSERT INTO sk_campaigns (id,meeting_type_id,campaign_year,letter_title,letter_body,status,source,created_at,updated_at) VALUES (804020,3,{$year},'SURAT KUASA','Isi {{meeting_name}} {{campaign_year}}','open','synthetic_fixture','{$approvedAt}','{$approvedAt}')");
        $this->pdo->exec("INSERT INTO sk_annual_sequences (approval_year,last_serial,updated_at) VALUES ({$year},4,'{$approvedAt}')");

        for ($memberId = 1; $memberId <= 3; $memberId++) {
            $name = "Synthetic Member {$memberId}";
            $member = json_encode([
                'idAnggota' => $memberId,
                'nama' => $name,
                'noAnggota' => sprintf('TEST-%03d', $memberId),
                'nomorPekerja' => sprintf('WORKER-%03d', $memberId),
                'bagian' => 'Test Unit',
                'alamat' => 'Synthetic Address',
            ], JSON_THROW_ON_ERROR);
            $documentNumber = sprintf('%03d/SK-A/%02d/%04d', $memberId, $month, $year);
            $document = json_encode([
                'letter_title' => 'SURAT KUASA',
                'meeting_name' => 'Rapat Anggota Khusus',
                'campaign_year' => $year,
                'letter_body_template' => 'Isi {{meeting_name}} {{campaign_year}}',
                'letter_body' => 'Isi Rapat Anggota Khusus ' . $year,
                'approval_no' => $documentNumber,
                'approved_at' => $approvedAt,
                'legacy' => false,
            ], JSON_THROW_ON_ERROR);
            $status = $memberId === 2 ? 'pending' : 'approved';
            $this->pdo->exec("INSERT INTO anggota (idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan) VALUES ({$memberId},'{$name}','TEST-" . sprintf('%03d', $memberId) . "','WORKER-" . sprintf('%03d', $memberId) . "','Test Unit','Synthetic Address','synthetic-signature-" . sprintf('%03d', $memberId) . "')");
            $this->pdo->exec("INSERT INTO sk_campaign_members (campaign_id,idAnggota,status,snapshotted_at) VALUES (804020,{$memberId},'{$status}','{$approvedAt}')");
            if ($memberId === 2) {
                continue;
            }
            $approvalId = 91000 + $memberId;
            $this->pdo->prepare('INSERT INTO sk_approvals (id,campaign_id,idAnggota,approval_no,approved_at,actor_id,document_snapshot,member_snapshot,signature_snapshot,is_legacy,created_at) VALUES (?,?,?,?,?,?,?,?,?,0,?)')
                ->execute([$approvalId, 804020, $memberId, $documentNumber, $approvedAt, $memberId, $document, $member, 'synthetic-signature-' . sprintf('%03d', $memberId), $approvedAt]);
        }
        $this->pdo->exec("INSERT INTO anggota (idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan) VALUES (99,'Synthetic Admin','ADMIN-099','WORKER-099','Admin Unit','Synthetic Address','')");
        $this->pdo->exec("INSERT INTO anggota (idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan) VALUES (4,'Synthetic Member 4','TEST-004','WORKER-004','Test Unit','Synthetic Address','synthetic-signature-004')");
    }

    private function seedSecondCampaignForMemberFour(): void
    {
        $timestamp = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        $year = (int) (new DateTimeImmutable())->format('Y');
        $campaign = $this->pdo->prepare(
            "INSERT INTO sk_campaigns (id,meeting_type_id,campaign_year,letter_title,letter_body,status,source,created_at,updated_at) VALUES (804021,3,?,'SURAT KUASA','Isi {{meeting_name}} {{campaign_year}}','open','synthetic_fixture',?,?)"
        );
        $campaign->execute([$year, $timestamp, $timestamp]);
        $member = $this->pdo->prepare("INSERT INTO sk_campaign_members (campaign_id,idAnggota,status,snapshotted_at) VALUES (804021,4,'pending',?)");
        $member->execute([$timestamp]);
    }
}
