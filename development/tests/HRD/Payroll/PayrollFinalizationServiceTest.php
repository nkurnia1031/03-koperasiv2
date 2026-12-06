<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Payroll\Contracts\PayrollReleaseGate;
use app\HRD\Modules\Payroll\Repositories\PayrollApprovalRevisionRepository;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use app\HRD\Modules\Payroll\Services\PayrollAdjustmentPreviewService;
use app\HRD\Modules\Payroll\Services\PayrollCalculator;
use app\HRD\Modules\Payroll\Services\PayrollFinalizationService;
use app\HRD\Modules\Payroll\Services\PayrollQuantitySourceResult;
use app\HRD\Modules\Payroll\Services\Pph21TerCalculator;
use app\HRD\Modules\Payroll\Tax\Contracts\TaxBracketProvider;
use app\HRD\Support\TransactionManager;
use PHPUnit\Framework\TestCase;

final class PayrollFinalizationServiceTest extends TestCase
{
    public function testDefaultPolicyKeepsFinalizationFailClosed(): void
    {
        $connection = new PayrollFinalizationPolicyConnection();
        $service = new PayrollFinalizationService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollFinalizationPermissionGate()
        );

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('belum diaktifkan');
        $service->finalize(3, 0);

        self::assertSame([], $connection->writes);
    }

    public function testExistingFinalizationIsIdempotentEvenWhenPolicyIsNowDisabled(): void
    {
        $connection = new PayrollFinalizationExistingConnection();
        $service = new PayrollFinalizationService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollFinalizationPermissionGate()
        );

        self::assertSame([
            'period_id' => 3,
            'finalization_id' => 12,
            'revision' => 4,
            'slips' => 2,
            'hash' => 'existing-final-hash',
        ], $service->finalize(3, 9));
        self::assertSame([], $connection->writes);
    }

    public function testLegacyEnabledPolicyCannotBypassInactiveProductionReleaseGate(): void
    {
        $connection = new PayrollFinalizationAdjustedConnection();
        $this->captureApprovalBinding($connection);
        $connection->writes = [];
        $connection->inserts = [];

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('belum diaktifkan');
        $this->finalizationService($connection, null, new PayrollFinalizationInactiveReleaseGate())->finalize(3, 9);

        self::assertSame([], $connection->writes);
        self::assertSame([], $connection->inserts);
    }

    public function testFinalizationValidatesTheReleaseGateInsideItsTransaction(): void
    {
        $connection = new PayrollFinalizationAdjustedConnection();
        $this->captureApprovalBinding($connection);
        $releaseGate = new PayrollFinalizationActiveReleaseGate($connection);
        $service = $this->finalizationService($connection, null, $releaseGate);

        $service->finalize(3, 9);

        self::assertTrue($releaseGate->checkedInsideTransaction);
    }

    public function testDecemberFinalizesNormallyWhenTheReleaseGateIsActiveAndRemainsFailClosedWhenInactive(): void
    {
        $connection = new PayrollFinalizationAdjustedConnection();
        $connection->startDate = '2026-12-01';
        $this->captureApprovalBinding($connection);
        $service = $this->finalizationService($connection, null, new PayrollFinalizationActiveReleaseGate($connection));

        $result = $service->finalize(3, 9);

        self::assertSame(1, $result['slips']);
        self::assertGreaterThan(0, $result['finalization_id']);

        $blockedConnection = new PayrollFinalizationPolicyConnection();
        $blockedConnection->startDate = '2026-12-01';
        $blockedService = new PayrollFinalizationService(
            $blockedConnection,
            new PayrollAdjustmentRepository($blockedConnection),
            new TransactionManager($blockedConnection),
            new PayrollFinalizationPermissionGate(),
            null,
            new PayrollFinalizationInactiveReleaseGate()
        );
        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('Gate kesiapan payroll produksi');
        $blockedService->finalize(3, 9);
    }

    public function testNegativeNetBlocksFinalizationBeforeAnyWrite(): void
    {
        $connection = new PayrollFinalizationNegativeNetConnection();
        (new PayrollApprovalRevisionRepository($connection))->captureForRequest(
            21,
            3,
            $connection->runRecord(),
            [$connection->runEmployee()],
            [],
            9,
            '2026-11-27 10:00:00'
        );
        $connection->writes = [];
        $service = new PayrollFinalizationService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollFinalizationPermissionGate(),
            null,
            new PayrollFinalizationActiveReleaseGate($connection)
        );

        $this->expectException(HrConflictException::class);
        $this->expectExceptionMessage('Net negatif');
        $service->finalize(3, 9);

        self::assertSame([], $connection->writes);
    }

    public function testIncompleteSourceBlocksFinalizationBeforeAnyWrite(): void
    {
        $connection = new PayrollFinalizationAdjustedConnection();
        $connection->invalidSource = true;
        $this->captureApprovalBinding($connection);
        $connection->writes = [];
        $connection->inserts = [];

        try {
            $this->finalizationService($connection)->finalize(3, 9);
            self::fail('Finalization must reject the incomplete source snapshot.');
        } catch (HrConflictException $exception) {
            self::assertSame('Sumber atau adjustment payroll belum lengkap untuk finalisasi. Periksa blocker pada review.', $exception->getMessage());
        }

        self::assertSame([], $connection->writes);
    }

    public function testMissingApprovedTaxTraceBlocksFinalizationBeforeAnyWrite(): void
    {
        $connection = new PayrollFinalizationAdjustedConnection();
        $connection->policyConfig['pph21'] = ['enabled' => true, 'method' => 'ter_monthly'];
        $connection->ptkpStatus = 'TK/0';
        $this->captureApprovalBinding($connection);
        $connection->writes = [];
        $connection->inserts = [];
        $taxProvider = new class implements TaxBracketProvider {
            public function effective(string $status, float $gross, string $date): ?object
            {
                return (object) ['id' => 10, 'rate_percent' => 0.0];
            }

            public function approvedVersionForDate(string $date): ?object
            {
                return null;
            }
        };
        $preview = new PayrollAdjustmentPreviewService(new PayrollCalculator(new Pph21TerCalculator($taxProvider)));

        try {
            $this->finalizationService($connection, $preview)->finalize(3, 9);
            self::fail('Finalization must reject a tax detail without approved trace metadata.');
        } catch (HrConflictException $exception) {
            self::assertSame('Jejak perhitungan PPh21 dengan versi aturan approved tidak tersedia untuk setiap karyawan.', $exception->getMessage());
        }

        self::assertSame([], $connection->writes);
    }

    public function testFinalizedSlipUsesTheAdjustmentProjectionShownInReview(): void
    {
        $connection = new PayrollFinalizationAdjustedConnection();
        (new PayrollApprovalRevisionRepository($connection))->captureForRequest(
            21,
            3,
            $connection->runRecord(),
            [$connection->runEmployee()],
            [$connection->adjustment()],
            9,
            '2026-11-27 10:00:00'
        );
        $connection->inserts = [];
        $service = new PayrollFinalizationService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollFinalizationPermissionGate(),
            null,
            new PayrollFinalizationActiveReleaseGate($connection)
        );

        $result = $service->finalize(3, 9);
        $slip = $connection->inserts['hr_payroll_slips'][0] ?? null;
        $snapshot = is_array($slip) ? json_decode((string) $slip['snapshot'], true) : null;
        $bonusDetails = is_array($snapshot)
            ? array_values(array_filter(
                $snapshot['details'] ?? [],
                static fn(array $detail): bool => (int) ($detail['source_id'] ?? 0) === 71
            ))
            : [];

        self::assertSame(2, $result['revision']);
        self::assertIsArray($slip);
        self::assertSame(round((float) $connection->payrollRecord()->gross, 2), $slip['gross']);
        self::assertSame($slip['gross'], $slip['net']);
        self::assertSame('final', $slip['status']);
        self::assertCount(1, $bonusDetails);
    }

    public function testNewApprovedCalculationAppendsASecondImmutableFinalization(): void
    {
        $connection = new PayrollFinalizationAdjustedConnection();
        $connection->previousFinalization = (object) [
            'id' => 12,
            'period_id' => 3,
            'calculation_run_id' => 50,
            'revision_no' => 1,
            'final_hash' => str_repeat('a', 64),
        ];
        $this->captureApprovalBinding($connection);
        $connection->inserts = [];
        $service = $this->finalizationService($connection);

        $result = $service->finalize(3, 9);

        self::assertSame(2, $result['revision']);
        self::assertCount(1, $connection->inserts['hr_payroll_finalizations']);
        self::assertSame(51, $connection->inserts['hr_payroll_finalizations'][0]['calculation_run_id']);
        self::assertCount(1, $connection->inserts['hr_payroll_slips']);
        self::assertNotContains('update:hr_payroll_finalizations', $connection->writes);
    }

    private function captureApprovalBinding(PayrollFinalizationAdjustedConnection $connection): void
    {
        (new PayrollApprovalRevisionRepository($connection))->captureForRequest(
            21,
            3,
            $connection->runRecord(),
            [$connection->runEmployee()],
            [$connection->adjustment()],
            9,
            '2026-11-27 10:00:00'
        );
    }

    private function finalizationService(
        PayrollFinalizationAdjustedConnection $connection,
        ?PayrollAdjustmentPreviewService $preview = null,
        ?PayrollReleaseGate $releaseGate = null
    ): PayrollFinalizationService {
        return new PayrollFinalizationService(
            $connection,
            new PayrollAdjustmentRepository($connection),
            new TransactionManager($connection),
            new PayrollFinalizationPermissionGate(),
            $preview,
            $releaseGate ?? new PayrollFinalizationActiveReleaseGate($connection)
        );
    }
}

