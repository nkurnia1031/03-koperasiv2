<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Http\HrdResponse;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Support\CsrfGuard;
use app\HRD\Modules\BusinessTrip\Repositories\BusinessTripRepository;
use app\HRD\Modules\BusinessTrip\Services\BusinessTripService;
use app\HRD\Modules\BusinessTrip\Services\SettlementCalculator;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class BusinessTripController extends HrdController
{
    protected function isEmployeeSelfServicePage(): bool{return true;}
    protected function pageDefinition():array{return ['title'=>'Perjalanan Dinas','view'=>'Pages.HRD.BusinessTrip.Index','route'=>'HRD-BusinessTrip','icon'=>'fa fa-route'];}
    protected function pagePayload(mixed $request,array $session):array{return ['trip'=>$this->service()->status($this->actorId($session))];}
    public function StatusApi(mixed $request=null,mixed $session=null,mixed $blade=null):array{return (new JsonResponder())->success($this->service()->status($this->actorId($session)),'Data perjalanan berhasil dimuat.');}
    public function Submit(mixed $request=null,mixed $session=null,mixed $blade=null):array{$id=$this->service()->submit($this->actorId($session),$this->input($request));return (new JsonResponder())->success(['id'=>$id],'Perjalanan dinas dikirim untuk approval.');}
    public function Cancel(mixed $request=null,mixed $session=null,mixed $blade=null):array{$this->service()->cancel($this->actorId($session),(int)$this->value($request,'id'));return (new JsonResponder())->success(null,'Perjalanan dinas dibatalkan.');}
    public function Settlement(mixed $request=null,mixed $session=null,mixed $blade=null):array{$input=$this->input($request);$expenses=json_decode((string)($input['expenses']??'[]'),true);if(!is_array($expenses))$expenses=[];$this->service()->submitSettlement($this->actorId($session),(int)($input['trip_id']??0),$expenses,isset($input['reason'])?(string)$input['reason']:null,isset($input['defense'])?(string)$input['defense']:null);return (new JsonResponder())->success(null,'Settlement berhasil dikirim untuk verifikasi.');}

    public function DetailPage(mixed $request=null,mixed $session=null,mixed $blade=null): HrdResponse
    {
        return $this->renderDetailPage($request, $session, $blade, false);
    }

    public function SettlementPage(mixed $request=null,mixed $session=null,mixed $blade=null): HrdResponse
    {
        return $this->renderDetailPage($request, $session, $blade, true);
    }

    private function renderDetailPage(mixed $request, mixed $session, mixed $blade, bool $settlementPage): HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $tripId = (int) ($this->input($request)['id'] ?? 0);
        $detail = [];
        $error = null;
        $status = 200;

        try {
            $detail = $this->service()->detail($this->actorId($session), $tripId, false);
        } catch (HrValidationException $exception) {
            $error = $exception->getMessage();
            $status = 404;
        } catch (\Throwable $exception) {
            error_log(sprintf('[HRD business trip page] %s: %s', $exception::class, $exception->getMessage()));
            $error = 'Detail perjalanan dinas belum dapat dimuat.';
            $status = 500;
        }

        return $this->renderCustomPage($blade, $session, [
            'title' => $settlementPage ? 'Settlement Perjalanan Dinas' : 'Detail Perjalanan Dinas',
            'view' => $settlementPage ? 'Pages.HRD.BusinessTrip.Settlement' : 'Pages.HRD.BusinessTrip.Detail',
            'route' => $settlementPage ? 'HRD-BusinessTrip-Settlement-Detail' : 'HRD-BusinessTrip-Detail',
            'icon' => $settlementPage ? 'fa fa-receipt' : 'fa fa-route',
        ], [
            'detail' => $detail,
            'detailError' => $error,
            'isManagement' => false,
            'settlementPage' => $settlementPage,
            'csrf' => (new CsrfGuard())->token(),
        ], $status);
    }

    public function PrintSettlement(mixed $request=null,mixed $session=null,mixed $blade=null)
    {
        $tripId = (int)$this->value($request, 'id');
        $isAdmin = str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), 'Verification-Print');
        $data = $this->service()->getPrintData($this->actorId($session), $tripId, $isAdmin);

        if (!$data) {
            return \app\HRD\Http\HrdResponse::html('Data settlement tidak ditemukan.', 404);
        }

        return \app\HRD\Http\HrdResponse::html($blade->run('Pages.HRD.BusinessTrip.PrintSettlement', $data), 200);
    }

    public function PrintSppd(mixed $request=null,mixed $session=null,mixed $blade=null)
    {
        $tripId = (int)$this->value($request, 'id');
        $isAdmin = str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), 'Verification-Print');
        $data = $this->service()->getPrintData($this->actorId($session), $tripId, $isAdmin);

        if (!$data) {
             return \app\HRD\Http\HrdResponse::html('Data perjalanan tidak ditemukan.', 404);
        }

        return \app\HRD\Http\HrdResponse::html($blade->run('Pages.HRD.BusinessTrip.PrintSppd', $data), 200);
    }

    private function service():BusinessTripService{$db=DB::con();return new BusinessTripService($db,new BusinessTripRepository($db),new TransactionManager($db),WorkflowServiceFactory::make($db),new SettlementCalculator());}
}
