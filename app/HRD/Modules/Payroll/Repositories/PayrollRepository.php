<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Repositories;

final class PayrollRepository
{
    public function __construct(private readonly object $connection){}
    public function policy(string $date):?object{return $this->first($this->connection->run('SELECT * FROM hr_payroll_policies WHERE effective_from<=? AND (effective_until IS NULL OR effective_until>=?) ORDER BY effective_from DESC,version DESC LIMIT 1',$date,$date));}
    public function period(int $id,bool $lock=false):?object{$sql='SELECT * FROM hr_payroll_periods WHERE id=? LIMIT 1';if($lock)$sql.=' FOR UPDATE';return $this->first($this->connection->run($sql,$id));}
    public function periodByCode(string $code,bool $lock=false):?object{$sql='SELECT id,code FROM hr_payroll_periods WHERE code=? LIMIT 1';if($lock)$sql.=' FOR UPDATE';return $this->first($this->connection->run($sql,$code));}
    public function overlappingPeriod(string $start,string $end):?object{return $this->first($this->connection->run("SELECT id,code,start_date,end_date FROM hr_payroll_periods WHERE status<>? AND start_date<=? AND end_date>=? ORDER BY start_date,id LIMIT 1 FOR UPDATE",'cancelled',$end,$start));}
    public function periods():array{return $this->connection->run('SELECT * FROM hr_payroll_periods ORDER BY start_date DESC LIMIT 24')?:[];}
    /** @return list<object> Finalized snapshots owned by one shared account. */
    public function finalizedSlipsForAccount(int $accountId):array
    {
        return $this->connection->run(
            "SELECT s.id,s.period_id,s.gross,s.deductions,s.net,s.slip_hash,s.finalized_at,f.revision_no final_revision,
                    period.code period_code,period.start_date,period.end_date,period.payment_date
             FROM hr_payroll_slips s
             JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
             JOIN hr_payroll_periods period ON period.id=s.period_id AND period.status='finalized'
             JOIN hr_employees e ON e.id=s.employee_id AND e.deleted_at IS NULL
             WHERE e.idAnggota=? AND s.status='final'
               AND NOT EXISTS (
                   SELECT 1 FROM hr_payroll_finalizations newer
                   WHERE newer.period_id=f.period_id
                     AND (COALESCE(newer.revision_no,0)>COALESCE(f.revision_no,0)
                       OR (COALESCE(newer.revision_no,0)=COALESCE(f.revision_no,0) AND newer.id>f.id))
               )
             ORDER BY period.end_date DESC,s.id DESC",
            $accountId
        )?:[];
    }
    public function finalizedSlipForAccountPeriod(int $accountId,int $periodId):?object
    {
        return $this->first($this->connection->run(
            "SELECT s.id,s.period_id,s.employee_id,s.gross,s.deductions,s.net,s.snapshot,s.slip_hash,s.finalized_at,f.revision_no final_revision,
                    period.code period_code,period.start_date,period.end_date,period.payment_date,f.final_hash
             FROM hr_payroll_slips s
             JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
             JOIN hr_payroll_periods period ON period.id=s.period_id AND period.status='finalized'
             JOIN hr_employees e ON e.id=s.employee_id AND e.deleted_at IS NULL
             WHERE e.idAnggota=? AND s.period_id=? AND s.status='final'
               AND NOT EXISTS (
                   SELECT 1 FROM hr_payroll_finalizations newer
                   WHERE newer.period_id=f.period_id
                     AND (COALESCE(newer.revision_no,0)>COALESCE(f.revision_no,0)
                       OR (COALESCE(newer.revision_no,0)=COALESCE(f.revision_no,0) AND newer.id>f.id))
               )
             ORDER BY COALESCE(f.revision_no,0) DESC,f.id DESC LIMIT 1",
            $accountId,$periodId
        ));
    }
    public function components():array{return $this->connection->run('SELECT code,name,type,taxable,is_fixed,active FROM hr_salary_components WHERE deleted_at IS NULL ORDER BY type DESC,id')?:[];}
    public function activePolicy(string $date):?object{return $this->policy($date);}
    public function employees():array{return $this->connection->run("SELECT id,idAnggota,employee_number,ptkp_status FROM hr_employees WHERE deleted_at IS NULL AND employment_status='active' ORDER BY id")?:[];}
    /** @return array<string,array{is_enabled:bool,effective_from:string,actor_id:int,created_at:string}> */
    public function globalComponentStatuses(string $asOf): array
    {
        $rows = $this->connection->run(
            "SELECT c.code, s.is_enabled, s.effective_from, s.actor_id, s.created_at
             FROM hr_salary_component_global_statuses s
             JOIN hr_salary_components c ON c.id=s.component_id
             WHERE c.code IN ('base_salary','position_allowance','attendance_allowance','overtime_rate')
               AND s.effective_from<=?
               AND s.id=(SELECT latest.id FROM hr_salary_component_global_statuses latest
                         WHERE latest.component_id=s.component_id AND latest.effective_from<=?
                         ORDER BY latest.effective_from DESC,latest.id DESC LIMIT 1)
             ORDER BY c.code",
            $asOf,
            $asOf
        ) ?: [];
        $statuses = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? (object) $row : $row;
            if (!is_object($row)) {
                continue;
            }
            $statuses[(string) $row->code] = [
                'is_enabled' => (int) $row->is_enabled === 1,
                'effective_from' => (string) $row->effective_from,
                'actor_id' => (int) $row->actor_id,
                'created_at' => (string) $row->created_at,
            ];
        }

