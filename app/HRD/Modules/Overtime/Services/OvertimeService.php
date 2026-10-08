<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Overtime\Repositories\OvertimeRepository;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;
use DateTimeImmutable;

final class OvertimeService
{
    public function __construct(
        private readonly object $connection,
        private readonly OvertimeRepository $repository,
        private readonly TransactionManager $transactions,
        private readonly WorkflowService $workflow,
        private readonly ?OvertimeCalculator $calculator = null,
        private readonly ?RbacPermissionGate $gate = null
    ) {
    }

    public function status(int $actorId): array
    {
        $employee = $this->repository->employee($actorId);
        return ['employee' => $employee, 'requests' => $employee ? $this->repository->requests((int) $employee->id) : [], 'justifications' => $this->repository->justifications()];
    }

    public function submit(int $actorId, array $input): int
    {
        $employee = $this->repository->employee($actorId);
        if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $date = $this->date((string) ($input['work_date'] ?? ''));
        if (!$date) throw new HrValidationException('Tanggal lembur tidak valid.');
        if ($this->repository->overlap((int) $employee->id, $date)) throw new HrConflictException('Pengajuan lembur pada tanggal tersebut sudah ada.');
        // Attendance is an optional reference only. The requested overtime
        // interval remains the source for duration and payroll calculation.
        $attendance = $this->repository->attendance((int) $employee->id, $date);
        $plannedStart = $this->timeToDateTime($date, (string) ($input['planned_start'] ?? ''));
        $plannedEnd = $this->timeToDateTime($date, (string) ($input['planned_end'] ?? ''));
        if (!$plannedStart || !$plannedEnd || $plannedEnd <= $plannedStart) throw new HrValidationException('Jam lembur tidak valid.');

        $codes = $input['justifications'] ?? [];
        $codes = is_array($codes) ? array_values(array_unique(array_filter(array_map(static fn ($value): string => strtolower(trim((string) $value)), $codes)))) : [];
        if ($codes === []) throw new HrValidationException('Pilih minimal satu justifikasi lembur.', ['justifications' => ['Pilih alasan yang sesuai.']]);
        $labels = [];
        foreach ($codes as $code) {
            $justification = $this->repository->justificationByCode($code);
            if (!$justification) throw new HrValidationException('Justifikasi lembur tidak valid.', ['justifications' => ['Muat ulang pilihan justifikasi.']]);
            $labels[] = (string) $justification->label;
        }
        $reason = implode(', ', $labels);
        $rule = $this->repository->rule($date);
        if (!$rule) throw new HrValidationException('Aturan lembur belum tersedia.');
        $calculator = clone ($this->calculator ?? new OvertimeCalculator());
        // When available, attendance is only a reference; the submitted
        // interval is the authoritative duration for this overtime request.
        $requestedMinutes = $calculator->durationMinutes(new DateTimeImmutable($plannedStart), new DateTimeImmutable($plannedEnd));
        $calcResult = $calculator->calculate($requestedMinutes, 0, 0, (float) $rule->divisor, (float) $rule->multiplier, (int) $rule->rounding_minutes, $rule->minimum_minutes === null ? null : (int) $rule->minimum_minutes, $rule->maximum_minutes === null ? null : (int) $rule->maximum_minutes);
        $minutes = $calcResult['minutes'];
        $monthlyLimit = (int) ($rule->maximum_minutes_per_month ?? 3600);
        $monthlyMinutes = $this->repository->monthlyMinutes((int) $employee->id, $date);
        if ($monthlyMinutes + $minutes > $monthlyLimit) throw new HrValidationException(sprintf('Total jam lembur melebihi batas maksimal bulan ini (Batas: %d jam, Saat ini: %d jam, Pengajuan: %d jam).', (int) ($monthlyLimit / 60), (int) ($monthlyMinutes / 60), (int) ($minutes / 60)));

        $requestId = (int) $this->transactions->run(function () use ($employee, $date, $plannedStart, $plannedEnd, $reason, $codes, $input, $attendance, $rule, $requestedMinutes, $minutes): int {
            $this->connection->insert('hr_overtime_requests', [
                'request_number' => 'OT-' . date('YmdHis') . '-' . random_int(100, 999),
                'employee_id' => (int) $employee->id,
                'order_id' => null,
                'work_date' => $date,
                'planned_start' => $plannedStart,
                'planned_end' => $plannedEnd,
                'actual_minutes' => $requestedMinutes,
                'reason' => $reason,
                'justification_codes' => json_encode($codes, JSON_UNESCAPED_UNICODE),
                'project' => trim((string) ($input['project'] ?? '')) ?: null,
                'attendance_id' => $attendance ? (int) $attendance->id : null,
                'status' => 'submitted',
                'submitted_at' => date('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->connection->lastInsertId();
            $this->connection->insert('hr_overtime_calculations', ['overtime_id' => $id, 'rule_snapshot' => json_encode($rule, JSON_UNESCAPED_UNICODE), 'eligible_minutes' => $minutes, 'base_amount' => 0, 'amount' => 0, 'calculated_at' => date('Y-m-d H:i:s'), 'calculation_version' => 'hrd-overtime-v3']);
            return $id;
        });
        try {
            $approval = $this->workflow->submit('overtime', $requestId, $actorId);
            $this->connection->update('hr_overtime_requests', ['approval_request_id' => $approval, 'status' => 'in_approval'], ['id' => $requestId]);
        } catch (\Throwable $exception) {
            $this->connection->update('hr_overtime_requests', ['status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s')], ['id' => $requestId]);
            throw $exception;
        }
        return $requestId;
    }

    public function update(int $actorId, int $requestId, array $input): void
    {
        $employee = $this->repository->employee($actorId);
        if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $request = $this->repository->request($requestId, (int) $employee->id, true);
        if (!$request) throw new HrValidationException('Pengajuan lembur tidak ditemukan.');
        $this->assertEditable($request->status, (int) ($request->approval_request_id ?? 0));
        $date = $this->date((string) ($input['work_date'] ?? ''));
        if (!$date) throw new HrValidationException('Tanggal lembur tidak valid.');
        if ($this->repository->overlapExcept((int) $employee->id, $date, $requestId)) throw new HrConflictException('Pengajuan lembur pada tanggal tersebut sudah ada.');
        $attendance = $this->repository->attendance((int) $employee->id, $date);
        $plannedStart = $this->timeToDateTime($date, (string) ($input['planned_start'] ?? ''));
        $plannedEnd = $this->timeToDateTime($date, (string) ($input['planned_end'] ?? ''));
        if (!$plannedStart || !$plannedEnd || $plannedEnd <= $plannedStart) throw new HrValidationException('Jam lembur tidak valid.');
        [$codes, $reason] = $this->justificationInput($input);
        $rule = $this->repository->rule($date);
        if (!$rule) throw new HrValidationException('Aturan lembur belum tersedia.');
        $calculator = clone ($this->calculator ?? new OvertimeCalculator());
        $requestedMinutes = $calculator->durationMinutes(new DateTimeImmutable($plannedStart), new DateTimeImmutable($plannedEnd));
        $calcResult = $calculator->calculate($requestedMinutes, 0, 0, (float) $rule->divisor, (float) $rule->multiplier, (int) $rule->rounding_minutes, $rule->minimum_minutes === null ? null : (int) $rule->minimum_minutes, $rule->maximum_minutes === null ? null : (int) $rule->maximum_minutes);
        $minutes = $calcResult['minutes'];
        $monthlyLimit = (int) ($rule->maximum_minutes_per_month ?? 3600);
        $monthlyMinutes = $this->repository->monthlyMinutesExcept((int) $employee->id, $date, $requestId);
        if ($monthlyMinutes + $minutes > $monthlyLimit) throw new HrValidationException(sprintf('Total jam lembur melebihi batas maksimal bulan ini (Batas: %d jam, Saat ini: %d jam, Pengajuan: %d jam).', (int) ($monthlyLimit / 60), (int) ($monthlyMinutes / 60), (int) ($minutes / 60)));
        $project = trim((string) ($input['project'] ?? '')) ?: null;
        $this->transactions->run(function () use ($actorId, $request, $requestId, $date, $plannedStart, $plannedEnd, $reason, $codes, $project, $attendance, $rule, $requestedMinutes, $minutes): void {
            $this->connection->update('hr_overtime_requests', ['work_date' => $date, 'planned_start' => $plannedStart, 'planned_end' => $plannedEnd, 'actual_minutes' => $requestedMinutes, 'reason' => $reason, 'justification_codes' => json_encode($codes, JSON_UNESCAPED_UNICODE), 'project' => $project, 'attendance_id' => $attendance ? (int) $attendance->id : null], ['id' => $requestId]);
            $this->connection->update('hr_overtime_calculations', ['rule_snapshot' => json_encode($rule, JSON_UNESCAPED_UNICODE), 'eligible_minutes' => $minutes, 'base_amount' => 0, 'amount' => 0, 'calculated_at' => date('Y-m-d H:i:s'), 'calculation_version' => 'hrd-overtime-v3'], ['overtime_id' => $requestId]);
            $this->connection->insert('hr_audit_logs', ['actor_id' => $actorId, 'event_name' => 'hr.overtime.edited_before_approval', 'aggregate_type' => 'overtime', 'aggregate_id' => $requestId, 'correlation_id' => null, 'before_payload' => json_encode(['work_date' => $request->work_date, 'planned_start' => $request->planned_start, 'planned_end' => $request->planned_end, 'reason' => $request->reason], JSON_UNESCAPED_UNICODE), 'after_payload' => json_encode(['work_date' => $date, 'planned_start' => $plannedStart, 'planned_end' => $plannedEnd, 'reason' => $reason], JSON_UNESCAPED_UNICODE), 'created_at' => date('Y-m-d H:i:s')]);
        });
    }

    public function cancel(int $actorId, int $id): void
    {
        $request = $this->repository->request($id, $actorId, true);
        if (!$request) throw new HrValidationException('Pengajuan lembur tidak ditemukan.');
        if (!in_array($request->status, ['draft', 'submitted', 'in_approval'], true)) throw new HrConflictException('Pengajuan lembur sudah diproses dan tidak dapat dibatalkan.');
        $this->connection->update('hr_overtime_requests', ['status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s')], ['id' => $id]);
    }

    private function assertEditable(string $status, int $approvalRequestId): void
    {
        if (!in_array($status, ['submitted', 'in_approval'], true)) throw new HrConflictException('Pengajuan lembur sudah diproses dan tidak dapat diedit.');
        if ($approvalRequestId > 0 && !empty($this->connection->run('SELECT id FROM hr_approval_decisions WHERE request_id=? LIMIT 1', $approvalRequestId))) throw new HrConflictException('Pengajuan lembur sudah memiliki approval dan tidak dapat diedit.');
    }

    private function justificationInput(array $input): array
    {
        $codes = $input['justifications'] ?? [];
        $codes = is_array($codes) ? array_values(array_unique(array_filter(array_map(static fn ($value): string => strtolower(trim((string) $value)), $codes)))) : [];
        if ($codes === []) throw new HrValidationException('Pilih minimal satu justifikasi lembur.', ['justifications' => ['Pilih alasan yang sesuai.']]);
        $labels = [];
        foreach ($codes as $code) {
            $justification = $this->repository->justificationByCode($code);
            if (!$justification) throw new HrValidationException('Justifikasi lembur tidak valid.', ['justifications' => ['Muat ulang pilihan justifikasi.']]);
            $labels[] = (string) $justification->label;
        }
        return [$codes, implode(', ', $labels)];
    }

    /** @param array<string,mixed>|string $input */
    public function management(int $actorId, array|string $input): array
    {
        $this->gate?->assertAllowed($actorId, 'hrd.overtime.manage');
        $filters = $this->managementFilters($input);
        $records = $this->repository->managementRows($filters);
        $rule = $this->repository->rule($filters['from']);
        return [
            'from' => $filters['from'],
            'to' => $filters['to'],
            'preset' => $filters['preset'],
            'employee_ids' => $filters['employee_ids'],
            'justification_codes' => $filters['justification_codes'],
            'records' => $records,
            'employees' => $this->repository->managementEmployees(),
            'justifications' => $this->repository->justifications(false),
            'maximum_hours' => (int) round((float) ($rule->maximum_minutes_per_month ?? 3600) / 60),
            'recap' => $this->recap($records),
        ];
    }

    public function managementEmployeeSummary(int $actorId, int $employeeId, string $from, string $to): array
    {
        $this->gate?->assertAllowed($actorId, 'hrd.overtime.manage');
        if ($employeeId < 1) throw new HrValidationException('Karyawan tidak valid.');
        $filters = $this->managementFilters(['from' => $from, 'to' => $to]);
        $employee = $this->repository->managementEmployee($employeeId);
        if (!$employee) throw new HrValidationException('Karyawan tidak ditemukan.');
        $summary = $this->repository->managementOvertimeSummary($employeeId, $filters['from'], $filters['to']);
        $values = [
            'total_requests' => (int) ($summary->total_requests ?? 0),
            'approved' => (int) ($summary->approved ?? 0),
            'rejected' => (int) ($summary->rejected ?? 0),
            'pending' => (int) ($summary->pending ?? 0),
            'total_hours' => round((float) ($summary->total_minutes ?? 0) / 60, 2),
            'approved_hours' => round((float) ($summary->approved_minutes ?? 0) / 60, 2),
            'pending_hours' => round((float) ($summary->pending_minutes ?? 0) / 60, 2),
            'rejected_hours' => round((float) ($summary->rejected_minutes ?? 0) / 60, 2),
        ];
        return [
            'employee' => $employee,
            'from' => $filters['from'],
            'to' => $filters['to'],
            'summary' => $values,
            'rows' => $this->repository->managementOvertimeHistory($employeeId, $filters['from'], $filters['to']),
        ];
    }

    /** @param list<object> $records */
    private function recap(array $records): array
    {
        $summary = ['total_requests' => count($records), 'approved' => 0, 'rejected' => 0, 'pending' => 0, 'total_hours' => 0.0, 'approved_hours' => 0.0, 'pending_hours' => 0.0, 'rejected_hours' => 0.0, 'total_amount' => 0.0, 'approved_amount' => 0.0, 'pending_amount' => 0.0, 'rejected_amount' => 0.0];
        $timeline = [];
        $byEmployee = [];
        $byRequest = [];
        foreach ($records as $record) {
            $status = strtolower((string) ($record->status ?? ''));
            $minutes = (float) ($record->eligible_minutes ?? $record->actual_minutes ?? 0);
            $hours = round($minutes / 60, 2);
            $amount = (float) ($record->amount ?? 0);
            $byRequest[] = [
                'id' => (int) ($record->id ?? 0),
                'request_number' => (string) ($record->request_number ?? '-'),
                'employee_id' => (int) ($record->employee_id ?? 0),
                'employee_name' => (string) ($record->employee_name ?? '-'),
                'employee_number' => (string) ($record->employee_number ?? '-'),
                'person_number' => (string) ($record->nomorPekerja ?? $record->employee_number ?? '-'),
                'submitted_at' => (string) ($record->approval_submitted_at ?? $record->submitted_at ?? ''),
                'work_date' => (string) ($record->work_date ?? ''),
                'planned_start' => (string) ($record->planned_start ?? ''),
                'planned_end' => (string) ($record->planned_end ?? ''),
                'minutes' => $minutes,
                'status' => $status,
                'action_label' => (string) ($record->action_label ?? 'selesai'),
                'approver_role_code' => (string) ($record->approver_role_code ?? ''),
                'approval_history' => (string) ($record->approval_history ?? ''),
                'approval_completed_at' => (string) ($record->approval_completed_at ?? $record->approved_at ?? ''),
                'amount' => $amount,
            ];
            $summary['total_hours'] += $hours;
            $summary['total_amount'] += $amount;
            if (in_array($status, ['approved', 'payroll_locked'], true)) {
                $summary['approved']++;
                $summary['approved_hours'] += $hours;
                $summary['approved_amount'] += $amount;
            } elseif ($status === 'rejected') {
                $summary['rejected']++;
                $summary['rejected_hours'] += $hours;
                $summary['rejected_amount'] += $amount;
            } else {
                $summary['pending']++;
                $summary['pending_hours'] += $hours;
                $summary['pending_amount'] += $amount;
            }
            $date = (string) ($record->work_date ?? '');
            if ($date !== '') {
                if (!isset($timeline[$date])) $timeline[$date] = ['date' => $date, 'requests' => 0, 'hours' => 0.0, 'amount' => 0.0];
                $timeline[$date]['requests']++;
                $timeline[$date]['hours'] = round($timeline[$date]['hours'] + $hours, 2);
                $timeline[$date]['amount'] = round($timeline[$date]['amount'] + $amount, 2);
            }
            $employeeId = (int) ($record->employee_id ?? 0);
            if ($employeeId > 0) {
                if (!isset($byEmployee[$employeeId])) $byEmployee[$employeeId] = ['employee_id' => $employeeId, 'employee_name' => (string) ($record->employee_name ?? '-'), 'employee_number' => (string) ($record->employee_number ?? '-'), 'requests' => 0, 'hours' => 0.0, 'approved_hours' => 0.0, 'pending_hours' => 0.0, 'rejected_hours' => 0.0, 'amount' => 0.0, 'approved_amount' => 0.0];
                $byEmployee[$employeeId]['requests']++;
                $byEmployee[$employeeId]['hours'] = round($byEmployee[$employeeId]['hours'] + $hours, 2);
                $byEmployee[$employeeId]['amount'] = round($byEmployee[$employeeId]['amount'] + $amount, 2);
                if (in_array($status, ['approved', 'payroll_locked'], true)) {
                    $byEmployee[$employeeId]['approved_hours'] = round($byEmployee[$employeeId]['approved_hours'] + $hours, 2);
                    $byEmployee[$employeeId]['approved_amount'] = round($byEmployee[$employeeId]['approved_amount'] + $amount, 2);
                } elseif ($status === 'rejected') {
                    $byEmployee[$employeeId]['rejected_hours'] = round($byEmployee[$employeeId]['rejected_hours'] + $hours, 2);
                } else {
                    $byEmployee[$employeeId]['pending_hours'] = round($byEmployee[$employeeId]['pending_hours'] + $hours, 2);
                }
            }
        }
        foreach (['total_hours', 'approved_hours', 'pending_hours', 'rejected_hours', 'total_amount', 'approved_amount', 'pending_amount', 'rejected_amount'] as $key) $summary[$key] = round((float) $summary[$key], 2);
        ksort($timeline);
        usort($byEmployee, static fn (array $left, array $right): int => strcmp($left['employee_name'], $right['employee_name']));
        return ['summary' => $summary, 'timeline' => array_values($timeline), 'by_employee' => array_values($byEmployee), 'by_request' => $byRequest];
    }

    /** @param array<string,mixed>|string $input */
    private function managementFilters(array|string $input): array
    {
        $input = is_string($input) ? ['month' => $input] : $input;
        $preset = in_array((string) ($input['preset'] ?? ''), ['week', 'month', 'year'], true) ? (string) $input['preset'] : 'custom';
        $from = trim((string) ($input['from'] ?? ''));
        $to = trim((string) ($input['to'] ?? ''));
        $month = trim((string) ($input['month'] ?? ''));
        if ($from === '' && $to === '' && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $from = $month . '-01';
            $to = (new DateTimeImmutable($from))->modify('last day of this month')->format('Y-m-d');
        }
        $today = new DateTimeImmutable('today');
        if ($from === '' && $to === '') {
            $to = $today->format('Y-m-d');
            $from = match ($preset) {
                'week' => $today->modify('-6 days')->format('Y-m-d'),
                'year' => $today->setDate((int) $today->format('Y'), 1, 1)->format('Y-m-d'),
                default => $today->modify('first day of this month')->format('Y-m-d'),
            };
        } elseif ($from === '' || $to === '') {
            throw new HrValidationException('Tanggal mulai dan selesai wajib diisi.');
        }
        $fromDate = $this->date($from);
        $toDate = $this->date($to);
        if ($fromDate === null || $toDate === null || $fromDate > $toDate) throw new HrValidationException('Rentang tanggal rekap lembur tidak valid.');
        if ((new DateTimeImmutable($fromDate))->diff(new DateTimeImmutable($toDate))->days > 366) throw new HrValidationException('Rentang rekap lembur maksimal 367 hari.');
        $employeeIds = array_values(array_filter(array_map('intval', is_array($input['employee_ids'] ?? null) ? $input['employee_ids'] : []), static fn (int $id): bool => $id > 0));
        $justificationCodes = array_values(array_unique(array_filter(array_map(static fn ($code): string => strtolower(trim((string) $code)), is_array($input['justification_codes'] ?? null) ? $input['justification_codes'] : []), static fn (string $code): bool => $code !== '')));
        return ['from' => $fromDate, 'to' => $toDate, 'preset' => $preset, 'employee_ids' => $employeeIds, 'justification_codes' => $justificationCodes];
    }

    public function saveJustification(int $actorId, array $input): int
    {
        $this->gate?->assertAllowed($actorId, 'hrd.overtime.manage');
        $id = (int) ($input['id'] ?? 0);
        $label = trim((string) ($input['label'] ?? ''));
        $code = strtolower(trim((string) ($input['code'] ?? '')));
        if ($label === '' || strlen($label) > 160) throw new HrValidationException('Isi justifikasi antara 1 sampai 160 karakter.');
        if ($id > 0) {
            if (!$this->repository->justification($id)) throw new HrValidationException('Justifikasi tidak ditemukan.');
            $this->connection->update('hr_overtime_justifications', ['label' => $label, 'sort_order' => max(0, (int) ($input['sort_order'] ?? 0))], ['id' => $id]);
            return $id;
        }
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,59}$/', $code)) throw new HrValidationException('Kode justifikasi hanya boleh berisi huruf kecil, angka, strip, atau garis bawah.');
        if ($this->repository->justificationByCode($code, false)) throw new HrConflictException('Kode justifikasi sudah digunakan.');
        $this->connection->insert('hr_overtime_justifications', ['code' => $code, 'label' => $label, 'sort_order' => max(0, (int) ($input['sort_order'] ?? 0)), 'active' => 1]);
        return (int) $this->connection->lastInsertId();
    }

