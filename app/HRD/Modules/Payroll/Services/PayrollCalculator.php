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
        if(!empty($policy['bpjs']['enabled'])){$healthBase=min($gross,(float)($policy['bpjs']['health_wage_cap']??$gross));foreach([['health_employee_rate','BPJS Kesehatan',$healthBase],['jht_employee_rate','BPJS JHT',$gross],['jp_employee_rate','BPJS JP',$gross]] as [$key,$label,$basis]){$amount=round($basis*(float)($policy['bpjs'][$key]??0)/100,2);$deductions+=$amount;if($amount>0)$details[]=['source'=>'bpjs_'.$key,'description'=>$label,'amount'=>-$amount];}}
        if(!empty($policy['pph21']['enabled']) && ($policy['pph21']['method']??'ter_monthly')==='ter_monthly'){$tax=(new Pph21TerCalculator())->calculate($gross,(string)($input['tax_status']??''),(string)($policy['pph21']['category']??'A'));$deductions+=(float)$tax['amount'];if($tax['amount']>0)$details[]=['source'=>'pph21_ter','description'=>'PPh21 TER '.$tax['category'].' ('.$tax['rate'].'%)','amount'=>-$tax['amount']];}
        if(!empty($policy['shortage_deduction']['enabled']) && isset($input['attendance_minutes'])){$missing=max(0,(int)($policy['shortage_deduction']['target_minutes']??0)-(int)$input['attendance_minutes']);$hourly=((float)($input['base_salary']??0)+(float)($input['fixed_allowance']??0))/(float)($policy['shortage_deduction']['hourly_divisor']??173);$amount=round(($missing/60)*$hourly,2);$deductions+=$amount;if($amount>0)$details[]=['source'=>'attendance_shortage','description'=>'Potongan kekurangan jam kerja ('.round($missing/60,2).' jam)','amount'=>-$amount];}
        foreach(($policy['manual_deductions']??[]) as $item){$amount=max(0,(float)($item['amount']??0));$deductions+=$amount;$details[]=['source'=>'deduction','description'=>(string)($item['description']??'Potongan'),'amount'=>-$amount];}
        return ['gross'=>round($gross,2),'deductions'=>round($deductions,2),'net'=>round($gross-$deductions,2),'details'=>$details];
    }
}
