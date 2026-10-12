<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use DateTimeImmutable;

final class PaidMinutesResolver
{
    public const DAILY_MINUTES = 480;
    public const MONTHLY_MINUTES = 9600;

    public function __construct(
        private readonly object $connection,
        private readonly int $dailyMinutes = self::DAILY_MINUTES,
        private readonly int $monthlyMinutes = self::MONTHLY_MINUTES
    )
    {
    }

    /** @return array{paid_minutes:int,target_minutes:int,sources:array<string,int>,days:list<array<string,mixed>>,source_ids:list<int>} */
    public function resolve(int $employeeId, string $from, string $to, ?string $cutoff = null): array
    {
        $days = [];
        $date = new DateTimeImmutable($from);
        $endDate = $cutoff !== null ? min($to, substr($cutoff, 0, 10)) : $to;
        $end = new DateTimeImmutable($endDate);
        $attendance = $endDate >= $from ? $this->attendanceByDate($employeeId, $from, $endDate) : [];
        $permissions = $endDate >= $from ? $this->permissionByDate($employeeId, $from, $endDate) : [];
        $trips = $endDate >= $from ? $this->approvedTrips($employeeId, $from, $endDate) : [];
        $sourceTotals = ['attendance' => 0, 'permission' => 0, 'national_holiday' => 0, 'business_trip' => 0];
        $sourceIds = [];

        while ($date <= $end) {
            $key = $date->format('Y-m-d');
            $schedule = $this->scheduleForDate($employeeId, $key);
            $scheduledMinutes = (int) $schedule['minutes'];
            $attendanceEntry = $attendance[$key] ?? ['minutes' => 0, 'source_ids' => []];
            $attendanceMinutes = min($scheduledMinutes, (int) $attendanceEntry['minutes']);
            $permissionEntry = $permissions[$key] ?? ['kinds' => [], 'source_ids' => []];
            $holiday = $this->holidayForDate($key, $schedule['location_id'], $scheduledMinutes);
            $holidayMinutes = $holiday['minutes'];
            $permissionMinutes = min($scheduledMinutes, $this->permissionMinutes($permissionEntry['kinds'], $scheduledMinutes, $attendanceMinutes));
            $tripMinutes = $this->tripMinutes($key, $trips, $scheduledMinutes);
            $paidMinutes = min($scheduledMinutes, $attendanceMinutes + $holidayMinutes + $permissionMinutes + $tripMinutes);
            $daySourceIds = array_merge($attendanceEntry['source_ids'], $permissionEntry['source_ids']);
            if ($holiday['source_id'] !== null) {
                $daySourceIds[] = $holiday['source_id'];
            }
            if ($schedule['assignment_id'] !== null) {
                $daySourceIds[] = $schedule['assignment_id'];
            }
            foreach ($trips as $trip) {
                if ((string) $trip->start_date <= $key && (string) $trip->end_date >= $key) {
                    $daySourceIds[] = (int) ($trip->id ?? 0);
                }
            }
            $daySourceIds = array_values(array_unique(array_filter($daySourceIds, static fn (int $id): bool => $id > 0)));
            $sourceIds = array_merge($sourceIds, $daySourceIds);

            $sourceTotals['attendance'] += $attendanceMinutes;
            $sourceTotals['national_holiday'] += $holidayMinutes;
            $sourceTotals['permission'] += $permissionMinutes;
            $sourceTotals['business_trip'] += $tripMinutes;
            $days[] = [
                'date' => $key,
                'scheduled_minutes' => $scheduledMinutes,
                'attendance_minutes' => $attendanceMinutes,
                'national_holiday_minutes' => $holidayMinutes,
                'permission_minutes' => $permissionMinutes,
                'business_trip_minutes' => $tripMinutes,
                'paid_minutes' => $paidMinutes,
                'source_ids' => $daySourceIds,
            ];
            $date = $date->modify('+1 day');
        }

        return [
            'paid_minutes' => min($this->monthlyMinutes, array_sum(array_column($days, 'paid_minutes'))),
            'target_minutes' => $this->monthlyMinutes,
            'sources' => $sourceTotals,
            'days' => $days,
            'source_ids' => array_values(array_unique($sourceIds)),
        ];
    }

    /** @return array<string,array{minutes:int,source_ids:list<int>}> */
    private function attendanceByDate(int $employeeId, string $from, string $to): array
    {
        $rows = $this->connection->run(
            "SELECT a.id attendance_id,a.work_date, COALESCE(a.effective_work_minutes, a.work_minutes, 0) minutes
             FROM hr_attendances a
             LEFT JOIN hr_attendance_reviews v ON v.attendance_id=a.id
             WHERE a.employee_id=? AND a.work_date BETWEEN ? AND ?
               AND COALESCE(v.validity_status, 'accepted')='accepted'",
            $employeeId,
            $from,
            $to
        ) ?: [];
        $result = [];
        foreach ($rows as $row) {
            $date = (string) $row->work_date;
            $result[$date] ??= ['minutes' => 0, 'source_ids' => []];
            $result[$date]['minutes'] = max($result[$date]['minutes'], max(0, (int) $row->minutes));
            $result[$date]['source_ids'][] = (int) ($row->attendance_id ?? 0);
        }
        foreach ($result as &$entry) {
            $entry['source_ids'] = array_values(array_unique(array_filter($entry['source_ids'], static fn (int $id): bool => $id > 0)));
        }
        unset($entry);
        return $result;
    }

