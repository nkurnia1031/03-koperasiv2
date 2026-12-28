<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Services\PaidMinutesResolver;
use PHPUnit\Framework\TestCase;

final class PaidMinutesResolverTest extends TestCase
{
    public function testApprovedAnnualLeaveContributesScheduledMinutesAndSourceIds(): void
    {
        $connection = new PaidMinutesResolverFakeConnection([
            'leaves' => [
                (object) ['leave_day_id' => 41, 'leave_request_id' => 12, 'leave_date' => '2026-09-01', 'minutes' => 480],
            ],
            'schedules' => [
                (object) [
                    'assignment_id' => 71,
                    'schedule_id' => 19,
                    'location_id' => 4,
                    'is_workday' => 1,
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'break_minutes' => 60,
                ],
            ],
        ]);

        $result = (new PaidMinutesResolver($connection))->resolve(21, '2026-09-01', '2026-09-01');

        self::assertSame(480, $result['paid_minutes']);
        self::assertSame(480, $result['sources']['leave']);
        self::assertSame(480, $result['days'][0]['leave_minutes']);
        self::assertSame(71, $result['days'][0]['schedule_assignment_id']);
        self::assertSame(19, $result['days'][0]['schedule_id']);
        self::assertContains(41, $result['source_ids']);
        self::assertContains(12, $result['source_ids']);
        self::assertStringContainsString("r.status='approved'", $connection->queries['leaves']['sql']);
        self::assertStringContainsString('t.active=1', $connection->queries['leaves']['sql']);
        self::assertStringContainsString('t.deleted_at IS NULL', $connection->queries['leaves']['sql']);
        self::assertStringContainsString('t.is_paid=1', $connection->queries['leaves']['sql']);
    }

    public function testUnpaidPermissionAddsNoMinutesButKeepsWorkedAttendance(): void
    {
        $connection = new PaidMinutesResolverFakeConnection([
            'attendance' => [
                (object) ['attendance_id' => 7, 'work_date' => '2026-09-01', 'minutes' => 180],
            ],
            'permissions' => [
                (object) ['id' => 33, 'permission_date' => '2026-09-01', 'kind' => 'unpaid'],
            ],
        ]);

        $result = (new PaidMinutesResolver($connection))->resolve(21, '2026-09-01', '2026-09-01');

        self::assertSame(180, $result['paid_minutes']);
        self::assertSame(0, $result['sources']['permission']);
        self::assertSame(180, $result['days'][0]['attendance_minutes']);
        self::assertSame(0, $result['days'][0]['permission_minutes']);
        self::assertContains(33, $result['source_ids']);
    }

    public function testAbsentPermissionAddsNoMinutesButKeepsWorkedAttendance(): void
    {
        $connection = new PaidMinutesResolverFakeConnection([
            'attendance' => [
                (object) ['attendance_id' => 8, 'work_date' => '2026-09-01', 'minutes' => 180],
            ],
            'permissions' => [
                (object) ['id' => 35, 'permission_date' => '2026-09-01', 'kind' => 'absent'],
            ],
        ]);

        $result = (new PaidMinutesResolver($connection))->resolve(21, '2026-09-01', '2026-09-01');

        self::assertSame(180, $result['paid_minutes']);
        self::assertSame(0, $result['sources']['permission']);
        self::assertSame(180, $result['days'][0]['attendance_minutes']);
        self::assertSame(0, $result['days'][0]['permission_minutes']);
        self::assertContains(35, $result['source_ids']);
    }

    public function testSickPermissionCoversTheUnworkedPartOfAScheduledDay(): void
    {
        $connection = new PaidMinutesResolverFakeConnection([
            'attendance' => [
                (object) ['attendance_id' => 7, 'work_date' => '2026-09-01', 'minutes' => 180],
            ],
            'permissions' => [
                (object) ['id' => 34, 'permission_date' => '2026-09-01', 'kind' => 'sick'],
            ],
        ]);

        $result = (new PaidMinutesResolver($connection))->resolve(21, '2026-09-01', '2026-09-01');

        self::assertSame(480, $result['paid_minutes']);
        self::assertSame(300, $result['days'][0]['permission_minutes']);
        self::assertSame(480, $result['sources']['attendance'] + $result['sources']['permission']);
    }

    public function testAllDailySourcesShareTheScheduleCap(): void
    {
        $connection = new PaidMinutesResolverFakeConnection([
            'attendance' => [
                (object) ['attendance_id' => 7, 'work_date' => '2026-09-01', 'minutes' => 180],
            ],
            'leaves' => [
                (object) ['leave_day_id' => 41, 'leave_request_id' => 12, 'leave_date' => '2026-09-01', 'minutes' => 480],
            ],
            'permissions' => [
                (object) ['id' => 34, 'permission_date' => '2026-09-01', 'kind' => 'sick'],
            ],
            'holidays' => [(object) ['id' => 53, 'paid_minutes' => 480, 'day_type' => 'national_holiday']],
            'trips' => [(object) ['id' => 61, 'start_date' => '2026-09-01', 'end_date' => '2026-09-01']],
        ]);

        $result = (new PaidMinutesResolver($connection))->resolve(21, '2026-09-01', '2026-09-01');
        $day = $result['days'][0];
        $sourceMinutes = $day['attendance_minutes'] + $day['leave_minutes']
            + $day['permission_minutes'] + $day['national_holiday_minutes'] + $day['business_trip_minutes'];

        self::assertSame(480, $sourceMinutes);
        self::assertSame($day['scheduled_minutes'], $day['paid_minutes']);
        self::assertLessThanOrEqual($day['scheduled_minutes'], $sourceMinutes);
    }

