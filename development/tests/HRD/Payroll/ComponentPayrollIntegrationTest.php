<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\EffectiveCompensationResolver;
use app\HRD\Modules\Payroll\Services\PayrollCalculator;
use app\HRD\Modules\Payroll\Services\PayrollService;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class ComponentPayrollIntegrationTest extends TestCase
{
    public function testAssignmentComponentsUseTheRightPayrollBuckets(): void
    {
        $employee = (object) [
            'id' => 21,
            'ptkp_status' => '0',
        ];
        $resolved = (new EffectiveCompensationResolver())->resolve($employee, $this->assignments(), '2026-09-01');
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => $resolved['items'],
            'assigned_contribution_categories' => $resolved['assigned_contribution_categories'],
            'shortage_base' => $resolved['shortage_base'],
        ], [
            'bpjs' => [
                'enabled' => true,
                'health_employee_rate' => 1,
                'jht_employee_rate' => 2,
                'jp_employee_rate' => 1,
            ],
        ]);

        self::assertSame(2100000.0, $result['gross']);
        self::assertSame(100000.0, $result['deductions']);
        self::assertSame(2000000.0, $result['net']);
        self::assertSame(50000.0, $result['employer_contributions']);
        self::assertSame(100000.0, $result['gross_up']);
        self::assertSame(4, count(array_filter($result['details'], static fn (array $detail): bool => $detail['source'] === 'salary_compensation')));
        self::assertSame(0, count(array_filter($result['details'], static fn (array $detail): bool => $detail['source'] === 'legacy_compensation')));
        self::assertSame(1, count(array_filter($result['details'], static fn (array $detail): bool => ($detail['metadata']['classification'] ?? '') === 'employer_contribution')));
    }

    public function testPayrollServiceSnapshotsAssignmentsAndExplicitRecalculationUsesANewRevision(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $repository = new PayrollRepository($connection);
        $service = new PayrollService($connection, $repository, new TransactionManager($connection));

        $initial = $service->calculate(4, 88);
        self::assertSame(1, $initial['employees']);
        self::assertSame(1, $initial['revision']);
        self::assertSame(['2026-09-30', 21, '2026-09-30', '2026-09-01'], $connection->effectiveCompensationParams);
        self::assertStringContainsString("ORDER BY v.effective_from DESC,v.version_no DESC,v.id DESC", $connection->effectiveCompensationSql);
        self::assertStringContainsString("JSON_EXTRACT(cv.payload,'$.formula_type')", $connection->effectiveCompensationSql);
        $firstHash = $connection->payroll['input_hash'];
        $recalculated = $service->recalculate(4, 88, 1);
        self::assertSame(2, $recalculated['revision']);

        self::assertSame($firstHash, $connection->payroll['input_hash']);
        self::assertCount(7, $connection->details);
        self::assertCount(8, $connection->snapshots);
        self::assertCount(2, $connection->calculationRuns);
        self::assertSame(7, count(array_filter($connection->details, static fn (array $detail): bool => $detail['source_type'] === 'salary_compensation' || $detail['source_type'] === 'payroll_gross_up')));
        self::assertSame(0, count(array_filter($connection->details, static fn (array $detail): bool => $detail['source_type'] === 'legacy_compensation')));
        $baseDetail = array_values(array_filter($connection->details, static fn (array $detail): bool => ($detail['source_id'] ?? null) === 101))[0];
        self::assertSame(1, $baseDetail['component_id']);
        self::assertSame(101, $baseDetail['source_id']);
        self::assertSame(2699950.0, (float) $connection->payroll['gross']);
        self::assertSame(2599950.0, (float) $connection->payroll['net']);
        self::assertSame('payroll_gross_up', $connection->details[count($connection->details) - 1]['source_type']);

        $payload = json_decode((string) $connection->snapshots[0]['payload'], true);
        self::assertSame('2026-09-01', $payload['as_of_date']);
        self::assertSame(6, count($payload['items']));
        $bpjsSnapshot = array_values(array_filter($payload['items'], static fn (array $item): bool => $item['component_code'] === 'bpjs'))[0];
        self::assertSame('100000.00', $bpjsSnapshot['amount']);
        self::assertSame(1, $bpjsSnapshot['include_in_gross_up']);
        self::assertSame('minute', $payload['quantity_sources']['paid_minutes']['unit']);
        self::assertNotEmpty($payload['quantity_sources']['paid_minutes']['source_ids']);
        $positionTrace = array_values(array_filter($payload['formula_trace'], static fn (array $line): bool => $line['component_code'] === 'position_allowance'))[0];
        self::assertSame(33.33, $positionTrace['rate']);
        self::assertSame(1500000, $positionTrace['base_amount']);
        self::assertSame(499950, $positionTrace['amount']);
    }

    public function testZeroIdActorCanBeRecordedForPayrollCalculation(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));

        $result = $service->calculate(4, 0);

        self::assertSame(1, $result['employees']);
        $run = $connection->calculationRuns[array_key_first($connection->calculationRuns)];
        self::assertSame(0, $run['actor_id']);
    }

    public function testExplicitRecalculationCreatesASecondImmutableRevision(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));

        $initial = $service->calculate(4, 88);
        $firstRunId = $initial['run_id'];
        $firstRunSnapshot = $connection->calculationRunEmployees[$firstRunId][21];

        $recalculated = $service->recalculate(4, 88, 1);

        self::assertSame(2, $recalculated['revision']);
        self::assertSame('complete', $recalculated['status']);
        self::assertCount(2, $connection->calculationRuns);
        self::assertSame($firstRunSnapshot, $connection->calculationRunEmployees[$firstRunId][21]);
        self::assertSame($recalculated['run_id'], $connection->period['active_calculation_run_id']);
    }

    public function testAcceptedAdjustmentEntersOnlyAnExplicitNewRevision(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));
        $initial = $service->calculate(4, 88);
        $previousSnapshot = $connection->calculationRunEmployees[$initial['run_id']][21];
        $previousGross = (float) $connection->payroll['gross'];
        $previousNet = (float) $connection->payroll['net'];

        $connection->acceptedAdjustments = [(object) [
            'id' => 901,
            'period_id' => 4,
            'employee_id' => 21,
            'adjustment_type' => 'bonus',
            'direction' => 'earning',
            'amount' => '250000.00',
            'reason' => 'Bonus proyek selesai.',
            'description' => 'Bonus proyek September',
            'status' => 'accepted',
            'component_snapshot' => json_encode([
                'component_id' => 91,
                'component_code' => 'bonus_proyek',
                'component_name' => 'Bonus Proyek',
                'component_type' => 'earning',
                'category' => 'other',
                'taxable' => 1,
                'include_in_gross_up' => 0,
                'treatment' => 'employee_earning',
            ]),
        ]];

        self::assertSame($previousGross, (float) $connection->payroll['gross']);
        self::assertSame($previousNet, (float) $connection->payroll['net']);
        self::assertSame($previousSnapshot, $connection->calculationRunEmployees[$initial['run_id']][21]);

        $recalculated = $service->recalculate(4, 88, 1);
        self::assertSame(2, $recalculated['revision']);
        self::assertSame($previousGross + 250000, (float) $connection->payroll['gross']);
        self::assertSame($previousNet + 250000, (float) $connection->payroll['net']);
        self::assertSame($previousSnapshot, $connection->calculationRunEmployees[$initial['run_id']][21]);

        $currentSnapshot = $connection->calculationRunEmployees[$recalculated['run_id']][21];
        $currentInput = json_decode((string) $currentSnapshot['input_payload'], true);
        $adjustmentItem = array_values(array_filter(
            $currentInput['compensation_items'],
            static fn (array $item): bool => ($item['source_id'] ?? null) === 901
        ))[0];
        self::assertSame('bonus_proyek', $adjustmentItem['component_code']);
        self::assertSame('Bonus proyek selesai.', $adjustmentItem['adjustment_reason']);
        self::assertSame('Bonus proyek September', $adjustmentItem['adjustment_description']);
        self::assertSame('payroll_adjustment', $adjustmentItem['source_type']);
    }

    public function testStaleExpectedRevisionIsRejectedWithoutCreatingAnotherRun(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));
        $service->calculate(4, 88);

        try {
            $service->recalculate(4, 88, 0);
            self::fail('Expected a stale revision conflict.');
        } catch (\app\HRD\Contracts\HrConflictException) {
            self::assertCount(1, $connection->calculationRuns);
            self::assertSame(1, $connection->calculationRuns[array_key_first($connection->calculationRuns)]['revision_no']);
        }
    }

    public function testValidZeroConfirmationIsBoundToIncompleteRevisionAndConsumedOnce(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true), true);
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));

        $incomplete = $service->calculate(4, 88);
        self::assertSame('incomplete', $incomplete['status']);
        self::assertSame('draft', $connection->period['status']);
        $snapshot = $connection->calculationRunEmployees[$incomplete['run_id']][21];
        $input = json_decode($snapshot['input_payload'], true);
        $sourceHash = $input['quantity_sources']['validated_attendance_days']['source_hash'];

        $confirmation = $service->confirmZeroQuantity(
            4,
            1,
            21,
            'attendance_allowance',
            'validated_attendance_days',
            $sourceHash,
            88
        );
        try {
            $service->confirmZeroQuantity(
                4,
                1,
                21,
                'attendance_allowance',
                'validated_attendance_days',
                $sourceHash,
                88
            );
            self::fail('A duplicate zero confirmation must be rejected by its unique scope.');
        } catch (\app\HRD\Contracts\HrConflictException) {
            self::assertCount(1, $connection->zeroConfirmations);
        }
        $complete = $service->recalculate(4, 88, 1);

        self::assertSame('complete', $complete['status']);
        self::assertSame(88, $connection->zeroConfirmations[$confirmation['id']]['actor_id']);
        self::assertSame($complete['run_id'], $connection->zeroConfirmations[$confirmation['id']]['consumed_by_run_id']);
        $activeSnapshot = $connection->calculationRunEmployees[$complete['run_id']][21];
        $activeInput = json_decode($activeSnapshot['input_payload'], true);
        $trace = array_values(array_filter($activeInput['formula_trace'], static fn (array $line): bool => $line['component_code'] === 'attendance_allowance'))[0];
        self::assertSame(88, $trace['zero_confirmation']['confirmed_by']);

        try {
            $service->confirmZeroQuantity(4, 2, 21, 'attendance_allowance', 'validated_attendance_days', $sourceHash, 88);
            self::fail('A completed revision cannot accept a replayed zero confirmation.');
        } catch (\app\HRD\Contracts\HrConflictException) {
            self::assertCount(1, $connection->zeroConfirmations);
        }
    }

    public function testLateApprovedOvertimeIsIncludedOnlyWhenSelectedForTargetPeriod(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));
        $service->calculate(4, 88);

        $recalculated = $service->recalculate(4, 88, 1, [702]);

        self::assertSame('complete', $recalculated['status']);
        self::assertSame(4, $connection->overtimeAllocations[702]['target_period_id']);
        self::assertSame(2, $connection->overtimeAllocations[702]['revision_no']);
        self::assertSame(88, $connection->overtimeAllocations[702]['actor_id']);
        self::assertSame('2026-08', $connection->overtimeAllocations[702]['source_month']);
        $runInput = json_decode($connection->calculationRunEmployees[$recalculated['run_id']][21]['input_payload'], true);
        $overtime = $runInput['quantity_sources']['approved_overtime_hours_previous_month'];
        self::assertSame([701, 702], $overtime['source_ids']);
        self::assertSame(['2026-08'], $overtime['source_metadata']['source_months']);
    }

    public function testLateOvertimeOutsidePreviousMonthCannotBeSelected(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));
        $service->calculate(4, 88);

        try {
            $service->recalculate(4, 88, 1, [703]);
            self::fail('A source outside the previous calendar month must not be allocated.');
        } catch (\app\HRD\Contracts\HrValidationException) {
            self::assertCount(1, $connection->calculationRuns);
            self::assertArrayNotHasKey(703, $connection->overtimeAllocations);
        }
    }

    public function testLateOvertimeSourceCannotBeAssignedToAnotherPayrollPeriod(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));
        $service->calculate(4, 88);
        $service->recalculate(4, 88, 1, [702]);
        $connection->period = array_merge($connection->period, [
            'id' => 5,
            'status' => 'draft',
            'version' => 1,
            'active_calculation_run_id' => null,
        ]);
        $initial = $service->calculate(5, 88);
        self::assertSame('incomplete', $initial['status']);

        try {
            $service->recalculate(5, 88, 1, [702]);
            self::fail('An allocated overtime source must not be assigned to another period.');
        } catch (\app\HRD\Contracts\HrConflictException) {
            self::assertSame(4, $connection->overtimeAllocations[702]['target_period_id']);
            self::assertSame(3, count($connection->calculationRuns));
        }
    }

    public function testOvertimeAllocationConflictRollsBackTheEntirePayrollRun(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $connection->forceOvertimeAllocationConflict = true;
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));

        try {
            $service->calculate(4, 88);
            self::fail('Expected a concurrent allocation conflict.');
        } catch (\app\HRD\Contracts\HrConflictException) {
            self::assertSame([], $connection->calculationRuns);
            self::assertSame([], $connection->calculationRunEmployees);
            self::assertSame([], $connection->calculationRunDetails);
            self::assertSame([], $connection->details);
            self::assertSame([], $connection->snapshots);
            self::assertSame([], $connection->payroll);
            self::assertSame('draft', $connection->period['status']);
        }
    }

    public function testUnexpectedOvertimeStorageFailureIsNotReportedAsAllocationConflict(): void
    {
        $connection = new ComponentPayrollFakeConnection($this->assignments(true));
        $connection->forceOvertimeStorageFailure = true;
        $service = new PayrollService($connection, new PayrollRepository($connection), new TransactionManager($connection));

        try {
            $service->calculate(4, 88);
            self::fail('Expected the storage failure to bubble up.');
        } catch (\RuntimeException $exception) {
            self::assertSame('database unavailable', $exception->getMessage());
            self::assertSame([], $connection->calculationRuns);
            self::assertSame([], $connection->payroll);
            self::assertSame('draft', $connection->period['status']);
        }
    }

    public function testCustomOtherAssignmentDoesNotSilentlyDropLegacyAllowances(): void
    {
        $employee = (object) ['ptkp_status' => '0'];
        $customOther = (object) [
            'assignment_id' => 105,
            'component_id' => 5,
            'amount' => '100000.00',
            'treatment' => 'employee_earning',
            'effective_from' => '2026-01-01',
            'effective_until' => null,
            'component_code' => 'meal_allowance',
            'component_name' => 'Tunjangan Makan',
            'category' => 'other',
            'type' => 'earning',
            'taxable' => 1,
            'is_fixed' => 0,
        ];
        $resolved = (new EffectiveCompensationResolver())->resolve($employee, [$customOther], '2026-09-01');
        $codes = array_column($resolved['items'], 'component_code');

        self::assertContains('meal_allowance', $codes);
        self::assertNotContains('fixed_allowance', $codes);
        self::assertNotContains('other_allowance', $codes);
        self::assertSame('0.00', $resolved['shortage_base']);
        self::assertTrue($resolved['missing_base_salary']);
    }

    public function testManualBpjsAssignmentDoesNotEnablePolicyRateFallbackForOtherCategories(): void
    {
        $result = (new PayrollCalculator())->calculate([
            'compensation_items' => [
                ['component_id' => 1, 'component_code' => 'base_salary', 'component_name' => 'Gaji Pokok', 'category' => 'base_salary', 'type' => 'earning', 'amount' => '1000000', 'treatment' => 'employee_earning'],
                ['component_id' => 2, 'component_code' => 'bpjs', 'component_name' => 'BPJS', 'category' => 'bpjs', 'type' => 'deduction', 'amount' => '100000', 'treatment' => 'employee_deduction'],
            ],
            'assigned_contribution_categories' => ['bpjs' => true, 'jamsostek' => false],
        ], [
            'bpjs' => ['enabled' => true, 'health_employee_rate' => 1, 'jht_employee_rate' => 2, 'jp_employee_rate' => 1],
        ]);

        self::assertSame(100000.0, $result['deductions']);
        self::assertSame(0.0, $result['gross_up']);
        self::assertSame([], array_values(array_filter(
            array_column($result['details'], 'source'),
            static fn (string $source): bool => str_starts_with($source, 'bpjs_')
        )));
    }

    public function testResolverBlocksWhenNoBaseAssignmentIsEffective(): void
    {
        $employee = (object) ['ptkp_status' => '0'];
        $resolved = (new EffectiveCompensationResolver())->resolve($employee, [], '2026-09-01');
        $result = (new PayrollCalculator())->calculate(['compensation_items' => $resolved['items']], []);

        self::assertSame(0.0, $result['gross']);
        self::assertTrue($resolved['missing_base_salary']);
        self::assertSame(['base_salary', 'position_allowance', 'attendance_allowance', 'overtime_rate'], $resolved['missing_components']);
        self::assertFalse($resolved['is_complete']);
        self::assertArrayNotHasKey('legacy_fallback', $resolved['snapshot']);
    }

    /** @return list<object> */
    private function assignments(bool $includeRequiredComponents = false): array
    {
        $assignments = [
            (object) [
                'assignment_id' => 101,
                'employee_id' => 21,
                'component_id' => 1,
                'level_id' => 11,
                'amount' => '1500000.00',
                'treatment' => 'employee_earning',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'base_salary',
                'component_name' => 'Gaji Pokok',
                'category' => 'base_salary',
                'type' => 'earning',
                'taxable' => 1,
                'is_fixed' => 1,
                'level_code' => 'L1',
                'level_name' => 'Level 1',
            ],
            (object) [
                'assignment_id' => 102,
                'employee_id' => 21,
                'component_id' => 2,
                'level_id' => null,
                'amount' => '100000.00',
                'treatment' => 'employee_deduction',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'bpjs',
                'component_name' => 'BPJS',
                'category' => 'bpjs',
                'type' => 'deduction',
                'taxable' => 0,
                'include_in_gross_up' => 1,
                'is_fixed' => 0,
                'level_code' => null,
                'level_name' => null,
            ],
            (object) [
                'assignment_id' => 103,
                'employee_id' => 21,
                'component_id' => 3,
                'level_id' => null,
                'amount' => '50000.00',
                'treatment' => 'employer_contribution',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'jamsostek',
                'component_name' => 'Jamsostek',
                'category' => 'jamsostek',
                'type' => 'deduction',
                'taxable' => 0,
                'include_in_gross_up' => 1,
                'is_fixed' => 0,
                'level_code' => null,
                'level_name' => null,
            ],
            (object) [
                'assignment_id' => 104,
                'employee_id' => 21,
                'component_id' => 4,
                'level_id' => 14,
                'amount' => '500000.00',
                'treatment' => 'employee_earning',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'position_allowance',
                'component_name' => 'Tunjangan Jabatan',
                'category' => 'position_allowance',
                'type' => 'earning',
                'taxable' => 1,
                'is_fixed' => 1,
                'level_code' => 'J1',
                'level_name' => 'Jabatan 1',
            ],
        ];
        if ($includeRequiredComponents) {
            $assignments[3] = (object) array_merge(get_object_vars($assignments[3]), [
                'amount' => '33.33',
                'formula_type' => 'protected_position_allowance',
                'base_component_code' => 'base_salary',
            ]);
            $assignments[] = (object) [
                'assignment_id' => 105,
                'employee_id' => 21,
                'component_id' => 5,
                'amount' => '25000.00',
                'treatment' => 'employee_earning',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'attendance_allowance',
                'component_name' => 'Tunjangan Kehadiran',
                'category' => 'attendance_allowance',
                'type' => 'earning',
                'taxable' => 1,
                'is_fixed' => 1,
                'calculation_basis' => 'daily',
                'formula_type' => 'protected_attendance_allowance',
                'quantity_source_code' => 'validated_attendance_days',
            ];
            $assignments[] = (object) [
                'assignment_id' => 106,
                'employee_id' => 21,
                'component_id' => 6,
                'amount' => '50000.00',
                'treatment' => 'employee_earning',
                'effective_from' => '2026-01-01',
                'effective_until' => null,
                'component_code' => 'overtime_rate',
                'component_name' => 'Tarif Lembur',
                'category' => 'overtime',
                'type' => 'earning',
                'taxable' => 1,
                'is_fixed' => 0,
                'calculation_basis' => 'hourly',
                'formula_type' => 'protected_overtime_rate',
                'quantity_source_code' => 'approved_overtime_hours_previous_month',
            ];
        }
        return $assignments;
    }
}

