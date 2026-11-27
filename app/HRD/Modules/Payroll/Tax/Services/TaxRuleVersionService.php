<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Tax\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Support\AuditContext;
use app\HRD\Support\CorrelationId;
use app\HRD\Support\TransactionManager;
use Throwable;

final class TaxRuleVersionService
{
    private readonly AuditContext $auditContext;

    public function __construct(
        private readonly object $connection,
        private readonly TransactionManager $transactions,
        ?AuditContext $auditContext = null
    ) {
        $this->auditContext = $auditContext ?? AuditContext::fromServer('hrd');
    }

    /** @return list<object> */
    public function catalog(): array
    {
        return $this->connection->run(
            'SELECT v.id, v.source_reference, v.source_version, v.effective_from, v.status,
                    v.approved_by, v.approved_at, v.created_by, v.updated_by, v.created_at, v.updated_at,
                    COUNT(CASE WHEN b.active=1 AND b.deleted_at IS NULL THEN 1 END) AS bracket_count
             FROM hr_payroll_tax_rule_versions v
             LEFT JOIN hr_payroll_tax_brackets b ON b.tax_rule_version_id=v.id
             GROUP BY v.id
             ORDER BY v.effective_from DESC, v.id DESC'
        ) ?: [];
    }

    public function saveDraft(array $input, int $actorId): int
    {
        $id = $this->positiveId($input['id'] ?? null);
        $sourceReference = $this->sourceReference($input['source_reference'] ?? null);
        $sourceVersion = $this->sourceVersion($input['source_version'] ?? null);
        $effectiveFrom = $this->date($input['effective_from'] ?? null);

        if ($id === null) {
            return $this->createFromLatestApproved($sourceReference, $sourceVersion, $effectiveFrom, $actorId);
        }

        return (int) $this->transactions->run(function () use ($id, $sourceReference, $sourceVersion, $effectiveFrom, $actorId): int {
            $version = $this->find($id, true);
            if ($version === null) {
                throw new HrValidationException('Versi aturan pajak tidak ditemukan.');
            }
            if ((string) $version->status !== 'draft') {
                throw new HrConflictException('Versi aturan yang disetujui tidak dapat diubah. Buat versi baru untuk perubahan berikutnya.');
            }
            $this->assertDateAvailable($effectiveFrom, $id);

            $before = get_object_vars($version);
            $this->connection->update('hr_payroll_tax_rule_versions', [
                'source_reference' => $sourceReference,
                'source_version' => $sourceVersion,
                'effective_from' => $effectiveFrom,
                'draft_effective_date' => $effectiveFrom,
                'updated_by' => $actorId,
            ], ['id' => $id]);
            $this->connection->run(
                'UPDATE hr_payroll_tax_brackets
                 SET effective_from=?, effective_until=NULL, updated_by=?
                 WHERE tax_rule_version_id=?',
                $effectiveFrom,
                $actorId,
                $id
            );
            $correlationId = CorrelationId::generate();
            $this->audit($actorId, 'hr.payroll.tax_rule_version.updated', $id, $before, [
                'source_reference' => $sourceReference,
                'source_version' => $sourceVersion,
                'effective_from' => $effectiveFrom,
            ], $correlationId);

            return $id;
        });
    }

