<?php

declare(strict_types=1);

namespace Tests\HRD\Workflow;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\RoleAuthorizationGate;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecisionHandler;
use app\HRD\Modules\Workflow\Repositories\WorkflowRepository;
use app\HRD\Modules\Workflow\Services\ApprovalDecisionSynchronizer;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class OvertimeTieredApprovalWorkflowTest extends TestCase
{
    public function testParseRolesAndMatchesAnyRoleHandleCommaSeparatedSpecs(): void
    {
        self::assertSame(['ketua', 'super_admin'], WorkflowRepository::parseRoles('ketua, super_admin , ketua'));
        self::assertTrue(WorkflowRepository::matchesAnyRole('ketua,super_admin', ['ketua']));
        self::assertTrue(WorkflowRepository::matchesAnyRole('ketua,super_admin', ['super_admin']));
        self::assertFalse(WorkflowRepository::matchesAnyRole('ketua,super_admin', ['bendahara']));
        self::assertFalse(WorkflowRepository::matchesAnyRole('', ['ketua']));
    }

    public function testOvertimeMustProceedSequentiallyThroughAllThreeTiersAndAllowsKetuaOrAdminAtFinalTier(): void
    {
        $this->assertThreeTierFlowCompletesWithFinalActor(301, ['ketua']);
        $this->assertThreeTierFlowCompletesWithFinalActor(302, ['super_admin']);
    }

    public function testInboxMatchesMultiRoleStepOnlyForAuthorizedRoles(): void
    {
        $connection = new OvertimeTieredWorkflowFakeConnection();
        $connection->request->current_sequence = 3;

        $ketuaGate = new OvertimeTieredRoleGate([301 => ['ketua']]);
        $bendaharaGate = new OvertimeTieredRoleGate([201 => ['bendahara']]);

        $ketuaService = $this->makeService($connection, $ketuaGate, new RecordingOvertimeSyncHandler());
        $bendaharaService = $this->makeService($connection, $bendaharaGate, new RecordingOvertimeSyncHandler());

        self::assertCount(1, $ketuaService->inboxFor(301));
        self::assertCount(0, $bendaharaService->inboxFor(201));
    }

    public function testSelfApprovalIsRejectedEvenWhenActorHasStepRole(): void
    {
        $connection = new OvertimeTieredWorkflowFakeConnection();
        $connection->request->requester_id = 101;
        $gate = new OvertimeTieredRoleGate([101 => ['manager']]);
        $service = $this->makeService($connection, $gate, new RecordingOvertimeSyncHandler());

        $this->expectException(HrAuthorizationException::class);
        $service->decide(500, 101, 'approved', 'Setuju sendiri');
    }

    /** @param list<string> $finalActorRoles */
    private function assertThreeTierFlowCompletesWithFinalActor(int $finalActorId, array $finalActorRoles): void
    {
        $connection = new OvertimeTieredWorkflowFakeConnection();
        $syncHandler = new RecordingOvertimeSyncHandler();
        $gate = new OvertimeTieredRoleGate([
            101 => ['manager'],
            201 => ['bendahara'],
            $finalActorId => $finalActorRoles,
        ]);
        $service = $this->makeService($connection, $gate, $syncHandler);

        // Step 1 (manager): bendahara & ketua/admin cannot skip ahead
        foreach ([201, $finalActorId] as $prematureActorId) {
            try {
                $service->decide(500, $prematureActorId, 'approved', 'Coba lompat');
                self::fail('Approver tahap berikutnya tidak boleh memutus tahap 1.');
            } catch (HrAuthorizationException) {
                self::assertSame(1, $connection->request->current_sequence);
            }
        }

        // Step 1 approved by manager -> moves to step 2 (bendahara), not final yet
        $service->decide(500, 101, 'approved', 'Disetujui Manager SDM');
        self::assertSame('in_progress', $connection->request->status);
        self::assertSame(2, $connection->request->current_sequence);
        self::assertSame([], $syncHandler->decisions);
        self::assertSame([['bendahara']], $connection->notifiedRoleBatches);

        // Step 2 (bendahara): manager & final actor cannot decide step 2
        foreach ([101, $finalActorId] as $wrongActorId) {
            try {
                $service->decide(500, $wrongActorId, 'approved', 'Salah tahap');
                self::fail('Role selain bendahara tidak boleh memutus tahap 2.');
            } catch (HrAuthorizationException) {
                self::assertSame(2, $connection->request->current_sequence);
            }
        }

        // Step 2 approved by bendahara -> moves to step 3 (ketua,super_admin)
        $service->decide(500, 201, 'approved', 'Disetujui Bendahara');
        self::assertSame('in_progress', $connection->request->status);
        self::assertSame(3, $connection->request->current_sequence);
        self::assertSame([], $syncHandler->decisions);
        self::assertSame(['ketua', 'super_admin'], $connection->notifiedRoleBatches[1]);

        // Step 3 approved by ketua OR super_admin -> finalized and synchronized
        $service->decide(500, $finalActorId, 'approved', 'Disetujui tahap akhir');
        self::assertSame('approved', $connection->request->status);
        self::assertCount(1, $syncHandler->decisions);
        self::assertSame('overtime', $syncHandler->decisions[0]->entityType);
        self::assertSame(88, $syncHandler->decisions[0]->entityId);
        self::assertSame('approved', $syncHandler->decisions[0]->status);
    }

    private function makeService(
        object $connection,
        RoleAuthorizationGate $gate,
        ApprovalDecisionHandler $handler
    ): WorkflowService {
        return new WorkflowService(
            $connection,
            new WorkflowRepository($connection),
            new TransactionManager($connection),
            new ApprovalDecisionSynchronizer([$handler]),
            $gate
        );
    }
}

