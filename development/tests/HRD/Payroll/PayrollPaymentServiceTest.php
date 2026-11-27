<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Contracts\RoleAuthorizationGate;
use app\HRD\Modules\Payroll\Contracts\PayrollPaymentProofStorageInterface;
use app\HRD\Modules\Payroll\Contracts\PayrollPaymentStore;
use app\HRD\Modules\Payroll\Services\PayrollPaymentService;
use app\HRD\Support\TransactionManager;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class PayrollPaymentServiceTest extends TestCase
{
    public function testPaidPaymentStoresOneMovementWithItsEvidenceReference(): void
    {
        $store = new PayrollPaymentTestStore();
        $proofs = new PayrollPaymentTestProofStorage();
        $service = $this->service($store, $proofs);

        $result = $service->record(7, 3, 55, $this->paidInput(), $this->proofUpload());

        self::assertSame('paid', $result['payment_status']);
        self::assertSame(1, $result['payment_record_id']);
        self::assertCount(1, $store->payments);
        self::assertSame('synthetic-proof-hash', $store->payments[0]['proof_sha256']);
        self::assertSame(1, $proofs->storeCalls);
        self::assertSame('hr.payroll.payment.recorded', $store->auditEvents[0]['event_name']);
        self::assertSame(1, $store->auditEvents[0]['after']['payment_record_id']);
        self::assertSame('hrd', $store->auditEvents[0]['workspace']);
        self::assertMatchesRegularExpression('/^[a-f0-9-]{36}$/D', $store->auditEvents[0]['correlation_id']);
    }

    public function testRetryWithSameIdempotencyKeyDoesNotCreateAnotherPaymentMovement(): void
    {
        $store = new PayrollPaymentTestStore();
        $proofs = new PayrollPaymentTestProofStorage();
        $service = $this->service($store, $proofs);
        $input = $this->paidInput();

        $service->record(7, 3, 55, $input, $this->proofUpload());
        $retry = $service->record(7, 3, 55, $input, $this->proofUpload());

        self::assertTrue($retry['duplicate']);
        self::assertCount(1, $store->payments);
        self::assertSame(1, $proofs->storeCalls);
        self::assertCount(1, $store->auditEvents);
    }

    public function testDifferentRequestCannotPostSecondPaymentForSamePeriodAndEmployee(): void
    {
        $store = new PayrollPaymentTestStore();
        $proofs = new PayrollPaymentTestProofStorage();
        $service = $this->service($store, $proofs);
        $service->record(7, 3, 55, $this->paidInput(), $this->proofUpload());

        $input = $this->paidInput();
        $input['idempotency_key'] = str_repeat('b', 64);
        try {
            $service->record(7, 3, 55, $input, $this->proofUpload());
            self::fail('A second paid movement for the same period and employee must be rejected.');
        } catch (HrConflictException $exception) {
            self::assertStringContainsString('sudah tercatat', $exception->getMessage());
        }

        self::assertCount(1, $store->payments);
        self::assertSame(1, $proofs->storeCalls);
    }

    public function testPaidRecordMustMatchFinalSlipAndIncludeActualPaymentDetails(): void
    {
        $store = new PayrollPaymentTestStore();
        $proofs = new PayrollPaymentTestProofStorage();
        $service = $this->service($store, $proofs);

        $input = $this->paidInput();
        $input['amount'] = '2499.99';
        try {
            $service->record(7, 3, 55, $input, $this->proofUpload());
            self::fail('Paid amount must equal the final slip net amount.');
        } catch (HrValidationException $exception) {
            self::assertArrayHasKey('amount', $exception->errors());
        }

        $input = $this->paidInput();
        $input['transaction_reference'] = '';
        try {
            $service->record(7, 3, 55, $input, $this->proofUpload());
            self::fail('A transaction reference is required for a paid record.');
        } catch (HrValidationException $exception) {
            self::assertArrayHasKey('transaction_reference', $exception->errors());
        }

        self::assertSame([], $store->payments);
        self::assertSame(0, $proofs->storeCalls);
    }

    public function testUnpaidStatusCanBeSavedThenTransitionedToPaid(): void
    {
        $store = new PayrollPaymentTestStore();
        $proofs = new PayrollPaymentTestProofStorage();
        $service = $this->service($store, $proofs);

        $unpaid = $service->record(7, 3, 55, [
            'status' => 'unpaid',
            'idempotency_key' => str_repeat('c', 64),
        ], []);
        $paid = $service->record(7, 3, 55, $this->paidInput(), $this->proofUpload());

        self::assertSame('unpaid', $unpaid['payment_status']);
        self::assertSame('paid', $paid['payment_status']);
        self::assertCount(1, $store->payments);
        self::assertSame('paid', $store->paymentStatuses['3:11']['payment_status']);
        self::assertCount(2, $store->auditEvents);
    }

    public function testOnlyBendaharaWithSensitivePermissionCanExport(): void
    {
        $store = new PayrollPaymentTestStore();
        $proofs = new PayrollPaymentTestProofStorage();
        $permissions = new PayrollPaymentTestPermissionGate();
        $roles = new PayrollPaymentTestRoleGate();
        $roles->roleCodes = [];
        $service = $this->service($store, $proofs, $permissions, $roles);

        $this->expectException(HrAuthorizationException::class);
        $service->export(7, 3, 'csv');
    }

    public function testOnlyPaymentViewPermissionCanReadProof(): void
    {
        $store = new PayrollPaymentTestStore();
        $proofs = new PayrollPaymentTestProofStorage();
        $permissions = new PayrollPaymentTestPermissionGate();
        $permissions->allowed['hrd.payroll.payment.view'] = false;
        $service = $this->service($store, $proofs, $permissions);

        $this->expectException(HrAuthorizationException::class);
        $service->proof(7, 1);
    }

    public function testReadOnlyPayrollViewerCanReadProofButCannotRecordOrExport(): void
    {
        $store = new PayrollPaymentTestStore();
        $store->payments[] = [
            'id' => 1,
            'storage_path' => '2026/11/synthetic-proof.pdf',
            'proof_mime_type' => 'application/pdf',
            'proof_extension' => 'pdf',
            'proof_file_size' => 20,
            'proof_sha256' => 'synthetic-proof-hash',
        ];
        $proofs = new PayrollPaymentTestProofStorage();
        $permissions = new PayrollPaymentTestPermissionGate();
        $permissions->allowed['hrd.payroll.payment.record'] = false;
        $permissions->allowed['hrd.payroll.payment.export'] = false;
        $permissions->allowed['hrd.payroll.sensitive'] = false;
        $roles = new PayrollPaymentTestRoleGate();
        $roles->roleCodes = ['auditor'];
        $service = $this->service($store, $proofs, $permissions, $roles);

        $page = $service->page(8, 3);
        self::assertFalse($page['canRecord']);
        self::assertFalse($page['canExport']);
        self::assertSame('synthetic-proof-content', $service->proof(8, 1)['content']);

        try {
            $service->record(8, 3, 55, [], []);
            self::fail('Read-only payroll viewers must not record a payment.');
        } catch (HrAuthorizationException) {
            self::assertSame([], $store->paymentStatuses);
        }

        try {
            $service->export(8, 3, 'csv');
            self::fail('Read-only payroll viewers must not export bank details.');
        } catch (HrAuthorizationException) {
            self::assertSame(0, $proofs->storeCalls);
        }
    }

    public function testPaymentPageProvidesItsSelectedPeriodAndStatusCounts(): void
    {
        $store = new PayrollPaymentTestStore();
        $store->rows = [
            (object) ['payment_status' => 'paid'],
            (object) ['payment_status' => 'unpaid'],
            (object) ['payment_status' => 'not_due'],
        ];
        $service = $this->service($store, new PayrollPaymentTestProofStorage());

        $page = $service->page(7, 3);

        self::assertSame(3, (int) $page['selectedPeriod']->id);
        self::assertSame(1, $page['paidCount']);
        self::assertSame(1, $page['unpaidCount']);
        self::assertCount(3, $page['rows']);
    }

    public function testAdditionalPaymentSettlesOnlyTheRemainingDifferenceAndReplayIsIdempotent(): void
    {
        $store = new PayrollPaymentTestStore();
        $store->slipNet = '2700.00';
        $store->payments[] = [
            'id' => 9,
            'period_id' => 3,
            'employee_id' => 11,
            'amount' => '2500.00',
            'idempotency_key' => str_repeat('a', 64),
        ];
        $proofs = new PayrollPaymentTestProofStorage();
        $service = $this->service($store, $proofs);
        $input = $this->settlementInput('additional_payment', '150.00', str_repeat('d', 64));

        $result = $service->recordSettlement(7, 3, 55, $input, $this->proofUpload());
        $retry = $service->recordSettlement(7, 3, 55, $input, $this->proofUpload());

        self::assertSame('additional_payment', $result['movement_type']);
        self::assertSame('50.00', $result['remaining_difference']);
        self::assertFalse($result['duplicate']);
        self::assertTrue($retry['duplicate']);
        self::assertCount(1, $store->settlementMovements);
        self::assertSame('synthetic-proof-hash', $store->settlementMovements[0]['proof_sha256']);
        self::assertSame(1, $proofs->storeCalls);
        self::assertSame('hr.payroll.payment.additional_recorded', $store->auditEvents[0]['event_name']);
    }

    public function testRefundMustMatchAnExistingOverpaymentAndCannotExceedIt(): void
    {
        $store = new PayrollPaymentTestStore();
        $store->slipNet = '2400.00';
        $store->payments[] = [
            'id' => 9,
            'period_id' => 3,
            'employee_id' => 11,
            'amount' => '2500.00',
            'idempotency_key' => str_repeat('a', 64),
        ];
        $proofs = new PayrollPaymentTestProofStorage();
        $service = $this->service($store, $proofs);
        $excessive = $this->settlementInput('refund', '100.01', str_repeat('e', 64));

        try {
            $service->recordSettlement(7, 3, 55, $excessive, $this->proofUpload());
            self::fail('A refund cannot exceed the actual overpayment.');
        } catch (HrValidationException $exception) {
            self::assertArrayHasKey('amount', $exception->errors());
        }
        self::assertSame([], $store->settlementMovements);
        self::assertSame(0, $proofs->storeCalls);

        $valid = $this->settlementInput('refund', '60.00', str_repeat('f', 64));
        $result = $service->recordSettlement(7, 3, 55, $valid, $this->proofUpload());
        self::assertSame('-40.00', $result['remaining_difference']);
        self::assertCount(1, $store->settlementMovements);
    }

    public function testFullRefundRemainsAvailableWhenTheNewApprovedNetIsZero(): void
    {
        $store = new PayrollPaymentTestStore();
        $store->slipNet = '0.00';
        $store->payments[] = [
            'id' => 9,
            'period_id' => 3,
            'employee_id' => 11,
            'amount' => '2500.00',
            'idempotency_key' => str_repeat('a', 64),
        ];
        $service = $this->service($store, new PayrollPaymentTestProofStorage());

        $result = $service->recordSettlement(7, 3, 55, $this->settlementInput('refund', '2500.00', str_repeat('1', 64)), $this->proofUpload());

        self::assertSame('0.00', $result['remaining_difference']);
        self::assertSame('refund', $store->settlementMovements[0]['movement_type']);
    }

    public function testSettlementRequiresRecordedBasePaymentAndBendaharaRole(): void
    {
        $store = new PayrollPaymentTestStore();
        $proofs = new PayrollPaymentTestProofStorage();
        $service = $this->service($store, $proofs);
        try {
            $service->recordSettlement(7, 3, 55, $this->settlementInput('additional_payment', '10.00', str_repeat('d', 64)), $this->proofUpload());
            self::fail('Settlement must follow a recorded base payment or earlier settlement.');
        } catch (HrConflictException $exception) {
            self::assertStringContainsString('pembayaran dasar', $exception->getMessage());
        }

        $roles = new PayrollPaymentTestRoleGate();
        $roles->roleCodes = ['payroll_admin'];
        $denied = $this->service($store, $proofs, new PayrollPaymentTestPermissionGate(), $roles);
        $this->expectException(HrAuthorizationException::class);
        $denied->recordSettlement(7, 3, 55, $this->settlementInput('additional_payment', '10.00', str_repeat('c', 64)), $this->proofUpload());
    }

    public function testSensitivePaymentViewerWithoutSensitivePermissionOrReadOnlyRoleIsDenied(): void
    {
        $permissions = new PayrollPaymentTestPermissionGate();
        $permissions->allowed['hrd.payroll.sensitive'] = false;
        $roles = new PayrollPaymentTestRoleGate();
        $roles->roleCodes = ['employee'];
        $service = $this->service(
            new PayrollPaymentTestStore(),
            new PayrollPaymentTestProofStorage(),
            $permissions,
            $roles
        );

        $this->expectException(HrAuthorizationException::class);
        $service->page(8, 3);
    }

    private function service(
        PayrollPaymentTestStore $store,
        PayrollPaymentTestProofStorage $proofs,
        ?PayrollPaymentTestPermissionGate $permissions = null,
        ?PayrollPaymentTestRoleGate $roles = null
    ): PayrollPaymentService {
        return new PayrollPaymentService(
            $store,
            new TransactionManager(new PayrollPaymentTestConnection()),
            $permissions ?? new PayrollPaymentTestPermissionGate(),
            $roles ?? new PayrollPaymentTestRoleGate(),
            $proofs,
            null,
            new DateTimeImmutable('2026-11-27')
        );
    }

    /** @return array<string,string> */
    private function paidInput(): array
    {
        return [
            'status' => 'paid',
            'amount' => '2500.00',
            'payment_date' => '2026-11-27',
            'transaction_reference' => 'UAT-TRANSFER-1',
            'idempotency_key' => str_repeat('a', 64),
        ];
    }

    /** @return array<string,string> */
    private function settlementInput(string $type, string $amount, string $key): array
    {
        return [
            'movement_type' => $type,
            'amount' => $amount,
            'actual_date' => '2026-11-27',
            'transaction_reference' => 'UAT-SETTLEMENT-1',
            'idempotency_key' => $key,
        ];
    }

    /** @return array<string,mixed> */
    private function proofUpload(): array
    {
        return ['tmp_name' => 'synthetic-proof', 'error' => UPLOAD_ERR_OK, 'size' => 20];
    }
}

