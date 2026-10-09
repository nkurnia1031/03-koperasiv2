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
            "SELECT s.id,s.period_id,s.gross,s.deductions,s.net,s.slip_hash,s.finalized_at,
                    period.code period_code,period.start_date,period.end_date,period.payment_date
             FROM hr_payroll_slips s
             JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
             JOIN hr_payroll_periods period ON period.id=s.period_id AND period.status='finalized'
             JOIN hr_employees e ON e.id=s.employee_id AND e.deleted_at IS NULL
             WHERE e.idAnggota=? AND s.status='final'
             ORDER BY period.end_date DESC,s.id DESC",
            $accountId
        )?:[];
    }
    public function finalizedSlipForAccountPeriod(int $accountId,int $periodId):?object
    {
        return $this->first($this->connection->run(
            "SELECT s.id,s.period_id,s.employee_id,s.gross,s.deductions,s.net,s.snapshot,s.slip_hash,s.finalized_at,
                    period.code period_code,period.start_date,period.end_date,period.payment_date,f.final_hash
             FROM hr_payroll_slips s
             JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
             JOIN hr_payroll_periods period ON period.id=s.period_id AND period.status='finalized'
             JOIN hr_employees e ON e.id=s.employee_id AND e.deleted_at IS NULL
             WHERE e.idAnggota=? AND s.period_id=? AND s.status='final' LIMIT 1",
            $accountId,$periodId
        ));
    }
    public function components():array{return $this->connection->run('SELECT code,name,type,taxable,is_fixed,active FROM hr_salary_components WHERE deleted_at IS NULL ORDER BY type DESC,id')?:[];}
    public function activePolicy(string $date):?object{return $this->policy($date);}
    public function employees():array{return $this->connection->run("SELECT id,idAnggota,employee_number,ptkp_status FROM hr_employees WHERE deleted_at IS NULL AND employment_status='active' ORDER BY id")?:[];}
    /** @return list<object> */
    public function effectiveCompensations(int $employeeId,string $asOfDate):array
    {
        try {
            return $this->connection->run(
                "SELECT ec.id assignment_id,ec.employee_id,ec.component_id,ec.level_id,ec.amount,
                        ec.formula_key,ec.treatment,ec.effective_from,ec.effective_until,ec.status,
                        c.code component_code,c.name component_name,c.category,c.type,c.taxable,c.include_in_gross_up,c.is_fixed,c.calculation_basis,
                        l.level_code,l.level_name
                 FROM hr_employee_compensations ec
                 JOIN hr_salary_components c ON c.id=ec.component_id
                 LEFT JOIN hr_salary_component_levels l ON l.id=ec.level_id
                 WHERE ec.employee_id=? AND ec.status='active' AND ec.effective_from<=?
                   AND (ec.effective_until IS NULL OR ec.effective_until>=?)
                   AND c.active=1 AND c.deleted_at IS NULL
                 ORDER BY ec.component_id,ec.effective_from DESC,ec.id DESC",
                $employeeId,$asOfDate,$asOfDate
            )?:[];
        } catch (\Throwable $exception) {
            if (preg_match('/(unknown column|table .* doesn.t exist|base table or view not found)/i', $exception->getMessage())) {
                return [];
            }
            throw $exception;
        }
    }
    public function payroll(int $periodId,int $employeeId):?object{return $this->first($this->connection->run('SELECT * FROM hr_payrolls WHERE period_id=? AND employee_id=? LIMIT 1',$periodId,$employeeId));}
    public function attendanceMinutes(int $employeeId,string $from,string $to):int{$rows=$this->connection->run("SELECT COALESCE(SUM(a.effective_work_minutes),0) minutes FROM hr_attendances a LEFT JOIN hr_attendance_reviews v ON v.attendance_id=a.id WHERE a.employee_id=? AND a.work_date BETWEEN ? AND ? AND COALESCE(v.validity_status,'accepted')='accepted'",$employeeId,$from,$to);return (int)($rows[0]->minutes??0);}
    private function first(mixed $rows):?object{$row=is_array($rows)?($rows[0]??null):null;return is_object($row)?$row:(is_array($row)?(object)$row:null);}
}
