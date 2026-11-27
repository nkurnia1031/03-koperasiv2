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
            ? (object) ['id' => 55, 'period_id' => 3, 'employee_id' => 11, 'finalization_id' => 17, 'revision_no' => 2, 'net' => '2500.00']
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

    public function createPaymentRecord(array $record): int
    {
        $record['id'] = count($this->payments) + 1;
        $this->payments[] = $record;
        return (int) $record['id'];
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
