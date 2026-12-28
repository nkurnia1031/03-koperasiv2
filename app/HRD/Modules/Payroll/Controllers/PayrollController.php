<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use app\HRD\Modules\Payroll\Repositories\PayrollApprovalRevisionRepository;
use app\HRD\Modules\Payroll\Services\PayrollAdjustmentService;
use app\HRD\Modules\Payroll\Services\PayrollAdjustmentPreviewService;
use app\HRD\Modules\Payroll\Services\PayrollWorkTimeCorrectionService;
use app\HRD\Modules\Payroll\Services\PayrollReviewService;
use app\HRD\Modules\Payroll\Services\PayrollService;
use app\HRD\Modules\Payroll\Services\PayrollPolicyService;
use app\HRD\Modules\Payroll\Services\PayrollFinalizationService;
use app\HRD\Modules\Payroll\Services\PayrollReleaseGateService;
use app\HRD\Modules\Payroll\Services\PayrollCalculator;
use app\HRD\Modules\Payroll\Services\Pph21TerCalculator;
use app\HRD\Modules\Payroll\Services\PayrollPaymentProofStorage;
use app\HRD\Modules\Payroll\Services\PayrollPaymentService;
use app\HRD\Modules\Payroll\Tax\Repositories\TaxBracketRepository;
use app\HRD\Modules\Payroll\Repositories\PayrollPaymentRepository;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;
use app\HRD\Support\AuditContext;
use app\HRD\Support\CsrfGuard;

final class PayrollController extends HrdController
{
    protected function pageDefinition(): array { return ['title' => 'Payroll', 'view' => 'Pages.HRD.Payroll.Index', 'route' => 'HRD-Payroll', 'icon' => 'fa fa-money-check-alt']; }
    protected function pagePayload(mixed $request, array $session): array
    {
        $service = $this->service();
        $uat = $service->uatPolicy();
        $gate = new \app\HRD\Modules\Identity\Services\RbacPermissionGate(DB::con());
        $actor = $this->actorId($session);
        $release = $this->releaseGate()->status();

        $stepperPermissions = $this->payrollStepperPermissions($actor, $gate);

        return [
            'periods' => $service->periods(),
            'uatPolicy' => $uat,
            'releaseGate' => $release,
            'finalizationAllowed' => $release['active'],
            'canManagePolicy' => $gate->allows($actor, 'hrd.payroll.policy.manage'),
            'canFinalize' => $gate->allows($actor, 'hrd.payroll.finalize'),
            'canViewReleaseGate' => $gate->allows($actor, 'hrd.payroll.release.view'),
            'canReview' => $stepperPermissions['review'],
            'canViewPayments' => $stepperPermissions['payments'],
            'stepperPermissions' => $stepperPermissions,
            'recommendedPeriod' => (new \app\HRD\Modules\Payroll\Services\PayrollCycleService())->recommended(),
        ];
    }

    public function ReleaseGatePage(mixed $request = null, mixed $session = null, mixed $blade = null): \app\HRD\Http\HrdResponse
    {
        $session = is_array($session) ? $session : $_SESSION;
        $permissionGate = new \app\HRD\Modules\Identity\Services\RbacPermissionGate(DB::con());
        $actor = $this->actorId($session);

        return $this->renderCustomPage(
            $blade,
            $session,
            ['title' => 'Gate Kesiapan Payroll Produksi', 'view' => 'Pages.HRD.Payroll.ReleaseGate', 'route' => 'HRD-Payroll-Release-Gate', 'icon' => 'fa fa-shield-alt'],
            [
                ...$this->releaseGate()->status(),
                'canManageEvidence' => $permissionGate->allows($actor, 'hrd.payroll.release.evidence.manage'),
                'canAccept' => $permissionGate->allows($actor, 'hrd.payroll.release.accept'),
                'canActivate' => $permissionGate->allows($actor, 'hrd.payroll.release.activate'),
                'stepperPermissions' => $this->payrollStepperPermissions($actor, $permissionGate),
            ]
        );
    }