    public function testCutoffLimitsApprovedLeaveQueryAndResolvedDates(): void
    {
        $connection = new PaidMinutesResolverFakeConnection([
            'leaves' => [
                (object) ['leave_day_id' => 41, 'leave_request_id' => 12, 'leave_date' => '2026-09-02', 'minutes' => 480],
            ],
        ]);

        $result = (new PaidMinutesResolver($connection))->resolve(21, '2026-09-01', '2026-09-03', '2026-09-02 12:00:00');

        self::assertCount(2, $result['days']);
        self::assertSame('2026-09-02', $result['days'][1]['date']);
        self::assertSame([21, '2026-09-01', '2026-09-02'], $connection->queries['leaves']['params']);
        self::assertSame(480, $result['paid_minutes']);
    }

    public function testPendingAndUnpaidLeaveAreExcludedByTheLeaveSourceQuery(): void
    {
        $connection = new PaidMinutesResolverFakeConnection();

        (new PaidMinutesResolver($connection))->resolve(21, '2026-09-01', '2026-09-01');

        $sql = $connection->queries['leaves']['sql'];
        self::assertStringContainsString("r.status='approved'", $sql);
        self::assertStringContainsString('t.active=1', $sql);
        self::assertStringContainsString('t.deleted_at IS NULL', $sql);
        self::assertStringContainsString('t.is_paid=1', $sql);
        self::assertStringContainsString('JOIN hr_leave_requests r', $sql);
        self::assertStringContainsString('JOIN hr_leave_types t', $sql);
    }

    public function testCorrectionScheduleRequiresAnExplicitActiveAssignment(): void
    {
        $connection = new PaidMinutesResolverFakeConnection([
            'schedules' => [
                (object) [
                    'assignment_id' => 71,
                    'schedule_id' => 19,
                    'location_id' => 4,
                    'is_workday' => 1,
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'break_minutes' => 60,
                ],
            ],
        ]);

        $scheduled = (new PaidMinutesResolver($connection))->scheduledWorkForDate(21, '2026-09-01');

        self::assertSame([
            'assignment_id' => 71,
            'schedule_id' => 19,
            'scheduled_minutes' => 480,
            'location_id' => 4,
        ], $scheduled);
        self::assertStringContainsString('s.id schedule_id', $connection->queries['schedules']['sql']);
    }

    public function testWeekdayFallbackIsNotAcceptedAsCorrectionEvidence(): void
    {
        $scheduled = (new PaidMinutesResolver(new PaidMinutesResolverFakeConnection()))
            ->scheduledWorkForDate(21, '2026-09-01');

        self::assertNull($scheduled);
    }

    public function testPeriodScheduleCapacityIncludesDatesAfterAttendanceCutoff(): void
    {
        $connection = new PaidMinutesResolverFakeConnection([
            'schedules' => [
                (object) [
                    'assignment_id' => 71,
                    'schedule_id' => 19,
                    'location_id' => 4,
                    'is_workday' => 1,
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'break_minutes' => 60,
                ],
            ],
        ]);

        $result = (new PaidMinutesResolver($connection))->resolve(
            21,
            '2026-09-01',
            '2026-09-02',
            '2026-09-01 23:59:59'
        );

        self::assertCount(1, $result['days']);
        self::assertSame(960, $result['scheduled_minutes_total']);
        self::assertSame(0, $result['uncapped_paid_minutes']);
    }
}

final class PaidMinutesResolverFakeConnection
{
    /** @var array<string,array{sql:string,params:list<mixed>}> */
    public array $queries = [];

    /** @param array<string,list<object>> $rows */
    public function __construct(private readonly array $rows = [])
    {
    }

    public function run(string $sql, mixed ...$params): array
    {
        $key = match (true) {
            str_contains($sql, 'FROM hr_attendances a') => 'attendance',
            str_contains($sql, 'FROM hr_permission_requests') => 'permissions',
            str_contains($sql, 'FROM hr_leave_days d') => 'leaves',
            str_contains($sql, 'FROM hr_business_trips') => 'trips',
            str_contains($sql, 'FROM hr_employee_assignments x') => 'schedules',
            str_contains($sql, 'FROM hr_holidays') => 'holidays',
            default => 'other',
        };

        $this->queries[$key] = ['sql' => $sql, 'params' => $params];
        return $this->rows[$key] ?? [];
    }
}
