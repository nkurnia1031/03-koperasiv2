<?php

declare(strict_types=1);

namespace Tests\HRD\BusinessTrip;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\BusinessTrip\Contracts\TripReimbursementProofStorageInterface;
use app\HRD\Modules\BusinessTrip\Services\TripReimbursementPaymentService;
use app\HRD\Modules\Payroll\Services\PaidMinutesResolver;
use app\HRD\Modules\Payroll\Services\PayrollQuantitySourceContext;
use app\HRD\Modules\Payroll\Services\PayrollService;
use app\HRD\Modules\Payroll\Services\ValidatedAttendanceDaysProvider;
use app\HRD\Support\TransactionManager;
use PDO;
use PHPUnit\Framework\TestCase;

final class TripReimbursementSeparationAndPaymentTest extends TestCase
{
    private PDO $pdo;
    private object $db;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec(<<<'SQL'
CREATE TABLE anggota (idAnggota INTEGER PRIMARY KEY, nama TEXT NOT NULL, email TEXT NULL);
CREATE TABLE hr_employees (
    id INTEGER PRIMARY KEY AUTOINCREMENT, idAnggota INTEGER NOT NULL, employee_number TEXT NOT NULL,
    employment_status TEXT NOT NULL DEFAULT 'active', deleted_at TEXT NULL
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
CREATE TABLE hr_holidays (
    id INTEGER PRIMARY KEY AUTOINCREMENT, holiday_date TEXT NOT NULL, day_type TEXT NOT NULL,
    paid_minutes INTEGER NULL, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL, location_id INTEGER NULL
);
CREATE TABLE hr_business_trips (
    id INTEGER PRIMARY KEY AUTOINCREMENT, trip_number TEXT NOT NULL, trip_name TEXT NULL,
    employee_id INTEGER NOT NULL, purpose TEXT NOT NULL, destination TEXT NOT NULL,
    start_date TEXT NOT NULL, end_date TEXT NOT NULL, status TEXT NOT NULL,
    advance_amount REAL NOT NULL DEFAULT 0, claim_status TEXT NOT NULL DEFAULT 'not_ready'
);
CREATE TABLE hr_business_trip_settlements (
    id INTEGER PRIMARY KEY AUTOINCREMENT, trip_id INTEGER NOT NULL, status TEXT NOT NULL,
    total_expense REAL NOT NULL DEFAULT 0, advance_amount REAL NOT NULL DEFAULT 0,
    payable_to_employee REAL NOT NULL DEFAULT 0, refundable_by_employee REAL NOT NULL DEFAULT 0,
    verified_by INTEGER NULL, verified_at TEXT NULL, note TEXT NULL, version INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE hr_business_trip_reimbursement_payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT, trip_id INTEGER NOT NULL UNIQUE, settlement_id INTEGER NOT NULL UNIQUE,
    payment_status TEXT NOT NULL DEFAULT 'unpaid', paid_amount REAL NOT NULL DEFAULT 0,
    paid_date TEXT NULL, transaction_reference TEXT NULL, proof_storage_path TEXT NULL,
    proof_sha256 TEXT NULL, proof_mime_type TEXT NULL, proof_extension TEXT NULL,
    proof_file_size INTEGER NULL, note TEXT NULL, paid_by INTEGER NULL, paid_at TEXT NULL,
    created_at TEXT NOT NULL, updated_at TEXT NOT NULL
);
CREATE TABLE hr_business_trip_comments (
    id INTEGER PRIMARY KEY AUTOINCREMENT, trip_id INTEGER NOT NULL, settlement_id INTEGER NULL,
    expense_id INTEGER NULL, parent_comment_id INTEGER NULL, actor_id INTEGER NULL,
    actor_role TEXT NULL, stage TEXT NULL, comment_type TEXT NOT NULL DEFAULT 'review_note',
    body TEXT NOT NULL, correlation_id TEXT NULL, created_at TEXT NOT NULL
);
CREATE TABLE hr_audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INTEGER NOT NULL, event_name TEXT NOT NULL,
    aggregate_type TEXT NOT NULL, aggregate_id INTEGER NOT NULL, correlation_id TEXT NULL,
    before_payload TEXT NULL, after_payload TEXT NULL, created_at TEXT NOT NULL
);
SQL);

