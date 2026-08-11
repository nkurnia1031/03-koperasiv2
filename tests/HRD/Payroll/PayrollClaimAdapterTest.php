<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\BusinessTrip\Services\PayrollClaimService;
use PHPUnit\Framework\TestCase;

final class PayrollClaimAdapterTest extends TestCase
{
    public function testVerifiedClaimsAreScopedToPayrollPeriodAndMappedToDto(): void
    {
        $connection = new class {
            public string $sql = '';
            /** @var array<int, mixed> */
            public array $params = [];

            public function run(string $sql, mixed ...$params): array
            {
                $this->sql = $sql;
                $this->params = $params;

                return [(object) [
                    'employee_id' => 7,
                    'trip_id' => 42,
                    'trip_number' => 'TRIP-42',
                    'payable_to_employee' => '125000.00',
                    'verified_at' => '2026-08-12 10:00:00',
                    'status' => 'verified',
                ]];
            }
        };

        $claims = (new PayrollClaimService($connection))->getPendingClaims('2026-08-01', '2026-08-31');

        self::assertCount(1, $claims);
        self::assertSame(7, $claims[0]->employeeId);
        self::assertSame(42, $claims[0]->tripId);
        self::assertSame(125000.0, $claims[0]->payableAmount);
        self::assertSame('TRIP-SETTLEMENT-42', $claims[0]->postingReference);
        self::assertStringContainsString('t.start_date <= ?', $connection->sql);
        self::assertStringContainsString('t.end_date >= ?', $connection->sql);
        self::assertSame(['2026-08-31', '2026-08-01'], $connection->params);
    }
}
