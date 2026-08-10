<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Services;

final class OvertimeCalculator
{
    /** @return array{minutes:int,base_amount:float,amount:float} */
    public function calculate(int $evidenceMinutes,float $baseSalary,float $fixedAllowance,float $divisor,float $multiplier,int $rounding=1,?int $minimum=null,?int $maximum=null):array
    {
        $minutes=max(0,$evidenceMinutes);if($minimum!==null&&$minutes<$minimum)$minutes=0;if($maximum!==null)$minutes=min($minutes,$maximum);$rounding=max(1,$rounding);$minutes=(int)(floor($minutes/$rounding)*$rounding);$base=max(0,$baseSalary+$fixedAllowance);$hourly=$divisor>0?$base/$divisor:0;return ['minutes'=>$minutes,'base_amount'=>round($hourly,2),'amount'=>round(($minutes/60)*$hourly*max(0,$multiplier),2)];
    }
}
