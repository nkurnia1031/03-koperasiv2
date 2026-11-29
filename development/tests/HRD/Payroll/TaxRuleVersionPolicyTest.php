<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\PtkpStatus;
use app\HRD\Modules\Payroll\Tax\Services\TaxRuleVersionPolicy;
use PHPUnit\Framework\TestCase;

final class TaxRuleVersionPolicyTest extends TestCase
{
    public function testCompleteMatrixCanBeApproved(): void
    {
        TaxRuleVersionPolicy::assertComplete($this->matrix(), '2026-01-01');
        self::assertTrue(true);
    }

    public function testAllTaxablePtkpStatusesAreRequired(): void
    {
        $matrix = $this->matrix();
        array_pop($matrix);

        $this->expectException(HrValidationException::class);
        TaxRuleVersionPolicy::assertComplete($matrix, '2026-01-01');
    }

    public function testGapsAndOverlapsBlockApproval(): void
    {
        foreach ([
            [
                ['ptkp_status' => 'TK/0', 'gross_min' => '0.00', 'gross_max' => '100.00', 'rate_percent' => '0.0000', 'effective_from' => '2026-01-01', 'effective_until' => null, 'active' => 1, 'deleted_at' => null],
                ['ptkp_status' => 'TK/0', 'gross_min' => '100.02', 'gross_max' => null, 'rate_percent' => '1.0000', 'effective_from' => '2026-01-01', 'effective_until' => null, 'active' => 1, 'deleted_at' => null],
            ],
            [
                ['ptkp_status' => 'TK/0', 'gross_min' => '0.00', 'gross_max' => '100.00', 'rate_percent' => '0.0000', 'effective_from' => '2026-01-01', 'effective_until' => null, 'active' => 1, 'deleted_at' => null],
                ['ptkp_status' => 'TK/0', 'gross_min' => '100.00', 'gross_max' => null, 'rate_percent' => '1.0000', 'effective_from' => '2026-01-01', 'effective_until' => null, 'active' => 1, 'deleted_at' => null],
            ],
        ] as $invalidRows) {
            $matrix = array_values(array_filter($this->matrix(), static fn (array $row): bool => $row['ptkp_status'] !== 'TK/0'));
            array_push($matrix, ...$invalidRows);
            try {
                TaxRuleVersionPolicy::assertComplete($matrix, '2026-01-01');
                self::fail('An incomplete or overlapping matrix must not be approved.');
            } catch (HrValidationException) {
                self::assertTrue(true);
            }
        }
    }

    public function testVersionDateAndSourceMustBeValidForApproval(): void
    {
        TaxRuleVersionPolicy::assertApprovalMetadata('https://jdih.kemenkeu.go.id/dok/pp-58-tahun-2023/overview', 'PP 58/2023');
        TaxRuleVersionPolicy::assertComplete($this->matrix(), '2026-01-01');

        foreach ([
            static fn () => TaxRuleVersionPolicy::assertApprovalMetadata('http://example.test/rule', 'R1'),
            static fn () => TaxRuleVersionPolicy::assertApprovalMetadata('https://example.test/rule', 'R1'),
            static fn () => TaxRuleVersionPolicy::assertApprovalMetadata('', 'R1'),
            static fn () => TaxRuleVersionPolicy::assertApprovalMetadata('https://example.test/rule', ''),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Invalid approval metadata or effective date must be rejected.');
            } catch (HrValidationException) {
                self::assertTrue(true);
            }
        }
    }

    /** @return list<array<string,mixed>> */
    private function matrix(): array
    {
        $rows = [];
        foreach (array_slice(PtkpStatus::CODES, 1) as $status) {
            $rows[] = [
                'ptkp_status' => $status,
                'gross_min' => '0.00',
                'gross_max' => null,
                'rate_percent' => '2.0000',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'active' => 1,
                'deleted_at' => null,
            ];
        }

        return $rows;
    }
}
