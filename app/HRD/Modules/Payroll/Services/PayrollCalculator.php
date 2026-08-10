<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

final class PayrollCalculator
{
    /** @return array{gross:float,deductions:float,net:float,details:list<array<string,mixed>>} */
    public function calculate(array $input,array $policy):array
    {
        $details=[];$gross=0.0;$deductions=0.0;
        foreach(['base_salary'=>'Gaji Pokok','fixed_allowance'=>'Tunjangan Tetap','other_allowance'=>'Tunjangan Lain'] as $key=>$label){$amount=max(0,(float)($input[$key]??0));if($amount>0){$gross+=$amount;$details[]=['source'=>$key,'description'=>$label,'amount'=>$amount];}}
        // BPJS/PPh21 deliberately remain disabled until client policy is approved.
        foreach(($policy['manual_deductions']??[]) as $item){$amount=max(0,(float)($item['amount']??0));$deductions+=$amount;$details[]=['source'=>'deduction','description'=>(string)($item['description']??'Potongan'),'amount'=>-$amount];}
        return ['gross'=>round($gross,2),'deductions'=>round($deductions,2),'net'=>round($gross-$deductions,2),'details'=>$details];
    }
}
