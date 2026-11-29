<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Tax\Repositories\TaxBracketRepository;
use PHPUnit\Framework\TestCase;

final class TaxBracketRepositoryTest extends TestCase
{
    public function testDefaultCatalogHidesDraftRatesFromPayrollSetupViews(): void
    {
        $connection = new class {
            public string $sql = '';
            public function run(string $sql, mixed ...$params): array
            {
                $this->sql = $sql;
                return [];
            }
        };

        (new TaxBracketRepository($connection))->all();

        self::assertStringContainsString("v.status='approved'", $connection->sql);
    }

    public function testEffectiveLookupUsesApprovedVersionEffectiveOnPayrollDate(): void
    {
        $connection = new class {
            public string $sql = '';
            public array $params = [];

            public function run(string $sql, mixed ...$params): array
            {
                $this->sql = $sql;
                $this->params = $params;

                return [(object) [
                    'id' => 3,
                    'tax_rule_version_id' => 12,
                    'ptkp_status' => 'TK/0',
                    'gross_min' => '0.00',
                    'gross_max' => null,
                    'rate_percent' => '2.0000',
                    'effective_from' => '2026-07-01',
                    'effective_until' => null,
                    'version_effective_from' => '2026-07-01',
                    'source_reference' => 'https://example.test/rule',
                    'source_version' => 'R2',
                    'approved_by' => 44,
                    'approved_at' => '2026-06-20 08:00:00',
                ]];
            }
        };

        $bracket = (new TaxBracketRepository($connection))->effective('TK/0', 10000000, '2026-08-01');

        self::assertSame(12, (int) $bracket->tax_rule_version_id);
        self::assertSame('R2', $bracket->source_version);
        self::assertSame(44, (int) $bracket->approved_by);
        self::assertStringContainsString("v2.status='approved'", $connection->sql);
        self::assertStringContainsString('v2.approved_effective_date<=?', $connection->sql);
        self::assertStringContainsString('ORDER BY v2.approved_effective_date DESC', $connection->sql);
        self::assertSame(['2026-08-01', 'TK/0', '2026-08-01', '2026-08-01', 10000000.0, 10000000.0], $connection->params);
    }

    public function testNoApprovedEffectiveRuleReturnsNull(): void
    {
        $connection = new class {
            public function run(string $sql, mixed ...$params): array { return []; }
        };

        self::assertNull((new TaxBracketRepository($connection))->effective('K/3', 10000000, '2026-06-01'));
    }

    public function testApprovedVersionLookupSupportsExplicitNonTaxableStatus(): void
    {
        $connection = new class {
            public string $sql = '';
            public array $params = [];

            public function run(string $sql, mixed ...$params): array
            {
                $this->sql = $sql;
                $this->params = $params;

                return [(object) [
                    'tax_rule_version_id' => 5,
                    'source_reference' => 'https://jdih.kemenkeu.go.id/pph21',
                    'source_version' => 'PPH21-R1',
                    'approved_by' => 42,
                    'approved_at' => '2026-01-01 08:00:00',
                    'version_effective_from' => '2026-01-01',
                ]];
            }
        };

        $version = (new TaxBracketRepository($connection))->approvedVersionForDate('2026-02-01');

        self::assertSame(5, (int) $version->tax_rule_version_id);
        self::assertStringContainsString("status='approved'", $connection->sql);
        self::assertStringContainsString('approved_effective_date<=?', $connection->sql);
        self::assertSame(['2026-02-01'], $connection->params);
    }
}
