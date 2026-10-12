<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\PayrollService;
use app\HRD\Support\TransactionManager;
use ParagonIE\EasyDB\EasyDB;
use ParagonIE\EasyDB\Factory;
use PDO;
use PHPUnit\Framework\TestCase;

final class PayrollClaimDatabaseTest extends TestCase
{
    private ?EasyDB $connection = null;
    private int $employeeId = 0;
    private int $periodId = 0;
    private int $overtimeId = 0;
    private int $tripId = 0;
    private int $overtimeComponentId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        if (trim((string) getenv('KJPPT_TEST_DB_NAME')) === '') {
            self::markTestSkipped('Set KJPPT_TEST_DB_NAME ke database test yang disposable untuk payroll.');
        }

        try {
            $this->connection = Factory::fromArray([
                'mysql:host=' . (getenv('KJPPT_TEST_DB_HOST') ?: 'localhost') . ';dbname=' . (string) getenv('KJPPT_TEST_DB_NAME'),
                (string) (getenv('KJPPT_TEST_DB_USER') ?: 'root'), (string) (getenv('KJPPT_TEST_DB_PASS') ?: ''),
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ],
            ]);
            $this->connection->run('SELECT 1 FROM hr_payroll_periods LIMIT 1');
        } catch (\Throwable $exception) {
            self::markTestSkipped('Database payroll testing tidak tersedia: ' . $exception->getMessage());
        }

        try {
            $this->connection->run('SELECT 1 FROM hr_payroll_calculation_runs LIMIT 1');
        } catch (\Throwable) {
            self::markTestSkipped('Jalankan migration 27C pada database test untuk memverifikasi revisi payroll.');
        }
    }

    protected function tearDown(): void
    {
        if ($this->connection) {
            if ($this->periodId) {
                $runs = $this->connection->run('SELECT id FROM hr_payroll_calculation_runs WHERE period_id=?', $this->periodId) ?: [];
                $this->connection->delete('hr_payroll_zero_confirmations', ['period_id' => $this->periodId]);
                $this->connection->delete('hr_payroll_overtime_allocations', ['target_period_id' => $this->periodId]);
                foreach ($runs as $run) {
                    $this->connection->delete('hr_payroll_calculation_run_details', ['run_id' => (int) $run->id]);
                    $this->connection->delete('hr_payroll_calculation_run_employees', ['run_id' => (int) $run->id]);
                }
                $this->connection->delete('hr_payroll_calculation_runs', ['period_id' => $this->periodId]);
                $payrolls = $this->connection->run('SELECT id FROM hr_payrolls WHERE period_id=?', $this->periodId) ?: [];
                foreach ($payrolls as $payroll) {
                    $this->connection->delete('hr_payroll_input_snapshots', ['payroll_id' => (int)$payroll->id]);
                    $this->connection->delete('hr_payroll_details', ['payroll_id' => (int)$payroll->id]);
                }
                $this->connection->delete('hr_payrolls', ['period_id' => $this->periodId]);
                $this->connection->delete('hr_payroll_periods', ['id' => $this->periodId]);
            }
            if ($this->tripId) {
                $this->connection->delete('hr_business_trip_settlements', ['trip_id' => $this->tripId]);
                $this->connection->delete('hr_business_trips', ['id' => $this->tripId]);
            }
            if ($this->overtimeId) {
                $this->connection->delete('hr_overtime_calculations', ['overtime_id' => $this->overtimeId]);
                $this->connection->delete('hr_overtime_requests', ['id' => $this->overtimeId]);
            }
            if ($this->employeeId) {
                $this->connection->run(
                    'DELETE r FROM hr_attendance_reviews r JOIN hr_attendances a ON a.id=r.attendance_id WHERE a.employee_id=?',
                    $this->employeeId
                );
                $this->connection->delete('hr_employee_compensations', ['employee_id' => $this->employeeId]);
                $this->connection->delete('hr_attendances', ['employee_id' => $this->employeeId]);
                $this->connection->delete('hr_employees', ['id' => $this->employeeId]);
            }
        }
        parent::tearDown();
    }

    public function testApprovedOvertimeAndVerifiedTripAreIncludedOnceOnRepeatedCalculation(): void
    {
        $employee = $this->connection->run(
            'SELECT a.idAnggota FROM anggota a LEFT JOIN hr_employees e ON e.idAnggota=a.idAnggota WHERE e.id IS NULL ORDER BY a.idAnggota LIMIT 1'
        )[0] ?? null;
        if (!$employee) {
            self::markTestSkipped('Tidak ada akun anggota bebas untuk fixture karyawan.');
        }
        $policy = $this->connection->run('SELECT id FROM hr_payroll_policies ORDER BY id LIMIT 1')[0] ?? null;
        if (!$policy) {
            self::markTestSkipped('Policy payroll testing tidak tersedia.');
        }

        $this->connection->insert('hr_employees', [
            'idAnggota' => (int)$employee->idAnggota,
            'employee_number' => 'UAT-PAY-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_status' => 'active',
            'join_date' => '2030-08-01',
            'ptkp_status' => '0',
        ]);
        $this->employeeId = (int)$this->connection->lastInsertId();

        $components = $this->connection->run(
            "SELECT id,code FROM hr_salary_components
             WHERE code IN ('base_salary','position_allowance','attendance_allowance','overtime_rate')
               AND deleted_at IS NULL"
        ) ?: [];
        $componentIds = [];
        foreach ($components as $component) {
            $componentIds[(string) $component->code] = (int) $component->id;
        }
        if (count($componentIds) !== 4) {
            self::markTestSkipped('Komponen gaji wajib belum tersedia; jalankan migration komponen payroll.');
        }
        $this->overtimeComponentId = $componentIds['overtime_rate'];
        $assignments = [
            'base_salary' => [5000000, 'protected_base_salary'],
            'position_allowance' => [10, 'percentage:base_salary'],
            'attendance_allowance' => [10000, 'protected_attendance_allowance'],
            'overtime_rate' => [50000, 'protected_overtime_rate'],
        ];
        foreach ($assignments as $code => [$amount, $formulaKey]) {
            $this->connection->insert('hr_employee_compensations', [
                'employee_id' => $this->employeeId,
                'component_id' => $componentIds[$code],
                'amount' => $amount,
                'formula_key' => $formulaKey,
                'level_id' => null,
                'treatment' => 'employee_earning',
                'idempotency_key' => hash('sha256', 'uat-' . $code . '-' . $this->employeeId),
                'idempotency_hash' => hash('sha256', 'uat-rate-' . $code . '-' . $this->employeeId),
                'effective_from' => '2030-01-01',
                'effective_until' => null,
                'status' => 'active',
            ]);
        }
        $assignedRate = $this->connection->run(
            "SELECT c.code, c.category, c.calculation_basis, ec.amount, ec.treatment
             FROM hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id
             WHERE ec.employee_id=? AND ec.status='active' AND ec.effective_from<=? AND c.active=1 AND c.deleted_at IS NULL AND c.code='overtime_rate'",
            $this->employeeId, '2030-08-01'
        )[0] ?? null;
        self::assertNotNull($assignedRate);
        self::assertSame('overtime', $assignedRate->category);
        self::assertSame('hourly', $assignedRate->calculation_basis);
        $repositoryRate = (new PayrollRepository($this->connection))->effectiveCompensations($this->employeeId, '2030-08-01');
        $repositoryOvertimeRate = array_values(array_filter(
            $repositoryRate,
            static fn (object $item): bool => $item->component_code === 'overtime_rate'
        ));
        self::assertCount(1, $repositoryOvertimeRate);
        self::assertSame('hourly', $repositoryOvertimeRate[0]->calculation_basis);
        $resolvedRate = (new \app\HRD\Modules\Payroll\Services\EffectiveCompensationResolver())->resolve(
            (object) ['ptkp_status' => '0'],
            $repositoryRate,
            '2030-08-01'
        );
        $resolvedOvertimeRate = array_values(array_filter(
            $resolvedRate['items'],
            static fn (array $item): bool => $item['component_code'] === 'overtime_rate'
        ));
        self::assertCount(1, $resolvedOvertimeRate);
        self::assertSame('hourly', $resolvedOvertimeRate[0]['calculation_basis']);

        for ($day = new \DateTimeImmutable('2030-08-01'); $day <= new \DateTimeImmutable('2030-08-31'); $day = $day->modify('+1 day')) {
            if ((int) $day->format('N') <= 5) {
                $this->connection->insert('hr_attendances', [
            'employee_id' => $this->employeeId, 'work_date' => $day->format('Y-m-d'),
                    'schedule_id' => null, 'schedule_snapshot' => null, 'check_in_at' => $day->format('Y-m-d') . ' 08:00:00',
                    'check_out_at' => $day->format('Y-m-d') . ' 17:00:00', 'status' => 'present', 'work_minutes' => 480, 'effective_work_minutes' => 480,
                    'calculation_version' => 'uat', 'locked_at' => null,
                ]);
                $this->connection->insert('hr_attendance_reviews', [
                    'attendance_id' => (int) $this->connection->lastInsertId(),
                    'validity_status' => 'accepted',
                    'reason' => 'Fixture payroll UAT tervalidasi',
                    'reviewed_by' => (int) $employee->idAnggota,
                    'reviewed_at' => '2030-08-31 10:00:00',
                    'created_at' => '2030-08-31 10:00:00',
                    'updated_at' => '2030-08-31 10:00:00',
                ]);
            }
        }

        $this->connection->insert('hr_payroll_periods', [
            'code' => 'UAT-PAY-' . strtoupper(bin2hex(random_bytes(4))),
            'start_date' => '2030-08-01', 'end_date' => '2030-08-31',
            'attendance_cutoff' => '2030-08-31', 'payment_date' => '2030-09-25',
            'policy_id' => (int)$policy->id, 'status' => 'draft',
        ]);
        $this->periodId = (int)$this->connection->lastInsertId();

        $this->connection->insert('hr_overtime_requests', [
            'request_number' => 'UAT-OT-' . strtoupper(bin2hex(random_bytes(4))),
            'employee_id' => $this->employeeId, 'work_date' => '2030-07-12',
            'planned_start' => '2030-07-12 17:00:00', 'planned_end' => '2030-07-12 19:00:00',
            'actual_minutes' => 120, 'reason' => 'Fixture payroll UAT', 'status' => 'approved',
            'submitted_at' => '2030-07-12 19:00:00', 'approved_at' => '2030-07-12 20:00:00',
        ]);
        $this->overtimeId = (int)$this->connection->lastInsertId();
        $this->connection->insert('hr_overtime_calculations', [
            'overtime_id' => $this->overtimeId, 'rule_snapshot' => '{}', 'eligible_minutes' => 120,
            'base_amount' => 250000, 'amount' => 250000, 'calculated_at' => '2030-07-12 20:00:00',
            'calculation_version' => 'uat-1',
        ]);

        $this->connection->insert('hr_business_trips', [
            'trip_number' => 'UAT-TRIP-' . strtoupper(bin2hex(random_bytes(4))),
            'employee_id' => $this->employeeId, 'purpose' => 'Fixture payroll UAT',
            'trip_type' => 'domestic', 'route_type' => 'single', 'start_date' => '2030-08-15',
            'end_date' => '2030-08-16', 'origin' => 'KJPPT', 'destination' => 'Jakarta',
            'status' => 'settled', 'advance_amount' => 0,
        ]);
        $this->tripId = (int)$this->connection->lastInsertId();
        $this->connection->insert('hr_business_trip_settlements', [
            'trip_id' => $this->tripId, 'submitted_at' => '2030-08-16 18:00:00',
            'verified_at' => '2030-08-17 10:00:00', 'total_expense' => 125000,
            'advance_amount' => 0, 'payable_to_employee' => 125000, 'refundable_by_employee' => 0,
            'status' => 'verified',
        ]);

        $service = new PayrollService($this->connection, new PayrollRepository($this->connection), new TransactionManager($this->connection));
        $initialRun = $service->calculate($this->periodId, 88);
        $firstRunSnapshot = $this->connection->run(
            'SELECT status,input_hash,source_hash FROM hr_payroll_calculation_run_employees WHERE run_id=? AND employee_id=?',
            $initialRun['run_id'],
            $this->employeeId
        )[0] ?? null;
        self::assertNotNull($firstRunSnapshot);
        self::assertSame('complete', $firstRunSnapshot->status);
        $this->assertRunContainsFixtureSources((int) $initialRun['run_id']);
        $recalculatedRun = $service->recalculate($this->periodId, 88, $initialRun['revision']);
        self::assertSame($initialRun['revision'] + 1, $recalculatedRun['revision']);
        $this->assertRunContainsFixtureSources((int) $recalculatedRun['run_id']);
        $firstRunSnapshotAfterRecalculation = $this->connection->run(
            'SELECT input_hash,source_hash FROM hr_payroll_calculation_run_employees WHERE run_id=? AND employee_id=?',
            $initialRun['run_id'],
            $this->employeeId
        )[0];
        self::assertSame($firstRunSnapshot->input_hash, $firstRunSnapshotAfterRecalculation->input_hash);
        self::assertSame($firstRunSnapshot->source_hash, $firstRunSnapshotAfterRecalculation->source_hash);
    }

    public function testConcurrentOvertimeAllocationHasOneDatabaseWinner(): void
    {
        if (!function_exists('proc_open')) {
            self::markTestSkipped('proc_open diperlukan untuk menguji dua koneksi payroll secara bersamaan.');
        }
        if (trim((string) getenv('KJPPT_TEST_DB_NAME')) === '') {
            self::markTestSkipped('Set KJPPT_TEST_DB_NAME ke database disposable untuk tes konkurensi alokasi lembur.');
        }

        $runIds = $this->createOvertimeAllocationRaceFixtures();
        $winner = [
            'overtime_id' => $this->overtimeId,
            'employee_id' => $this->employeeId,
            'source_month' => '2030-08',
            'target_period_id' => $this->periodId,
            'run_id' => $runIds[0],
            'revision_no' => 1,
            'rate' => 50000,
            'amount' => 100000,
            'actor_id' => 88,
            'allocated_at' => '2030-09-25 10:00:00',
        ];
        $challenger = array_merge($winner, ['run_id' => $runIds[1], 'revision_no' => 2]);

        $tempDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kjppt-payroll-race-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($tempDirectory, 0700), 'Could not create an isolated race-test directory.');
        $workerPath = $tempDirectory . DIRECTORY_SEPARATOR . 'worker.php';
        $readyPath = $tempDirectory . DIRECTORY_SEPARATOR . 'ready';
        $resultPath = $tempDirectory . DIRECTORY_SEPARATOR . 'result';
        $stdoutPath = $tempDirectory . DIRECTORY_SEPARATOR . 'stdout.log';
        $stderrPath = $tempDirectory . DIRECTORY_SEPARATOR . 'stderr.log';
        self::assertNotFalse(file_put_contents(
            $workerPath,
            "<?php\n" . $this->overtimeAllocationWorkerCode($challenger, $readyPath, $resultPath)
        ));
        $process = null;
        $pipes = [];
        try {
            $this->connection->beginTransaction();
            (new PayrollRepository($this->connection))->allocateOvertimeSource($winner);

            $process = proc_open(
                [PHP_BINARY, $workerPath],
                [0 => ['pipe', 'r'], 1 => ['file', $stdoutPath, 'w'], 2 => ['file', $stderrPath, 'w']],
                $pipes,
                dirname(__DIR__, 4)
            );
            self::assertIsResource($process, 'Could not start the second payroll database connection.');
            if (isset($pipes[0]) && is_resource($pipes[0])) {
                fclose($pipes[0]);
                unset($pipes[0]);
            }

            $readyDeadline = microtime(true) + 10;
            $workerStatus = proc_get_status($process);
            while (!is_file($readyPath) && $workerStatus['running'] && microtime(true) < $readyDeadline) {
                usleep(50000);
                $workerStatus = proc_get_status($process);
            }
            self::assertFileExists($readyPath, (string) @file_get_contents($stderrPath));

            // Give the competing transaction time to issue its unique-key insert
            // while the first transaction still owns the same overtime source.
            usleep(150000);
            self::assertFileDoesNotExist($resultPath, 'The competing allocation completed before the first transaction committed.');
            $this->connection->commit();

            $exitCode = null;
            $finishDeadline = microtime(true) + 10;
            do {
                $workerStatus = proc_get_status($process);
                if (!$workerStatus['running']) {
                    $exitCode = (int) $workerStatus['exitcode'];
                    break;
                }
                usleep(50000);
            } while (microtime(true) < $finishDeadline);
            self::assertNotNull($exitCode, 'The competing allocation process did not exit within 10 seconds.');
            proc_close($process);
            $process = null;

            self::assertSame(73, $exitCode, (string) @file_get_contents($stderrPath));
            self::assertSame('duplicate', trim((string) @file_get_contents($resultPath)));
            self::assertSame(1, count($this->connection->run(
                'SELECT id FROM hr_payroll_overtime_allocations WHERE overtime_id=?',
                $this->overtimeId
            )));
        } finally {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            if (is_resource($process)) {
                $workerStatus = proc_get_status($process);
                if ($workerStatus['running']) {
                    proc_terminate($process);
                }
                proc_close($process);
            }
            foreach ([$workerPath, $readyPath, $resultPath, $stdoutPath, $stderrPath] as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            if (is_dir($tempDirectory)) {
                @rmdir($tempDirectory);
            }
        }
    }

    /** @return array{int,int} */
    private function createOvertimeAllocationRaceFixtures(): array
    {
        $account = $this->connection->run(
            'SELECT a.idAnggota FROM anggota a LEFT JOIN hr_employees e ON e.idAnggota=a.idAnggota WHERE e.id IS NULL ORDER BY a.idAnggota LIMIT 1'
        )[0] ?? null;
        if (!$account) {
            self::markTestSkipped('Tidak ada akun anggota bebas untuk fixture konkurensi payroll.');
        }
        $policy = $this->connection->run('SELECT id FROM hr_payroll_policies ORDER BY id LIMIT 1')[0] ?? null;
        if (!$policy) {
            self::markTestSkipped('Policy payroll testing tidak tersedia.');
        }

        $this->connection->insert('hr_employees', [
            'idAnggota' => (int) $account->idAnggota,
            'employee_number' => 'UAT-RACE-' . strtoupper(bin2hex(random_bytes(4))),
            'employment_status' => 'active',
            'join_date' => '2030-08-01',
            'ptkp_status' => '0',
        ]);
        $this->employeeId = (int) $this->connection->lastInsertId();
        $this->connection->insert('hr_payroll_periods', [
            'code' => 'UAT-RACE-' . strtoupper(bin2hex(random_bytes(4))),
            'start_date' => '2030-08-01',
            'end_date' => '2030-08-31',
            'attendance_cutoff' => '2030-08-31',
            'payment_date' => '2030-09-25',
            'policy_id' => (int) $policy->id,
            'status' => 'draft',
        ]);
        $this->periodId = (int) $this->connection->lastInsertId();
        $this->connection->insert('hr_overtime_requests', [
            'request_number' => 'UAT-RACE-OT-' . strtoupper(bin2hex(random_bytes(4))),
            'employee_id' => $this->employeeId,
            'work_date' => '2030-08-12',
            'planned_start' => '2030-08-12 17:00:00',
            'planned_end' => '2030-08-12 19:00:00',
            'actual_minutes' => 120,
            'reason' => 'Fixture konkurensi alokasi payroll',
            'status' => 'approved',
            'submitted_at' => '2030-08-12 19:00:00',
            'approved_at' => '2030-08-12 20:00:00',
        ]);
        $this->overtimeId = (int) $this->connection->lastInsertId();

        $runIds = [];
        foreach ([1, 2] as $revision) {
            $this->connection->insert('hr_payroll_calculation_runs', [
                'period_id' => $this->periodId,
                'revision_no' => $revision,
                'operation' => $revision === 1 ? 'initial' : 'recalculate',
                'expected_revision' => $revision === 1 ? null : 1,
                'status' => 'complete',
                'actor_id' => 88,
                'options_payload' => '{}',
                'input_hash' => hash('sha256', 'race-input-' . $revision),
                'source_hash' => hash('sha256', 'race-source-' . $revision),
                'blockers_payload' => null,
                'requested_at' => '2030-09-25 09:00:00',
                'completed_at' => '2030-09-25 09:00:01',
            ]);
            $runIds[] = (int) $this->connection->lastInsertId();
        }

        return [$runIds[0], $runIds[1]];
    }

    /** @param array<string,mixed> $allocation */
    private function overtimeAllocationWorkerCode(array $allocation, string $readyPath, string $resultPath): string
    {
        $worker = <<<'PHP'
require __AUTOLOAD__;
$connection = \ParagonIE\EasyDB\Factory::fromArray([
    'mysql:host=' . (getenv('KJPPT_TEST_DB_HOST') ?: 'localhost') . ';dbname=' . (getenv('KJPPT_TEST_DB_NAME') ?: ''),
    (string) (getenv('KJPPT_TEST_DB_USER') ?: 'root'),
    (string) (getenv('KJPPT_TEST_DB_PASS') ?: ''),
    [\PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_OBJ],
]);
$repository = new \app\HRD\Modules\Payroll\Repositories\PayrollRepository($connection);
$allocation = __ALLOCATION__;
$readyPath = __READY_PATH__;
$resultPath = __RESULT_PATH__;
$connection->beginTransaction();
file_put_contents($readyPath, 'ready', LOCK_EX);
try {
    $repository->allocateOvertimeSource($allocation);
    $connection->commit();
    file_put_contents($resultPath, 'inserted', LOCK_EX);
    exit(0);
} catch (\Throwable $exception) {
    if ($connection->inTransaction()) {
        $connection->rollBack();
    }
    $driverCode = $exception instanceof \PDOException ? (int) ($exception->errorInfo[1] ?? 0) : 0;
    if ($driverCode === 1062 || ((string) $exception->getCode() === '23000' && preg_match('/duplicate entry|unique constraint/i', $exception->getMessage()) === 1)) {
        file_put_contents($resultPath, 'duplicate', LOCK_EX);
        exit(73);
    }
    fwrite(STDERR, get_class($exception) . ':' . $exception->getCode() . ':' . $exception->getMessage());
    exit(74);
}
PHP;

        return str_replace(
            ['__AUTOLOAD__', '__ALLOCATION__', '__READY_PATH__', '__RESULT_PATH__'],
            [
                var_export(dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php', true),
                var_export($allocation, true),
                var_export($readyPath, true),
                var_export($resultPath, true),
            ],
            $worker
        );
    }

    private function assertRunContainsFixtureSources(int $runId): void
    {
        $snapshot = $this->connection->run(
            'SELECT status,payroll_id,input_payload FROM hr_payroll_calculation_run_employees WHERE run_id=? AND employee_id=?',
            $runId,
            $this->employeeId
        )[0] ?? null;
        self::assertNotNull($snapshot);
        self::assertSame('complete', $snapshot->status);
        $input = json_decode((string) $snapshot->input_payload, true, 512, JSON_THROW_ON_ERROR);
        $overtime = $input['quantity_sources']['approved_overtime_hours_previous_month'] ?? [];
        self::assertSame('valid', $overtime['status'] ?? null);
        self::assertEqualsWithDelta(2.0, (float) ($overtime['quantity'] ?? -1), 0.001);
        self::assertSame(['2030-07-01', '2030-07-31'], [
            $overtime['source_period']['start'] ?? null,
            $overtime['source_period']['end'] ?? null,
        ]);
        self::assertSame([$this->overtimeId], array_values(array_map('intval', $overtime['source_ids'] ?? [])));
        $overtimeTrace = array_values(array_filter(
            $input['formula_trace'] ?? [],
            static fn (array $line): bool => ($line['component_code'] ?? '') === 'overtime_rate'
        ));
        self::assertCount(1, $overtimeTrace);
        self::assertEqualsWithDelta(100000.0, (float) ($overtimeTrace[0]['amount'] ?? -1), 0.01);

        $tripDetails = $this->connection->run(
            "SELECT id FROM hr_payroll_calculation_run_details
             WHERE run_id=? AND employee_id=? AND source_type='trip_verified' AND source_id=?",
            $runId,
            $this->employeeId,
            $this->tripId
        ) ?: [];
        self::assertCount(1, $tripDetails);
        $tripSnapshots = $this->connection->run(
            "SELECT payload FROM hr_payroll_input_snapshots
             WHERE payroll_id=? AND calculation_run_id=? AND source='trip_verified'",
            (int) $snapshot->payroll_id,
            $runId
        ) ?: [];
        self::assertCount(1, $tripSnapshots);
        $tripClaims = json_decode((string) $tripSnapshots[0]->payload, true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(1, $tripClaims);
        self::assertSame($this->tripId, (int) ($tripClaims[0]['tripId'] ?? 0));
    }
}
