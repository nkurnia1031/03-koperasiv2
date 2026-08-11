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
    public function requests(int $employeeId):array{return $this->connection->run('SELECT r.*,c.eligible_minutes,c.amount FROM hr_overtime_requests r LEFT JOIN hr_overtime_calculations c ON c.overtime_id=r.id WHERE r.employee_id=? ORDER BY r.work_date DESC,r.id DESC LIMIT 50',$employeeId)?:[];}
    public function orders(int $employeeId):array{return $this->connection->run('SELECT * FROM hr_overtime_orders WHERE employee_id=? ORDER BY work_date DESC,id DESC LIMIT 50',$employeeId)?:[];}
    public function activeOrder(int $employeeId,string $date):?object{return $this->first($this->connection->run("SELECT * FROM hr_overtime_orders WHERE employee_id=? AND work_date=? AND status='active' ORDER BY id DESC LIMIT 1",$employeeId,$date));}
    public function request(int $id,int $employeeId,bool $lock=false):?object{$sql='SELECT * FROM hr_overtime_requests WHERE id=? AND employee_id=? LIMIT 1';if($lock)$sql.=' FOR UPDATE';return $this->first($this->connection->run($sql,$id,$employeeId));}
    public function order(int $id,int $employeeId):?object{return $this->first($this->connection->run('SELECT * FROM hr_overtime_orders WHERE id=? AND employee_id=? LIMIT 1',$id,$employeeId));}
    public function orderExists(int $employeeId,string $date):bool{return !empty($this->connection->run('SELECT id FROM hr_overtime_orders WHERE employee_id=? AND work_date=? LIMIT 1',$employeeId,$date));}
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
    private function first(mixed $rows):?object{$row=is_array($rows)?($rows[0]??null):null;return is_object($row)?$row:(is_array($row)?(object)$row:null);}
}
