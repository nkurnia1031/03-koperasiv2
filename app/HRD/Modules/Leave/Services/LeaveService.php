<?php

declare(strict_types=1);

namespace app\HRD\Modules\Leave\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Leave\Repositories\LeaveRepository;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;

final class LeaveService
{
    public function __construct(private readonly object $connection, private readonly LeaveRepository $repository, private readonly TransactionManager $transactions, private readonly WorkflowService $workflow, private readonly ?LeaveCalculator $calculator=null, private readonly ?PermissionGate $gate=null) {}

    public function status(int $actorId): array
    {
        $employee=$this->repository->employee($actorId); if (!$employee) return ['employee'=>null,'balances'=>[],'requests'=>[]];
        $year=(int) date('Y');
        $balances=$this->connection->run('SELECT b.*, t.code type_code, t.name type_name FROM hr_leave_balances b JOIN hr_leave_types t ON t.id=b.leave_type_id WHERE b.employee_id=? AND b.year=? AND t.active=1 AND t.deleted_at IS NULL ORDER BY t.name', $employee->id, $year) ?: [];
        return ['employee'=>$employee,'types'=>$this->repository->activeTypes(),'balances'=>$balances,'requests'=>$this->repository->requests((int)$employee->id),'permissions'=>$this->repository->permissions((int)$employee->id)];
    }