final class OvertimeTieredRoleGate implements RoleAuthorizationGate
{
    /** @param array<int, list<string>> $rolesByActor */
    public function __construct(private readonly array $rolesByActor)
    {
    }

    public function allowsRole(int $actorId, string $roleCode): bool
    {
        return in_array($roleCode, $this->rolesByActor[$actorId] ?? [], true);
    }

    public function roleCodesForActor(int $actorId): array
    {
        return $this->rolesByActor[$actorId] ?? [];
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return false;
    }
}

final class RecordingOvertimeSyncHandler implements ApprovalDecisionHandler
{
    /** @var list<ApprovalDecision> */
    public array $decisions = [];

    public function supports(string $entityType): bool
    {
        return $entityType === 'overtime';
    }

    public function apply(ApprovalDecision $decision): void
    {
        $this->decisions[] = $decision;
    }
}

final class OvertimeTieredWorkflowFakeConnection
{
    public object $request;
    /** @var array<int, object> */
    public array $steps;
    /** @var list<list<string>> */
    public array $notifiedRoleBatches = [];
    private bool $inTransaction = false;

    public function __construct()
    {
        $this->request = (object) [
            'id' => 500,
            'entity_type' => 'overtime',
            'entity_id' => 88,
            'definition_id' => 12,
            'definition_code' => 'OVERTIME-MANAGER-BENDAHARA-KETUA-ADMIN-V2',
            'definition_entity' => 'overtime',
            'requester_id' => 999,
            'status' => 'in_progress',
            'current_sequence' => 1,
            'correlation_id' => 'corr-overtime-500',
        ];
        $this->steps = [
            1 => (object) ['id' => 11, 'definition_id' => 12, 'sequence_no' => 1, 'approver_role_code' => 'manager', 'action_label' => 'Persetujuan Manager SDM'],
            2 => (object) ['id' => 12, 'definition_id' => 12, 'sequence_no' => 2, 'approver_role_code' => 'bendahara', 'action_label' => 'Persetujuan Bendahara (I / II)'],
            3 => (object) ['id' => 13, 'definition_id' => 12, 'sequence_no' => 3, 'approver_role_code' => 'ketua,super_admin', 'action_label' => 'Persetujuan Ketua / Admin'],
        ];
    }

    public function beginTransaction(): void { $this->inTransaction = true; }
    public function commit(): void { $this->inTransaction = false; }
    public function rollBack(): void { $this->inTransaction = false; }
    public function inTransaction(): bool { return $this->inTransaction; }

    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'FROM hr_approval_requests r') && str_contains($sql, 'WHERE r.id=?')) {
            $step = $this->steps[$this->request->current_sequence] ?? null;
            $row = clone $this->request;
            $row->step_id = $step?->id;
            $row->sequence_no = $step?->sequence_no;
            $row->approver_role_code = $step?->approver_role_code;
            $row->action_label = $step?->action_label;
            return [$row];
        }
        if (str_contains($sql, 'FROM hr_workflow_steps WHERE definition_id=? AND sequence_no>?')) {
            $nextSeq = ((int) $parameters[1]) + 1;
            return isset($this->steps[$nextSeq]) ? [$this->steps[$nextSeq]] : [];
        }
        if (str_contains($sql, 'FROM hr_account_roles ar JOIN hr_roles r')) {
            $this->notifiedRoleBatches[] = array_values(array_map('strval', $parameters));
            return [];
        }
        if (str_contains($sql, 'FROM hr_approval_requests r JOIN hr_workflow_definitions d')) {
            $step = $this->steps[$this->request->current_sequence];
            return [(object) [
                'id' => $this->request->id,
                'entity_type' => $this->request->entity_type,
                'entity_id' => $this->request->entity_id,
                'status' => $this->request->status,
                'current_sequence' => $this->request->current_sequence,
                'submitted_at' => '2026-12-08 08:00:00',
                'requester_id' => $this->request->requester_id,
                'requester_name' => 'Karyawan',
                'action_label' => $step->action_label,
                'approver_role_code' => $step->approver_role_code,
                'definition_code' => $this->request->definition_code,
            ]];
        }
        return [];
    }

    public function insert(string $table, array $data): void
    {
    }

    public function update(string $table, array $data, array $where): void
    {
        if ($table === 'hr_approval_requests') {
            foreach ($data as $key => $value) {
                $this->request->{$key} = $value;
            }
        }
    }
}
