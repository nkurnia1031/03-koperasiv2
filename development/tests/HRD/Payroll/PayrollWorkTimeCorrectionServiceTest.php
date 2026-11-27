<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\PayrollService;
use app\HRD\Modules\Payroll\Services\PayrollWorkTimeCorrectionService;
use app\HRD\Support\AuditContext;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class PayrollWorkTimeCorrectionServiceTest extends TestCase
{
    public function testCreateStoresScheduleEvidenceAndRequestAuditWithoutChangingAttendance(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $service = $this->service($connection);

        $id = $service->create($this->input(), 11);

        self::assertSame(501, $id);
        self::assertSame('proposed', $connection->inserts[0]['data']['status']);
        self::assertSame(71, $connection->inserts[0]['data']['schedule_assignment_id']);
        self::assertSame(19, $connection->inserts[0]['data']['schedule_id']);
        self::assertSame(480, $connection->inserts[0]['data']['scheduled_minutes']);
        self::assertSame('SUP-2026-09-01', $connection->inserts[0]['data']['supervisor_confirmation_reference']);
        self::assertSame('ATT-2026-09-01', $connection->inserts[0]['data']['evidence_reference']);
        self::assertSame('created', $connection->inserts[1]['data']['action']);
        self::assertSame('hr.payroll.work_time_correction.created', $connection->inserts[2]['data']['event_name']);
        self::assertSame('hrd', $connection->inserts[2]['data']['workspace']);
        self::assertSame('192.0.2.10', $connection->inserts[2]['data']['ip_address']);
        self::assertSame('Payroll test agent', $connection->inserts[2]['data']['user_agent']);
        self::assertSame([], array_values(array_filter($connection->updates, static fn(array $update): bool => $update['table'] === 'hr_attendances')));
        self::assertNotSame([], array_values(array_filter($connection->queries, static fn(array $query): bool => str_contains($query['sql'], 'FROM hr_attendances'))));
        self::assertSame([], array_values(array_filter($connection->queries, static fn(array $query): bool => preg_match('/\b(INSERT|UPDATE|DELETE)\b.*hr_attendances/i', $query['sql']) === 1)));
    }

    public function testOlderPendingApprovalBlocksCorrectionWhenLatestApprovalIsReturned(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->approvalRows = [
            (object) ['id' => 8, 'status' => 'submitted'],
            (object) ['id' => 9, 'status' => 'returned'],
        ];
        $service = $this->service($connection);

        $this->expectException(HrConflictException::class);
        try {
            $service->create($this->input(), 11);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testRecalculationCannotReplaceRevisionWhileApprovalIsPending(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->approvalRows = [(object) ['id' => 8, 'status' => 'in_progress']];
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));

        $this->expectException(HrConflictException::class);
        try {
            $service->recalculate(3, 11, 4);
        } finally {
            self::assertSame([], array_values(array_filter(
                $connection->queries,
                static fn(array $query): bool => str_contains($query['sql'], 'hr_payroll_calculation_runs')
            )));
            self::assertSame([], array_values(array_filter(
                $connection->updates,
                static fn(array $update): bool => $update['table'] === 'hr_payroll_calculation_runs'
            )));
        }
    }

    public function testUnsupportedFallbackScheduleIsRejectedBeforeWrites(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->scheduleRows = [];
        $service = $this->service($connection);

        $this->expectException(HrValidationException::class);
        try {
            $service->create($this->input(), 11);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testWorkDateAfterAttendanceCutoffIsRejectedBeforeWrites(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->period->attendance_cutoff = '2026-09-10';
        $service = $this->service($connection);
        $input = $this->input();
        $input['work_date'] = '2026-09-11';

        $this->expectException(HrValidationException::class);
        try {
            $service->create($input, 11);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testMissingEvidenceIsRejectedBeforeAnyWrite(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $service = $this->service($connection);
        $input = $this->input();
        $input['evidence_reference'] = '';

        $this->expectException(HrValidationException::class);
        try {
            $service->create($input, 11);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testCorrectionCannotExceedScheduledMinutesForItsDate(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $service = $this->service($connection);
        $input = $this->input();
        $input['minutes_delta'] = 481;

        $this->expectException(HrValidationException::class);
        try {
            $service->create($input, 11);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testNegativeCorrectionCannotExceedPaidMinutesForItsDate(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $service = $this->service($connection);
        $input = $this->input();
        $input['minutes_delta'] = -1;

        $this->expectException(HrValidationException::class);
        try {
            $service->create($input, 11);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testMissingSupervisorConfirmationIsRejectedBeforeTransactionWrites(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $service = $this->service($connection);
        $input = $this->input();
        $input['supervisor_confirmation_reference'] = '';

        $this->expectException(HrValidationException::class);
        try {
            $service->create($input, 11);
        } finally {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testCreatorWhoHasDecisionPermissionCanAcceptTheirOwnCorrection(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->adjustment = $this->proposedCorrection(11);
        $service = $this->service($connection);

        $service->decide(501, 11, 'accepted', null, 1);

        self::assertSame('accepted', $connection->updates[0]['data']['status']);
        self::assertSame(2, $connection->updates[0]['data']['version']);
        self::assertSame(11, $connection->updates[0]['data']['reviewed_by']);
        self::assertSame('accepted', $connection->inserts[0]['data']['to_status']);
        self::assertSame('hr.payroll.work_time_correction.accepted', $connection->inserts[1]['data']['event_name']);
        $periodLockIndex = null;
        $adjustmentLockIndex = null;
        foreach ($connection->queries as $index => $query) {
            if (str_contains($query['sql'], 'FROM hr_payroll_periods') && str_contains($query['sql'], 'FOR UPDATE')) {
                $periodLockIndex = $index;
            }
            if (str_contains($query['sql'], 'FROM hr_payroll_adjustments WHERE id=?') && str_contains($query['sql'], 'FOR UPDATE')) {
                $adjustmentLockIndex = $index;
            }
        }
        self::assertNotNull($periodLockIndex);
        self::assertNotNull($adjustmentLockIndex);
        self::assertLessThan($adjustmentLockIndex, $periodLockIndex);
    }

    public function testDecisionRejectsScheduleSwapEvenWhenDurationMatches(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->scheduleRows[0]->schedule_id = 20;
        $connection->adjustment = $this->proposedCorrection(11);
        $service = $this->service($connection);

        $this->expectException(HrConflictException::class);
        try {
            $service->decide(501, 11, 'accepted', null, 1);
        } finally {
            self::assertSame([], $connection->updates);
        }
    }

    public function testRejectedCorrectionRequiresReasonAndAuditsTheDecision(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->adjustment = $this->proposedCorrection(11);
        $service = $this->service($connection);

        $this->expectException(HrValidationException::class);
        try {
            $service->decide(501, 12, 'rejected', '', 1);
        } finally {
            self::assertSame([], $connection->updates);
        }
    }

    public function testValidRejectionStoresReasonInDecisionAudit(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->adjustment = $this->proposedCorrection(11);
        $service = $this->service($connection);

        $service->decide(501, 12, 'rejected', 'Bukti tidak cocok.', 1);

        self::assertSame('rejected', $connection->updates[0]['data']['status']);
        self::assertSame('Bukti tidak cocok.', json_decode($connection->inserts[0]['data']['after_payload'], true)['decision_reason']);
        self::assertSame('hr.payroll.work_time_correction.rejected', $connection->inserts[1]['data']['event_name']);
    }

    public function testDecisionPermissionIsRequired(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->adjustment = $this->proposedCorrection(11);
        $service = $this->service($connection, false);

        $this->expectException(HrAuthorizationException::class);
        try {
            $service->decide(501, 12, 'accepted', null, 1);
        } finally {
            self::assertSame([], $connection->updates);
        }
    }

    public function testDecisionRejectsStaleVersionAndReplayWithoutSecondEffect(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $connection->adjustment = $this->proposedCorrection(11);
        $service = $this->service($connection);
        $service->decide(501, 12, 'accepted', null, 1);

        $this->expectException(HrConflictException::class);
        $service->decide(501, 12, 'accepted', null, 1);
    }

    public function testCreateIsIdempotentAndActorPermissionIsRequired(): void
    {
        $connection = new PayrollWorkTimeCorrectionFakeConnection();
        $service = $this->service($connection);
        $first = $service->create($this->input(), 11);
        $second = $service->create($this->input(), 11);

        self::assertSame($first, $second);
        self::assertCount(3, $connection->inserts);

        $deniedConnection = new PayrollWorkTimeCorrectionFakeConnection();
        $denied = $this->service($deniedConnection, false);
        $this->expectException(HrAuthorizationException::class);
        $denied->create($this->input(), 11);
    }

    /** @return array<string,mixed> */
    private function input(): array
    {
        return [
            'period_id' => 3,
            'employee_id' => 7,
            'work_date' => '2026-09-01',
            'minutes_delta' => 60,
            'reason' => 'Konfirmasi jam kerja dari supervisor.',
            'supervisor_confirmation_reference' => 'SUP-2026-09-01',
            'evidence_reference' => 'ATT-2026-09-01',
        ];
    }

    private function proposedCorrection(int $createdBy): object
    {
        return (object) [
            'id' => 501,
            'period_id' => 3,
            'employee_id' => 7,
            'adjustment_type' => 'paid_minutes_delta',
            'minutes_delta' => 60,
            'work_date' => '2026-09-01',
            'schedule_assignment_id' => 71,
            'schedule_id' => 19,
            'scheduled_minutes' => 480,
            'supervisor_confirmation_reference' => 'SUP-2026-09-01',
            'evidence_reference' => 'ATT-2026-09-01',
            'reason' => 'Konfirmasi jam kerja dari supervisor.',
            'status' => 'proposed',
            'version' => 1,
            'created_by' => $createdBy,
            'correlation_id' => '10101010-1010-4010-8010-101010101010',
        ];
    }

    private function service(PayrollWorkTimeCorrectionFakeConnection $connection, bool $allowed = true): PayrollWorkTimeCorrectionService
    {
        return new PayrollWorkTimeCorrectionService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollWorkTimeCorrectionFakePermissionGate($allowed),
            new AuditContext('hrd', '192.0.2.10', 'Payroll test agent')
        );
    }
}

final class PayrollWorkTimeCorrectionFakePermissionGate implements PermissionGate
{
    public function __construct(private readonly bool $allowed)
    {
    }

    public function allows(int $actorId, string $permission): bool
    {
        return $this->allowed;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
        if (!$this->allowed) {
            throw new HrAuthorizationException('Permission denied.');
        }
    }
}

final class PayrollWorkTimeCorrectionFakeConnection
{
    /** @var list<array{table:string,data:array<string,mixed>}> */
    public array $inserts = [];
    /** @var list<array{table:string,data:array<string,mixed>,where:array<string,mixed>}> */
    public array $updates = [];
    /** @var list<array{sql:string,params:list<mixed>}> */
    public array $queries = [];
    public object $period;
    public object $employee;
    /** @var list<object> */
    public array $scheduleRows;
    public ?object $adjustment = null;
    public ?object $idempotency = null;
    public ?object $activeCorrection = null;
    /** @var list<object> */
    public array $approvalRows = [];
    private bool $transaction = false;

    public function __construct()
    {
        $this->period = (object) [
            'id' => 3,
            'code' => '2026-09',
            'status' => 'review',
            'version' => 4,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'attendance_cutoff' => '2026-09-30 23:59:59',
            'policy_id' => 4,
        ];
        $this->employee = (object) ['id' => 7, 'employment_status' => 'active', 'deleted_at' => null];
        $this->scheduleRows = [(object) [
            'assignment_id' => 71,
            'schedule_id' => 19,
            'location_id' => 4,
            'is_workday' => 1,
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'break_minutes' => 60,
        ]];
    }

    public function run(string $sql, mixed ...$params): array
    {
        $this->queries[] = ['sql' => $sql, 'params' => $params];
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [$this->period];
        }
        if (str_contains($sql, 'FROM hr_employees')) {
            return [$this->employee];
        }
        if (str_contains($sql, 'idempotency_key=?')) {
            return $this->idempotency === null ? [] : [$this->idempotency];
        }
        if (str_contains($sql, 'FROM hr_employee_assignments x')) {
            return $this->scheduleRows;
        }
        if (str_contains($sql, "adjustment_type='paid_minutes_delta'")) {
            return $this->activeCorrection === null ? [] : [$this->activeCorrection];
        }
        if (str_contains($sql, 'FROM hr_payroll_adjustments WHERE id=?')) {
            return $this->adjustment === null ? [] : [$this->adjustment];
        }
        if (str_contains($sql, 'FROM hr_approval_requests')) {
            $statuses = array_slice($params, 2);
            $matches = array_values(array_filter(
                $this->approvalRows,
                static fn(object $approval): bool => in_array((string) ($approval->status ?? ''), $statuses, true)
            ));
            usort($matches, static fn(object $left, object $right): int => (int) ($right->id ?? 0) <=> (int) ($left->id ?? 0));

            return $matches === [] ? [] : [$matches[0]];
        }

        return [];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
        if ($table === 'hr_payroll_adjustments') {
            $this->idempotency = (object) array_merge($data, ['id' => 501]);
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
