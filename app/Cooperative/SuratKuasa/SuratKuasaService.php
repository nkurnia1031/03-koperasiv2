<?php

declare(strict_types=1);

namespace app\Cooperative\SuratKuasa;

use app\HRD\Support\TransactionManager;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

/**
 * Domain operations for multi-meeting Surat Kuasa campaigns.
 * Authorization to enter the Admin area remains the controller's responsibility;
 * member visibility and consent ownership are enforced here against the frozen cohort.
 */
final class SuratKuasaService
{
    private const DEFAULT_LETTER_TITLE = 'SURAT KUASA';
    private const DEFAULT_LETTER_BODY = "Dalam rangka pelaksanaan {{meeting_name}} Koperasi Jasa Pekerja Putri Tujuh tahun buku {{campaign_year}}, sebagai pemenuhan persyaratan keanggotaan atas kehadiran yang ditetapkan pada Tata Tertib {{meeting_name}}, Saya yang bertanda tangan dibawah ini:\n\nMelalui surat kuasa ini menyatakan MENYETUJUI segala Keputusan {{meeting_name}} Tahun Buku {{campaign_year}} Koperasi Jasa Pekerja Putri Tujuh.";
    private const MEMBER_OBJECTION_NOTE = 'Jika keberatan dengan perubahan surat, silakan hubungi Pengurus.';

    public function __construct(private readonly object $connection)
    {
    }

    public function defaultLetterTitle(): string
    {
        return self::DEFAULT_LETTER_TITLE;
    }

    public function defaultLetterBody(): string
    {
        return self::DEFAULT_LETTER_BODY;
    }

    /** @return list<object> */
    public function meetingTypes(bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : ' WHERE t.archived_at IS NULL';

        return $this->asObjects($this->connection->run(
            'SELECT t.id,t.name,t.archived_at,t.created_at,t.updated_at,COUNT(c.id) AS campaign_count
             FROM sk_meeting_types t LEFT JOIN sk_campaigns c ON c.meeting_type_id=t.id'
            . $where . ' GROUP BY t.id ORDER BY t.archived_at IS NOT NULL,t.name'
        ));
    }

    public function createMeetingType(string $name, int $actorId): int
    {
        $name = $this->normalizeText($name, 'Jenis rapat', 255);
        $this->assertAdminAuditActor($actorId);

        $this->connection->run(
            'INSERT INTO sk_meeting_types (name,created_by,updated_by,created_at,updated_at) VALUES (?,?,?,?,?)',
            $name,
            $actorId,
            $actorId,
            $this->nowString(),
            $this->nowString()
        );

        return (int) $this->connection->lastInsertId();
    }

    public function updateUnusedMeetingType(int $meetingTypeId, string $name, int $actorId): void
    {
        $name = $this->normalizeText($name, 'Jenis rapat', 255);
        $this->assertAdminAuditActor($actorId);

        (new TransactionManager($this->connection))->run(function () use ($meetingTypeId, $name, $actorId): void {
            $type = $this->first($this->connection->run(
                'SELECT id,name,archived_at FROM sk_meeting_types WHERE id=? LIMIT 1 FOR UPDATE',
                $meetingTypeId
            ));
            if ($type === null) {
                throw new RuntimeException('Jenis rapat tidak ditemukan.');
            }
            if ($this->hasCampaignForType($meetingTypeId)) {
                throw new RuntimeException('Jenis rapat yang sudah dipakai tidak dapat diedit; arsipkan saja.');
            }
            if ($type->archived_at !== null) {
                throw new RuntimeException('Jenis rapat yang sudah diarsipkan tidak dapat diedit.');
            }

            $this->connection->run(
                'UPDATE sk_meeting_types SET name=?,updated_by=?,updated_at=? WHERE id=?',
                $name,
                $actorId,
                $this->nowString(),
                $meetingTypeId
            );
        });
    }

    public function archiveMeetingType(int $meetingTypeId, int $actorId): void
    {
        $this->assertAdminAuditActor($actorId);
        $this->connection->run(
            'UPDATE sk_meeting_types SET archived_at=COALESCE(archived_at,?),updated_by=?,updated_at=? WHERE id=?',
            $this->nowString(),
            $actorId,
            $this->nowString(),
            $meetingTypeId
        );
    }

    public function deleteUnusedMeetingType(int $meetingTypeId): void
    {
        (new TransactionManager($this->connection))->run(function () use ($meetingTypeId): void {
            $type = $this->first($this->connection->run(
                'SELECT id FROM sk_meeting_types WHERE id=? LIMIT 1 FOR UPDATE',
                $meetingTypeId
            ));
            if ($type === null) {
                return;
            }
            if ($this->hasCampaignForType($meetingTypeId)) {
                throw new RuntimeException('Jenis rapat yang sudah dipakai tidak dapat dihapus; arsipkan saja.');
            }
            $this->connection->run('DELETE FROM sk_meeting_types WHERE id=?', $meetingTypeId);
        });
    }

