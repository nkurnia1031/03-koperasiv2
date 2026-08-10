<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\BusinessTrip\Repositories\BusinessTripRepository;
use app\HRD\Modules\BusinessTrip\Services\BusinessTripService;
use app\HRD\Modules\BusinessTrip\Services\SettlementCalculator;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class BusinessTripController extends HrdController
{
    protected function pageDefinition():array{return ['title'=>'Perjalanan Dinas','view'=>'Pages.HRD.BusinessTrip.Index','route'=>'HRD-BusinessTrip','icon'=>'fa fa-route'];}
    protected function pagePayload(mixed $request,array $session):array{return ['trip'=>$this->service()->status($this->actorId($session))];}
    public function StatusApi(mixed $request=null,mixed $session=null,mixed $blade=null):array{return (new JsonResponder())->success($this->service()->status($this->actorId($session)),'Data perjalanan berhasil dimuat.');}
    public function Submit(mixed $request=null,mixed $session=null,mixed $blade=null):array{$id=$this->service()->submit($this->actorId($session),$this->input($request));return (new JsonResponder())->success(['id'=>$id],'Perjalanan dinas dikirim untuk approval.');}
    public function Cancel(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->cancel($this->actorId($session),(int)$this->value($request,'id'));return (new JsonResponder())->success(null,'Perjalanan dinas dibatalkan.');}
    public function Settlement(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$expenses=json_decode((string)($input['expenses']??'[]'),true);if(!is_array($expenses))$expenses=[];$this->service()->submitSettlement($this->actorId($session),(int)($input['trip_id']??0),$expenses);return (new JsonResponder())->success(null,'Settlement berhasil dikirim untuk verifikasi.');}
    private function service():BusinessTripService{$db=DB::con();return new BusinessTripService($db,new BusinessTripRepository($db),new TransactionManager($db),WorkflowServiceFactory::make($db),new SettlementCalculator());}
}