    /** @return array<string,array{kinds:list<string>,source_ids:list<int>}> */
    private function permissionByDate(int $employeeId, string $from, string $to): array
    {
        $rows = $this->connection->run(
            "SELECT id, permission_date, kind
             FROM hr_permission_requests
             WHERE employee_id=? AND permission_date BETWEEN ? AND ?
               AND status='approved' AND payroll_status='valid'
             ORDER BY id",
            $employeeId,
            $from,
            $to
        ) ?: [];
        $result = [];
        foreach ($rows as $row) {
            $date = (string) $row->permission_date;
            $result[$date] ??= ['kinds' => [], 'source_ids' => []];
            $result[$date]['kinds'][] = (string) $row->kind;
            $result[$date]['source_ids'][] = (int) ($row->id ?? 0);
        }
        return $result;
    }

    /** @param list<string> $kinds */
    private function permissionMinutes(array $kinds, int $scheduledMinutes, int $attendanceMinutes): int
    {
        if ($scheduledMinutes <= 0 || $kinds === []) return 0;
        foreach ($kinds as $kind) {
            if (in_array($kind, ['sick', 'unpaid'], true)) return $scheduledMinutes;
        }
        // Valid late/early permission covers only the shortage, while actual
        // attendance remains the source of the minutes already worked.
        return max(0, $scheduledMinutes - $attendanceMinutes);
    }

    /** @return list<object> */
    private function approvedTrips(int $employeeId, string $from, string $to): array
    {
        return $this->connection->run(
            "SELECT id, start_date, end_date FROM hr_business_trips
             WHERE employee_id=? AND status IN ('approved','ongoing','awaiting_settlement','completed','settled')
               AND start_date <= ? AND end_date >= ?",
            $employeeId,
            $to,
            $from
        ) ?: [];
    }

    /** @return array{minutes:int,location_id:?int,assignment_id:?int} */
    private function scheduleForDate(int $employeeId, string $date): array
    {
        $weekday = (int) (new DateTimeImmutable($date))->format('N');
        $rows = $this->connection->run(
            'SELECT x.id assignment_id,x.location_id, COALESCE(sd.is_workday, ?) is_workday,
                    COALESCE(sd.start_time, s.start_time) start_time,
                    COALESCE(sd.end_time, s.end_time) end_time,
                    COALESCE(sd.break_minutes, s.break_minutes, 0) break_minutes
             FROM hr_employee_assignments x
             LEFT JOIN hr_work_schedules s ON s.id=x.schedule_id AND s.active=1 AND s.deleted_at IS NULL
             LEFT JOIN hr_schedule_days sd ON sd.schedule_id=s.id AND sd.weekday=?
             WHERE x.employee_id=? AND x.effective_from<=?
               AND (x.effective_until IS NULL OR x.effective_until>=?)
             ORDER BY x.effective_from DESC, x.id DESC LIMIT 1',
            $weekday <= 5 ? 1 : 0,
            $weekday,
            $employeeId,
            $date,
            $date
        ) ?: [];
        $row = $rows[0] ?? null;
        if (!$row) {
            return ['minutes' => $weekday <= 5 ? $this->dailyMinutes : 0, 'location_id' => null, 'assignment_id' => null];
        }
        if ((int) ($row->is_workday ?? 0) !== 1) {
            return ['minutes' => 0, 'location_id' => isset($row->location_id) ? (int) $row->location_id : null, 'assignment_id' => isset($row->assignment_id) ? (int) $row->assignment_id : null];
        }
        $start = strtotime($date . ' ' . ($row->start_time ?? '08:00:00'));
        $end = strtotime($date . ' ' . ($row->end_time ?? '17:00:00'));
        $minutes = max(0, (int) (($end - $start) / 60) - (int) ($row->break_minutes ?? 0));
        return ['minutes' => $minutes > 0 ? $minutes : $this->dailyMinutes, 'location_id' => isset($row->location_id) ? (int) $row->location_id : null, 'assignment_id' => isset($row->assignment_id) ? (int) $row->assignment_id : null];
    }

    /** @return array{minutes:int,source_id:?int} */
    private function holidayForDate(string $date, ?int $locationId, int $scheduledMinutes): array
    {
        if ($scheduledMinutes <= 0) {
            return ['minutes' => 0, 'source_id' => null];
        }
        $rows = $this->connection->run(
            "SELECT id, paid_minutes, day_type FROM hr_holidays
             WHERE holiday_date=? AND active=1 AND deleted_at IS NULL
               AND day_type='national_holiday'
               AND (location_id IS NULL OR location_id=?)
             ORDER BY location_id IS NOT NULL DESC LIMIT 1",
            $date,
            $locationId
        ) ?: [];
        $row = $rows[0] ?? null;
        return $row
            ? ['minutes' => min($scheduledMinutes, max(0, (int) ($row->paid_minutes ?? self::DAILY_MINUTES))), 'source_id' => isset($row->id) ? (int) $row->id : null]
            : ['minutes' => 0, 'source_id' => null];
    }

    /** @param list<object> $trips */
    private function tripMinutes(string $date, array $trips, int $scheduledMinutes): int
    {
        if ($scheduledMinutes <= 0) {
            return 0;
        }
        foreach ($trips as $trip) {
            if ((string) $trip->start_date <= $date && (string) $trip->end_date >= $date) {
                return $scheduledMinutes;
            }
        }
        return 0;
    }
}
