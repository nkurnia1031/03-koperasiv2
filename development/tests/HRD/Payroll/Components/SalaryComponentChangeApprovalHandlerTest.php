<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components;

use app\HRD\Modules\Payroll\Components\Services\SalaryComponentChangeApprovalHandler;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use PHPUnit\Framework\TestCase;

final class SalaryComponentChangeApprovalHandlerTest extends TestCase
{
    public function testApprovedAssignmentBecomesActiveWithCatalogVersionAndDecisionAudit(): void
    {
        $connection = new SalaryComponentApprovalFakeConnection();
        $connection->proposal = (object) [
            'id' => 51,
            'proposal_type' => 'assignment_batch',
            'component_id' => null,
            'employee_id' => 21,
            'status' => 'submitted',
            'requested_by' => 101,
            'workflow_request_id' => 901,
            'before_payload' => null,
            'payload' => json_encode([
                'employee_id' => 21,
                'operation' => 'append',
                'assignments' => [[
                    'id' => null,
                    'component_id' => 9,
                    'level_id' => null,
                    'amount' => '500.00',
                    'formula_key' => 'fixed_monthly',
                    'treatment' => 'employee_earning',
                    'effective_from' => '2026-10-01',
                    'effective_until' => null,
                    'operation' => 'append',
                ]],
            ], JSON_THROW_ON_ERROR),
        ];
        $connection->component = (object) [
            'id' => 9,
            'code' => 'meal_allowance',
            'type' => 'earning',
            'include_in_gross_up' => 0,
            'formula_type' => 'fixed_monthly',
            'quantity_source_code' => null,
            'base_component_code' => null,
        ];
        $connection->version = (object) [
            'id' => 31,
            'payload' => json_encode([
                'code' => 'meal_allowance',
                'active' => 1,
                'formula_type' => 'fixed_monthly',
                'include_in_gross_up' => 0,
                'quantity_source_code' => null,
                'base_component_code' => null,
            ], JSON_THROW_ON_ERROR),
        ];

        (new SalaryComponentChangeApprovalHandler($connection))->synchronize(
            new ApprovalDecision(901, 'payroll_component_change', 51, 'approved', 202, '2026-10-11 10:30:00')
        );

        $assignmentWrites = array_values(array_filter(
            $connection->inserts,
            static fn (array $insert): bool => $insert['table'] === 'hr_employee_compensations'
        ));
        self::assertCount(1, $assignmentWrites);
        self::assertSame(31, $assignmentWrites[0]['data']['component_version_id']);
        self::assertSame(51, $assignmentWrites[0]['data']['proposal_id']);
        self::assertSame(101, $assignmentWrites[0]['data']['created_by']);
        self::assertSame(202, $assignmentWrites[0]['data']['approved_by']);
        self::assertSame('2026-10-11 10:30:00', $assignmentWrites[0]['data']['approved_at']);
        self::assertContains(['table' => 'hr_salary_component_changes', 'data' => ['status' => 'approved', 'decided_by' => 202, 'decided_at' => '2026-10-11 10:30:00'], 'where' => ['id' => 51, 'workflow_request_id' => 901]], $connection->updates);

        $audit = array_values(array_filter(
            $connection->inserts,
            static fn (array $insert): bool => $insert['table'] === 'hr_audit_logs' && $insert['data']['event_name'] === 'hr.payroll.component_change.approved'
        ));
        self::assertCount(1, $audit);
        self::assertSame(202, $audit[0]['data']['actor_id']);
        self::assertSame('salary_component_change', $audit[0]['data']['aggregate_type']);
    }

    public function testRejectedProposalIsAuditedWithoutApplyingAssignment(): void
    {
        $connection = new SalaryComponentApprovalFakeConnection();
        $connection->proposal = (object) [
            'id' => 52,
            'proposal_type' => 'assignment_batch',
            'component_id' => null,
            'employee_id' => 21,
            'status' => 'submitted',
            'requested_by' => 101,
            'workflow_request_id' => 902,
            'before_payload' => null,
            'payload' => '{"employee_id":21,"assignments":[]}',
        ];

        (new SalaryComponentChangeApprovalHandler($connection))->synchronize(
            new ApprovalDecision(902, 'payroll_component_change', 52, 'rejected', 303, '2026-10-11 11:00:00')
        );

        self::assertSame([], array_values(array_filter(
            $connection->inserts,
            static fn (array $insert): bool => $insert['table'] === 'hr_employee_compensations'
        )));
        self::assertContains(['table' => 'hr_salary_component_changes', 'data' => ['status' => 'rejected', 'decided_by' => 303, 'decided_at' => '2026-10-11 11:00:00'], 'where' => ['id' => 52, 'workflow_request_id' => 902]], $connection->updates);
        self::assertSame('hr.payroll.component_change.rejected', $connection->inserts[0]['data']['event_name']);
        self::assertSame(303, $connection->inserts[0]['data']['actor_id']);
    }

