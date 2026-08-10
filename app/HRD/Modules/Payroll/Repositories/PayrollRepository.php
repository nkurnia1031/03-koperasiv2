<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Repositories;

final class PayrollRepository
{
    public function __construct(private readonly object $connection){}
    public function policy(string $date):?object{return $this->first($this->connection->run('SELECT * FROM hr_payroll_policies WHERE effective_from<=? AND (effective_until IS NULL OR effective_until>=?) ORDER BY effective_from DESC,version DESC LIMIT 1',$date,$date));}
    public function period(int $id,bool $lock=false):?object{$sql='SELECT * FROM hr_payroll_periods WHERE id=? LIMIT 1';if($lock)$sql.=' FOR UPDATE';return $this->first($this->connection->run($sql,$id));}
    public function periods():array{return $this->connection->run('SELECT * FROM hr_payroll_periods ORDER BY start_date DESC LIMIT 24')?:[];}
    public function employees():array{return $this->connection->run("SELECT id,idAnggota,employee_number,base_salary,fixed_allowance,other_allowance FROM hr_employees WHERE deleted_at IS NULL AND employment_status='active' ORDER BY id")?:[];}
    public function payroll(int $periodId,int $employeeId):?object{return $this->first($this->connection->run('SELECT * FROM hr_payrolls WHERE period_id=? AND employee_id=? LIMIT 1',$periodId,$employeeId));}
    private function first(mixed $rows):?object{$row=is_array($rows)?($rows[0]??null):null;return is_object($row)?$row:(is_array($row)?(object)$row:null);}
}