        return $statuses;
    }

    /** @return list<object> */
    public function effectiveCompensations(int $employeeId, string $periodStart, ?string $periodEnd = null): array
    {
        $periodEnd ??= $periodStart;
        try {
            return $this->connection->run(
                "SELECT ec.id assignment_id,ec.employee_id,ec.component_id,
                        ec.component_version_id assignment_component_version_id,
                        cv.id component_version_id,cv.version_no component_version_no,
                        cv.effective_from component_effective_from,ec.level_id,ec.amount,
                        ec.formula_key,ec.treatment,ec.effective_from,ec.effective_until,ec.status,
                        c.code component_code,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.name')),c.name) component_name,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.category')),c.category) category,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.type')),c.type) type,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.taxable')),c.taxable) taxable,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.include_in_gross_up')),c.include_in_gross_up) include_in_gross_up,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.is_fixed')),c.is_fixed) is_fixed,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.calculation_basis')),c.calculation_basis) calculation_basis,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.formula_type')),c.formula_type) formula_type,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.quantity_source_code')),c.quantity_source_code) quantity_source_code,
                        COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.base_component_code')),c.base_component_code) base_component_code,
                        l.level_code,l.level_name
                 FROM hr_employee_compensations ec
                 JOIN hr_salary_components c ON c.id=ec.component_id
                 LEFT JOIN hr_salary_component_changes cv ON cv.id=(
                     SELECT v.id FROM hr_salary_component_changes v
                     WHERE v.component_id=c.id AND v.proposal_type='catalog_version' AND v.status='approved'
                       AND v.effective_from<=?
                     ORDER BY v.effective_from DESC,v.version_no DESC,v.id DESC LIMIT 1
                 )
                 LEFT JOIN hr_salary_component_levels l ON l.id=ec.level_id
                 WHERE ec.employee_id=? AND ec.status='active' AND ec.effective_from<=?
                   AND (ec.effective_until IS NULL OR ec.effective_until>=?)
                   AND (cv.id IS NOT NULL OR c.deleted_at IS NULL)
                   AND COALESCE(JSON_UNQUOTE(JSON_EXTRACT(cv.payload,'$.active')),CAST(c.active AS CHAR))='1'
                 ORDER BY ec.component_id,ec.effective_from DESC,ec.id DESC",
                $periodEnd,
                $employeeId,
                $periodEnd,
                $periodStart
            )?:[];
        } catch (\Throwable $exception) {
            if (preg_match('/(unknown column|table .* doesn.t exist|base table or view not found)/i', $exception->getMessage())) {
                return [];
            }
            throw $exception;
        }
    }
    public function payroll(int $periodId,int $employeeId):?object{return $this->first($this->connection->run('SELECT * FROM hr_payrolls WHERE period_id=? AND employee_id=? LIMIT 1',$periodId,$employeeId));}
    public function latestCalculationRun(int $periodId, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_payroll_calculation_runs WHERE period_id=? ORDER BY revision_no DESC,id DESC LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $periodId));
    }

    public function calculationRunEmployee(int $runId, int $employeeId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT * FROM hr_payroll_calculation_run_employees WHERE run_id=? AND employee_id=? LIMIT 1',
            $runId,
            $employeeId
        ));
    }

    public function calculationRunById(int $runId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT * FROM hr_payroll_calculation_runs WHERE id=? LIMIT 1',
            $runId
        ));
    }

    /** @return list<object> */
    public function calculationRunEmployees(int $runId): array
    {
        return $this->connection->run(
            'SELECT * FROM hr_payroll_calculation_run_employees WHERE run_id=? ORDER BY employee_id,id',
            $runId
        ) ?: [];
    }

    /** @return list<object> */
    public function selectedLateOvertimeSourcesForPeriod(object $period, array $overtimeIds, bool $lock = false): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $overtimeIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        [$sourceStart, $sourceEnd, $cutoff] = $this->previousMonthOvertimeWindow($period);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT r.id,r.employee_id,r.work_date,r.approved_at,c.eligible_minutes,a.target_period_id allocated_period_id,a.review_required allocated_review_required
                FROM hr_overtime_requests r
                JOIN hr_overtime_calculations c ON c.overtime_id=r.id
                JOIN hr_employees e ON e.id=r.employee_id AND e.deleted_at IS NULL AND e.employment_status='active'
                LEFT JOIN hr_payroll_overtime_allocations a ON a.overtime_id=r.id
                WHERE r.work_date BETWEEN ? AND ? AND r.status='approved'
                  AND r.approved_at IS NOT NULL AND r.approved_at>?
                  AND r.id IN ({$placeholders})
                ORDER BY r.work_date,r.id";
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->connection->run($sql, $sourceStart, $sourceEnd, $cutoff, ...$ids) ?: [];
    }

    /** @return list<object> */
    public function lateApprovedOvertimeCandidatesForPeriod(object $period): array
    {
        [$sourceStart, $sourceEnd, $cutoff, $targetPeriodId] = $this->previousMonthOvertimeWindow($period);

        return $this->connection->run(
            "SELECT r.id,r.employee_id,e.employee_number,r.work_date,r.approved_at,c.eligible_minutes,
                    a.target_period_id allocated_period_id,a.review_required allocated_review_required
             FROM hr_overtime_requests r
             JOIN hr_overtime_calculations c ON c.overtime_id=r.id
             JOIN hr_employees e ON e.id=r.employee_id AND e.deleted_at IS NULL AND e.employment_status='active'
             LEFT JOIN hr_payroll_overtime_allocations a ON a.overtime_id=r.id
             WHERE r.work_date BETWEEN ? AND ? AND r.status='approved'
               AND r.approved_at IS NOT NULL AND r.approved_at>?
               AND (a.overtime_id IS NULL OR a.target_period_id=?)
             ORDER BY e.employee_number,r.work_date,r.id",
            $sourceStart,
            $sourceEnd,
            $cutoff,
            $targetPeriodId
        ) ?: [];
    }

    /** @return array{0:string,1:string,2:string,3:int} */
    private function previousMonthOvertimeWindow(object $period): array
    {
        $sourceMonth = (new \DateTimeImmutable((string) ($period->start_date ?? 'now')))->modify('first day of previous month');
        $sourceStart = $sourceMonth->format('Y-m-d');
        $sourceEnd = $sourceMonth->modify('last day of this month')->format('Y-m-d');
        $cutoff = trim((string) ($period->attendance_cutoff ?? ''));
        $cutoff = preg_match('/^\d{4}-\d{2}-\d{2}$/', $cutoff) === 1
            ? $cutoff . ' 23:59:59'
            : (new \DateTimeImmutable($cutoff))->format('Y-m-d H:i:s');

        return [$sourceStart, $sourceEnd, $cutoff, (int) ($period->id ?? 0)];
    }

    /** @return array<int,object> */
    public function overtimeAllocations(array $overtimeIds, bool $lock = false): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $overtimeIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT overtime_id,target_period_id,review_required FROM hr_payroll_overtime_allocations WHERE overtime_id IN ({$placeholders})";
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $rows = $this->connection->run($sql, ...$ids) ?: [];
        $allocations = [];
        foreach ($rows as $row) {
            $allocations[(int) $row->overtime_id] = $row;
        }

        return $allocations;
    }

    /** @param array<string,mixed> $allocation */
    public function allocateOvertimeSource(array $allocation): void
    {
        $this->connection->insert('hr_payroll_overtime_allocations', $allocation);
    }

    /** @return list<object> */
    public function zeroConfirmationsForRun(int $runId, int $employeeId): array
    {
        return $this->connection->run(
            'SELECT * FROM hr_payroll_zero_confirmations WHERE run_id=? AND employee_id=? AND consumed_by_run_id IS NULL ORDER BY id',
            $runId,
            $employeeId
        ) ?: [];
    }

    public function attendanceMinutes(int $employeeId,string $from,string $to):int{$rows=$this->connection->run("SELECT COALESCE(SUM(a.effective_work_minutes),0) minutes FROM hr_attendances a LEFT JOIN hr_attendance_reviews v ON v.attendance_id=a.id WHERE a.employee_id=? AND a.work_date BETWEEN ? AND ? AND COALESCE(v.validity_status,'accepted')='accepted'",$employeeId,$from,$to);return (int)($rows[0]->minutes??0);}
    private function first(mixed $rows):?object{$row=is_array($rows)?($rows[0]??null):null;return is_object($row)?$row:(is_array($row)?(object)$row:null);}
}
