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
        try {
            $this->connection = Factory::fromArray([
                'mysql:host=' . (getenv('KJPPT_TEST_DB_HOST') ?: 'localhost') . ';dbname=' . (getenv('KJPPT_TEST_DB_NAME') ?: ''),
                (string) (getenv('KJPPT_TEST_DB_USER') ?: 'root'), (string) (getenv('KJPPT_TEST_DB_PASS') ?: ''),
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ],
            ]);
            if (trim((string) getenv('KJPPT_TEST_DB_NAME')) === '') {
                self::markTestSkipped('Set KJPPT_TEST_DB_NAME untuk menjalankan verifikasi payroll pada database lokal.');
            }
            $this->connection->run('SELECT 1 FROM hr_payroll_periods LIMIT 1');
        } catch (\Throwable $exception) {
            self::markTestSkipped('Database payroll testing tidak tersedia: ' . $exception->getMessage());
        }
    }

    protected function tearDown(): void
    {
        if ($this->connection) {
            if ($this->periodId) {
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
                if ($this->overtimeComponentId) {
                    $this->connection->delete('hr_employee_compensations', ['employee_id' => $this->employeeId, 'component_id' => $this->overtimeComponentId]);
                }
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

        $overtimeComponent = $this->connection->run("SELECT id FROM hr_salary_components WHERE code='overtime_rate' AND deleted_at IS NULL LIMIT 1")[0] ?? null;
        if (!$overtimeComponent) {
            self::markTestSkipped('Komponen overtime_rate belum tersedia; jalankan migration payroll hourly.');
        }
        $this->overtimeComponentId = (int) $overtimeComponent->id;
        $this->connection->insert('hr_employee_compensations', [
            'employee_id' => $this->employeeId, 'component_id' => $this->overtimeComponentId,
            'amount' => 50000, 'formula_key' => null, 'level_id' => null,
            'treatment' => 'employee_earning', 'idempotency_key' => hash('sha256', 'uat-overtime-' . $this->employeeId),
            'idempotency_hash' => hash('sha256', 'uat-overtime-rate-' . $this->employeeId),
            'effective_from' => '2030-01-01', 'effective_until' => null, 'status' => 'active',
        ]);
        $assignedRate = $this->connection->run(
            "SELECT c.code, c.category, c.calculation_basis, ec.amount, ec.treatment
             FROM hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id
             WHERE ec.employee_id=? AND ec.status='active' AND ec.effective_from<=? AND c.active=1 AND c.deleted_at IS NULL",
            $this->employeeId, '2030-08-01'
        )[0] ?? null;
        self::assertNotNull($assignedRate);
        self::assertSame('overtime', $assignedRate->category);
        self::assertSame('hourly', $assignedRate->calculation_basis);
        $repositoryRate = (new PayrollRepository($this->connection))->effectiveCompensations($this->employeeId, '2030-08-01');
        self::assertSame('hourly', $repositoryRate[0]->calculation_basis);
        $resolvedRate = (new \app\HRD\Modules\Payroll\Services\EffectiveCompensationResolver())->resolve(
            (object) ['ptkp_status' => '0'],
            $repositoryRate,
            '2030-08-01'
        );
        self::assertSame('hourly', $resolvedRate['items'][0]['calculation_basis']);

        for ($day = new \DateTimeImmutable('2030-08-01'); $day <= new \DateTimeImmutable('2030-08-31'); $day = $day->modify('+1 day')) {
            if ((int) $day->format('N') <= 5) {
                $this->connection->insert('hr_attendances', [
            'employee_id' => $this->employeeId, 'work_date' => $day->format('Y-m-d'),
                    'schedule_id' => null, 'schedule_snapshot' => null, 'check_in_at' => $day->format('Y-m-d') . ' 08:00:00',
                    'check_out_at' => $day->format('Y-m-d') . ' 17:00:00', 'status' => 'present', 'work_minutes' => 480, 'effective_work_minutes' => 480,
                    'calculation_version' => 'uat', 'locked_at' => null,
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
            'employee_id' => $this->employeeId, 'work_date' => '2030-08-12',
            'planned_start' => '2030-08-12 17:00:00', 'planned_end' => '2030-08-12 19:00:00',
            'actual_minutes' => 120, 'reason' => 'Fixture payroll UAT', 'status' => 'approved',
            'submitted_at' => '2030-08-12 19:00:00', 'approved_at' => '2030-08-12 20:00:00',
        ]);
        $this->overtimeId = (int)$this->connection->lastInsertId();
        $this->connection->insert('hr_overtime_calculations', [
            'overtime_id' => $this->overtimeId, 'rule_snapshot' => '{}', 'eligible_minutes' => 120,
            'base_amount' => 250000, 'amount' => 250000, 'calculated_at' => '2030-08-12 20:00:00',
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
        self::assertGreaterThanOrEqual(1, $service->calculate($this->periodId));
        self::assertGreaterThanOrEqual(1, $service->calculate($this->periodId));

        $payroll = $this->connection->run('SELECT * FROM hr_payrolls WHERE period_id=? AND employee_id=?', $this->periodId, $this->employeeId)[0];
        self::assertSame('5225000.00', $payroll->gross);
        self::assertSame('5225000.00', $payroll->net);
        self::assertSame(3, count($this->connection->run('SELECT id FROM hr_payroll_details WHERE payroll_id=?', $payroll->id)));
        self::assertSame(4, count($this->connection->run('SELECT id FROM hr_payroll_input_snapshots WHERE payroll_id=?', $payroll->id)));
        self::assertSame(1, count($this->connection->run("SELECT id FROM hr_payroll_details WHERE payroll_id=? AND source_type='overtime_approved' AND source_id=?", $payroll->id, $this->overtimeId)));
        self::assertSame(1, count($this->connection->run("SELECT id FROM hr_payroll_details WHERE payroll_id=? AND source_type='trip_verified' AND source_id=?", $payroll->id, $this->tripId)));
    }
}