    public function createCampaign(int $meetingTypeId, int $campaignYear, string $letterTitle, string $letterBody, int $actorId): int
    {
        $this->assertAdminAuditActor($actorId);
        $this->assertCampaignYear($campaignYear);
        $letterTitle = $this->normalizeText($letterTitle, 'Judul surat', 200);
        $letterBody = $this->normalizeBody($letterBody);
        $now = $this->nowString();

        return (new TransactionManager($this->connection))->run(function () use ($meetingTypeId, $campaignYear, $letterTitle, $letterBody, $actorId, $now): int {
            $meetingType = $this->first($this->connection->run(
                'SELECT id,name,archived_at FROM sk_meeting_types WHERE id=? LIMIT 1 FOR UPDATE',
                $meetingTypeId
            ));
            if ($meetingType === null || $meetingType->archived_at !== null) {
                throw new RuntimeException('Pilih jenis rapat aktif yang tersedia.');
            }

            $this->connection->run(
                "INSERT INTO sk_campaigns (meeting_type_id,campaign_year,letter_title,letter_body,status,source,cohort_snapshot_at,created_by,updated_by,created_at,updated_at)
                 VALUES (?,?,?,?,'open','admin',?,?,?,?,?)",
                $meetingTypeId,
                $campaignYear,
                $letterTitle,
                $letterBody,
                $now,
                $actorId,
                $actorId,
                $now,
                $now
            );
            $campaignId = (int) $this->connection->lastInsertId();

            $this->snapshotEligibleMembers($campaignId, $now);
            $this->appendAudit($campaignId, $actorId, 'created', [], [
                'meeting_name' => (string) $meetingType->name,
                'campaign_year' => $campaignYear,
                'letter_title' => $letterTitle,
                'letter_body' => $letterBody,
            ]);

            return $campaignId;
        });
    }

    /** @param array<string, mixed> $changes */
    public function updateCampaign(int $campaignId, array $changes, int $actorId): void
    {
        $this->assertAdminAuditActor($actorId);
        $allowed = ['meeting_type_id', 'campaign_year', 'letter_title', 'letter_body'];
        if ($changes === [] || array_diff(array_keys($changes), $allowed) !== []) {
            throw new InvalidArgumentException('Perubahan campaign tidak valid.');
        }

        (new TransactionManager($this->connection))->run(function () use ($campaignId, $changes, $actorId): void {
            $campaign = $this->campaignForUpdate($campaignId);
            if ($campaign === null) {
                throw new RuntimeException('Campaign tidak ditemukan.');
            }

            $next = [
                'meeting_type_id' => (int) $campaign->meeting_type_id,
                'campaign_year' => (int) $campaign->campaign_year,
                'letter_title' => (string) $campaign->letter_title,
                'letter_body' => (string) $campaign->letter_body,
            ];
            foreach ($changes as $key => $value) {
                $next[$key] = match ($key) {
                    'meeting_type_id' => (int) $value === (int) $campaign->meeting_type_id
                        ? (int) $campaign->meeting_type_id
                        : $this->activeMeetingTypeId($value),
                    'campaign_year' => $this->validatedCampaignYear($value),
                    'letter_title' => $this->normalizeText((string) $value, 'Judul surat', 200),
                    'letter_body' => $this->normalizeBody((string) $value),
                };
            }

            $meetingType = $this->first($this->connection->run(
                'SELECT id,name FROM sk_meeting_types WHERE id=? LIMIT 1',
                $next['meeting_type_id']
            ));
            if ($meetingType === null) {
                throw new RuntimeException('Jenis rapat tidak ditemukan.');
            }

            $before = [
                'meeting_name' => (string) $campaign->meeting_name,
                'campaign_year' => (int) $campaign->campaign_year,
                'letter_title' => (string) $campaign->letter_title,
                'letter_body' => (string) $campaign->letter_body,
            ];
            $after = [
                'meeting_name' => (string) $meetingType->name,
                'campaign_year' => $next['campaign_year'],
                'letter_title' => $next['letter_title'],
                'letter_body' => $next['letter_body'],
            ];
            $fieldChanges = [];
            foreach ($after as $field => $value) {
                if ($before[$field] !== $value) {
                    $fieldChanges[$field] = ['before' => $before[$field], 'after' => $value];
                }
            }
            if ($fieldChanges === []) {
                return;
            }

            $now = $this->nowString();
            $this->connection->run(
                'UPDATE sk_campaigns SET meeting_type_id=?,campaign_year=?,letter_title=?,letter_body=?,updated_by=?,updated_at=? WHERE id=?',
                $next['meeting_type_id'],
                $next['campaign_year'],
                $next['letter_title'],
                $next['letter_body'],
                $actorId,
                $now,
                $campaignId
            );
            $this->appendAudit($campaignId, $actorId, 'updated', $fieldChanges, []);
        });
    }

