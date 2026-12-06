<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
require_once $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'PayrollUatFixtureFile.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Payroll56FixtureFailureSummary.php';

$failurePhase = 'parse_arguments';
try {
    $operation = hris75Operation($argv);
    $failurePhase = 'validate_environment';
    $target = (string) (getenv('PAYROLL_UAT_TARGET_SCHEMA') ?: '');
    $runId = (string) (getenv('GITHUB_RUN_ID') ?: '');
    $runAttempt = (string) (getenv('GITHUB_RUN_ATTEMPT') ?: '');
    $expectedTarget = 'kjppt_28b_uat_ci_' . $runId . '_' . $runAttempt;
    $host = (string) (getenv('DB_HOST') ?: '');
    $port = (int) (getenv('DB_PORT') ?: 0);
    $database = (string) (getenv('DB_NAME') ?: '');
    $username = (string) (getenv('DB_USER') ?: '');

    if (getenv('GITHUB_ACTIONS') !== 'true'
        || getenv('PAYROLL_UAT_CI') !== '1'
        || getenv('HRIS_E2E_75') !== '1'
        || getenv('DB_DRIVER') !== 'mysql'
        || getenv('APP_ENV') !== 'development'
        || getenv('ENV') !== 'development'
        || getenv('PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA') !== 'KJPPT_28B_DISPOSABLE_ONLY'
        || preg_match('/^\d{1,16}$/D', $runId) !== 1
        || preg_match('/^\d{1,3}$/D', $runAttempt) !== 1
        || $target !== $expectedTarget
        || $database !== $target
        || !preg_match('/^kjppt_28b_uat_ci_\d{1,16}_\d{1,3}$/D', $target)
        || !in_array($host, ['127.0.0.1', 'localhost'], true)
        || $port < 1
        || $username === '') {
        throw new RuntimeException('HRIS #75 unified E2E fixture requires its guarded disposable Actions schema.');
    }

    $failurePhase = 'connect_disposable_schema';
    $connection = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $target . ';charset=utf8mb4',
        $username,
        (string) (getenv('DB_PASS') ?: ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    if ((string) $connection->query('SELECT DATABASE()')->fetchColumn() !== $target) {
        throw new RuntimeException('Connected HRIS E2E database does not match the disposable Actions target.');
    }

    $failurePhase = 'read_synthetic_fixture';
    $fixture = readPayrollUatFixtureFile($root);
    $periodId = hris75PositiveId($fixture, 'period_id');
    $employeeId = hris75PositiveId($fixture, 'employee_id');

    if ($operation === 'prepare') {
        $values = prepareHris75Fixture($connection, $periodId, $employeeId, $failurePhase);
        $failurePhase = 'write_synthetic_fixture';
        mergePayrollUatFixtureFile($values, $root);
    } else {
        $failurePhase = 'verify_unified_journey';
        verifyHris75Fixture($connection, $fixture, $periodId, $employeeId);
    }

    fwrite(STDOUT, "HRIS #75 unified synthetic fixture operation completed on the disposable Actions schema.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'HRIS #75 fixture operation stopped safely: '
        . Payroll56FixtureFailureSummary::fromThrowable($exception, $failurePhase)
        . ". The Actions runner will discard this disposable schema.\n");
    exit(1);
}

/** @param list<string> $arguments @return 'prepare'|'verify' */
function hris75Operation(array $arguments): string
{
    if (count($arguments) !== 2 || !str_starts_with($arguments[1], '--operation=')) {
        throw new InvalidArgumentException('Invalid HRIS #75 fixture operation.');
    }
    $operation = substr($arguments[1], strlen('--operation='));
    if (!in_array($operation, ['prepare', 'verify'], true)) {
        throw new InvalidArgumentException('Unsupported HRIS #75 fixture operation.');
    }
    return $operation;
}

/** @param array<string,scalar|null> $fixture */
function hris75PositiveId(array $fixture, string $name): int
{
    $id = filter_var($fixture[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!is_int($id)) {
        throw new RuntimeException('Missing synthetic fixture ID: ' . $name);
    }
    return $id;
}

/** @return array<string,scalar|null> */
function prepareHris75Fixture(PDO $connection, int $periodId, int $employeeId, string &$failurePhase): array
{
    $failurePhase = 'validate_identities';
    $pimpinanLogin = (string) (getenv('PAYROLL_UAT_PIMPINAN_LOGIN') ?: '');
    $pimpinanPassword = (string) (getenv('PAYROLL_UAT_PIMPINAN_PASSWORD') ?: '');
    $auditorLogin = (string) (getenv('PAYROLL_UAT_AUDITOR_LOGIN') ?: '');
    $auditorPassword = (string) (getenv('PAYROLL_UAT_AUDITOR_PASSWORD') ?: '');
    if ($pimpinanLogin !== 'UAT-PIMPINAN' || strlen($pimpinanPassword) < 32
        || $auditorLogin !== 'UAT-AUDITOR' || strlen($auditorPassword) < 32) {
        throw new RuntimeException('Ephemeral Pimpinan/Auditor identities are unavailable.');
    }

    $failurePhase = 'validate_period_and_employee';
    $period = hris75OneRow($connection, 'SELECT id,start_date,end_date,attendance_cutoff,status,policy_id FROM hr_payroll_periods WHERE id=? LIMIT 1', [$periodId]);
    $employee = hris75OneRow($connection, "SELECT id,idAnggota FROM hr_employees WHERE id=? AND employment_status='active' AND deleted_at IS NULL LIMIT 1", [$employeeId]);
    $admin = hris75OneRow($connection, "SELECT idAnggota FROM anggota WHERE nomorPekerja='UAT-ADMIN' LIMIT 1", []);
    $bendahara = hris75OneRow($connection, "SELECT idAnggota FROM anggota WHERE nomorPekerja='UAT-BENDAHARA' LIMIT 1", []);
    if ($period === null || (string) $period['status'] !== 'draft' || $employee === null || $admin === null || $bendahara === null) {
        throw new RuntimeException('Required synthetic baseline entities are missing.');
    }

    $existingAttendance = hris75OneRow(
        $connection,
        'SELECT id,work_date FROM hr_attendances WHERE employee_id=? AND work_date BETWEEN ? AND ? ORDER BY work_date,id LIMIT 1',
        [$employeeId, (string) $period['start_date'], (string) $period['end_date']]
    );
    $previousStart = (new DateTimeImmutable((string) $period['start_date']))->modify('first day of previous month')->format('Y-m-d');
    $previousEnd = (new DateTimeImmutable((string) $period['start_date']))->modify('last day of previous month')->format('Y-m-d');
    $overtime = hris75OneRow(
        $connection,
        "SELECT o.id FROM hr_overtime_requests o JOIN hr_overtime_calculations c ON c.overtime_id=o.id WHERE o.employee_id=? AND o.status='approved' AND o.work_date BETWEEN ? AND ? ORDER BY o.work_date,o.id LIMIT 1",
        [$employeeId, $previousStart, $previousEnd]
    );
    if ($existingAttendance === null || $overtime === null) {
        throw new RuntimeException('Baseline attendance or previous-month overtime is missing.');
    }

    $weekdays = hris75NextWeekdays(
        (string) $period['start_date'],
        (string) $period['attendance_cutoff'],
        8,
        [(string) $existingAttendance['work_date']]
    );
    [$autoValidDate, $invalidateRestoreDate, $hangingDate, $annualLeaveDate, $specialLeaveDate, $sickDate, $unpaidDate, $tripDate] = $weekdays;

    $connection->beginTransaction();
    try {
        $failurePhase = 'ensure_roles_workflows_permissions';
        hris75EnsurePayrollWorkflow($connection);
        hris75EnsurePermissions($connection);

        $failurePhase = 'insert_pimpinan_and_auditor';
        $pimpinanId = hris75CreateRoleAccount($connection, $pimpinanLogin, 'UAT #75 Pimpinan', $pimpinanPassword, 'ketua', (int) $admin['idAnggota']);
        $auditorId = hris75CreateRoleAccount($connection, $auditorLogin, 'UAT #75 Auditor', $auditorPassword, 'auditor', (int) $admin['idAnggota']);

        $failurePhase = 'ensure_schedule_and_assignment';
        $connection->prepare(
            "INSERT IGNORE INTO hr_work_schedules (code,name,start_time,end_time,break_minutes,tolerance_minutes,crosses_midnight,active)
             VALUES ('E2E75-STD','Jadwal Kerja Standar E2E','08:00:00','17:00:00',60,10,0,1)"
        )->execute();
        $schedule = hris75OneRow($connection, "SELECT id FROM hr_work_schedules WHERE code='E2E75-STD' LIMIT 1", []);
        if ($schedule === null) {
            throw new RuntimeException('Could not resolve synthetic work schedule.');
        }
        $assignment = hris75OneRow($connection, 'SELECT id FROM hr_employee_assignments WHERE employee_id=? LIMIT 1', [$employeeId]);
        if ($assignment === null) {
            $connection->prepare(
                "INSERT INTO hr_employee_assignments (employee_id,schedule_id,effective_from,effective_until,employment_type,status)
                 VALUES (?,?,'2026-01-01',NULL,'permanent','active')"
            )->execute([$employeeId, (int) $schedule['id']]);
        }
        $connection->prepare(
            "UPDATE hr_employees
             SET bank_name=COALESCE(NULLIF(bank_name,''),'Bank Sintetis CI'),
                 bank_account_number=COALESCE(NULLIF(bank_account_number,''),'990000750001'),
                 bank_account_holder=COALESCE(NULLIF(bank_account_holder,''),'UAT Employee Sintetis')
             WHERE id=?"
        )->execute([$employeeId]);

        $failurePhase = 'seed_attendance_sources';
        // Remove baseline review row on existing attendance and add auto-valid check-out + invalidate/restore + hanging check-in.
        $connection->prepare('DELETE FROM hr_attendance_reviews WHERE attendance_id=?')->execute([(int) $existingAttendance['id']]);
        $insertAttendance = $connection->prepare(
            "INSERT INTO hr_attendances (employee_id,work_date,check_in_at,check_out_at,work_minutes,effective_work_minutes,status)
             VALUES (?,?,?,?,?,?,?)"
        );
        // Auto-valid completed check-out with NO hr_attendance_reviews row.
        $insertAttendance->execute([$employeeId, $autoValidDate, $autoValidDate . ' 08:00:00', $autoValidDate . ' 17:00:00', 480, 480, 'present']);
        $autoValidAttendanceId = (int) $connection->lastInsertId();
        // Second completed check-out for invalidate -> restore round-trip.
        $insertAttendance->execute([$employeeId, $invalidateRestoreDate, $invalidateRestoreDate . ' 08:00:00', $invalidateRestoreDate . ' 17:00:00', 480, 480, 'present']);
        $invalidateAttendanceId = (int) $connection->lastInsertId();
        // Hanging check-in WITHOUT check-out (0 minutes) -> eligible for #50 evidenced work-time correction.
        $insertAttendance->execute([$employeeId, $hangingDate, $hangingDate . ' 08:00:00', null, 0, 0, 'present']);
        $hangingAttendanceId = (int) $connection->lastInsertId();

        $insertLog = $connection->prepare(
            "INSERT INTO hr_attendance_logs (attendance_id,event,server_at,device_at,latitude,longitude,accuracy_meter,source,actor_id)
             VALUES (?,?,?,?,?,?,?,'web_self',?)"
        );
        $empAccountId = (int) $employee['idAnggota'];
        $insertLog->execute([$autoValidAttendanceId, 'check_in', $autoValidDate . ' 08:00:00', $autoValidDate . ' 08:00:00', -6.2000000, 106.8166667, 12.50, $empAccountId]);
        $insertLog->execute([$autoValidAttendanceId, 'check_out', $autoValidDate . ' 17:00:00', $autoValidDate . ' 17:00:00', -6.2000000, 106.8166667, 12.50, $empAccountId]);
        $insertLog->execute([$invalidateAttendanceId, 'check_in', $invalidateRestoreDate . ' 08:00:00', $invalidateRestoreDate . ' 08:00:00', -6.2000000, 106.8166667, 12.50, $empAccountId]);
        $insertLog->execute([$invalidateAttendanceId, 'check_out', $invalidateRestoreDate . ' 17:00:00', $invalidateRestoreDate . ' 17:00:00', -6.2000000, 106.8166667, 12.50, $empAccountId]);
        $insertLog->execute([$hangingAttendanceId, 'check_in', $hangingDate . ' 08:00:00', $hangingDate . ' 08:00:00', -6.2000000, 106.8166667, 12.50, $empAccountId]);

        $failurePhase = 'seed_leave_and_permission_sources';
        $annualType = hris75EnsureLeaveType($connection, 'annual', 'Cuti Tahunan', 'annual', 12.0, 0, 1, 1);
        $marriageType = hris75EnsureLeaveType($connection, 'marriage', 'Cuti Menikah', 'special', 3.0, 1, 0, 1);

        $insertLeave = $connection->prepare(
            'INSERT INTO hr_leave_requests (employee_id,leave_type_id,start_date,end_date,requested_days,reason,status,submitted_at) VALUES (?,?,?,?,?,?,?,?)'
        );
        $insertLeaveDay = $connection->prepare('INSERT INTO hr_leave_days (request_id,leave_date,portion,minutes) VALUES (?,?,?,?)');

        $insertLeave->execute([$employeeId, (int) $annualType['id'], $annualLeaveDate, $annualLeaveDate, '1.00', 'Cuti tahunan sintetis E2E #75', 'approved', $annualLeaveDate . ' 01:00:00']);
        $annualLeaveRequestId = (int) $connection->lastInsertId();
        $insertLeaveDay->execute([$annualLeaveRequestId, $annualLeaveDate, 'full', 480]);

        $insertLeave->execute([$employeeId, (int) $marriageType['id'], $specialLeaveDate, $specialLeaveDate, '1.00', 'Cuti menikah khusus berbayar sintetis E2E #75', 'approved', $specialLeaveDate . ' 01:00:00']);
        $specialLeaveRequestId = (int) $connection->lastInsertId();
        $insertLeaveDay->execute([$specialLeaveRequestId, $specialLeaveDate, 'full', 480]);

        $insertPerm = $connection->prepare(
            'INSERT INTO hr_permission_requests (employee_id,kind,permission_date,reason,status,submitted_at,payroll_status) VALUES (?,?,?,?,?,?,?)'
        );
        $insertPerm->execute([$employeeId, 'sick', $sickDate, 'Izin sakit valid sintetis E2E #75', 'approved', $sickDate . ' 01:00:00', 'valid']);
        $sickPermissionId = (int) $connection->lastInsertId();
        $insertPerm->execute([$employeeId, 'unpaid', $unpaidDate, 'Izin tanpa upah sintetis E2E #75', 'approved', $unpaidDate . ' 01:00:00', 'valid']);
        $unpaidPermissionId = (int) $connection->lastInsertId();

        $failurePhase = 'seed_business_trip_and_verified_settlement';
        $connection->prepare(
            "INSERT INTO hr_business_trips (trip_number,trip_name,employee_id,purpose,trip_type,route_type,start_date,end_date,origin,destination,transport_mode,status,advance_amount,approved_at,completed_at,claim_status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([
            'TRIP-E2E75-001', 'Kunjungan Klien E2E #75', $employeeId, 'Audit lapangan sintetis #75',
            'domestic', 'single', $tripDate, $tripDate, 'KJPPT', 'Surabaya', 'Darat',
            'settled', 200000.00, $tripDate . ' 07:00:00', $tripDate . ' 18:00:00', 'verified',
        ]);
        $tripId = (int) $connection->lastInsertId();
        $connection->prepare(
            "INSERT INTO hr_business_trip_settlements (trip_id,submitted_at,verified_by,verified_at,total_expense,advance_amount,payable_to_employee,refundable_by_employee,status,note)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        )->execute([
            $tripId, $tripDate . ' 19:00:00', (int) $bendahara['idAnggota'], $tripDate . ' 20:00:00',
            650000.00, 200000.00, 450000.00, 0.00, 'verified', 'Settlement terverifikasi E2E #75',
        ]);
        $settlementId = (int) $connection->lastInsertId();

        $failurePhase = 'seed_december_normal_rate_period';
        $connection->prepare(
            "INSERT INTO hr_payroll_periods (code,start_date,end_date,attendance_cutoff,payment_date,status,policy_id,version,created_at)
             VALUES ('PR-2026-12-E2E75','2026-12-01','2026-12-31','2026-12-31','2027-01-05','draft',?,1,CURRENT_TIMESTAMP)"
        )->execute([(int) $period['policy_id']]);
        $decemberPeriodId = (int) $connection->lastInsertId();
        $insertAttendance->execute([$employeeId, '2026-12-01', '2026-12-01 08:00:00', '2026-12-01 17:00:00', 480, 480, 'present']);
        $decemberAttendanceId = (int) $connection->lastInsertId();
        $insertLog->execute([$decemberAttendanceId, 'check_in', '2026-12-01 08:00:00', '2026-12-01 08:00:00', -6.2000000, 106.8166667, 12.50, $empAccountId]);
        $insertLog->execute([$decemberAttendanceId, 'check_out', '2026-12-01 17:00:00', '2026-12-01 17:00:00', -6.2000000, 106.8166667, 12.50, $empAccountId]);
        $connection->prepare(
            "INSERT INTO hr_overtime_requests (request_number,employee_id,work_date,planned_start,planned_end,actual_minutes,reason,status,submitted_at,approved_at)
             VALUES ('E2E75-OT-20261110',?,'2026-11-10','2026-11-10 17:00:00','2026-11-10 18:00:00',60,'Lembur sintetis November untuk periode Desember E2E #75','approved','2026-11-10 16:00:00','2026-11-10 19:00:00')"
        )->execute([$employeeId]);
        $novOvertimeId = (int) $connection->lastInsertId();
        $connection->prepare(
            "INSERT INTO hr_overtime_calculations (overtime_id,rule_snapshot,eligible_minutes,calculated_at,calculation_version)
             VALUES (?,?,60,'2026-11-10 19:00:00','uat-e2e75-v1')"
        )->execute([$novOvertimeId, json_encode(['fixture' => 'synthetic', 'version' => 'uat-e2e75-v1'], JSON_THROW_ON_ERROR)]);

        $failurePhase = 'verify_fail_closed_policy_and_activate_synthetic_gate';
        hris75AssertPolicyFailClosed($connection, (int) $period['policy_id']);
        hris75ActivateSyntheticReleaseGate($connection, (int) $admin['idAnggota']);

        $connection->commit();

        return [
            'HRIS75_EXISTING_ATTENDANCE_ID' => (int) $existingAttendance['id'],
            'HRIS75_EXISTING_ATTENDANCE_DATE' => (string) $existingAttendance['work_date'],
            'HRIS75_AUTO_VALID_ATTENDANCE_ID' => $autoValidAttendanceId,
            'HRIS75_AUTO_VALID_DATE' => $autoValidDate,
            'HRIS75_INVALIDATE_ATTENDANCE_ID' => $invalidateAttendanceId,
            'HRIS75_INVALIDATE_DATE' => $invalidateRestoreDate,
            'HRIS75_HANGING_ATTENDANCE_ID' => $hangingAttendanceId,
            'HRIS75_HANGING_DATE' => $hangingDate,
            'HRIS75_ANNUAL_LEAVE_REQUEST_ID' => $annualLeaveRequestId,
            'HRIS75_ANNUAL_LEAVE_DATE' => $annualLeaveDate,
            'HRIS75_SPECIAL_LEAVE_REQUEST_ID' => $specialLeaveRequestId,
            'HRIS75_SPECIAL_LEAVE_DATE' => $specialLeaveDate,
            'HRIS75_SICK_PERMISSION_ID' => $sickPermissionId,
            'HRIS75_SICK_PERMISSION_DATE' => $sickDate,
            'HRIS75_UNPAID_PERMISSION_ID' => $unpaidPermissionId,
            'HRIS75_UNPAID_PERMISSION_DATE' => $unpaidDate,
            'HRIS75_OVERTIME_ID' => (int) $overtime['id'],
            'HRIS75_TRIP_ID' => $tripId,
            'HRIS75_SETTLEMENT_ID' => $settlementId,
            'HRIS75_TRIP_DATE' => $tripDate,
            'HRIS75_DECEMBER_PERIOD_ID' => $decemberPeriodId,
            'HRIS75_PIMPINAN_ACCOUNT_ID' => $pimpinanId,
            'HRIS75_AUDITOR_ACCOUNT_ID' => $auditorId,
        ];
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

/** @param array<string,scalar|null> $fixture */
function verifyHris75Fixture(PDO $connection, array $fixture, int $periodId, int $employeeId): void
{
    $tripId = hris75PositiveId($fixture, 'HRIS75_TRIP_ID');
    $decemberPeriodId = hris75PositiveId($fixture, 'HRIS75_DECEMBER_PERIOD_ID');
    $invalidateAttendanceId = hris75PositiveId($fixture, 'HRIS75_INVALIDATE_ATTENDANCE_ID');

    // 1. Attendance invalidate + restore audit persisted.
    $attEvents = $connection->prepare(
        "SELECT event_name FROM hr_audit_logs WHERE aggregate_type='attendance' AND aggregate_id=? AND event_name IN ('hr.attendance.invalidated','hr.attendance.validity_restored') ORDER BY id"
    );
    $attEvents->execute([$invalidateAttendanceId]);
    $attEventList = $attEvents->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('hr.attendance.invalidated', $attEventList, true) || !in_array('hr.attendance.validity_restored', $attEventList, true)) {
        throw new RuntimeException('Attendance invalidate/restore audit events are missing.');
    }

    // 2. Paid leave type CRUD persisted with audit.
    $customType = hris75OneRow($connection, "SELECT id,is_paid,active FROM hr_leave_types WHERE code='paternity_e2e' LIMIT 1", []);
    if ($customType === null || (int) $customType['is_paid'] !== 1 || (int) $customType['active'] !== 1) {
        throw new RuntimeException('Custom paid leave type CRUD did not persist.');
    }
    $leaveTypeAuditCount = (int) $connection->query("SELECT COUNT(*) FROM hr_audit_logs WHERE aggregate_type='leave_type' AND aggregate_id=" . (int) $customType['id'])->fetchColumn();
    if ($leaveTypeAuditCount < 3) {
        throw new RuntimeException('Leave type CRUD audit trail is incomplete.');
    }

    // 3. BusinessTrip manual reimbursement payout persisted with protected proof + audit.
    $reimb = hris75OneRow($connection, 'SELECT payment_status,paid_amount,transaction_reference,proof_sha256 FROM hr_business_trip_reimbursement_payments WHERE trip_id=? LIMIT 1', [$tripId]);
    if ($reimb === null || (string) $reimb['payment_status'] !== 'paid'
        || abs((float) $reimb['paid_amount'] - 450000.0) > 0.01
        || strlen((string) ($reimb['proof_sha256'] ?? '')) !== 64) {
        throw new RuntimeException('Business trip manual reimbursement payment did not persist cleanly.');
    }
    $reimbAudit = (int) $connection->query("SELECT COUNT(*) FROM hr_audit_logs WHERE event_name='hr.business_trip.reimbursement_paid' AND aggregate_id=" . $tripId)->fetchColumn();
    if ($reimbAudit < 1) {
        throw new RuntimeException('Business trip reimbursement payment audit is missing.');
    }

    // 4. ZERO trip_verified items in new payroll details or input snapshots!
    $tripPayrollDetails = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_details WHERE source_type='trip_verified'")->fetchColumn();
    $tripRunDetails = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_calculation_run_details WHERE source_type='trip_verified'")->fetchColumn();
    $tripSnapshots = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_input_snapshots WHERE source='trip_verified'")->fetchColumn();
    if ($tripPayrollDetails !== 0 || $tripRunDetails !== 0 || $tripSnapshots !== 0) {
        throw new RuntimeException('Verified business trip claims unexpectedly leaked into new payroll records.');
    }

    // 5. Work-time correction (#50) accepted & persisted without mutating raw hanging attendance (still 0 min).
    $hangingMinutes = (int) $connection->query('SELECT effective_work_minutes FROM hr_attendances WHERE id=' . hris75PositiveId($fixture, 'HRIS75_HANGING_ATTENDANCE_ID'))->fetchColumn();
    if ($hangingMinutes !== 0) {
        throw new RuntimeException('Raw hanging attendance minutes were unexpectedly mutated.');
    }
    $acceptedCorrections = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_adjustments WHERE period_id={$periodId} AND employee_id={$employeeId} AND adjustment_type='paid_minutes_delta' AND status='accepted'")->fetchColumn();
    if ($acceptedCorrections < 1) {
        throw new RuntimeException('Accepted work-time correction (#50) is missing.');
    }

    // 6. Period finalized with same-period revision (2 immutable finalizations & 2 immutable slip snapshots) + manual payroll payment + transfer export persisted.
    $period = hris75OneRow($connection, 'SELECT status,active_calculation_run_id,policy_id FROM hr_payroll_periods WHERE id=? LIMIT 1', [$periodId]);
    if ($period === null || (string) $period['status'] !== 'finalized' || (int) ($period['active_calculation_run_id'] ?? 0) < 1) {
        throw new RuntimeException('August payroll period did not finish in finalized status.');
    }
    $finalizationCount = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_finalizations WHERE period_id={$periodId}")->fetchColumn();
    $slipCount = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_slips WHERE period_id={$periodId} AND employee_id={$employeeId}")->fetchColumn();
    if ($finalizationCount < 2 || $slipCount < 2) {
        throw new RuntimeException('Expected at least 2 immutable finalizations and 2 slip snapshots (initial + same-period revision).');
    }
    $paidPayroll = hris75OneRow(
        $connection,
        'SELECT s.payment_status,r.proof_sha256 FROM hr_payroll_payment_statuses s JOIN hr_payroll_payment_records r ON r.id=s.payment_record_id WHERE s.period_id=? AND s.employee_id=? LIMIT 1',
        [$periodId, $employeeId]
    );
    if ($paidPayroll === null || (string) $paidPayroll['payment_status'] !== 'paid'
        || preg_match('/^[a-f0-9]{64}$/D', (string) ($paidPayroll['proof_sha256'] ?? '')) !== 1) {
        throw new RuntimeException('Manual payroll payment with protected proof did not persist.');
    }
    $exportAuditCount = (int) $connection->query("SELECT COUNT(*) FROM hr_audit_logs WHERE event_name='hr.payroll.transfer.exported' AND aggregate_id={$periodId}")->fetchColumn();
    if ($exportAuditCount < 2) {
        throw new RuntimeException('Payroll transfer export audit logs (CSV + XLSX) are incomplete.');
    }

    // Verify paid_minutes & validated_attendance_days snapshot on active run (includes auto-valid attendance, annual + special paid leave, sick, business trip, and #50 +240m correction).
    $runEmployee = hris75OneRow(
        $connection,
        'SELECT input_payload FROM hr_payroll_calculation_run_employees WHERE run_id=? AND employee_id=? LIMIT 1',
        [(int) $period['active_calculation_run_id'], $employeeId]
    );
    $inputPayload = json_decode((string) ($runEmployee['input_payload'] ?? ''), true);
    $paidTime = $inputPayload['quantity_sources']['paid_minutes']['source_metadata']['paid_time'] ?? null;
    $paidSources = is_array($paidTime) ? ($paidTime['sources'] ?? []) : [];
    if (!is_array($paidTime)
        || (int) ($paidSources['attendance'] ?? -1) !== 1440
        || (int) ($paidSources['leave'] ?? -1) !== 960
        || (int) ($paidSources['permission'] ?? -1) !== 480
        || (int) ($paidSources['business_trip'] ?? -1) !== 480
        || (int) ($inputPayload['paid_minutes'] ?? -1) !== 3600) {
        throw new RuntimeException('Finalized run paid_minutes breakdown did not match cross-module sources + #50 correction.');
    }

    // 7. December temporary normal-rate period finalized cleanly and production policy stayed fail-closed!
    $december = hris75OneRow($connection, 'SELECT status FROM hr_payroll_periods WHERE id=? LIMIT 1', [$decemberPeriodId]);
    $decemberRuns = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_calculation_runs WHERE period_id={$decemberPeriodId}")->fetchColumn();
    $decemberFinalizations = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_finalizations WHERE period_id={$decemberPeriodId}")->fetchColumn();
    if ($december === null || (string) $december['status'] !== 'finalized' || $decemberRuns < 1 || $decemberFinalizations < 1) {
        throw new RuntimeException('December normal-rate payroll period did not finalize cleanly.');
    }
    hris75AssertPolicyFailClosed($connection, (int) $period['policy_id']);
}

function hris75CreateRoleAccount(PDO $connection, string $login, string $name, string $password, string $roleCode, int $assignedBy): int
{
    $connection->prepare(
        "INSERT IGNORE INTO hr_roles (code,name,is_active) VALUES (?,?,1)"
    )->execute([$roleCode, ucfirst($roleCode)]);

    $account = $connection->prepare(
        'INSERT INTO anggota (noAnggota,nama,email,nomorPekerja,password,level,login_status,created_at,updated_at)
         VALUES (NULL,?,?,?,?,?,\'active\',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)'
    );
    $account->execute([$name, strtolower($login) . '@example.invalid', $login, password_hash($password, PASSWORD_DEFAULT), 'Karyawan']);
    $accountId = (int) $connection->lastInsertId();
    $connection->prepare('INSERT INTO verifikasi (idAnggota,oleh,created_at,updated_at) VALUES (?,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)')->execute([$accountId, $accountId]);
    $role = $connection->prepare(
        'INSERT INTO hr_account_roles (idAnggota,role_id,effective_from,effective_until,assigned_by)
         SELECT ?,id,CURRENT_DATE(),NULL,? FROM hr_roles WHERE code=? AND is_active=1 AND deleted_at IS NULL LIMIT 1'
    );
    $role->execute([$accountId, $assignedBy, $roleCode]);
    if ($role->rowCount() !== 1) {
        throw new RuntimeException('Could not assign role ' . $roleCode);
    }
    return $accountId;
}

function hris75EnsurePayrollWorkflow(PDO $connection): void
{
    $connection->prepare(
        "INSERT IGNORE INTO hr_workflow_definitions (code,entity_type,version,effective_from,effective_until,active)
         VALUES ('PAYROLL-ADJUSTMENT-V1','payroll_period',1,'2026-01-01',NULL,1)"
    )->execute();
    $definition = hris75OneRow($connection, "SELECT id FROM hr_workflow_definitions WHERE entity_type='payroll_period' AND version=1 LIMIT 1", []);
    if ($definition === null) {
        throw new RuntimeException('Payroll approval workflow definition missing.');
    }
    $insertStep = $connection->prepare('INSERT IGNORE INTO hr_workflow_steps (definition_id,sequence_no,approver_role_code,action_label,required) VALUES (?,?,?,?,1)');
    $insertStep->execute([(int) $definition['id'], 1, 'bendahara', 'Review dan penyesuaian Bendahara']);
    $insertStep->execute([(int) $definition['id'], 2, 'ketua', 'Persetujuan Pimpinan']);
}

function hris75EnsurePermissions(PDO $connection): void
{
    $permissions = [
        'hrd.workspace.access' => ['Akses workspace HRD', ['super_admin', 'bendahara', 'ketua', 'auditor', 'employee']],
        'hrd.attendance.view' => ['Lihat manajemen absensi', ['super_admin', 'ketua', 'auditor']],
        'hrd.attendance.manage' => ['Kelola absensi', ['super_admin']],
        'hrd.leave.manage' => ['Kelola cuti', ['super_admin', 'ketua']],
        'hrd.leave.type.manage' => ['Kelola master jenis cuti', ['super_admin']],
        'hrd.trip.self' => ['Perjalanan dinas sendiri', ['employee']],
        'hrd.trip.review' => ['Review perjalanan dinas', ['super_admin', 'bendahara', 'ketua']],
        'hrd.trip.reimbursement.view' => ['Lihat reimbursement dinas', ['super_admin', 'bendahara', 'ketua', 'auditor']],
        'hrd.trip.reimbursement.pay' => ['Catat pembayaran reimbursement dinas', ['super_admin', 'bendahara']],
        'hrd.payroll.component.view' => ['Lihat komponen gaji', ['super_admin', 'bendahara', 'ketua']],
        'hrd.payroll.prepare' => ['Siapkan payroll', ['super_admin', 'bendahara']],
        'hrd.payroll.review' => ['Review payroll', ['super_admin', 'bendahara', 'ketua']],
        'hrd.payroll.recalculate' => ['Hitung ulang payroll', ['super_admin', 'bendahara']],
        'hrd.payroll.approve' => ['Setujui payroll', ['bendahara', 'ketua']],
        'hrd.payroll.finalize' => ['Finalisasi payroll', ['super_admin']],
        'hrd.payroll.self' => ['Lihat slip sendiri', ['employee']],
        'hrd.payroll.sensitive' => ['Lihat rincian payroll sensitif', ['super_admin', 'bendahara']],
        'hrd.payroll.adjustment.create' => ['Ajukan review payroll', ['super_admin', 'bendahara']],
        'hrd.payroll.adjustment.one_period.create' => ['Buat adjustment payroll', ['super_admin', 'bendahara']],
        'hrd.payroll.adjustment.review' => ['Review adjustment payroll', ['super_admin', 'bendahara']],
        'hrd.payroll.correction.create' => ['Catat koreksi menit kerja', ['super_admin', 'bendahara']],
        'hrd.payroll.correction.decide' => ['Putuskan koreksi menit kerja', ['bendahara']],
        'hrd.payroll.payment.view' => ['Lihat pembayaran payroll', ['super_admin', 'bendahara', 'ketua', 'auditor']],
        'hrd.payroll.payment.record' => ['Catat pembayaran payroll manual', ['bendahara']],
        'hrd.payroll.payment.export' => ['Ekspor daftar transfer payroll', ['bendahara']],
        'hrd.payroll.release.view' => ['Lihat gate release payroll', ['super_admin', 'ketua']],
        'hrd.payroll.release.evidence.manage' => ['Kelola bukti gate payroll', ['super_admin']],
        'hrd.payroll.release.accept' => ['Terima gate payroll', ['ketua']],
        'hrd.payroll.release.activate' => ['Aktifkan gate payroll', ['super_admin']],
    ];
    $insPerm = $connection->prepare('INSERT IGNORE INTO hr_permissions (code,name) VALUES (?,?)');
    $grant = $connection->prepare(
        'INSERT IGNORE INTO hr_role_permissions (role_id,permission_id)
         SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p
         WHERE r.code=? AND r.is_active=1 AND r.deleted_at IS NULL AND p.code=? AND p.is_active=1'
    );
    foreach ($permissions as $code => [$name, $roles]) {
        $insPerm->execute([$code, $name]);
        foreach ($roles as $role) {
            $grant->execute([$role, $code]);
        }
    }
}

/** @return array<string,mixed> */
function hris75EnsureLeaveType(PDO $connection, string $code, string $name, string $category, float $days, int $reqAttach, int $deducts, int $isPaid): array
{
    $existing = hris75OneRow($connection, 'SELECT id,code,is_paid,active FROM hr_leave_types WHERE code=? LIMIT 1', [$code]);
    if ($existing === null) {
        $connection->prepare(
            'INSERT INTO hr_leave_types (code,name,category,default_days,requires_attachment,deducts_balance,is_paid,active,deleted_at) VALUES (?,?,?,?,?,?,?,?,NULL)'
        )->execute([$code, $name, $category, $days, $reqAttach, $deducts, $isPaid, 1]);
        $existing = hris75OneRow($connection, 'SELECT id,code,is_paid,active FROM hr_leave_types WHERE code=? LIMIT 1', [$code]);
    }
    if ($existing === null) {
        throw new RuntimeException('Could not ensure leave type: ' . $code);
    }
    return $existing;
}

function hris75ActivateSyntheticReleaseGate(PDO $connection, int $actorId): void
{
    $snapshot = [];
    $insertEvidence = $connection->prepare(
        'INSERT INTO hr_payroll_release_evidence (evidence_key,evidence_status,reference_url,evidence_version,actor_id,created_at) VALUES (?,?,?,?,?,CURRENT_TIMESTAMP)'
    );
    foreach (\app\HRD\Modules\Payroll\Services\PayrollReleaseGateService::REQUIRED_EVIDENCE as $key => $_label) {
        $version = $key === 'pph21_approval' ? 'SYNTHETIC_TEST_ONLY' : null;
        $insertEvidence->execute([$key, 'accepted', 'https://evidence.example.invalid/hris75/' . $key, $version, $actorId]);
        $snapshot[$key] = (int) $connection->lastInsertId();
    }
    ksort($snapshot, SORT_STRING);
    $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $insertDecision = $connection->prepare(
        'INSERT INTO hr_payroll_release_decisions (decision_type,accepted_decision_id,evidence_snapshot,actor_id,created_at) VALUES (?,?,?,?,CURRENT_TIMESTAMP)'
    );
    $insertDecision->execute(['accepted', null, $snapshotJson, $actorId]);
    $acceptedDecisionId = (int) $connection->lastInsertId();
    $insertDecision->execute(['activated', $acceptedDecisionId, $snapshotJson, $actorId]);
}

function hris75AssertPolicyFailClosed(PDO $connection, int $policyId): void
{
    $policy = hris75OneRow($connection, 'SELECT config FROM hr_payroll_policies WHERE id=? LIMIT 1', [$policyId]);
    $config = json_decode((string) ($policy['config'] ?? '{}'), true);
    if (!is_array($config) || !empty($config['finalization_enabled']) || !empty($config['production_enabled'])) {
        throw new RuntimeException('Production payroll policy is not fail-closed.');
    }
}

/** @param list<string> $exclude @return list<string> */
function hris75NextWeekdays(string $from, string $to, int $count, array $exclude): array
{
    $dates = [];
    $cursor = new DateTimeImmutable($from);
    $end = new DateTimeImmutable($to);
    while ($cursor <= $end && count($dates) < $count) {
        $formatted = $cursor->format('Y-m-d');
        if ((int) $cursor->format('N') <= 5 && !in_array($formatted, $exclude, true)) {
            $dates[] = $formatted;
        }
        $cursor = $cursor->modify('+1 day');
    }
    if (count($dates) !== $count) {
        throw new RuntimeException('Insufficient weekdays in synthetic payroll period.');
    }
    return $dates;
}

/** @param list<mixed> $params @return array<string,mixed>|null */
function hris75OneRow(PDO $connection, string $sql, array $params): ?array
{
    $statement = $connection->prepare($sql);
    $statement->execute($params);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}
