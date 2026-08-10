<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Contracts;

/**
 * Data Transfer Object untuk Payroll.
 */
final class VerifiedTripClaimForPayroll
{
    public function __construct(
        public readonly int $employeeId,
        public readonly int $tripId,
        public readonly string $tripNumber,
        public readonly float $payableAmount,
        public readonly string $postingReference,
        public readonly string $verifiedAt
    ) {
    }
}