    public function RecordReleaseEvidence(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $input = $this->input($request);
        $status = $this->releaseGate()->recordEvidence(
            $this->actorId($session),
            (string) ($input['evidence_key'] ?? ''),
            (string) ($input['evidence_status'] ?? ''),
            (string) ($input['reference_url'] ?? ''),
            isset($input['evidence_version']) ? (string) $input['evidence_version'] : null
        );

        return (new JsonResponder())->success(['status' => $status], 'Bukti release payroll dicatat. Penerimaan dan aktivasi sebelumnya tidak lagi berlaku; gate perlu ditinjau kembali.');
    }

    public function AcceptReleaseGate(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $status = $this->releaseGate()->accept($this->actorId($session));

        return (new JsonResponder())->success(['status' => $status], 'Gate payroll diterima. Aktivasi produksi masih merupakan aksi terpisah.');
    }

    public function ActivateReleaseGate(mixed $request = null, mixed $session = null, mixed $blade = null): array
    {
        $status = $this->releaseGate()->activate($this->actorId($session));

        return (new JsonResponder())->success(['status' => $status], 'Gate payroll diaktifkan. Periode Desember sementara diproses dengan tarif bulanan normal hingga rekonsiliasi pajak tahunan disiapkan.');
    }
    public function CalendarIndex(mixed $request=null,mixed $session=null,mixed $blade=null):\app\HRD\Http\HrdResponse
    {
        $session=is_array($session)?$session:$_SESSION;
        $year=(int)($this->value($request,'year')??date('Y'));
        $policy=$this->service()->uatPolicy();
        $gate=new \app\HRD\Modules\Identity\Services\RbacPermissionGate(DB::con());
        $actor=$this->actorId($session);
        $canManagePolicy=$gate->allows($actor,'hrd.payroll.policy.manage');
        return $this->renderCustomPage($blade,$session,['title'=>'Kalender Payroll','view'=>'Pages.HRD.Payroll.Calendar','route'=>'HRD-Payroll-Calendar','icon'=>'fa fa-calendar-alt'],[
            'calendarYear'=>$year,
            'calendarRows'=>$this->calendar()->list($year),
            'payrollPolicy'=>$policy['config'],
            'canManagePolicy'=>$canManagePolicy,
            'stepperPermissions'=>$this->payrollStepperPermissions($actor,$gate),
        ]);
    }
    public function CalendarApi(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $year=(int)($this->value($request,'year')??date('Y'));
        return (new JsonResponder())->success(['year'=>$year,'items'=>$this->calendar()->list($year)],'Kalender payroll berhasil dimuat.');
    }
    public function CalendarSync(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request); $year=(int)($input['year']??date('Y'));
        $result=$this->calendar()->sync($year,$this->actorId($session));
        $this->audit($session,'hr.payroll.calendar.synced',0,null,$result);
        return (new JsonResponder())->success($result, (string) ($result['message'] ?? 'Kalender libur nasional berhasil diperbarui.'));
    }
    public function CalendarOverride(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request); $id=$this->calendar()->override($input,$this->actorId($session));
        $this->audit($session,'hr.payroll.calendar.overridden',$id,null,['holiday_date'=>$input['holiday_date']??null,'day_type'=>$input['day_type']??null]);
        return (new JsonResponder())->success(['id'=>$id],'Perubahan kalender berhasil disimpan.');
    }
    public function SavePolicy(mixed $request=null,mixed $session=null,mixed $blade=null):array { $input=$this->input($request); $result=(new PayrollPolicyService(DB::con()))->save($input,(string)($input['effective_from']??date('Y-m-d'))); $this->audit($session,'hr.payroll.policy.updated',(int)$result['id'],$result['previous'],['version'=>$result['version'],'effective_from'=>$result['effective_from'],'config'=>$result['config']]); return (new JsonResponder())->success(['version'=>$result['version']],'Kebijakan payroll baru berhasil disimpan dan diaudit.'); }
    public function CreatePeriod(mixed $request=null,mixed $session=null,mixed $blade=null):array { $input=$this->input($request); $id=$this->service()->createPeriod($input); $this->audit($session,'hr.payroll.period.created',$id,null,['input'=>array_intersect_key($input,array_flip(['code','start_date','end_date','attendance_cutoff','payment_date']))]); return (new JsonResponder())->success(['id'=>$id],'Periode payroll draft dibuat.'); }
    public function Calculate(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $periodId=(int)$this->value($request,'id');
        $result=$this->service()->calculate($periodId,$this->actorId($session));
        $this->audit($session,'hr.payroll.draft.calculated',$periodId,null,$result);
        $message=$result['status']==='complete'
            ? 'Payroll draft dihitung dan masuk review. Finalisasi produksi masih dinonaktifkan.'
            : 'Kalkulasi tersimpan sebagai revisi incomplete. Lengkapi blocker sebelum periode dapat masuk review.';

        return (new JsonResponder())->success($result,$message);
    }
    public function Recalculate(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        $periodId=(int)($input['period_id']??$input['id']??0);
        $result=$this->service()->recalculate(
            $periodId,
            $this->actorId($session),
            (int)($input['expected_revision']??0),
            is_array($input['late_overtime_source_ids']??null)?$input['late_overtime_source_ids']:[]
        );
        $this->audit($session,'hr.payroll.draft.recalculated',$periodId,null,$result);
        $message=$result['status']==='complete'
            ? 'Revisi payroll baru dibuat dan menjadi revisi aktif.'
            : 'Revisi incomplete tersimpan; revisi aktif sebelumnya tetap dipertahankan.';

        return (new JsonResponder())->success($result,$message);
    }
    public function ConfirmZeroQuantity(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        $periodId=(int)($input['period_id']??0);
        $result=$this->service()->confirmZeroQuantity(
            $periodId,
            (int)($input['expected_revision']??0),
            (int)($input['employee_id']??0),
            (string)($input['component_code']??''),
            (string)($input['source_code']??''),
            (string)($input['source_hash']??''),
            $this->actorId($session)
        );
        $this->audit($session,'hr.payroll.zero_quantity.confirmed',$periodId,null,$result);

        return (new JsonResponder())->success($result,'Kuantitas nol dikonfirmasi untuk revisi dan sumber tersebut.');
    }
    public function Finalize(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $periodId=(int)$this->value($request,'period_id');
        $result=$this->finalization()->finalize($periodId,$this->actorId($session));
        $this->audit($session,'hr.payroll.finalized',$periodId,null,['finalization_id'=>$result['finalization_id'],'revision'=>$result['revision'],'slips'=>$result['slips'],'hash'=>$result['hash']]);

        return (new JsonResponder())->success($result,'Payroll berhasil difinalkan dan slip immutable dibuat.');
    }
    public function SlipPage(mixed $request=null,mixed $session=null,mixed $blade=null):\app\HRD\Http\HrdResponse
    {
        $session=is_array($session)?$session:$_SESSION;
        $periodId=(int)($this->value($request,'period_id')??0);
        $gate=new \app\HRD\Modules\Identity\Services\RbacPermissionGate(DB::con());
        $employeeId=null;
        if(!$gate->allows($this->actorId($session),'hrd.payroll.sensitive')) {
            $rows=DB::con()->run('SELECT id FROM hr_employees WHERE idAnggota=? AND deleted_at IS NULL LIMIT 1',$this->actorId($session))?:[];
            $employeeId=isset($rows[0]->id)?(int)$rows[0]->id:0;
        }
        $repository=new PayrollAdjustmentRepository(DB::con());
        $finalization=$repository->finalizationForPeriod($periodId);
        $slips=$finalization===null?[]:$repository->slipsForPeriod($periodId,$employeeId);
        $presentation=$this->presentationService();
        foreach($slips as $slip) {
            $snapshot=json_decode((string)($slip->snapshot??''))?:new \stdClass();
            $slip->presentation=$presentation->finalSlipDetails($snapshot);
        }
        $actor = $this->actorId($session);
        $stepperPermissions = $this->payrollStepperPermissions($actor, $gate);

        return $this->renderCustomPage($blade,$session,['title'=>'Slip Payroll','view'=>'Pages.HRD.Payroll.Slip','route'=>'HRD-Payroll-Slip','icon'=>'fa fa-file-invoice-dollar'],[
            'periodId'=>$periodId,'finalization'=>$finalization,'slips'=>$slips,'masked'=>$employeeId!==null,
            'stepperPermissions'=>$stepperPermissions,
            'canViewPayments'=>$stepperPermissions['payments'],
        ]);
    }
    public function MySlipsPage(mixed $request=null,mixed $session=null,mixed $blade=null):\app\HRD\Http\HrdResponse
    {
        $session=is_array($session)?$session:$_SESSION;
        $rows=(new PayrollRepository(DB::con()))->finalizedSlipsForAccount($this->actorId($session));
        return $this->renderCustomPage($blade,$session,['title'=>'Slip Gaji Saya','view'=>'Pages.HRD.Payroll.MySlips','route'=>'HRD-Payroll-My-Slips','icon'=>'fa fa-file-invoice-dollar'],[
            'slips'=>$rows,
        ]);
    }
    public function MySlipPage(mixed $request=null,mixed $session=null,mixed $blade=null):\app\HRD\Http\HrdResponse
    {
        $session=is_array($session)?$session:$_SESSION;
        $periodId=(int)($this->value($request,'period_id')??0);
        $slip=(new PayrollRepository(DB::con()))->finalizedSlipForAccountPeriod($this->actorId($session),$periodId);
        if(!$slip)throw new \app\HRD\Contracts\HrValidationException('Slip final tidak ditemukan untuk akun Anda.');
        $slip->snapshot=json_decode((string)$slip->snapshot)?:new \stdClass();
        return $this->renderCustomPage($blade,$session,['title'=>'Detail Slip Gaji','view'=>'Pages.HRD.Payroll.MySlip','route'=>'HRD-Payroll-My-Slip','icon'=>'fa fa-file-invoice-dollar'],[
            'slip'=>$slip,
            'slipPresentation'=>$this->presentationService()->finalSlipDetails($slip->snapshot),
        ]);
    }
    public function PaymentsPage(mixed $request=null,mixed $session=null,mixed $blade=null):\app\HRD\Http\HrdResponse
    {
        $session=is_array($session)?$session:$_SESSION;
        $actor=$this->actorId($session);
        $gate=new \app\HRD\Modules\Identity\Services\RbacPermissionGate(DB::con());
        $stepperPermissions=$this->payrollStepperPermissions($actor,$gate);
        $payload=$this->paymentService()->page($actor,(int)($this->value($request,'period_id')??0));
        $payload['csrf']=(new CsrfGuard())->token();
        $payload['stepperPermissions']=$stepperPermissions;
        $payload['canPrepare']=$stepperPermissions['prepare'];
        $payload['canViewSlips']=$stepperPermissions['slip'];
        return $this->renderCustomPage($blade,$session,['title'=>'Pembayaran Payroll','view'=>'Pages.HRD.Payroll.Payments','route'=>'HRD-Payroll-Payments','icon'=>'fa fa-money-check-alt'],$payload);
    }
    public function RecordPayment(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        $result=$this->paymentService()->record(
            $this->actorId($session),
            (int)($input['period_id']??0),
            (int)($input['slip_id']??0),
            $input,
            is_array($_FILES['proof']??null)?$_FILES['proof']:[]
        );
        return (new JsonResponder())->success($result,$result['payment_status']==='paid'?'Pembayaran payroll berhasil dicatat.':'Status belum dibayar berhasil dicatat.');
    }
    public function RecordPaymentSettlement(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        $result=$this->paymentService()->recordSettlement(
            $this->actorId($session),
            (int)($input['period_id']??0),
            (int)($input['slip_id']??0),
            $input,
            is_array($_FILES['proof']??null)?$_FILES['proof']:[]
        );
        $message=!empty($result['duplicate'])
            ? 'Settlement ini sudah tercatat sebelumnya; tidak ada transaksi baru.'
            : ((($result['movement_type']??'')==='refund')
                ? 'Pengembalian selisih payroll berhasil dicatat.'
                : 'Pembayaran tambahan payroll berhasil dicatat.');
        return (new JsonResponder())->success($result,$message);
    }
    public function TransferExport(mixed $request=null,mixed $session=null,mixed $blade=null):\app\HRD\Http\HrdResponse
    {
        $result=$this->paymentService()->export(
            $this->actorId($session),
            (int)($this->value($request,'period_id')??0),
            (string)($this->value($request,'format')??'csv')
        );
        return \app\HRD\Http\HrdResponse::file($result['content'],$result['mime_type'],$result['filename']);
    }
    public function PaymentProof(mixed $request=null,mixed $session=null,mixed $blade=null):\app\HRD\Http\HrdResponse
    {
        $result=$this->paymentService()->proof($this->actorId($session),(int)($this->value($request,'id')??0));
        return \app\HRD\Http\HrdResponse::file($result['content'],$result['mime_type'],$result['filename']);
    }
    public function PaymentSettlementProof(mixed $request=null,mixed $session=null,mixed $blade=null):\app\HRD\Http\HrdResponse
    {
        $result=$this->paymentService()->settlementProof($this->actorId($session),(int)($this->value($request,'id')??0));
        return \app\HRD\Http\HrdResponse::file($result['content'],$result['mime_type'],$result['filename']);
    }
    public function ReviewPage(mixed $request=null,mixed $session=null,mixed $blade=null):\app\HRD\Http\HrdResponse
    {
        $session=is_array($session)?$session:$_SESSION;
        $periodId=(int)($this->value($request,'period_id')??0);
        $periods=$this->service()->periods();
        if($periodId<1 && $periods!==[])$periodId=(int)($periods[0]->id??0);
        $review=$periodId>0?$this->reviewService()->review($periodId):['period'=>null,'rows'=>[],'policy'=>[],'components'=>[]];
        foreach($review['rows']??[] as &$reviewRow){
            $reviewRow['adjustments']=array_values(array_filter($reviewRow['adjustments']??[],static fn(object $adjustment):bool=>(string)($adjustment->adjustment_type??'')!=='paid_minutes_delta'));
        }
        unset($reviewRow);
        $presentation=$this->presentationService();
        $calculationRuns=$periodId>0?$presentation->calculationRunsForPeriod($periodId):[];
        $approvalBinding=null;
        if(!empty($review['approval']->id)) {
            $approvalBinding=(new PayrollApprovalRevisionRepository(DB::con()))->forRequest((int)$review['approval']->id);
        }
        $gate=new \app\HRD\Modules\Identity\Services\RbacPermissionGate(DB::con());
        $actor=$this->actorId($session);
        $workTimeCorrections=$periodId>0?array_values(array_filter(
            $this->adjustments()->forPeriod($periodId),
            static fn(object $adjustment):bool=>(string)($adjustment->adjustment_type??'')==='paid_minutes_delta'
        )):[];
        return $this->renderCustomPage($blade,$session,['title'=>'Review dan Penyesuaian Payroll','view'=>'Pages.HRD.Payroll.Review','route'=>'HRD-Payroll-Review','icon'=>'fa fa-clipboard-check'],[
            'periods'=>$periods,'review'=>$review,
            'calculationRuns'=>$calculationRuns,
            'approvalBinding'=>$approvalBinding,
            'lateOvertimeCandidates'=>$periodId>0?$presentation->lateOvertimeCandidatesForPeriod($periodId):[],
            'workTimeCorrections'=>$workTimeCorrections,
            'canAdjust'=>$gate->allows($actor,'hrd.payroll.adjustment.one_period.create'),
            'canReviewAdjustment'=>$gate->allows($actor,'hrd.payroll.adjustment.review'),
            'canCreateWorkTimeCorrection'=>$gate->allows($actor,'hrd.payroll.correction.create'),
            'canDecideWorkTimeCorrection'=>$gate->allows($actor,'hrd.payroll.correction.decide'),
            'canApprove'=>$gate->allows($actor,'hrd.payroll.approve'),
            'canRecalculate'=>$gate->allows($actor,'hrd.payroll.recalculate'),
            'canConfirmZero'=>$gate->allows($actor,'hrd.payroll.zero.confirm'),
            'stepperPermissions'=>$this->payrollStepperPermissions($actor,$gate),
            'csrf'=>$_SESSION['_hrd_csrf']??'',
        ]);
    }
    public function ReviewApi(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $periodId=(int)($this->value($request,'period_id')??0);
        return (new JsonResponder())->success($this->reviewService()->review($periodId),'Review payroll berhasil dimuat.');
    }
    public function Preview(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        $periodId=(int)($input['period_id']??0);
        $employeeId=isset($input['employee_id'])&&$input['employee_id']!==''?(int)$input['employee_id']:null;
        $review=$this->reviewService()->review($periodId,$employeeId);
        return (new JsonResponder())->success($review,'Preview payroll berhasil dihitung dari snapshot dan adjustment accepted.');
    }
    public function CreateAdjustment(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        $id=$this->adjustments()->create($input,$this->actorId($session));
        $onePeriodComponent=in_array((string)($input['adjustment_type']??''),['bonus','allowance_one_off','other_earning','deduction'],true);
        $status=$onePeriodComponent?'accepted':'proposed';
        $this->audit($session,'hr.payroll.adjustment.created',$id,null,['status'=>$status]);
        $message=$onePeriodComponent
            ? 'Adjustment tersimpan. Snapshot payroll belum berubah; minta hitung ulang untuk membuat revisi baru.'
            : 'Usulan penyesuaian payroll berhasil dibuat dan menunggu review.';
        return (new JsonResponder())->success(['id'=>$id,'status'=>$status],$message);
    }
    public function ReviewAdjustment(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        $decision=(string)($input['decision']??'');
        $id=(int)($input['id']??$input['adjustment_id']??0);
        $this->adjustments()->review($id,$this->actorId($session),$decision,$input['reason']??null,isset($input['version'])?(int)$input['version']:null);
        $this->audit($session,'hr.payroll.adjustment.'.$decision,$id,null,['decision'=>$decision]);
        return (new JsonResponder())->success(null,'Keputusan penyesuaian payroll berhasil disimpan.');
    }
    public function CreateWorkTimeCorrection(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        $id=$this->workTimeCorrections()->create($input,$this->actorId($session));
        return (new JsonResponder())->success(['id'=>$id],'Koreksi menit kerja tersimpan. Periksa status pada daftar; attendance tetap utuh dan koreksi baru berlaku setelah diterima lalu payroll dihitung ulang.');
    }
    public function DecideWorkTimeCorrection(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        $decision=(string)($input['decision']??'');
        $this->workTimeCorrections()->decide(
            (int)($input['id']??$input['adjustment_id']??0),
            $this->actorId($session),
            $decision,
            isset($input['reason'])?(string)$input['reason']:null,
            isset($input['version'])?(int)$input['version']:null
        );
        return (new JsonResponder())->success(['decision'=>$decision],'Keputusan koreksi tersimpan. Jika diterima, buat recalculation eksplisit untuk menghasilkan revisi payroll baru.');
    }
    public function SubmitApproval(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $periodId=(int)($this->value($request,'period_id')??0);
        (new \app\HRD\Modules\Identity\Services\RbacPermissionGate(DB::con()))->assertAllowed($this->actorId($session),'hrd.payroll.adjustment.create');
        $id=WorkflowServiceFactory::make(DB::con())->submit('payroll_period',$periodId,$this->actorId($session));
        $this->audit($session,'hr.payroll.review.submitted',$periodId,null,['approval_request_id'=>$id]);
        return (new JsonResponder())->success(['request_id'=>$id],'Payroll dikirim ke alur maker-checker.');
    }
    public function ApprovalDecision(mixed $request=null,mixed $session=null,mixed $blade=null):array
    {
        $input=$this->input($request);
        WorkflowServiceFactory::make(DB::con())->decide((int)($input['request_id']??0),$this->actorId($session),(string)($input['decision']??''),$input['note']??null);
        return (new JsonResponder())->success(null,'Keputusan approval payroll berhasil disimpan.');
    }
    private function audit(mixed $session,string $event,int $aggregateId,?array $before,array $after):void { try { DB::con()->insert('hr_audit_logs',['actor_id'=>$this->actorId($session),'event_name'=>$event,'aggregate_type'=>'payroll_period','aggregate_id'=>$aggregateId,'correlation_id'=>null,'before_payload'=>$before===null?null:json_encode($before,JSON_UNESCAPED_UNICODE),'after_payload'=>json_encode($after,JSON_UNESCAPED_UNICODE),'created_at'=>date('Y-m-d H:i:s')]); } catch (\Throwable $exception) { error_log('[HRD payroll] audit gagal: '.$exception->getMessage()); } }
    private function service():PayrollService { $db=DB::con(); return new PayrollService($db,new PayrollRepository($db),new TransactionManager($db)); }
    private function adjustments():PayrollAdjustmentService { $db=DB::con(); return new PayrollAdjustmentService($db,new PayrollAdjustmentRepository($db),new TransactionManager($db)); }
    private function workTimeCorrections():PayrollWorkTimeCorrectionService { $db=DB::con(); return new PayrollWorkTimeCorrectionService($db,new PayrollAdjustmentRepository($db),new TransactionManager($db),null,AuditContext::fromServer('hrd')); }
    private function reviewService():PayrollReviewService { $db=DB::con(); return new PayrollReviewService(new PayrollAdjustmentRepository($db),new PayrollAdjustmentPreviewService(new PayrollCalculator(new Pph21TerCalculator(new TaxBracketRepository($db))))); }
    private function presentationService():\app\HRD\Modules\Payroll\Services\PayrollPresentationService { return new \app\HRD\Modules\Payroll\Services\PayrollPresentationService(new PayrollRepository(DB::con())); }
    private function finalization():PayrollFinalizationService { $db=DB::con(); return new PayrollFinalizationService($db,new PayrollAdjustmentRepository($db),new TransactionManager($db)); }
    private function releaseGate():PayrollReleaseGateService { $db=DB::con(); return new PayrollReleaseGateService($db,new \app\HRD\Modules\Identity\Services\RbacPermissionGate($db)); }
    private function calendar():\app\HRD\Modules\Payroll\Services\PayrollCalendarService { $db=DB::con(); return new \app\HRD\Modules\Payroll\Services\PayrollCalendarService($db,new TransactionManager($db)); }
    private function paymentService():PayrollPaymentService { $db=DB::con(); $gate=new \app\HRD\Modules\Identity\Services\RbacPermissionGate($db); return new PayrollPaymentService(new PayrollPaymentRepository($db),new TransactionManager($db),$gate,$gate,new PayrollPaymentProofStorage()); }

    /** @return array{prepare: bool, review: bool, payments: bool, slip: bool} */
    private function payrollStepperPermissions(int $actor, \app\HRD\Contracts\PermissionGate $gate): array
    {
        return [
            'prepare' => $gate->allows($actor, 'hrd.payroll.prepare'),
            'review' => $gate->allows($actor, 'hrd.payroll.review'),
            'payments' => $gate->allows($actor, 'hrd.payroll.payment.view'),
            'slip' => $gate->allows($actor, 'hrd.payroll.slip.view') || $gate->allows($actor, 'hrd.payroll.review'),
        ];
    }
}
