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

    protected function setUp(): void
    {
        parent::setUp();
        try {
            $this->connection = Factory::fromArray([
                'mysql:host=localhost;dbname=testing_db', 'root', '',
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ],
            ]);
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
            'join_date' => '2026-08-01',
            'base_salary' => 5000000,
            'fixed_allowance' => 0,
            'other_allowance' => 0,
        ]);
        $this->employeeId = (int)$this->connection->lastInsertId();

        $this->connection->insert('hr_payroll_periods', [
            'code' => 'UAT-PAY-' . strtoupper(bin2hex(random_bytes(4))),
            'start_date' => '2026-08-01', 'end_date' => '2026-08-31',
            'attendance_cutoff' => '2026-08-31', 'payment_date' => '2026-09-05',
            'policy_id' => (int)$policy->id, 'status' => 'draft',
        ]);
        $this->periodId = (int)$this->connection->lastInsertId();

        $this->connection->insert('hr_overtime_requests', [
            'request_number' => 'UAT-OT-' . strtoupper(bin2hex(random_bytes(4))),
            'employee_id' => $this->employeeId, 'work_date' => '2026-08-12',
            'planned_start' => '2026-08-12 17:00:00', 'planned_end' => '2026-08-12 19:00:00',
            'actual_minutes' => 120, 'reason' => 'Fixture payroll UAT', 'status' => 'approved',
        ]);
        $this->overtimeId = (int)$this->connection->lastInsertId();
        $this->connection->insert('hr_overtime_calculations', [
            'overtime_id' => $this->overtimeId, 'rule_snapshot' => '{}', 'eligible_minutes' => 120,
            'base_amount' => 250000, 'amount' => 250000, 'calculated_at' => '2026-08-12 20:00:00',
            'calculation_version' => 'uat-1',
        ]);

        $this->connection->insert('hr_business_trips', [
            'trip_number' => 'UAT-TRIP-' . strtoupper(bin2hex(random_bytes(4))),
            'employee_id' => $this->employeeId, 'purpose' => 'Fixture payroll UAT',
            'trip_type' => 'domestic', 'route_type' => 'single', 'start_date' => '2026-08-15',
            'end_date' => '2026-08-16', 'origin' => 'KJPPT', 'destination' => 'Jakarta',
            'status' => 'settled', 'advance_amount' => 0,
        ]);
        $this->tripId = (int)$this->connection->lastInsertId();
        $this->connection->insert('hr_business_trip_settlements', [
            'trip_id' => $this->tripId, 'submitted_at' => '2026-08-16 18:00:00',
            'verified_at' => '2026-08-17 10:00:00', 'total_expense' => 125000,
            'advance_amount' => 0, 'payable_to_employee' => 125000, 'refundable_by_employee' => 0,
            'status' => 'verified',
        ]);

        $service = new PayrollService($this->connection, new PayrollRepository($this->connection), new TransactionManager($this->connection));
        self::assertSame(1, $service->calculate($this->periodId));
        self::assertSame(1, $service->calculate($this->periodId));

        $payroll = $this->connection->run('SELECT * FROM hr_payrolls WHERE period_id=? AND employee_id=?', $this->periodId, $this->employeeId)[0];
        self::assertSame('5375000.00', $payroll->gross);
        self::assertSame('5375000.00', $payroll->net);
        self::assertSame(3, count($this->connection->run('SELECT id FROM hr_payroll_details WHERE payroll_id=?', $payroll->id)));
        self::assertSame(3, count($this->connection->run('SELECT id FROM hr_payroll_input_snapshots WHERE payroll_id=?', $payroll->id)));
        self::assertSame(1, count($this->connection->run("SELECT id FROM hr_payroll_details WHERE payroll_id=? AND source_type='overtime_approved' AND source_id=?", $payroll->id, $this->overtimeId)));
        self::assertSame(1, count($this->connection->run("SELECT id FROM hr_payroll_details WHERE payroll_id=? AND source_type='trip_verified' AND source_id=?", $payroll->id, $this->tripId)));
    }
}
