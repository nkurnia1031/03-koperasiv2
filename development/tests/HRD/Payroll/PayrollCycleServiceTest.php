<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\PayrollCycleService;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class PayrollCycleServiceTest extends TestCase
{
    public function testCycleUsesPreviousCalendarMonthAndPaymentDayTwentyFive(): void
    {
        $cycle = (new PayrollCycleService())->recommended(new DateTimeImmutable('2026-08-10'));

        self::assertSame('PAY-2026-07', $cycle['code']);
        self::assertSame('2026-07-01', $cycle['start_date']);
        self::assertSame('2026-07-31', $cycle['end_date']);
        self::assertSame('2026-07-31', $cycle['attendance_cutoff']);
        self::assertSame('2026-08-25', $cycle['payment_date']);
        self::assertFalse($cycle['payment_is_weekend']);
    }

    public function testPaymentDateRemainsTwentyFiveOnWeekend(): void
    {
        $cycle = (new PayrollCycleService())->recommended(new DateTimeImmutable('2026-07-10'));

        self::assertSame('2026-06-01', $cycle['start_date']);
        self::assertSame('2026-07-25', $cycle['payment_date']);
        self::assertTrue($cycle['payment_is_weekend']);
    }
}