        $this->pdo->exec("INSERT INTO anggota (idAnggota, nama, email) VALUES (101, 'Karyawan Satu', 'emp1@example.invalid'), (102, 'Karyawan Dua', 'emp2@example.invalid'), (201, 'Bendahara', 'bendahara@example.invalid')");
        $this->pdo->exec("INSERT INTO hr_employees (id, idAnggota, employee_number) VALUES (10, 101, 'EMP-74A'), (20, 102, 'EMP-74B')");
        $this->pdo->exec("INSERT INTO hr_work_schedules (id, start_time, end_time, break_minutes, active) VALUES (1, '08:00:00', '17:00:00', 60, 1)");
        $this->pdo->exec("INSERT INTO hr_employee_assignments (id, employee_id, schedule_id, location_id, effective_from, effective_until) VALUES (100, 10, 1, 1, '2026-01-01', NULL)");
        $this->pdo->exec("INSERT INTO hr_business_trips (id, trip_number, trip_name, employee_id, purpose, destination, start_date, end_date, status, advance_amount, claim_status) VALUES
            (50, 'TRIP-74-VERIFIED', 'Kunjungan Klien', 10, 'Audit Lapangan', 'Surabaya', '2026-08-03', '2026-08-04', 'settled', 200000, 'verified'),
            (51, 'TRIP-74-SUBMITTED', 'Kunjungan Pending', 10, 'Survei', 'Malang', '2026-08-10', '2026-08-10', 'awaiting_settlement', 0, 'submitted')");
        $this->pdo->exec("INSERT INTO hr_business_trip_settlements (id, trip_id, status, total_expense, advance_amount, payable_to_employee, refundable_by_employee, verified_by, verified_at) VALUES
            (500, 50, 'verified', 650000, 200000, 450000, 0, 201, '2026-08-06 10:00:00'),
            (501, 51, 'submitted', 150000, 0, 150000, 0, NULL, NULL)");

        $this->db = new TripReimbursementSqliteConnection($this->pdo);
    }

    public function testPayrollServiceDoesNotIncludeVerifiedBusinessTripClaimsInNewCalculations(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 4) . '/app/HRD/Modules/Payroll/Services/PayrollService.php');
        self::assertStringNotContainsString('PayrollClaimService', $source);
        self::assertStringNotContainsString('tripClaimsForPeriod', $source);
        self::assertStringNotContainsString("'trip_verified'", $source);

        // Approved business trip days STILL contribute to Menit dibayar and remain excluded from Hari hadir valid.
        $paid = (new PaidMinutesResolver($this->db))->resolve(10, '2026-08-03', '2026-08-04');
        self::assertSame(960, $paid['paid_minutes']);
        self::assertSame(960, $paid['sources']['business_trip']);

