<?php

declare(strict_types=1);

namespace Tests\HRD\Attendance;

use app\HRD\Modules\Attendance\Services\AttendanceCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AttendanceCalculatorTest extends TestCase
{
    public function testLateMinutesHonorsTolerance(): void
    {
        $calculator = new AttendanceCalculator();
        $start = new DateTimeImmutable('2026-08-10 08:00:00');
        self::assertSame(3, $calculator->lateMinutes(new DateTimeImmutable('2026-08-10 08:13:00'), $start, 10));
        self::assertSame(0, $calculator->lateMinutes(new DateTimeImmutable('2026-08-10 08:10:00'), $start, 10));
    }

    public function testCheckoutCalculatesEffectiveAndOvertimeMinutes(): void
    {
        $calculator = new AttendanceCalculator();
        $result = $calculator->checkout(
            new DateTimeImmutable('2026-08-10 08:00:00'),
            new DateTimeImmutable('2026-08-10 17:15:00'),
            new DateTimeImmutable('2026-08-10 17:00:00'),
            60
        );
        self::assertSame(555, $result['gross']);
        self::assertSame(495, $result['effective']);
        self::assertSame(15, $result['overtime']);
        self::assertSame(0, $result['early']);
    }
}
