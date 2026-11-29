<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
require_once $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'PayrollUatFixtureFile.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Payroll56FixtureFailureSummary.php';

$failurePhase = 'parse_arguments';
try {
    $operation = payroll56Operation($argv);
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
        || getenv('PAYROLL_UAT_LIGHT_SMOKE') !== '1'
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
        throw new RuntimeException('Payroll light smoke fixture requires its guarded disposable Actions schema.');
    }

    $failurePhase = 'connect_disposable_schema';
    $connection = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $target . ';charset=utf8mb4',
        $username,
        (string) (getenv('DB_PASS') ?: ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    if ((string) $connection->query('SELECT DATABASE()')->fetchColumn() !== $target) {
        throw new RuntimeException('Connected payroll smoke database does not match the disposable Actions target.');
    }

    $failurePhase = 'read_synthetic_fixture';
    $fixture = readPayrollUatFixtureFile($root);
    $periodId = payroll56PositiveId($fixture, 'period_id');
    $employeeId = payroll56PositiveId($fixture, 'employee_id');
    if ($operation === 'prepare') {
        $values = preparePayroll56Fixture($connection, $periodId, $employeeId, $failurePhase);
        $failurePhase = 'write_synthetic_fixture';
        mergePayrollUatFixtureFile($values, $root);
    } elseif ($operation === 'verify-release-gate') {
        $failurePhase = 'verify_release_gate';
        verifyPayroll56ReleaseGate($connection, $periodId);
    } else {
        $failurePhase = 'verify_payroll_journey';
        verifyPayroll56Fixture($connection, $fixture, $periodId, $employeeId);
    }

    fwrite(STDOUT, 'Payroll #56 synthetic fixture operation completed on the disposable Actions schema.\n');
} catch (Throwable $exception) {
    fwrite(STDERR, 'Payroll #56 fixture operation stopped safely: '
        . Payroll56FixtureFailureSummary::fromThrowable($exception, $failurePhase)
        . ". The Actions runner will discard this disposable schema.\n");
    exit(1);
}

/** @param list<string> $arguments @return 'prepare'|'verify'|'verify-release-gate' */
function payroll56Operation(array $arguments): string
{
    if (count($arguments) !== 2 || !str_starts_with($arguments[1], '--operation=')) {
        throw new InvalidArgumentException('Invalid payroll smoke fixture operation.');
    }
    $operation = substr($arguments[1], strlen('--operation='));
    if (!in_array($operation, ['prepare', 'verify', 'verify-release-gate'], true)) {
        throw new InvalidArgumentException('Unsupported payroll smoke fixture operation.');
    }

    return $operation;
}