        $this->pdo->exec("INSERT INTO hr_attendances (id, employee_id, work_date, check_in_at, check_out_at, work_minutes, effective_work_minutes) VALUES (1, 10, '2026-08-03', '2026-08-03 08:00:00', '2026-08-03 17:00:00', 480, 480)");
        $days = (new ValidatedAttendanceDaysProvider($this->db))->resolve(
            new PayrollQuantitySourceContext(10, '2026-08-03', '2026-08-04', '2026-08-31')
        )->toArray();
        self::assertSame(0.0, $days['quantity']);
    }

    public function testAdminAndBendaharaCanRecordManualReimbursementPaymentWithAuditAndProof(): void
    {
        $storage = $this->fakeProofStorage();
        $bendahara = $this->service($this->gateFor(['hrd.trip.reimbursement.pay', 'hrd.trip.reimbursement.view']), $storage);

        // Before payout: status is unpaid in management list.
        $before = $bendahara->summaryForTrip(201, 50, true);
        self::assertSame('unpaid', $before['payment_status']);
        self::assertEqualsWithDelta(450000.0, (float) $before['payable_to_employee'], 0.01);

        // Non-verified settlement rejected.
        try {
            $bendahara->recordPayment(201, 51, [
                'paid_amount' => '150000',
                'paid_date' => '2026-08-12',
                'transaction_reference' => 'TRF-UNVERIFIED',
            ], ['tmp_name' => 'ok', 'size' => 12, 'error' => UPLOAD_ERR_OK]);
            self::fail('Expected HrConflictException for non-verified settlement.');
        } catch (HrConflictException) {
            self::assertTrue(true);
        }

        // Amount mismatch rejected.
        try {
            $bendahara->recordPayment(201, 50, [
                'paid_amount' => '400000',
                'paid_date' => '2026-08-07',
                'transaction_reference' => 'TRF-WRONG-AMT',
            ], ['tmp_name' => 'ok', 'size' => 12, 'error' => UPLOAD_ERR_OK]);
            self::fail('Expected HrValidationException for mismatched paid_amount.');
        } catch (HrValidationException) {
            self::assertTrue(true);
        }

        // Valid payout recorded.
        $paid = $bendahara->recordPayment(201, 50, [
            'paid_amount' => '450000',
            'paid_date' => '2026-08-07',
            'transaction_reference' => 'TRF-DINAS-001',
            'note' => 'Transfer BCA settlement TRIP-74-VERIFIED',
        ], ['tmp_name' => 'ok', 'size' => 12, 'error' => UPLOAD_ERR_OK]);

        self::assertSame('paid', $paid['payment_status']);
        self::assertEqualsWithDelta(450000.0, (float) $paid['paid_amount'], 0.01);
        self::assertSame('2026-08-07', $paid['paid_date']);
        self::assertSame('TRF-DINAS-001', $paid['transaction_reference']);
        self::assertSame(201, (int) $paid['paid_by']);
        self::assertTrue((bool) $paid['has_proof']);
        self::assertArrayNotHasKey('proof_storage_path', $paid);

        // Duplicate payout prevented.
        try {
            $bendahara->recordPayment(201, 50, [
                'paid_amount' => '450000',
                'paid_date' => '2026-08-07',
                'transaction_reference' => 'TRF-DUP',
            ], ['tmp_name' => 'ok', 'size' => 12, 'error' => UPLOAD_ERR_OK]);
            self::fail('Expected HrConflictException on duplicate payout.');
        } catch (HrConflictException) {
            self::assertTrue(true);
        }

        // Audit trail captured.
        $events = $this->pdo->query('SELECT event_name FROM hr_audit_logs ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
        self::assertSame(['hr.business_trip.reimbursement_paid'], $events);

        // Pimpinan/Auditor (read-only) can view status & read proof, but cannot record payment.
        $auditor = $this->service($this->gateFor(['hrd.trip.reimbursement.view']), $storage);
        $list = $auditor->listForManagement(301);
        self::assertCount(1, $list);
        self::assertSame('paid', $list[0]['payment_status']);
        $proof = $auditor->readProof(301, 50);
        self::assertSame('application/pdf', $proof['mime_type']);
        self::assertSame('%PDF-1.4-test', $proof['content']);

        try {
            $auditor->recordPayment(301, 50, [
                'paid_amount' => '450000',
                'paid_date' => '2026-08-07',
                'transaction_reference' => 'TRF-DENIED',
            ], ['tmp_name' => 'ok', 'size' => 12, 'error' => UPLOAD_ERR_OK]);
            self::fail('Expected HrAuthorizationException for read-only role.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }

        // Employee owner can see ONLY own payment status; other employee is denied.
        $employeeOwner = $this->service($this->gateFor(['hrd.trip.self']), $storage);
        $ownSummary = $employeeOwner->summaryForTrip(101, 50, false);
        self::assertSame('paid', $ownSummary['payment_status']);
        self::assertSame('TRF-DINAS-001', $ownSummary['transaction_reference']);

        try {
            $employeeOwner->summaryForTrip(102, 50, false);
            self::fail('Expected HrValidationException when another employee accesses trip 50.');
        } catch (HrValidationException) {
            self::assertTrue(true);
        }

        try {
            $employeeOwner->readProof(101, 50);
            self::fail('Expected HrAuthorizationException for employee calling management proof endpoint.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }
    }

    public function testReversibleMigrationDefinesReimbursementPaymentTableAndPermissions(): void
    {
        $path = dirname(__DIR__, 4) . '/db/migrations/20261206020000_hr_business_trip_reimbursement_payments.php';
        self::assertFileExists($path);
        $content = (string) file_get_contents($path);
        self::assertStringContainsString('public function up(): void', $content);
        self::assertStringContainsString('public function down(): void', $content);
        self::assertStringContainsString('hr_business_trip_reimbursement_payments', $content);
        self::assertStringContainsString('hrd.trip.reimbursement.pay', $content);
        self::assertStringContainsString('hrd.trip.reimbursement.view', $content);
    }

    private function service(PermissionGate $gate, TripReimbursementProofStorageInterface $storage): TripReimbursementPaymentService
    {
        return new TripReimbursementPaymentService(
            $this->db,
            new TransactionManager($this->db),
            $gate,
            $storage
        );
    }

    private function fakeProofStorage(): TripReimbursementProofStorageInterface
    {
        return new class implements TripReimbursementProofStorageInterface {
            /** @var array<string, string> */
            public array $files = [];

            public function inspect(array $upload): array
            {
                if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    throw new HrValidationException('Bukti pembayaran wajib diunggah.');
                }
                return [
                    'tmp_name' => (string) ($upload['tmp_name'] ?? 'ok'),
                    'sha256' => hash('sha256', '%PDF-1.4-test'),
                    'mime_type' => 'application/pdf',
                    'extension' => 'pdf',
                    'file_size' => 13,
                ];
            }

            public function store(array $inspection): array
            {
                $path = '2026/08/' . bin2hex(random_bytes(8)) . '.pdf';
                $this->files[$path] = '%PDF-1.4-test';
                return [
                    'storage_path' => $path,
                    'sha256' => $inspection['sha256'],
                    'mime_type' => $inspection['mime_type'],
                    'extension' => $inspection['extension'],
                    'file_size' => $inspection['file_size'],
                ];
            }

            public function read(array $proof): array
            {
                $path = (string) ($proof['storage_path'] ?? '');
                if (!isset($this->files[$path])) {
                    throw new HrValidationException('Bukti tidak ditemukan.');
                }
                return [
                    'content' => $this->files[$path],
                    'mime_type' => (string) ($proof['proof_mime_type'] ?? 'application/pdf'),
                    'extension' => (string) ($proof['proof_extension'] ?? 'pdf'),
                ];
            }

            public function delete(string $storagePath): void
            {
                unset($this->files[$storagePath]);
            }
        };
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

final class TripReimbursementSqliteConnection
{
    public function __construct(private readonly PDO $pdo) {}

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
