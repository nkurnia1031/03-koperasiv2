<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Tax\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\PtkpStatus;
use app\HRD\Modules\Payroll\Tax\Repositories\TaxBracketRepository;
use app\HRD\Support\TransactionManager;

final class TaxBracketService
{
    public function __construct(
        private readonly object $connection,
        private readonly TaxBracketRepository $repository,
        private readonly TransactionManager $transactions
    ) {
    }

    /** @return list<object> */
    public function catalog(bool $includeArchived = false): array
    {
        return $this->repository->all($includeArchived);
    }

    public function save(array $input, int $actorId): int
    {
        $id = $this->positiveId($input['id'] ?? null);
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
        $from = $this->date($input['effective_from'] ?? null, 'effective_from');
        $until = $this->nullableDate($input['effective_until'] ?? null, 'effective_until');
        if ($until !== null && $until < $from) {
            throw new HrValidationException('Periode acuan pajak tidak valid.', ['effective_until' => ['Tanggal akhir tidak boleh sebelum tanggal mulai.']]);
        }

        return (int) $this->transactions->run(function () use ($id, $status, $grossMin, $grossMax, $rate, $from, $until, $actorId): int {
            $existing = $id !== null ? $this->repository->find($id) : null;
            if ($id !== null && $existing === null) {
                throw new HrValidationException('Acuan pajak tidak ditemukan.');
            }
            if ($existing && $existing->deleted_at !== null) {
                throw new HrValidationException('Acuan pajak sudah diarsipkan. Pulihkan terlebih dahulu.');
            }
            if ($this->repository->overlapping($status, $grossMin, $grossMax, $from, $until, $id)) {
                throw new HrConflictException('Range bruto dan periode acuan pajak bertumpang tindih.');
            }

            $data = [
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
            $this->audit($actorId, $event, $bracketId, $before, $data);

            return $bracketId;
        });
    }

    public function archive(int $id, int $actorId): void
    {
        $bracket = $this->repository->find($id);
        if ($bracket === null) {
            throw new HrValidationException('Acuan pajak tidak ditemukan.');
        }
        $this->transactions->run(function () use ($id, $actorId, $bracket): void {
            $data = ['active' => 0, 'deleted_at' => date('Y-m-d H:i:s')];
            $this->connection->update('hr_payroll_tax_brackets', $data, ['id' => $id]);
            $this->audit($actorId, 'hr.payroll.tax_bracket.archived', $id, get_object_vars($bracket), $data);
        });
    }

    private function audit(int $actorId, string $event, int $id, ?array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'payroll_tax_bracket',
            'aggregate_id' => $id,
            'correlation_id' => null,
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

    private function date(mixed $value, string $field): string
    {
        $date = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new HrValidationException('Tanggal acuan pajak tidak valid.', [$field => ['Gunakan format YYYY-MM-DD.']]);
        }
        return $date;
    }

    private function nullableDate(mixed $value, string $field): ?string
    {
        $date = trim((string) $value);
        return $date === '' ? null : $this->date($date, $field);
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