final class PayrollPaymentTestStore implements PayrollPaymentStore
{
    /** @var list<array<string,mixed>> */
    public array $payments = [];
    /** @var list<object> */
    public array $rows = [];
    /** @var array<string,array<string,mixed>> */
    public array $paymentStatuses = [];
    /** @var list<array<string,mixed>> */
    public array $auditEvents = [];
    /** @var list<array<string,mixed>> */
    public array $settlementMovements = [];
    public string $slipNet = '2500.00';

    public function periods(): array
    {
        return [(object) ['id' => 3, 'code' => 'UAT-2026-11', 'status' => 'finalized']];
    }

    public function period(int $periodId, bool $lock = false): ?object
    {
        return $periodId === 3 ? (object) ['id' => 3, 'code' => 'UAT-2026-11', 'status' => 'finalized'] : null;
    }

    public function paymentRows(int $periodId): array
    {
        return $this->rows;
    }

    public function unpaidTransferRows(int $periodId): array
    {
        return [];
    }

    public function currentFinalizedSlip(int $periodId, int $slipId, bool $lock = false): ?object
    {
        return ($periodId === 3 && $slipId === 55)
            ? (object) ['id' => 55, 'period_id' => 3, 'employee_id' => 11, 'finalization_id' => 17, 'revision_no' => 3, 'net' => $this->slipNet]
            : null;
    }

