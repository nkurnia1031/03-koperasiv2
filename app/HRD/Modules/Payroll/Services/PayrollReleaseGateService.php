<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Payroll\Contracts\PayrollReleaseGate;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Support\TransactionManager;

final class PayrollReleaseGateService implements PayrollReleaseGate
{
    public const REQUIRED_EVIDENCE = [
        'implementation_review' => 'Review implementasi',
        'ci_unit' => 'GitHub Actions — unit payroll',
        'ci_service_db' => 'GitHub Actions — service/database integration',
        'ci_payroll_uat' => 'GitHub Actions — payroll UAT role-valid',
        'backup_restore' => 'Rehearsal backup/restore',
        'parallel_run' => 'Rekonsiliasi parallel run',
        'pph21_approval' => 'Persetujuan sumber/versi PPh21 HR/Keuangan',
    ];

    private readonly TransactionManager $transactions;

    public function __construct(
        private readonly object $connection,
        private readonly ?PermissionGate $permissions = null,
        ?TransactionManager $transactions = null
    ) {
        $this->transactions = $transactions ?? new TransactionManager($connection);
    }

    /** @return array{status:string,ready:bool,accepted:bool,active:bool,evidence:array<string,array<string,mixed>>,blockers:list<array{evidence_key:string,message:string}>,accepted_by:?int,accepted_at:?string,activated_by:?int,activated_at:?string} */
    public function status(): array
    {
        return $this->readStatus(false);
    }

    public function assertActiveForUpdate(): void
    {
        $this->lockForUpdate();
        $this->assertStatusIsActive($this->readStatus(true));
    }

    /** @return array{status:string,ready:bool,accepted:bool,active:bool,evidence:array<string,array<string,mixed>>,blockers:list<array{evidence_key:string,message:string}>,accepted_by:?int,accepted_at:?string,activated_by:?int,activated_at:?string} */
    private function readStatus(bool $forUpdate): array
    {
        $latestEvidence = [];
        $evidenceLock = $forUpdate ? ' FOR UPDATE' : '';
        foreach ($this->connection->run(
            'SELECT id,evidence_key,evidence_status,reference_url,evidence_version,actor_id,created_at FROM hr_payroll_release_evidence ORDER BY id DESC' . $evidenceLock
        ) ?: [] as $row) {
            $key = (string) ($row->evidence_key ?? '');
            if (isset(self::REQUIRED_EVIDENCE[$key]) && !isset($latestEvidence[$key])) {
                $latestEvidence[$key] = $row;
            }
        }

        $evidence = [];
        $blockers = [];
        $snapshot = [];
        foreach (self::REQUIRED_EVIDENCE as $key => $label) {
            $row = $latestEvidence[$key] ?? null;
            $rowStatus = $row === null ? 'missing' : (string) ($row->evidence_status ?? 'failed');
            $snapshot[$key] = $row === null ? null : (int) ($row->id ?? 0);
            $evidence[$key] = [
                'id' => $row === null ? null : (int) ($row->id ?? 0),
                'label' => $label,
                'status' => $rowStatus,
                'reference' => $row === null ? null : (string) ($row->reference_url ?? ''),
                'version' => $row === null ? null : ($row->evidence_version ?? null),
                'actor_id' => $row === null ? null : (int) ($row->actor_id ?? 0),
                'recorded_at' => $row === null ? null : (string) ($row->created_at ?? ''),
            ];

            if ($row === null) {
                $blockers[] = ['evidence_key' => $key, 'message' => 'Bukti belum dicatat.'];
                continue;
            }
            if ($rowStatus !== 'accepted') {
                $blockers[] = ['evidence_key' => $key, 'message' => 'Bukti terakhir berstatus gagal.'];
                continue;
            }
            if (trim((string) ($row->reference_url ?? '')) === '') {
                $blockers[] = ['evidence_key' => $key, 'message' => 'Referensi bukti belum tersedia.'];
            }
            if ($key === 'pph21_approval' && trim((string) ($row->evidence_version ?? '')) === '') {
                $blockers[] = ['evidence_key' => $key, 'message' => 'Versi sumber PPh21 yang disetujui belum dicatat.'];
            }
        }

        $snapshotJson = $this->encodeSnapshot($snapshot);
        $ready = $blockers === [];
        $acceptance = $this->latestDecision('accepted', $forUpdate);
        $accepted = $ready
            && $acceptance !== null
            && $this->snapshotsMatch($snapshotJson, (string) ($acceptance->evidence_snapshot ?? ''));
        $activation = $this->latestDecision('activated', $forUpdate);
        $active = $accepted
            && $activation !== null
            && (int) ($activation->accepted_decision_id ?? 0) === (int) ($acceptance->id ?? 0)
            && $this->snapshotsMatch($snapshotJson, (string) ($activation->evidence_snapshot ?? ''));
        $status = $active ? 'active' : ($accepted ? 'accepted' : ($ready ? 'ready' : 'blocked'));

        return [
            'status' => $status,
            'ready' => $ready,
            'accepted' => $accepted,
            'active' => $active,
            'evidence' => $evidence,
            'blockers' => $blockers,
            'accepted_by' => $accepted ? (int) ($acceptance->actor_id ?? 0) : null,
            'accepted_at' => $accepted ? (string) ($acceptance->created_at ?? '') : null,
            'activated_by' => $active ? (int) ($activation->actor_id ?? 0) : null,
            'activated_at' => $active ? (string) ($activation->created_at ?? '') : null,
        ];
    }

