<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
require_once $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Payroll28BProvisioningPolicy.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Payroll28CUatFixturePolicy.php';

const PAYROLL_28C_BASE_SALARY = '6000000.25';
const PAYROLL_28C_POSITION_ALLOWANCE_RATE = '2.75';
const PAYROLL_28C_ATTENDANCE_RATE = '1000.37';
const PAYROLL_28C_OVERTIME_RATE = '2000.19';
const PAYROLL_28C_TAXABLE_FIXED = '5000.13';
const PAYROLL_28C_NONTAXABLE_FIXED = '1000.47';
const PAYROLL_28C_DAILY_RATE = '500.21';
const PAYROLL_28C_PERCENTAGE_RATE = '10.25';
const PAYROLL_28C_BPJS_EMPLOYEE = '100000.67';
const PAYROLL_28C_BPJS_EMPLOYER = '75000.33';

try {
    $operation = payroll28COperation($argv);
    $target = (string) (getenv('PAYROLL_UAT_TARGET_SCHEMA') ?: '');
    $host = (string) (getenv('DB_HOST') ?: '');
    $port = (int) (getenv('DB_PORT') ?: 0);
    $database = (string) (getenv('DB_NAME') ?: '');
    $environment = (string) (getenv('APP_ENV') ?: '');
    $username = (string) (getenv('DB_USER') ?: '');
    $password = (string) (getenv('DB_PASS') ?: '');

    if ($username === '' || !Payroll28CUatFixturePolicy::allowed(
        (string) getenv('GITHUB_ACTIONS'),
        (string) getenv('PAYROLL_UAT_CI'),
        $target,
        $database,
        $database,
        $host,
        $port,
        $environment
    )) {
        throw new RuntimeException('Scope Actions tidak valid.');
    }

    $connection = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $target . ';charset=utf8mb4',
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $connectedDatabase = (string) $connection->query('SELECT DATABASE()')->fetchColumn();
    if (!Payroll28CUatFixturePolicy::allowed(
        (string) getenv('GITHUB_ACTIONS'),
        (string) getenv('PAYROLL_UAT_CI'),
        $target,
        $database,
        $connectedDatabase,
        $host,
        $port,
        $environment
    )) {
        throw new RuntimeException('Koneksi bukan schema Actions target.');
    }

    $periodId = positiveEnvironmentId('PAYROLL_UAT_PERIOD_ID');
    $employeeId = positiveEnvironmentId('PAYROLL_UAT_EMPLOYEE_ID');
    $machineOutput = null;
    if ($operation === 'prepare') {
        $initialEvidence = preparePayroll28CFixture($connection, $periodId, $employeeId);
        writePayroll28CGithubEnvironment($initialEvidence, $root);
    } elseif ($operation === 'verify') {
        verifyPayroll28CFixture($connection, $periodId, $employeeId);
    } elseif ($operation === 'expected-ter-rate') {
        $machineOutput = json_encode(expectedPayroll28CTerBracket($connection, $periodId), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) . "\n";
    } else {
        transitionPayroll28CFixture($connection, $employeeId, $operation);
    }

    fwrite(STDOUT, $machineOutput ?? "Payroll 28C fixture operation selesai pada schema disposable.\n");
} catch (Throwable) {
    fwrite(STDERR, "Payroll 28C fixture berhenti aman. Gunakan percobaan Actions baru; schema runner dibuang bersama job.\n");
    exit(1);
}

/** @param list<string> $arguments */
function payroll28COperation(array $arguments): string
{
    $allowed = ['prepare', 'activate-invalid-source', 'deactivate-invalid-source', 'deactivate-base-salary', 'activate-base-salary', 'enable-position-allowance', 'reject-attendance', 'accept-attendance', 'expected-ter-rate', 'verify'];
    if (count($arguments) !== 2 || !str_starts_with($arguments[1], '--operation=')) {
        throw new InvalidArgumentException('Operasi fixture tidak valid.');
    }
    $operation = substr($arguments[1], strlen('--operation='));
    if (!in_array($operation, $allowed, true)) {
        throw new InvalidArgumentException('Operasi fixture tidak diizinkan.');
    }

    return $operation;
}

function positiveEnvironmentId(string $name): int
{
    $id = filter_var(getenv($name), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!is_int($id)) {
        throw new RuntimeException('ID fixture runner tidak tersedia.');
    }

    return $id;
}

