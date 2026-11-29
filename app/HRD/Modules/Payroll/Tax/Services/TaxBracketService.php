<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Tax\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\PtkpStatus;
use app\HRD\Modules\Payroll\Tax\Repositories\TaxBracketRepository;
use app\HRD\Support\AuditContext;
use app\HRD\Support\CorrelationId;
use app\HRD\Support\TransactionManager;

final class TaxBracketService
{
    private readonly AuditContext $auditContext;

    public function __construct(
        private readonly object $connection,
        private readonly TaxBracketRepository $repository,
        private readonly TaxRuleVersionService $versions,
        private readonly TransactionManager $transactions,
        ?AuditContext $auditContext = null
    ) {
        $this->auditContext = $auditContext ?? AuditContext::fromServer('hrd');
    }

    /** @return list<object> */
    public function catalog(bool $includeArchived = false, bool $includeNonApprovedVersions = false): array
    {
        return $this->repository->all($includeArchived, $includeNonApprovedVersions);
    }

    public function save(array $input, int $actorId): int
    {
        $id = $this->positiveId($input['id'] ?? null);
        $versionId = $this->positiveId($input['tax_rule_version_id'] ?? null);
        if ($versionId === null) {
            throw new HrValidationException('Pilih draft versi pajak sebelum mengubah bracket.');
        }
        $rawStatus = strtoupper(trim((string) ($input['ptkp_status'] ?? '')));
        if (!PtkpStatus::isValid($rawStatus)) {
            throw new HrValidationException('Status PTKP tidak valid.', ['ptkp_status' => ['Pilih status PTKP selain 0 yang tersedia.']]);
        }
        $status = PtkpStatus::normalize($rawStatus);
        if ($status === PtkpStatus::NONE) {
            throw new HrValidationException('PTKP 0 tidak memiliki acuan pajak.', ['ptkp_status' => ['Gunakan status PTKP selain 0 untuk membuat bracket.']]);
        }

        $grossMin = $this->money($input['gross_min'] ?? null, 'gross_min');
        $grossMax = $this->nullableMoney($input['gross_max'] ?? null, 'gross_max');
        if ($grossMax !== null && (float) $grossMax < (float) $grossMin) {
            throw new HrValidationException('Range bruto tidak valid.', ['gross_max' => ['Batas maksimum harus lebih besar atau sama dengan minimum.']]);
        }
        $rate = $this->rate($input['rate_percent'] ?? null);

        return (int) $this->transactions->run(function () use ($id, $versionId, $status, $grossMin, $grossMax, $rate, $actorId): int {
            $correlationId = CorrelationId::generate();
            $version = $this->versions->assertDraft($versionId, true);
            $from = (string) $version->effective_from;
            $until = null;
            $existing = $id !== null ? $this->repository->find($id) : null;
            if ($id !== null && $existing === null) {
                throw new HrValidationException('Acuan pajak tidak ditemukan.');
            }
            if ($existing !== null && (int) $existing->tax_rule_version_id !== $versionId) {
                throw new HrValidationException('Bracket tidak termasuk dalam draft versi yang dipilih.');
            }
            if ($existing && $existing->deleted_at !== null) {
                throw new HrValidationException('Acuan pajak sudah diarsipkan. Pulihkan terlebih dahulu.');
            }
            if ($this->repository->overlapping($status, $grossMin, $grossMax, $from, $until, $id, $versionId)) {
                throw new HrConflictException('Range bruto dan periode acuan pajak bertumpang tindih.');
            }

            $data = [
                'tax_rule_version_id' => $versionId,
                'ptkp_status' => $status,
                'gross_min' => $grossMin,
                'gross_max' => $grossMax,
                'rate_percent' => $rate,
                'effective_from' => $from,
                'effective_until' => $until,
                'active' => 1,
                'deleted_at' => null,
                'updated_by' => $actorId,
            ];
            if ($existing === null) {
                $data['created_by'] = $actorId;
                $this->connection->insert('hr_payroll_tax_brackets', $data);
                $bracketId = (int) $this->connection->lastInsertId();
                $event = 'hr.payroll.tax_bracket.created';
                $before = null;
            } else {
                $sameVersion = (string) $existing->ptkp_status === $status
                    && $this->decimalValue($existing->gross_min) === $grossMin
                    && $this->decimalNullableValue($existing->gross_max) === $grossMax
                    && $this->decimalRateValue($existing->rate_percent) === $rate
                    && (string) $existing->effective_from === $from
                    && $this->nullableDateValue($existing->effective_until) === $until
                    && (int) $existing->active === 1;
                if ($sameVersion) {
                    return (int) $existing->id;
                }

                $data['created_by'] = $actorId;
                $this->connection->insert('hr_payroll_tax_brackets', $data);
                $bracketId = (int) $this->connection->lastInsertId();
                $before = get_object_vars($existing);
                $event = 'hr.payroll.tax_bracket.versioned';
                $existingFrom = (string) $existing->effective_from;
                $existingUntil = $this->nullableDateValue($existing->effective_until);
                if ($existingFrom < $from && ($existingUntil === null || $existingUntil >= $from)) {
                    $this->connection->update('hr_payroll_tax_brackets', [
                        'effective_until' => $this->dayBefore($from),
                        'updated_by' => $actorId,
                    ], ['id' => $id]);
                } elseif ($existingFrom >= $from && ($existingUntil === null || $existingUntil >= $from)) {
                    $this->connection->update('hr_payroll_tax_brackets', [
                        'active' => 0,
                        'deleted_at' => date('Y-m-d H:i:s'),
                        'updated_by' => $actorId,
                    ], ['id' => $id]);
                }
            }
            $this->audit($actorId, $event, $bracketId, $before, $data, $correlationId);

            return $bracketId;
        });
    }

