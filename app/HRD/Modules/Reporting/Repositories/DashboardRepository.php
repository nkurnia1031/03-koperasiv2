<?php

declare(strict_types=1);

namespace app\HRD\Modules\Reporting\Repositories;

final class DashboardRepository
{
    public function __construct(private readonly object $connection){}
    public function summary(string $date):array
    {
        $active=(int)($this->connection->run("SELECT COUNT(*) total FROM hr_employees WHERE deleted_at IS NULL AND employment_status='active'")[0]->total??0);
        $attendance=$this->row("SELECT SUM(check_in_at IS NOT NULL) present, SUM(check_in_at IS NULL) absent, SUM(late_minutes>0) late FROM hr_attendances WHERE work_date=?",$date);
        $leave=(int)($this->connection->run("SELECT COUNT(*) total FROM hr_leave_requests WHERE status='approved' AND start_date<=? AND end_date>=?",$date,$date)[0]->total??0);
        $overtime=(int)($this->connection->run("SELECT COALESCE(SUM(actual_minutes),0) total FROM hr_overtime_requests WHERE work_date=? AND status IN ('approved','payroll_locked')",$date)[0]->total??0);
        $trips=(int)($this->connection->run("SELECT COUNT(*) total FROM hr_business_trips WHERE status IN ('approved','ongoing') AND start_date<=? AND end_date>=?",$date,$date)[0]->total??0);
        return ['active_employees'=>$active,'present'=>(int)($attendance->present??0),'absent'=>(int)($attendance->absent??0),'late'=>(int)($attendance->late??0),'on_leave'=>$leave,'overtime_minutes'=>$overtime,'business_trip'=>$trips];
    }
    public function attendance(string $from,string $to,int $limit=500):array{return $this->connection->run("SELECT a.work_date,e.employee_number,m.nama,a.check_in_at,a.check_out_at,a.late_minutes,a.early_leave_minutes,a.status,COALESCE(v.validity_status,'accepted') validity_status,v.reason invalid_reason FROM hr_attendances a JOIN hr_employees e ON e.id=a.employee_id JOIN anggota m ON m.idAnggota=e.idAnggota LEFT JOIN hr_attendance_reviews v ON v.attendance_id=a.id WHERE a.work_date BETWEEN ? AND ? ORDER BY a.work_date DESC,m.nama LIMIT ".max(1,min($limit,1000)),$from,$to)?:[];}
    private function row(string $sql,mixed ...$params):?object{$rows=$this->connection->run($sql,...$params);return is_array($rows)?($rows[0]??null):null;}
}
