<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\ApprovedOvertimeHoursPreviousMonthProvider;
use app\HRD\Modules\Payroll\Services\PayrollQuantitySourceContext;
use app\HRD\Modules\Payroll\Services\ValidatedAttendanceDaysProvider;
use PHPUnit\Framework\TestCase;

final class PayrollQuantityProvidersTest extends TestCase
{
    public function testAttendanceProviderTreatsCheckoutAsAutoValidUnlessInvalidatedAndExcludesNonWorkDates(): void
    {
        $connection = new PayrollQuantityProviderFakeConnection([
            (object) ['attendance_id' => 41, 'work_date' => '2026-09-01', 'work_minutes' => 120, 'reviewed_at' => '2026-09-02 10:00:00'],
            (object) ['attendance_id' => 42, 'work_date' => '2026-09-01', 'work_minutes' => 240, 'reviewed_at' => '2026-09-02 11:00:00'],
            (object) ['attendance_id' => 43, 'work_date' => '2026-09-03', 'work_minutes' => 0, 'reviewed_at' => null],
        ]);
        $result = (new ValidatedAttendanceDaysProvider($connection))->resolve(new PayrollQuantitySourceContext(
            employeeId: 21,
            periodStart: '2026-09-01',
            periodEnd: '2026-09-30',
            cutoff: '2026-09-20'
        ))->toArray();

        self::assertSame('valid', $result['status']);
        self::assertSame('day', $result['unit']);
        self::assertSame(1.0, $result['quantity']);
        self::assertSame([41, 42], $result['source_ids']);
        self::assertSame('2026-09-20 23:59:59', $result['cutoff']);
        self::assertSame('2026-09-20', $result['source_period']['end']);
        self::assertStringContainsString('LEFT JOIN hr_attendance_reviews r ON r.attendance_id=a.id', $connection->sql);
        self::assertStringContainsString("COALESCE(r.validity_status,'accepted')='accepted'", $connection->sql);
        self::assertStringContainsString('hr_business_trips', $connection->sql);
        self::assertStringContainsString('hr_leave_days', $connection->sql);
        self::assertStringContainsString('hr_holidays', $connection->sql);
        self::assertSame([21, '2026-09-01', '2026-09-20'], $connection->params);
    }

    public function testOvertimeProviderUsesApprovedHoursFromPreviousCalendarMonth(): void
    {
        $connection = new PayrollQuantityProviderFakeConnection([
            (object) ['id' => 71, 'eligible_minutes' => 90, 'approved_at' => '2026-08-28 16:30:00'],
            (object) ['id' => 72, 'eligible_minutes' => 45, 'approved_at' => '2026-08-30 17:15:00'],
        ]);
        $result = (new ApprovedOvertimeHoursPreviousMonthProvider($connection))->resolve(new PayrollQuantitySourceContext(
            employeeId: 21,
            periodStart: '2026-09-01',
            periodEnd: '2026-09-30',
            cutoff: '2026-09-30'
        ))->toArray();

        self::assertSame(2.25, $result['quantity']);
        self::assertSame('hour', $result['unit']);
        self::assertSame(['start' => '2026-08-01', 'end' => '2026-08-31'], $result['source_period']);
        self::assertSame([71, 72], $result['source_ids']);
        self::assertSame('2026-08-30 17:15:00', $result['approved_at']);
        self::assertStringContainsString("r.status='approved'", $connection->sql);
        self::assertStringContainsString('r.approved_at<=?', $connection->sql);
        self::assertSame([21, '2026-08-01', '2026-08-31', '2026-09-30 23:59:59'], $connection->params);
    }
}

final class PayrollQuantityProviderFakeConnection
{
    public string $sql = '';
    public array $params = [];

    public function __construct(private readonly array $rows)
    {
    }

    public function run(string $sql, mixed ...$params): array
    {
        $this->sql = $sql;
        $this->params = $params;
        return $this->rows;
    }
}