    public function paymentByIdempotencyKey(string $key): ?object
    {
        foreach ($this->payments as $payment) {
            if ($payment['idempotency_key'] === $key) return (object) $payment;
        }

        return null;
    }

    public function paymentForPeriodEmployee(int $periodId, int $employeeId): ?object
    {
        foreach ($this->payments as $payment) {
            if ($payment['period_id'] === $periodId && $payment['employee_id'] === $employeeId) return (object) $payment;
        }

        return null;
    }

    public function paymentStatusForPeriodEmployee(int $periodId, int $employeeId): ?object
    {
        $status = $this->paymentStatuses[$periodId . ':' . $employeeId] ?? null;
        return $status === null ? null : (object) $status;
    }

    public function paymentProof(int $paymentRecordId): ?object
    {
        foreach ($this->payments as $payment) {
            if ($payment['id'] === $paymentRecordId) return (object) $payment;
        }

        return null;
    }

    public function settlementMovementByIdempotencyKey(string $key): ?object
    {
        foreach ($this->settlementMovements as $movement) {
            if ($movement['idempotency_key'] === $key) return (object) $movement;
        }

        return null;
    }

    public function settlementTotalsForPeriodEmployee(int $periodId, int $employeeId): ?object
    {
        $base = array_values(array_filter($this->payments, static fn(array $row): bool => (int) $row['period_id'] === $periodId && (int) $row['employee_id'] === $employeeId));
        $movements = array_values(array_filter($this->settlementMovements, static fn(array $row): bool => (int) $row['period_id'] === $periodId && (int) $row['employee_id'] === $employeeId));

        return (object) [
            'base_paid_amount' => number_format(array_sum(array_map(static fn(array $row): float => (float) $row['amount'], $base)), 2, '.', ''),
            'base_payment_count' => count($base),
            'additional_paid_amount' => number_format(array_sum(array_map(static fn(array $row): float => $row['movement_type'] === 'additional_payment' ? (float) $row['amount'] : 0.0, $movements)), 2, '.', ''),
            'refund_amount' => number_format(array_sum(array_map(static fn(array $row): float => $row['movement_type'] === 'refund' ? (float) $row['amount'] : 0.0, $movements)), 2, '.', ''),
            'movement_count' => count($movements),
        ];
    }

