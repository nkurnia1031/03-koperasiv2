<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\RoleAuthorizationGate;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentChangeRepository;
use app\HRD\Modules\Payroll\Components\Services\SalaryComponentChangeWorkflow;
use app\HRD\Modules\Workflow\Repositories\WorkflowRepository;
use app\HRD\Modules\Workflow\Services\ApprovalDecisionSynchronizer;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class SalaryComponentWorkflowContractTest extends TestCase
{
    public function testProposalCreatorCannotApproveOwnChange(): void
    {
        $connection = new SalaryComponentWorkflowFakeConnection();
        $connection->requesterId = 101;
        $service = new WorkflowService(
            $connection,
            new WorkflowRepository($connection),
            new TransactionManager($connection),
            new ApprovalDecisionSynchronizer([]),
            new SalaryComponentRoleAuthorizationGate()
        );

        $this->expectException(HrAuthorizationException::class);
        $service->decide(901, 101, 'approved');
    }

    public function testOnlyTheCurrentWorkflowRoleCanDecideProposal(): void
    {
        $connection = new SalaryComponentWorkflowFakeConnection();
        $connection->actorRoles = ['ketua'];
        $service = new WorkflowService(
            $connection,
            new WorkflowRepository($connection),
            new TransactionManager($connection),
            new ApprovalDecisionSynchronizer([]),
            new SalaryComponentRoleAuthorizationGate(['ketua'])
        );

        $this->expectException(HrAuthorizationException::class);
        $service->decide(901, 202, 'approved');
    }

    public function testDraftSubmissionRetryReusesTheExistingWorkflowRequest(): void
    {
        $connection = new SalaryComponentSubmitRetryFakeConnection();
        $workflow = new SalaryComponentChangeWorkflow($connection, new SalaryComponentChangeRepository($connection));

        $requestId = $workflow->submit(51, 101);

        self::assertSame(902, $requestId);
        self::assertSame([
            'table' => 'hr_salary_component_changes',
            'data' => ['status' => 'submitted', 'workflow_request_id' => 902],
            'where' => ['id' => 51],
        ], $connection->updates[0]);
        self::assertSame([], $connection->inserts);
    }

    public function testOnlyTheDraftMakerCanRetryWorkflowSubmission(): void
    {
        $connection = new SalaryComponentSubmitRetryFakeConnection();
        $workflow = new SalaryComponentChangeWorkflow($connection, new SalaryComponentChangeRepository($connection));

        $this->expectException(HrAuthorizationException::class);
        $workflow->submit(51, 202);
    }
}

final class SalaryComponentRoleAuthorizationGate implements RoleAuthorizationGate
{
    /** @param list<string> $allowedRoleCodes */
    public function __construct(private readonly array $allowedRoleCodes = [])
    {
    }

    public function allowsRole(int $actorId, string $roleCode): bool
    {
        return in_array($roleCode, $this->allowedRoleCodes, true);
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return false;
    }

    public function roleCodesForActor(int $actorId): array
    {
        return $this->allowedRoleCodes;
    }
}

final class SalaryComponentWorkflowFakeConnection
{
    public int $requesterId = 101;
    /** @var list<string> */
    public array $actorRoles = [];
    private bool $transaction = false;

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_approval_requests r')) {
            return [(object) [
                'id' => 901,
                'entity_type' => 'payroll_component_change',
                'entity_id' => 51,
                'requester_id' => $this->requesterId,
                'status' => 'submitted',
                'current_sequence' => 1,
                'definition_id' => 77,
                'step_id' => 88,
                'approver_role_code' => 'bendahara',
                'correlation_id' => 'a58de876-f4d0-4a09-bca0-19f6e11881ac',
            ]];
        }
        if (str_contains($sql, 'FROM hr_account_roles ar')) {
            return array_map(static fn (string $role): object => (object) ['code' => $role], $this->actorRoles);
        }

        return [];
    }

    public function insert(string $table, array $data): void
    {
    }

    public function update(string $table, array $data, array $where): void
    {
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

final class SalaryComponentSubmitRetryFakeConnection
{
    /** @var list<array{table:string,data:array<string,mixed>,where:array<string,mixed>}> */
    public array $updates = [];
    /** @var list<array{table:string,data:array<string,mixed>}> */
    public array $inserts = [];

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_salary_component_changes WHERE id=?')) {
            return [(object) [
                'id' => 51,
                'proposal_type' => 'catalog_edit',
                'status' => 'draft',
                'requested_by' => 101,
                'workflow_request_id' => null,
            ]];
        }
        if (str_contains($sql, 'FROM hr_approval_requests WHERE entity_type=')) {
            return [(object) ['id' => 902, 'status' => 'in_progress']];
        }

        return [];
    }

    public function update(string $table, array $data, array $where): void
    {
        $this->updates[] = ['table' => $table, 'data' => $data, 'where' => $where];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
    }
}
