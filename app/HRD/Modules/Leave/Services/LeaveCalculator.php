<?php

declare(strict_types=1);

namespace app\HRD\Modules\Leave\Services;

use DateTimeImmutable;

final class LeaveCalculator
{
    /** @return list<string> */
    public function workingDates(string $start, string $end, callable $isWorkday): array
    {
        $from = new DateTimeImmutable($start); $to = new DateTimeImmutable($end);
        $dates = [];
        for ($date=$from; $date <= $to; $date=$date->modify('+1 day')) if ($isWorkday($date->format('Y-m-d'))) $dates[]=$date->format('Y-m-d');
        return $dates;
    }
}