    public function preview(int $actorId, array $input): array
    {
        $employee=$this->repository->employee($actorId); if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $type=$this->repository->type((string)($input['leave_type']??'')); if (!$type) throw new HrValidationException('Jenis cuti tidak tersedia.', ['leave_type'=>['Pilih jenis cuti yang aktif.']]);
        $start=$this->date((string)($input['start_date']??'')); $end=$this->date((string)($input['end_date']??''));
        if ($start === null || $end === null || $start > $end) throw new HrValidationException('Rentang tanggal cuti tidak valid.', ['start_date'=>['Tanggal mulai dan selesai wajib valid.']]);
        $dates=($this->calculator??new LeaveCalculator())->workingDates($start,$end,fn(string $date):bool=>$this->repository->workday($date,null));
        $days=count($dates); $deducts=(int)$type->deducts_balance===1; $policy=$deducts ? $this->repository->policy((int)$type->id,(string)$employee->employment_type,$start) : null; $balance=$policy && $deducts ? $this->repository->balance((int)$employee->id,(int)$type->id,(int)substr($start,0,4)) : null;
        $available=$policy && $deducts ? ($balance ? (float)$balance->opening+(float)$balance->earned+(float)$balance->adjusted-(float)$balance->used-(float)$balance->reserved : (float)$policy->entitlement_days) : null;
        return ['leave_type'=>(string)$type->code,'working_days'=>$days,'is_paid'=>(int)($type->is_paid??1)===1,'requires_attachment'=>(int)$type->requires_attachment===1,'deducts_balance'=>$deducts,'balance_available'=>$available,'balance_after_request'=>$available===null?null:$available-$days,'policy_available'=>!$deducts || $policy!==null];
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
            if ((int) $type->deducts_balance === 1) {
                $policy=$this->repository->policy($typeId,(string)$employee->employment_type,$start); if (!$policy) throw new HrValidationException('Kebijakan saldo untuk jenis cuti ini belum tersedia.');
                $balance=$this->repository->balance((int)$employee->id,$typeId,$year,true);
                if (!$balance) { $this->connection->insert('hr_leave_balances',['employee_id'=>(int)$employee->id,'leave_type_id'=>$typeId,'year'=>$year,'earned'=>(float)$policy->entitlement_days]); $balance=$this->repository->balance((int)$employee->id,$typeId,$year,true); }
                $available=(float)$balance->opening+(float)$balance->earned+(float)$balance->adjusted-(float)$balance->used-(float)$balance->reserved;
                if ($available < $days) throw new HrValidationException('Saldo cuti tidak mencukupi.', ['leave_type'=>['Saldo tersedia '.number_format($available,2,',','.').' hari.']]);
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
        $kind=strtolower(trim((string)($input['kind']??''))); if ($kind==='early') $kind='early_leave'; if ($kind==='absent') $kind='unpaid'; if (!in_array($kind,['late','early_leave','sick','unpaid'],true)) throw new HrValidationException('Jenis izin tidak valid.', ['kind'=>['Pilih jenis izin.']]);
        $date=$this->date((string)($input['permission_date']??'')); if ($date===null) throw new HrValidationException('Tanggal izin tidak valid.', ['permission_date'=>['Isi tanggal izin.']]);
        if ($this->repository->permissionOverlaps((int)$employee->id,$date)) throw new HrConflictException('Pengajuan izin pada tanggal tersebut sudah ada.');
        $start=$this->datetimeForDate($date,(string)($input['start_at']??'')); $end=$this->datetimeForDate($date,(string)($input['end_at']??''));
        if ($kind==='late' && $start===null) throw new HrValidationException('Jam datang wajib diisi untuk izin terlambat.', ['start_at'=>['Isi jam datang.']]);
        if ($kind==='early_leave' && $end===null) throw new HrValidationException('Jam pulang wajib diisi untuk izin pulang cepat.', ['end_at'=>['Isi jam pulang.']]);
        if (in_array($kind, ['sick', 'unpaid'], true)) { $start = null; $end = null; }
        if ($start!==null && $end!==null && $start>$end) throw new HrValidationException('Rentang jam izin tidak valid.');
        $reason=trim((string)($input['permission_reason']??$input['reason']??'')); if ($reason==='') throw new HrValidationException('Alasan izin wajib diisi.', ['permission_reason'=>['Isi alasan pengajuan.']]);
        $attachmentPath=$this->storeAttachment($attachment,'permission',(int)$employee->id,false);
        $requestId=(int)$this->transactions->run(function()use($employee,$kind,$date,$start,$end,$reason,$attachmentPath):int{
            $this->connection->insert('hr_permission_requests',['employee_id'=>(int)$employee->id,'kind'=>$kind,'permission_date'=>$date,'start_at'=>$start,'end_at'=>$end,'reason'=>$reason,'attachment_path'=>$attachmentPath,'status'=>'submitted','payroll_status'=>'pending','submitted_at'=>date('Y-m-d H:i:s')]);
            return (int)$this->connection->lastInsertId();
        });
        try { $approvalId=$this->workflow->submit('permission',$requestId,$actorId); $this->connection->update('hr_permission_requests',['approval_request_id'=>$approvalId,'status'=>'in_progress'],['id'=>$requestId]); }
        catch (\Throwable $exception) { $this->cancelPermission($actorId,$requestId); throw $exception; }
        return $requestId;
    }

    public function updateLeave(int $actorId, int $requestId, array $input, ?array $attachment = null): void
    {
        $employee = $this->repository->employee($actorId);
        if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $request = $this->repository->findRequest($requestId, (int) $employee->id, true);
        if (!$request) throw new HrValidationException('Pengajuan cuti tidak ditemukan.');
        $this->assertEditable($request->status, (int) ($request->approval_request_id ?? 0), 'Pengajuan cuti sudah masuk proses approval dan tidak dapat diedit.');

        $type = $this->repository->type((string) ($input['leave_type'] ?? ''));
        if (!$type) throw new HrValidationException('Jenis cuti tidak tersedia.', ['leave_type' => ['Pilih jenis cuti yang aktif.']]);
        $start = $this->date((string) ($input['start_date'] ?? ''));
        $end = $this->date((string) ($input['end_date'] ?? ''));
        if ($start === null || $end === null || $start > $end) throw new HrValidationException('Rentang tanggal cuti tidak valid.', ['start_date' => ['Tanggal mulai dan selesai wajib valid.']]);
        if ($this->repository->leaveOverlapsExcept((int) $employee->id, $start, $end, $requestId)) throw new HrConflictException('Pengajuan cuti pada rentang tanggal tersebut sudah ada.');
        $dates = ($this->calculator ?? new LeaveCalculator())->workingDates($start, $end, fn (string $date): bool => $this->repository->workday($date, null));
        $days = count($dates);
        if ($days < 1) throw new HrValidationException('Rentang tanggal tidak memiliki hari kerja.');
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reason === '') throw new HrValidationException('Alasan cuti wajib diisi.', ['reason' => ['Isi alasan pengajuan.']]);
        $attachmentPath = $this->storeAttachment($attachment, 'leave', (int) $employee->id, (int) $type->requires_attachment === 1 && empty($request->attachment_path));
        $attachmentPath = $attachmentPath ?: ($request->attachment_path ?: null);
        $oldTypeId = (int) $request->leave_type_id;
        $oldYear = (int) substr((string) $request->start_date, 0, 4);
        $typeId = (int) $type->id;
        $year = (int) substr($start, 0, 4);
        $this->transactions->run(function () use ($actorId, $employee, $request, $type, $typeId, $year, $oldTypeId, $oldYear, $start, $end, $dates, $days, $reason, $attachmentPath, $requestId): void {
            $oldBalance = (int) $request->deducts_balance === 1 ? $this->repository->balance((int) $employee->id, $oldTypeId, $oldYear, true) : null;
            if ($oldBalance && (float) $request->requested_days > 0) {
                $this->connection->update('hr_leave_balances', ['reserved' => max(0, (float) $oldBalance->reserved - (float) $request->requested_days), 'version' => (int) $oldBalance->version + 1], ['id' => (int) $oldBalance->id, 'version' => (int) $oldBalance->version]);
            }
            if ((int) $type->deducts_balance === 1) {
                $policy = $this->repository->policy($typeId, (string) $employee->employment_type, $start);
                if (!$policy) throw new HrValidationException('Kebijakan saldo untuk jenis cuti ini belum tersedia.');
                $balance = $this->repository->balance((int) $employee->id, $typeId, $year, true);
                if (!$balance) {
                    $this->connection->insert('hr_leave_balances', ['employee_id' => (int) $employee->id, 'leave_type_id' => $typeId, 'year' => $year, 'earned' => (float) $policy->entitlement_days]);
                    $balance = $this->repository->balance((int) $employee->id, $typeId, $year, true);
                }
                $available = (float) $balance->opening + (float) $balance->earned + (float) $balance->adjusted - (float) $balance->used - (float) $balance->reserved;
                if ($available < $days) throw new HrValidationException('Saldo cuti tidak mencukupi.', ['leave_type' => ['Saldo tersedia ' . number_format($available, 2, ',', '.') . ' hari.']]);
                $this->connection->update('hr_leave_balances', ['reserved' => (float) $balance->reserved + $days, 'version' => (int) $balance->version + 1], ['id' => (int) $balance->id, 'version' => (int) $balance->version]);
            }
            $this->connection->update('hr_leave_requests', ['leave_type_id' => $typeId, 'start_date' => $start, 'end_date' => $end, 'requested_days' => $days, 'reason' => $reason, 'attachment_path' => $attachmentPath], ['id' => $requestId]);
            $this->connection->delete('hr_leave_days', ['request_id' => $requestId]);
            foreach ($dates as $date) $this->connection->insert('hr_leave_days', ['request_id' => $requestId, 'leave_date' => $date, 'portion' => 'full', 'minutes' => 480]);
            $this->auditEdit($actorId, 'leave', $requestId, ['start_date' => $request->start_date, 'end_date' => $request->end_date, 'requested_days' => $request->requested_days, 'reason' => $request->reason], ['start_date' => $start, 'end_date' => $end, 'requested_days' => $days, 'reason' => $reason]);
        });
    }

