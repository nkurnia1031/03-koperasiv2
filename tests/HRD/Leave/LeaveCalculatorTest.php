<?php

declare(strict_types=1);

namespace Tests\HRD\Leave;

use app\HRD\Modules\Leave\Services\LeaveCalculator;
use PHPUnit\Framework\TestCase;

final class LeaveCalculatorTest extends TestCase
{
    public function testWorkingDatesExcludesWeekendAndConfiguredHoliday(): void
    {
        $calculator = new LeaveCalculator();
        $dates = $calculator->workingDates('2026-08-10', '2026-08-16', static fn(string $date): bool => $date !== '2026-08-12' && (int) date('N', strtotime($date)) <= 5);
        self::assertSame(['2026-08-10', '2026-08-11', '2026-08-13', '2026-08-14'], $dates);
    }
}