final class PayrollFinalizationPermissionGate implements PermissionGate
{
    public function allows(int $actorId, string $permission): bool
    {
        return true;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
    }
}

final class PayrollFinalizationInactiveReleaseGate implements PayrollReleaseGate
{
    public function assertActive(): void
    {
        throw new HrConflictException('Gate kesiapan payroll produksi belum diaktifkan dengan bukti terkini.');
    }

    public function assertActiveForUpdate(): void
    {
        throw new HrConflictException('Gate kesiapan payroll produksi belum diaktifkan dengan bukti terkini.');
    }
}

final class PayrollFinalizationActiveReleaseGate implements PayrollReleaseGate
{
    public bool $checkedInsideTransaction = false;

    public function __construct(private readonly object $connection)
    {
    }

    public function assertActive(): void
    {
    }

    public function assertActiveForUpdate(): void
    {
        if (!$this->connection->inTransaction()) {
            throw new \LogicException('Release gate must be checked under the finalization transaction.');
        }

        $this->checkedInsideTransaction = true;
    }
}

final class PayrollFinalizationPolicyConnection
{
    /** @var list<string> */
    public array $writes = [];

    public string $startDate = '2026-11-01';

    private bool $transaction = false;

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_payroll_release_gate_lock')) {
            return [(object) ['id' => 1]];
        }
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [[
                'id' => 3,
                'start_date' => $this->startDate,
                'status' => 'approved',
                'policy_id' => 1,
                'policy_version' => 1,
                'policy_config' => json_encode([
                    'finalization_enabled' => false,
                    'production_enabled' => false,
                ], JSON_THROW_ON_ERROR),
            ]];
        }

        return [];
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

    public function insert(string $table, array $data): void
    {
        $this->writes[] = 'insert:' . $table;
    }

    public function update(string $table, array $data, array $where): int
    {
        $this->writes[] = 'update:' . $table;

        return 1;
    }
}

