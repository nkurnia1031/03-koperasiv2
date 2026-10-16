<?php

declare(strict_types=1);

namespace Tests\HRD\Workflow;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;
use ParagonIE\EasyDB\EasyDB;
use ParagonIE\EasyDB\Factory;
use PDO;
use PHPUnit\Framework\TestCase;

final class ApprovalDecisionSynchronizationDatabaseTest extends TestCase
{
    private ?EasyDB $connection = null;
    private ?WorkflowService $workflow = null;
    private ?int $requesterId = null;
    private ?int $approverId = null;
    private ?int $employeeId = null;
    private bool $createdSuperAdminWhitelistFixtureTable = false;

    /** @var list<int> */
    private array $approvalIds = [];
    /** @var array<string, list<int>> */
    private array $entityIds = ['leave' => [], 'overtime' => [], 'business_trip' => []];

    protected function setUp(): void
    {
        parent::setUp();
        try {
            $this->connection = Factory::fromArray([
                'mysql:host=localhost;dbname=testing_db', 'root', '',
                [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ],
            ]);
            $this->connection->run('SELECT 1 FROM hr_approval_requests LIMIT 1');
        } catch (\Throwable $exception) {
            self::markTestSkipped('Database testing_db atau migration HRD belum tersedia: ' . $exception->getMessage());
        }

        try {
            $this->connection->run('SELECT 1 FROM hr_superadmin_whitelist LIMIT 1');
        } catch (\Throwable) {
            try {
                $this->connection->run(<<<'SQL'
CREATE TABLE hr_superadmin_whitelist (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nomorPekerja VARCHAR(64) NOT NULL UNIQUE,
    idAnggota BIGINT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT NULL,
    created_at DATETIME NOT NULL,
    revoked_by BIGINT NULL,
    revoked_at DATETIME NULL
) ENGINE=InnoDB
SQL);
                $this->createdSuperAdminWhitelistFixtureTable = true;
            } catch (\Throwable $exception) {
                self::markTestSkipped('Fixture superadmin whitelist tidak dapat disiapkan: ' . $exception->getMessage());
            }
        }

        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $this->requesterId = $this->createAccount('Pemohon ' . $suffix, 'REQ-' . $suffix, 'Karyawan');
        $this->approverId = $this->createAccount('Approver ' . $suffix, 'APR-' . $suffix, 'Admin');
        $this->connection->insert('hr_employees', [
            'idAnggota' => $this->requesterId,
            'employee_number' => 'EMP-' . $suffix,
            'employment_type' => 'permanent',
            'employment_status' => 'active',
            'join_date' => '2026-01-01',
        ]);
        $this->employeeId = (int) $this->connection->lastInsertId();
        $approver = $this->row('SELECT nomorPekerja FROM anggota WHERE idAnggota=?', $this->approverId);
        $this->connection->insert('hr_superadmin_whitelist', [
            'nomorPekerja' => $approver->nomorPekerja,
            'idAnggota' => $this->approverId,
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->workflow = WorkflowServiceFactory::make($this->connection);
    }

    protected function tearDown(): void
    {
        if ($this->connection !== null) {
            foreach ($this->approvalIds as $approvalId) {
                $this->connection->delete('hr_approval_decisions', ['request_id' => $approvalId]);
            }
            foreach ($this->entityIds as $type => $ids) {
                foreach ($ids as $id) {
                    $this->connection->delete('hr_outbox_events', ['aggregate_type' => $type, 'aggregate_id' => $id]);
                    $this->connection->delete('hr_audit_logs', ['aggregate_type' => $type, 'aggregate_id' => $id]);
                }
            }
            foreach ($this->approvalIds as $approvalId) {
                $this->connection->delete('hr_approval_requests', ['id' => $approvalId]);
            }
            foreach ($this->entityIds['leave'] as $id) {
                $this->connection->delete('hr_leave_days', ['request_id' => $id]);
                $this->connection->delete('hr_leave_requests', ['id' => $id]);
            }
            foreach ($this->entityIds['overtime'] as $id) {
                $this->connection->delete('hr_overtime_calculations', ['overtime_id' => $id]);
                $this->connection->delete('hr_overtime_requests', ['id' => $id]);
            }
            foreach ($this->entityIds['business_trip'] as $id) {
                $this->connection->delete('hr_business_trips', ['id' => $id]);
            }
            if ($this->employeeId !== null) {
                $this->connection->delete('hr_leave_balances', ['employee_id' => $this->employeeId]);
                $this->connection->delete('hr_employees', ['id' => $this->employeeId]);
            }
            foreach (array_filter([$this->requesterId, $this->approverId]) as $accountId) {
                $this->connection->delete('hr_superadmin_whitelist', ['idAnggota' => $accountId]);
                $this->connection->delete('hr_notifications', ['recipient_id' => $accountId]);
                $this->connection->delete('hr_account_roles', ['idAnggota' => $accountId]);
                $this->connection->delete('anggota', ['idAnggota' => $accountId]);
            }
            if ($this->createdSuperAdminWhitelistFixtureTable) {
                $this->connection->run('DROP TABLE hr_superadmin_whitelist');
            }
        }
        parent::tearDown();
    }

    public function testFinalApprovalSynchronizesAllThreeSourceDomains(): void
    {
        $leaveId = $this->createLeave(2.0);
        $leaveApproval = $this->submitAndLink('leave', $leaveId, 'hr_leave_requests', 'in_progress');
        $this->approveAllSteps($leaveApproval);

        $leave = $this->row('SELECT status FROM hr_leave_requests WHERE id=?', $leaveId);
        $balance = $this->row('SELECT used,reserved FROM hr_leave_balances WHERE employee_id=?', $this->employeeId);
        self::assertSame('approved', $leave->status);
        self::assertSame(2.0, (float) $balance->used);
        self::assertSame(0.0, (float) $balance->reserved);

        $overtimeId = $this->createOvertime();
        $overtimeApproval = $this->submitAndLink('overtime', $overtimeId, 'hr_overtime_requests', 'in_approval');
        $this->approveAllSteps($overtimeApproval);
        $overtime = $this->row('SELECT status,approved_at FROM hr_overtime_requests WHERE id=?', $overtimeId);
        self::assertSame('approved', $overtime->status);
        self::assertNotNull($overtime->approved_at);

        $tripId = $this->createBusinessTrip();
        $tripApproval = $this->submitAndLink('business_trip', $tripId, 'hr_business_trips', 'in_approval');
        $this->approveAllSteps($tripApproval);
        $trip = $this->row('SELECT status,approved_at FROM hr_business_trips WHERE id=?', $tripId);
        self::assertSame('approved', $trip->status);
        self::assertNotNull($trip->approved_at);
    }

    public function testRejectedLeaveReleasesReservationWithoutUsingBalance(): void
    {
        $leaveId = $this->createLeave(1.0);
        $approvalId = $this->submitAndLink('leave', $leaveId, 'hr_leave_requests', 'in_progress');
        $this->workflow->decide($approvalId, $this->approverId, 'rejected', 'Tidak disetujui untuk fixture test.');

        $leave = $this->row('SELECT status FROM hr_leave_requests WHERE id=?', $leaveId);
        $balance = $this->row('SELECT used,reserved FROM hr_leave_balances WHERE employee_id=?', $this->employeeId);
        self::assertSame('rejected', $leave->status);
        self::assertSame(0.0, (float) $balance->used);
        self::assertSame(0.0, (float) $balance->reserved);
    }

    public function testReturnedLeaveAlsoReleasesReservation(): void
    {
        $leaveId = $this->createLeave(1.0);
        $approvalId = $this->submitAndLink('leave', $leaveId, 'hr_leave_requests', 'in_progress');
        $this->workflow->decide($approvalId, $this->approverId, 'returned', 'Perbaiki data pengajuan.');

        $leave = $this->row('SELECT status FROM hr_leave_requests WHERE id=?', $leaveId);
        $balance = $this->row('SELECT used,reserved FROM hr_leave_balances WHERE employee_id=?', $this->employeeId);
        self::assertSame('returned', $leave->status);
        self::assertSame(0.0, (float) $balance->used);
        self::assertSame(0.0, (float) $balance->reserved);
    }

    public function testMissingSourceLinkRollsBackFinalWorkflowDecision(): void
    {
        $tripId = $this->createBusinessTrip();
        $approvalId = $this->submitAndLink('business_trip', $tripId, 'hr_business_trips', 'in_approval');
        $request = $this->row('SELECT definition_id FROM hr_approval_requests WHERE id=?', $approvalId);
        $steps = $this->row('SELECT COUNT(*) total FROM hr_workflow_steps WHERE definition_id=?', (int) $request->definition_id);
        for ($index = 1; $index < (int) $steps->total; $index++) {
            $this->workflow->decide($approvalId, $this->approverId, 'approved');
        }
        $this->connection->update('hr_business_trips', ['approval_request_id' => null], ['id' => $tripId]);

        try {
            $this->workflow->decide($approvalId, $this->approverId, 'approved');
            self::fail('Keputusan final seharusnya ditolak saat source link hilang.');
        } catch (HrConflictException $exception) {
            self::assertStringContainsString('tidak terhubung', $exception->getMessage());
        }

        $approval = $this->row('SELECT status,current_sequence FROM hr_approval_requests WHERE id=?', $approvalId);
        $decisions = $this->connection->run('SELECT id FROM hr_approval_decisions WHERE request_id=?', $approvalId);
        self::assertSame('in_progress', $approval->status);
        self::assertSame((int) $steps->total, (int) $approval->current_sequence);
        self::assertCount(max(0, (int) $steps->total - 1), $decisions);
    }

    private function createAccount(string $name, string $workerNumber, string $level): int
    {
        $this->connection->insert('anggota', [
            'nama' => $name,
            'nomorPekerja' => $workerNumber,
            'email' => strtolower($workerNumber) . '@example.test',
            'password' => password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT),
            'level' => $level,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->connection->lastInsertId();
    }

    private function createLeave(float $days): int
    {
        $type = $this->row("SELECT id FROM hr_leave_types WHERE code='annual' LIMIT 1");
        $balance = $this->connection->run(
            'SELECT id FROM hr_leave_balances WHERE employee_id=? AND leave_type_id=? AND year=2026 LIMIT 1',
            $this->employeeId,
            (int) $type->id
        );
        if ($balance === []) {
            $this->connection->insert('hr_leave_balances', [
                'employee_id' => $this->employeeId, 'leave_type_id' => (int) $type->id,
                'year' => 2026, 'earned' => 12, 'reserved' => $days,
            ]);
        } else {
            $this->connection->update('hr_leave_balances', ['reserved' => $days], ['id' => (int) $balance[0]->id]);
        }
        $this->connection->insert('hr_leave_requests', [
            'employee_id' => $this->employeeId, 'leave_type_id' => (int) $type->id,
            'start_date' => '2026-09-01', 'end_date' => '2026-09-02',
            'requested_days' => $days, 'reason' => 'Fixture sinkronisasi approval',
            'status' => 'submitted', 'submitted_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->connection->lastInsertId();
        $this->entityIds['leave'][] = $id;
        return $id;
    }

    private function createOvertime(): int
    {
        $this->connection->insert('hr_overtime_requests', [
            'request_number' => 'OT-TEST-' . bin2hex(random_bytes(5)),
            'employee_id' => $this->employeeId, 'work_date' => '2026-09-03',
            'planned_start' => '2026-09-03 17:00:00', 'planned_end' => '2026-09-03 19:00:00',
            'actual_minutes' => 120, 'reason' => 'Fixture sinkronisasi approval',
            'status' => 'submitted', 'submitted_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->connection->lastInsertId();
        $this->connection->insert('hr_overtime_calculations', [
            'overtime_id' => $id,
            'rule_snapshot' => json_encode(['divisor' => 173, 'multiplier' => 1.5, 'rounding_minutes' => 1]),
            'eligible_minutes' => 120,
            'base_amount' => 0,
            'amount' => 0,
            'calculated_at' => date('Y-m-d H:i:s'),
            'calculation_version' => 'test-v1',
        ]);
        $this->entityIds['overtime'][] = $id;
        return $id;
    }

    private function createBusinessTrip(): int
    {
        $this->connection->insert('hr_business_trips', [
            'trip_number' => 'TRIP-TEST-' . bin2hex(random_bytes(5)),
            'employee_id' => $this->employeeId, 'purpose' => 'Fixture sinkronisasi approval',
            'trip_type' => 'domestic', 'route_type' => 'single',
            'start_date' => '2026-09-05', 'end_date' => '2026-09-06',
            'origin' => 'Dumai', 'destination' => 'Pekanbaru', 'status' => 'submitted',
        ]);
        $id = (int) $this->connection->lastInsertId();
        $this->entityIds['business_trip'][] = $id;
        return $id;
    }

    private function submitAndLink(string $type, int $entityId, string $table, string $status): int
    {
        $approvalId = $this->workflow->submit($type, $entityId, $this->requesterId);
        $this->approvalIds[] = $approvalId;
        $this->connection->update($table, [
            'approval_request_id' => $approvalId,
            'status' => $status,
        ], ['id' => $entityId]);
        return $approvalId;
    }

    private function approveAllSteps(int $approvalId): void
    {
        $request = $this->row('SELECT definition_id FROM hr_approval_requests WHERE id=?', $approvalId);
        $steps = $this->row('SELECT COUNT(*) total FROM hr_workflow_steps WHERE definition_id=?', (int) $request->definition_id);
        for ($index = 0; $index < (int) $steps->total; $index++) {
            $this->workflow->decide($approvalId, $this->approverId, 'approved');
        }
    }

    private function row(string $sql, mixed ...$params): object
    {
        $rows = $this->connection->run($sql, ...$params);
        self::assertNotEmpty($rows, 'Fixture database yang diharapkan tidak ditemukan.');
        return $rows[0];
    }
}
