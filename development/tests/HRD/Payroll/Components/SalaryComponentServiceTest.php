<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll\Components;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentRepository;
use app\HRD\Modules\Payroll\Components\Services\SalaryComponentService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class SalaryComponentServiceTest extends TestCase
{
    public function testDynamicComponentRejectsFormulaOutsideControlledMenu(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $this->expectException(HrValidationException::class);
        $service->saveComponent([
            'code' => 'custom_allowance',
            'name' => 'Tunjangan Tambahan',
            'category' => 'other',
            'formula_type' => 'arbitrary_php',
        ], 1);
    }

    public function testComponentChangeIsSavedDirectlyWithVersionAndAudit(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $id = $service->saveComponent([
            'code' => 'position_allowance_test',
            'name' => 'Tunjangan Jabatan Test',
            'category' => 'other',
            'taxable' => '1',
            'effective_from' => '2026-10-01',
        ], 1);

        self::assertSame(101, $id);
        self::assertSame('hr_salary_components', $connection->inserts[0]['table']);
        self::assertSame('fixed_monthly', $connection->inserts[0]['data']['formula_type']);
        self::assertSame('monthly', $connection->inserts[0]['data']['calculation_basis']);
        self::assertSame(1, $connection->inserts[0]['data']['is_fixed']);
        self::assertSame('earning', $connection->inserts[0]['data']['type']);
        self::assertSame('hr_salary_component_changes', $connection->inserts[1]['table']);
        self::assertSame('catalog_version', $connection->inserts[1]['data']['proposal_type']);
        self::assertSame('approved', $connection->inserts[1]['data']['status']);
        self::assertSame('hr_audit_logs', $connection->inserts[2]['table']);
        self::assertSame('hr.payroll.component.catalog.saved', $connection->inserts[2]['data']['event_name']);
        self::assertSame([], array_filter($connection->inserts, static fn (array $row): bool => $row['table'] === 'hr_salary_component_changes' && $row['data']['proposal_type'] !== 'catalog_version'));
    }

    public function testComponentSaveReplayReturnsExistingVersionWithoutDuplicateAudit(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));
        $input = [
            'code' => 'replay_allowance',
            'name' => 'Tunjangan Replay',
            'category' => 'other',
            'effective_from' => '2026-10-01',
            'idempotency_key' => 'component-save-replay-test',
        ];

        $firstId = $service->saveComponent($input, 1);
        $writeCount = count($connection->inserts);
        $replayedId = $service->saveComponent($input, 1);

        self::assertSame($firstId, $replayedId);
        self::assertCount($writeCount, $connection->inserts);
        self::assertCount(1, array_filter($connection->inserts, static fn (array $row): bool => $row['table'] === 'hr_audit_logs'));
    }

    public function testComponentSaveRejectsReusingIdempotencyKeyForDifferentPayload(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));
        $input = [
            'code' => 'replay_allowance',
            'name' => 'Tunjangan Replay',
            'category' => 'other',
            'effective_from' => '2026-10-01',
            'idempotency_key' => 'component-save-replay-test',
        ];
        $service->saveComponent($input, 1);
        $writeCount = count($connection->inserts);
        $input['name'] = 'Nilai berbeda';

        try {
            $service->saveComponent($input, 1);
            self::fail('Kunci yang sama tidak boleh menyimpan payload komponen yang berbeda.');
        } catch (HrConflictException $exception) {
            self::assertStringContainsString('idempotensi', $exception->getMessage());
        }

        self::assertCount($writeCount, $connection->inserts);
    }

    public function testComponentSaveRejectsReplayingCreateKeyAsEdit(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));
        $input = [
            'code' => 'replay_create_as_edit',
            'name' => 'Tunjangan Replay',
            'category' => 'other',
            'effective_from' => '2026-10-01',
            'idempotency_key' => 'component-create-as-edit-test',
        ];

        $componentId = $service->saveComponent($input, 1);
        $writeCount = count($connection->inserts);
        $connection->component = (object) [
            'id' => $componentId,
            'code' => $input['code'],
            'name' => $input['name'],
            'category' => $input['category'],
            'deleted_at' => null,
            'is_system_default' => 0,
        ];
        $input['id'] = $componentId;

        try {
            $service->saveComponent($input, 1);
            self::fail('Kunci create tidak boleh digunakan ulang sebagai operasi edit.');
        } catch (HrConflictException $exception) {
            self::assertStringContainsString('idempotensi', $exception->getMessage());
        }

        self::assertCount($writeCount, $connection->inserts);
        self::assertSame([], $connection->updates);
    }

    public function testHourlyFormulaAcceptsOnlyTheApprovedOvertimeQuantitySource(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $id = $service->saveComponent([
            'code' => 'night_shift_allowance',
            'name' => 'Tunjangan Shift',
            'category' => 'other',
            'formula_type' => 'hourly_rate',
            'quantity_source_code' => 'approved_overtime_hours_previous_month',
            'effective_from' => '2026-10-01',
        ], 1);

        self::assertSame(101, $id);
        $payload = $connection->inserts[0]['data'];
        self::assertSame('hourly_rate', $payload['formula_type']);
        self::assertSame('approved_overtime_hours_previous_month', $payload['quantity_source_code']);
        self::assertSame('hourly', $payload['calculation_basis']);
        self::assertSame(0, $payload['is_fixed']);
    }

    public function testHourlyFormulaRejectsUnknownQuantitySource(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $this->expectException(HrValidationException::class);
        $service->saveComponent([
            'code' => 'night_shift_allowance',
            'name' => 'Tunjangan Shift',
            'category' => 'other',
            'formula_type' => 'hourly_rate',
            'quantity_source_code' => 'unvalidated_source',
            'effective_from' => '2026-10-01',
        ], 1);
    }

    public function testPercentageFormulaStoresItsNamedBaseComponent(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->baseComponent = (object) ['id' => 1, 'code' => 'base_salary', 'deleted_at' => null];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $service->saveComponent([
            'code' => 'meal_percent',
            'name' => 'Persentase Makan',
            'category' => 'other',
            'formula_type' => 'percentage',
            'base_component_code' => 'base_salary',
            'effective_from' => '2026-10-01',
        ], 1);

        $payload = $connection->inserts[0]['data'];
        self::assertSame('percentage', $payload['formula_type']);
        self::assertSame('base_salary', $payload['base_component_code']);
        self::assertSame('component', $payload['calculation_basis']);
    }

    public function testOneTimeComponentIsRejected(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $this->expectException(HrValidationException::class);
        $service->saveComponent([
            'code' => 'one_time_bonus',
            'name' => 'Bonus Satu Kali',
            'category' => 'other',
            'recurrence' => 'one_time',
            'effective_from' => '2026-10-01',
        ], 1);
    }

    public function testDuplicateComponentCodeIsRejectedBeforeWrite(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->duplicateComponent = (object) ['id' => 7, 'code' => 'bpjs'];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $this->expectException(HrConflictException::class);
        $service->saveComponent(['code' => 'bpjs', 'name' => 'BPJS', 'category' => 'bpjs', 'effective_from' => '2026-10-01'], 1);
    }

    public function testDeductionCanBeMarkedForGrossUpAndIsAudited(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $service->saveComponent([
            'code' => 'bpjs_test',
            'name' => 'BPJS Test',
            'category' => 'bpjs',
            'include_in_gross_up' => '1',
            'effective_from' => '2026-10-01',
        ], 1);

        self::assertSame('hr_salary_components', $connection->inserts[0]['table']);
        $payload = $connection->inserts[0]['data'];
        self::assertSame('deduction', $payload['type']);
        self::assertSame(1, $payload['include_in_gross_up']);
        self::assertSame([], $connection->updates);
    }

    public function testGrossUpCannotBeEnabledForAnEarningComponent(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $this->expectException(HrValidationException::class);
        $service->saveComponent([
            'code' => 'meal_allowance_test',
            'name' => 'Tunjangan Makan Test',
            'category' => 'other',
            'type' => 'earning',
            'include_in_gross_up' => '1',
            'effective_from' => '2026-10-01',
        ], 1);
    }

    public function testLevelIsSavedWithExactDecimalAndSeparateAuditAggregate(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->component = (object) ['id' => 7, 'code' => 'legacy_base_salary', 'category' => 'base_salary', 'deleted_at' => null];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $id = $service->saveLevel([
            'component_id' => 7,
            'level_code' => 'level-1',
            'level_name' => 'Level 1',
            'amount' => '1250000.5',
            'effective_from' => '2026-01-01',
        ], 1);

        self::assertSame(101, $id);
        self::assertSame('hr_salary_component_levels', $connection->inserts[0]['table']);
        self::assertSame('1250000.50', $connection->inserts[0]['data']['amount']);
        self::assertSame('hr_audit_logs', $connection->inserts[1]['table']);
    }

    public function testSystemDefaultComponentCannotBeEditedOrArchived(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->systemDefaultColumnExists = true;
        $connection->component = (object) [
            'id' => 7,
            'code' => 'base_salary',
            'name' => 'Gaji Pokok',
            'category' => 'base_salary',
            'assignment_mode' => 'level',
            'active' => 1,
            'is_system_default' => 1,
            'deleted_at' => null,
        ];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        try {
            $service->saveComponent(['id' => 7, 'code' => 'base_salary', 'name' => 'Gaji Pokok', 'category' => 'base_salary', 'effective_from' => '2026-10-01'], 1);
            self::fail('Expected a locked system default conflict.');
        } catch (HrConflictException) {
            self::assertSame([], $connection->updates);
        }

        $this->expectException(HrConflictException::class);
            $service->archiveComponent(7, '2026-10-01', 1);
    }

    public function testCatalogExposesPendingComponentChangeState(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->pendingComponentChanges = [(object) [
            'id' => 91,
            'component_id' => 7,
            'component_code' => 'base_salary',
            'proposal_type' => 'catalog_system_activate',
            'status' => 'submitted',
            'requested_by' => 14,
        ]];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $catalog = $service->catalog(false);

        self::assertSame([
            '7' => ['proposal_id' => 91, 'proposal_type' => 'catalog_system_activate', 'status' => 'submitted', 'requested_by' => 14],
        ], $catalog['pending_component_changes']);
        self::assertSame([[
            'proposal_id' => 91,
            'component_id' => 7,
            'component_code' => 'base_salary',
            'proposal_type' => 'catalog_system_activate',
            'status' => 'submitted',
            'requested_by' => 14,
        ]], $catalog['pending_catalog_changes']);
    }

    public function testCatalogKeepsDraftForNewComponentVisibleWithoutComponentId(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->pendingComponentChanges = [(object) [
            'id' => 92,
            'component_id' => null,
            'component_code' => 'meal_support',
            'proposal_type' => 'catalog_create',
            'status' => 'draft',
            'requested_by' => 14,
        ]];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $catalog = $service->catalog(false);

        self::assertSame([], $catalog['pending_component_changes']);
        self::assertSame([[
            'proposal_id' => 92,
            'component_id' => null,
            'component_code' => 'meal_support',
            'proposal_type' => 'catalog_create',
            'status' => 'draft',
            'requested_by' => 14,
        ]], $catalog['pending_catalog_changes']);
    }

    public function testSystemComponentCanBeDisabledGloballyWithEffectiveDate(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->systemDefaultColumnExists = true;
        $connection->component = (object) [
            'id' => 7,
            'code' => 'position_allowance',
            'name' => 'Tunjangan Jabatan',
            'category' => 'position_allowance',
            'assignment_mode' => 'level',
            'active' => 1,
            'is_system_default' => 1,
            'deleted_at' => null,
        ];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $statusId = $service->setSystemDefaultStatus(7, false, '2026-10-12', 101);

        self::assertSame(101, $statusId);
        self::assertSame('hr_salary_component_global_statuses', $connection->inserts[0]['table']);
        self::assertSame(0, $connection->inserts[0]['data']['is_enabled']);
        self::assertSame('2026-10-12', $connection->inserts[0]['data']['effective_from']);
        self::assertSame('hr.payroll.component.global_status.changed', $connection->inserts[1]['data']['event_name']);
    }

    public function testBaseSalaryCannotBeDisabledGlobally(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->systemDefaultColumnExists = true;
        $connection->component = (object) [
            'id' => 7,
            'code' => 'base_salary',
            'name' => 'Gaji Pokok',
            'category' => 'base_salary',
            'assignment_mode' => 'level',
            'active' => 1,
            'is_system_default' => 1,
            'deleted_at' => null,
        ];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $this->expectException(HrConflictException::class);
        $service->setSystemDefaultStatus(7, false, '2026-10-12', 101);
    }

    public function testFutureRestoreKeepsComponentArchivedUntilItsEffectiveDate(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->systemDefaultColumnExists = true;
        $connection->component = (object) [
            'id' => 8,
            'code' => 'meal_support',
            'name' => 'Tunjangan Makan',
            'category' => 'other',
            'active' => 0,
            'is_system_default' => 0,
            'deleted_at' => '2026-01-01 00:00:00',
        ];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));
        $effectiveFrom = date('Y-m-d', strtotime('+10 years'));

        $service->restoreComponent(8, $effectiveFrom, 101);

        self::assertSame([], $connection->updates);
        self::assertSame('catalog_version', $connection->inserts[0]['data']['proposal_type']);
        self::assertSame($effectiveFrom, $connection->inserts[0]['data']['effective_from']);
        $auditPayload = json_decode((string) $connection->inserts[1]['data']['after_payload'], true);
        self::assertSame(1, $auditPayload['component']['active'] ?? null);
    }

    public function testFutureLevelRestoreKeepsLevelArchivedUntilItsEffectiveDate(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->systemDefaultColumnExists = true;
        $connection->component = (object) [
            'id' => 9,
            'code' => 'meal_support',
            'name' => 'Tunjangan Makan',
            'category' => 'other',
            'active' => 1,
            'is_system_default' => 0,
            'deleted_at' => null,
        ];
        $connection->level = (object) [
            'id' => 12,
            'component_id' => 9,
            'level_code' => 'staff',
            'level_name' => 'Staf',
            'amount' => '100000.00',
            'active' => 0,
            'deleted_at' => '2026-01-01 00:00:00',
        ];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));
        $effectiveFrom = date('Y-m-d', strtotime('+10 years'));

        $service->restoreLevel(12, $effectiveFrom, 101);

        self::assertSame([], $connection->updates);
        self::assertSame('hr.payroll.component.level.restored', $connection->inserts[0]['data']['event_name']);
        self::assertStringContainsString($effectiveFrom, (string) $connection->inserts[0]['data']['after_payload']);
    }

    public function testLevelsOfSystemDefaultComponentsAreLocked(): void
    {
        $connection = new SalaryComponentFakeConnection();
        $connection->systemDefaultColumnExists = true;
        $connection->component = (object) [
            'id' => 7,
            'code' => 'base_salary',
            'name' => 'Gaji Pokok',
            'category' => 'base_salary',
            'assignment_mode' => 'level',
            'active' => 1,
            'is_system_default' => 1,
            'deleted_at' => null,
        ];
        $service = new SalaryComponentService($connection, new SalaryComponentRepository($connection), new TransactionManager($connection));

        $this->expectException(HrConflictException::class);
        $service->saveLevel([
            'component_id' => 7,
            'level_code' => 'new-level',
            'level_name' => 'Level baru',
            'amount' => '1000000',
            'effective_from' => '2026-01-01',
        ], 1);
    }
}