    public function archiveCampaign(int $campaignId, int $actorId): void
    {
        $this->assertAdminAuditActor($actorId);
        (new TransactionManager($this->connection))->run(function () use ($campaignId, $actorId): void {
            $campaign = $this->campaignForUpdate($campaignId);
            if ($campaign === null) {
                throw new RuntimeException('Campaign tidak ditemukan.');
            }
            if ($campaign->status === 'archived') {
                return;
            }

            $now = $this->nowString();
            $this->connection->run(
                "UPDATE sk_campaigns SET status='archived',archived_at=?,updated_by=?,updated_at=? WHERE id=?",
                $now,
                $actorId,
                $now,
                $campaignId
            );
            $this->appendAudit($campaignId, $actorId, 'archived', ['status' => ['before' => 'open', 'after' => 'archived']], []);
        });
    }

    public function deleteCampaignWithoutApprovals(int $campaignId): void
    {
        (new TransactionManager($this->connection))->run(function () use ($campaignId): void {
            $campaign = $this->campaignForUpdate($campaignId);
            if ($campaign === null) {
                return;
            }
            $approvalCount = (int) $this->connection->cell(
                'SELECT COUNT(*) FROM sk_approvals WHERE campaign_id=?',
                $campaignId
            );
            if ($approvalCount > 0) {
                throw new RuntimeException('Campaign yang memiliki persetujuan tidak dapat dihapus; arsipkan saja.');
            }

            $this->connection->run('DELETE FROM sk_campaigns WHERE id=?', $campaignId);
        });
    }

    /** @return list<object> */
    public function campaignsForAdmin(): array
    {
        $campaigns = $this->asObjects($this->connection->run(
            'SELECT c.id,c.meeting_type_id,t.name AS meeting_name,c.campaign_year,c.letter_title,c.letter_body,c.status,c.source,c.created_at,c.updated_at,c.archived_at,
                    COUNT(DISTINCT m.idAnggota) AS member_total,
                    COUNT(DISTINCT CASE WHEN p.revoked_at IS NULL THEN p.id END) AS approved_total,
                    COUNT(DISTINCT p.id) AS approval_history_total
             FROM sk_campaigns c JOIN sk_meeting_types t ON t.id=c.meeting_type_id
             LEFT JOIN sk_campaign_members m ON m.campaign_id=c.id
             LEFT JOIN sk_approvals p ON p.campaign_id=c.id
             GROUP BY c.id,t.name
             ORDER BY c.campaign_year DESC,c.id DESC'
        ));

        foreach ($campaigns as $campaign) {
            $campaign->letter_body_preview = self::renderLetterBody(
                (string) $campaign->letter_body,
                (string) $campaign->meeting_name,
                (int) $campaign->campaign_year
            );
        }

        return $campaigns;
    }

    /** @return list<object> */
    public function campaignsForMember(int $memberId): array
    {
        $this->assertMemberId($memberId);

        $campaigns = $this->asObjects($this->connection->run(
            'SELECT c.id,c.meeting_type_id,t.name AS meeting_name,c.campaign_year,c.letter_title,c.letter_body,c.status,
                    m.status AS member_status,m.snapshotted_at,p.approval_no,p.approved_at,p.document_snapshot,p.member_snapshot,p.signature_snapshot
             FROM sk_campaign_members m
             JOIN sk_campaigns c ON c.id=m.campaign_id
             JOIN sk_meeting_types t ON t.id=c.meeting_type_id
             LEFT JOIN sk_approvals p ON p.campaign_id=c.id AND p.idAnggota=m.idAnggota AND p.revoked_at IS NULL
             WHERE m.idAnggota=?
             ORDER BY c.campaign_year DESC,c.id DESC',
            $memberId
        ));

        foreach ($campaigns as $campaign) {
            $campaign->letter_body_preview = self::renderLetterBody(
                (string) $campaign->letter_body,
                (string) $campaign->meeting_name,
                (int) $campaign->campaign_year
            );
        }

        return $campaigns;
    }

    /** @return array{idAnggota:int,nama:string,noAnggota:string,nomorPekerja:string,bagian:string,alamat:string,tandaTangan:string} */
    public function memberIdentity(int $memberId): array
    {
        $this->assertMemberId($memberId);
        $member = $this->first($this->connection->run(
            'SELECT idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan FROM anggota WHERE idAnggota=? LIMIT 1',
            $memberId
        ));
        if ($member === null) {
            throw new RuntimeException('Profil anggota tidak ditemukan.');
        }

        return [
            'idAnggota' => (int) $member->idAnggota,
            'nama' => (string) ($member->nama ?? ''),
            'noAnggota' => (string) ($member->noAnggota ?? ''),
            'nomorPekerja' => (string) ($member->nomorPekerja ?? ''),
            'bagian' => (string) ($member->bagian ?? ''),
            'alamat' => (string) ($member->alamat ?? ''),
            'tandaTangan' => (string) ($member->tandaTangan ?? ''),
        ];
    }

