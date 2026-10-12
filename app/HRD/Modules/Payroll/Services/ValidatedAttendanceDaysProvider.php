<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use DateTimeImmutable;

final class ValidatedAttendanceDaysProvider implements PayrollQuantitySourceProvider
{
    public function __construct(private readonly object $connection)
    {
    }

    public function code(): string
    {
        return 'validated_attendance_days';
    }

    public function resolve(PayrollQuantitySourceContext $context): PayrollQuantitySourceResult
    {
        $cutoff = $this->cutoffDateTime($context->cutoff);
        $cutoffDate = substr($cutoff, 0, 10);
        $to = min($context->periodEnd, $cutoffDate);
        if ($to < $context->periodStart) {
            $to = $context->periodStart;
            $rows = [];
        } else {
            $rows = $this->connection->run(
                "SELECT a.id attendance_id,a.work_date,COALESCE(a.effective_work_minutes,a.work_minutes,0) work_minutes,r.reviewed_at
                 FROM hr_attendances a
                 JOIN hr_attendance_reviews r ON r.attendance_id=a.id AND r.validity_status='accepted'
                 WHERE a.employee_id=? AND a.work_date BETWEEN ? AND ?
                   AND COALESCE(a.effective_work_minutes,a.work_minutes,0)>0
                   AND (r.reviewed_at IS NULL OR r.reviewed_at<=?)
                   AND NOT EXISTS (
                       SELECT 1 FROM hr_business_trips bt
                       WHERE bt.employee_id=a.employee_id AND bt.status IN ('approved','ongoing','awaiting_settlement','completed','settled')
                         AND bt.start_date<=a.work_date AND bt.end_date>=a.work_date
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM hr_leave_days ld
                       JOIN hr_leave_requests lr ON lr.id=ld.request_id
                       WHERE lr.employee_id=a.employee_id AND lr.status='approved' AND ld.leave_date=a.work_date
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM hr_holidays h
                       WHERE h.holiday_date=a.work_date AND h.active=1 AND h.deleted_at IS NULL
                         AND h.day_type IN ('national_holiday','collective_leave')
                         AND (h.location_id IS NULL OR h.location_id=(
                             SELECT x.location_id FROM hr_employee_assignments x
                             WHERE x.employee_id=a.employee_id AND x.effective_from<=a.work_date
                               AND (x.effective_until IS NULL OR x.effective_until>=a.work_date)
                             ORDER BY x.effective_from DESC,x.id DESC LIMIT 1
                         ))
                   )
                 ORDER BY a.work_date,a.id",
                $context->employeeId,
                $context->periodStart,
                $to,
                $cutoff
            ) ?: [];
        }

        $dates = [];
        $ids = [];
        $sourceRows = [];
        $validatedAt = null;
        foreach ($rows as $row) {
            $date = (string) ($row->work_date ?? '');
            if ($date === '' || (int) ($row->work_minutes ?? 0) <= 0) {
                continue;
            }
            $dates[$date] = true;
            $attendanceId = (int) ($row->attendance_id ?? 0);
            $ids[] = $attendanceId;
            $reviewedAt = (string) ($row->reviewed_at ?? '');
            $sourceRows[] = ['id' => $attendanceId, 'work_date' => $date, 'work_minutes' => (int) $row->work_minutes, 'reviewed_at' => $reviewedAt !== '' ? $reviewedAt : null];
            if ($reviewedAt !== '' && ($validatedAt === null || $reviewedAt > $validatedAt)) {
                $validatedAt = $reviewedAt;
            }
        }

        return PayrollQuantitySourceResult::valid(
            unit: 'day',
            quantity: count($dates),
            sourcePeriod: ['start' => $context->periodStart, 'end' => $to],
            sourceIds: array_values(array_unique($ids)),
            cutoff: $cutoff,
            validatedAt: $validatedAt,
            sourceMetadata: ['rows' => $sourceRows]
        );
    }

    private function cutoffDateTime(string $cutoff): string
    {
        if (strlen(trim($cutoff)) === 10) {
            return $cutoff . ' 23:59:59';
        }
        return (new DateTimeImmutable($cutoff))->format('Y-m-d H:i:s');
    }
}