    public function settlementMovementsForPeriod(int $periodId, ?int $employeeId = null): array
    {
        $rows = array_values(array_filter($this->settlementMovements, static fn(array $row): bool => (int) $row['period_id'] === $periodId && ($employeeId === null || (int) $row['employee_id'] === $employeeId)));

        return array_map(static fn(array $row): object => (object) $row, $rows);
    }

    public function settlementProof(int $movementId): ?object
    {
        foreach ($this->settlementMovements as $movement) {
            if ((int) $movement['id'] === $movementId) return (object) $movement;
        }

        return null;
    }

    public function createPaymentRecord(array $record): int
    {
        $record['id'] = count($this->payments) + 1;
        $this->payments[] = $record;
        return (int) $record['id'];
    }

    public function createSettlementMovement(array $movement): int
    {
        $movement['id'] = count($this->settlementMovements) + 1;
        $this->settlementMovements[] = $movement;

        return (int) $movement['id'];
    }

    public function savePaymentStatus(array $status): void
    {
        $this->paymentStatuses[$status['period_id'] . ':' . $status['employee_id']] = $status;
    }

    public function writeAudit(array $event): void
    {
        $this->auditEvents[] = $event;
    }
}

final class PayrollPaymentTestProofStorage implements PayrollPaymentProofStorageInterface
{
    public int $storeCalls = 0;
    public int $readCalls = 0;
    /** @var list<string> */
    public array $removedPaths = [];

