<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Services;

use app\HRD\Modules\BusinessTrip\Contracts\VerifiedTripClaimForPayroll;

final class PayrollClaimService
{
    public function __construct(private readonly object $connection)
    {
    }

    /**
     * @return VerifiedTripClaimForPayroll[]
     */
    public function getPendingClaims(?string $from = null, ?string $to = null): array
    {
        $sql = "
            SELECT t.employee_id, t.id as trip_id, t.trip_number, s.payable_to_employee, s.verified_at, s.status
            FROM hr_business_trip_settlements s
            JOIN hr_business_trips t ON t.id = s.trip_id
            WHERE s.status = 'verified' AND s.payable_to_employee > 0
            AND NOT EXISTS (SELECT 1 FROM hr_business_trip_reimbursement_payments p WHERE p.trip_id = s.trip_id AND p.payment_status = 'paid')";
        $params = [];
        if ($from !== null && $to !== null) {
            $sql .= ' AND t.start_date <= ? AND t.end_date >= ?';
            $params = [$to, $from];
        }
        $sql .= ' ORDER BY t.start_date ASC, t.id ASC';
        $rows = $this->connection->run($sql, ...$params) ?: [];

        $claims = [];
        foreach ($rows as $row) {
            $claims[] = new VerifiedTripClaimForPayroll(
                (int)$row->employee_id,
                (int)$row->trip_id,
                $row->trip_number,
                (float)$row->payable_to_employee,
                'TRIP-SETTLEMENT-' . $row->trip_id,
                (string)$row->verified_at
            );
        }

        return $claims;
    }

    /**
     * Claims eligible for the payroll work period and its cutoff.
     * A claim verified after cutoff remains available for the next period.
     *
     * @return VerifiedTripClaimForPayroll[]
     */
    public function getVerifiedForPayroll(string $from, string $to, string $cutoff): array
    {
        $rows = $this->connection->run(
            "SELECT t.employee_id, t.id AS trip_id, t.trip_number, s.payable_to_employee,
                    s.verified_at, s.status
             FROM hr_business_trip_settlements s
             JOIN hr_business_trips t ON t.id=s.trip_id
             WHERE s.status='verified' AND s.payable_to_employee > 0
            AND NOT EXISTS (SELECT 1 FROM hr_business_trip_reimbursement_payments p WHERE p.trip_id = s.trip_id AND p.payment_status = 'paid')
               AND t.end_date BETWEEN ? AND ?
               AND s.verified_at <= ?
             ORDER BY t.end_date ASC, t.id ASC",
            $from,
            $to,
            $cutoff . ' 23:59:59'
        ) ?: [];

        $claims = [];
        foreach ($rows as $row) {
            $claims[] = new VerifiedTripClaimForPayroll(
                (int) $row->employee_id,
                (int) $row->trip_id,
                (string) $row->trip_number,
                (float) $row->payable_to_employee,
                'TRIP-SETTLEMENT-' . $row->trip_id,
                (string) $row->verified_at
            );
        }
        return $claims;
    }

    public function markAsPosted(int $tripId): void
    {
        $this->connection->update('hr_business_trip_settlements', ['status' => 'posted'], ['trip_id' => $tripId]);
        $this->connection->update('hr_business_trips', ['claim_status' => 'posted'], ['id' => $tripId]);
    }
}