final class PayrollFinalizationExistingConnection
{
    /** @var list<string> */
    public array $writes = [];

    private bool $transaction = false;

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [(object) [
                'id' => 3,
                'status' => 'finalized',
                'active_calculation_run_id' => 51,
                'policy_id' => 1,
                'policy_version' => 1,
                'policy_config' => json_encode(['finalization_enabled' => false, 'production_enabled' => false], JSON_THROW_ON_ERROR),
            ]];
        }
        if (str_contains($sql, 'FROM hr_payroll_finalizations')) {
            return [(object) ['id' => 12, 'final_hash' => 'existing-final-hash', 'revision_no' => 4, 'calculation_run_id' => 51]];
        }
        if (str_contains($sql, 'FROM hr_payroll_slips')) {
            return [(object) ['total' => 2]];
        }

        return [];
    }

    public function beginTransaction(): void { $this->transaction = true; }
    public function commit(): void { $this->transaction = false; }
    public function rollBack(): void { $this->transaction = false; }
    public function inTransaction(): bool { return $this->transaction; }
    public function insert(string $table, array $data): void { $this->writes[] = 'insert:' . $table; }
    public function update(string $table, array $data, array $where): int { $this->writes[] = 'update:' . $table; return 1; }
}

final class PayrollFinalizationNegativeNetConnection
{
    /** @var list<string> */
    public array $writes = [];