final class ComponentPayrollFakeConnection
{
    /** @var list<object> */
    private array $assignments;
    /** @var array<string,mixed> */
    public array $payroll = [];
    /** @var list<array<string,mixed>> */
    public array $details = [];
    /** @var list<array<string,mixed>> */
    public array $snapshots = [];
    /** @var array<int,array<string,mixed>> */
    public array $calculationRuns = [];
    /** @var array<int,array<int,array<string,mixed>>> */
    public array $calculationRunEmployees = [];
    /** @var list<array<string,mixed>> */
    public array $calculationRunDetails = [];
    /** @var list<object> */
    public array $acceptedAdjustments = [];
    /** @var array<int,array<string,mixed>> */
    public array $overtimeAllocations = [];
    /** @var array<int,array<string,mixed>> */
    public array $zeroConfirmations = [];
    public bool $forceOvertimeAllocationConflict = false;
    public bool $forceOvertimeStorageFailure = false;
    /** @var array<string,mixed> */
    public array $period = ['id' => 4, 'policy_id' => 7, 'status' => 'draft', 'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'attendance_cutoff' => '2026-09-30', 'payment_date' => '2026-10-25', 'version' => 1, 'active_calculation_run_id' => null];
    public array $effectiveCompensationParams = [];
    public string $effectiveCompensationSql = '';
    private bool $transaction = false;
    private ?array $transactionSnapshot = null;
    private bool $zeroAttendance = false;
    private int $lastId = 800;

    /** @param list<object> $assignments */
    public function __construct(array $assignments, bool $zeroAttendance = false)
    {
        $this->assignments = $assignments;
        $this->zeroAttendance = $zeroAttendance;
    }

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'SELECT * FROM hr_payroll_periods')) {
            return [(object) $this->period];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_runs')) {
            $runs = array_values(array_filter($this->calculationRuns, static fn (array $run): bool => (int) $run['period_id'] === (int) ($params[0] ?? 0)));
            usort($runs, static fn (array $a, array $b): int => (int) $b['revision_no'] <=> (int) $a['revision_no']);
            return $runs === [] ? [] : [(object) $runs[0]];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_run_employees')) {
            $runId = (int) ($params[0] ?? 0);
            $employeeId = (int) ($params[1] ?? 0);
            $snapshot = $this->calculationRunEmployees[$runId][$employeeId] ?? null;
            return $snapshot === null ? [] : [(object) $snapshot];
        }
        if (str_contains($sql, 'FROM hr_payroll_adjustments a') && str_contains($sql, "status='accepted'")) {
            return array_values(array_filter($this->acceptedAdjustments, static fn (object $adjustment): bool =>
                (int) ($adjustment->period_id ?? 0) === (int) ($params[0] ?? 0)
                && (int) ($adjustment->employee_id ?? 0) === (int) ($params[1] ?? 0)
            ));
        }
        if (str_contains($sql, 'FROM hr_payroll_zero_confirmations')) {
            $runId = (int) ($params[0] ?? 0);
            $employeeId = (int) ($params[1] ?? 0);
            return array_map(
                static fn (array $row): object => (object) $row,
                array_values(array_filter($this->zeroConfirmations, static fn (array $row): bool => (int) $row['run_id'] === $runId && (int) $row['employee_id'] === $employeeId && ($row['consumed_by_run_id'] ?? null) === null))
            );
        }
        if (str_contains($sql, 'SELECT active_calculation_run_id FROM hr_payrolls')) {
            return $this->payroll === [] ? [] : [(object) ['active_calculation_run_id' => $this->payroll['active_calculation_run_id'] ?? null]];
        }
        if (str_contains($sql, 'SELECT overtime_id,target_period_id,review_required FROM hr_payroll_overtime_allocations')) {
            $ids = array_map('intval', $params);
            return array_map(
                static fn (array $row): object => (object) ['overtime_id' => $row['overtime_id'], 'target_period_id' => $row['target_period_id'], 'review_required' => $row['review_required'] ?? 0],
                array_values(array_filter($this->overtimeAllocations, static fn (array $row): bool => in_array((int) $row['overtime_id'], $ids, true)))
            );
        }
        if (str_contains($sql, 'SELECT r.id,r.employee_id,r.work_date,r.approved_at,c.eligible_minutes')) {
            $sourceStart = (string) ($params[0] ?? '');
            $sourceEnd = (string) ($params[1] ?? '');
            $cutoff = (string) ($params[2] ?? '');
            $ids = array_map('intval', array_slice($params, 3));
            $rows = [];
            foreach ([
                ['id' => 701, 'employee_id' => 21, 'work_date' => '2026-08-28', 'approved_at' => '2026-08-28 16:30:00', 'eligible_minutes' => 60],
                ['id' => 702, 'employee_id' => 21, 'work_date' => '2026-08-15', 'approved_at' => '2026-10-02 10:00:00', 'eligible_minutes' => 90],
                ['id' => 703, 'employee_id' => 21, 'work_date' => '2026-07-31', 'approved_at' => '2026-10-02 10:00:00', 'eligible_minutes' => 75],
            ] as $row) {
                if (in_array($row['id'], $ids, true)
                    && $row['work_date'] >= $sourceStart
                    && $row['work_date'] <= $sourceEnd
                    && $row['approved_at'] > $cutoff
                ) {
                    $allocation = $this->overtimeAllocations[$row['id']] ?? null;
                    $row['allocated_period_id'] = $allocation['target_period_id'] ?? null;
                    $row['allocated_review_required'] = $allocation['review_required'] ?? 0;
                    $rows[] = (object) $row;
                }
            }
            return $rows;
        }
        if (str_contains($sql, 'SELECT config FROM hr_payroll_policies')) {
            return [(object) ['config' => json_encode(['bpjs' => ['enabled' => true, 'health_employee_rate' => 1, 'jht_employee_rate' => 2, 'jp_employee_rate' => 1]])]];
        }
        if (str_contains($sql, 'SELECT id,idAnggota,employee_number,ptkp_status')) {
            return [(object) ['id' => 21, 'idAnggota' => 1, 'employee_number' => 'EMP-21', 'ptkp_status' => '0']];
        }
        if (str_contains($sql, 'FROM hr_employee_compensations ec')) {
            $this->effectiveCompensationParams = $params;
            $this->effectiveCompensationSql = $sql;
            return $this->assignments;
        }
        if (str_contains($sql, 'FROM hr_attendances a') && str_contains($sql, 'AND NOT EXISTS')) {
            if ($this->zeroAttendance) {
                return [];
            }
            $rows = [];
            $id = 400;
            for ($day = new \DateTimeImmutable('2026-09-01'); $day <= new \DateTimeImmutable('2026-09-30'); $day = $day->modify('+1 day')) {
                if ((int) $day->format('N') <= 5) {
                    $rows[] = (object) ['attendance_id' => ++$id, 'work_date' => $day->format('Y-m-d'), 'work_minutes' => 480, 'reviewed_at' => '2026-09-30 12:00:00'];
                }
            }
            return $rows;
        }
        if (str_contains($sql, 'FROM hr_overtime_requests r')) {
            return [(object) ['id' => 701, 'work_date' => '2026-08-28', 'eligible_minutes' => 60, 'approved_at' => '2026-08-28 16:30:00']];
        }
        if (str_contains($sql, 'FROM hr_attendances')) {
            $rows = [];
            $id = 100;
            for ($day = new \DateTimeImmutable('2026-09-01'); $day <= new \DateTimeImmutable('2026-09-30'); $day = $day->modify('+1 day')) {
                if ((int) $day->format('N') <= 5) {
                    $rows[] = (object) ['attendance_id' => ++$id, 'work_date' => $day->format('Y-m-d'), 'minutes' => 480];
                }
            }
            return $rows;
        }
        if (str_contains($sql, 'COALESCE(SUM(effective_work_minutes)')) {
            return [(object) ['minutes' => 0]];
        }
        if (str_contains($sql, 'SELECT * FROM hr_payrolls WHERE')) {
            return $this->payroll === [] ? [] : [(object) $this->payroll];
        }
        return [];
    }

    public function insert(string $table, array $data): void
    {
        $id = ++$this->lastId;
        if ($table === 'hr_payrolls') {
            $this->payroll = array_merge($data, ['id' => $id]);
        }
        if ($table === 'hr_payroll_details') {
            $this->details[] = $data;
        }
        if ($table === 'hr_payroll_input_snapshots') {
            $this->snapshots[] = $data;
        }
        if ($table === 'hr_payroll_calculation_runs') {
            $this->calculationRuns[$id] = array_merge($data, ['id' => $id]);
        }
        if ($table === 'hr_payroll_calculation_run_employees') {
            $this->calculationRunEmployees[(int) $data['run_id']][(int) $data['employee_id']] = array_merge($data, ['id' => $id]);
        }
        if ($table === 'hr_payroll_calculation_run_details') {
            $this->calculationRunDetails[] = array_merge($data, ['id' => $id]);
        }
        if ($table === 'hr_payroll_overtime_allocations') {
            $sourceId = (int) $data['overtime_id'];
            if ($this->forceOvertimeStorageFailure) {
                throw new \RuntimeException('database unavailable');
            }
            if ($this->forceOvertimeAllocationConflict || isset($this->overtimeAllocations[$sourceId])) {
                throw new \PDOException('SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry for overtime source', 23000);
            }
            $this->overtimeAllocations[$sourceId] = array_merge($data, ['id' => $id]);
        }
        if ($table === 'hr_payroll_zero_confirmations') {
            foreach ($this->zeroConfirmations as $row) {
                if ((int) $row['run_id'] === (int) $data['run_id']
                    && (int) $row['employee_id'] === (int) $data['employee_id']
                    && $row['component_code'] === $data['component_code']
                    && $row['source_code'] === $data['source_code']
                    && $row['source_hash'] === $data['source_hash']) {
                    throw new \PDOException('SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry for zero confirmation', 23000);
                }
            }
            $this->zeroConfirmations[$id] = array_merge($data, ['id' => $id]);
        }
    }

    public function update(string $table, array $data, array $where): void
    {
        if ($table === 'hr_payrolls' && $this->payroll !== []) {
            $this->payroll = array_merge($this->payroll, $data);
        }
        if ($table === 'hr_payroll_periods') {
            $this->period = array_merge($this->period, $data);
        }
        if ($table === 'hr_payroll_zero_confirmations') {
            $id = (int) ($where['id'] ?? 0);
            if (isset($this->zeroConfirmations[$id])) {
                $this->zeroConfirmations[$id] = array_merge($this->zeroConfirmations[$id], $data);
            }
        }
    }

    public function delete(string $table, array $where): void
    {
        if ($table === 'hr_payroll_details') {
            $this->details = [];
        }
        if ($table === 'hr_payroll_input_snapshots') {
            $this->snapshots = [];
        }
    }

    public function lastInsertId(): int
    {
        return $this->lastId;
    }

    public function beginTransaction(): void
    {
        $this->transaction = true;
        $this->transactionSnapshot = [
            'period' => $this->period,
            'payroll' => $this->payroll,
            'details' => $this->details,
            'snapshots' => $this->snapshots,
            'calculationRuns' => $this->calculationRuns,
            'calculationRunEmployees' => $this->calculationRunEmployees,
            'calculationRunDetails' => $this->calculationRunDetails,
            'overtimeAllocations' => $this->overtimeAllocations,
            'zeroConfirmations' => $this->zeroConfirmations,
        ];
    }

    public function commit(): void
    {
        $this->transaction = false;
        $this->transactionSnapshot = null;
    }

    public function rollBack(): void
    {
        $this->transaction = false;
        if ($this->transactionSnapshot !== null) {
            foreach ($this->transactionSnapshot as $key => $value) {
                $this->{$key} = $value;
            }
            $this->transactionSnapshot = null;
        }
    }

    public function inTransaction(): bool
    {
        return $this->transaction;
    }
}
