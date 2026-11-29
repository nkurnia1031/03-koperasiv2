<?php

declare(strict_types=1);

namespace Tests\HRD\Workflow;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\RoleAuthorizationGate;
use app\HRD\Modules\Workflow\Repositories\WorkflowRepository;
use app\HRD\Modules\Workflow\Services\ApprovalDecisionSynchronizer;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class WorkflowServiceAuthorizationTest extends TestCase
{
    public function testSuperAdminInboxIncludesEveryCurrentApprovalRole(): void
    {
        $connection = new WorkflowInboxAuthorizationFakeConnection();
        $service = $this->service($connection, new WorkflowInboxRoleGate(true));

        $items = $service->inboxFor(42);

        self::assertSame([901], array_map(static fn (object $item): int => (int) $item->id, $items));
        self::assertCount(1, $connection->queries);
        self::assertStringNotContainsString('approver_role_code IN', $connection->queries[0]['sql']);
    }

    public function testRegularInboxRemainsFilteredByActiveRoleMembership(): void
    {
        $connection = new WorkflowInboxAuthorizationFakeConnection();
        $service = $this->service($connection, new WorkflowInboxRoleGate(false));

        self::assertSame([], $service->inboxFor(42));
        self::assertCount(1, $connection->queries);
        self::assertStringContainsString('approver_role_code IN (?)', $connection->queries[0]['sql']);
        self::assertSame(['manager'], $connection->queries[0]['parameters']);
    }

    public function testRegularInboxIncludesWorkForEveryActiveRole(): void
    {
        $connection = new WorkflowInboxAuthorizationFakeConnection();
        $service = $this->service($connection, new WorkflowInboxRoleGate(false, ['manager', 'bendahara']));

        $service->inboxFor(42);

        self::assertSame(['manager', 'bendahara'], $connection->queries[0]['parameters']);
        self::assertStringContainsString('approver_role_code IN (?,?)', $connection->queries[0]['sql']);
    }

    public function testWhitelistedSuperAdminWithZeroIdCanSubmitAndBeRecordedAsRequester(): void
    {
        $connection = new WorkflowSubmitAuthorizationFakeConnection();
        $service = $this->service($connection, new WorkflowInboxRoleGate(true));

        self::assertSame(77, $service->submit('leave', 901, 0));
        self::assertSame('hr_approval_requests', $connection->inserts[0]['table']);
        self::assertSame(0, $connection->inserts[0]['data']['requester_id']);
        self::assertSame('hr_audit_logs', $connection->inserts[1]['table']);
        self::assertSame(0, $connection->inserts[1]['data']['actor_id']);
    }

    public function testNonSuperAdminCannotSubmitWithZeroRequesterId(): void
    {
        $connection = new WorkflowSubmitAuthorizationFakeConnection();
        $service = $this->service($connection, new WorkflowInboxRoleGate(false));

        try {
            $service->submit('leave', 901, 0);
            self::fail('ID nol harus ditolak untuk actor yang bukan superadmin.');
        } catch (HrValidationException) {
            self::assertSame([], $connection->inserts);
            self::assertSame([], $connection->queries);
        }
    }

    public function testPayrollApprovalLocksPeriodAndChecksCorrectionSnapshotBeforeSubmission(): void
    {
        $connection = new WorkflowSubmitAuthorizationFakeConnection();
        $connection->unrecalculatedPayrollCorrection = true;
        $connection->appliedPayrollCorrection = true;
        $service = $this->service($connection, new WorkflowInboxRoleGate(true));

        self::assertSame(77, $service->submit('payroll_period', 4, 42));

        $periodLockIndex = null;
        $proposedCorrectionIndex = null;
        $acceptedSnapshotIndex = null;
        foreach ($connection->queries as $index => $sql) {
            if (str_contains($sql, 'FROM hr_payroll_periods') && str_contains($sql, 'FOR UPDATE')) {
                $periodLockIndex = $index;
            }
            if (str_contains($sql, "status='proposed'")) {
                $proposedCorrectionIndex = $index;
            }
            if (str_contains($sql, 'FROM hr_payroll_calculation_run_employees')) {
                $acceptedSnapshotIndex = $index;
            }
        }
        self::assertNotNull($periodLockIndex);
        self::assertNotNull($proposedCorrectionIndex);
        self::assertNotNull($acceptedSnapshotIndex);
        self::assertLessThan($proposedCorrectionIndex, $periodLockIndex);
        self::assertLessThan($acceptedSnapshotIndex, $periodLockIndex);
    }

    public function testPayrollApprovalRejectsProposedCorrection(): void
    {
        $connection = new WorkflowSubmitAuthorizationFakeConnection();
        $connection->proposedPayrollCorrection = true;
        $service = $this->service($connection, new WorkflowInboxRoleGate(true));

        try {
            $service->submit('payroll_period', 4, 42);
            self::fail('Payroll tidak dapat masuk approval dengan koreksi menit yang masih diusulkan.');
        } catch (HrConflictException) {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testPayrollApprovalRejectsAcceptedCorrectionMissingFromActiveRevision(): void
    {
        $connection = new WorkflowSubmitAuthorizationFakeConnection();
        $connection->unrecalculatedPayrollCorrection = true;
        $service = $this->service($connection, new WorkflowInboxRoleGate(true));

        try {
            $service->submit('payroll_period', 4, 42);
            self::fail('Koreksi diterima yang belum masuk revisi aktif harus memerlukan recalculation.');
        } catch (HrConflictException) {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testPayrollApprovalRejectsActiveRevisionWithoutEmployeeSnapshots(): void
    {
        $connection = new WorkflowSubmitAuthorizationFakeConnection();
        $connection->emptyPayrollRun = true;
        $service = $this->service($connection, new WorkflowInboxRoleGate(true));

        try {
            $service->submit('payroll_period', 4, 42);
            self::fail('Revisi payroll tanpa snapshot karyawan tidak dapat diajukan untuk approval.');
        } catch (HrConflictException) {
            self::assertSame([], $connection->inserts);
        }
    }

    public function testPayrollRevisionApprovalRequiresANewerRunThanTheLatestFinalization(): void
    {
        $connection = new WorkflowSubmitAuthorizationFakeConnection();
        $connection->latestFinalization = (object) ['id' => 12, 'calculation_run_id' => 77, 'revision_no' => 4];
        $service = $this->service($connection, new WorkflowInboxRoleGate(true));

        try {
            $service->submit('payroll_period', 4, 42);
            self::fail('A finalized calculation run cannot be approved again as a new revision.');
        } catch (HrConflictException $exception) {
            self::assertStringContainsString('hitung ulang eksplisit', $exception->getMessage());
            self::assertSame([], $connection->inserts);
        }

        $connection = new WorkflowSubmitAuthorizationFakeConnection();
        $connection->latestFinalization = (object) ['id' => 12, 'calculation_run_id' => 76, 'revision_no' => 3];
        $service = $this->service($connection, new WorkflowInboxRoleGate(true));
        self::assertSame(77, $service->submit('payroll_period', 4, 42));
        self::assertSame('hr_approval_requests', $connection->inserts[0]['table']);
    }

    private function service(object $connection, RoleAuthorizationGate $roleGate): WorkflowService
    {
        return new WorkflowService(
            $connection,
            new WorkflowRepository($connection),
            new TransactionManager($connection),
            new ApprovalDecisionSynchronizer([]),
            $roleGate
        );
    }
}

final class WorkflowInboxAuthorizationFakeConnection
{
    /** @var list<array{sql:string,parameters:list<mixed>}> */
    public array $queries = [];

    /** @return list<object> */
    public function run(string $sql, mixed ...$parameters): array
    {
        $this->queries[] = ['sql' => $sql, 'parameters' => $parameters];
        if (str_contains($sql, 'SELECT r.id, r.entity_type')) {
            return str_contains($sql, 'approver_role_code IN') ? [] : [(object) ['id' => 901]];
        }

        return [];
    }
}

final class WorkflowSubmitAuthorizationFakeConnection
{
    /** @var list<array{table:string,data:array<string,mixed>}> */
    public array $inserts = [];

    /** @var list<string> */
    public array $queries = [];

    public object $payrollPeriod;
    public object $payrollRun;
    public bool $proposedPayrollCorrection = false;
    public bool $unrecalculatedPayrollCorrection = false;
    public bool $appliedPayrollCorrection = false;
    public bool $emptyPayrollRun = false;
    public ?object $latestFinalization = null;

    private bool $transaction = false;

    public function __construct()
    {
        $this->payrollPeriod = (object) ['id' => 4, 'status' => 'review', 'active_calculation_run_id' => 77];
        $this->payrollRun = (object) [
            'id' => 77,
            'revision_no' => 4,
            'status' => 'complete',
            'input_hash' => hash('sha256', 'run-input'),
            'source_hash' => hash('sha256', 'run-source'),
        ];
    }

    public function beginTransaction(): void
    {
        $this->transaction = true;
    }

    public function commit(): void
    {
        $this->transaction = false;
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }

    public function rollBack(): void
    {
        $this->transaction = false;
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
    }

    public function lastInsertId(): int
    {
        return 77;
    }

    /** @return list<object> */
    public function run(string $sql, mixed ...$parameters): array
    {
        $this->queries[] = $sql;
        if (str_contains($sql, 'FROM hr_payroll_periods') && str_contains($sql, 'FOR UPDATE')) {
            return [$this->payrollPeriod];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_runs')) {
            return [$this->payrollRun];
        }
        if (str_contains($sql, 'FROM hr_payroll_finalizations')) {
            return $this->latestFinalization === null ? [] : [$this->latestFinalization];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_run_employees')) {
            if ($this->emptyPayrollRun) {
                return [];
            }
            return [(object) [
                'payroll_id' => 88,
                'employee_id' => 7,
                'status' => 'complete',
                'input_hash' => hash('sha256', 'employee-input'),
                'source_hash' => hash('sha256', 'employee-source'),
                'input_payload' => json_encode(['payroll_adjustments' => [[
                    'id' => 89,
                    'adjustment_type' => 'paid_minutes_delta',
                    'applied' => $this->appliedPayrollCorrection,
                ]]], JSON_UNESCAPED_UNICODE),
            ]];
        }
        if (str_contains($sql, 'SELECT id, status FROM hr_approval_requests')) {
            return [];
        }
        if (str_contains($sql, "status='proposed'")) {
            return $this->proposedPayrollCorrection ? [(object) ['id' => 88]] : [];
        }
        if (str_contains($sql, 'FROM hr_payroll_adjustments') && str_contains($sql, "status='accepted'")) {
            return $this->unrecalculatedPayrollCorrection ? [(object) ['id' => 89, 'employee_id' => 7]] : [];
        }
        if (str_contains($sql, 'FROM hr_workflow_definitions d JOIN hr_workflow_steps s')) {
            return [(object) ['definition_id' => 9, 'approver_role_code' => 'manager']];
        }

        return [];
    }
}

final class WorkflowInboxRoleGate implements RoleAuthorizationGate
{
    /** @param list<string> $roles */
    public function __construct(private readonly bool $superAdmin, private readonly array $roles = ['manager'])
    {
    }

    public function allowsRole(int $actorId, string $roleCode): bool
    {
        return false;
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return $this->superAdmin;
    }

    public function roleCodesForActor(int $actorId): array
    {
        return $this->superAdmin ? [] : $this->roles;
    }
}
