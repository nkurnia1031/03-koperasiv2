<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\Pph21TerCalculator;
use app\HRD\Modules\Payroll\Tax\Contracts\TaxBracketProvider;
use PHPUnit\Framework\TestCase;

final class Pph21TerCalculatorTest extends TestCase
{
    public function testPtkpZeroRequiresAndTracesAnApprovedTaxVersion(): void
    {
        $provider = new class implements TaxBracketProvider {
            public bool $versionLookupCalled = false;
            public function effective(string $status, float $gross, string $date): ?object
            {
                return null;
            }
            public function approvedVersionForDate(string $date): ?object
            {
                $this->versionLookupCalled = true;
                return (object) [
                    'tax_rule_version_id' => 7,
                    'source_reference' => 'https://jdih.kemenkeu.go.id/pph21',
                    'source_version' => 'PPH21-R1',
                    'approved_by' => 41,
                    'approved_at' => '2025-12-20 10:00:00',
                    'version_effective_from' => '2026-01-01',
                ];
            }
        };

        $result = (new Pph21TerCalculator($provider))->calculate(10000000, '0', '2026-02-01');

        self::assertSame(0.0, $result['amount']);
        self::assertSame('0', $result['category']);
        self::assertTrue($provider->versionLookupCalled);
        self::assertSame(7, $result['tax_rule_version_id']);
        self::assertSame('PPH21-R1', $result['source_version']);
        self::assertSame('2026-01-01', $result['version_effective_from']);
    }

    public function testPtkpZeroIsBlockedWithoutAnApprovedTaxVersion(): void
    {
        $this->expectException(HrConflictException::class);

        (new Pph21TerCalculator(new class implements TaxBracketProvider {
            public function effective(string $status, float $gross, string $date): ?object { return null; }
            public function approvedVersionForDate(string $date): ?object { return null; }
        }))->calculate(10000000, '0', '2026-02-01');
    }

    /** @dataProvider ptkpStatuses */
    public function testAllPtkpCodesUseDatabaseBracket(string $status): void
    {
        $result = (new Pph21TerCalculator($this->provider()))->calculate(10000000, $status, '2026-09-01');

        self::assertSame($status, $result['category']);
        self::assertSame(2.0, $result['rate']);
        self::assertSame(200000.0, $result['amount']);
        self::assertSame('2026-01-01', $result['effective_from']);
        self::assertSame('2026-12-31', $result['effective_until']);
    }

    /** @return iterable<string,array{string}> */
    public static function ptkpStatuses(): iterable
    {
        foreach (['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'] as $status) {
            yield $status => [$status];
        }
    }

    public function testBracketRangeAndEffectivePeriodArePassedToProvider(): void
    {
        $provider = new class implements TaxBracketProvider {
            /** @var array{status:string,gross:float,date:string}|null */
            public ?array $received = null;
            public function effective(string $status, float $gross, string $date): ?object
            {
                $this->received = ['status' => $status, 'gross' => $gross, 'date' => $date];
                return (object) [
                    'id' => 12,
                    'gross_min' => 5000000,
                    'gross_max' => 12000000,
                    'rate_percent' => 1.25,
                    'effective_from' => '2026-07-01',
                    'effective_until' => null,
                ];
            }
            public function approvedVersionForDate(string $date): ?object { return null; }
        };

        $result = (new Pph21TerCalculator($provider))->calculate(7500000, 'K/2', '2026-08-01');

        self::assertSame(['status' => 'K/2', 'gross' => 7500000.0, 'date' => '2026-08-01'], $provider->received);
        self::assertSame(93750.0, $result['amount']);
        self::assertSame(12, $result['bracket_id']);
        self::assertSame(5000000.0, $result['gross_min']);
        self::assertSame(12000000.0, $result['gross_max']);
        self::assertSame('2026-07-01', $result['effective_from']);
        self::assertNull($result['effective_until']);
    }

    public function testApprovedSourceVersionAndApproverAreReturnedForTrace(): void
    {
        $provider = new class implements TaxBracketProvider {
            public function effective(string $status, float $gross, string $date): ?object
            {
                return (object) [
                    'id' => 14,
                    'tax_rule_version_id' => 8,
                    'gross_min' => 0,
                    'gross_max' => null,
                    'rate_percent' => 2,
                    'effective_from' => '2026-01-01',
                    'effective_until' => null,
                    'version_effective_from' => '2026-01-01',
                    'source_reference' => 'https://example.test/pph21',
                    'source_version' => 'PPH21-R1',
                    'approved_by' => 41,
                    'approved_at' => '2025-12-20 10:00:00',
                ];
            }
            public function approvedVersionForDate(string $date): ?object { return null; }
        };

        $result = (new Pph21TerCalculator($provider))->calculate(5000000, 'TK/0', '2026-02-01');

        self::assertSame(8, $result['tax_rule_version_id']);
        self::assertSame('PPH21-R1', $result['source_version']);
        self::assertSame(41, $result['approved_by']);
        self::assertSame('2025-12-20 10:00:00', $result['approved_at']);
        self::assertSame('2026-01-01', $result['version_effective_from']);
    }

    public function testInvalidPtkpIsRejected(): void
    {
        $this->expectException(HrValidationException::class);

        (new Pph21TerCalculator($this->provider()))->calculate(10000000, 'A');
    }

    public function testMissingPtkpStatusCannotFallBackToNonTaxableStatus(): void
    {
        $this->expectException(HrValidationException::class);

        (new Pph21TerCalculator($this->provider()))->calculate(10000000, '');
    }

    public function testMissingBracketBlocksTaxablePayroll(): void
    {
        $this->expectException(HrConflictException::class);

        (new Pph21TerCalculator(new class implements TaxBracketProvider {
            public function effective(string $status, float $gross, string $date): ?object { return null; }
            public function approvedVersionForDate(string $date): ?object { return null; }
        }))->calculate(10000000, 'K/3');
    }

    private function provider(): TaxBracketProvider
    {
        return new class implements TaxBracketProvider {
            public function effective(string $status, float $gross, string $date): ?object
            {
                return (object) [
                    'id' => 1,
                    'gross_min' => 0,
                    'gross_max' => null,
                    'rate_percent' => 2,
                    'effective_from' => '2026-01-01',
                    'effective_until' => '2026-12-31',
                ];
            }
            public function approvedVersionForDate(string $date): ?object { return null; }
        };
    }
}