    public function approve(int $id, int $actorId): void
    {
        try {
            $this->transactions->run(function () use ($id, $actorId): void {
                $version = $this->find($id, true);
                if ($version === null) {
                    throw new HrValidationException('Versi aturan pajak tidak ditemukan.');
                }
                if ((string) $version->status !== 'draft') {
                    throw new HrConflictException('Hanya versi draft yang dapat disetujui.');
                }
                TaxRuleVersionPolicy::assertApprovalMetadata(
                    (string) ($version->source_reference ?? ''),
                    (string) ($version->source_version ?? '')
                );
                $effectiveFrom = (string) $version->effective_from;
                $brackets = $this->connection->run(
                    'SELECT ptkp_status, gross_min, gross_max, effective_from, effective_until,
                            active, deleted_at, rate_percent
                     FROM hr_payroll_tax_brackets
                     WHERE tax_rule_version_id=? AND active=1 AND deleted_at IS NULL
                     ORDER BY ptkp_status, gross_min, id',
                    $id
                ) ?: [];
                TaxRuleVersionPolicy::assertComplete($brackets, $effectiveFrom);

                $before = get_object_vars($version);
                $approvedAt = date('Y-m-d H:i:s');
                $correlationId = CorrelationId::generate();
                $currentVersion = $this->approvedOnDate($effectiveFrom);
                if ($currentVersion !== null) {
                    $supersededBefore = get_object_vars($currentVersion);
                    $this->connection->update('hr_payroll_tax_rule_versions', [
                        'status' => 'superseded',
                        'approved_effective_date' => null,
                        'superseded_by_version_id' => $id,
                        'superseded_at' => $approvedAt,
                        'updated_by' => $actorId,
                    ], ['id' => (int) $currentVersion->id]);
                    $this->audit($actorId, 'hr.payroll.tax_rule_version.superseded', (int) $currentVersion->id, $supersededBefore, [
                        'status' => 'superseded',
                        'superseded_by_version_id' => $id,
                        'superseded_at' => $approvedAt,
                    ], $correlationId);
                }
                $this->connection->update('hr_payroll_tax_rule_versions', [
                    'status' => 'approved',
                    'draft_effective_date' => null,
                    'approved_effective_date' => $effectiveFrom,
                    'approved_by' => $actorId,
                    'approved_at' => $approvedAt,
                    'updated_by' => $actorId,
                ], ['id' => $id]);
                $this->audit($actorId, 'hr.payroll.tax_rule_version.approved', $id, $before, [
                    'status' => 'approved',
                    'effective_from' => $effectiveFrom,
                    'approved_by' => $actorId,
                    'approved_at' => $approvedAt,
                    'bracket_count' => count($brackets),
                ], $correlationId);
            });
        } catch (Throwable $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw new HrConflictException('Sudah ada versi aturan pajak yang disetujui pada tanggal tersebut.');
            }
            throw $exception;
        }
    }

    public function assertDraft(int $id, bool $forUpdate = false): object
    {
        $version = $this->find($id, $forUpdate);
        if ($version === null) {
            throw new HrValidationException('Versi aturan pajak tidak ditemukan.');
        }
        if ((string) $version->status !== 'draft') {
            throw new HrConflictException('Bracket hanya dapat diubah saat versi masih berstatus draft.');
        }

        return $version;
    }

    private function createFromLatestApproved(string $sourceReference, string $sourceVersion, string $effectiveFrom, int $actorId): int
    {
        $source = $this->approvedForDate($effectiveFrom);
        if ($source === null) {
            throw new HrConflictException('Tidak ada versi pajak disetujui yang berlaku pada tanggal tersebut untuk disalin.');
        }
        $sourceBrackets = $this->connection->run(
            'SELECT ptkp_status, gross_min, gross_max, rate_percent
             FROM hr_payroll_tax_brackets
             WHERE tax_rule_version_id=? AND active=1 AND deleted_at IS NULL
             ORDER BY ptkp_status, gross_min, id',
            (int) $source->id
        ) ?: [];
        if ($sourceBrackets === []) {
            throw new HrConflictException('Versi pajak terakhir tidak memiliki bracket aktif untuk disalin.');
        }

        return (int) $this->transactions->run(function () use ($source, $sourceBrackets, $sourceReference, $sourceVersion, $effectiveFrom, $actorId): int {
            $this->assertDateAvailable($effectiveFrom);
            $this->connection->insert('hr_payroll_tax_rule_versions', [
                'source_reference' => $sourceReference,
                'source_version' => $sourceVersion,
                'effective_from' => $effectiveFrom,
                'draft_effective_date' => $effectiveFrom,
                'status' => 'draft',
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
            $id = (int) $this->connection->lastInsertId();
            foreach ($sourceBrackets as $bracket) {
                $row = is_object($bracket) ? get_object_vars($bracket) : $bracket;
                $this->connection->insert('hr_payroll_tax_brackets', [
                    'tax_rule_version_id' => $id,
                    'ptkp_status' => (string) $row['ptkp_status'],
                    'gross_min' => $row['gross_min'],
                    'gross_max' => $row['gross_max'],
                    'rate_percent' => $row['rate_percent'],
                    'effective_from' => $effectiveFrom,
                    'effective_until' => null,
                    'active' => 1,
                    'deleted_at' => null,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);
            }
            $correlationId = CorrelationId::generate();
            $this->audit($actorId, 'hr.payroll.tax_rule_version.created', $id, null, [
                'source_reference' => $sourceReference,
                'source_version' => $sourceVersion,
                'effective_from' => $effectiveFrom,
                'cloned_from_version_id' => (int) $source->id,
                'cloned_bracket_count' => count($sourceBrackets),
            ], $correlationId);

            return $id;
        });
    }

    private function find(int $id, bool $forUpdate = false): ?object
    {
        $rows = $this->connection->run(
            'SELECT * FROM hr_payroll_tax_rule_versions WHERE id=? LIMIT 1' . ($forUpdate ? ' FOR UPDATE' : ''),
            $id
        );
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }

    private function approvedForDate(string $date): ?object
    {
        $rows = $this->connection->run(
            "SELECT * FROM hr_payroll_tax_rule_versions
             WHERE status='approved' AND approved_effective_date<=?
             ORDER BY approved_effective_date DESC, id DESC LIMIT 1",
            $date
        );
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }

    private function approvedOnDate(string $date): ?object
    {
        $rows = $this->connection->run(
            "SELECT * FROM hr_payroll_tax_rule_versions
             WHERE status='approved' AND approved_effective_date=?
             ORDER BY id DESC LIMIT 1 FOR UPDATE",
            $date
        );
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }

    private function assertDateAvailable(string $date, ?int $excludeId = null): void
    {
        $sql = "SELECT id FROM hr_payroll_tax_rule_versions WHERE effective_from=? AND status='draft'";
        $params = [$date];
        if ($excludeId !== null) {
            $sql .= ' AND id<>?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        if (($this->connection->run($sql, ...$params) ?: []) !== []) {
            throw new HrConflictException('Tanggal berlaku sudah dipakai versi pajak lain.');
        }
    }

    private function audit(int $actorId, string $event, int $versionId, ?array $before, array $after, string $correlationId): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'payroll_tax_rule_version',
            'aggregate_id' => $versionId,
            ...$this->auditContext->attributes(),
            'correlation_id' => $correlationId,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function sourceReference(mixed $value): string
    {
        $reference = trim((string) $value);
        if ($reference === '') {
            return '';
        }
        TaxRuleVersionPolicy::assertOfficialSourceReference($reference);

        return $reference;
    }

    private function sourceVersion(mixed $value): string
    {
        $version = trim((string) $value);
        if ($version !== '' && (strlen($version) > 160 || preg_match('/[\x00-\x1F]/', $version))) {
            throw new HrValidationException(
                'Identitas versi sumber terlalu panjang atau berisi karakter yang tidak valid.',
                ['source_version' => ['Gunakan paling banyak 160 karakter tanpa karakter kontrol.']]
            );
        }

        return $version;
    }

    private function date(mixed $value): string
    {
        $date = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new HrValidationException('Tanggal berlaku pajak tidak valid.', ['effective_from' => ['Gunakan format YYYY-MM-DD.']]);
        }

        return $date;
    }

    private function positiveId(mixed $value): ?int
    {
        if ($value === null || $value === '') return null;
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new HrValidationException('Identitas versi pajak tidak valid.');

        return (int) $id;
    }

    private function isUniqueConstraintViolation(Throwable $exception): bool
    {
        return (string) $exception->getCode() === '23000'
            || str_contains(strtolower($exception->getMessage()), 'duplicate');
    }
}
