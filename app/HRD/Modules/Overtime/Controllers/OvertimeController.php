<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Overtime\Repositories\OvertimeRepository;
use app\HRD\Modules\Overtime\Services\OvertimeService;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class OvertimeController extends HrdController
{
    protected function pageDefinition():array{return ['title'=>'Lembur','view'=>'Pages.HRD.Overtime.Index','route'=>'HRD-Overtime','icon'=>'fa fa-business-time'];}
    protected function pagePayload(mixed $request,array $session):array{return ['overtime'=>$this->service()->status($this->actorId($session))];}
    public function StatusApi(mixed $request=null,mixed $session=null,mixed $blade=null):array{return (new JsonResponder())->success($this->service()->status($this->actorId($session)),'Data lembur berhasil dimuat.');}
    public function Submit(mixed $request=null,mixed $session=null,mixed $blade=null):array{$id=$this->service()->submit($this->actorId($session),$this->input($request));return (new JsonResponder())->success(['id'=>$id],'Pengajuan lembur dikirim untuk approval.');}
    public function Cancel(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->cancel($this->actorId($session),(int)$this->value($request,'id'));return (new JsonResponder())->success(null,'Pengajuan lembur dibatalkan.');}
    private function service():OvertimeService{$db=DB::con();return new OvertimeService($db,new OvertimeRepository($db),new TransactionManager($db),WorkflowServiceFactory::make($db));}
}