    public function updatePermission(int $actorId, int $requestId, array $input, ?array $attachment = null): void
    {
        $employee = $this->repository->employee($actorId);
        if (!$employee) throw new HrValidationException('Profil karyawan aktif belum tersedia.');
        $request = $this->repository->findPermission($requestId, (int) $employee->id, true);
        if (!$request) throw new HrValidationException('Pengajuan izin tidak ditemukan.');
        $this->assertEditable($request->status, (int) ($request->approval_request_id ?? 0), 'Pengajuan izin sudah masuk proses approval dan tidak dapat diedit.');
        $kind = strtolower(trim((string) ($input['kind'] ?? '')));
        if ($kind === 'early') $kind = 'early_leave';
        if ($kind === 'absent') $kind = 'unpaid';
        if (!in_array($kind, ['late', 'early_leave', 'sick', 'unpaid'], true)) throw new HrValidationException('Jenis izin tidak valid.', ['kind' => ['Pilih jenis izin.']]);
        $date = $this->date((string) ($input['permission_date'] ?? ''));
        if ($date === null) throw new HrValidationException('Tanggal izin tidak valid.', ['permission_date' => ['Isi tanggal izin.']]);
        if ($this->repository->permissionOverlapsExcept((int) $employee->id, $date, $requestId)) throw new HrConflictException('Pengajuan izin pada tanggal tersebut sudah ada.');
        $start = $this->datetimeForDate($date, (string) ($input['start_at'] ?? ''));
        $end = $this->datetimeForDate($date, (string) ($input['end_at'] ?? ''));
        if ($kind === 'late' && $start === null) throw new HrValidationException('Jam datang wajib diisi untuk izin terlambat.', ['start_at' => ['Isi jam datang.']]);
        if ($kind === 'early_leave' && $end === null) throw new HrValidationException('Jam pulang wajib diisi untuk izin pulang cepat.', ['end_at' => ['Isi jam pulang.']]);
        if (in_array($kind, ['sick', 'unpaid'], true)) { $start = null; $end = null; }
        if ($start !== null && $end !== null && $start > $end) throw new HrValidationException('Rentang jam izin tidak valid.');
        $reason = trim((string) ($input['permission_reason'] ?? $input['reason'] ?? ''));
        if ($reason === '') throw new HrValidationException('Alasan izin wajib diisi.', ['permission_reason' => ['Isi alasan pengajuan.']]);
        $attachmentPath = $this->storeAttachment($attachment, 'permission', (int) $employee->id, false) ?: ($request->attachment_path ?: null);
        $this->transactions->run(function () use ($request, $requestId, $kind, $date, $start, $end, $reason, $attachmentPath, $actorId): void {
            $this->connection->update('hr_permission_requests', ['kind' => $kind, 'permission_date' => $date, 'start_at' => $start, 'end_at' => $end, 'reason' => $reason, 'attachment_path' => $attachmentPath], ['id' => $requestId]);
            $this->auditEdit($actorId, 'permission', $requestId, ['kind' => $request->kind, 'permission_date' => $request->permission_date, 'reason' => $request->reason], ['kind' => $kind, 'permission_date' => $date, 'reason' => $reason]);
        });
    }

