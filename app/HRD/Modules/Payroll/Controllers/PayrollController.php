<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Controllers;

use app\DB;
use app\HRD\Http\HrdController;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\PayrollService;
use app\HRD\Support\JsonResponder;
use app\HRD\Support\TransactionManager;

final class PayrollController extends HrdController
{
    protected function pageDefinition(): array { return ['title' => 'Payroll', 'view' => 'Pages.HRD.Payroll.Index', 'route' => 'HRD-Payroll', 'icon' => 'fa fa-money-check-alt']; }
    protected function pagePayload(mixed $request, array $session): array { return ['periods' => $this->service()->periods()]; }
    public function CreatePeriod(mixed $request=null,mixed $session=null,mixed $blade=null):array { $id=$this->service()->createPeriod($this->input($request)); return (new JsonResponder())->success(['id'=>$id],'Periode payroll draft dibuat.'); }
    public function Calculate(mixed $request=null,mixed $session=null,mixed $blade=null):array { $count=$this->service()->calculate((int)$this->value($request,'id')); return (new JsonResponder())->success(['employees'=>$count],'Payroll draft dihitung dan masuk review. Finalisasi produksi masih dinonaktifkan.'); }
    private function service():PayrollService { $db=DB::con(); return new PayrollService($db,new PayrollRepository($db),new TransactionManager($db)); }
}
