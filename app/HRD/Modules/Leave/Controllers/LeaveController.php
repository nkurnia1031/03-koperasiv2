<?php

declare(strict_types=1);

namespace app\HRD\Modules\Leave\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Leave\Repositories\LeaveRepository;
use app\HRD\Modules\Leave\Services\LeaveService;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class LeaveController extends HrdController
{
    protected function pageDefinition():array{return ['title'=>'Cuti dan Izin','view'=>'Pages.HRD.Leave.Index','route'=>'HRD-Leave','icon'=>'fa fa-calendar-minus'];}
    protected function pagePayload(mixed $request,array $session):array{return ['leave'=>$this->service()->status($this->actorId($session))];}
    public function StatusApi(mixed $request=null,mixed $session=null,mixed $blade=null):array{return (new JsonResponder())->success($this->service()->status($this->actorId($session)),'Data cuti dan izin berhasil dimuat.');}
    public function PreviewApi(mixed $request=null,mixed $session=null,mixed $blade=null):array{return (new JsonResponder())->success($this->service()->preview($this->actorId($session),$this->input($request)),'Estimasi cuti berhasil dihitung.');}
    public function Submit(mixed $request=null,mixed $session=null,mixed $blade=null):array{$id=$this->service()->submit($this->actorId($session),$this->input($request),$this->attachment());return (new JsonResponder())->success(['id'=>$id],'Pengajuan cuti berhasil dikirim untuk approval.');}
    public function Cancel(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->cancel($this->actorId($session),(int)$this->value($request,'id'));return (new JsonResponder())->success(null,'Pengajuan cuti dibatalkan.');}
    public function PermissionSubmit(mixed $request=null,mixed $session=null,mixed $blade=null):array{$id=$this->service()->submitPermission($this->actorId($session),$this->input($request),$this->attachment());return (new JsonResponder())->success(['id'=>$id],'Pengajuan izin berhasil dikirim untuk approval.');}
    public function Update(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$this->service()->updateLeave($this->actorId($session),(int)($input['request_id']??0),$input,$this->attachment());return (new JsonResponder())->success(null,'Perubahan cuti berhasil disimpan.');}
    public function PermissionUpdate(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$this->service()->updatePermission($this->actorId($session),(int)($input['request_id']??0),$input,$this->attachment());return (new JsonResponder())->success(null,'Perubahan izin berhasil disimpan.');}
    public function PermissionCancel(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->cancelPermission($this->actorId($session),(int)$this->value($request,'id'));return (new JsonResponder())->success(null,'Pengajuan izin dibatalkan.');}
    public function Management(mixed $request=null,mixed $session=null,mixed $blade=null):HrdResponse
    {
        $this->requireManagement($session);
        $actorId = $this->actorId($session);
        $service = $this->service();
        $data = $service->management($actorId, (string) ($this->value($request, 'month') ?: date('Y-m')));
        $canManageLeaveTypes = (new RbacPermissionGate(DB::con()))->allows($actorId, 'hrd.leave.type.manage');
        return $this->renderCustomPage(
            $blade,
            is_array($session) ? $session : [],
            ['view'=>'Pages.HRD.Leave.Management','title'=>'Manajemen Cuti & Izin','route'=>'HRD-Leave-Management','icon'=>'fa fa-calendar-check'],
            [
                'leave_management' => $data,
                'can_manage_leave_types' => $canManageLeaveTypes,
                'leave_types' => $canManageLeaveTypes ? $service->leaveTypes($actorId) : [],
            ]
        );
    }

    public function ManagementApi(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $month = (string) ($this->input($request)['month'] ?? date('Y-m'));
        return (new JsonResponder())->success($this->service()->management($this->actorId($session), $month), 'Data manajemen cuti dan izin berhasil dimuat.');
    }
    public function ManagementEmployeeSummary(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input = $this->input($request);
        $data = $this->service()->managementEmployeeSummary(
            $this->actorId($session),
            (int) ($input['employee_id'] ?? 0),
            (string) ($input['request_type'] ?? ''),
            (string) ($input['period'] ?? '')
        );
        return (new JsonResponder())->success($data, 'Ringkasan pengajuan berhasil dimuat.');
    }
    public function PolicySave(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->saveAnnualPolicy($this->actorId($session),$this->input($request));return (new JsonResponder())->success(null,'Batas cuti tahunan berhasil disimpan.');}
    public function TypesApi(mixed $request=null,mixed $session=null,mixed $blade=null):array{return (new JsonResponder())->success(['types'=>$this->service()->leaveTypes($this->actorId($session))],'Daftar jenis cuti berhasil dimuat.');}
    public function TypeSave(mixed $request=null,mixed $session=null,mixed $blade=null):array{$saved=$this->service()->saveLeaveType($this->actorId($session),$this->input($request));return (new JsonResponder())->success($saved,'Master jenis cuti berhasil disimpan.');}
    public function TypeToggle(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$active=in_array(strtolower(trim((string)($input['active']??''))),['1','true','on','yes'],true);$saved=$this->service()->toggleLeaveType($this->actorId($session),(int)($input['id']??0),$active);return (new JsonResponder())->success($saved,$active?'Jenis cuti diaktifkan.':'Jenis cuti dinonaktifkan.');}
    public function ManagementDecide(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$this->service()->decideManagement($this->actorId($session),(string)($input['request_type']??''),(int)($input['approval_request_id']??0),(string)($input['decision']??''),$input['note']??null);return (new JsonResponder())->success(null,'Validasi berhasil disimpan.');}
    public function ManagementBulkDecide(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$ids=$input['approval_request_ids']??[];$ids=is_array($ids)?$ids:[$ids];$count=$this->service()->bulkDecideManagement($this->actorId($session),(string)($input['request_type']??''),$ids,(string)($input['decision']??''),$input['note']??null);return (new JsonResponder())->success(['count'=>$count],$count.' pengajuan berhasil divalidasi.');}
    private function requireManagement(mixed $session):void{(new RbacPermissionGate(DB::con()))->assertAllowed($this->actorId($session),'hrd.leave.manage');}
    private function attachment():?array{$file=$_FILES['attachment']??null;return is_array($file)?$file:null;}
    private function service():LeaveService{$db=DB::con();return new LeaveService($db,new LeaveRepository($db),new TransactionManager($db),WorkflowServiceFactory::make($db),null,new RbacPermissionGate($db));}
}