/** @return array<string,string> */
function preparePayroll28CFixture(PDO $connection, int $periodId, int $employeeId): array
{
    $connection->beginTransaction();
    try {
        assertPayroll28BBaseFixture($connection, $periodId, $employeeId);
        $period = oneRow($connection, 'SELECT id,code,start_date,end_date,attendance_cutoff,payment_date,status,policy_id,version FROM hr_payroll_periods WHERE id=? FOR UPDATE', [$periodId]);
        if ($period === null || $period['code'] !== 'UAT-28B-PAYROLL-202608' || $period['status'] !== 'draft') {
            throw new RuntimeException('Periode draft 28B tidak cocok.');
        }

        $baseline = oneRow(
            $connection,
            'SELECT r.id run_id,e.input_hash,e.input_payload
             FROM hr_payroll_calculation_runs r
             JOIN hr_payroll_calculation_run_employees e ON e.run_id=r.id
             WHERE r.period_id=? AND e.employee_id=? AND r.status=\'complete\'
             ORDER BY r.revision_no DESC,r.id DESC LIMIT 1 FOR UPDATE',
            [$periodId, $employeeId]
        );
        if ($baseline === null) {
            throw new RuntimeException('Run 28B yang lengkap belum tersedia.');
        }

        $employeeTaxStatus = $connection->prepare('UPDATE hr_employees SET ptkp_status=\'TK/0\' WHERE id=? AND deleted_at IS NULL');
        $employeeTaxStatus->execute([$employeeId]);
        if ($employeeTaxStatus->rowCount() !== 1) {
            throw new RuntimeException('Status pajak karyawan sintetis tidak dapat disiapkan.');
        }

        $codes = [
            'uat_28c_taxable_fixed',
            'uat_28c_nontaxable_fixed',
            'uat_28c_bpjs_employee',
            'uat_28c_bpjs_employer',
            'uat_28c_daily',
            'uat_28c_percentage',
            'uat_28c_invalid_quantity',
        ];
        $placeholders = implode(',', array_fill(0, count($codes), '?'));
        $existingCodes = $connection->prepare("SELECT COUNT(*) FROM hr_salary_components WHERE code IN ({$placeholders})");
        $existingCodes->execute($codes);
        if ((int) $existingCodes->fetchColumn() !== 0) {
            throw new RuntimeException('Fixture 28C sudah pernah dibuat.');
        }

        $policy = oneRow($connection, 'SELECT config FROM hr_payroll_policies WHERE id=? LIMIT 1', [(int) $period['policy_id']]);
        $policyConfig = json_decode((string) ($policy['config'] ?? '{}'), true, 512, JSON_THROW_ON_ERROR);
        $policyConfig['production_enabled'] = false;
        $policyConfig['finalization_enabled'] = false;
        $policyConfig['bpjs'] = array_replace($policyConfig['bpjs'] ?? [], [
            'enabled' => true,
            'health_wage_cap' => 12000000,
            'health_employee_rate' => 4,
            'jht_employee_rate' => 3,
            'jp_employee_rate' => 2,
        ]);
        $policyConfig['pph21'] = ['enabled' => true, 'method' => 'ter_monthly'];
        $policyInsert = $connection->prepare('INSERT INTO hr_payroll_policies (code,version,effective_from,config) VALUES (?,?,?,?)');
        $policyInsert->execute([
            'uat-28c-draft',
            1,
            (string) $period['start_date'],
            json_encode($policyConfig, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
        $policyId = (int) $connection->lastInsertId();
        $updatePolicy = $connection->prepare('UPDATE hr_payroll_periods SET policy_id=?,version=version+1 WHERE id=? AND status=\'draft\'');
        $updatePolicy->execute([$policyId, $periodId]);
        if ($updatePolicy->rowCount() !== 1) {
            throw new RuntimeException('Policy draft 28C tidak dapat dikaitkan.');
        }

        setExistingAssignmentAmount($connection, $employeeId, 'base_salary', PAYROLL_28C_BASE_SALARY);
        setExistingAssignmentAmount($connection, $employeeId, 'position_allowance', PAYROLL_28C_POSITION_ALLOWANCE_RATE);
        setExistingAssignmentAmount($connection, $employeeId, 'attendance_allowance', PAYROLL_28C_ATTENDANCE_RATE);
        setExistingAssignmentAmount($connection, $employeeId, 'overtime_rate', PAYROLL_28C_OVERTIME_RATE);
        seedPayroll28CComponents($connection, $employeeId, (string) $period['start_date']);
        seedPayroll28CAttendance($connection, $employeeId, (string) $period['start_date'], (string) $period['end_date']);
        seedPayroll28CHistoricalSlip($connection, $employeeId, (int) $period['policy_id']);
        $connection->commit();

        $history = oneRow(
            $connection,
            'SELECT f.id finalization_id,s.period_id,s.slip_hash
             FROM hr_payroll_finalizations f
             JOIN hr_payroll_slips s ON s.finalization_id=f.id
             WHERE s.period_id=? ORDER BY s.id DESC LIMIT 1',
            [historyPeriodId($connection)]
        );
        if ($history === null) {
            throw new RuntimeException('Slip historis sintetis tidak tersedia.');
        }

        return [
            'PAYROLL_UAT_HISTORY_PERIOD_ID' => (string) $history['period_id'],
            'PAYROLL_UAT_28C_BASELINE_RUN_ID' => (string) $baseline['run_id'],
            'PAYROLL_UAT_28C_BASELINE_INPUT_HASH' => (string) $baseline['input_hash'],
            'PAYROLL_UAT_28C_BASELINE_PAYLOAD_HASH' => hash('sha256', (string) $baseline['input_payload']),
            'PAYROLL_UAT_28C_HISTORY_FINALIZATION_ID' => (string) $history['finalization_id'],
            'PAYROLL_UAT_28C_HISTORY_SLIP_HASH' => (string) $history['slip_hash'],
        ];
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function assertPayroll28BBaseFixture(PDO $connection, int $periodId, int $employeeId): void
{
    $marker = oneRow($connection, 'SELECT task_code,fixture_version FROM hr_uat_fixture_markers WHERE id=1 LIMIT 1', []);
    $employeeCount = (int) $connection->query('SELECT COUNT(*) FROM hr_employees WHERE deleted_at IS NULL')->fetchColumn();
    $periodCount = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_periods WHERE status='draft'")->fetchColumn();
    $payrollCount = (int) $connection->query('SELECT COUNT(*) FROM hr_payrolls')->fetchColumn();
    $employee = oneRow($connection, 'SELECT employee_number FROM hr_employees WHERE id=? AND deleted_at IS NULL', [$employeeId]);
    if (($marker['task_code'] ?? '') !== 'PAYROLL-28B'
        || ($marker['fixture_version'] ?? '') !== Payroll28BProvisioningPolicy::FIXTURE_MARKER
        || $employeeCount !== 1
        || $periodCount !== 1
        || $payrollCount !== 1
        || ($employee['employee_number'] ?? '') !== 'UAT-EMP-EMPLOYEE') {
        throw new RuntimeException('Cohort dasar tidak cocok dengan fixture 28B.');
    }

    $positionStatus = oneRow(
        $connection,
        'SELECT s.is_enabled FROM hr_salary_component_global_statuses s
         JOIN hr_salary_components c ON c.id=s.component_id
         JOIN hr_payroll_periods p ON p.id=?
         WHERE c.code=\'position_allowance\' AND s.effective_from<=p.end_date
         ORDER BY s.effective_from DESC,s.id DESC LIMIT 1',
        [$periodId]
    );
    if ($positionStatus === null || (int) $positionStatus['is_enabled'] !== 0) {
        throw new RuntimeException('UAT 28B belum meninggalkan default opsional nonaktif.');
    }
}

function seedPayroll28CComponents(PDO $connection, int $employeeId, string $effectiveFrom): void
{
    $components = [
        ['uat_28c_taxable_fixed', 'UAT 28C taxable fixed', 'other', 'monthly', 'earning', 1, 0, 1, 'fixed_monthly', null, null, PAYROLL_28C_TAXABLE_FIXED, 'employee_earning'],
        ['uat_28c_nontaxable_fixed', 'UAT 28C non-taxable fixed', 'other', 'monthly', 'earning', 0, 0, 1, 'fixed_monthly', null, null, PAYROLL_28C_NONTAXABLE_FIXED, 'employee_earning'],
        ['uat_28c_bpjs_employee', 'UAT 28C employee BPJS', 'bpjs', 'monthly', 'deduction', 0, 1, 1, 'fixed_monthly', null, null, PAYROLL_28C_BPJS_EMPLOYEE, 'employee_deduction'],
        ['uat_28c_bpjs_employer', 'UAT 28C employer BPJS', 'bpjs', 'monthly', 'earning', 0, 0, 1, 'fixed_monthly', null, null, PAYROLL_28C_BPJS_EMPLOYER, 'employer_contribution'],
        ['uat_28c_daily', 'UAT 28C daily earning', 'other', 'daily', 'earning', 1, 0, 0, 'daily_rate', 'validated_attendance_days', null, PAYROLL_28C_DAILY_RATE, 'employee_earning'],
        ['uat_28c_percentage', 'UAT 28C percentage earning', 'other', 'component', 'earning', 1, 0, 0, 'percentage', null, 'base_salary', PAYROLL_28C_PERCENTAGE_RATE, 'employee_earning'],
        ['uat_28c_invalid_quantity', 'UAT 28C unavailable quantity', 'other', 'hourly', 'earning', 1, 0, 0, 'hourly_rate', 'uat_unallowlisted_source', null, '100.00', 'employee_earning'],
    ];
    $insertComponent = $connection->prepare(
        'INSERT INTO hr_salary_components
            (code,name,category,assignment_mode,calculation_basis,type,taxable,include_in_gross_up,is_fixed,default_amount,active,is_system_default,deleted_at,formula_type,quantity_source_code,base_component_code)
         VALUES (?,?,?,?,?,?,?,?,?,?,1,0,NULL,?,?,?)'
    );
    $insertAssignment = $connection->prepare(
        'INSERT INTO hr_employee_compensations
            (employee_id,component_id,amount,formula_key,effective_from,effective_until,status,treatment)
         VALUES (?,?,?,NULL,?,NULL,?,?)'
    );

    foreach ($components as [$code, $name, $category, $basis, $type, $taxable, $grossUp, $fixed, $formula, $quantitySource, $baseCode, $amount, $treatment]) {
        $insertComponent->execute([
            $code,
            $name,
            $category,
            'employee_amount',
            $basis,
            $type,
            $taxable,
            $grossUp,
            $fixed,
            $amount,
            $formula,
            $quantitySource,
            $baseCode,
        ]);
        $componentId = (int) $connection->lastInsertId();
        $status = $code === 'uat_28c_invalid_quantity' ? 'inactive' : 'active';
        $insertAssignment->execute([$employeeId, $componentId, $amount, $effectiveFrom, $status, $treatment]);
    }
}

function setExistingAssignmentAmount(PDO $connection, int $employeeId, string $componentCode, string $amount): void
{
    $statement = $connection->prepare(
        'UPDATE hr_employee_compensations ec
         JOIN hr_salary_components c ON c.id=ec.component_id
         SET ec.amount=?
         WHERE ec.employee_id=? AND ec.status=\'active\' AND c.code=? AND c.deleted_at IS NULL'
    );
    $statement->execute([$amount, $employeeId, $componentCode]);
    if ($statement->rowCount() !== 1) {
        throw new RuntimeException('Assignment sintetis yang diharapkan tidak unik.');
    }
}

function seedPayroll28CAttendance(PDO $connection, int $employeeId, string $start, string $end): void
{
    $reviewer = oneRow($connection, 'SELECT idAnggota FROM anggota WHERE nomorPekerja=\'UAT-ADMIN\' LIMIT 1', []);
    if ($reviewer === null) {
        throw new RuntimeException('Actor Admin sintetis tidak tersedia.');
    }
    $attendance = $connection->prepare(
        'INSERT INTO hr_attendances (employee_id,work_date,work_minutes,effective_work_minutes,status) VALUES (?,?,?,?,?)'
    );
    $review = $connection->prepare(
        'INSERT INTO hr_attendance_reviews (attendance_id,validity_status,reviewed_by,reviewed_at) VALUES (?,?,?,?)'
    );
    $day = new DateTimeImmutable($start);
    $last = new DateTimeImmutable($end);
    while ($day <= $last) {
        if ((int) $day->format('N') <= 5) {
            $date = $day->format('Y-m-d');
            $existing = oneRow(
                $connection,
                'SELECT id FROM hr_attendances WHERE employee_id=? AND work_date=? LIMIT 1',
                [$employeeId, $date]
            );
            if ($existing === null) {
                $attendance->execute([$employeeId, $date, 480, 480, 'present']);
                $attendanceId = (int) $connection->lastInsertId();
                $review->execute([$attendanceId, 'accepted', (int) $reviewer['idAnggota'], $start . ' 01:00:00']);
            }
        }
        $day = $day->modify('+1 day');
    }

    $acceptedDays = (int) $connection->query(
        'SELECT COUNT(DISTINCT a.work_date) FROM hr_attendances a
         JOIN hr_attendance_reviews r ON r.attendance_id=a.id AND r.validity_status=\'accepted\'
         WHERE a.employee_id=' . (int) $employeeId . ' AND a.work_date BETWEEN ' . $connection->quote($start) . ' AND ' . $connection->quote($end)
    )->fetchColumn();
    if ($acceptedDays < 20) {
        throw new RuntimeException('Kuantitas kehadiran fixture tidak lengkap.');
    }
}

function seedPayroll28CHistoricalSlip(PDO $connection, int $employeeId, int $policyId): void
{
    $code = 'UAT-28C-HISTORY-202607';
    if (oneRow($connection, 'SELECT id FROM hr_payroll_periods WHERE code=? LIMIT 1', [$code]) !== null) {
        throw new RuntimeException('Periode histori fixture sudah ada.');
    }
    $policy = oneRow($connection, 'SELECT version,config FROM hr_payroll_policies WHERE id=? LIMIT 1', [$policyId]);
    if ($policy === null) {
        throw new RuntimeException('Policy sintetis untuk slip historis tidak tersedia.');
    }
    $start = '2026-07-01';
    $end = '2026-07-31';
    $historyPolicy = json_decode((string) $policy['config'], true, 512, JSON_THROW_ON_ERROR);
    $period = $connection->prepare(
        'INSERT INTO hr_payroll_periods (code,start_date,end_date,attendance_cutoff,payment_date,status,policy_id,version)
         VALUES (?,?,?,?,?,?,?,?)'
    );
    $period->execute([$code, $start, $end, $end, '2026-08-05', 'finalized', $policyId, 2]);
    $historyPeriodId = (int) $connection->lastInsertId();

    $gross = '12000.00';
    $deductions = '1000.00';
    $net = '11000.00';
    $inputPayload = json_encode([
        'fixture' => 'synthetic-28c-history',
        'employee_id' => $employeeId,
        'period' => ['code' => $code, 'start' => $start, 'end' => $end],
        'compensation_items' => [],
        'quantity_sources' => [],
        'formula_trace' => [
            ['component_code' => 'uat_history_earning', 'component_name' => 'UAT historical synthetic earning', 'formula_type' => 'fixed_monthly', 'amount' => 12000],
        ],
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $inputHash = hash('sha256', $inputPayload);
    $payroll = $connection->prepare(
        'INSERT INTO hr_payrolls (period_id,employee_id,gross,deductions,net,status,input_hash,calculated_at,finalized_at)
         VALUES (?,?,?,?,?,?,?,?,?)'
    );
    $payroll->execute([$historyPeriodId, $employeeId, $gross, $deductions, $net, 'final', $inputHash, $end . ' 12:00:00', $end . ' 12:00:00']);
    $payrollId = (int) $connection->lastInsertId();
    $snapshotRow = $connection->prepare(
        'INSERT INTO hr_payroll_input_snapshots (payroll_id,source,payload,source_hash,captured_at) VALUES (?,?,?,?,?)'
    );
    $snapshotRow->execute([$payrollId, 'employee_compensation', $inputPayload, $inputHash, $end . ' 12:00:00']);

    $sourceSnapshot = json_encode([
        (string) $payrollId => ['input' => json_decode($inputPayload, true), 'details' => [], 'input_hash' => $inputHash],
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $sourceHash = hash('sha256', $sourceSnapshot);
    $policyJson = json_encode($historyPolicy, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $finalHash = hash('sha256', $historyPeriodId . '|' . $policyJson . '|' . $sourceHash . '|' . $inputHash);
    $correlationId = formatUuid(random_bytes(16));
    $finalizedAt = $end . ' 12:00:00';
    $admin = oneRow($connection, 'SELECT idAnggota FROM anggota WHERE nomorPekerja=\'UAT-ADMIN\' LIMIT 1', []);
    if ($admin === null) {
        throw new RuntimeException('Actor Admin sintetis tidak tersedia untuk slip historis.');
    }
    $finalization = $connection->prepare(
        'INSERT INTO hr_payroll_finalizations
            (period_id,actor_id,approval_request_id,policy_id,policy_version,policy_snapshot,source_snapshot_hash,approval_snapshot,final_hash,correlation_id,finalized_at,created_at)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $finalization->execute([
        $historyPeriodId,
        (int) $admin['idAnggota'],
        0,
        $policyId,
        (int) $policy['version'],
        $policyJson,
        $sourceHash,
        json_encode(['fixture' => 'synthetic-28c-history'], JSON_THROW_ON_ERROR),
        $finalHash,
        $correlationId,
        $finalizedAt,
        $finalizedAt,
    ]);
    $finalizationId = (int) $connection->lastInsertId();

    $slipSnapshot = json_encode([
        'payroll' => [
            'id' => $payrollId,
            'period_id' => $historyPeriodId,
            'employee_id' => $employeeId,
            'gross' => $gross,
            'deductions' => $deductions,
            'net' => $net,
            'status' => 'final',
            'input_hash' => $inputHash,
        ],
        'details' => [
            ['source' => 'salary_compensation', 'description' => 'UAT historical synthetic earning', 'amount' => 12000, 'metadata' => ['component_code' => 'uat_history_earning', 'classification' => 'employee_earning']],
            ['source' => 'salary_compensation', 'description' => 'UAT historical synthetic deduction', 'amount' => -1000, 'metadata' => ['component_code' => 'uat_history_deduction', 'classification' => 'employee_deduction']],
            ['source' => 'salary_compensation', 'description' => 'UAT historical synthetic employer contribution', 'amount' => 500, 'metadata' => ['component_code' => 'uat_history_employer', 'classification' => 'employer_contribution']],
        ],
        'policy' => $historyPolicy,
        'policy_version' => (int) $policy['version'],
        'source' => ['input' => json_decode($inputPayload, true), 'input_hash' => $inputHash],
        'finalization_id' => $finalizationId,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $slipHash = hash('sha256', $slipSnapshot);
    $slip = $connection->prepare(
        'INSERT INTO hr_payroll_slips
            (finalization_id,period_id,payroll_id,employee_id,gross,deductions,net,snapshot,slip_hash,source_snapshot_hash,status,finalized_at)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $slip->execute([
        $finalizationId,
        $historyPeriodId,
        $payrollId,
        $employeeId,
        $gross,
        $deductions,
        $net,
        $slipSnapshot,
        $slipHash,
        $sourceHash,
        'final',
        $finalizedAt,
    ]);
}

/** @return array<string,mixed> */
function verifyPayroll28CFixture(PDO $connection, int $periodId, int $employeeId): array
{
    $connection->beginTransaction();
    try {
        $marker = oneRow($connection, 'SELECT task_code,fixture_version FROM hr_uat_fixture_markers WHERE id=1 LIMIT 1', []);
        $employeeCount = (int) $connection->query('SELECT COUNT(*) FROM hr_employees WHERE deleted_at IS NULL')->fetchColumn();
        $draftPeriodCount = (int) $connection->query("SELECT COUNT(*) FROM hr_payroll_periods WHERE status='draft'")->fetchColumn();
        $payrollCount = (int) $connection->query('SELECT COUNT(*) FROM hr_payrolls')->fetchColumn();
        if (($marker['task_code'] ?? '') !== 'PAYROLL-28B'
            || ($marker['fixture_version'] ?? '') !== Payroll28BProvisioningPolicy::FIXTURE_MARKER
            || $employeeCount !== 1
            || $draftPeriodCount !== 1
            || $payrollCount !== 2) {
            throw new RuntimeException('Cohort 28C tidak cocok dengan fixture yang disiapkan.');
        }
        $baselineRunId = positiveEnvironmentId('PAYROLL_UAT_28C_BASELINE_RUN_ID');
        $baseline = oneRow(
            $connection,
            'SELECT e.input_hash,e.input_payload FROM hr_payroll_calculation_run_employees e WHERE e.run_id=? AND e.employee_id=? LIMIT 1',
            [$baselineRunId, $employeeId]
        );
        if ($baseline === null
            || !hash_equals((string) getenv('PAYROLL_UAT_28C_BASELINE_INPUT_HASH'), (string) $baseline['input_hash'])
            || !hash_equals((string) getenv('PAYROLL_UAT_28C_BASELINE_PAYLOAD_HASH'), hash('sha256', (string) $baseline['input_payload']))) {
            throw new RuntimeException('Snapshot payroll sebelum UAT berubah.');
        }

        $historyPeriodId = positiveEnvironmentId('PAYROLL_UAT_HISTORY_PERIOD_ID');
        $history = oneRow(
            $connection,
            'SELECT s.slip_hash,s.snapshot,f.id finalization_id
             FROM hr_payroll_slips s JOIN hr_payroll_finalizations f ON f.id=s.finalization_id
             WHERE s.period_id=? AND s.employee_id=? LIMIT 1',
            [$historyPeriodId, $employeeId]
        );
        if ($history === null
            || !hash_equals((string) getenv('PAYROLL_UAT_28C_HISTORY_SLIP_HASH'), (string) $history['slip_hash'])
            || !hash_equals((string) $history['slip_hash'], hash('sha256', (string) $history['snapshot']))
            || (int) $history['finalization_id'] !== positiveEnvironmentId('PAYROLL_UAT_28C_HISTORY_FINALIZATION_ID')) {
            throw new RuntimeException('Slip sintetis historis berubah.');
        }

        $period = oneRow($connection, 'SELECT status,policy_id FROM hr_payroll_periods WHERE id=? LIMIT 1', [$periodId]);
        $payroll = oneRow($connection, 'SELECT status FROM hr_payrolls WHERE period_id=? AND employee_id=? LIMIT 1', [$periodId, $employeeId]);
        $policy = oneRow($connection, 'SELECT config FROM hr_payroll_policies WHERE id=? LIMIT 1', [(int) ($period['policy_id'] ?? 0)]);
        $config = json_decode((string) ($policy['config'] ?? '{}'), true) ?: [];
        $latest = oneRow(
            $connection,
            'SELECT status FROM hr_payroll_calculation_runs WHERE period_id=? ORDER BY revision_no DESC,id DESC LIMIT 1',
            [$periodId]
        );
        if (($period['status'] ?? '') === 'finalized'
            || ($payroll['status'] ?? '') !== 'draft'
            || ($latest['status'] ?? '') !== 'complete'
            || !empty($config['finalization_enabled'])
            || !empty($config['production_enabled'])) {
            throw new RuntimeException('Draft 28C tidak lagi fail-closed.');
        }
        $connection->commit();

        return [];
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function transitionPayroll28CFixture(PDO $connection, int $employeeId, string $operation): void
{
    if ($operation === 'deactivate-base-salary' || $operation === 'activate-base-salary') {
        $status = $operation === 'activate-base-salary' ? 'active' : 'inactive';
        $statement = $connection->prepare(
            'UPDATE hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id
             SET ec.status=? WHERE ec.employee_id=? AND c.code=\'base_salary\' AND ec.status=?'
        );
        $statement->execute([$status, $employeeId, $operation === 'activate-base-salary' ? 'inactive' : 'active']);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Transisi gaji pokok sintetis tidak unik.');
        }
        return;
    }

    if ($operation === 'enable-position-allowance') {
        $admin = oneRow($connection, 'SELECT idAnggota FROM anggota WHERE nomorPekerja=\'UAT-ADMIN\' LIMIT 1', []);
        if ($admin === null) {
            throw new RuntimeException('Actor Admin sintetis tidak tersedia.');
        }
        $statement = $connection->prepare(
            'INSERT INTO hr_salary_component_global_statuses (component_id,is_enabled,effective_from,actor_id)
             SELECT id,1,\'2026-08-01\',? FROM hr_salary_components WHERE code=\'position_allowance\' AND deleted_at IS NULL'
        );
        $statement->execute([(int) $admin['idAnggota']]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Status global sintetis position allowance tidak tersedia.');
        }
        return;
    }

    if ($operation === 'activate-invalid-source' || $operation === 'deactivate-invalid-source') {
        $status = $operation === 'activate-invalid-source' ? 'active' : 'inactive';
        $statement = $connection->prepare(
            'UPDATE hr_employee_compensations ec JOIN hr_salary_components c ON c.id=ec.component_id
             SET ec.status=? WHERE ec.employee_id=? AND c.code=\'uat_28c_invalid_quantity\' AND ec.status=?'
        );
        $statement->execute([$status, $employeeId, $operation === 'activate-invalid-source' ? 'inactive' : 'active']);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Transisi sumber kuantitas sintetis tidak unik.');
        }
        return;
    }

    $validity = $operation === 'reject-attendance' ? 'rejected' : 'accepted';
    $expected = $operation === 'reject-attendance' ? 'accepted' : 'rejected';
    $statement = $connection->prepare(
        'UPDATE hr_attendance_reviews r JOIN hr_attendances a ON a.id=r.attendance_id
         SET r.validity_status=?
         WHERE a.employee_id=? AND a.work_date BETWEEN \'2026-08-01\' AND \'2026-08-31\' AND r.validity_status=?'
    );
    $statement->execute([$validity, $employeeId, $expected]);
    if ($statement->rowCount() < 20) {
        throw new RuntimeException('Transisi sumber attendance sintetis tidak lengkap.');
    }
}

function writePayroll28CGithubEnvironment(array $values, string $root): void
{
    $path = getenv('GITHUB_ENV');
    $runnerTemp = getenv('RUNNER_TEMP');
    $resolvedPath = is_string($path) ? realpath($path) : false;
    $runnerRoot = is_string($runnerTemp) ? realpath($runnerTemp) : false;
    $repositoryRoot = realpath($root);
    if (!is_string($path) || $resolvedPath === false || $runnerRoot === false || $repositoryRoot === false
        || is_link($path)
        || !str_starts_with($resolvedPath, rtrim($runnerRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
        || str_starts_with($resolvedPath, rtrim($repositoryRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('File environment Actions tidak terisolasi.');
    }
    foreach ($values as $name => $value) {
        if (preg_match('/^[A-Z0-9_]+$/D', (string) $name) !== 1 || preg_match('/[\r\n\0]/', (string) $value) === 1) {
            throw new RuntimeException('Evidence runner tidak valid.');
        }
    }
    $lines = implode('', array_map(static fn (string $name, string $value): string => $name . '=' . $value . "\n", array_keys($values), array_values($values)));
    if (file_put_contents($path, $lines, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Evidence fixture tidak dapat diteruskan.');
    }
}

function historyPeriodId(PDO $connection): int
{
    $row = oneRow($connection, 'SELECT id FROM hr_payroll_periods WHERE code=\'UAT-28C-HISTORY-202607\' LIMIT 1', []);
    if ($row === null) {
        throw new RuntimeException('Periode historis 28C tidak tersedia.');
    }

    return (int) $row['id'];
}

/** @return array{rate:float,gross_min:float,gross_max:?float,effective_from:string} */
function expectedPayroll28CTerBracket(PDO $connection, int $periodId): array
{
    $rawGross = (string) (getenv('PAYROLL_UAT_28C_EXPECTED_TAXABLE_GROSS') ?: '');
    if (preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D', $rawGross) !== 1) {
        throw new RuntimeException('Basis TER sintetis tidak valid.');
    }
    $period = oneRow($connection, 'SELECT start_date FROM hr_payroll_periods WHERE id=? AND status=\'draft\' LIMIT 1', [$periodId]);
    if ($period === null) {
        throw new RuntimeException('Periode draft sintetis tidak tersedia.');
    }
    $gross = number_format((float) $rawGross, 2, '.', '');
    $bracket = oneRow(
        $connection,
        'SELECT rate_percent,gross_min,gross_max,effective_from
         FROM hr_payroll_tax_brackets
         WHERE ptkp_status=\'TK/0\' AND active=1 AND deleted_at IS NULL
           AND effective_from<=? AND (effective_until IS NULL OR effective_until>=?)
           AND gross_min<=? AND (gross_max IS NULL OR gross_max>=?)
         ORDER BY effective_from DESC,gross_min DESC,id DESC LIMIT 1',
        [(string) $period['start_date'], (string) $period['start_date'], $gross, $gross]
    );
    if ($bracket === null) {
        throw new RuntimeException('Bracket TER untuk fixture sintetis tidak tersedia.');
    }

    return [
        'rate' => (float) $bracket['rate_percent'],
        'gross_min' => (float) $bracket['gross_min'],
        'gross_max' => $bracket['gross_max'] === null ? null : (float) $bracket['gross_max'],
        'effective_from' => (string) $bracket['effective_from'],
    ];
}

function formatUuid(string $bytes): string
{
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
}

/** @param list<mixed> $parameters @return array<string,mixed>|null */
function oneRow(PDO $connection, string $sql, array $parameters): ?array
{
    $statement = $connection->prepare($sql);
    $statement->execute($parameters);
    $row = $statement->fetch(PDO::FETCH_ASSOC);

    return is_array($row) ? $row : null;
}
