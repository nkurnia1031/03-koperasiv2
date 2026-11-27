<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use app\HRD\Modules\Payroll\Services\PayrollAdjustmentService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class PayrollAdjustmentServiceTest extends TestCase
{
    public function testCreateStoresAcceptedOnePeriodAdjustmentAndCatalogSnapshot(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $gate = new PayrollAdjustmentFakePermissionGate(true);
        $service = new PayrollAdjustmentService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            $gate
        );

        $id = $service->create([
            'employee_id' => 7,
            'period_id' => 3,
            'adjustment_type' => 'bonus',
            'direction' => 'earning',
            'component_code' => 'bonus',
            'amount' => '500000',
            'reason' => 'Bonus kinerja periode berjalan.',
            'description' => 'Bonus kinerja September',
            'treatment' => 'employee_earning',
            'evidence_reference' => 'BONUS-2026-08-001',
            'idempotency_key' => 'bonus-request-1',
        ], 10);

        self::assertSame(501, $id);
        self::assertCount(2, $connection->inserts);
        self::assertSame('accepted', $connection->inserts[0]['data']['status']);
        self::assertSame(3, $connection->inserts[0]['data']['period_id']);
        self::assertSame(88, $connection->inserts[0]['data']['payroll_id']);
        self::assertSame('bonus', $connection->inserts[0]['data']['component_code']);
        self::assertSame('Bonus kinerja September', $connection->inserts[0]['data']['description']);
        self::assertSame('created', $connection->inserts[1]['data']['action']);
        self::assertNull($connection->inserts[1]['data']['from_status']);
        self::assertSame('accepted', $connection->inserts[1]['data']['to_status']);
        $snapshot = json_decode((string) $connection->inserts[0]['data']['component_snapshot'], true);
        self::assertSame('Bonus kinerja', $snapshot['component_name']);
        self::assertSame('employee_earning', $snapshot['treatment']);
        self::assertSame(1, $snapshot['taxable']);
        self::assertSame('hrd.payroll.adjustment.one_period.create', $gate->lastPermission);
        self::assertStringContainsString('amount_hash', (string) $connection->inserts[1]['data']['after_payload']);
        self::assertStringNotContainsString('500000', (string) $connection->inserts[1]['data']['after_payload']);
    }

    public function testZeroIdSuperAdminKeepsItsActorIdInTheAdjustmentAudit(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $service = $this->service($connection);

        $service->create($this->bonusInput(), 0);

        self::assertSame(0, $connection->inserts[0]['data']['created_by']);
        self::assertSame(0, $connection->inserts[1]['data']['actor_id']);
    }

    public function testDuplicateIdempotencyKeyIsRejectedBeforeInsert(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->idempotency = (object) ['id' => 400, 'status' => 'proposed'];
        $service = $this->service($connection);

        $this->expectException(HrConflictException::class);
        try {
            $service->create($this->bonusInput(), 10);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testEvidenceIsRequiredBeforeStartingLedgerWrite(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $service = $this->service($connection);
        $input = $this->bonusInput();
        unset($input['evidence_reference']);

        $this->expectException(HrValidationException::class);
        try {
            $service->create($input, 10);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testTreatmentMustMatchTheCatalogComponentType(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->component->type = 'deduction';
        $service = $this->service($connection);

        $this->expectException(HrValidationException::class);
        try {
            $service->create($this->bonusInput(), 10);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testDuplicateSourceReferenceIsRejected(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->source = (object) ['id' => 402, 'status' => 'accepted'];
        $service = $this->service($connection);
        $input = $this->bonusInput();
        $input['source_reference'] = 'ATT-2026-08-001';

        $this->expectException(HrConflictException::class);
        try {
            $service->create($input, 10);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testLockedPeriodCannotReceiveNewAdjustment(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->period->status = 'final';
        $service = $this->service($connection);

        $this->expectException(HrConflictException::class);
        try {
            $service->create($this->bonusInput(), 10);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testNewAdjustmentAfterApprovalReopensPeriodForReview(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->period->status = 'approved';
        $service = $this->service($connection);

        $service->create($this->bonusInput(), 10);

        self::assertContains(['status' => 'review', 'version' => 2], array_map(
            static fn (array $update): array => $update['data'],
            array_filter($connection->updates, static fn (array $update): bool => $update['table'] === 'hr_payroll_periods')
        ));
        self::assertContains(['status' => 'draft'], array_map(
            static fn (array $update): array => $update['data'],
            array_filter($connection->updates, static fn (array $update): bool => $update['table'] === 'hr_payrolls')
        ));
    }

    public function testCreatorCannotAcceptOwnAdjustment(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->adjustment = $this->proposedAdjustment(10);
        $service = $this->service($connection);

        $this->expectException(HrAuthorizationException::class);
        try {
            $service->review(501, 10, 'accepted', 'Diperiksa.');
        } finally {
            self::assertSame([], $connection->updates);
        }
    }

    public function testDifferentReviewerAcceptsAndIncrementsVersion(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->adjustment = $this->proposedAdjustment(10);
        $service = $this->service($connection);

        $service->review(501, 11, 'accepted', 'Bukti diverifikasi.', 1);

        self::assertCount(1, $connection->updates);
        self::assertSame('accepted', $connection->updates[0]['data']['status']);
        self::assertSame(2, $connection->updates[0]['data']['version']);
        self::assertSame(11, $connection->updates[0]['data']['reviewed_by']);
        self::assertCount(1, $connection->events);
        self::assertSame('proposed', $connection->events[0]['from_status']);
        self::assertSame('accepted', $connection->events[0]['to_status']);
    }

    public function testStaleVersionIsRejectedBeforeStatusChange(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->adjustment = $this->proposedAdjustment(10);
        $service = $this->service($connection);

        $this->expectException(HrConflictException::class);
        $service->review(501, 11, 'accepted', 'Bukti diverifikasi.', 2);
    }

    public function testPostFinalCorrectionAppendsToTheSamePeriodAndReopensADraftRevision(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->period->status = 'finalized';
        $connection->period->version = 7;
        $connection->referencePayroll = (object) ['id' => 90, 'period_id' => 3, 'employee_id' => 7, 'status' => 'draft'];
        $connection->hasFinalizedSlip = true;
        $connection->finalization = (object) ['id' => 17, 'revision_no' => 2];
        $service = $this->service($connection);

        $id = $service->create([
            'employee_id' => 7,
            'period_id' => 3,
            'adjustment_type' => 'post_final_correction',
            'direction' => 'deduction',
            'amount' => '-100000',
            'reason' => 'Reversal koreksi payroll final.',
            'evidence_reference' => 'MEMO-2026-09-001',
            'source_reference' => 'PAYROLL-FINAL-90',
            'reference_payroll_id' => 90,
        ], 11);

        self::assertSame(501, $id);
        self::assertSame(90, $connection->inserts[0]['data']['reference_payroll_id']);
        self::assertSame('post_final_correction', $connection->inserts[0]['data']['adjustment_type']);
        self::assertSame('proposed', $connection->inserts[0]['data']['status']);
        self::assertSame(3, $connection->inserts[0]['data']['period_id']);
        self::assertSame('draft', $connection->updates[0]['data']['status']);
        self::assertNotContains('hr_approval_requests', array_column($connection->updates, 'table'));
        self::assertSame('hr.payroll.period.reopened_for_revision', $connection->inserts[array_key_last($connection->inserts)]['data']['event_name']);
    }

    public function testRevisionAdjustmentReviewPreservesPriorApprovedRequest(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->period->status = 'draft';
        $connection->finalization = (object) ['id' => 17, 'revision_no' => 2];
        $connection->approvalRequest = (object) ['id' => 120, 'correlation_id' => 'prior-approval', 'status' => 'approved'];
        $adjustment = $this->proposedAdjustment(10);
        $adjustment->adjustment_type = 'post_final_correction';
        $connection->adjustment = $adjustment;
        $service = $this->service($connection);

        $service->review(501, 11, 'accepted', 'Koreksi diverifikasi.', 1);

        self::assertNotContains('hr_approval_requests', array_column($connection->updates, 'table'));
    }

    public function testRevisionAdjustmentReviewStillInvalidatesNewPendingRequest(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->period->status = 'draft';
        $connection->finalization = (object) ['id' => 17, 'revision_no' => 2];
        $connection->approvalRequest = (object) ['id' => 121, 'correlation_id' => 'new-request', 'status' => 'submitted'];
        $adjustment = $this->proposedAdjustment(10);
        $adjustment->adjustment_type = 'post_final_correction';
        $connection->adjustment = $adjustment;
        $service = $this->service($connection);

        $service->review(501, 11, 'accepted', 'Koreksi diverifikasi.', 1);

        $approvalUpdates = array_values(array_filter($connection->updates, static fn(array $update): bool => $update['table'] === 'hr_approval_requests'));
        self::assertCount(1, $approvalUpdates);
        self::assertSame('returned', $approvalUpdates[0]['data']['status']);
    }

    public function testPostFinalCorrectionRejectsCarryForwardPeriod(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->period->status = 'finalized';
        $connection->referencePayroll = (object) ['id' => 90, 'period_id' => 2, 'employee_id' => 7, 'status' => 'final'];
        $connection->hasFinalizedSlip = true;
        $service = $this->service($connection);

        $this->expectException(HrConflictException::class);
        try {
            $service->create([
                'employee_id' => 7,
                'period_id' => 3,
                'adjustment_type' => 'post_final_correction',
                'direction' => 'deduction',
                'amount' => '-100000',
                'reason' => 'Koreksi periode yang sama.',
                'evidence_reference' => 'MEMO-2026-08-001',
                'source_reference' => 'PAYROLL-FINAL-90',
                'reference_payroll_id' => 90,
            ], 11);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testGenericAdjustmentFlowRejectsPaidMinutesDeltaEvenWithoutManualAmount(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $service = $this->service($connection);

        $this->expectException(HrValidationException::class);
        try {
            $service->create([
                'employee_id' => 7,
                'period_id' => 3,
                'adjustment_type' => 'paid_minutes_delta',
                'direction' => 'earning',
                'minutes_delta' => 31,
                'amount' => '0.00',
                'reason' => 'Koreksi menit kerja dengan bukti atasan.',
                'evidence_reference' => 'ATT-MEMO-2026-08-001',
                'source_reference' => 'ATT-2026-08-001',
            ], 10);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testGenericReviewCannotDecideScheduledWorkMinuteCorrections(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $connection->adjustment = (object) [
            'id' => 501,
            'period_id' => 3,
            'adjustment_type' => 'paid_minutes_delta',
            'status' => 'proposed',
            'version' => 1,
            'created_by' => 11,
        ];
        $service = $this->service($connection);

        $this->expectException(HrAuthorizationException::class);
        try {
            $service->review(501, 12, 'accepted', 'Terkonfirmasi.');
        } finally {
            self::assertSame([], $connection->updates);
        }
    }

    public function testNeutralDirectionIsReservedForStatutoryRecalculation(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $service = $this->service($connection);
        $input = $this->bonusInput();
        $input['direction'] = 'neutral';

        $this->expectException(HrValidationException::class);
        try {
            $service->create($input, 10);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testActorWithoutCreatePermissionIsRejected(): void
    {
        $connection = new PayrollAdjustmentFakeConnection();
        $gate = new PayrollAdjustmentFakePermissionGate(false);
        $service = new PayrollAdjustmentService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            $gate
        );

        $this->expectException(HrAuthorizationException::class);
        $service->create($this->bonusInput(), 10);
    }

    /** @return array<string,mixed> */
    private function bonusInput(): array
    {
        return [
            'employee_id' => 7,
            'period_id' => 3,
            'adjustment_type' => 'bonus',
            'direction' => 'earning',
            'component_code' => 'bonus',
            'amount' => '500000',
            'reason' => 'Bonus kinerja periode berjalan.',
            'description' => 'Bonus kinerja September',
            'treatment' => 'employee_earning',
            'evidence_reference' => 'BONUS-2026-08-001',
            'idempotency_key' => 'bonus-request-1',
        ];
    }

    private function proposedAdjustment(int $createdBy): object
    {
        return (object) [
            'id' => 501,
            'employee_id' => 7,
            'period_id' => 3,
            'payroll_id' => 88,
            'adjustment_type' => 'bonus',
            'direction' => 'earning',
            'component_id' => 9,
            'component_code' => 'bonus',
            'amount' => '500000.00',
            'minutes_delta' => null,
            'status' => 'proposed',
            'version' => 1,
            'created_by' => $createdBy,
            'correlation_id' => '11111111-1111-4111-8111-111111111111',
        ];
    }

    private function service(PayrollAdjustmentFakeConnection $connection): PayrollAdjustmentService
    {
        return new PayrollAdjustmentService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollAdjustmentFakePermissionGate(true)
        );
    }
}

final class PayrollAdjustmentFakePermissionGate implements PermissionGate
{
    public ?string $lastPermission = null;

    public function __construct(private readonly bool $allowed)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        return $this->allowed;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        $this->lastPermission = $permission;
        if (!$this->allowed) {
            throw new HrAuthorizationException('Tidak berwenang.');
        }
    }
}

final class PayrollAdjustmentFakeConnection
{
    /** @var list<array{table:string,data:array<string,mixed>}> */
    public array $inserts = [];

    /** @var list<array{table:string,data:array<string,mixed>,where:array<string,mixed>}> */
    public array $updates = [];

    /** @var list<array<string,mixed>> */
    public array $events = [];

    public ?object $period = null;
    public ?object $employee = null;
    public ?object $payroll = null;
    public ?object $referencePayroll = null;
    public ?object $component = null;
    public ?object $idempotency = null;
    public ?object $source = null;
    public ?object $adjustment = null;
    public ?object $finalization = null;
    public ?object $approvalRequest = null;
    public bool $hasFinalizedSlip = false;
    private bool $transaction = false;

    public function __construct()
    {
        $this->period = (object) ['id' => 3, 'code' => 'PAY-2026-08', 'status' => 'review', 'version' => 1, 'payment_date' => '2026-09-25'];
        $this->employee = (object) ['id' => 7, 'employment_status' => 'active', 'deleted_at' => null];
        $this->payroll = (object) ['id' => 88, 'period_id' => 3, 'employee_id' => 7, 'status' => 'draft', 'gross' => '5000000.00', 'deductions' => '0.00', 'net' => '5000000.00'];
        $this->component = (object) [
            'id' => 9,
            'code' => 'bonus',
            'name' => 'Bonus kinerja',
            'type' => 'earning',
            'category' => 'other',
            'taxable' => 1,
            'include_in_gross_up' => 0,
            'formula_type' => 'fixed_monthly',
            'calculation_basis' => 'monthly',
            'active' => 1,
            'deleted_at' => null,
        ];
    }

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_approval_requests')) {
            if ($this->approvalRequest === null) {
                return [];
            }
            $eligibleStatuses = str_contains($sql, "'approved'")
                ? ['submitted', 'in_progress', 'approved']
                : ['submitted', 'in_progress'];

            return in_array((string) $this->approvalRequest->status, $eligibleStatuses, true) ? [$this->approvalRequest] : [];
        }
        if (str_contains($sql, 'FROM hr_payroll_adjustments WHERE idempotency_key')) {
            return $this->idempotency === null ? [] : [$this->idempotency];
        }
        if (str_contains($sql, 'FROM hr_payroll_adjustments WHERE employee_id')) {
            return $this->source === null ? [] : [$this->source];
        }
        if (str_contains($sql, 'FROM hr_payroll_adjustments WHERE id=')) {
            return $this->adjustment === null ? [] : [$this->adjustment];
        }
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return $this->period === null ? [] : [$this->period];
        }
        if (str_contains($sql, 'FROM hr_payroll_slips')) {
            return $this->hasFinalizedSlip ? [(object) ['id' => 71]] : [];
        }
        if (str_contains($sql, 'FROM hr_payroll_finalizations')) {
            return $this->finalization === null ? [] : [$this->finalization];
        }
        if (str_contains($sql, 'FROM hr_employees')) {
            return $this->employee === null ? [] : [$this->employee];
        }
        if (str_contains($sql, 'FROM hr_payrolls WHERE id=')) {
            return $this->referencePayroll === null ? [] : [$this->referencePayroll];
        }
        if (str_contains($sql, 'FROM hr_payrolls WHERE period_id=')) {
            return $this->payroll === null ? [] : [$this->payroll];
        }
        if (str_contains($sql, 'FROM hr_salary_components')) {
            return $this->component === null ? [] : [$this->component];
        }

        return [];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
        if ($table === 'hr_payroll_adjustments') {
            $this->adjustment = (object) array_merge($data, ['id' => 501]);
        }
        if ($table === 'hr_payroll_adjustment_events') {
            $this->events[] = $data;
        }
    }

    public function update(string $table, array $data, array $where): int
    {
        $this->updates[] = ['table' => $table, 'data' => $data, 'where' => $where];
        if ($table === 'hr_payroll_adjustments' && $this->adjustment !== null) {
            foreach ($data as $key => $value) {
                $this->adjustment->{$key} = $value;
            }
        }

        return 1;
    }

    public function lastInsertId(): int
    {
        return 501;
    }

    public function beginTransaction(): void
    {
        $this->transaction = true;
    }

    public function commit(): void
    {
        $this->transaction = false;
    }

    public function rollBack(): void
    {
        $this->transaction = false;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }
}
