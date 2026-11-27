<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Tax\Contracts\TaxBracketProvider;

final class Pph21TerCalculator
{
    public function __construct(private readonly ?TaxBracketProvider $brackets = null)
    {
    }

    /** @return array{amount:float,category:string,rate:float,bracket_id:?int,tax_rule_version_id:?int,source_reference:?string,source_version:?string,approved_by:?int,approved_at:?string,version_effective_from:?string,gross_min:?float,gross_max:?float,effective_from:?string,effective_until:?string} */
    public function calculate(float $gross, string $ptkpStatus, ?string $asOfDate = null): array
    {
        $status = strtoupper(trim($ptkpStatus));
        if (!PtkpStatus::isValid($status)) {
            throw new HrValidationException('Status PTKP belum valid. Pilih 0 untuk tidak dikenai TER atau kode PTKP yang tersedia.');
        }
        if ($status === PtkpStatus::NONE) {
            if ($this->brackets === null) {
                throw new HrConflictException('Acuan pajak TER belum tersedia.');
            }
            $version = $this->brackets->approvedVersionForDate($asOfDate ?? date('Y-m-d'));
            if ($version === null) {
                throw new HrConflictException('Belum ada versi aturan PPh21 yang disetujui untuk tanggal payroll.');
            }
            $versionId = filter_var($version->tax_rule_version_id ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $approvedBy = filter_var($version->approved_by ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $sourceReference = trim((string) ($version->source_reference ?? ''));
            $sourceVersion = trim((string) ($version->source_version ?? ''));
            $approvedAt = trim((string) ($version->approved_at ?? ''));
            $versionEffectiveFrom = trim((string) ($version->version_effective_from ?? ''));
            if ($versionId === false || $approvedBy === false || $sourceReference === '' || $sourceVersion === '' || $approvedAt === '' || $versionEffectiveFrom === '') {
                throw new HrConflictException('Versi aturan PPh21 yang disetujui belum memiliki metadata yang lengkap.');
            }

            return [
                'amount' => 0.0,
                'category' => PtkpStatus::NONE,
                'rate' => 0.0,
                'bracket_id' => null,
                'tax_rule_version_id' => (int) $versionId,
                'source_reference' => $sourceReference,
                'source_version' => $sourceVersion,
                'approved_by' => (int) $approvedBy,
                'approved_at' => $approvedAt,
                'version_effective_from' => $versionEffectiveFrom,
                'gross_min' => null,
                'gross_max' => null,
                'effective_from' => null,
                'effective_until' => null,
            ];
        }
        if ($this->brackets === null) {
            throw new HrValidationException('Acuan pajak TER belum tersedia.');
        }

        $gross = max(0.0, $gross);
        $bracket = $this->brackets->effective($status, $gross, $asOfDate ?: date('Y-m-d'));
        if ($bracket === null) {
            throw new HrConflictException('Acuan pajak TER untuk PTKP ' . $status . ' dan bruto ' . number_format($gross, 2, ',', '.') . ' belum tersedia. Lengkapi tabel acuan pajak terlebih dahulu.');
        }

        $rate = (float) ($bracket->rate_percent ?? 0);

        return [
            'amount' => round($gross * $rate / 100, 2),
            'category' => $status,
            'rate' => $rate,
            'bracket_id' => (int) ($bracket->id ?? 0),
            'tax_rule_version_id' => isset($bracket->tax_rule_version_id) ? (int) $bracket->tax_rule_version_id : null,
            'source_reference' => isset($bracket->source_reference) ? (string) $bracket->source_reference : null,
            'source_version' => isset($bracket->source_version) ? (string) $bracket->source_version : null,
            'approved_by' => isset($bracket->approved_by) ? (int) $bracket->approved_by : null,
            'approved_at' => isset($bracket->approved_at) ? (string) $bracket->approved_at : null,
            'version_effective_from' => isset($bracket->version_effective_from) ? (string) $bracket->version_effective_from : null,
            'gross_min' => (float) ($bracket->gross_min ?? 0),
            'gross_max' => isset($bracket->gross_max) ? (float) $bracket->gross_max : null,
            'effective_from' => isset($bracket->effective_from) ? (string) $bracket->effective_from : null,
            'effective_until' => isset($bracket->effective_until) ? (string) $bracket->effective_until : null,
        ];
    }
}