/** @param array<string,scalar|null> $fixture */
function payroll56PositiveId(array $fixture, string $name): int
{
    $id = filter_var($fixture[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!is_int($id)) {
        throw new RuntimeException('A required synthetic fixture ID is unavailable.');
    }

    return $id;
}

/** @return array<string,scalar|null> */
function preparePayroll56Fixture(PDO $connection, int $periodId, int $employeeId, string &$failurePhase): array
{
    $failurePhase = 'validate_pimpinan_identity';
    $pimpinanLogin = (string) (getenv('PAYROLL_UAT_PIMPINAN_LOGIN') ?: '');
    $pimpinanPassword = (string) (getenv('PAYROLL_UAT_PIMPINAN_PASSWORD') ?: '');
    if ($pimpinanLogin !== 'UAT-PIMPINAN' || strlen($pimpinanPassword) < 32) {
        throw new RuntimeException('The ephemeral Pimpinan identity is unavailable.');
    }

    $failurePhase = 'validate_period_employee_admin';
    $period = payroll56OneRow($connection, 'SELECT id,start_date,end_date,attendance_cutoff,status,policy_id FROM hr_payroll_periods WHERE id=? LIMIT 1', [$periodId]);
    $periodCount = (int) $connection->query('SELECT COUNT(*) FROM hr_payroll_periods')->fetchColumn();
    if ($periodCount !== 1 || $period === null || (string) $period['status'] !== 'draft' || (int) $period['policy_id'] < 1) {
        throw new RuntimeException('The single synthetic payroll period is not a fresh draft.');
    }
    $employeeCount = (int) $connection->query('SELECT COUNT(*) FROM hr_employees')->fetchColumn();
    $employee = payroll56OneRow($connection, "SELECT id FROM hr_employees WHERE id=? AND employment_status='active' AND deleted_at IS NULL LIMIT 1", [$employeeId]);
    if ($employeeCount !== 1 || $employee === null) {
        throw new RuntimeException('The disposable fixture must contain exactly one active payroll employee.');
    }
    $admin = payroll56OneRow($connection, "SELECT idAnggota FROM anggota WHERE nomorPekerja='UAT-ADMIN' LIMIT 1", []);
    if ($admin === null) {
        throw new RuntimeException('The synthetic payroll administrator is unavailable.');
    }

    $failurePhase = 'find_attendance_and_overtime';
    $attendance = payroll56OneRow(
        $connection,
        "SELECT a.id,a.work_date FROM hr_attendances a JOIN hr_attendance_reviews r ON r.attendance_id=a.id AND r.validity_status='accepted' WHERE a.employee_id=? AND a.work_date BETWEEN ? AND ? ORDER BY a.work_date,a.id LIMIT 1",
        [$employeeId, (string) $period['start_date'], (string) $period['end_date']]
    );
    $previousStart = (new DateTimeImmutable((string) $period['start_date']))->modify('first day of previous month')->format('Y-m-d');
    $previousEnd = (new DateTimeImmutable((string) $period['start_date']))->modify('last day of previous month')->format('Y-m-d');
    $overtime = payroll56OneRow(
        $connection,
        "SELECT o.id FROM hr_overtime_requests o JOIN hr_overtime_calculations c ON c.overtime_id=o.id WHERE o.employee_id=? AND o.status='approved' AND o.work_date BETWEEN ? AND ? ORDER BY o.work_date,o.id LIMIT 1",
        [$employeeId, $previousStart, $previousEnd]
    );
    if ($attendance === null || $overtime === null) {
        throw new RuntimeException('Accepted attendance and approved previous-month overtime are required.');
    }

    $failurePhase = 'select_synthetic_dates_and_leave_type';
    $workDates = payroll56NextWeekdays(
        (string) $period['start_date'],
        (string) $period['attendance_cutoff'],
        3,
        [(string) $attendance['work_date']]
    );
    [$leaveDate, $sickDate, $unpaidDate] = $workDates;
    $failurePhase = 'check_source_date_conflicts';
    foreach ($workDates as $workDate) {
        $permissionCount = payroll56OneRow($connection, 'SELECT COUNT(*) total FROM hr_permission_requests WHERE employee_id=? AND permission_date=?', [$employeeId, $workDate]);
        $leaveCount = payroll56OneRow($connection, 'SELECT COUNT(*) total FROM hr_leave_days d JOIN hr_leave_requests r ON r.id=d.request_id WHERE r.employee_id=? AND d.leave_date=?', [$employeeId, $workDate]);
        if ((int) ($permissionCount['total'] ?? 0) !== 0 || (int) ($leaveCount['total'] ?? 0) !== 0) {
            throw new RuntimeException('A synthetic source date is already occupied.');
        }
    }

    $failurePhase = 'check_pimpinan_identity_absent';
    $pimpinanExists = payroll56OneRow($connection, 'SELECT idAnggota FROM anggota WHERE nomorPekerja=? LIMIT 1', [$pimpinanLogin]);
    if ($pimpinanExists !== null) {
        throw new RuntimeException('The synthetic Pimpinan login already exists in the disposable fixture.');
    }

    $connection->beginTransaction();
    try {
        $failurePhase = 'ensure_payroll_approval_workflow';
        payroll56EnsurePayrollApprovalWorkflow($connection);
        $failurePhase = 'ensure_payroll_journey_permissions';
        payroll56EnsurePayrollJourneyPermissions($connection);

        $failurePhase = 'ensure_annual_leave_type';
        $annualType = payroll56EnsureAnnualLeaveType($connection);

        $failurePhase = 'insert_pimpinan_identity_and_role';
        $account = $connection->prepare(
            'INSERT INTO anggota (noAnggota,nama,email,nomorPekerja,password,level,login_status,created_at,updated_at) VALUES (NULL,?,?,?,?,?,\'active\',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)'
        );
        $account->execute(['UAT #56 Pimpinan', 'uat.pimpinan@example.invalid', $pimpinanLogin, password_hash($pimpinanPassword, PASSWORD_DEFAULT), 'Karyawan']);
        $pimpinanId = (int) $connection->lastInsertId();
        $verification = $connection->prepare('INSERT INTO verifikasi (idAnggota,oleh,created_at,updated_at) VALUES (?,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)');
        $verification->execute([$pimpinanId, $pimpinanId]);
        $role = $connection->prepare(
            "INSERT INTO hr_account_roles (idAnggota,role_id,effective_from,effective_until,assigned_by) SELECT ?,id,CURRENT_DATE(),NULL,? FROM hr_roles WHERE code='ketua' AND is_active=1 AND deleted_at IS NULL"
        );
        $role->execute([$pimpinanId, (int) $admin['idAnggota']]);
        if ($role->rowCount() !== 1) {
            throw new RuntimeException('The synthetic Ketua role could not be assigned.');
        }

        $failurePhase = 'insert_annual_leave_source';
        $leave = $connection->prepare(
            'INSERT INTO hr_leave_requests (employee_id,leave_type_id,start_date,end_date,requested_days,reason,status,submitted_at) VALUES (?,?,?,?,?,?,?,?)'
        );
        $leave->execute([$employeeId, (int) $annualType['id'], $leaveDate, $leaveDate, '1.00', 'Synthetic annual leave for payroll light smoke.', 'approved', $leaveDate . ' 01:00:00']);
        $leaveRequestId = (int) $connection->lastInsertId();
        $leaveDay = $connection->prepare('INSERT INTO hr_leave_days (request_id,leave_date,portion,minutes) VALUES (?,?,?,?)');
        $leaveDay->execute([$leaveRequestId, $leaveDate, 'full', 480]);
        $leaveDayId = (int) $connection->lastInsertId();

        $failurePhase = 'insert_sick_and_unpaid_permission_sources';
        $permission = $connection->prepare(
            'INSERT INTO hr_permission_requests (employee_id,kind,permission_date,reason,status,submitted_at,payroll_status) VALUES (?,?,?,?,?,?,?)'
        );
        $permission->execute([$employeeId, 'sick', $sickDate, 'Synthetic approved sick permission for payroll light smoke.', 'approved', $sickDate . ' 01:00:00', 'valid']);
        $sickPermissionId = (int) $connection->lastInsertId();
        $permission->execute([$employeeId, 'unpaid', $unpaidDate, 'Synthetic approved unpaid permission for payroll light smoke.', 'approved', $unpaidDate . ' 01:00:00', 'valid']);
        $unpaidPermissionId = (int) $connection->lastInsertId();

        $failurePhase = 'validate_fail_closed_policy_and_seed_synthetic_release_gate';
        $policy = payroll56OneRow($connection, 'SELECT config FROM hr_payroll_policies WHERE id=? LIMIT 1', [(int) $period['policy_id']]);
        $policyConfig = json_decode((string) ($policy['config'] ?? '{}'), true);
        if (!is_array($policyConfig) || !empty($policyConfig['finalization_enabled']) || !empty($policyConfig['production_enabled'])) {
            throw new RuntimeException('The synthetic payroll policy did not start fail-closed.');
        }
        payroll56ActivateSyntheticReleaseGate($connection, (int) $admin['idAnggota']);

        $connection->commit();

        return [
            'PAYROLL56_ATTENDANCE_ID' => (int) $attendance['id'],
            'PAYROLL56_ATTENDANCE_DATE' => (string) $attendance['work_date'],
            'PAYROLL56_OVERTIME_ID' => (int) $overtime['id'],
            'PAYROLL56_ANNUAL_LEAVE_REQUEST_ID' => $leaveRequestId,
            'PAYROLL56_ANNUAL_LEAVE_DAY_ID' => $leaveDayId,
            'PAYROLL56_ANNUAL_LEAVE_DATE' => $leaveDate,
            'PAYROLL56_SICK_PERMISSION_ID' => $sickPermissionId,
            'PAYROLL56_SICK_PERMISSION_DATE' => $sickDate,
            'PAYROLL56_UNPAID_PERMISSION_ID' => $unpaidPermissionId,
            'PAYROLL56_UNPAID_PERMISSION_DATE' => $unpaidDate,
            'PAYROLL56_PIMPINAN_ACCOUNT_ID' => $pimpinanId,
        ];
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function payroll56ActivateSyntheticReleaseGate(PDO $connection, int $actorId): void
{
    if ($actorId < 1
        || (int) $connection->query('SELECT COUNT(*) FROM hr_payroll_release_evidence')->fetchColumn() !== 0
        || (int) $connection->query('SELECT COUNT(*) FROM hr_payroll_release_decisions')->fetchColumn() !== 0
        || (int) $connection->query('SELECT COUNT(*) FROM hr_payroll_release_gate_lock WHERE id=1')->fetchColumn() !== 1) {
        throw new RuntimeException('The synthetic release gate must start empty in the disposable schema.');
    }

    $snapshot = [];
    $insertEvidence = $connection->prepare(
        'INSERT INTO hr_payroll_release_evidence (evidence_key,evidence_status,reference_url,evidence_version,actor_id,created_at) VALUES (?,?,?,?,?,CURRENT_TIMESTAMP)'
    );
    foreach (\app\HRD\Modules\Payroll\Services\PayrollReleaseGateService::REQUIRED_EVIDENCE as $key => $_label) {
        $version = $key === 'pph21_approval' ? 'SYNTHETIC_TEST_ONLY' : null;
        $insertEvidence->execute([
            $key,
            'accepted',
            'https://evidence.example.invalid/payroll56/' . $key,
            $version,
            $actorId,
        ]);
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

    payroll56AssertSyntheticReleaseGateActive($connection);
}

function payroll56AssertSyntheticReleaseGateActive(PDO $connection): void
{
    $evidenceRows = $connection->query(
        'SELECT id,evidence_key,evidence_status,reference_url,evidence_version,actor_id FROM hr_payroll_release_evidence ORDER BY id DESC'
    )->fetchAll();
    $required = \app\HRD\Modules\Payroll\Services\PayrollReleaseGateService::REQUIRED_EVIDENCE;
    $latestEvidence = [];
    foreach ($evidenceRows as $row) {
        $key = (string) ($row['evidence_key'] ?? '');
        if (!isset($required[$key])
            || !in_array((string) ($row['evidence_status'] ?? ''), ['accepted', 'failed'], true)
            || !str_starts_with((string) ($row['reference_url'] ?? ''), 'https://evidence.example.invalid/payroll56/')
            || (int) ($row['actor_id'] ?? 0) < 1) {
            throw new RuntimeException('The disposable payroll release evidence is invalid.');
        }
        if ($key === 'pph21_approval' && (string) ($row['evidence_version'] ?? '') !== 'SYNTHETIC_TEST_ONLY') {
            throw new RuntimeException('The synthetic tax evidence version is unavailable.');
        }
        $latestEvidence[$key] ??= $row;
    }

    $snapshot = [];
    foreach ($required as $key => $_label) {
        $row = $latestEvidence[$key] ?? null;
        if ($row === null || (string) ($row['evidence_status'] ?? '') !== 'accepted') {
            throw new RuntimeException('The latest disposable payroll release evidence is missing or not accepted.');
        }
        $snapshot[$key] = (int) $row['id'];
    }
    ksort($snapshot, SORT_STRING);

    $decisions = $connection->query(
        'SELECT id,decision_type,accepted_decision_id,evidence_snapshot,actor_id FROM hr_payroll_release_decisions ORDER BY id DESC'
    )->fetchAll();
    $latestDecisions = [];
    foreach ($decisions as $decision) {
        $decisionType = (string) ($decision['decision_type'] ?? '');
        if (in_array($decisionType, ['accepted', 'activated'], true)) {
            $latestDecisions[$decisionType] ??= $decision;
        }
    }
    $accepted = $latestDecisions['accepted'] ?? null;
    $activated = $latestDecisions['activated'] ?? null;
    if ($accepted === null || $activated === null) {
        throw new RuntimeException('The synthetic payroll release acceptance and activation records are not complete.');
    }
    $acceptedSnapshot = json_decode((string) ($accepted['evidence_snapshot'] ?? ''), true);
    $activatedSnapshot = json_decode((string) ($activated['evidence_snapshot'] ?? ''), true);
    if (is_array($acceptedSnapshot)) {
        ksort($acceptedSnapshot, SORT_STRING);
    }
    if (is_array($activatedSnapshot)) {
        ksort($activatedSnapshot, SORT_STRING);
    }
    if ((int) ($activated['accepted_decision_id'] ?? 0) !== (int) ($accepted['id'] ?? 0)
        || (int) ($accepted['actor_id'] ?? 0) < 1
        || (int) ($activated['actor_id'] ?? 0) < 1
        || !is_array($acceptedSnapshot)
        || !is_array($activatedSnapshot)
        || $acceptedSnapshot !== $snapshot
        || $activatedSnapshot !== $snapshot) {
        throw new RuntimeException('The synthetic release acceptance and activation records are not complete.');
    }
}

function payroll56EnsurePayrollApprovalWorkflow(PDO $connection): void
{
    $connection->prepare(
        "INSERT IGNORE INTO hr_workflow_definitions (code,entity_type,version,effective_from,effective_until,active)
         VALUES (?,?,?,?,NULL,1)"
    )->execute(['PAYROLL-ADJUSTMENT-V1', 'payroll_period', 1, '2026-01-01']);

    $definition = payroll56OneRow(
        $connection,
        'SELECT id,code,active,effective_from,effective_until FROM hr_workflow_definitions WHERE entity_type=? AND version=? LIMIT 1',
        ['payroll_period', 1]
    );
    $today = date('Y-m-d');
    if ($definition === null
        || (int) ($definition['id'] ?? 0) < 1
        || (string) ($definition['code'] ?? '') !== 'PAYROLL-ADJUSTMENT-V1'
        || (int) ($definition['active'] ?? 0) !== 1
        || (string) ($definition['effective_from'] ?? '') > $today
        || (($definition['effective_until'] ?? null) !== null && (string) $definition['effective_until'] < $today)) {
        throw new RuntimeException('The payroll approval workflow is not active in the disposable fixture.');
    }

    $expectedSteps = [
        [1, 'bendahara'],
        [2, 'ketua'],
    ];
    $insertStep = $connection->prepare(
        'INSERT IGNORE INTO hr_workflow_steps (definition_id,sequence_no,approver_role_code,action_label,required) VALUES (?,?,?,?,1)'
    );
    foreach ($expectedSteps as [$sequence, $role]) {
        $insertStep->execute([
            (int) $definition['id'],
            $sequence,
            $role,
            $sequence === 1 ? 'Review dan penyesuaian Bendahara' : 'Persetujuan Pimpinan',
        ]);
    }

    $querySteps = $connection->prepare(
        'SELECT sequence_no,approver_role_code,required FROM hr_workflow_steps WHERE definition_id=? ORDER BY sequence_no'
    );
    $querySteps->execute([(int) $definition['id']]);
    $actualSteps = array_map(
        static fn (array $step): array => [
            (int) ($step['sequence_no'] ?? 0),
            (string) ($step['approver_role_code'] ?? ''),
            (int) ($step['required'] ?? 0),
        ],
        $querySteps->fetchAll(PDO::FETCH_ASSOC)
    );
    $expectedContract = [[1, 'bendahara', 1], [2, 'ketua', 1]];
    if ($actualSteps !== $expectedContract) {
        throw new RuntimeException('The payroll approval workflow roles do not match the disposable fixture contract.');
    }
}

function payroll56EnsurePayrollJourneyPermissions(PDO $connection): void
{
    $permissions = [
        'hrd.payroll.review' => ['name' => 'Review payroll', 'roles' => ['bendahara', 'ketua']],
        'hrd.payroll.approve' => ['name' => 'Setujui payroll', 'roles' => ['bendahara', 'ketua']],
        'hrd.payroll.finalize' => ['name' => 'Finalisasi payroll', 'roles' => ['super_admin']],
        'hrd.payroll.self' => ['name' => 'Lihat slip sendiri', 'roles' => ['employee']],
        'hrd.payroll.sensitive' => ['name' => 'Lihat rincian payroll sensitif', 'roles' => ['bendahara']],
        'hrd.payroll.payment.view' => ['name' => 'Lihat status pembayaran payroll', 'roles' => ['bendahara']],
        'hrd.payroll.payment.record' => ['name' => 'Catat pembayaran payroll manual', 'roles' => ['bendahara']],
        'hrd.payroll.release.view' => ['name' => 'Lihat gate release payroll sintetis', 'roles' => ['super_admin', 'ketua']],
        'hrd.payroll.release.evidence.manage' => ['name' => 'Kelola bukti gate payroll sintetis', 'roles' => ['super_admin']],
        'hrd.payroll.release.accept' => ['name' => 'Terima gate payroll sintetis', 'roles' => ['ketua']],
        'hrd.payroll.release.activate' => ['name' => 'Aktifkan gate payroll sintetis', 'roles' => ['super_admin']],
    ];
    $insertPermission = $connection->prepare('INSERT IGNORE INTO hr_permissions (code,name) VALUES (?,?)');
    foreach ($permissions as $code => $permission) {
        $insertPermission->execute([$code, $permission['name']]);
    }

    $grant = $connection->prepare(
        'INSERT IGNORE INTO hr_role_permissions (role_id,permission_id)
         SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p
         WHERE r.code=? AND r.is_active=1 AND r.deleted_at IS NULL AND p.code=? AND p.is_active=1'
    );
    $verify = $connection->prepare(
        'SELECT COUNT(*) FROM hr_role_permissions rp
         JOIN hr_roles r ON r.id=rp.role_id JOIN hr_permissions p ON p.id=rp.permission_id
         WHERE r.code=? AND r.is_active=1 AND r.deleted_at IS NULL AND p.code=? AND p.is_active=1'
    );
    foreach ($permissions as $permission => $definition) {
        foreach ($definition['roles'] as $role) {
            $grant->execute([$role, $permission]);
            $verify->execute([$role, $permission]);
            if ((int) $verify->fetchColumn() !== 1) {
                throw new RuntimeException('A required synthetic payroll journey permission is unavailable.');
            }
        }
    }
}

/** @return array<string,mixed> */
function payroll56EnsureAnnualLeaveType(PDO $connection): array
{
    $query = "SELECT id,category,active,deleted_at FROM hr_leave_types WHERE code='annual' LIMIT 1";
    $annualType = payroll56OneRow(
        $connection,
        $query,
        []
    );
    if ($annualType === null) {
        $insert = $connection->prepare(
            'INSERT INTO hr_leave_types (code,name,category,default_days,requires_attachment,deducts_balance,active,deleted_at) VALUES (?,?,?,?,?,?,?,NULL)'
        );
        $insert->execute(['annual', 'Cuti Tahunan', 'annual', '12.00', 0, 1, 1]);
        $annualType = payroll56OneRow($connection, $query, []);
    }

    if ($annualType === null
        || (int) ($annualType['id'] ?? 0) < 1
        || (string) ($annualType['category'] ?? '') !== 'annual'
        || (int) ($annualType['active'] ?? 0) !== 1
        || ($annualType['deleted_at'] ?? null) !== null) {
        throw new RuntimeException('The annual leave type is unavailable in the disposable fixture schema.');
    }

    return $annualType;
}

function verifyPayroll56ReleaseGate(PDO $connection, int $periodId): void
{
    $period = payroll56OneRow($connection, 'SELECT status,policy_id FROM hr_payroll_periods WHERE id=? LIMIT 1', [$periodId]);
    if ($period === null || (string) $period['status'] !== 'draft') {
        throw new RuntimeException('The release gate UAT unexpectedly modified the synthetic payroll period.');
    }

    payroll56AssertPolicyFailClosed($connection, (int) $period['policy_id']);
    payroll56AssertSyntheticReleaseGateActive($connection);
}

function payroll56AssertPolicyFailClosed(PDO $connection, int $policyId): void
{
    $policy = payroll56OneRow($connection, 'SELECT config FROM hr_payroll_policies WHERE id=? LIMIT 1', [$policyId]);
    if ($policy === null) {
        throw new RuntimeException('The synthetic payroll policy is unavailable.');
    }
    $policyConfig = json_decode((string) ($policy['config'] ?? '{}'), true);
    if (!is_array($policyConfig) || !empty($policyConfig['finalization_enabled']) || !empty($policyConfig['production_enabled'])) {
        throw new RuntimeException('The smoke journey changed policy flags instead of using the synthetic release gate.');
    }
}

/** @param array<string,scalar|null> $fixture */
function verifyPayroll56Fixture(PDO $connection, array $fixture, int $periodId, int $employeeId): void
{
    foreach ([
        'PAYROLL56_ATTENDANCE_ID', 'PAYROLL56_OVERTIME_ID', 'PAYROLL56_ANNUAL_LEAVE_REQUEST_ID',
        'PAYROLL56_ANNUAL_LEAVE_DAY_ID', 'PAYROLL56_SICK_PERMISSION_ID', 'PAYROLL56_UNPAID_PERMISSION_ID',
        'PAYROLL56_PIMPINAN_ACCOUNT_ID',
    ] as $name) {
        payroll56PositiveId($fixture, $name);
    }
    $period = payroll56OneRow($connection, 'SELECT status,active_calculation_run_id,policy_id FROM hr_payroll_periods WHERE id=? LIMIT 1', [$periodId]);
    if ($period === null || (string) $period['status'] !== 'finalized' || (int) $period['active_calculation_run_id'] < 1) {
        throw new RuntimeException('The synthetic payroll period is not finalized from a calculation run.');
    }
    payroll56AssertPolicyFailClosed($connection, (int) $period['policy_id']);
    payroll56AssertSyntheticReleaseGateActive($connection);
    $finalizations = $connection->prepare('SELECT id,approval_request_id FROM hr_payroll_finalizations WHERE period_id=? AND calculation_run_id=? ORDER BY id');
    $finalizations->execute([$periodId, (int) $period['active_calculation_run_id']]);
    $finalizationRows = $finalizations->fetchAll();
    if (count($finalizationRows) !== 1) {
        throw new RuntimeException('The expected immutable finalization is not present exactly once.');
    }
    $finalization = $finalizationRows[0];
    $slipCount = payroll56OneRow($connection, 'SELECT COUNT(*) total FROM hr_payroll_slips WHERE finalization_id=? AND period_id=?', [(int) $finalization['id'], $periodId]);
    if ((int) ($slipCount['total'] ?? 0) !== 1) {
        throw new RuntimeException('The synthetic finalization must contain exactly one employee slip.');
    }
    $slip = payroll56OneRow($connection, 'SELECT id,net,status FROM hr_payroll_slips WHERE finalization_id=? AND period_id=? AND employee_id=? LIMIT 1', [(int) $finalization['id'], $periodId, $employeeId]);
    if ($slip === null || (string) $slip['status'] !== 'final' || (float) $slip['net'] <= 0) {
        throw new RuntimeException('The expected employee slip is not finalized with a positive net.');
    }

    $inputRow = payroll56OneRow(
        $connection,
        'SELECT input_payload FROM hr_payroll_calculation_run_employees WHERE run_id=? AND employee_id=? LIMIT 1',
        [(int) $period['active_calculation_run_id'], $employeeId]
    );
    $input = json_decode((string) ($inputRow['input_payload'] ?? ''), true);
    $paidTime = $input['quantity_sources']['paid_minutes']['source_metadata']['paid_time'] ?? null;
    if (!is_array($paidTime)) {
        throw new RuntimeException('The payroll input snapshot does not include paid-minute source metadata.');
    }
    $sourceIds = array_map('intval', $paidTime['source_ids'] ?? []);
    $paidSources = $paidTime['sources'] ?? [];
    $expectedPaidMinutes = [
        'attendance' => 480,
        'leave' => 480,
        'permission' => 480,
    ];
    foreach ($expectedPaidMinutes as $source => $minutes) {
        if ((int) ($paidSources[$source] ?? 0) !== $minutes) {
            throw new RuntimeException('The paid-minute source category is missing from the payroll snapshot.');
        }
    }
    if ((int) ($paidTime['paid_minutes'] ?? 0) !== 1440) {
        throw new RuntimeException('The synthetic paid-minute total does not match the represented sources.');
    }
    foreach ([
        'PAYROLL56_ATTENDANCE_ID', 'PAYROLL56_ANNUAL_LEAVE_REQUEST_ID', 'PAYROLL56_ANNUAL_LEAVE_DAY_ID',
        'PAYROLL56_SICK_PERMISSION_ID', 'PAYROLL56_UNPAID_PERMISSION_ID',
    ] as $name) {
        if (!in_array(payroll56PositiveId($fixture, $name), $sourceIds, true)) {
            throw new RuntimeException('A required attendance, leave, or permission source ID is absent from the snapshot.');
        }
    }
    $days = $paidTime['days'] ?? [];
    $findDay = static function (string $date) use ($days): ?array {
        foreach ($days as $day) {
            if ((string) ($day['date'] ?? '') === $date) return $day;
        }
        return null;
    };
    $leaveDay = $findDay((string) ($fixture['PAYROLL56_ANNUAL_LEAVE_DATE'] ?? ''));
    $sickDay = $findDay((string) ($fixture['PAYROLL56_SICK_PERMISSION_DATE'] ?? ''));
    $unpaidDay = $findDay((string) ($fixture['PAYROLL56_UNPAID_PERMISSION_DATE'] ?? ''));
    $attendanceDay = $findDay((string) ($fixture['PAYROLL56_ATTENDANCE_DATE'] ?? ''));
    $dayHasSource = static fn (?array $day, int $sourceId): bool => $day !== null
        && in_array($sourceId, array_map('intval', $day['source_ids'] ?? []), true);
    if ((int) ($leaveDay['leave_minutes'] ?? 0) !== 480
        || !$dayHasSource($leaveDay, payroll56PositiveId($fixture, 'PAYROLL56_ANNUAL_LEAVE_REQUEST_ID'))
        || !$dayHasSource($leaveDay, payroll56PositiveId($fixture, 'PAYROLL56_ANNUAL_LEAVE_DAY_ID'))
        || (int) ($sickDay['permission_minutes'] ?? 0) !== 480
        || !$dayHasSource($sickDay, payroll56PositiveId($fixture, 'PAYROLL56_SICK_PERMISSION_ID'))
        || (int) ($unpaidDay['permission_minutes'] ?? -1) !== 0
        || !$dayHasSource($unpaidDay, payroll56PositiveId($fixture, 'PAYROLL56_UNPAID_PERMISSION_ID'))
        || (int) ($attendanceDay['attendance_minutes'] ?? 0) !== 480
        || !$dayHasSource($attendanceDay, payroll56PositiveId($fixture, 'PAYROLL56_ATTENDANCE_ID'))) {
        throw new RuntimeException('A synthetic attendance, leave, or permission contribution/source link is incorrect.');
    }

    $overtimeSource = $input['quantity_sources']['approved_overtime_hours_previous_month'] ?? [];
    if ((float) ($overtimeSource['quantity'] ?? 0) <= 0
        || !in_array(payroll56PositiveId($fixture, 'PAYROLL56_OVERTIME_ID'), array_map('intval', $overtimeSource['source_ids'] ?? []), true)) {
        throw new RuntimeException('The approved previous-month overtime source is absent from the snapshot.');
    }

    $approvalCount = payroll56OneRow(
        $connection,
        "SELECT COUNT(*) total FROM hr_approval_requests WHERE entity_type='payroll_period' AND entity_id=?",
        [$periodId]
    );
    $approval = payroll56OneRow(
        $connection,
        "SELECT id,requester_id,status FROM hr_approval_requests WHERE entity_type='payroll_period' AND entity_id=? ORDER BY id DESC LIMIT 1",
        [$periodId]
    );
    if ((int) ($approvalCount['total'] ?? 0) !== 1 || $approval === null || (string) $approval['status'] !== 'approved' || (int) $approval['id'] !== (int) $finalization['approval_request_id']) {
        throw new RuntimeException('The finalized revision is not bound to its approved request.');
    }
    $decisions = $connection->prepare(
        'SELECT s.approver_role_code,d.decision,d.actor_id,a.nomorPekerja FROM hr_approval_decisions d JOIN hr_workflow_steps s ON s.id=d.step_id JOIN anggota a ON a.idAnggota=d.actor_id WHERE d.request_id=? ORDER BY s.sequence_no'
    );
    $decisions->execute([(int) $approval['id']]);
    $decisionRows = $decisions->fetchAll();
    if (count($decisionRows) !== 2
        || (string) ($decisionRows[0]['approver_role_code'] ?? '') !== 'bendahara'
        || (string) ($decisionRows[0]['decision'] ?? '') !== 'approved'
        || (string) ($decisionRows[0]['nomorPekerja'] ?? '') !== 'UAT-BENDAHARA'
        || (string) ($decisionRows[1]['approver_role_code'] ?? '') !== 'ketua'
        || (string) ($decisionRows[1]['decision'] ?? '') !== 'approved'
        || (string) ($decisionRows[1]['nomorPekerja'] ?? '') !== 'UAT-PIMPINAN'
        || (int) $decisionRows[0]['actor_id'] === (int) $approval['requester_id']
        || (int) $decisionRows[1]['actor_id'] === (int) $approval['requester_id']) {
        throw new RuntimeException('Both configured approval roles did not approve the synthetic revision.');
    }

    $paymentRecordCount = payroll56OneRow(
        $connection,
        'SELECT COUNT(*) total FROM hr_payroll_payment_records WHERE period_id=? AND employee_id=? AND slip_id=?',
        [$periodId, $employeeId, (int) $slip['id']]
    );
    $payment = payroll56OneRow(
        $connection,
        'SELECT s.payment_status,s.payment_record_id,r.proof_sha256,a.nomorPekerja FROM hr_payroll_payment_statuses s JOIN hr_payroll_payment_records r ON r.id=s.payment_record_id JOIN anggota a ON a.idAnggota=r.actor_id WHERE s.period_id=? AND s.employee_id=? AND s.slip_id=? LIMIT 1',
        [$periodId, $employeeId, (int) $slip['id']]
    );
    if ((int) ($paymentRecordCount['total'] ?? 0) !== 1 || $payment === null
        || (string) $payment['payment_status'] !== 'paid' || (int) $payment['payment_record_id'] < 1
        || (string) $payment['nomorPekerja'] !== 'UAT-BENDAHARA'
        || preg_match('/^[a-f0-9]{64}$/D', (string) $payment['proof_sha256']) !== 1) {
        throw new RuntimeException('The manual payment status and proof were not persisted.');
    }
}

/** @param list<string> $exclude @return list<string> */
function payroll56NextWeekdays(string $from, string $to, int $count, array $exclude): array
{
    $dates = [];
    $date = new DateTimeImmutable($from);
    $end = new DateTimeImmutable($to);
    while ($date <= $end && count($dates) < $count) {
        $candidate = $date->format('Y-m-d');
        if ((int) $date->format('N') <= 5 && !in_array($candidate, $exclude, true)) {
            $dates[] = $candidate;
        }
        $date = $date->modify('+1 day');
    }
    if (count($dates) !== $count) {
        throw new RuntimeException('The payroll period has too few synthetic weekdays.');
    }

    return $dates;
}

/** @param list<mixed> $parameters @return array<string,mixed>|null */
function payroll56OneRow(PDO $connection, string $sql, array $parameters): ?array
{
    $statement = $connection->prepare($sql);
    $statement->execute($parameters);
    $row = $statement->fetch();

    return is_array($row) ? $row : null;
}
