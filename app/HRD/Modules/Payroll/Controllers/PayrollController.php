<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\PayrollService;
use app\HRD\Modules\Payroll\Services\PayrollPolicyService;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class PayrollController extends HrdController
{
    protected function pageDefinition(): array { return ['title' => 'Payroll', 'view' => 'Pages.HRD.Payroll.Index', 'route' => 'HRD-Payroll', 'icon' => 'fa fa-money-check-alt']; }
    protected function pagePayload(mixed $request, array $session): array { $service=$this->service(); $uat=$service->uatPolicy(); $can=(new \app\HRD\Modules\Identity\Services\RbacPermissionGate(DB::con()))->allows($this->actorId($session),'hrd.payroll.policy.manage'); return ['periods' => $service->periods(), 'uatPolicy' => $uat,'canManagePolicy'=>$can]; }
    public function SavePolicy(mixed $request=null,mixed $session=null,mixed $blade=null):array { $input=$this->input($request); $result=(new PayrollPolicyService(DB::con()))->save($input,(string)($input['effective_from']??date('Y-m-d'))); $this->audit($session,'hr.payroll.policy.updated',(int)$result['id'],$result['previous'],['version'=>$result['version'],'effective_from'=>$result['effective_from'],'config'=>$result['config']]); return (new JsonResponder())->success(['version'=>$result['version']],'Kebijakan payroll baru berhasil disimpan dan diaudit.'); }
    public function CreatePeriod(mixed $request=null,mixed $session=null,mixed $blade=null):array { $input=$this->input($request); $id=$this->service()->createPeriod($input); $this->audit($session,'hr.payroll.period.created',$id,null,['input'=>array_intersect_key($input,array_flip(['code','start_date','end_date','attendance_cutoff','payment_date']))]); return (new JsonResponder())->success(['id'=>$id],'Periode payroll draft dibuat.'); }
    public function Calculate(mixed $request=null,mixed $session=null,mixed $blade=null):array { $id=(int)$this->value($request,'id'); $count=$this->service()->calculate($id); $this->audit($session,'hr.payroll.draft.calculated',$id,null,['employees'=>$count,'status'=>'review']); return (new JsonResponder())->success(['employees'=>$count],'Payroll draft dihitung dan masuk review. Finalisasi produksi masih dinonaktifkan.'); }
    private function audit(mixed $session,string $event,int $aggregateId,?array $before,array $after):void { try { DB::con()->insert('hr_audit_logs',['actor_id'=>$this->actorId($session),'event_name'=>$event,'aggregate_type'=>'payroll_period','aggregate_id'=>$aggregateId,'correlation_id'=>null,'before_payload'=>$before===null?null:json_encode($before,JSON_UNESCAPED_UNICODE),'after_payload'=>json_encode($after,JSON_UNESCAPED_UNICODE),'created_at'=>date('Y-m-d H:i:s')]); } catch (\Throwable $exception) { error_log('[HRD payroll] audit gagal: '.$exception->getMessage()); } }
    private function service():PayrollService { $db=DB::con(); return new PayrollService($db,new PayrollRepository($db),new TransactionManager($db)); }
}
