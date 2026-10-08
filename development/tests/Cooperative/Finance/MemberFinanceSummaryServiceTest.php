<?php

declare(strict_types=1);

namespace Tests\Cooperative\Finance;

use app\Cooperative\Finance\MemberFinanceSummaryService;
use PHPUnit\Framework\TestCase;

final class MemberFinanceSummaryServiceTest extends TestCase
{
    public function testSummaryMatchesTheLegacyTotalFormulaAndGroupsPeriods(): void
    {
        $service = new MemberFinanceSummaryService(new FinanceConnection([
            [(object) [
                'idAnggota' => 7,
                'nama' => 'Anggota Demo',
                'simpananPokok' => 500000,
                'saldoAwal' => 1500000,
                'modalPenyertaan' => 250000,
            ]],
            [
                (object) ['thn' => 2025, 'bln' => 12, 'jumlah' => 200000],
                (object) ['thn' => 2026, 'bln' => 1, 'jumlah' => 200000],
            ],
            [(object) ['idShu' => 2, 'tahun' => 2025, 'shu' => 125000]],
        ]));

        $summary = $service->forMember(7);

        self::assertNotNull($summary);
        self::assertSame(2150000, $summary['totals']['totalSim']);
        self::assertSame(1400000, $summary['totals']['totalWajib']);
        self::assertSame([2026 => 200000, 2025 => 200000], $summary['savings']['periods']);
        self::assertSame(2026, $summary['savings']['latestYear']);
        self::assertSame(2025, $summary['latestShu']->tahun);
    }

    public function testUnknownMemberDoesNotExposeAZeroedSummary(): void
    {
        $service = new MemberFinanceSummaryService(new FinanceConnection([[], [], []]));

        self::assertNull($service->forMember(7));
    }
}

final class FinanceConnection
{
    /** @param array<int, array<int, object>> $responses */
    public function __construct(private array $responses)
    {
    }

    public function run(string $query, mixed ...$parameters): array
    {
        return array_shift($this->responses) ?? [];
    }
}