final class SalaryComponentFakeConnection
{
    /** @var list<array<string,mixed>> */
    public array $inserts = [];
    /** @var list<array<string,mixed>> */
    public array $updates = [];
    public ?object $duplicateComponent = null;
    public ?object $baseComponent = null;
    public ?object $component = null;
    public ?object $level = null;
    public bool $systemDefaultColumnExists = false;
    public ?int $draftSystemActivationProposalId = null;
    public ?object $catalogVersionByIdempotencyKey = null;
    /** @var list<object> */
    public array $pendingComponentChanges = [];

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'information_schema.columns')) {
            return [(object) ['total' => $this->systemDefaultColumnExists ? 1 : 0]];
        }
        if (str_contains($sql, 'FROM hr_salary_component_changes') && str_contains($sql, "proposal_type LIKE 'catalog_%'")) {
            return $this->pendingComponentChanges;
        }
        if (str_contains($sql, "proposal_type='catalog_system_activate'")) {
            return $this->draftSystemActivationProposalId === null
                ? []
                : [(object) ['id' => $this->draftSystemActivationProposalId]];
        }
        if (str_contains($sql, 'FROM hr_salary_component_changes WHERE idempotency_key=?')) {
            return $this->catalogVersionByIdempotencyKey === null ? [] : [$this->catalogVersionByIdempotencyKey];
        }
        if (str_contains($sql, 'FROM hr_salary_components c WHERE c.id = ?')) {
            return $this->component ? [$this->component] : [];
        }
        if (str_contains($sql, 'FROM hr_salary_components WHERE id = ?')) {
            return $this->component ? [$this->component] : [];
        }
        if (str_contains($sql, 'FROM hr_salary_component_levels WHERE id = ?')) {
            return $this->level ? [$this->level] : [];
        }
        if (str_contains($sql, 'WHERE code = ?') || str_contains($sql, 'WHERE c.code = ?')) {
            $requestedCode = (string) ($params[0] ?? '');
            if ($this->duplicateComponent && (string) $this->duplicateComponent->code === $requestedCode) {
                return [$this->duplicateComponent];
            }
            if ($this->baseComponent && (string) $this->baseComponent->code === $requestedCode) {
                return [$this->baseComponent];
            }
            return [];
        }
        if (str_contains($sql, 'WHERE id = ?')) {
            return [];
        }
        if (str_contains($sql, 'hr_employee_compensations')) {
            return [(object) ['compensations' => 0, 'payroll_details' => 0]];
        }

        return [];
    }

    public function insert(string $table, array $data): void
    {
        $this->inserts[] = ['table' => $table, 'data' => $data];
        if ($table === 'hr_salary_component_changes'
            && ($data['proposal_type'] ?? null) === 'catalog_version'
            && ($data['idempotency_key'] ?? null) !== null) {
            $this->catalogVersionByIdempotencyKey = (object) array_merge($data, ['id' => $this->lastInsertId()]);
        }
    }

    public function update(string $table, array $data, array $where): void
    {
        $this->updates[] = ['table' => $table, 'data' => $data, 'where' => $where];
    }

    public function lastInsertId(): int
    {
        return 101;
    }

    public function beginTransaction(): void
    {
    }

    public function commit(): void
    {
    }

    public function inTransaction(): bool
    {
        return false;
    }
}
