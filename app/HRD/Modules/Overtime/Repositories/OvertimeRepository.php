<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Repositories;

final class OvertimeRepository
{
    public function __construct(private readonly object $connection) {}
    public function employee(int $actorId): ?object{return $this->first($this->connection->run("SELECT e.*,a.nama FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota WHERE e.idAnggota=? AND e.deleted_at IS NULL AND e.employment_status='active' LIMIT 1",$actorId));}
    public function employeeById(int $employeeId): ?object{return $this->first($this->connection->run("SELECT e.*,a.nama FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota WHERE e.id=? AND e.deleted_at IS NULL AND e.employment_status='active' LIMIT 1",$employeeId));}
    public function attendance(int $employeeId,string $date):?object{return $this->first($this->connection->run('SELECT * FROM hr_attendances WHERE employee_id=? AND work_date=? AND check_in_at IS NOT NULL AND check_out_at IS NOT NULL LIMIT 1',$employeeId,$date));}
    public function rule(string $date):?object{return $this->first($this->connection->run('SELECT * FROM hr_overtime_rules WHERE active=1 AND effective_from<=? AND (effective_until IS NULL OR effective_until>=?) ORDER BY effective_from DESC LIMIT 1',$date,$date));}
    public function overlap(int $employeeId,string $date):bool{return !empty($this->connection->run("SELECT id FROM hr_overtime_requests WHERE employee_id=? AND work_date=? AND status IN ('submitted','in_approval','approved','payroll_locked') LIMIT 1",$employeeId,$date));}
    public function overlapExcept(int $employeeId,string $date,int $excludeId):bool{return !empty($this->connection->run("SELECT id FROM hr_overtime_requests WHERE employee_id=? AND id<>? AND work_date=? AND status IN ('submitted','in_approval','approved','payroll_locked') LIMIT 1",$employeeId,$excludeId,$date));}
    public function requests(int $employeeId):array{return $this->connection->run("SELECT r.*,c.eligible_minutes,c.amount,ar.current_sequence,s.action_label approval_step_label,(SELECT COUNT(*) FROM hr_workflow_steps ws WHERE ws.definition_id=ar.definition_id) approval_total_steps,CASE WHEN r.status IN ('submitted','in_approval') AND (r.approval_request_id IS NULL OR NOT EXISTS (SELECT 1 FROM hr_approval_decisions d WHERE d.request_id=r.approval_request_id)) THEN 1 ELSE 0 END can_edit FROM hr_overtime_requests r LEFT JOIN hr_overtime_calculations c ON c.overtime_id=r.id LEFT JOIN hr_approval_requests ar ON ar.id=r.approval_request_id LEFT JOIN hr_workflow_steps s ON s.definition_id=ar.definition_id AND s.sequence_no=ar.current_sequence WHERE r.employee_id=? ORDER BY r.work_date DESC,r.id DESC LIMIT 50",$employeeId)?:[];}
    public function justifications(bool $activeOnly=true):array{return $this->connection->run('SELECT * FROM hr_overtime_justifications'.($activeOnly?' WHERE active=1':'').' ORDER BY sort_order ASC, label ASC')?:[];}
    public function activeOrder(int $employeeId,string $date):?object{return $this->first($this->connection->run("SELECT * FROM hr_overtime_orders WHERE employee_id=? AND work_date=? AND status='active' ORDER BY id DESC LIMIT 1",$employeeId,$date));}
    public function request(int $id,int $employeeId,bool $lock=false):?object{$sql='SELECT * FROM hr_overtime_requests WHERE id=? AND employee_id=? LIMIT 1';if($lock)$sql.=' FOR UPDATE';return $this->first($this->connection->run($sql,$id,$employeeId));}
    public function order(int $id,int $employeeId):?object{return $this->first($this->connection->run('SELECT * FROM hr_overtime_orders WHERE id=? AND employee_id=? LIMIT 1',$id,$employeeId));}
    public function justification(int $id):?object{return $this->first($this->connection->run('SELECT * FROM hr_overtime_justifications WHERE id=? LIMIT 1',$id));}
    public function justificationByCode(string $code, bool $activeOnly = true):?object{return $this->first($this->connection->run('SELECT * FROM hr_overtime_justifications WHERE code=?'.($activeOnly?' AND active=1':'').' LIMIT 1',$code));}
    public function justificationInUse(int $id): bool
    {
        $justification = $this->justification($id);
        return $justification !== null && !empty($this->connection->run('SELECT id FROM hr_overtime_requests WHERE JSON_CONTAINS(COALESCE(justification_codes, JSON_ARRAY()), JSON_QUOTE(?)) LIMIT 1', (string) $justification->code));
    }
    /** @param array{from:string,to:string,employee_ids?:list<int>,justification_codes?:list<string>}|string $filters */
    public function managementRows(array|string $filters): array
    {
        if (is_string($filters)) {
            $filters = [
                'from' => $filters . '-01',
                'to' => (new \DateTimeImmutable($filters . '-01'))->modify('last day of this month')->format('Y-m-d'),
                'employee_ids' => [],
                'justification_codes' => [],
            ];
        }

        $where = ["r.work_date BETWEEN ? AND ?", "r.status NOT IN ('cancelled','draft')"];
        $parameters = [(string) $filters['from'], (string) $filters['to']];
        $employeeIds = array_values(array_filter(array_map('intval', $filters['employee_ids'] ?? []), static fn (int $id): bool => $id > 0));
        if ($employeeIds !== []) {
            $where[] = 'r.employee_id IN (' . implode(',', array_fill(0, count($employeeIds), '?')) . ')';
            array_push($parameters, ...$employeeIds);
        }
        $justificationCodes = array_values(array_filter(array_map(static fn ($code): string => strtolower(trim((string) $code)), $filters['justification_codes'] ?? []), static fn (string $code): bool => $code !== ''));
        if ($justificationCodes !== []) {
            $matches = [];
            foreach ($justificationCodes as $code) {
                $matches[] = 'JSON_CONTAINS(r.justification_codes, JSON_QUOTE(?))';
                $parameters[] = $code;
            }
            $where[] = '(' . implode(' OR ', $matches) . ')';
        }

        $sql = "SELECT r.id,r.employee_id,r.approval_request_id,r.request_number,r.work_date,r.planned_start,r.planned_end,r.actual_minutes,r.reason,r.justification_codes,r.status,r.submitted_at,r.approved_at,a.nama employee_name,a.nomorPekerja,e.employee_number,c.eligible_minutes,c.amount,ar.submitted_at approval_submitted_at,ar.completed_at approval_completed_at,ar.current_sequence,s.action_label,s.approver_role_code,
                       (SELECT GROUP_CONCAT(CONCAT(d.decision, ' oleh ', COALESCE(wa.nama, CONCAT('ID ', d.actor_id)), ' pada ', d.decided_at) ORDER BY d.decided_at SEPARATOR ' || ')
                        FROM hr_approval_decisions d
                        LEFT JOIN anggota wa ON wa.idAnggota=d.actor_id
                        WHERE d.request_id=r.approval_request_id) approval_history
                FROM hr_overtime_requests r JOIN hr_employees e ON e.id=r.employee_id JOIN anggota a ON a.idAnggota=e.idAnggota LEFT JOIN hr_overtime_calculations c ON c.overtime_id=r.id LEFT JOIN hr_approval_requests ar ON ar.id=r.approval_request_id LEFT JOIN hr_workflow_steps s ON s.definition_id=ar.definition_id AND s.sequence_no=ar.current_sequence WHERE " . implode(' AND ', $where) . " ORDER BY r.work_date DESC,r.id DESC";
        return $this->connection->run($sql, ...$parameters) ?: [];
    }
    public function managementEmployees(): array
    {
        return $this->connection->run("SELECT e.id, e.employee_number, a.nama employee_name FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota WHERE e.deleted_at IS NULL AND e.employment_status='active' ORDER BY a.nama, e.employee_number") ?: [];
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
    public function managementOvertimeSummary(int $employeeId, string $from, string $to): ?object
    {
        return $this->first($this->connection->run(
            "SELECT COUNT(*) total_requests,
                    SUM(CASE WHEN r.status IN ('approved','payroll_locked') THEN 1 ELSE 0 END) approved,
                    SUM(CASE WHEN r.status='rejected' THEN 1 ELSE 0 END) rejected,
                    SUM(CASE WHEN r.status IN ('submitted','in_approval') THEN 1 ELSE 0 END) pending,
                    COALESCE(SUM(COALESCE(c.eligible_minutes,r.actual_minutes,0)),0) total_minutes,
                    COALESCE(SUM(CASE WHEN r.status IN ('approved','payroll_locked') THEN COALESCE(c.eligible_minutes,r.actual_minutes,0) ELSE 0 END),0) approved_minutes,
                    COALESCE(SUM(CASE WHEN r.status IN ('submitted','in_approval') THEN COALESCE(c.eligible_minutes,r.actual_minutes,0) ELSE 0 END),0) pending_minutes,
                    COALESCE(SUM(CASE WHEN r.status='rejected' THEN COALESCE(c.eligible_minutes,r.actual_minutes,0) ELSE 0 END),0) rejected_minutes
             FROM hr_overtime_requests r
             LEFT JOIN hr_overtime_calculations c ON c.overtime_id=r.id
             WHERE r.employee_id=? AND r.work_date BETWEEN ? AND ? AND r.status NOT IN ('cancelled','draft')",
            $employeeId,
            $from,
            $to
        ));
    }
    public function managementOvertimeHistory(int $employeeId, string $from, string $to): array
    {
        return $this->connection->run(
            "SELECT r.id,r.request_number,r.work_date,r.planned_start,r.planned_end,r.justification_codes,r.reason,r.status,
                    COALESCE(c.eligible_minutes,r.actual_minutes,0) minutes,
                    att.check_in_at,att.check_out_at
             FROM hr_overtime_requests r
             LEFT JOIN hr_overtime_calculations c ON c.overtime_id=r.id
             LEFT JOIN hr_attendances att ON att.id=r.attendance_id
             WHERE r.employee_id=? AND r.work_date BETWEEN ? AND ? AND r.status NOT IN ('cancelled','draft')
             ORDER BY r.work_date DESC,r.id DESC LIMIT 24",
            $employeeId,
            $from,
            $to
        ) ?: [];
    }
    public function monthlyMinutes(int $employeeId, string $date): int
    {
        $yearMonth = substr($date, 0, 7) . '%';
        $result = $this->connection->run(
            "SELECT SUM(c.eligible_minutes) AS total
             FROM hr_overtime_requests r
             JOIN hr_overtime_calculations c ON c.overtime_id=r.id
             WHERE r.employee_id=? AND r.work_date LIKE ? AND r.status IN ('submitted','in_approval','approved','payroll_locked')",
            $employeeId,
            $yearMonth
        );
        $total = $this->first($result)?->total;
        return (int) $total;
    }
    public function monthlyMinutesExcept(int $employeeId, string $date, int $excludeId): int
    {
        $yearMonth = substr($date, 0, 7) . '%';
        $result = $this->connection->run("SELECT SUM(c.eligible_minutes) AS total FROM hr_overtime_requests r JOIN hr_overtime_calculations c ON c.overtime_id=r.id WHERE r.employee_id=? AND r.id<>? AND r.work_date LIKE ? AND r.status IN ('submitted','in_approval','approved','payroll_locked')", $employeeId, $excludeId, $yearMonth);
        return (int) ($this->first($result)?->total ?? 0);
    }
    private function first(mixed $rows):?object{$row=is_array($rows)?($rows[0]??null):null;return is_object($row)?$row:(is_array($row)?(object)$row:null);}
}
