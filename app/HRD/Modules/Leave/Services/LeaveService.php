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
        return ['employee'=>$employee,'types'=>$this->repository->activeTypes(),'balances'=>$balances,'requests'=>$this->repository->requests((int)$employee->id),'permissions'=>$this->repository->permissions((int)$employee->id)];
    }

    public function preview(int $actorId, array $input): array
    {
        $employee=$this->repository->employee($actorId); if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $type=$this->repository->type((string)($input['leave_type']??'')); if (!$type) throw new HrValidationException('Jenis cuti tidak tersedia.', ['leave_type'=>['Pilih jenis cuti yang aktif.']]);
        $start=$this->date((string)($input['start_date']??'')); $end=$this->date((string)($input['end_date']??''));
        if ($start === null || $end === null || $start > $end) throw new HrValidationException('Rentang tanggal cuti tidak valid.', ['start_date'=>['Tanggal mulai dan selesai wajib valid.']]);
        $dates=($this->calculator??new LeaveCalculator())->workingDates($start,$end,fn(string $date):bool=>$this->repository->workday($date,null));
        $days=count($dates); $policy=$this->repository->policy((int)$type->id,(string)$employee->employment_type,$start); $balance=$policy && (int)$type->deducts_balance===1 ? $this->repository->balance((int)$employee->id,(int)$type->id,(int)substr($start,0,4)) : null;
        $available=$policy && (int)$type->deducts_balance===1 ? ($balance ? (float)$balance->opening+(float)$balance->earned+(float)$balance->adjusted-(float)$balance->used-(float)$balance->reserved : (float)$policy->entitlement_days) : null;
        return ['leave_type'=>(string)$type->code,'working_days'=>$days,'requires_attachment'=>(int)$type->requires_attachment===1,'deducts_balance'=>(int)$type->deducts_balance===1,'balance_available'=>$available,'balance_after_request'=>$available===null?null:$available-$days,'policy_available'=>$policy!==null];
    }

    public function submit(int $actorId, array $input, ?array $attachment=null): int
    {
        $employee=$this->repository->employee($actorId); if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $type=$this->repository->type((string)($input['leave_type']??'')); if (!$type) throw new HrValidationException('Jenis cuti tidak tersedia.', ['leave_type'=>['Pilih jenis cuti yang aktif.']]);
        $start=$this->date((string)($input['start_date']??'')); $end=$this->date((string)($input['end_date']??''));
        if ($start === null || $end === null || $start > $end) throw new HrValidationException('Rentang tanggal cuti tidak valid.', ['start_date'=>['Tanggal mulai dan selesai wajib valid.']]);
        if ($this->repository->overlaps((int)$employee->id,$start,$end)) throw new HrConflictException('Pengajuan cuti pada rentang tanggal tersebut sudah ada.');
        $locationId=null; $dates=($this->calculator??new LeaveCalculator())->workingDates($start,$end,fn(string $date):bool=>$this->repository->workday($date,$locationId));
        $days=count($dates); if ($days<1) throw new HrValidationException('Rentang tanggal tidak memiliki hari kerja.');
        $reason=trim((string)($input['reason']??'')); if ($reason==='') throw new HrValidationException('Alasan cuti wajib diisi.', ['reason'=>['Isi alasan pengajuan.']]);
        $attachmentPath=$this->storeAttachment($attachment,'leave',(int)$employee->id,(int)$type->requires_attachment===1);
        $year=(int) substr($start,0,4); $typeId=(int)$type->id;
        $requestId = (int)$this->transactions->run(function() use($employee,$type,$typeId,$year,$start,$end,$dates,$days,$reason,$attachmentPath):int {
            $policy=$this->repository->policy($typeId,(string)$employee->employment_type,$start); if (!$policy) throw new HrValidationException('Kebijakan saldo untuk jenis cuti ini belum tersedia.');
            $balance=$this->repository->balance((int)$employee->id,$typeId,$year,true);
            if (!$balance) { $this->connection->insert('hr_leave_balances',['employee_id'=>(int)$employee->id,'leave_type_id'=>$typeId,'year'=>$year,'earned'=>(float)$policy->entitlement_days]); $balance=$this->repository->balance((int)$employee->id,$typeId,$year,true); }
            $available=(float)$balance->opening+(float)$balance->earned+(float)$balance->adjusted-(float)$balance->used-(float)$balance->reserved;
            if ((int)$type->deducts_balance===1 && $available < $days) throw new HrValidationException('Saldo cuti tidak mencukupi.', ['leave_type'=>['Saldo tersedia '.number_format($available,2,',','.').' hari.']]);
            if ((int) $type->deducts_balance === 1) {
                $this->connection->update('hr_leave_balances',['reserved'=>(float)$balance->reserved+$days,'version'=>(int)$balance->version+1],['id'=>(int)$balance->id,'version'=>(int)$balance->version]);
            }
            $this->connection->insert('hr_leave_requests',['employee_id'=>(int)$employee->id,'leave_type_id'=>$typeId,'start_date'=>$start,'end_date'=>$end,'requested_days'=>$days,'reason'=>$reason,'attachment_path'=>$attachmentPath,'status'=>'submitted','submitted_at'=>date('Y-m-d H:i:s')]);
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

    public function submitPermission(int $actorId, array $input, ?array $attachment=null): int
    {
        $employee=$this->repository->employee($actorId); if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $kind=strtolower(trim((string)($input['kind']??''))); if ($kind==='early') $kind='early_leave'; if (!in_array($kind,['late','early_leave','absent'],true)) throw new HrValidationException('Jenis izin tidak valid.', ['kind'=>['Pilih jenis izin.']]);
        $date=$this->date((string)($input['permission_date']??'')); if ($date===null) throw new HrValidationException('Tanggal izin tidak valid.', ['permission_date'=>['Isi tanggal izin.']]);
        if ($this->repository->permissionOverlaps((int)$employee->id,$date)) throw new HrConflictException('Pengajuan izin pada tanggal tersebut sudah ada.');
        $start=$this->datetime((string)($input['start_at']??'')); $end=$this->datetime((string)($input['end_at']??''));
        if ($kind==='late' && $start===null) throw new HrValidationException('Jam datang wajib diisi untuk izin terlambat.', ['start_at'=>['Isi jam datang.']]);
        if ($kind==='early_leave' && $end===null) throw new HrValidationException('Jam pulang wajib diisi untuk izin pulang cepat.', ['end_at'=>['Isi jam pulang.']]);
        if ($start!==null && $end!==null && $start>$end) throw new HrValidationException('Rentang jam izin tidak valid.');
        $reason=trim((string)($input['permission_reason']??$input['reason']??'')); if ($reason==='') throw new HrValidationException('Alasan izin wajib diisi.', ['permission_reason'=>['Isi alasan pengajuan.']]);
        $attachmentPath=$this->storeAttachment($attachment,'permission',(int)$employee->id,false);
        $requestId=(int)$this->transactions->run(function()use($employee,$kind,$date,$start,$end,$reason,$attachmentPath):int{
            $this->connection->insert('hr_permission_requests',['employee_id'=>(int)$employee->id,'kind'=>$kind,'permission_date'=>$date,'start_at'=>$start,'end_at'=>$end,'reason'=>$reason,'attachment_path'=>$attachmentPath,'status'=>'submitted','submitted_at'=>date('Y-m-d H:i:s')]);
            return (int)$this->connection->lastInsertId();
        });
        try { $approvalId=$this->workflow->submit('permission',$requestId,$actorId); $this->connection->update('hr_permission_requests',['approval_request_id'=>$approvalId,'status'=>'in_progress'],['id'=>$requestId]); }
        catch (\Throwable $exception) { $this->cancelPermission($actorId,$requestId); throw $exception; }
        return $requestId;
    }

    public function cancelPermission(int $actorId,int $requestId):void
    {
        $employee=$this->repository->employee($actorId); if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $this->transactions->run(function()use($employee,$requestId):void{$request=$this->repository->findPermission($requestId,(int)$employee->id,true);if(!$request)throw new HrValidationException('Pengajuan izin tidak ditemukan.');if(!in_array($request->status,['submitted','in_progress'],true))throw new HrConflictException('Pengajuan izin ini sudah diproses dan tidak dapat dibatalkan.');$this->connection->update('hr_permission_requests',['status'=>'cancelled','cancelled_at'=>date('Y-m-d H:i:s')],['id'=>$requestId]);});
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
    private function datetime(string $value):?string { $value=trim($value); if($value==='')return null; $time=\DateTimeImmutable::createFromFormat('Y-m-d\\TH:i',$value); return $time&&$time->format('Y-m-d\\TH:i')===$value?$time->format('Y-m-d H:i:s'):null; }
    private function storeAttachment(?array $file,string $scope,int $employeeId,bool $required):?string
    {
        if (!is_array($file) || (($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)) { if($required)throw new HrValidationException('Lampiran wajib diunggah untuk jenis cuti ini.', ['attachment'=>['Pilih PDF, JPG, JPEG, atau PNG.']]); return null; }
        if (($file['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK) throw new HrValidationException('Lampiran gagal diunggah.');
        if ((int)($file['size']??0)<=0 || (int)$file['size']>5*1024*1024) throw new HrValidationException('Ukuran lampiran maksimal 5 MB.', ['attachment'=>['Ukuran file maksimal 5 MB.']]);
        $tmp=(string)($file['tmp_name']??''); if($tmp===''||!is_uploaded_file($tmp))throw new HrValidationException('Lampiran tidak valid.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($tmp); $map=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png']; if(!isset($map[$mime]))throw new HrValidationException('Lampiran hanya boleh PDF, JPG, JPEG, atau PNG.', ['attachment'=>['Format file tidak didukung.']]);
        $dir=dirname(__DIR__,5).'/upload/hrd/leave/'.$scope; if(!is_dir($dir)&&!mkdir($dir,0775,true)&&!is_dir($dir))throw new HrValidationException('Folder lampiran belum dapat dibuat.');
        $filename='employee-'.$employeeId.'-'.bin2hex(random_bytes(8)).'.'.$map[$mime]; if(!move_uploaded_file($tmp,$dir.'/'.$filename))throw new HrValidationException('Lampiran belum dapat disimpan.');
        return 'upload/hrd/leave/'.$scope.'/'.$filename;
    }
}