    public function inspect(array $upload): array
    {
        return [
            'tmp_name' => (string) ($upload['tmp_name'] ?? ''),
            'sha256' => 'synthetic-proof-hash',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 20,
        ];
    }

    public function store(array $inspection): array
    {
        $this->storeCalls++;
        return [
            'storage_path' => '2026/11/synthetic-proof.pdf',
            'sha256' => $inspection['sha256'],
            'mime_type' => $inspection['mime_type'],
            'extension' => $inspection['extension'],
            'file_size' => $inspection['file_size'],
        ];
    }

    public function read(array $proof): array
    {
        $this->readCalls++;
        return ['content' => 'synthetic-proof-content', 'mime_type' => 'application/pdf', 'extension' => 'pdf'];
    }

    public function delete(string $storagePath): void
    {
        $this->removedPaths[] = $storagePath;
    }
}

final class PayrollPaymentTestPermissionGate implements PermissionGate
{
    /** @var array<string,bool> */
    public array $allowed = [
        'hrd.payroll.payment.view' => true,
        'hrd.payroll.payment.record' => true,
        'hrd.payroll.payment.export' => true,
        'hrd.payroll.sensitive' => true,
    ];

    public function allows(int $actorId, string $permission): bool
    {
        return $this->allowed[$permission] ?? false;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allows($actorId, $permission)) throw new HrAuthorizationException('Izin tidak tersedia.');
    }
}

final class PayrollPaymentTestRoleGate implements RoleAuthorizationGate
{
    /** @var list<string> */
    public array $roleCodes = ['bendahara'];

    public function allowsRole(int $actorId, string $roleCode): bool
    {
        return in_array($roleCode, $this->roleCodes, true);
    }

    public function roleCodesForActor(int $actorId): array
    {
        return $this->roleCodes;
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return in_array('super_admin', $this->roleCodes, true);
    }
}

final class PayrollPaymentTestConnection
{
    private bool $inTransaction = false;

    public function beginTransaction(): void
    {
        $this->inTransaction = true;
    }

    public function commit(): void
    {
        $this->inTransaction = false;
    }

    public function rollBack(): void
    {
        $this->inTransaction = false;
    }

    public function inTransaction(): bool
    {
        return $this->inTransaction;
    }
}