    public function testApprovedCatalogCreationWritesComponentAndEffectiveVersion(): void
    {
        $connection = new SalaryComponentApprovalFakeConnection();
        $connection->proposal = (object) [
            'id' => 53,
            'proposal_type' => 'catalog_create',
            'component_id' => null,
            'effective_from' => '2026-11-01',
            'status' => 'submitted',
            'requested_by' => 101,
            'workflow_request_id' => 903,
            'before_payload' => null,
            'payload' => json_encode([
                'id' => null,
                'code' => 'meal_allowance',
                'name' => 'Tunjangan Makan',
                'type' => 'earning',
                'taxable' => 1,
                'include_in_gross_up' => 0,
                'is_fixed' => 1,
                'default_amount' => '0.00',
                'category' => 'other',
                'assignment_mode' => 'employee_amount',
                'calculation_basis' => 'monthly',
                'formula_type' => 'fixed_monthly',
                'quantity_source_code' => null,
                'base_component_code' => null,
                'active' => 1,
                'deleted_at' => null,
            ], JSON_THROW_ON_ERROR),
        ];
        $connection->component = (object) [
            'id' => 501,
            'code' => 'meal_allowance',
            'name' => 'Tunjangan Makan',
            'type' => 'earning',
            'taxable' => 1,
            'include_in_gross_up' => 0,
            'is_fixed' => 1,
            'default_amount' => '0.00',
            'category' => 'other',
            'assignment_mode' => 'employee_amount',
            'calculation_basis' => 'monthly',
            'formula_type' => 'fixed_monthly',
            'quantity_source_code' => null,
            'base_component_code' => null,
            'active' => 1,
            'deleted_at' => null,
        ];

        (new SalaryComponentChangeApprovalHandler($connection))->synchronize(
            new ApprovalDecision(903, 'payroll_component_change', 53, 'approved', 202, '2026-10-11 12:00:00')
        );

        $componentInsert = array_values(array_filter(
            $connection->inserts,
            static fn (array $insert): bool => $insert['table'] === 'hr_salary_components'
        ));
        self::assertCount(1, $componentInsert);
        self::assertSame(0, $componentInsert[0]['data']['is_system_default']);
        $versionInsert = array_values(array_filter(
            $connection->inserts,
            static fn (array $insert): bool => $insert['table'] === 'hr_salary_component_changes'
        ));
        self::assertCount(1, $versionInsert);
        self::assertSame('catalog_version', $versionInsert[0]['data']['proposal_type']);
        self::assertSame(53, $versionInsert[0]['data']['source_proposal_id']);
        self::assertNull($versionInsert[0]['data']['workflow_request_id']);
        self::assertSame('2026-11-01', $versionInsert[0]['data']['effective_from']);
    }

    public function testApprovedSystemActivationRestoresOnlyTheProtectedActiveState(): void
    {
        $connection = new SalaryComponentApprovalFakeConnection();
        $connection->proposal = (object) [
            'id' => 54,
            'proposal_type' => 'catalog_system_activate',
            'component_id' => 7,
            'component_code' => 'base_salary',
            'effective_from' => '2026-10-12',
            'status' => 'submitted',
            'requested_by' => 101,
            'workflow_request_id' => 904,
            'before_payload' => json_encode(['active' => 0, 'deleted_at' => null], JSON_THROW_ON_ERROR),
            'payload' => json_encode(['id' => 7, 'active' => 1, 'deleted_at' => null], JSON_THROW_ON_ERROR),
        ];
        $connection->component = (object) [
            'id' => 7,
            'code' => 'base_salary',
            'name' => 'Gaji Pokok',
            'active' => 0,
            'deleted_at' => null,
            'formula_type' => 'protected_base_salary',
            'is_system_default' => 1,
        ];

        (new SalaryComponentChangeApprovalHandler($connection))->synchronize(
            new ApprovalDecision(904, 'payroll_component_change', 54, 'approved', 202, '2026-10-12 10:30:00')
        );

        self::assertContains(
            ['table' => 'hr_salary_components', 'data' => ['active' => 1, 'deleted_at' => null], 'where' => ['id' => 7]],
            $connection->updates
        );
        $versions = array_values(array_filter(
            $connection->inserts,
            static fn (array $insert): bool => $insert['table'] === 'hr_salary_component_changes'
                && ($insert['data']['proposal_type'] ?? '') === 'catalog_version'
        ));
        self::assertCount(1, $versions);
        $versionPayload = json_decode((string) $versions[0]['data']['payload'], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(1, $versionPayload['active']);
        self::assertNull($versionPayload['deleted_at']);
        self::assertSame(54, $versions[0]['data']['source_proposal_id']);
    }
}

final class SalaryComponentApprovalFakeConnection
{
    /** @var list<array{table:string,data:array<string,mixed>}> */
    public array $inserts = [];
    /** @var list<array{table:string,data:array<string,mixed>,where:array<string,mixed>}> */
    public array $updates = [];
    public ?object $proposal = null;
    public ?object $component = null;
    public ?object $version = null;

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_salary_component_changes WHERE id=?')) {
            return $this->proposal ? [$this->proposal] : [];
        }
        if (str_contains($sql, "proposal_type='catalog_version'")) {
            if (str_contains($sql, 'MAX(version_no)')) {
                return [(object) ['next_version' => 2]];
            }
            return $this->version ? [$this->version] : [];
        }
        if (str_contains($sql, 'FROM hr_salary_components WHERE id=?')) {
            return $this->component ? [$this->component] : [];
        }
        if (str_contains($sql, 'FROM hr_employees')) {
            return [(object) ['id' => 21]];
        }
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [];
        }
        if (str_contains($sql, 'FROM hr_employee_compensations')) {
            return [];
        }

        return [];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
    }

    public function update(string $table, array $data, array $where): void
    {
        $this->updates[] = ['table' => $table, 'data' => $data, 'where' => $where];
    }

    public function lastInsertId(): int
    {
        return 501;
    }
}