    public function toggleJustification(int $actorId, int $id, bool $active): void
    {
        $this->gate?->assertAllowed($actorId, 'hrd.overtime.manage');
        if (!$this->repository->justification($id)) throw new HrValidationException('Justifikasi tidak ditemukan.');
        $this->connection->update('hr_overtime_justifications', ['active' => $active ? 1 : 0], ['id' => $id]);
    }

    public function deleteJustification(int $actorId, int $id): void
    {
        $this->gate?->assertAllowed($actorId, 'hrd.overtime.manage');
        if (!$this->repository->justification($id)) throw new HrValidationException('Justifikasi tidak ditemukan.');
        if ($this->repository->justificationInUse($id)) throw new HrConflictException('Justifikasi sudah dipakai histori lembur. Nonaktifkan saja agar histori tetap konsisten.');
        $this->connection->delete('hr_overtime_justifications', ['id' => $id]);
    }

    public function decideManagement(int $actorId, int $approvalRequestId, string $decision, ?string $note = null): void
    {
        $this->gate?->assertAllowed($actorId, 'hrd.overtime.manage');
        if ($approvalRequestId < 1) throw new HrValidationException('Pengajuan approval tidak valid.');
        $this->workflow->decide($approvalRequestId, $actorId, $decision, $note);
    }

    /** @param list<int> $approvalRequestIds */
    public function bulkDecideManagement(int $actorId, array $approvalRequestIds, string $decision, ?string $note = null): int
    {
        $count = 0;
        foreach (array_values(array_unique(array_map('intval', $approvalRequestIds))) as $id) {
            if ($id < 1) continue;
            $this->decideManagement($actorId, $id, $decision, $note);
            $count++;
        }
        if ($count < 1) throw new HrValidationException('Pilih minimal satu pengajuan lembur.');
        return $count;
    }

    private function date(string $value): ?string { return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)) ? $value : null; }
    private function timeToDateTime(string $date, string $value): ?string { return preg_match('/^\d{2}:\d{2}$/', $value) && (int) substr($value, 0, 2) < 24 && (int) substr($value, 3, 2) < 60 ? $date . ' ' . $value . ':00' : null; }
}