    /** @return array{total:int,approved:int,pending:int} */
    public function campaignProgress(int $campaignId): array
    {
        $row = $this->first($this->connection->run(
            'SELECT COUNT(DISTINCT m.idAnggota) AS total,COUNT(DISTINCT p.idAnggota) AS approved
             FROM sk_campaign_members m LEFT JOIN sk_approvals p ON p.campaign_id=m.campaign_id AND p.idAnggota=m.idAnggota AND p.revoked_at IS NULL
             WHERE m.campaign_id=?',
            $campaignId
        ));
        $total = (int) ($row->total ?? 0);
        $approved = (int) ($row->approved ?? 0);

        return ['total' => $total, 'approved' => $approved, 'pending' => max(0, $total - $approved)];
    }

    /** @return list<object> */
    public function historyForMember(int $campaignId, int $memberId): array
    {
        $this->assertMemberId($memberId);
        if (!$this->isCampaignMember($campaignId, $memberId)) {
            throw new RuntimeException('Riwayat campaign tidak tersedia untuk akun ini.');
        }

        return $this->campaignHistory($campaignId, true);
    }

    /** Admin routes must authorize the caller before using this method. */
    public function historyForAdmin(int $campaignId): array
    {
        if ($this->first($this->connection->run('SELECT id FROM sk_campaigns WHERE id=? LIMIT 1', $campaignId)) === null) {
            throw new RuntimeException('Campaign tidak ditemukan.');
        }

        return $this->campaignHistory($campaignId);
    }

    /** @return list<array{approval_id:int,approval_no:string,approved_at:string,member_name:string,member_number:string}> */
    public function approvedMembersForAdmin(int $campaignId): array
    {
        if ($this->first($this->connection->run('SELECT id FROM sk_campaigns WHERE id=? LIMIT 1', $campaignId)) === null) {
            throw new \OutOfBoundsException('Campaign tidak ditemukan.');
        }

        $rows = $this->asObjects($this->connection->run(
            'SELECT p.id AS approval_id,p.approval_no,p.approved_at,p.member_snapshot,
                    a.nama AS current_member_name,a.noAnggota AS current_member_number
             FROM sk_approvals p LEFT JOIN anggota a ON a.idAnggota=p.idAnggota
             WHERE p.campaign_id=? AND p.revoked_at IS NULL ORDER BY p.approved_at ASC,p.id ASC',
            $campaignId
        ));

        return array_map(static function (object $row): array {
            $snapshot = self::decodeSnapshot($row->member_snapshot ?? null);

            return [
                'approval_id' => (int) $row->approval_id,
                'approval_no' => (string) ($row->approval_no ?? ''),
                'approved_at' => (string) ($row->approved_at ?? ''),
                'member_name' => (string) ($snapshot['nama'] ?? $row->current_member_name ?? ''),
                'member_number' => (string) ($snapshot['noAnggota'] ?? $row->current_member_number ?? ''),
            ];
        }, $rows);
    }

    /** Admin print views must authorize the caller before using this method. @return array<string,mixed> */
    public function approvedLetterForAdmin(int $approvalId): array
    {
        $approval = $this->first($this->connection->run(
            'SELECT p.id,p.idAnggota,p.approval_no,p.approved_at,p.document_snapshot,p.member_snapshot,p.signature_snapshot,p.is_legacy,
                    l.snapshot_json AS letterhead_snapshot
             FROM sk_approvals p
             LEFT JOIN sk_approval_letterhead_snapshots l ON l.id=p.letterhead_snapshot_id
             WHERE p.id=? AND p.revoked_at IS NULL LIMIT 1',
            $approvalId
        ));
        if ($approval === null) {
            throw new \OutOfBoundsException('Persetujuan surat tidak ditemukan.');
        }

        $document = self::decodeSnapshot($approval->document_snapshot ?? null);
        $member = self::decodeSnapshot($approval->member_snapshot ?? null);
        $letterhead = self::decodeSnapshot($approval->letterhead_snapshot ?? null);
        $isLegacyApproval = (int) ($approval->is_legacy ?? 0) === 1;
        $document = array_merge(['letter_title' => '', 'letter_body' => ''], $document);
        $member = array_merge([
            'idAnggota' => (int) ($approval->idAnggota ?? 0),
            'nama' => '',
            'noAnggota' => '',
            'nomorPekerja' => '',
            'bagian' => '',
            'alamat' => '',
        ], $member);
        $letterhead = array_merge([
            'cooperative_name' => '',
            'address_line' => '',
            'left_logo' => '',
            'right_logo' => '',
        ], $letterhead);

        $letter = [
            'approval_id' => (int) $approval->id,
            'approval_no' => (string) ($approval->approval_no ?? $document['approval_no'] ?? ''),
            'approved_at' => (string) ($approval->approved_at ?? $document['approved_at'] ?? ''),
            'document' => $document,
            'member' => $member,
            'signature' => (string) ($approval->signature_snapshot ?? ''),
            'letterhead' => $letterhead,
            'legacy_approval' => $isLegacyApproval,
        ];
        $letter['letterhead']['address_lines'] = SuratKuasaLetterheadSnapshotStore::addressLines(
            (string) ($letter['letterhead']['address_line'] ?? '')
        );
        SuratKuasaApprovalSnapshotValidator::assertRenderable($letter);

        return $letter;
    }