    public function archive(int $id, int $actorId): void
    {
        $this->transactions->run(function () use ($id, $actorId): void {
            $correlationId = CorrelationId::generate();
            $bracket = $this->repository->find($id);
            if ($bracket === null) {
                throw new HrValidationException('Acuan pajak tidak ditemukan.');
            }
            if ($bracket->deleted_at !== null || (int) $bracket->active !== 1) {
                throw new HrConflictException('Bracket sudah tidak aktif. Muat ulang versi draft.');
            }
            $this->versions->assertDraft((int) $bracket->tax_rule_version_id, true);
            $data = ['active' => 0, 'deleted_at' => date('Y-m-d H:i:s')];
            $this->connection->update('hr_payroll_tax_brackets', $data, ['id' => $id]);
            $this->audit($actorId, 'hr.payroll.tax_bracket.archived', $id, get_object_vars($bracket), $data, $correlationId);
        });
    }

    private function audit(int $actorId, string $event, int $id, ?array $before, array $after, string $correlationId): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'payroll_tax_bracket',
            'aggregate_id' => $id,
            ...$this->auditContext->attributes(),
            'correlation_id' => $correlationId,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function positiveId(mixed $value): ?int
    {
        if ($value === null || $value === '') return null;
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new HrValidationException('Identitas acuan pajak tidak valid.');
        return (int) $id;
    }

    private function money(mixed $value, string $field): string
    {
        $raw = trim((string) $value);
        if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $raw)) {
            throw new HrValidationException('Nominal acuan pajak tidak valid.', [$field => ['Masukkan nominal nol atau lebih.']]);
        }
        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');
        $whole = ltrim($whole, '0');
        return ($whole === '' ? '0' : $whole) . '.' . str_pad($fraction, 2, '0');
    }

    private function nullableMoney(mixed $value, string $field): ?string
    {
        return trim((string) $value) === '' ? null : $this->money($value, $field);
    }

    private function rate(mixed $value): string
    {
        $raw = trim((string) $value);
        if (!preg_match('/^\d{1,3}(?:\.\d{1,4})?$/', $raw) || (float) $raw > 100) {
            throw new HrValidationException('Persentase pajak tidak valid.', ['rate_percent' => ['Masukkan persentase antara 0 sampai 100.']]);
        }
        return number_format((float) $raw, 4, '.', '');
    }

    private function decimalValue(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function decimalNullableValue(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : $this->decimalValue($value);
    }

    private function decimalRateValue(mixed $value): string
    {
        return number_format((float) $value, 4, '.', '');
    }

    private function nullableDateValue(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }

    private function dayBefore(string $date): string
    {
        return date('Y-m-d', strtotime($date . ' -1 day'));
    }
}
