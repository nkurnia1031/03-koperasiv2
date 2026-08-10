<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Services;

final class SettlementCalculator
{
    /** @return array{total:float,payable:float,refundable:float} */
    public function calculate(array $expenses,float $advance):array{$total=0;foreach($expenses as $expense){$quantity=(float)($expense['quantity']??0);$unit=(float)($expense['unit_amount']??0);if($quantity<0||$unit<0)throw new \InvalidArgumentException('Biaya perjalanan tidak boleh negatif.');$total+=round($quantity*$unit,2);} $difference=round($total-$advance,2);return ['total'=>round($total,2),'payable'=>(float)max(0,$difference),'refundable'=>(float)max(0,-$difference)];}
}
