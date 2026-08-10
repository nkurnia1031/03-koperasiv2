<?php

declare(strict_types=1);

namespace app\HRD\Modules\Leave\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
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
    public function StatusApi(mixed $request=null,mixed $session=null,mixed $blade=null):array{return (new JsonResponder())->success($this->service()->status($this->actorId($session)),'Data cuti berhasil dimuat.');}
    public function Submit(mixed $request=null,mixed $session=null,mixed $blade=null):array{$id=$this->service()->submit($this->actorId($session),$this->input($request));return (new JsonResponder())->success(['id'=>$id],'Pengajuan cuti berhasil dikirim untuk approval.');}
    public function Cancel(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->cancel($this->actorId($session),(int)$this->value($request,'id'));return (new JsonResponder())->success(null,'Pengajuan cuti dibatalkan.');}
    private function service():LeaveService{$db=DB::con();return new LeaveService($db,new LeaveRepository($db),new TransactionManager($db),WorkflowServiceFactory::make($db));}
}