    public function management(int $actorId, string $month): array
    {
        $this->assertManagement($actorId);
        $month = preg_match('/^\d{4}-\d{2}$/', $month) ? $month : date('Y-m');
        return ['month' => $month, 'annual_policy' => $this->repository->annualPolicy($month . '-01'), 'rows' => $this->repository->managementRows($month)];
    }

    public function managementEmployeeSummary(int $actorId, int $employeeId, string $requestType, string $period): array
    {
        $this->assertManagement($actorId);
        if (!in_array($requestType, ['leave', 'permission'], true) || $employeeId < 1) {
            throw new HrValidationException('Ringkasan pengajuan tidak valid.');
        }
        $employee = $this->repository->managementEmployee($employeeId);
        if (!$employee) throw new HrValidationException('Karyawan tidak ditemukan.');

        if ($requestType === 'leave') {
            $year = (int) $period;
            if ($year < 2000 || $year > 2100) throw new HrValidationException('Tahun ringkasan tidak valid.');
            $rows = $this->repository->managementLeaveHistory($employeeId, $year);
            return ['request_type' => 'leave', 'period' => (string) $year, 'employee' => $employee, 'rows' => $rows, 'summary' => $this->summary($rows, true)];
        }

        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) ? $period : '';
        if ($month === '') throw new HrValidationException('Bulan ringkasan tidak valid.');
        $rows = $this->repository->managementPermissionHistory($employeeId, $month);
        return ['request_type' => 'permission', 'period' => $month, 'employee' => $employee, 'rows' => $rows, 'summary' => $this->summary($rows, false)];
    }

    /** @param list<object> $rows */
    private function summary(array $rows, bool $leave): array
    {
        $summary = ['total_requests' => count($rows), 'approved' => 0, 'rejected' => 0, 'pending' => 0, 'total_days' => 0.0, 'total_hours' => 0.0];
        foreach ($rows as $row) {
            $status = strtolower((string) ($row->status ?? ''));
            if ($status === 'approved') $summary['approved']++;
            elseif ($status === 'rejected') $summary['rejected']++;
            else $summary['pending']++;
            $amount = (float) ($row->amount ?? 0);
            if ($leave || (($row->amount_unit ?? '') === 'Hari')) $summary['total_days'] += $amount;
            else $summary['total_hours'] += $amount;
        }
        $summary['total_days'] = round($summary['total_days'], 2);
        $summary['total_hours'] = round($summary['total_hours'], 2);
        return $summary;
    }

    public function saveAnnualPolicy(int $actorId, array $input): void
    {
        $this->assertManagement($actorId);
        $days = (float) ($input['entitlement_days'] ?? 0);
        if ($days < 0 || $days > 365) throw new HrValidationException('Batas cuti tahunan harus antara 0 sampai 365 hari.');
        $effective = $this->date((string) ($input['effective_from'] ?? ''));
        if ($effective === null) throw new HrValidationException('Tanggal mulai kebijakan tidak valid.');
        $type = $this->repository->type('annual');
        if (!$type) throw new HrValidationException('Jenis cuti tahunan belum tersedia.');
        $this->transactions->run(function () use ($type, $days, $effective): void {
            $this->connection->run("UPDATE hr_leave_policies SET effective_until=DATE_SUB(?, INTERVAL 1 DAY) WHERE leave_type_id=? AND employment_type IS NULL AND active=1 AND effective_from<? AND (effective_until IS NULL OR effective_until>=?)", $effective, (int) $type->id, $effective, $effective);
            $same = $this->connection->run('SELECT id FROM hr_leave_policies WHERE leave_type_id=? AND employment_type IS NULL AND effective_from=? LIMIT 1', (int) $type->id, $effective);
            if (is_array($same) && isset($same[0])) {
                $this->connection->update('hr_leave_policies', ['entitlement_days' => $days, 'active' => 1, 'effective_until' => null], ['id' => (int) $same[0]->id]);
                return;
            }
            $this->connection->insert('hr_leave_policies', ['leave_type_id' => (int) $type->id, 'employment_type' => null, 'entitlement_days' => $days, 'carry_limit' => 0, 'effective_from' => $effective, 'effective_until' => null, 'active' => 1]);
        });
    }

    public function decideManagement(int $actorId, string $requestType, int $approvalRequestId, string $decision, ?string $note = null): void
    {
        $permission = $requestType === 'permission' ? 'hrd.permission.manage' : 'hrd.leave.manage';
        $this->gate?->assertAllowed($actorId, $permission);
        if (!in_array($requestType, ['leave', 'permission'], true) || $approvalRequestId < 1) throw new HrValidationException('Pengajuan approval tidak valid.');
        $this->workflow->decide($approvalRequestId, $actorId, $decision, $note);
    }

    /** @param list<int> $approvalRequestIds */
    public function bulkDecideManagement(int $actorId, string $requestType, array $approvalRequestIds, string $decision, ?string $note = null): int
    {
        $count = 0;
        foreach (array_values(array_unique(array_map('intval', $approvalRequestIds))) as $id) {
            if ($id < 1) continue;
            $this->decideManagement($actorId, $requestType, $id, $decision, $note);
            $count++;
        }
        if ($count < 1) throw new HrValidationException('Pilih minimal satu pengajuan.');
        return $count;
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
    /** @return list<array<string,mixed>> */
    public function leaveTypes(int $actorId): array
    {
        $this->assertLeaveTypeManage($actorId);
        return array_map(fn (object $row): array => $this->formatLeaveType($row), $this->repository->allTypes());
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public function saveLeaveType(int $actorId, array $input): array
    {
        $this->assertLeaveTypeManage($actorId);

        $id = (int) ($input['id'] ?? 0);
        $existing = $id > 0 ? $this->repository->findTypeById($id) : null;
        if ($id > 0 && $existing === null) {
            throw new HrValidationException('Jenis cuti tidak ditemukan.');
        }

        $code = strtolower(trim((string) ($input['code'] ?? ($existing->code ?? ''))));
        if (!preg_match('/^[a-z][a-z0-9_]{1,59}$/', $code)) {
            throw new HrValidationException('Kode jenis cuti tidak valid.', ['code' => ['Gunakan 2-60 huruf kecil, angka, atau garis bawah dan diawali huruf.']]);
        }
        $name = trim((string) ($input['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            throw new HrValidationException('Nama jenis cuti wajib diisi (2-120 karakter).', ['name' => ['Isi nama jenis cuti 2-120 karakter.']]);
        }
        $category = strtolower(trim((string) ($input['category'] ?? ($existing->category ?? 'special'))));
        if (!in_array($category, ['annual', 'special', 'unpaid', 'sick'], true)) {
            throw new HrValidationException('Kategori jenis cuti tidak valid.', ['category' => ['Pilih annual, special, unpaid, atau sick.']]);
        }
        $defaultDaysRaw = $input['default_days'] ?? ($existing->default_days ?? 0);
        if (!is_numeric($defaultDaysRaw)) {
            throw new HrValidationException('Kuota default harus berupa angka.', ['default_days' => ['Masukkan angka 0 sampai 365.']]);
        }
        $defaultDays = round((float) $defaultDaysRaw, 2);
        if ($defaultDays < 0 || $defaultDays > 365) {
            throw new HrValidationException('Kuota default harus antara 0 sampai 365 hari.', ['default_days' => ['Rentang kuota adalah 0 sampai 365 hari.']]);
        }
        $isPaid = $this->flag($input, 'is_paid', $existing ? (int) ($existing->is_paid ?? 1) === 1 : true);
        $deductsBalance = $this->flag($input, 'deducts_balance', $existing ? (int) $existing->deducts_balance === 1 : false);
        $requiresAttachment = $this->flag($input, 'requires_attachment', $existing ? (int) $existing->requires_attachment === 1 : false);
        $active = $this->flag($input, 'active', $existing ? (int) $existing->active === 1 : true);

        if ($this->repository->findTypeByCode($code, $existing ? (int) $existing->id : null) !== null) {
            throw new HrValidationException('Kode jenis cuti sudah digunakan.', ['code' => ['Gunakan kode lain yang unik.']]);
        }

        $payload = [
            'code' => $code,
            'name' => $name,
            'category' => $category,
            'default_days' => $defaultDays,
            'requires_attachment' => $requiresAttachment,
            'deducts_balance' => $deductsBalance,
            'is_paid' => $isPaid,
            'active' => $active,
        ];

        $savedId = (int) $this->transactions->run(function () use ($actorId, $existing, $payload): int {
            if ($existing !== null) {
                $before = $this->formatLeaveType($existing);
                $this->connection->update('hr_leave_types', $payload, ['id' => (int) $existing->id]);
                $after = array_merge(['id' => (int) $existing->id], $payload);
                $this->auditLeaveType($actorId, 'hr.leave_type.updated', (int) $existing->id, $before, $after);
                return (int) $existing->id;
            }

            $this->connection->insert('hr_leave_types', $payload);
            $newId = (int) $this->connection->lastInsertId();
            if ($payload['deducts_balance'] === 1 && $payload['default_days'] > 0) {
                $this->connection->insert('hr_leave_policies', [
                    'leave_type_id' => $newId,
                    'employment_type' => null,
                    'entitlement_days' => $payload['default_days'],
                    'carry_limit' => 0,
                    'effective_from' => date('Y-01-01'),
                    'effective_until' => null,
                    'active' => 1,
                ]);
            }
            $after = array_merge(['id' => $newId], $payload);
            $this->auditLeaveType($actorId, 'hr.leave_type.created', $newId, null, $after);
            return $newId;
        });

        $saved = $this->repository->findTypeById($savedId);
        return $saved ? $this->formatLeaveType($saved) : array_merge(['id' => $savedId], $payload);
    }

    /** @return array<string,mixed> */
    public function toggleLeaveType(int $actorId, int $typeId, bool $active): array
    {
        $this->assertLeaveTypeManage($actorId);
        if ($typeId < 1) {
            throw new HrValidationException('Jenis cuti tidak valid.');
        }
        $existing = $this->repository->findTypeById($typeId);
        if ($existing === null) {
            throw new HrValidationException('Jenis cuti tidak ditemukan.');
        }

        $nextActive = $active ? 1 : 0;
        $before = $this->formatLeaveType($existing);
        $after = array_merge($before, ['active' => $nextActive]);

        $this->transactions->run(function () use ($actorId, $typeId, $nextActive, $before, $after): void {
            $this->connection->update('hr_leave_types', ['active' => $nextActive], ['id' => $typeId]);
            $this->auditLeaveType(
                $actorId,
                $nextActive === 1 ? 'hr.leave_type.activated' : 'hr.leave_type.deactivated',
                $typeId,
                $before,
                $after
            );
        });

        $updated = $this->repository->findTypeById($typeId);
        return $updated ? $this->formatLeaveType($updated) : $after;
    }

    private function assertEditable(string $status, int $approvalRequestId, string $message): void
    {
        if (!in_array($status, ['submitted', 'in_progress'], true) || $this->repository->hasApprovalDecision($approvalRequestId)) {
            throw new HrConflictException($message);
        }
    }
    private function auditEdit(int $actorId, string $type, int $id, array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', ['actor_id' => $actorId, 'event_name' => 'hr.' . $type . '.edited_before_approval', 'aggregate_type' => $type, 'aggregate_id' => $id, 'correlation_id' => null, 'before_payload' => json_encode($before, JSON_UNESCAPED_UNICODE), 'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE), 'created_at' => date('Y-m-d H:i:s')]);
    }
    private function auditLeaveType(int $actorId, string $eventName, int $id, ?array $before, array $after): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $eventName,
            'aggregate_type' => 'leave_type',
            'aggregate_id' => $id,
            'correlation_id' => null,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
    /** @return array<string,mixed> */
    private function formatLeaveType(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'code' => (string) $row->code,
            'name' => (string) $row->name,
            'category' => (string) $row->category,
            'default_days' => (float) ($row->default_days ?? 0),
            'requires_attachment' => (int) ($row->requires_attachment ?? 0),
            'deducts_balance' => (int) ($row->deducts_balance ?? 0),
            'is_paid' => (int) ($row->is_paid ?? 1),
            'active' => (int) ($row->active ?? 1),
        ];
    }
    /** @param array<string,mixed> $input */
    private function flag(array $input, string $key, bool $default): int
    {
        if (!array_key_exists($key, $input)) {
            return $default ? 1 : 0;
        }
        $value = $input[$key];
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'on', 'yes'], true) ? 1 : 0;
    }
    private function date(string $value):?string { $value=trim($value); if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))return null; [$y,$m,$d]=array_map('intval',explode('-',$value)); return checkdate($m,$d,$y)?$value:null; }
    private function assertManagement(int $actorId): void { $this->gate?->assertAllowed($actorId, 'hrd.leave.manage'); }
    private function assertLeaveTypeManage(int $actorId): void { $this->gate?->assertAllowed($actorId, 'hrd.leave.type.manage'); }
    private function datetimeForDate(string $date, string $value):?string { $value=trim($value); if($value==='')return null; if(preg_match('/^\d{2}:\d{2}$/',$value)) return ((int)substr($value,0,2)<24&&(int)substr($value,3,2)<60)?$date.' '.$value.':00':null; $time=\DateTimeImmutable::createFromFormat('Y-m-d\\TH:i',$value); return $time&&$time->format('Y-m-d\\TH:i')===$value?$time->format('Y-m-d H:i:s'):null; }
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