    private bool $transaction = false;
    private ?object $approvalBinding = null;

    public function runRecord(): object
    {
        return (object) [
            'id' => 51,
            'period_id' => 3,
            'revision_no' => 2,
            'status' => 'complete',
            'input_hash' => hash('sha256', 'run-input'),
            'source_hash' => hash('sha256', 'run-source'),
        ];
    }

    public function runEmployee(): object
    {
        return (object) [
            'payroll_id' => 31,
            'employee_id' => 41,
            'status' => 'complete',
            'gross' => '100.00',
            'deductions' => '200.00',
            'net' => '-100.00',
            'input_hash' => hash('sha256', 'employee-input'),
            'source_hash' => hash('sha256', 'employee-source'),
        ];
    }

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [(object) [
                'id' => 3,
                'status' => 'approved',
                'version' => 1,
                'active_calculation_run_id' => 51,
                'policy_id' => 1,
                'policy_version' => 1,
                'policy_config' => json_encode(['finalization_enabled' => true, 'production_enabled' => true], JSON_THROW_ON_ERROR),
            ]];
        }
        if (str_contains($sql, 'FROM hr_payroll_finalizations')) {
            return [];
        }
        if (str_contains($sql, 'FROM hr_approval_requests')) {
            return [(object) ['id' => 21, 'correlation_id' => 'approval-21']];
        }
        if (str_contains($sql, 'FROM hr_payroll_approval_revisions')) {
            return $this->approvalBinding === null ? [] : [$this->approvalBinding];
        }
        if (str_contains($sql, 'WHERE id=? AND period_id=?') && str_contains($sql, 'hr_payroll_calculation_runs')) {
            return [$this->runRecord()];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_runs')) {
            return [(object) ['id' => 51]];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_run_employees')) {
            return [$this->runEmployee()];
        }
        if (str_contains($sql, 'FROM hr_payroll_adjustments')) {
            return [];
        }
        if (str_contains($sql, 'SELECT * FROM hr_payrolls')) {
            return [(object) ['id' => 31, 'employee_id' => 41, 'period_id' => 3, 'status' => 'approved', 'active_calculation_run_id' => 51, 'gross' => '100.00', 'deductions' => '200.00', 'net' => '-100.00', 'input_hash' => hash('sha256', 'employee-input')]];
        }
        if (str_contains($sql, 'SELECT active_calculation_run_id FROM hr_payrolls')) {
            return [(object) ['active_calculation_run_id' => 51]];
        }
        if (str_contains($sql, 'FROM hr_payroll_input_snapshots') || str_contains($sql, 'FROM hr_payroll_details')) {
            return [];
        }

        return [];
    }

    public function beginTransaction(): void { $this->transaction = true; }
    public function commit(): void { $this->transaction = false; }
    public function rollBack(): void { $this->transaction = false; }
    public function inTransaction(): bool { return $this->transaction; }
    public function insert(string $table, array $data): void
    {
        $this->writes[] = 'insert:' . $table;
        if ($table === 'hr_payroll_approval_revisions') {
            $this->approvalBinding = (object) $data;
        }
    }
    public function update(string $table, array $data, array $where): int { $this->writes[] = 'update:' . $table; return 1; }
}