    /** @return list<object> */
    private function campaignHistory(int $campaignId, bool $forMember = false): array
    {
        $visibilityFilter = $forMember ? " AND h.event_type <> 'approval_revoked'" : '';
        $history = $this->asObjects($this->connection->run(
            'SELECT h.id,h.actor_id,a.nama AS actor_name,h.event_type,h.changes_payload,h.created_at
             FROM sk_campaign_audits h LEFT JOIN anggota a ON a.idAnggota=h.actor_id
             WHERE h.campaign_id=?' . $visibilityFilter . ' ORDER BY h.created_at ASC,h.id ASC',
            $campaignId
        ));

        if ($forMember) {
            return $history;
        }

        foreach ($history as $entry) {
            $entry->id = 'audit-' . $entry->id;
            $entry->event_id = $entry->id;
            $payload = self::decodeSnapshot($entry->changes_payload ?? null);
            $approvalId = $payload['fields']['approval_id']['before'] ?? $payload['fields']['approval_id']['after'] ?? null;
            $entry->related_approval_id = is_numeric($approvalId) ? (int) $approvalId : null;
        }

        $approvalRows = $this->asObjects($this->connection->run(
            'SELECT p.id AS approval_id,p.actor_id,a.nama AS actor_name,p.approval_no,p.approved_at,p.revoked_at,p.member_snapshot
             FROM sk_approvals p LEFT JOIN anggota a ON a.idAnggota=p.actor_id
             WHERE p.campaign_id=? ORDER BY p.approved_at ASC,p.id ASC',
            $campaignId
        ));
        foreach ($approvalRows as $approval) {
            $approvalId = (int) $approval->approval_id;
            $snapshot = self::decodeSnapshot($approval->member_snapshot ?? null);
            $eventId = 'approval-' . $approvalId;
            $entry = (object) [
                'id' => $eventId,
                'event_id' => $eventId,
                'approval_id' => $approvalId,
                'related_approval_id' => $approvalId,
                'actor_id' => (int) $approval->actor_id,
                'actor_name' => (string) ($approval->actor_name ?? ''),
                'event_type' => 'approval_created',
                'changes_payload' => $this->encode(['fields' => [
                    'approval_id' => ['before' => null, 'after' => $approvalId],
                    'approval_no' => ['before' => null, 'after' => (string) $approval->approval_no],
                    'member_name' => ['before' => null, 'after' => (string) ($snapshot['nama'] ?? 'Nama tidak tersedia')],
                    'status' => ['before' => null, 'after' => $approval->revoked_at === null ? 'active' : 'revoked'],
                ]]),
                'created_at' => (string) $approval->approved_at,
                'current_status' => $approval->revoked_at === null ? 'active' : 'revoked',
                'member_name' => (string) ($snapshot['nama'] ?? 'Nama tidak tersedia'),
            ];
            $history[] = $entry;
        }

        usort($history, static function (object $left, object $right): int {
            $timeOrder = strcmp((string) $left->created_at, (string) $right->created_at);
            if ($timeOrder !== 0) {
                return $timeOrder;
            }

            $leftApprovalId = $left->related_approval_id ?? null;
            $rightApprovalId = $right->related_approval_id ?? null;
            if ($leftApprovalId !== null && $rightApprovalId !== null && $leftApprovalId === $rightApprovalId) {
                $leftPhase = $left->event_type === 'approval_revoked' ? 1 : 0;
                $rightPhase = $right->event_type === 'approval_revoked' ? 1 : 0;
                if ($leftPhase !== $rightPhase) {
                    return $leftPhase <=> $rightPhase;
                }
            }
            if ($leftApprovalId !== null && $rightApprovalId !== null && $leftApprovalId !== $rightApprovalId) {
                return $leftApprovalId <=> $rightApprovalId;
            }

            return strcmp((string) $left->event_id, (string) $right->event_id);
        });

        return $history;
    }

