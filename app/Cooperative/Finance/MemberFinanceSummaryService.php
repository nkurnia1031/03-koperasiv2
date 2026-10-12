<?php

declare(strict_types=1);

namespace app\Cooperative\Finance;

use app\DB;

/**
 * Read-only summary for one cooperative member.
 *
 * The calculation deliberately mirrors AnggotaNew::WithTotal(). Ledger
 * records remain the source of truth; this service only shapes them for UI.
 */
final class MemberFinanceSummaryService
{
    private object $connection;

    public function __construct(?object $connection = null)
    {
        $this->connection = $connection ?? DB::con();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function forMember(int $memberId, bool $allowZeroId = false): ?array
    {
        if ($memberId < 0 || ($memberId === 0 && !$allowZeroId)) {
            return null;
        }

        $memberRows = $this->connection->run(
            'SELECT idAnggota, nama, namaKartu, noAnggota, nomorPekerja, foto, level, status,
                    simpananPokok, saldoAwal, modalPenyertaan
             FROM anggota WHERE idAnggota = ? LIMIT 1',
            $memberId
        );
        $member = $this->firstRow($memberRows);
        if ($member === null) {
            return null;
        }

        $savings = $this->connection->run(
            'SELECT thn, bln, jumlah FROM simpanan
             WHERE idAnggota = ? ORDER BY thn DESC, bln DESC, idSimpanan DESC',
            $memberId
        );
        $shuRows = $this->connection->run(
            'SELECT idShu, tahun, shu FROM shu
             WHERE idAnggota = ? ORDER BY tahun DESC, idShu DESC',
            $memberId
        );

        $savings = array_values(array_map(static fn ($row): object => (object) $row, $savings ?: []));
        $shu = array_values(array_map(static fn ($row): object => (object) $row, $shuRows ?: []));
        $totalWajib = array_sum(array_map(static fn (object $row): float => (float) ($row->jumlah ?? 0), $savings));

        $simpananPokok = (int) ($member->simpananPokok ?? 0);
        $saldoAwal = (int) ($member->saldoAwal ?? 0);
        $modalPenyertaan = (int) ($member->modalPenyertaan ?? 0);
        $totalSim = $totalWajib + $saldoAwal + $modalPenyertaan;
        if ($saldoAwal > 0) {
            $totalWajib += $saldoAwal - $simpananPokok;
        } else {
            $totalSim += $simpananPokok;
        }

        $periods = [];
        foreach ($savings as $saving) {
            $year = (int) ($saving->thn ?? 0);
            if ($year < 1) {
                continue;
            }
            $periods[$year] = ($periods[$year] ?? 0) + (float) ($saving->jumlah ?? 0);
        }
        krsort($periods, SORT_NUMERIC);
        $periods = array_map(static fn (float|int $amount): int => (int) $amount, $periods);

        return [
            'member' => $member,
            'totals' => [
                'totalSim' => (int) $totalSim,
                'totalWajib' => (int) $totalWajib,
                'simpananPokok' => $simpananPokok,
                'modalPenyertaan' => $modalPenyertaan,
            ],
            'savings' => [
                'periods' => $periods,
                'latestYear' => $periods === [] ? null : (int) array_key_first($periods),
                'transactionCount' => count($savings),
            ],
            'shu' => $shu,
            'latestShu' => $shu[0] ?? null,
        ];
    }

    private function firstRow(mixed $rows): ?object
    {
        if (!is_iterable($rows)) {
            return null;
        }

        foreach ($rows as $row) {
            return (object) $row;
        }

        return null;
    }
}
