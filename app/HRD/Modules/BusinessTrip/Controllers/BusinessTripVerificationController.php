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

final class BusinessTripVerificationController extends HrdController
{
    protected function pageDefinition():array{return ['title'=>'Verifikasi Perjalanan Dinas','view'=>'Pages.HRD.BusinessTrip.Verification','route'=>'HRD-BusinessTrip-Verification','icon'=>'fa fa-check-double'];}

    protected function pagePayload(mixed $request,array $session):array{
        $db = DB::con();
        $repo = new BusinessTripRepository($db);
        // We will load all settlements pending verification
        $pending = $db->run("SELECT t.*, s.id as settlement_id, s.status as settlement_status, s.total_expense, a.nama as employee_name FROM hr_business_trips t JOIN hr_business_trip_settlements s ON s.trip_id = t.id JOIN hr_employees e ON e.id = t.employee_id JOIN anggota a ON a.idAnggota = e.idAnggota WHERE s.status = 'submitted' ORDER BY s.submitted_at DESC");
        $trips = $db->run("SELECT t.*, a.nama as employee_name, COALESCE(c.manual_claim_total,0) as manual_claim_total FROM hr_business_trips t JOIN hr_employees e ON e.id = t.employee_id JOIN anggota a ON a.idAnggota = e.idAnggota LEFT JOIN (SELECT trip_id, SUM(planned_amount) manual_claim_total FROM hr_business_trip_cost_plans GROUP BY trip_id) c ON c.trip_id = t.id WHERE t.status IN ('in_approval','approved','ongoing','awaiting_settlement','settled') ORDER BY t.start_date DESC, t.id DESC LIMIT 50");
        return ['pending' => $pending ?: [], 'trips' => $trips ?: []];
    }

    public function Verify(mixed $request=null,mixed $session=null,mixed $blade=null):array{
        $input = $this->input($request);
        $tripId = (int)($input['trip_id'] ?? 0);
        $status = (string)($input['status'] ?? '');
        $note = (string)($input['note'] ?? '');

        $this->service()->verifySettlement($this->actorId($session), $tripId, $status, $note);
        return (new JsonResponder())->success(null,'Verifikasi settlement berhasil disimpan.');
    }

    public function SaveClaimCosts(mixed $request=null,mixed $session=null,mixed $blade=null):array{
        $input = $this->input($request);
        $this->service()->saveManualClaimCosts($this->actorId($session), (int)($input['trip_id'] ?? 0), $input);
        return (new JsonResponder())->success(null,'Komponen klaim dinas berhasil disimpan.');
    }

    private function service():BusinessTripService{$db=DB::con();return new BusinessTripService($db,new BusinessTripRepository($db),new TransactionManager($db),WorkflowServiceFactory::make($db),new SettlementCalculator());}
}
