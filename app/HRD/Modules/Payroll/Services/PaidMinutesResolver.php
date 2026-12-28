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

    /** @return array{paid_minutes:int,uncapped_paid_minutes:int,target_minutes:int,scheduled_minutes_total:int,sources:array<string,int>,days:list<array<string,mixed>>,source_ids:list<int>} */
    public function resolve(int $employeeId, string $from, string $to, ?string $cutoff = null): array
    {
        $days = [];
        $date = new DateTimeImmutable($from);
        $endDate = $cutoff !== null ? min($to, substr($cutoff, 0, 10)) : $to;
        $end = new DateTimeImmutable($endDate);
        $attendance = $endDate >= $from ? $this->attendanceByDate($employeeId, $from, $endDate) : [];
        $permissions = $endDate >= $from ? $this->permissionByDate($employeeId, $from, $endDate) : [];
        $leaves = $endDate >= $from ? $this->approvedLeaveByDate($employeeId, $from, $endDate) : [];
        $trips = $endDate >= $from ? $this->approvedTrips($employeeId, $from, $endDate) : [];
        $sourceTotals = ['attendance' => 0, 'leave' => 0, 'permission' => 0, 'national_holiday' => 0, 'business_trip' => 0];
        $sourceIds = [];
        $scheduledMinutesTotal = 0;

        while ($date <= $end) {
            $key = $date->format('Y-m-d');
            $schedule = $this->scheduleForDate($employeeId, $key);
            $scheduledMinutes = (int) $schedule['minutes'];
            $scheduledMinutesTotal += $scheduledMinutes;
            $attendanceEntry = $attendance[$key] ?? ['minutes' => 0, 'source_ids' => []];
            $leaveEntry = $leaves[$key] ?? ['minutes' => 0, 'source_ids' => []];
            $permissionEntry = $permissions[$key] ?? ['kinds' => [], 'source_ids' => []];
            $holiday = $this->holidayForDate($key, $schedule['location_id'], $scheduledMinutes);
            $requestedAttendance = min($scheduledMinutes, (int) $attendanceEntry['minutes']);
            $requestedLeave = min($scheduledMinutes, max(0, (int) $leaveEntry['minutes']));
            $requestedPermission = min($scheduledMinutes, $this->permissionMinutes($permissionEntry['kinds'], $scheduledMinutes, $requestedAttendance));
            $requestedHoliday = $holiday['minutes'];
            $requestedTrip = $this->tripMinutes($key, $trips, $scheduledMinutes);

            // Actual work takes precedence. Approved paid sources then cover only
            // the remaining scheduled time, so overlapping records cannot pay a
            // date more than once.
            $remainingMinutes = max(0, $scheduledMinutes);
            $attendanceMinutes = min($remainingMinutes, $requestedAttendance);
            $remainingMinutes -= $attendanceMinutes;
            $leaveMinutes = min($remainingMinutes, $requestedLeave);
            $remainingMinutes -= $leaveMinutes;
            $permissionMinutes = min($remainingMinutes, $requestedPermission);
            $remainingMinutes -= $permissionMinutes;
            $holidayMinutes = min($remainingMinutes, $requestedHoliday);
            $remainingMinutes -= $holidayMinutes;
            $tripMinutes = min($remainingMinutes, $requestedTrip);
            $paidMinutes = $attendanceMinutes + $leaveMinutes + $permissionMinutes + $holidayMinutes + $tripMinutes;
            $daySourceIds = array_merge($attendanceEntry['source_ids'], $permissionEntry['source_ids']);
            if ($leaveMinutes > 0) {
                $daySourceIds = array_merge($daySourceIds, $leaveEntry['source_ids']);
            }
            if ($holidayMinutes > 0 && $holiday['source_id'] !== null) {
                $daySourceIds[] = $holiday['source_id'];
            }
            if ($schedule['assignment_id'] !== null) {
                $daySourceIds[] = $schedule['assignment_id'];
            }
            if ($tripMinutes > 0) {
                foreach ($trips as $trip) {
                    if ((string) $trip->start_date <= $key && (string) $trip->end_date >= $key) {
                        $daySourceIds[] = (int) ($trip->id ?? 0);
                    }
                }
            }
            $daySourceIds = array_values(array_unique(array_filter($daySourceIds, static fn (int $id): bool => $id > 0)));
            $sourceIds = array_merge($sourceIds, $daySourceIds);

            $sourceTotals['attendance'] += $attendanceMinutes;
            $sourceTotals['leave'] += $leaveMinutes;
            $sourceTotals['national_holiday'] += $holidayMinutes;
            $sourceTotals['permission'] += $permissionMinutes;
            $sourceTotals['business_trip'] += $tripMinutes;
            $days[] = [
                'date' => $key,
                'scheduled_minutes' => $scheduledMinutes,
                'schedule_assignment_id' => $schedule['assignment_id'],
                'schedule_id' => $schedule['schedule_id'],
                'attendance_minutes' => $attendanceMinutes,
                'leave_minutes' => $leaveMinutes,
                'national_holiday_minutes' => $holidayMinutes,
                'permission_minutes' => $permissionMinutes,
                'business_trip_minutes' => $tripMinutes,
                'paid_minutes' => $paidMinutes,
                'source_ids' => $daySourceIds,
            ];
            $date = $date->modify('+1 day');
        }

        $capacityDate = $date;
        $capacityEnd = new DateTimeImmutable($to);
        while ($capacityDate <= $capacityEnd) {
            $scheduledMinutesTotal += (int) $this->scheduleForDate($employeeId, $capacityDate->format('Y-m-d'))['minutes'];
            $capacityDate = $capacityDate->modify('+1 day');
        }

        $uncappedPaidMinutes = array_sum(array_column($days, 'paid_minutes'));

        return [
            'paid_minutes' => min($this->monthlyMinutes, $uncappedPaidMinutes),
            'uncapped_paid_minutes' => $uncappedPaidMinutes,
            'target_minutes' => $this->monthlyMinutes,
            'scheduled_minutes_total' => $scheduledMinutesTotal,
            'sources' => $sourceTotals,
            'days' => $days,
            'source_ids' => array_values(array_unique($sourceIds)),
        ];
    }

    /** @return array{assignment_id:int,schedule_id:int,scheduled_minutes:int,location_id:?int}|null */
    public function scheduledWorkForDate(int $employeeId, string $date): ?array
    {
        if ($employeeId < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            return null;
        }

        $schedule = $this->scheduleForDate($employeeId, $date);
        if ($schedule['assignment_id'] === null || $schedule['schedule_id'] === null || $schedule['minutes'] < 1) {
            return null;
        }

        return [
            'assignment_id' => (int) $schedule['assignment_id'],
            'schedule_id' => (int) $schedule['schedule_id'],
            'scheduled_minutes' => (int) $schedule['minutes'],
            'location_id' => $schedule['location_id'],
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
               AND COALESCE(a.effective_work_minutes, a.work_minutes, 0) > 0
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

    /** @return array<string,array{minutes:int,source_ids:list<int>}> */
    private function approvedLeaveByDate(int $employeeId, string $from, string $to): array
    {
        $rows = $this->connection->run(
            "SELECT d.id leave_day_id, r.id leave_request_id, d.leave_date, d.minutes
             FROM hr_leave_days d
             JOIN hr_leave_requests r ON r.id=d.request_id
             JOIN hr_leave_types t ON t.id=r.leave_type_id
             WHERE r.employee_id=? AND d.leave_date BETWEEN ? AND ?
               AND r.status='approved' AND t.active=1 AND t.deleted_at IS NULL AND t.is_paid=1
             ORDER BY d.leave_date, d.id",
            $employeeId,
            $from,
            $to
        ) ?: [];
        $result = [];
        foreach ($rows as $row) {
            $date = (string) $row->leave_date;
            $result[$date] ??= ['minutes' => 0, 'source_ids' => []];
            $result[$date]['minutes'] += max(0, (int) ($row->minutes ?? 0));
            $result[$date]['source_ids'][] = (int) ($row->leave_day_id ?? 0);
            $result[$date]['source_ids'][] = (int) ($row->leave_request_id ?? 0);
        }
        foreach ($result as &$entry) {
            $entry['source_ids'] = array_values(array_unique(array_filter($entry['source_ids'], static fn (int $id): bool => $id > 0)));
        }
        unset($entry);
        return $result;
    }

    /** @param list<string> $kinds */
    private function permissionMinutes(array $kinds, int $scheduledMinutes, int $attendanceMinutes): int
    {
        if ($scheduledMinutes <= 0 || $kinds === []) return 0;
        if (in_array('sick', $kinds, true)) {
            return $scheduledMinutes;
        }
        if (array_intersect($kinds, ['unpaid', 'absent']) !== []) {
            return 0;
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

    /** @return array{minutes:int,location_id:?int,assignment_id:?int,schedule_id:?int} */
    private function scheduleForDate(int $employeeId, string $date): array
    {
        $weekday = (int) (new DateTimeImmutable($date))->format('N');
        $rows = $this->connection->run(
            'SELECT x.id assignment_id,x.location_id,s.id schedule_id, COALESCE(sd.is_workday, ?) is_workday,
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
            return ['minutes' => $weekday <= 5 ? $this->dailyMinutes : 0, 'location_id' => null, 'assignment_id' => null, 'schedule_id' => null];
        }
        if ((int) ($row->is_workday ?? 0) !== 1) {
            return ['minutes' => 0, 'location_id' => isset($row->location_id) ? (int) $row->location_id : null, 'assignment_id' => isset($row->assignment_id) ? (int) $row->assignment_id : null, 'schedule_id' => isset($row->schedule_id) ? (int) $row->schedule_id : null];
        }
        $start = strtotime($date . ' ' . ($row->start_time ?? '08:00:00'));
        $end = strtotime($date . ' ' . ($row->end_time ?? '17:00:00'));
        $minutes = max(0, (int) (($end - $start) / 60) - (int) ($row->break_minutes ?? 0));
        return ['minutes' => $minutes > 0 ? $minutes : $this->dailyMinutes, 'location_id' => isset($row->location_id) ? (int) $row->location_id : null, 'assignment_id' => isset($row->assignment_id) ? (int) $row->assignment_id : null, 'schedule_id' => isset($row->schedule_id) ? (int) $row->schedule_id : null];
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
