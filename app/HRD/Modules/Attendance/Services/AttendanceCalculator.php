<?php

declare(strict_types=1);

namespace app\HRD\Modules\Attendance\Services;

use DateTimeImmutable;

final class AttendanceCalculator
{
    public function lateMinutes(DateTimeImmutable $checkIn, ?DateTimeImmutable $scheduledStart, int $tolerance): int
    {
        if ($scheduledStart === null) return 0;
        return max(0, (int) floor(($checkIn->getTimestamp() - $scheduledStart->modify('+' . max(0, $tolerance) . ' minutes')->getTimestamp()) / 60));
    }

    /** @return array{gross:int,effective:int,early:int,overtime:int} */
    public function checkout(DateTimeImmutable $checkIn, DateTimeImmutable $checkOut, ?DateTimeImmutable $scheduledEnd, int $breakMinutes): array
    {
        $gross = max(0, (int) floor(($checkOut->getTimestamp() - $checkIn->getTimestamp()) / 60));
        return [
            'gross' => $gross,
            'effective' => max(0, $gross - min($gross, max(0, $breakMinutes))),
            'early' => $scheduledEnd ? max(0, (int) floor(($scheduledEnd->getTimestamp() - $checkOut->getTimestamp()) / 60)) : 0,
            'overtime' => $scheduledEnd ? max(0, (int) floor(($checkOut->getTimestamp() - $scheduledEnd->getTimestamp()) / 60)) : 0,
        ];
    }
}
