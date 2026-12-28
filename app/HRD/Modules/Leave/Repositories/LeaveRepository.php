<?php

declare(strict_types=1);

namespace app\HRD\Modules\Leave\Repositories;

final class LeaveRepository
{
    public function __construct(private readonly object $connection) {}

    public function employee(int $actorId): ?object { return $this->first($this->connection->run("SELECT e.* FROM hr_employees e WHERE e.idAnggota=? AND e.deleted_at IS NULL AND e.employment_status='active' LIMIT 1", $actorId)); }
    public function type(string $code): ?object { return $this->first($this->connection->run('SELECT * FROM hr_leave_types WHERE code=? AND active=1 AND deleted_at IS NULL LIMIT 1', $code)); }
    public function activeTypes(): array { return $this->connection->run('SELECT id, code, name, category, default_days, requires_attachment, deducts_balance, is_paid FROM hr_leave_types WHERE active=1 AND deleted_at IS NULL ORDER BY name') ?: []; }
    public function allTypes(): array { return $this->connection->run('SELECT id, code, name, category, default_days, requires_attachment, deducts_balance, is_paid, active FROM hr_leave_types WHERE deleted_at IS NULL ORDER BY active DESC, name ASC, id ASC') ?: []; }
    public function findTypeById(int $id): ?object { return $this->first($this->connection->run('SELECT id, code, name, category, default_days, requires_attachment, deducts_balance, is_paid, active FROM hr_leave_types WHERE id=? AND deleted_at IS NULL LIMIT 1', $id)); }
    public function findTypeByCode(string $code, ?int $excludeId = null): ?object
    {
        if ($excludeId !== null && $excludeId > 0) {
            return $this->first($this->connection->run('SELECT id, code FROM hr_leave_types WHERE code=? AND id<>? LIMIT 1', $code, $excludeId));
        }
        return $this->first($this->connection->run('SELECT id, code FROM hr_leave_types WHERE code=? LIMIT 1', $code));
    }
    public function policy(int $typeId, string $employmentType, string $date): ?object { return $this->first($this->connection->run('SELECT * FROM hr_leave_policies WHERE leave_type_id=? AND active=1 AND effective_from<=? AND (effective_until IS NULL OR effective_until>=?) AND (employment_type IS NULL OR employment_type=?) ORDER BY employment_type IS NOT NULL DESC, effective_from DESC LIMIT 1', $typeId, $date, $date, $employmentType)); }
    public function balance(int $employeeId, int $typeId, int $year, bool $lock=false): ?object { $sql='SELECT * FROM hr_leave_balances WHERE employee_id=? AND leave_type_id=? AND year=? LIMIT 1'; if ($lock) $sql.=' FOR UPDATE'; return $this->first($this->connection->run($sql, $employeeId, $typeId, $year)); }
    public function overlaps(int $employeeId, string $start, string $end): bool { return !empty($this->connection->run("SELECT id FROM hr_leave_requests WHERE employee_id=? AND status IN ('submitted','in_progress','approved') AND start_date<=? AND end_date>=? LIMIT 1", $employeeId, $end, $start)); }
    public function requests(int $employeeId): array { return $this->connection->run("SELECT r.*, t.name type_name, t.code type_code, CASE WHEN t.active=1 AND t.deleted_at IS NULL AND r.status IN ('submitted','in_progress') AND (r.approval_request_id IS NULL OR NOT EXISTS (SELECT 1 FROM hr_approval_decisions d WHERE d.request_id=r.approval_request_id)) THEN 1 ELSE 0 END can_edit FROM hr_leave_requests r JOIN hr_leave_types t ON t.id=r.leave_type_id WHERE r.employee_id=? ORDER BY r.start_date DESC, r.id DESC LIMIT 50", $employeeId) ?: []; }
    public function permissions(int $employeeId): array { return $this->connection->run("SELECT r.*, CASE WHEN r.kind IN ('sick','unpaid','absent') THEN 1 WHEN r.kind='late' THEN ROUND(GREATEST(0, COALESCE(att.late_minutes, TIMESTAMPDIFF(MINUTE, DATE_ADD(TIMESTAMP(r.permission_date, COALESCE(sd.start_time, ws.start_time, '08:00:00')), INTERVAL COALESCE(ws.tolerance_minutes, 10) MINUTE), r.start_at)))/60, 2) WHEN r.kind IN ('early','early_leave') THEN ROUND(GREATEST(0, COALESCE(att.early_leave_minutes, TIMESTAMPDIFF(MINUTE, r.end_at, TIMESTAMP(r.permission_date, COALESCE(sd.end_time, ws.end_time, '17:00:00')))))/60, 2) END amount, CASE WHEN r.kind IN ('sick','unpaid','absent') THEN 'Hari' ELSE 'Jam' END amount_unit, CASE WHEN r.status IN ('submitted','in_progress') AND (r.approval_request_id IS NULL OR NOT EXISTS (SELECT 1 FROM hr_approval_decisions d WHERE d.request_id=r.approval_request_id)) THEN 1 ELSE 0 END can_edit FROM hr_permission_requests r LEFT JOIN hr_attendances att ON att.employee_id=r.employee_id AND att.work_date=r.permission_date LEFT JOIN hr_employee_assignments ea ON ea.employee_id=r.employee_id AND ea.effective_from<=r.permission_date AND (ea.effective_until IS NULL OR ea.effective_until>=r.permission_date) LEFT JOIN hr_work_schedules ws ON ws.id=ea.schedule_id AND ws.active=1 AND ws.deleted_at IS NULL LEFT JOIN hr_schedule_days sd ON sd.schedule_id=ws.id AND sd.weekday=(WEEKDAY(r.permission_date)+1) WHERE r.employee_id=? ORDER BY r.permission_date DESC, r.id DESC LIMIT 50", $employeeId) ?: []; }
    public function annualPolicy(string $date): ?object { return $this->first($this->connection->run("SELECT p.*, t.name type_name FROM hr_leave_policies p JOIN hr_leave_types t ON t.id=p.leave_type_id WHERE t.code='annual' AND p.active=1 AND p.effective_from<=? AND (p.effective_until IS NULL OR p.effective_until>=?) ORDER BY p.effective_from DESC, p.id DESC LIMIT 1", $date, $date)); }
    public function managementRows(string $month): array
    {
        $like = $month . '%';
        $leave = $this->connection->run(
            "SELECT 'leave' request_type, r.id, r.employee_id, r.approval_request_id, a.nama employee_name, e.employee_number,
                    t.name request_label, r.start_date request_date, r.end_date request_end, r.requested_days amount,
                    r.reason, r.status, ar.current_sequence, s.action_label, s.approver_role_code, NULL payroll_status
             FROM hr_leave_requests r JOIN hr_employees e ON e.id=r.employee_id JOIN anggota a ON a.idAnggota=e.idAnggota
             JOIN hr_leave_types t ON t.id=r.leave_type_id LEFT JOIN hr_approval_requests ar ON ar.id=r.approval_request_id
             LEFT JOIN hr_workflow_steps s ON s.definition_id=ar.definition_id AND s.sequence_no=ar.current_sequence
             WHERE r.start_date LIKE ? AND r.status<>'cancelled' ORDER BY r.start_date DESC, r.id DESC",
            $like
        ) ?: [];
        $permissions = $this->connection->run(
            "SELECT 'permission' request_type, r.id, r.employee_id, r.approval_request_id, a.nama employee_name, e.employee_number,
                    CASE r.kind WHEN 'late' THEN 'Terlambat' WHEN 'early' THEN 'Pulang cepat' WHEN 'early_leave' THEN 'Pulang cepat' WHEN 'sick' THEN 'Izin sakit' WHEN 'absent' THEN 'Izin tanpa upah' WHEN 'unpaid' THEN 'Izin tanpa upah' ELSE r.kind END request_label,
                    r.permission_date request_date, r.permission_date request_end,
                    CASE WHEN r.kind IN ('sick','unpaid','absent') THEN 1
                         WHEN r.kind='late' THEN ROUND(GREATEST(0, COALESCE(att.late_minutes, TIMESTAMPDIFF(MINUTE, DATE_ADD(TIMESTAMP(r.permission_date, COALESCE(sd.start_time, ws.start_time, '08:00:00')), INTERVAL COALESCE(ws.tolerance_minutes, 10) MINUTE), r.start_at)))/60, 2)
                         WHEN r.kind IN ('early','early_leave') THEN ROUND(GREATEST(0, COALESCE(att.early_leave_minutes, TIMESTAMPDIFF(MINUTE, r.end_at, TIMESTAMP(r.permission_date, COALESCE(sd.end_time, ws.end_time, '17:00:00')))))/60, 2)
                    END amount,
                    CASE WHEN r.kind IN ('sick','unpaid','absent') THEN 'Hari' ELSE 'Jam' END amount_unit,
                    r.reason, r.status, ar.current_sequence,
                    s.action_label, s.approver_role_code, r.payroll_status
             FROM hr_permission_requests r JOIN hr_employees e ON e.id=r.employee_id JOIN anggota a ON a.idAnggota=e.idAnggota
             LEFT JOIN hr_attendances att ON att.employee_id=r.employee_id AND att.work_date=r.permission_date
             LEFT JOIN hr_employee_assignments ea ON ea.employee_id=r.employee_id AND ea.effective_from<=r.permission_date AND (ea.effective_until IS NULL OR ea.effective_until>=r.permission_date)
             LEFT JOIN hr_work_schedules ws ON ws.id=ea.schedule_id AND ws.active=1 AND ws.deleted_at IS NULL
             LEFT JOIN hr_schedule_days sd ON sd.schedule_id=ws.id AND sd.weekday=(WEEKDAY(r.permission_date)+1)
             LEFT JOIN hr_approval_requests ar ON ar.id=r.approval_request_id
             LEFT JOIN hr_workflow_steps s ON s.definition_id=ar.definition_id AND s.sequence_no=ar.current_sequence
             WHERE r.permission_date LIKE ? AND r.status<>'cancelled' ORDER BY r.permission_date DESC, r.id DESC",
            $like
        ) ?: [];
        return array_merge($leave, $permissions);
    }
    public function managementEmployee(int $employeeId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT e.id, e.employee_number, e.employment_type, e.employment_status, e.join_date, e.end_date,
                    a.nama, d.name department_name, p.name position_name, g.name grade_name, s.name schedule_name
             FROM hr_employees e
             JOIN anggota a ON a.idAnggota=e.idAnggota
             LEFT JOIN hr_employee_assignments x ON x.id=(
                SELECT ax.id FROM hr_employee_assignments ax
                WHERE ax.employee_id=e.id AND ax.effective_from<=CURRENT_DATE()
                  AND (ax.effective_until IS NULL OR ax.effective_until>=CURRENT_DATE())
                ORDER BY ax.effective_from DESC, ax.id DESC LIMIT 1
             )
             LEFT JOIN hr_departments d ON d.id=x.department_id
             LEFT JOIN hr_positions p ON p.id=x.position_id
             LEFT JOIN hr_grades g ON g.id=x.grade_id
             LEFT JOIN hr_work_schedules s ON s.id=x.schedule_id
             WHERE e.id=? AND e.deleted_at IS NULL LIMIT 1',
            $employeeId
        ));
    }
    public function managementLeaveHistory(int $employeeId, int $year): array
    {
        $start = $year . '-01-01';
        $end = ($year + 1) . '-01-01';
        return $this->connection->run(
            "SELECT r.id, t.name request_label, r.start_date, r.end_date, r.requested_days amount,
                    'Hari' amount_unit, r.status, r.reason
             FROM hr_leave_requests r
             JOIN hr_leave_types t ON t.id=r.leave_type_id
             WHERE r.employee_id=? AND r.status IN ('approved','rejected')
               AND r.start_date<? AND r.end_date>=?
             ORDER BY r.start_date DESC, r.id DESC",
            $employeeId,
            $end,
            $start
        ) ?: [];
    }
    public function managementPermissionHistory(int $employeeId, string $month): array
    {
        $start = $month . '-01';
        $end = (new \DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
        return $this->connection->run(
            "SELECT r.id,
                    CASE r.kind WHEN 'late' THEN 'Terlambat' WHEN 'early' THEN 'Pulang cepat'
                        WHEN 'early_leave' THEN 'Pulang cepat' WHEN 'sick' THEN 'Izin sakit'
                        WHEN 'absent' THEN 'Izin tanpa upah' WHEN 'unpaid' THEN 'Izin tanpa upah'
                        ELSE r.kind END request_label,
                    r.kind, r.permission_date, r.start_at, r.end_at,
                    CASE WHEN r.kind IN ('sick','unpaid','absent') THEN 1
                         WHEN r.kind='late' THEN ROUND(GREATEST(0, COALESCE(att.late_minutes,
                            TIMESTAMPDIFF(MINUTE, DATE_ADD(TIMESTAMP(r.permission_date,
                            COALESCE(sd.start_time, ws.start_time, '08:00:00')), INTERVAL COALESCE(ws.tolerance_minutes, 10) MINUTE), r.start_at)))/60, 2)
                         WHEN r.kind IN ('early','early_leave') THEN ROUND(GREATEST(0, COALESCE(att.early_leave_minutes,
                            TIMESTAMPDIFF(MINUTE, r.end_at, TIMESTAMP(r.permission_date,
                            COALESCE(sd.end_time, ws.end_time, '17:00:00')))))/60, 2)
                    END amount,
                    CASE WHEN r.kind IN ('sick','unpaid','absent') THEN 'Hari' ELSE 'Jam' END amount_unit,
                    r.status, r.reason
             FROM hr_permission_requests r
             LEFT JOIN hr_attendances att ON att.employee_id=r.employee_id AND att.work_date=r.permission_date
             LEFT JOIN hr_employee_assignments ea ON ea.id=(
                SELECT ax.id FROM hr_employee_assignments ax
                WHERE ax.employee_id=r.employee_id AND ax.effective_from<=r.permission_date
                  AND (ax.effective_until IS NULL OR ax.effective_until>=r.permission_date)
                ORDER BY ax.effective_from DESC, ax.id DESC LIMIT 1
             )
             LEFT JOIN hr_work_schedules ws ON ws.id=ea.schedule_id AND ws.active=1 AND ws.deleted_at IS NULL
             LEFT JOIN hr_schedule_days sd ON sd.schedule_id=ws.id AND sd.weekday=(WEEKDAY(r.permission_date)+1)
             WHERE r.employee_id=? AND r.permission_date>=? AND r.permission_date<? AND r.status<>'cancelled'
             ORDER BY r.permission_date DESC, r.id DESC",
            $employeeId,
            $start,
            $end
        ) ?: [];
    }
    public function permissionOverlaps(int $employeeId, string $date): bool { return !empty($this->connection->run("SELECT id FROM hr_permission_requests WHERE employee_id=? AND permission_date=? AND status IN ('submitted','in_progress','approved') LIMIT 1", $employeeId, $date)); }
    public function leaveOverlapsExcept(int $employeeId, string $start, string $end, int $excludeId): bool { return !empty($this->connection->run("SELECT id FROM hr_leave_requests WHERE employee_id=? AND id<>? AND status IN ('submitted','in_progress','approved') AND start_date<=? AND end_date>=? LIMIT 1", $employeeId, $excludeId, $end, $start)); }
    public function permissionOverlapsExcept(int $employeeId, string $date, int $excludeId): bool { return !empty($this->connection->run("SELECT id FROM hr_permission_requests WHERE employee_id=? AND id<>? AND permission_date=? AND status IN ('submitted','in_progress','approved') LIMIT 1", $employeeId, $excludeId, $date)); }
    public function hasApprovalDecision(int $approvalRequestId): bool { return $approvalRequestId > 0 && !empty($this->connection->run('SELECT id FROM hr_approval_decisions WHERE request_id=? LIMIT 1', $approvalRequestId)); }
    public function findPermission(int $id, int $employeeId, bool $lock=false): ?object { $sql='SELECT * FROM hr_permission_requests WHERE id=? AND employee_id=? LIMIT 1'; if ($lock) $sql.=' FOR UPDATE'; return $this->first($this->connection->run($sql, $id, $employeeId)); }
    public function findRequest(int $id, int $employeeId, bool $lock=false): ?object { $sql='SELECT r.*, t.deducts_balance FROM hr_leave_requests r JOIN hr_leave_types t ON t.id=r.leave_type_id WHERE r.id=? AND r.employee_id=? LIMIT 1'; if ($lock) $sql.=' FOR UPDATE'; return $this->first($this->connection->run($sql, $id, $employeeId)); }
    public function workday(string $date, ?int $locationId): bool
    {
        $holiday = $this->connection->run('SELECT id FROM hr_holidays WHERE holiday_date=? AND active=1 AND deleted_at IS NULL AND (location_id IS NULL OR location_id=?) LIMIT 1', $date, $locationId);
        if (!empty($holiday)) return false;
        $weekday = (int) (new \DateTimeImmutable($date))->format('N');
        if ($locationId === null) return $weekday <= 5;
        return $weekday <= 5;
    }
    private function first(mixed $rows): ?object { $row=is_array($rows)?($rows[0]??null):null; return is_object($row)?$row:(is_array($row)?(object)$row:null); }
}