    public function objectionNoteForMember(int $campaignId, int $memberId): string
    {
        if (!$this->isCampaignMember($campaignId, $memberId)) {
            throw new RuntimeException('Catatan campaign tidak tersedia untuk akun ini.');
        }

        return self::MEMBER_OBJECTION_NOTE;
    }

    /** @return array<string,mixed> */
    public function approveCampaign(int $campaignId, int $memberId, int $actorId): array
    {
        if ($actorId !== $memberId) {
            throw new RuntimeException('Persetujuan hanya dapat dibuat oleh anggota pemilik akun.');
        }
        $this->assertMemberId($memberId);

        return (new TransactionManager($this->connection))->run(function () use ($campaignId, $memberId): array {
            $campaign = $this->campaignForUpdate($campaignId);
            if ($campaign === null || $campaign->status !== 'open') {
                throw new RuntimeException('Campaign tidak tersedia untuk persetujuan.');
            }
            $cohortMember = $this->first($this->connection->run(
                'SELECT status FROM sk_campaign_members WHERE campaign_id=? AND idAnggota=? LIMIT 1' . $this->forUpdateClause(),
                $campaignId,
                $memberId
            ));
            if ($cohortMember === null) {
                throw new RuntimeException('Akun ini tidak termasuk cohort campaign.');
            }
            if ($cohortMember->status === 'approved') {
                throw new RuntimeException('Persetujuan untuk campaign ini sudah tersimpan.');
            }

            $member = $this->first($this->connection->run(
                'SELECT idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan FROM anggota WHERE idAnggota=? LIMIT 1' . $this->forUpdateClause(),
                $memberId
            ));
            if ($member === null) {
                throw new RuntimeException('Profil anggota tidak tersedia untuk persetujuan.');
            }
            $signature = trim((string) ($member->tandaTangan ?? ''));
            if ($signature === '') {
                throw new RuntimeException('Tanda tangan belum tersedia pada profil anggota.');
            }
            $letterheadSnapshotId = (new SuratKuasaLetterheadSnapshotStore($this->connection))->ensureCurrentSnapshot();

            $approvedAt = new DateTimeImmutable();
            $timestamp = $approvedAt->format('Y-m-d H:i:s');
            $approvalYear = (int) $approvedAt->format('Y');
            $approvalNumber = $this->allocateApprovalNumber($approvalYear, (int) $approvedAt->format('m'));
            $documentSnapshot = [
                'letter_title' => (string) $campaign->letter_title,
                'meeting_name' => (string) $campaign->meeting_name,
                'campaign_year' => (int) $campaign->campaign_year,
                'letter_body_template' => (string) $campaign->letter_body,
                'letter_body' => self::renderLetterBody(
                    (string) $campaign->letter_body,
                    (string) $campaign->meeting_name,
                    (int) $campaign->campaign_year
                ),
                'approval_no' => $approvalNumber,
                'approved_at' => $timestamp,
                'legacy' => false,
            ];
            $memberSnapshot = [
                'idAnggota' => $memberId,
                'nama' => (string) ($member->nama ?? ''),
                'noAnggota' => (string) ($member->noAnggota ?? ''),
                'nomorPekerja' => (string) ($member->nomorPekerja ?? ''),
                'bagian' => (string) ($member->bagian ?? ''),
                'alamat' => (string) ($member->alamat ?? ''),
            ];

            $this->connection->run(
                'INSERT INTO sk_approvals (campaign_id,idAnggota,approval_no,approved_at,actor_id,document_snapshot,member_snapshot,signature_snapshot,letterhead_snapshot_id,is_legacy,created_at) VALUES (?,?,?,?,?,?,?,?,?,0,?)',
                $campaignId,
                $memberId,
                $approvalNumber,
                $timestamp,
                $memberId,
                $this->encode($documentSnapshot),
                $this->encode($memberSnapshot),
                $signature,
                $letterheadSnapshotId,
                $timestamp
            );
            $this->connection->run(
                "UPDATE sk_campaign_members SET status='approved' WHERE campaign_id=? AND idAnggota=?",
                $campaignId,
                $memberId
            );

            return [
                'approval_no' => $approvalNumber,
                'approved_at' => $timestamp,
                'document_snapshot' => $documentSnapshot,
                'member_snapshot' => $memberSnapshot,
            ];
        });
    }

    /** Admin route authorization is handled by the central router before this method is called. */
    public function revokeApproval(int $campaignId, int $approvalId, int $actorId, string $reason): array
    {
        $this->assertAdminAuditActor($actorId);
        if ($campaignId <= 0 || $approvalId <= 0) {
            throw new InvalidArgumentException('Campaign atau persetujuan tidak valid.');
        }

        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw new InvalidArgumentException('Alasan pencabutan wajib diisi dan maksimal 1000 karakter.');
        }