    public function assertActive(): void
    {
        $this->assertStatusIsActive($this->status());
    }

    /** @return array<string,mixed> */
    public function recordEvidence(
        int $actorId,
        string $evidenceKey,
        string $evidenceStatus,
        string $referenceUrl,
        ?string $evidenceVersion = null
    ): array {
        $this->assertActor($actorId);
        $this->permissionGate()->assertAllowed($actorId, 'hrd.payroll.release.evidence.manage');
        if (!isset(self::REQUIRED_EVIDENCE[$evidenceKey])) {
            throw new HrValidationException('Jenis bukti release payroll tidak dikenal.');
        }
        if (!in_array($evidenceStatus, ['accepted', 'failed'], true)) {
            throw new HrValidationException('Status bukti harus diterima atau gagal.');
        }
        $this->assertSafeReference($referenceUrl);
        $version = trim((string) ($evidenceVersion ?? ''));
        if ($evidenceKey === 'pph21_approval' && $evidenceStatus === 'accepted'
            && ($version === '' || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._:+\/-]{0,159}$/', $version))) {
            throw new HrValidationException('Versi sumber PPh21 yang disetujui wajib dicatat.');
        }
        if ($evidenceKey !== 'pph21_approval' && $version !== '') {
            throw new HrValidationException('Versi sumber hanya diisi untuk persetujuan PPh21.');
        }

        return $this->transactions->run(function () use ($actorId, $evidenceKey, $evidenceStatus, $referenceUrl, $version): array {
            $this->lockForUpdate();
            $this->connection->insert('hr_payroll_release_evidence', [
                'evidence_key' => $evidenceKey,
                'evidence_status' => $evidenceStatus,
                'reference_url' => trim($referenceUrl),
                'evidence_version' => $version === '' ? null : $version,
                'actor_id' => $actorId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            return $this->readStatus(true);
        });
    }

    /** @return array<string,mixed> */
    public function accept(int $actorId): array
    {
        $this->assertActor($actorId);
        $this->permissionGate()->assertAllowed($actorId, 'hrd.payroll.release.accept');

        return $this->transactions->run(function () use ($actorId): array {
            $this->lockForUpdate();
            $status = $this->readStatus(true);
            if (!$status['ready']) {
                throw new HrConflictException('Gate release belum dapat diterima karena masih ada bukti yang kurang atau gagal.');
            }
            $snapshot = $this->snapshotFromStatus($status);
            $this->connection->insert('hr_payroll_release_decisions', [
                'decision_type' => 'accepted',
                'accepted_decision_id' => null,
                'evidence_snapshot' => $snapshot,
                'actor_id' => $actorId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            return $this->readStatus(true);
        });
    }

    /** @return array<string,mixed> */
    public function activate(int $actorId): array
    {
        $this->assertActor($actorId);
        $this->permissionGate()->assertAllowed($actorId, 'hrd.payroll.release.activate');

        return $this->transactions->run(function () use ($actorId): array {
            $this->lockForUpdate();
            $status = $this->readStatus(true);
            $acceptance = $this->latestDecision('accepted', true);
            if (!$status['accepted'] || $acceptance === null) {
                throw new HrConflictException('Aktivasi payroll memerlukan gate yang sudah diterima dengan bukti terkini.');
            }
            $this->connection->insert('hr_payroll_release_decisions', [
                'decision_type' => 'activated',
                'accepted_decision_id' => (int) $acceptance->id,
                'evidence_snapshot' => $this->snapshotFromStatus($status),
                'actor_id' => $actorId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            return $this->readStatus(true);
        });
    }

    private function lockForUpdate(): void
    {
        if (!$this->connection->inTransaction()) {
            throw new \LogicException('Payroll release gate mutations require an active transaction.');
        }
        $rows = $this->connection->run(
            'SELECT id FROM hr_payroll_release_gate_lock WHERE id=1 FOR UPDATE'
        ) ?: [];
        if ($rows === []) {
            throw new HrConflictException('Lock gate kesiapan payroll produksi belum tersedia.');
        }
    }

    /** @param array<string,mixed> $status */
    private function assertStatusIsActive(array $status): void
    {
        if (!$status['active']) {
            throw new HrConflictException('Gate kesiapan payroll produksi belum diaktifkan dengan bukti terkini.');
        }
    }

    private function latestDecision(string $decisionType, bool $forUpdate = false): ?object
    {
        $rows = $this->connection->run(
            'SELECT id,decision_type,accepted_decision_id,evidence_snapshot,actor_id,created_at FROM hr_payroll_release_decisions WHERE decision_type=? ORDER BY id DESC LIMIT 1' . ($forUpdate ? ' FOR UPDATE' : ''),
            $decisionType
        ) ?: [];
        $row = $rows[0] ?? null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }

    /** @param array<string,int|null> $snapshot */
    private function encodeSnapshot(array $snapshot): string
    {
        ksort($snapshot, SORT_STRING);

        return json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function snapshotsMatch(string $expected, string $candidate): bool
    {
        $expectedSnapshot = json_decode($expected, true);
        $candidateSnapshot = json_decode($candidate, true);
        if (!is_array($expectedSnapshot) || !is_array($candidateSnapshot)) {
            return false;
        }
        ksort($expectedSnapshot, SORT_STRING);
        ksort($candidateSnapshot, SORT_STRING);

        return $expectedSnapshot === $candidateSnapshot;
    }

    /** @param array<string,mixed> $status */
    private function snapshotFromStatus(array $status): string
    {
        $snapshot = [];
        foreach (self::REQUIRED_EVIDENCE as $key => $_label) {
            $snapshot[$key] = $status['evidence'][$key]['id'] ?? null;
        }

        return $this->encodeSnapshot($snapshot);
    }

    private function permissionGate(): PermissionGate
    {
        return $this->permissions ?? new RbacPermissionGate($this->connection);
    }

    private function assertActor(int $actorId): void
    {
        if ($actorId < 1) {
            throw new HrAuthorizationException('Aktor release payroll tidak valid.');
        }
    }

    private function assertSafeReference(string $referenceUrl): void
    {
        $referenceUrl = trim($referenceUrl);
        $parts = parse_url($referenceUrl);
        if (strlen($referenceUrl) > 1024
            || filter_var($referenceUrl, FILTER_VALIDATE_URL) === false
            || !is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])) {
            throw new HrValidationException('Referensi bukti harus berupa URL HTTPS tanpa kredensial atau token query.');
        }
    }
}
