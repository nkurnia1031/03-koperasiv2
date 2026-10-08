<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use DateTimeImmutable;

final class PayrollCycleService
{
    /** @return array{code:string,start_date:string,end_date:string,attendance_cutoff:string,payment_date:string,payment_is_weekend:bool} */
    public function recommended(?DateTimeImmutable $paymentMonth = null): array
    {
        $month = ($paymentMonth ?? new DateTimeImmutable('now'))->modify('first day of this month');
        $periodEnd = $month->modify('-1 day');
        $periodStart = $periodEnd->modify('first day of this month');
        $paymentDate = $month->setDate((int) $month->format('Y'), (int) $month->format('m'), 25);

        return [
            'code' => 'PAY-' . $periodStart->format('Y-m'),
            'start_date' => $periodStart->format('Y-m-d'),
            'end_date' => $periodEnd->format('Y-m-d'),
            'attendance_cutoff' => $periodEnd->format('Y-m-d'),
            'payment_date' => $paymentDate->format('Y-m-d'),
            'payment_is_weekend' => (int) $paymentDate->format('N') >= 6,
        ];
    }
}