        return (new TransactionManager($this->connection))->run(function () use ($campaignId, $approvalId, $actorId, $reason): array {
            if ($this->campaignForUpdate($campaignId) === null) {
                throw new RuntimeException('Campaign tidak ditemukan.');
            }

            $approval = $this->first($this->connection->run(
                'SELECT id,idAnggota,approval_no,member_snapshot,revoked_at
                 FROM sk_approvals WHERE id=? AND campaign_id=? LIMIT 1' . $this->forUpdateClause(),
                $approvalId,
                $campaignId
            ));
            if ($approval === null) {
                throw new RuntimeException('Persetujuan tidak ditemukan pada campaign ini.');
            }
            if ($approval->revoked_at !== null) {
                throw new RuntimeException('Persetujuan ini sudah dicabut.');
            }

            $revokedAt = $this->nowString();
            $this->connection->run(
                'UPDATE sk_approvals SET revoked_at=?,revoked_by=?,revocation_reason=? WHERE id=? AND revoked_at IS NULL',
                $revokedAt,
                $actorId,
                $reason,
                $approvalId
            );
            $this->connection->run(
                "UPDATE sk_campaign_members SET status='pending' WHERE campaign_id=? AND idAnggota=?",
                $campaignId,
                (int) $approval->idAnggota
            );

            $memberSnapshot = self::decodeSnapshot($approval->member_snapshot ?? null);
            $this->appendAudit($campaignId, $actorId, 'approval_revoked', [
                'approval_id' => ['before' => $approvalId, 'after' => null],
                'approval_no' => ['before' => (string) $approval->approval_no, 'after' => null],
                'member_name' => ['before' => (string) ($memberSnapshot['nama'] ?? ''), 'after' => null],
                'revocation_reason' => ['before' => null, 'after' => $reason],
                'status' => ['before' => 'approved', 'after' => 'pending'],
            ], [], $revokedAt);

            return [
                'approval_id' => $approvalId,
                'approval_no' => (string) $approval->approval_no,
                'revoked_at' => $revokedAt,
                'revoked_by' => $actorId,
                'reason' => $reason,
            ];
        });
    }

    private function snapshotEligibleMembers(int $campaignId, string $at): void
    {
        $this->connection->run(
            "INSERT INTO sk_campaign_members (campaign_id,idAnggota,status,snapshotted_at)
             SELECT ?,a.idAnggota,'pending',?
             FROM anggota a
             WHERE LOWER(TRIM(COALESCE(a.status,'')))='aktif'
               AND COALESCE(TRIM(a.noAnggota),'')<>''
               AND LOWER(TRIM(COALESCE(a.level,''))) NOT IN ('admin','management','manajemen')
               AND EXISTS (SELECT 1 FROM verifikasi v WHERE v.idAnggota=a.idAnggota)",
            $campaignId,
            $at
        );
    }

    private function allocateApprovalNumber(int $year, int $month): string
    {
        if ($this->databaseDriver() === 'sqlite') {
            $this->connection->run(
                'INSERT INTO sk_annual_sequences (approval_year,last_serial,updated_at) VALUES (?,0,?) ON CONFLICT(approval_year) DO NOTHING',
                $year,
                $this->nowString()
            );
        } else {
            $this->connection->run(
                'INSERT INTO sk_annual_sequences (approval_year,last_serial,updated_at) VALUES (?,0,?) ON DUPLICATE KEY UPDATE approval_year=VALUES(approval_year)',
                $year,
                $this->nowString()
            );
        }
        $sequence = $this->first($this->connection->run(
            'SELECT last_serial FROM sk_annual_sequences WHERE approval_year=? LIMIT 1' . $this->forUpdateClause(),
            $year
        ));
        if ($sequence === null) {
            throw new RuntimeException('Urutan nomor surat tidak dapat dikunci.');
        }

        $periodSuffix = sprintf('/%02d/%04d', $month, $year);
        $releasedNumbers = $this->asObjects($this->connection->run(
            'SELECT DISTINCT released.approval_no
             FROM sk_approvals released
             WHERE released.revoked_at IS NOT NULL AND released.approval_no LIKE ?
               AND NOT EXISTS (
                   SELECT 1 FROM sk_approvals active
                   WHERE active.approval_no=released.approval_no AND active.revoked_at IS NULL
               )',
            '%' . $periodSuffix
        ));
        $availableSerials = [];
        foreach ($releasedNumbers as $released) {
            if (preg_match('/^(\d+)\/SK-A\/' . sprintf('%02d', $month) . '\/' . sprintf('%04d', $year) . '$/', (string) $released->approval_no, $matches) === 1) {
                $availableSerials[] = (int) $matches[1];
            }
        }
        if ($availableSerials !== []) {
            return sprintf('%03d/SK-A/%02d/%04d', min($availableSerials), $month, $year);
        }

        $serial = (int) $sequence->last_serial + 1;
        $this->connection->run(
            'UPDATE sk_annual_sequences SET last_serial=?,updated_at=? WHERE approval_year=?',
            $serial,
            $this->nowString(),
            $year
        );

        return sprintf('%03d/SK-A/%02d/%04d', $serial, $month, $year);
    }

    private function appendAudit(int $campaignId, int $actorId, string $eventType, array $changes, array $createdState, ?string $createdAt = null): void
    {
        $payload = $eventType === 'created'
            ? ['after' => $createdState]
            : ['fields' => $changes];
        $this->connection->run(
            'INSERT INTO sk_campaign_audits (campaign_id,actor_id,event_type,changes_payload,created_at) VALUES (?,?,?,?,?)',
            $campaignId,
            $actorId,
            $eventType,
            $this->encode($payload),
            $createdAt ?? $this->nowString()
        );
    }

    private function campaignForUpdate(int $campaignId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT c.*,t.name AS meeting_name FROM sk_campaigns c JOIN sk_meeting_types t ON t.id=c.meeting_type_id WHERE c.id=? LIMIT 1' . $this->forUpdateClause(),
            $campaignId
        ));
    }

    private function databaseDriver(): string
    {
        return method_exists($this->connection, 'getDriver')
            ? strtolower((string) $this->connection->getDriver())
            : 'mysql';
    }

    private function forUpdateClause(): string
    {
        return $this->databaseDriver() === 'sqlite' ? '' : ' FOR UPDATE';
    }

    private function hasCampaignForType(int $meetingTypeId): bool
    {
        return (int) $this->connection->cell('SELECT COUNT(*) FROM sk_campaigns WHERE meeting_type_id=?', $meetingTypeId) > 0;
    }

    private function isCampaignMember(int $campaignId, int $memberId): bool
    {
        return (int) $this->connection->cell(
            'SELECT COUNT(*) FROM sk_campaign_members WHERE campaign_id=? AND idAnggota=?',
            $campaignId,
            $memberId
        ) > 0;
    }

    private function activeMeetingTypeId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            throw new InvalidArgumentException('Jenis rapat tidak valid.');
        }
        $row = $this->first($this->connection->run(
            'SELECT id FROM sk_meeting_types WHERE id=? AND archived_at IS NULL LIMIT 1',
            $id
        ));
        if ($row === null) {
            throw new RuntimeException('Jenis rapat aktif tidak ditemukan.');
        }

        return (int) $id;
    }

    private function validatedCampaignYear(mixed $value): int
    {
        $year = filter_var($value, FILTER_VALIDATE_INT);
        if ($year === false) {
            throw new InvalidArgumentException('Tahun campaign tidak valid.');
        }
        $this->assertCampaignYear((int) $year);

        return (int) $year;
    }

    private function assertCampaignYear(int $year): void
    {
        if ($year < 1000 || $year > 9998) {
            throw new InvalidArgumentException('Tahun campaign harus berada antara 1000 dan 9998.');
        }
    }

    private function normalizeText(string $value, string $label, int $maxLength): string
    {
        $value = trim($value);
        if ($value === '' || mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException("{$label} wajib diisi dan maksimal {$maxLength} karakter.");
        }

        return $value;
    }

    private function normalizeBody(string $value): string
    {
        $value = trim($value);
        if ($value === '' || mb_strlen($value) > 100000) {
            throw new InvalidArgumentException('Isi surat wajib diisi dan maksimal 100000 karakter.');
        }

        return $value;
    }

    private static function renderLetterBody(string $template, string $meetingName, int $campaignYear): string
    {
        return strtr($template, [
            '{{meeting_name}}' => $meetingName,
            '{{campaign_year}}' => (string) $campaignYear,
        ]);
    }

    private function assertAdminAuditActor(int $actorId): void
    {
        if ($actorId < 0) {
            throw new InvalidArgumentException('Identitas aktor tidak valid.');
        }
    }

    private function assertMemberId(int $memberId): void
    {
        if ($memberId <= 0) {
            throw new InvalidArgumentException('Identitas anggota tidak valid.');
        }
    }

    private function nowString(): string
    {
        return (new DateTimeImmutable())->format('Y-m-d H:i:s');
    }

    private function encode(array $value): string
    {
        try {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new RuntimeException('Snapshot Surat Kuasa tidak dapat disimpan.', 0, $exception);
        }
    }

    /** @return array<string,mixed> */
    private static function decodeSnapshot(mixed $snapshot): array
    {
        if (!is_string($snapshot) || trim($snapshot) === '') {
            return [];
        }

        try {
            $decoded = json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function first(array|false $rows): ?object
    {
        $first = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($first) ? $first : (is_array($first) ? (object) $first : null);
    }

    /** @return list<object> */
    private function asObjects(array|false $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        return array_map(static function (mixed $row): object {
            return is_object($row) ? $row : (object) (is_array($row) ? $row : []);
        }, $rows);
    }
}
