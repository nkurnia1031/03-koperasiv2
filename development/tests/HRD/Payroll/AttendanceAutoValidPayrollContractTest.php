<?php

declare(strict_types=1);

namespace Tests\HRD\Payroll;

use app\HRD\Modules\Attendance\Repositories\AttendanceManagementRepository;
use app\HRD\Modules\Attendance\Services\AttendanceManagementService;
use app\HRD\Modules\Payroll\Services\PaidMinutesResolver;
use app\HRD\Modules\Payroll\Services\PayrollQuantitySourceContext;
use app\HRD\Modules\Payroll\Services\ValidatedAttendanceDaysProvider;
use app\HRD\Support\TransactionManager;
use PDO;
use PHPUnit\Framework\TestCase;

final class AttendanceAutoValidPayrollContractTest extends TestCase
{
    private object $db;
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec(<<<'SQL'
CREATE TABLE hr_employees (id INTEGER PRIMARY KEY AUTOINCREMENT, employee_number TEXT NOT NULL, deleted_at TEXT NULL);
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
    reason TEXT NULL, reviewed_by INTEGER NULL, reviewed_at TEXT NULL,
    created_at TEXT NULL, updated_at TEXT NULL
);
CREATE TABLE hr_attendance_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT, attendance_id INTEGER NOT NULL, action TEXT NOT NULL,
    actor_id INTEGER NOT NULL, recorded_at TEXT NOT NULL, payload TEXT NULL
);
CREATE TABLE hr_audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INTEGER NOT NULL, workspace TEXT NULL,
    event_name TEXT NOT NULL, aggregate_type TEXT NOT NULL, aggregate_id INTEGER NOT NULL,
    correlation_id TEXT NULL, before_payload TEXT NULL, after_payload TEXT NULL, reason TEXT NULL,
    ip_address TEXT NULL, user_agent TEXT NULL, request_id TEXT NULL, created_at TEXT NOT NULL
);
CREATE TABLE hr_permission_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, permission_date TEXT NOT NULL,
    kind TEXT NOT NULL, status TEXT NOT NULL, payroll_status TEXT NOT NULL
);
CREATE TABLE hr_leave_types (
    id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL, category TEXT NOT NULL,
    is_paid INTEGER NOT NULL DEFAULT 1, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL
);
CREATE TABLE hr_leave_requests (id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, leave_type_id INTEGER NOT NULL, status TEXT NOT NULL);
CREATE TABLE hr_leave_days (id INTEGER PRIMARY KEY AUTOINCREMENT, request_id INTEGER NOT NULL, leave_date TEXT NOT NULL, minutes INTEGER NOT NULL);
CREATE TABLE hr_business_trips (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, status TEXT NOT NULL,
    start_date TEXT NOT NULL, end_date TEXT NOT NULL
);
CREATE TABLE hr_holidays (
    id INTEGER PRIMARY KEY AUTOINCREMENT, holiday_date TEXT NOT NULL, day_type TEXT NOT NULL,
    paid_minutes INTEGER NULL, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL, location_id INTEGER NULL
);
SQL);
        $this->pdo->exec("INSERT INTO hr_employees (id, employee_number) VALUES (10, 'EMP-72')");
        $this->pdo->exec("INSERT INTO hr_work_schedules (id, start_time, end_time, break_minutes, active) VALUES (1, '08:00:00', '17:00:00', 60, 1)");
        $this->pdo->exec("INSERT INTO hr_employee_assignments (id, employee_id, schedule_id, location_id, effective_from, effective_until) VALUES (100, 10, 1, 1, '2026-01-01', NULL)");
        $this->pdo->exec("INSERT INTO hr_leave_types (id, code, category, is_paid, active) VALUES (1, 'annual', 'annual', 1, 1)");

        $this->db = new AttendanceAutoValidSqliteConnection($this->pdo);
    }

    public function testCheckoutAttendanceIsAutoValidForPaidMinutesAndAttendanceDaysWithoutReviewRow(): void
    {
        // Completed check-out with positive minutes and NO hr_attendance_reviews row.
        $this->pdo->exec("INSERT INTO hr_attendances (id, employee_id, work_date, check_in_at, check_out_at, work_minutes, effective_work_minutes) VALUES (1, 10, '2026-08-03', '2026-08-03 08:00:00', '2026-08-03 17:00:00', 480, 480)");
        // Hanging check-in WITHOUT check-out (0 minutes).
        $this->pdo->exec("INSERT INTO hr_attendances (id, employee_id, work_date, check_in_at, check_out_at, work_minutes, effective_work_minutes) VALUES (2, 10, '2026-08-04', '2026-08-04 08:00:00', NULL, 0, 0)");

        $days = (new ValidatedAttendanceDaysProvider($this->db))->resolve(
            new PayrollQuantitySourceContext(10, '2026-08-03', '2026-08-04', '2026-08-31')
        )->toArray();
        $paid = (new PaidMinutesResolver($this->db))->resolve(10, '2026-08-03', '2026-08-04');

        self::assertSame(1.0, $days['quantity']);
        self::assertSame([1], $days['source_ids']);
        self::assertSame(480, $paid['paid_minutes']);
        self::assertSame(480, $paid['sources']['attendance']);
        self::assertSame([1, 100], $paid['days'][0]['source_ids']);
        // Hanging check-in #2 (0 minutes) must NOT appear in PaidMinutesResolver day source_ids.
        self::assertSame(0, $paid['days'][1]['attendance_minutes']);
        self::assertSame([100], $paid['days'][1]['source_ids']);
    }

    public function testValidatorInvalidateExcludesAndRestoreReturnsAttendanceConsistentlyWithAudit(): void
    {
        $this->pdo->exec("INSERT INTO hr_attendances (id, employee_id, work_date, check_in_at, check_out_at, work_minutes, effective_work_minutes) VALUES (11, 10, '2026-08-03', '2026-08-03 08:00:00', '2026-08-03 17:00:00', 480, 480)");
        $gate = new class implements \app\HRD\Contracts\PermissionGate {
            public function allows(int $actorId, string $permission): bool { return true; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $management = new AttendanceManagementService(
            $this->db,
            new AttendanceManagementRepository($this->db),
            new TransactionManager($this->db),
            $gate
        );

        // Period cutoff is 2026-08-31, even when validator invalidates/restores after cutoff (during payroll review).
        $context = new PayrollQuantitySourceContext(10, '2026-08-03', '2026-08-03', '2026-08-31');

        // Before any review row exists, attendance #11 is auto-valid.
        $daysBefore = (new ValidatedAttendanceDaysProvider($this->db))->resolve($context)->toArray();
        self::assertSame(1.0, $daysBefore['quantity']);
        self::assertSame([11], $daysBefore['source_ids']);

        // Invalidate attendance #11 (actorId=99, attendanceId=11).
        $management->invalidate(99, 11, 'Check-out tidak sesuai bukti lapangan');

        $daysInvalid = (new ValidatedAttendanceDaysProvider($this->db))->resolve($context)->toArray();
        $paidInvalid = (new PaidMinutesResolver($this->db))->resolve(10, '2026-08-03', '2026-08-03');
        self::assertSame(0.0, $daysInvalid['quantity']);
        self::assertSame([], $daysInvalid['source_ids']);
        self::assertSame(0, $paidInvalid['paid_minutes']);
        self::assertSame([100], $paidInvalid['days'][0]['source_ids']);

        // Restore attendance #11 (actorId=99, attendanceId=11).
        $management->restore(99, 11, 'Bukti lapangan telah diverifikasi ulang');
        $daysRestored = (new ValidatedAttendanceDaysProvider($this->db))->resolve($context)->toArray();
        $paidRestored = (new PaidMinutesResolver($this->db))->resolve(10, '2026-08-03', '2026-08-03');
        self::assertSame(1.0, $daysRestored['quantity']);
        self::assertSame([11], $daysRestored['source_ids']);
        self::assertSame(480, $paidRestored['paid_minutes']);
        self::assertSame([11, 100], $paidRestored['days'][0]['source_ids']);

        // Audit trail captured both invalidate and restore.
        $events = $this->pdo->query("SELECT event_name FROM hr_audit_logs ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
        self::assertSame(['hr.attendance.invalidated', 'hr.attendance.validity_restored'], $events);
    }

    public function testBusinessTripLeaveAndHolidayRemainExcludedFromAttendanceDays(): void
    {
        // Four auto-valid check-out attendance rows: Mon normal, Tue trip, Wed leave, Thu holiday.
        $this->pdo->exec("INSERT INTO hr_attendances (id, employee_id, work_date, check_in_at, check_out_at, work_minutes, effective_work_minutes) VALUES
            (21, 10, '2026-08-03', '2026-08-03 08:00:00', '2026-08-03 17:00:00', 480, 480),
            (22, 10, '2026-08-04', '2026-08-04 08:00:00', '2026-08-04 17:00:00', 480, 480),
            (23, 10, '2026-08-05', '2026-08-05 08:00:00', '2026-08-05 17:00:00', 480, 480),
            (24, 10, '2026-08-06', '2026-08-06 08:00:00', '2026-08-06 17:00:00', 480, 480)");
        $this->pdo->exec("INSERT INTO hr_business_trips (employee_id, status, start_date, end_date) VALUES (10, 'approved', '2026-08-04', '2026-08-04')");
        $this->pdo->exec("INSERT INTO hr_leave_requests (id, employee_id, leave_type_id, status) VALUES (1, 10, 1, 'approved')");
        $this->pdo->exec("INSERT INTO hr_leave_days (request_id, leave_date, minutes) VALUES (1, '2026-08-05', 480)");
        $this->pdo->exec("INSERT INTO hr_holidays (holiday_date, day_type, paid_minutes, active, deleted_at, location_id) VALUES ('2026-08-06', 'national_holiday', 480, 1, NULL, NULL)");

        $days = (new ValidatedAttendanceDaysProvider($this->db))->resolve(
            new PayrollQuantitySourceContext(10, '2026-08-03', '2026-08-06', '2026-08-31')
        )->toArray();

        self::assertSame(1.0, $days['quantity']);
        self::assertSame([21], $days['source_ids']);
    }
}

final class AttendanceAutoValidSqliteConnection
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function run(string $sql, mixed ...$params): array
    {
        $sql = preg_replace('/\s+FOR\s+UPDATE\b/i', '', $sql) ?? $sql;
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

    public function beginTransaction(): bool { return $this->pdo->beginTransaction(); }
    public function commit(): bool { return $this->pdo->commit(); }
    public function rollBack(): bool { return $this->pdo->rollBack(); }
    public function inTransaction(): bool { return $this->pdo->inTransaction(); }
    public function lastInsertId(): string { return $this->pdo->lastInsertId(); }
}
