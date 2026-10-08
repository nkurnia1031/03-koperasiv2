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

    /** @return array{amount:float,category:string,rate:float,bracket_id:?int,gross_min:?float,gross_max:?float,effective_from:?string,effective_until:?string} */
    public function calculate(float $gross, string $ptkpStatus, ?string $asOfDate = null): array
    {
        $status = strtoupper(trim($ptkpStatus));
        if ($status === '') {
            $status = PtkpStatus::NONE;
        }
        if (!PtkpStatus::isValid($status)) {
            throw new HrValidationException('Status PTKP tidak valid. Pilih 0 atau kode PTKP yang tersedia.');
        }
        if ($status === PtkpStatus::NONE) {
            return ['amount' => 0.0, 'category' => PtkpStatus::NONE, 'rate' => 0.0, 'bracket_id' => null, 'gross_min' => null, 'gross_max' => null, 'effective_from' => null, 'effective_until' => null];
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
            'gross_min' => (float) ($bracket->gross_min ?? 0),
            'gross_max' => isset($bracket->gross_max) ? (float) $bracket->gross_max : null,
            'effective_from' => isset($bracket->effective_from) ? (string) $bracket->effective_from : null,
            'effective_until' => isset($bracket->effective_until) ? (string) $bracket->effective_until : null,
        ];
    }
}
