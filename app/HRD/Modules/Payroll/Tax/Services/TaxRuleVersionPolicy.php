<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Tax\Services;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\PtkpStatus;

final class TaxRuleVersionPolicy
{
    public static function assertOfficialSourceReference(string $sourceReference): void
    {
        $reference = trim($sourceReference);
        $parts = parse_url($reference);
        $host = is_array($parts) ? strtolower(rtrim((string) ($parts['host'] ?? ''), '.')) : '';
        if (strlen($reference) > 512
            || filter_var($reference, FILTER_VALIDATE_URL) === false
            || !is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || ($host !== 'go.id' && !str_ends_with($host, '.go.id'))) {
            throw new HrValidationException(
                'Sumber aturan pajak harus memakai tautan HTTPS resmi pemerintah Indonesia (.go.id).',
                ['source_reference' => ['Masukkan tautan HTTPS dari domain .go.id.']]
            );
        }
    }

    public static function assertApprovalMetadata(string $sourceReference, string $sourceVersion): void
    {
        self::assertOfficialSourceReference($sourceReference);
        if (trim($sourceVersion) === '') {
            throw new HrValidationException(
                'Isi identitas versi sumber sebelum menyetujui versi pajak.',
                ['source_version' => ['Isi identitas versi peraturan resmi.']]
            );
        }
    }

    /** @param list<object|array<string,mixed>> $brackets */
    public static function assertComplete(array $brackets, string $effectiveFrom): void
    {
        $byStatus = [];
        foreach ($brackets as $bracket) {
            $row = is_object($bracket) ? get_object_vars($bracket) : $bracket;
            $status = strtoupper(trim((string) ($row['ptkp_status'] ?? '')));
            if (!in_array($status, array_slice(PtkpStatus::CODES, 1), true)) {
                throw new HrValidationException('Versi pajak hanya boleh memuat delapan status PTKP yang dikenai TER.');
            }
            if ((string) ($row['effective_from'] ?? '') !== $effectiveFrom
                || ($row['effective_until'] ?? null) !== null
                || (int) ($row['active'] ?? 0) !== 1
                || ($row['deleted_at'] ?? null) !== null) {
                throw new HrValidationException('Semua bracket aktif harus mengikuti tanggal versi dan belum diarsipkan.');
            }
            $byStatus[$status][] = $row;
        }

        foreach (array_slice(PtkpStatus::CODES, 1) as $status) {
            $rows = $byStatus[$status] ?? [];
            if ($rows === []) {
                throw new HrValidationException('Lengkapi seluruh rentang TER untuk status PTKP ' . $status . '.');
            }
            usort($rows, static fn (array $left, array $right): int => (float) $left['gross_min'] <=> (float) $right['gross_min']);
            $expectedMinimum = 0;
            foreach ($rows as $index => $row) {
                if (self::cents($row['gross_min'] ?? null) !== $expectedMinimum) {
                    throw new HrValidationException('Rentang TER status PTKP ' . $status . ' memiliki celah atau tumpang tindih.');
                }
                $maximum = ($row['gross_max'] ?? null) === null ? null : self::cents($row['gross_max']);
                if ($maximum !== null && $maximum < $expectedMinimum) {
                    throw new HrValidationException('Rentang bruto status PTKP ' . $status . ' tidak valid.');
                }
                if (!is_numeric($row['rate_percent'] ?? null)
                    || (float) $row['rate_percent'] < 0
                    || (float) $row['rate_percent'] > 100) {
                    throw new HrValidationException('Tarif TER status PTKP ' . $status . ' harus berada antara 0 sampai 100 persen.');
                }
                if ($maximum === null) {
                    if ($index !== count($rows) - 1) {
                        throw new HrValidationException('Hanya rentang TER terakhir yang boleh tanpa batas maksimum.');
                    }
                    continue;
                }
                if ($index === count($rows) - 1) {
                    throw new HrValidationException('Rentang TER terakhir status PTKP ' . $status . ' harus mencakup bruto tanpa batas.');
                }
                $expectedMinimum = $maximum + 1;
            }
        }
    }

    private static function cents(mixed $value): int
    {
        if (!is_numeric($value) || (float) $value < 0) {
            throw new HrValidationException('Nominal rentang bruto harus berupa angka nol atau lebih.');
        }

        return (int) round((float) $value * 100);
    }
}