final class PayrollFinalizationAdjustedConnection
{
    /** @var array<string,list<array<string,mixed>>> */
    public array $inserts = [];
    /** @var list<string> */
    public array $writes = [];
    public array $policyConfig = ['finalization_enabled' => true, 'production_enabled' => true];
    public bool $invalidSource = false;
    public string $startDate = '2026-11-01';
    public string $ptkpStatus = '0';
    public ?object $previousFinalization = null;

    private bool $transaction = false;
    private ?object $approvalBinding = null;

    public function payrollRecord(): object
    {
        $input = $this->input();
        $base = (new PayrollCalculator())->calculate($input, []);

        return (object) [
            'id' => 31,
            'period_id' => 3,
            'employee_id' => 41,
            'status' => 'approved',
            'gross' => number_format((float) $base['gross'], 2, '.', ''),
            'deductions' => number_format((float) $base['deductions'], 2, '.', ''),
            'net' => number_format((float) $base['net'], 2, '.', ''),
            'input_hash' => hash('sha256', 'employee-input'),
            'active_calculation_run_id' => 51,
        ];
    }

    public function runRecord(): object
    {
        $payroll = $this->payrollRecord();

        return (object) [
            'id' => 51,
            'period_id' => 3,
            'revision_no' => 2,
            'status' => 'complete',
            'input_hash' => hash('sha256', 'run-input'),
            'source_hash' => hash('sha256', 'run-source'),
            'gross' => $payroll->gross,
            'deductions' => $payroll->deductions,
            'net' => $payroll->net,
        ];
    }

    public function runEmployee(): object
    {
        $payroll = $this->payrollRecord();

        return (object) [
            'payroll_id' => 31,
            'employee_id' => 41,
            'status' => 'complete',
            'gross' => $payroll->gross,
            'deductions' => $payroll->deductions,
            'net' => $payroll->net,
            'input_hash' => $payroll->input_hash,
            'source_hash' => hash('sha256', 'employee-source'),
        ];
    }

    public function adjustment(): object
    {
        return (object) [
            'id' => 71,
            'period_id' => 3,
            'employee_id' => 41,
            'adjustment_type' => 'bonus',
            'direction' => 'earning',
            'amount' => '100000.00',
            'status' => 'accepted',
            'version' => 1,
            'reason' => 'Bonus periode ini.',
            'description' => 'Bonus',
            'component_snapshot' => json_encode([
                'component_code' => 'bonus',
                'component_name' => 'Bonus',
                'component_type' => 'earning',
                'category' => 'adjustment',
                'taxable' => 0,
                'include_in_gross_up' => 0,
                'treatment' => 'employee_earning',
                'calculation_basis' => 'one_off',
                'formula_type' => 'one_off_adjustment',
            ], JSON_THROW_ON_ERROR),
        ];
    }

