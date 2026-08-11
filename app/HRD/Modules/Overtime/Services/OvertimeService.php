<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Overtime\Repositories\OvertimeRepository;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;

final class OvertimeService
{
    public function __construct(private readonly object $connection,private readonly OvertimeRepository $repository,private readonly TransactionManager $transactions,private readonly WorkflowService $workflow,private readonly ?OvertimeCalculator $calculator=null){}
    public function status(int $actorId):array{$employee=$this->repository->employee($actorId);return ['employee'=>$employee,'requests'=>$employee?$this->repository->requests((int)$employee->id):[],'orders'=>$employee?$this->repository->orders((int)$employee->id):[]];}
    public function createOrder(int $actorId, array $input): int
    {
        $employeeId = (int)($input['employee_id'] ?? 0);
        $date = $this->date((string)($input['work_date'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        if ($employeeId <= 0 || !$date || $description === '') {
            throw new HrValidationException('Perintah lembur wajib berisi karyawan, tanggal, dan deskripsi.');
        }

        if (!$this->repository->employeeById($employeeId)) {
            throw new HrValidationException('Karyawan tujuan perintah lembur tidak ditemukan atau tidak aktif.');
        }

        if ($this->repository->orderExists($employeeId, $date)) {
            throw new HrConflictException('Perintah lembur untuk karyawan dan tanggal tersebut sudah ada.');
        }

        return (int)$this->transactions->run(function () use ($actorId, $employeeId, $date, $description): int {
            $this->connection->insert('hr_overtime_orders', [
                'order_number' => 'OTR-' . date('YmdHis') . '-' . random_int(100, 999),
                'employee_id' => $employeeId,
                'work_date' => $date,
                'description' => $description,
                'issued_by' => $actorId,
                'status' => 'active',
            ]);
            return (int)$this->connection->lastInsertId();
        });
    }
    public function submit(int $actorId,array $input):int
    {
        $employee=$this->repository->employee($actorId);if(!$employee)throw new HrValidationException('Profil karyawan aktif belum tersedia.');$date=$this->date((string)($input['work_date']??''));if(!$date)throw new HrValidationException('Tanggal lembur tidak valid.');$orderId=(int)($input['order_id']??0);$order=$orderId>0?$this->repository->order($orderId,(int)$employee->id):$this->repository->activeOrder((int)$employee->id,$date);if(!$order)throw new HrValidationException('Lembur hanya bisa diajukan jika ada perintah lembur resmi dari manajemen.');if($this->repository->overlap((int)$employee->id,$date))throw new HrConflictException('Pengajuan lembur pada tanggal tersebut sudah ada.');$attendance=$this->repository->attendance((int)$employee->id,$date);if(!$attendance)throw new HrValidationException('Lembur membutuhkan bukti absensi masuk dan pulang pada tanggal yang sama.');$reason=trim((string)($input['reason']??''));if($reason==='')throw new HrValidationException('Alasan lembur wajib diisi.');$plannedStart=$this->dateTime((string)($input['planned_start']??''));$plannedEnd=$this->dateTime((string)($input['planned_end']??''));if(!$plannedStart||!$plannedEnd||$plannedEnd<=$plannedStart)throw new HrValidationException('Jam rencana lembur tidak valid.');$rule=$this->repository->rule($date);if(!$rule)throw new HrValidationException('Aturan lembur belum tersedia.');

        $calculator = clone ($this->calculator ?? new OvertimeCalculator());

        $calcResult = $calculator->calculate((int)$attendance->overtime_evidence_minutes, 0, 0, (float)$rule->divisor, (float)$rule->multiplier, (int)$rule->rounding_minutes, $rule->minimum_minutes === null ? null : (int)$rule->minimum_minutes, $rule->maximum_minutes === null ? null : (int)$rule->maximum_minutes);
        $minutes = $calcResult['minutes'];

        $monthlyLimit = (int)($rule->maximum_minutes_per_month ?? 3600);
        $monthlyMinutes = $this->repository->monthlyMinutes((int)$employee->id, $date);

        if ($monthlyMinutes + $minutes > $monthlyLimit) {
            throw new HrValidationException(sprintf('Total jam lembur melebihi batas maksimal bulan ini (Batas: %d jam, Saat ini: %d jam, Pengajuan: %d jam).', (int)($monthlyLimit / 60), (int)($monthlyMinutes / 60), (int)($minutes / 60)));
        }

        $requestId=(int)$this->transactions->run(function()use($employee,$date,$plannedStart,$plannedEnd,$reason,$input,$attendance,$rule,$minutes,$order):int{$this->connection->insert('hr_overtime_requests',['request_number'=>'OT-'.date('YmdHis').'-'.random_int(100,999),'employee_id'=>(int)$employee->id,'order_id'=>(int)$order->id,'work_date'=>$date,'planned_start'=>$plannedStart,'planned_end'=>$plannedEnd,'actual_minutes'=>(int)$attendance->overtime_evidence_minutes,'reason'=>$reason,'project'=>trim((string)($input['project']??''))?:null,'evidence_notes'=>trim((string)($input['evidence_notes']??''))?:null,'attendance_id'=>(int)$attendance->id,'status'=>'submitted','submitted_at'=>date('Y-m-d H:i:s')]);$id=(int)$this->connection->lastInsertId();$this->connection->insert('hr_overtime_calculations',['overtime_id'=>$id,'rule_snapshot'=>json_encode($rule,JSON_UNESCAPED_UNICODE),'eligible_minutes'=>$minutes,'base_amount'=>0,'amount'=>0,'calculated_at'=>date('Y-m-d H:i:s'),'calculation_version'=>'hrd-overtime-v1']);return $id;});try{$approval=$this->workflow->submit('overtime',$requestId,$actorId);$this->connection->update('hr_overtime_requests',['approval_request_id'=>$approval,'status'=>'in_approval'],['id'=>$requestId]);}catch(\Throwable $exception){$this->connection->update('hr_overtime_requests',['status'=>'cancelled','cancelled_at'=>date('Y-m-d H:i:s')],['id'=>$requestId]);throw $exception;}return $requestId;
    }
    public function cancel(int $actorId,int $id):void{$request=$this->repository->request($id,$actorId,true);if(!$request)throw new HrValidationException('Pengajuan lembur tidak ditemukan.');if(!in_array($request->status,['draft','submitted','in_approval'],true))throw new HrConflictException('Pengajuan lembur sudah diproses dan tidak dapat dibatalkan.');$this->connection->update('hr_overtime_requests',['status'=>'cancelled','cancelled_at'=>date('Y-m-d H:i:s')],['id'=>$id]);}
    private function date(string $value):?string{return preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)&&checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))?$value:null;}
    private function dateTime(string $value):?string{$value=str_replace('T',' ',$value);return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/',$value)?$value.':00':null;}
}
