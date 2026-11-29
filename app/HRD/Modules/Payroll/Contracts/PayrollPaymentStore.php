<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Contracts;

interface PayrollPaymentStore
{
    /** @return list<object> */
    public function periods(): array;

    public function period(int $periodId, bool $lock = false): ?object;

    /** @return list<object> Rows contain payment status and proof reference, never bank details. */
    public function paymentRows(int $periodId): array;

    /** @return list<object> Current unpaid transfer rows; contains bank details and must be permission gated. */
    public function unpaidTransferRows(int $periodId): array;

    public function currentFinalizedSlip(int $periodId, int $slipId, bool $lock = false): ?object;

    public function paymentByIdempotencyKey(string $key): ?object;

    public function paymentForPeriodEmployee(int $periodId, int $employeeId): ?object;

    public function paymentStatusForPeriodEmployee(int $periodId, int $employeeId): ?object;

    public function paymentProof(int $paymentRecordId): ?object;

    public function settlementMovementByIdempotencyKey(string $key): ?object;

    public function settlementTotalsForPeriodEmployee(int $periodId, int $employeeId): ?object;

    /** @return list<object> */
    public function settlementMovementsForPeriod(int $periodId, ?int $employeeId = null): array;

    public function settlementProof(int $movementId): ?object;

    /** @param array<string,mixed> $record */
    public function createPaymentRecord(array $record): int;

    /** @param array<string,mixed> $movement */
    public function createSettlementMovement(array $movement): int;

    /** @param array<string,mixed> $status */
    public function savePaymentStatus(array $status): void;

    /** @param array<string,mixed> $event */
    public function writeAudit(array $event): void;
}