    public function run(string $sql, mixed ...$params): array
    {
        if (str_contains($sql, 'FROM hr_payroll_periods')) {
            return [(object) [
                'id' => 3,
                'start_date' => $this->startDate,
                'status' => 'approved',
                'version' => 7,
                'active_calculation_run_id' => 51,
                'policy_id' => 1,
                'policy_version' => 1,
                'policy_config' => json_encode($this->policyConfig, JSON_THROW_ON_ERROR),
            ]];
        }
        if (str_contains($sql, 'FROM hr_payroll_finalizations')) {
            if (str_contains($sql, 'calculation_run_id=?')) return [];
            return $this->previousFinalization === null ? [] : [$this->previousFinalization];
        }
        if (str_contains($sql, 'FROM hr_approval_requests')) {
            return [(object) ['id' => 21, 'correlation_id' => 'approval-21']];
        }
        if (str_contains($sql, 'FROM hr_payroll_approval_revisions')) {
            return $this->approvalBinding === null ? [] : [$this->approvalBinding];
        }
        if (str_contains($sql, 'hr_payroll_calculation_runs') && str_contains($sql, 'WHERE id=? AND period_id=?')) {
            return [$this->runRecord()];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_runs')) {
            return [(object) ['id' => 51]];
        }
        if (str_contains($sql, 'FROM hr_payroll_calculation_run_employees')) {
            return [$this->runEmployee()];
        }
        if (str_contains($sql, 'SELECT active_calculation_run_id FROM hr_payrolls')) {
            return [(object) ['active_calculation_run_id' => 51]];
        }
        if (str_contains($sql, 'SELECT * FROM hr_payrolls')) {
            return [$this->payrollRecord()];
        }
        if (str_contains($sql, 'FROM hr_payroll_adjustments')) {
            return [$this->adjustment()];
        }
        if (str_contains($sql, 'FROM hr_payroll_input_snapshots')) {
            $input = $this->input();
            $payload = [
                'items' => $input['compensation_items'],
                'paid_minutes' => 9600,
                'paid_minutes_target' => 9600,
                'ptkp_status' => $input['ptkp_status'],
                'paid_time_sources' => $input['paid_time_sources'] ?? [],
                'quantity_sources' => $input['quantity_sources'] ?? [],
            ];

            return [(object) ['source' => 'employee_compensation', 'payload' => json_encode($payload, JSON_THROW_ON_ERROR)]];
        }
        if (str_contains($sql, 'FROM hr_payroll_details')) {
            return [];
        }
        if (str_contains($sql, 'FROM hr_approval_decisions')) {
            return [];
        }

        return [];
    }

    public function beginTransaction(): void { $this->transaction = true; }
    public function commit(): void { $this->transaction = false; }
    public function rollBack(): void { $this->transaction = false; }
    public function inTransaction(): bool { return $this->transaction; }
    public function lastInsertId(): int { return 99; }
    public function insert(string $table, array $data): void
    {
        $this->writes[] = 'insert:' . $table;
        $this->inserts[$table][] = $data;
        if ($table === 'hr_payroll_approval_revisions') {
            $this->approvalBinding = (object) $data;
        }
    }
    public function update(string $table, array $data, array $where): int { $this->writes[] = 'update:' . $table; return 1; }

    /** @return array<string,mixed> */
    private function input(): array
    {
        $input = [
            'compensation_items' => [[
                'component_code' => 'base_salary',
                'component_name' => 'Gaji Pokok',
                'category' => 'base_salary',
                'type' => 'earning',
                'amount' => 5_000_000,
                'calculation_basis' => 'monthly',
                'treatment' => 'employee_earning',
            ], [
                'component_code' => 'bonus',
                'component_name' => 'Bonus',
                'category' => 'adjustment',
                'type' => 'earning',
                'amount' => 100_000,
                'calculation_basis' => 'one_off',
                'formula_type' => 'one_off_adjustment',
                'treatment' => 'employee_earning',
                'taxable' => 0,
                'include_in_gross_up' => 0,
                'source_type' => 'payroll_adjustment',
                'source_id' => 71,
                'adjustment_id' => 71,
            ]],
            'paid_minutes' => 9600,
            'paid_minutes_target' => 9600,
            'ptkp_status' => $this->ptkpStatus,
            'quantity_sources' => [
                'paid_minutes' => PayrollQuantitySourceResult::valid(
                    unit: 'minute',
                    quantity: 9600,
                    sourcePeriod: ['start' => '2026-11-01', 'end' => '2026-11-30'],
                    sourceIds: [501],
                    cutoff: '2026-11-30 23:59:59',
                    validatedAt: '2026-11-30 20:00:00',
                    sourceMetadata: ['paid_time' => ['scheduled_minutes_total' => 9600]]
                )->toArray(),
            ],
        ];
        if ($this->invalidSource) {
            $input['paid_time_sources'] = ['invalid_scheduled_work_correction' => true];
        }

        return $input;
    }
}
