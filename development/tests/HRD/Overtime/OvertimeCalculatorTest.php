<?php

declare(strict_types=1);

namespace Tests\HRD\Overtime;

use app\HRD\Modules\Overtime\Services\OvertimeCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class OvertimeCalculatorTest extends TestCase
{
    public function testRequestedOvertimeIntervalCalculatesMinutesEvenWhenAttendanceEvidenceIsZero(): void
    {
        $calculator = new OvertimeCalculator();

        self::assertSame(
            182,
            $calculator->durationMinutes(
                new DateTimeImmutable('2026-09-21 19:03:00'),
                new DateTimeImmutable('2026-09-21 22:05:00')
            )
        );
        self::assertSame(182, $calculator->calculate(182, 0, 0, 173, 1.5, 1)['minutes']);
    }

    public function testEvidenceIsRoundedAndUsesConfigurableRule(): void
    {
        $result = (new OvertimeCalculator())->calculate(67, 3465000, 500000, 173, 1.5, 15);
        self::assertSame(60, $result['minutes']);
        self::assertSame(22919.08, $result['base_amount']);
        self::assertSame(34378.61, $result['amount']);
    }

    public function testMinimumEvidenceCanProduceZeroEligibleMinutes(): void
    {
        $result = (new OvertimeCalculator())->calculate(20, 5000000, 0, 173, 1.5, 1, 30);
        self::assertSame(0, $result['minutes']);
        self::assertSame(0.0, $result['amount']);
    }
}
