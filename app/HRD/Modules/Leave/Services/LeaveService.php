<?php

declare(strict_types=1);

namespace app\HRD\Modules\Leave\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Leave\Repositories\LeaveRepository;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;

final class LeaveService
{
    public function __construct(private readonly object $connection, private readonly LeaveRepository $repository, private readonly TransactionManager $transactions, private readonly WorkflowService $workflow, private readonly ?LeaveCalculator $calculator=null) {}

    public function status(int $actorId): array
    {
        $employee=$this->repository->employee($actorId); if (!$employee) return ['employee'=>null,'balances'=>[],'requests'=>[]];
        $year=(int) date('Y');
        $balances=$this->connection->run('SELECT b.*, t.code type_code, t.name type_name FROM hr_leave_balances b JOIN hr_leave_types t ON t.id=b.leave_type_id WHERE b.employee_id=? AND b.year=? ORDER BY t.name', $employee->id, $year) ?: [];
        return ['employee'=>$employee,'balances'=>$balances,'requests'=>$this->repository->requests((int)$employee->id)];
    }

    public function submit(int $actorId, array $input): int
    {
        $employee=$this->repository->employee($actorId); if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $type=$this->repository->type((string)($input['leave_type']??'')); if (!$type) throw new HrValidationException('Jenis cuti tidak tersedia.', ['leave_type'=>['Pilih jenis cuti yang aktif.']]);
        $start=$this->date((string)($input['start_date']??'')); $end=$this->date((string)($input['end_date']??''));
        if ($start === null || $end === null || $start > $end) throw new HrValidationException('Rentang tanggal cuti tidak valid.', ['start_date'=>['Tanggal mulai dan selesai wajib valid.']]);
        if ($this->repository->overlaps((int)$employee->id,$start,$end)) throw new HrConflictException('Pengajuan cuti pada rentang tanggal tersebut sudah ada.');
        $locationId=null; $dates=($this->calculator??new LeaveCalculator())->workingDates($start,$end,fn(string $date):bool=>$this->repository->workday($date,$locationId));
        $days=count($dates); if ($days<1) throw new HrValidationException('Rentang tanggal tidak memiliki hari kerja.');
        $reason=trim((string)($input['reason']??'')); if ($reason==='') throw new HrValidationException('Alasan cuti wajib diisi.', ['reason'=>['Isi alasan pengajuan.']]);
        $year=(int) substr($start,0,4); $typeId=(int)$type->id;
        $requestId = (int)$this->transactions->run(function() use($employee,$type,$typeId,$year,$start,$end,$dates,$days,$reason):int {
            $policy=$this->repository->policy($typeId,(string)$employee->employment_type,$start); if (!$policy) throw new HrValidationException('Kebijakan saldo untuk jenis cuti ini belum tersedia.');
            $balance=$this->repository->balance((int)$employee->id,$typeId,$year,true);
            if (!$balance) { $this->connection->insert('hr_leave_balances',['employee_id'=>(int)$employee->id,'leave_type_id'=>$typeId,'year'=>$year,'earned'=>(float)$policy->entitlement_days]); $balance=$this->repository->balance((int)$employee->id,$typeId,$year,true); }
            $available=(float)$balance->opening+(float)$balance->earned+(float)$balance->adjusted-(float)$balance->used-(float)$balance->reserved;
            if ((int)$type->deducts_balance===1 && $available < $days) throw new HrValidationException('Saldo cuti tidak mencukupi.', ['leave_type'=>['Saldo tersedia '.number_format($available,2,',','.').' hari.']]);
            if ((int) $type->deducts_balance === 1) {
                $this->connection->update('hr_leave_balances',['reserved'=>(float)$balance->reserved+$days,'version'=>(int)$balance->version+1],['id'=>(int)$balance->id,'version'=>(int)$balance->version]);
            }
            $this->connection->insert('hr_leave_requests',['employee_id'=>(int)$employee->id,'leave_type_id'=>$typeId,'start_date'=>$start,'end_date'=>$end,'requested_days'=>$days,'reason'=>$reason,'status'=>'submitted','submitted_at'=>date('Y-m-d H:i:s')]);
            $requestId=(int)$this->connection->lastInsertId(); foreach($dates as $date) $this->connection->insert('hr_leave_days',['request_id'=>$requestId,'leave_date'=>$date,'portion'=>'full','minutes'=>480]);
            return $requestId;
        });
        try {
            $approvalId = $this->workflow->submit('leave', $requestId, $actorId);
            $this->connection->update('hr_leave_requests', ['approval_request_id' => $approvalId, 'status' => 'in_progress'], ['id' => $requestId]);
        } catch (\Throwable $exception) {
            // Approval gagal setelah transaksi saldo selesai: batalkan secara bisnis dan lepaskan reservasi.
            $this->cancel($actorId, $requestId);
            throw $exception;
        }
        return $requestId;
    }

    public function cancel(int $actorId,int $requestId):void
    {
        $employee = $this->repository->employee($actorId);
        if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');

        $this->transactions->run(function()use($employee,$requestId):void {
            $request = $this->repository->findRequest($requestId, (int) $employee->id, true);
            if (!$request) throw new HrValidationException('Pengajuan cuti tidak ditemukan.');
            if (!in_array($request->status, ['submitted','in_progress'], true)) {
                throw new HrConflictException('Pengajuan ini sudah diproses dan tidak dapat dibatalkan dari sini.');
            }

            $balance = (int) $request->deducts_balance === 1
                ? $this->repository->balance(
                    (int) $request->employee_id,
                    (int) $request->leave_type_id,
                    (int) substr((string) $request->start_date, 0, 4),
                    true
                )
                : null;
            if ($balance) {
                $this->connection->update('hr_leave_balances', [
                    'reserved' => max(0, (float) $balance->reserved - (float) $request->requested_days),
                    'version' => (int) $balance->version + 1,
                ], ['id' => (int) $balance->id, 'version' => (int) $balance->version]);
            }
            $this->connection->update('hr_leave_requests', [
                'status' => 'cancelled',
                'cancelled_at' => date('Y-m-d H:i:s'),
            ], ['id' => $requestId]);
        });
    }
    private function date(string $value):?string { $value=trim($value); if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))return null; [$y,$m,$d]=array_map('intval',explode('-',$value)); return checkdate($m,$d,$y)?$value:null; }
}
