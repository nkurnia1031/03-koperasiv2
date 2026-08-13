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
    public function components():array{return $this->connection->run('SELECT code,name,type,taxable,is_fixed,active FROM hr_salary_components WHERE deleted_at IS NULL ORDER BY type DESC,id')?:[];}
    public function activePolicy(string $date):?object{return $this->policy($date);}
    public function employees():array{return $this->connection->run("SELECT id,idAnggota,employee_number,base_salary,fixed_allowance,other_allowance,tax_status FROM hr_employees WHERE deleted_at IS NULL AND employment_status='active' ORDER BY id")?:[];}
    public function payroll(int $periodId,int $employeeId):?object{return $this->first($this->connection->run('SELECT * FROM hr_payrolls WHERE period_id=? AND employee_id=? LIMIT 1',$periodId,$employeeId));}
    public function attendanceMinutes(int $employeeId,string $from,string $to):int{$rows=$this->connection->run('SELECT COALESCE(SUM(effective_work_minutes),0) minutes FROM hr_attendances WHERE employee_id=? AND work_date BETWEEN ? AND ?',$employeeId,$from,$to);return (int)($rows[0]->minutes??0);}
    private function first(mixed $rows):?object{$row=is_array($rows)?($rows[0]??null):null;return is_object($row)?$row:(is_array($row)?(object)$row:null);}
}
