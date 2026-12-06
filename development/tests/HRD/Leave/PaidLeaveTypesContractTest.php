<?php

declare(strict_types=1);

namespace Tests\HRD\Leave;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Leave\Repositories\LeaveRepository;
use app\HRD\Modules\Leave\Services\LeaveService;
use app\HRD\Modules\Payroll\Services\PaidMinutesResolver;
use app\HRD\Modules\Payroll\Services\PayrollQuantitySourceContext;
use app\HRD\Modules\Payroll\Services\ValidatedAttendanceDaysProvider;
use app\HRD\Modules\Workflow\Repositories\WorkflowRepository;
use app\HRD\Modules\Workflow\Services\WorkflowService;
use app\HRD\Support\TransactionManager;
use PDO;
use PHPUnit\Framework\TestCase;

final class PaidLeaveTypesContractTest extends TestCase
{
    private PDO $pdo;
    private object $db;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec(<<<'SQL'
CREATE TABLE hr_employees (
    id INTEGER PRIMARY KEY AUTOINCREMENT, idAnggota INTEGER NOT NULL, employee_number TEXT NOT NULL,
    employment_type TEXT NOT NULL DEFAULT 'permanent', employment_status TEXT NOT NULL DEFAULT 'active',
    deleted_at TEXT NULL
);
CREATE TABLE hr_work_schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT, start_time TEXT NOT NULL, end_time TEXT NOT NULL,
    break_minutes INTEGER NOT NULL DEFAULT 60, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL
);
CREATE TABLE hr_schedule_days (
    id INTEGER PRIMARY KEY AUTOINCREMENT, schedule_id INTEGER NOT NULL, weekday INTEGER NOT NULL,
    is_workday INTEGER NOT NULL DEFAULT 1, start_time TEXT NULL, end_time TEXT NULL, break_minutes INTEGER NULL
);
CREATE TABLE hr_employee_assignments (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, schedule_id INTEGER NULL,
    location_id INTEGER NULL, effective_from TEXT NOT NULL, effective_until TEXT NULL
);
CREATE TABLE hr_attendances (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, work_date TEXT NOT NULL,
    check_in_at TEXT NULL, check_out_at TEXT NULL, work_minutes INTEGER NOT NULL DEFAULT 0,
    effective_work_minutes INTEGER NOT NULL DEFAULT 0, status TEXT NOT NULL DEFAULT 'present'
);
CREATE TABLE hr_attendance_reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT, attendance_id INTEGER NOT NULL, validity_status TEXT NOT NULL,
    reason TEXT NULL, reviewed_by INTEGER NULL, reviewed_at TEXT NULL
);
CREATE TABLE hr_leave_types (
    id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
    category TEXT NOT NULL, default_days REAL NOT NULL DEFAULT 0,
    requires_attachment INTEGER NOT NULL DEFAULT 0, deducts_balance INTEGER NOT NULL DEFAULT 1,
    is_paid INTEGER NOT NULL DEFAULT 1, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL
);
CREATE TABLE hr_leave_policies (
    id INTEGER PRIMARY KEY AUTOINCREMENT, leave_type_id INTEGER NOT NULL, employment_type TEXT NULL,
    entitlement_days REAL NOT NULL DEFAULT 0, carry_limit REAL NOT NULL DEFAULT 0,
    effective_from TEXT NOT NULL, effective_until TEXT NULL, active INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE hr_leave_balances (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, leave_type_id INTEGER NOT NULL,
    year INTEGER NOT NULL, opening REAL NOT NULL DEFAULT 0, earned REAL NOT NULL DEFAULT 0,
    used REAL NOT NULL DEFAULT 0, reserved REAL NOT NULL DEFAULT 0, adjusted REAL NOT NULL DEFAULT 0,
    version INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE hr_leave_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, leave_type_id INTEGER NOT NULL,
    start_date TEXT NOT NULL, end_date TEXT NOT NULL, requested_days REAL NOT NULL,
    reason TEXT NOT NULL, attachment_path TEXT NULL, status TEXT NOT NULL DEFAULT 'submitted',
    approval_request_id INTEGER NULL, submitted_at TEXT NOT NULL, cancelled_at TEXT NULL
);
CREATE TABLE hr_leave_days (
    id INTEGER PRIMARY KEY AUTOINCREMENT, request_id INTEGER NOT NULL, leave_date TEXT NOT NULL,
    portion TEXT NOT NULL DEFAULT 'full', minutes INTEGER NOT NULL DEFAULT 480
);
CREATE TABLE hr_permission_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, permission_date TEXT NOT NULL,
    kind TEXT NOT NULL, status TEXT NOT NULL, payroll_status TEXT NOT NULL
);
CREATE TABLE hr_business_trips (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, status TEXT NOT NULL,
    start_date TEXT NOT NULL, end_date TEXT NOT NULL
);
CREATE TABLE hr_holidays (
    id INTEGER PRIMARY KEY AUTOINCREMENT, holiday_date TEXT NOT NULL, day_type TEXT NOT NULL,
    paid_minutes INTEGER NULL, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL, location_id INTEGER NULL
);
CREATE TABLE hr_audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INTEGER NOT NULL, event_name TEXT NOT NULL,
    aggregate_type TEXT NOT NULL, aggregate_id INTEGER NOT NULL, correlation_id TEXT NULL,
    before_payload TEXT NULL, after_payload TEXT NULL, created_at TEXT NOT NULL
);
CREATE TABLE hr_workflow_definitions (
    id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL, entity_type TEXT NOT NULL,
    name TEXT NOT NULL, version INTEGER NOT NULL DEFAULT 1,
    effective_from TEXT NOT NULL DEFAULT '2026-01-01', effective_until TEXT NULL,
    active INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE hr_workflow_steps (
    id INTEGER PRIMARY KEY AUTOINCREMENT, definition_id INTEGER NOT NULL, sequence_no INTEGER NOT NULL,
    approver_role_code TEXT NOT NULL, action_label TEXT NOT NULL, required INTEGER NOT NULL DEFAULT 1,
    sla_hours INTEGER NULL
);
CREATE TABLE hr_approval_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT, definition_id INTEGER NOT NULL, entity_type TEXT NOT NULL,
    entity_id INTEGER NOT NULL, requester_id INTEGER NOT NULL, status TEXT NOT NULL,
    current_sequence INTEGER NOT NULL, submitted_at TEXT NOT NULL, correlation_id TEXT NULL,
    created_at TEXT NULL, updated_at TEXT NULL
);
CREATE TABLE hr_approval_decisions (
    id INTEGER PRIMARY KEY AUTOINCREMENT, request_id INTEGER NOT NULL, step_id INTEGER NOT NULL,
    sequence_no INTEGER NOT NULL, actor_id INTEGER NOT NULL, decision TEXT NOT NULL,
    note TEXT NULL, decided_at TEXT NOT NULL
);
CREATE TABLE hr_outbox_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT, event_id TEXT NOT NULL, event_name TEXT NOT NULL,
    aggregate_type TEXT NOT NULL, aggregate_id INTEGER NOT NULL, correlation_id TEXT NULL,
    payload TEXT NULL, occurred_at TEXT NOT NULL
);
CREATE TABLE hr_roles (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL, name TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1);
CREATE TABLE hr_account_roles (id INTEGER PRIMARY KEY AUTOINCREMENT, idAnggota INTEGER NOT NULL, role_id INTEGER NOT NULL, effective_from TEXT NOT NULL DEFAULT '2026-01-01', effective_until TEXT NULL);
CREATE TABLE hr_notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT, recipient_id INTEGER NOT NULL, type TEXT NOT NULL,
    title TEXT NOT NULL, message TEXT NOT NULL, route TEXT NULL, payload TEXT NULL,
    read_at TEXT NULL, created_at TEXT NOT NULL
);
SQL);

        $this->pdo->exec("INSERT INTO hr_employees (id, idAnggota, employee_number) VALUES (10, 501, 'EMP-73')");
        $this->pdo->exec("INSERT INTO hr_work_schedules (id, start_time, end_time, break_minutes, active) VALUES (1, '08:00:00', '17:00:00', 60, 1)");
        $this->pdo->exec("INSERT INTO hr_employee_assignments (id, employee_id, schedule_id, location_id, effective_from, effective_until) VALUES (100, 10, 1, 1, '2026-01-01', NULL)");
        $this->pdo->exec(<<<'SQL'
INSERT INTO hr_leave_types (id, code, name, category, default_days, requires_attachment, deducts_balance, is_paid, active) VALUES
    (1, 'annual', 'Cuti Tahunan', 'annual', 12, 0, 1, 1, 1),
    (2, 'maternity', 'Cuti Melahirkan', 'special', 90, 1, 0, 1, 1),
    (3, 'marriage', 'Cuti Menikah', 'special', 3, 1, 0, 1, 1),
    (4, 'bereavement', 'Cuti Duka', 'special', 2, 0, 0, 1, 1),
    (5, 'unpaid_custom', 'Cuti Khusus Tanpa Upah', 'unpaid', 0, 0, 0, 0, 1),
    (6, 'inactive_paid', 'Cuti Nonaktif', 'special', 2, 0, 0, 1, 0);
SQL);
        $this->pdo->exec("INSERT INTO hr_workflow_definitions (id, code, entity_type, name, version, effective_from, active) VALUES (1, 'leave_default', 'leave', 'Approval Cuti', 1, '2026-01-01', 1)");
        $this->pdo->exec("INSERT INTO hr_workflow_steps (id, definition_id, sequence_no, approver_role_code, action_label, required) VALUES (1, 1, 1, 'ketua', 'Setujui Cuti', 1)");

        $this->db = new PaidLeaveSqliteConnection($this->pdo);
    }

    public function testPaidMinutesResolverCountsActivePaidSpecialLeavesAndExcludesUnpaidOrInactiveAndNonAttendanceDays(): void
    {
        // Mon 2026-08-03: approved annual leave (is_paid=1, active=1) -> +480
        // Tue 2026-08-04: approved marriage leave (is_paid=1, active=1) -> +480
        // Wed 2026-08-05: approved unpaid_custom leave (is_paid=0, active=1) -> 0
        // Thu 2026-08-06: approved inactive_paid leave (is_paid=1, active=0) -> 0
        // Fri 2026-08-07: approved unpaid permission -> 0
        $this->pdo->exec("INSERT INTO hr_leave_requests (id, employee_id, leave_type_id, start_date, end_date, requested_days, reason, status, submitted_at) VALUES
            (1, 10, 1, '2026-08-03', '2026-08-03', 1, 'Tahunan', 'approved', '2026-08-01 09:00:00'),
            (2, 10, 3, '2026-08-04', '2026-08-04', 1, 'Menikah', 'approved', '2026-08-01 09:00:00'),
            (3, 10, 5, '2026-08-05', '2026-08-05', 1, 'Tanpa upah', 'approved', '2026-08-01 09:00:00'),
            (4, 10, 6, '2026-08-06', '2026-08-06', 1, 'Nonaktif', 'approved', '2026-08-01 09:00:00')");
        $this->pdo->exec("INSERT INTO hr_leave_days (request_id, leave_date, minutes) VALUES
            (1, '2026-08-03', 480),
            (2, '2026-08-04', 480),
            (3, '2026-08-05', 480),
            (4, '2026-08-06', 480)");
        $this->pdo->exec("INSERT INTO hr_permission_requests (employee_id, permission_date, kind, status, payroll_status) VALUES (10, '2026-08-07', 'unpaid', 'approved', 'valid')");
        // Even if attendance rows existed on paid leave dates, ValidatedAttendanceDaysProvider must exclude approved leave dates.
        $this->pdo->exec("INSERT INTO hr_attendances (id, employee_id, work_date, check_in_at, check_out_at, work_minutes, effective_work_minutes) VALUES
            (51, 10, '2026-08-03', '2026-08-03 08:00:00', '2026-08-03 17:00:00', 480, 480),
            (52, 10, '2026-08-04', '2026-08-04 08:00:00', '2026-08-04 17:00:00', 480, 480)");

        // Note: on 2026-08-03 and 2026-08-04 remove attendances first to test pure leave paid minutes.
        $this->pdo->exec('DELETE FROM hr_attendances');
        $paid = (new PaidMinutesResolver($this->db))->resolve(10, '2026-08-03', '2026-08-07');

        self::assertSame(960, $paid['paid_minutes']);
        self::assertSame(960, $paid['sources']['leave']);
        self::assertSame(480, $paid['days'][0]['leave_minutes']);
        self::assertSame(480, $paid['days'][1]['leave_minutes']);
        self::assertSame(0, $paid['days'][2]['leave_minutes']);
        self::assertSame(0, $paid['days'][3]['leave_minutes']);
        self::assertSame(0, $paid['days'][4]['permission_minutes']);

        // Re-insert attendance on leave dates to verify Hari hadir valid still excludes all approved leaves.
        $this->pdo->exec("INSERT INTO hr_attendances (id, employee_id, work_date, check_in_at, check_out_at, work_minutes, effective_work_minutes) VALUES
            (51, 10, '2026-08-03', '2026-08-03 08:00:00', '2026-08-03 17:00:00', 480, 480),
            (52, 10, '2026-08-04', '2026-08-04 08:00:00', '2026-08-04 17:00:00', 480, 480)");
        $days = (new ValidatedAttendanceDaysProvider($this->db))->resolve(
            new PayrollQuantitySourceContext(10, '2026-08-03', '2026-08-04', '2026-08-31')
        )->toArray();
        self::assertSame(0.0, $days['quantity']);
    }

    public function testAdminHrdCanCreateUpdateAndToggleLeaveTypesWithAuditAndRoleIsolation(): void
    {
        $adminService = $this->leaveService($this->gateFor(['hrd.leave.type.manage']));
        $unauthorizedService = $this->leaveService($this->gateFor(['hrd.leave.self']));

        // Create a new paid special leave type.
        $created = $adminService->saveLeaveType(1, [
            'code' => 'paternity',
            'name' => 'Cuti Istri Melahirkan',
            'category' => 'special',
            'default_days' => '2',
            'is_paid' => '1',
            'deducts_balance' => '0',
            'requires_attachment' => '1',
            'active' => '1',
        ]);
        self::assertGreaterThan(0, (int) $created['id']);
        self::assertSame('paternity', $created['code']);
        self::assertSame(1, (int) $created['is_paid']);
        self::assertSame(0, (int) $created['deducts_balance']);
        self::assertSame(1, (int) $created['requires_attachment']);

        // Duplicate code rejected.
        try {
            $adminService->saveLeaveType(1, [
                'code' => 'paternity',
                'name' => 'Duplikat',
                'category' => 'special',
                'default_days' => '1',
                'is_paid' => '1',
            ]);
            self::fail('Expected duplicate code validation failure.');
        } catch (HrValidationException $e) {
            self::assertStringContainsString('Kode', $e->getMessage());
        }

        // Update existing leave type.
        $updated = $adminService->saveLeaveType(1, [
            'id' => $created['id'],
            'code' => 'paternity',
            'name' => 'Cuti Ayah Melahirkan',
            'category' => 'special',
            'default_days' => '3',
            'is_paid' => '0',
            'deducts_balance' => '0',
            'requires_attachment' => '0',
            'active' => '1',
        ]);
        self::assertSame('Cuti Ayah Melahirkan', $updated['name']);
        self::assertSame(0, (int) $updated['is_paid']);
        self::assertSame(0, (int) $updated['requires_attachment']);

        // Toggle active off then on.
        $deactivated = $adminService->toggleLeaveType(1, (int) $created['id'], false);
        self::assertSame(0, (int) $deactivated['active']);
        $activated = $adminService->toggleLeaveType(1, (int) $created['id'], true);
        self::assertSame(1, (int) $activated['active']);

        // Verify audit trail.
        $events = $this->pdo->query('SELECT event_name FROM hr_audit_logs ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
        self::assertSame([
            'hr.leave_type.created',
            'hr.leave_type.updated',
            'hr.leave_type.deactivated',
            'hr.leave_type.activated',
        ], $events);

        // Unauthorized role denied on list, save, and toggle.
        foreach ([
            static fn () => $unauthorizedService->leaveTypes(2),
            static fn () => $unauthorizedService->saveLeaveType(2, ['code' => 'x', 'name' => 'X']),
            static fn () => $unauthorizedService->toggleLeaveType(2, (int) $created['id'], false),
        ] as $call) {
            try {
                $call();
                self::fail('Expected HrAuthorizationException.');
            } catch (HrAuthorizationException) {
                self::assertTrue(true);
            }
        }
    }

    public function testSpecialPaidLeaveWithoutBalanceDeductionCanBeSubmittedWithoutPolicyRow(): void
    {
        $service = $this->leaveService($this->gateFor(['hrd.leave.self']));
        $requestId = $service->submit(501, [
            'leave_type' => 'bereavement',
            'start_date' => '2026-08-10',
            'end_date' => '2026-08-11',
            'reason' => 'Duka keluarga inti',
        ]);

        self::assertGreaterThan(0, $requestId);
        $status = (string) $this->pdo->query("SELECT status FROM hr_leave_requests WHERE id={$requestId}")->fetchColumn();
        self::assertSame('in_progress', $status);
        $daysCount = (int) $this->pdo->query("SELECT COUNT(*) FROM hr_leave_days WHERE request_id={$requestId}")->fetchColumn();
        self::assertSame(2, $daysCount);
    }

    public function testReversibleMigrationDefinesPaidFlagSeedsAndPermission(): void
    {
        $path = dirname(__DIR__, 4) . '/db/migrations/20261206010000_hr_leave_types_paid_flag_and_seeds.php';
        self::assertFileExists($path);
        $content = (string) file_get_contents($path);
        self::assertStringContainsString('public function up(): void', $content);
        self::assertStringContainsString('public function down(): void', $content);
        self::assertStringContainsString('is_paid', $content);
        self::assertStringContainsString('Cuti Melahirkan', $content);
        self::assertStringContainsString('Cuti Menikah', $content);
        self::assertStringContainsString('Cuti Duka', $content);
        self::assertStringContainsString('hrd.leave.type.manage', $content);
    }

    private function leaveService(PermissionGate $gate): LeaveService
    {
        $transactions = new TransactionManager($this->db);
        $roleGate = new class implements \app\HRD\Contracts\RoleAuthorizationGate {
            public function allowsRole(int $actorId, string $roleCode): bool { return true; }
            public function roleCodesForActor(int $actorId): array { return ['super_admin']; }
            public function isSuperAdmin(int $actorId): bool { return true; }
        };
        $workflow = new WorkflowService(
            $this->db,
            new WorkflowRepository($this->db),
            $transactions,
            new \app\HRD\Modules\Workflow\Services\ApprovalDecisionSynchronizer([]),
            $roleGate
        );
        return new LeaveService($this->db, new LeaveRepository($this->db), $transactions, $workflow, null, $gate);
    }

    /** @param list<string> $allowed */
    private function gateFor(array $allowed): PermissionGate
    {
        return new class ($allowed) implements PermissionGate {
            /** @param list<string> $allowed */
            public function __construct(private readonly array $allowed) {}
            public function allows(int $actorId, string $permission): bool { return in_array($permission, $this->allowed, true); }
            public function assertAllowed(int $actorId, string $permission): void
            {
                if (!$this->allows($actorId, $permission)) {
                    throw new HrAuthorizationException('Akses ditolak.');
                }
            }
        };
    }
}

final class PaidLeaveSqliteConnection
{
    public function __construct(private readonly PDO $pdo) {}

    public function run(string $sql, mixed ...$params): array
    {
        $sql = preg_replace('/\s+FOR\s+UPDATE\b/i', '', $sql) ?? $sql;
        $sql = str_replace('CURRENT_DATE()', "date('now')", $sql);
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_OBJ);
    }

    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $statement = $this->pdo->prepare('INSERT INTO ' . $table . ' (' . implode(',', $columns) . ') VALUES (' . $placeholders . ')');
        $statement->execute(array_values($data));
        return (int) $this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, array $where): int
    {
        $set = implode(',', array_map(static fn (string $col): string => $col . '=?', array_keys($data)));
        $cond = implode(' AND ', array_map(static fn (string $col): string => $col . '=?', array_keys($where)));
        $statement = $this->pdo->prepare('UPDATE ' . $table . ' SET ' . $set . ' WHERE ' . $cond);
        $statement->execute(array_merge(array_values($data), array_values($where)));
        return $statement->rowCount();
    }

    public function delete(string $table, array $where): int
    {
        $cond = implode(' AND ', array_map(static fn (string $col): string => $col . '=?', array_keys($where)));
        $statement = $this->pdo->prepare('DELETE FROM ' . $table . ' WHERE ' . $cond);
        $statement->execute(array_values($where));
        return $statement->rowCount();
    }

    public function beginTransaction(): bool { return $this->pdo->beginTransaction(); }
    public function commit(): bool { return $this->pdo->commit(); }
    public function rollBack(): bool { return $this->pdo->rollBack(); }
    public function inTransaction(): bool { return $this->pdo->inTransaction(); }
    public function lastInsertId(): string { return $this->pdo->lastInsertId(); }
}
