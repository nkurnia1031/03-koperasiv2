<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Repositories;

final class BusinessTripRepository
{
    public function __construct(private readonly object $connection){}
    public function employee(int $actorId):?object{return $this->first($this->connection->run("SELECT e.*,a.nama FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota WHERE e.idAnggota=? AND e.deleted_at IS NULL AND e.employment_status='active' LIMIT 1",$actorId));}
    public function employeeById(int $employeeId):?object{return $this->first($this->connection->run("SELECT e.*,a.nama FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota WHERE e.id=? LIMIT 1",$employeeId));}
    public function trips(int $employeeId):array{return $this->connection->run('SELECT t.*,s.status settlement_status,s.total_expense,s.payable_to_employee,s.refundable_by_employee FROM hr_business_trips t LEFT JOIN hr_business_trip_settlements s ON s.trip_id=t.id WHERE t.employee_id=? ORDER BY t.start_date DESC,t.id DESC LIMIT 50',$employeeId)?:[];}
    public function trip(int $id,int $employeeId,bool $lock=false):?object{$sql='SELECT * FROM hr_business_trips WHERE id=? AND employee_id=? LIMIT 1';if($lock)$sql.=' FOR UPDATE';return $this->first($this->connection->run($sql,$id,$employeeId));}
    public function settlement(int $tripId,bool $lock=false):?object{$sql='SELECT * FROM hr_business_trip_settlements WHERE trip_id=? LIMIT 1';if($lock)$sql.=' FOR UPDATE';return $this->first($this->connection->run($sql,$tripId));}
    public function expenses(int $settlementId):array{return $this->connection->run('SELECT * FROM hr_business_trip_expenses WHERE settlement_id=? ORDER BY id ASC',$settlementId)?:[];}
    public function documents(int $tripId):array{return $this->connection->run('SELECT * FROM hr_business_trip_documents WHERE trip_id=? ORDER BY id ASC',$tripId)?:[];}
    public function costPlans(int $tripId):array{return $this->connection->run('SELECT * FROM hr_business_trip_cost_plans WHERE trip_id=? ORDER BY id ASC',$tripId)?:[];}
    private function first(mixed $rows):?object{$row=is_array($rows)?($rows[0]??null):null;return is_object($row)?$row:(is_array($row)?(object)$row:null);}
}
