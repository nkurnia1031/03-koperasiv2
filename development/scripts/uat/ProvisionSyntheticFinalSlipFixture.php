<?php

declare(strict_types=1);

/**
 * Creates a display-only final-slip fixture for local browser UAT.
 *
 * This writes synthetic rows to the final snapshot tables so the existing
 * employee slip route can render them. It does not run payroll calculation,
 * approval, or PayrollFinalizationService, and must never target production.
 * The fixture is attached only to the existing registry-marked demo employee
 * and a reserved 1980 period. Cleanup deletes only rows owned by this fixture.
 *
 * Dry-run: php development/scripts/uat/ProvisionSyntheticFinalSlipFixture.php
 * Apply:   php development/scripts/uat/ProvisionSyntheticFinalSlipFixture.php --apply --confirm=UAT-SLIP-FIXTURE-LOCAL-ONLY
 * Cleanup: php development/scripts/uat/ProvisionSyntheticFinalSlipFixture.php --cleanup --confirm=UAT-SLIP-FIXTURE-LOCAL-ONLY
 */

use Dotenv\Dotenv;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
Dotenv::createImmutable($root)->safeLoad();

const FIXTURE_KEY = 'UAT-PAYROLL-SLIP-FIXTURE';
const CONFIRMATION = 'UAT-SLIP-FIXTURE-LOCAL-ONLY';
const PERIOD_CODE = 'UAT-SLIP-FIXTURE-1980-01';
const PERIOD_START = '1980-01-01';
const PERIOD_END = '1980-01-31';
const PERIOD_PAYMENT = '1980-02-05';

$options = parseOptions($argv);
$config = databaseConfig();
assertLocalDatabase($config);
$pdo = new PDO($config['dsn'], $config['user'], $config['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
assertSchema($pdo);

if ($options['cleanup']) {
    if ($options['confirm'] !== CONFIRMATION) {
        throw new RuntimeException('Cleanup membutuhkan --confirm=' . CONFIRMATION . '.');
    }
    $cleanupRows = fixtureRegistry($pdo);
    if ($cleanupRows === []) {
        echo "Fixture tidak ada; tidak ada data yang dihapus.\n";
        exit(0);
    }
    $fixtureEmployee = fixtureEmployeeFromRegistry($pdo, $cleanupRows);
    cleanupFixture($pdo, $fixtureEmployee);
    exit(0);
}

$employee = demoEmployee($pdo);
$policy = latestPolicy($pdo);
assertFinalizationStillDisabled($policy);

$existing = fixtureRegistry($pdo);
if ($existing !== []) {
    assertCompleteFixture($pdo, $existing, $employee);
    echo "Fixture sudah tersedia; tidak ada data yang diubah.\n";
    echo 'Periode UAT: ' . PERIOD_CODE . "\n";
    exit(0);
}

assertPeriodAvailable($pdo);
echo "Target: database lokal yang lolos guard development; nama schema disembunyikan.\n";
echo "Karyawan: akun demo employee bertanda registry UAT; tidak ada profil baru.\n";
echo 'Periode: ' . PERIOD_CODE . ' (' . PERIOD_START . ' sampai ' . PERIOD_END . ").\n";
echo "Data: satu payroll sintetis, formula wajib, gross-up simulasi, dan kontribusi perusahaan sintetis.\n";
echo "Mode: hanya snapshot untuk render slip; finalisasi payroll tetap nonaktif.\n";
echo 'Apply: --apply --confirm=' . CONFIRMATION . "\n";

if (!$options['apply']) {
    exit(0);
}
if ($options['confirm'] !== CONFIRMATION) {
    throw new RuntimeException('Apply membutuhkan --confirm=' . CONFIRMATION . '.');
}

$pdo->beginTransaction();
try {
    // Recheck all unique/overlap guards under the write transaction.
    if (fixtureRegistry($pdo) !== []) {
        throw new RuntimeException('Fixture berubah sejak dry-run; tidak ada data yang diubah.');
    }
    assertPeriodAvailable($pdo, true);
    $employee = demoEmployee($pdo);
    $policy = latestPolicy($pdo);
    assertFinalizationStillDisabled($policy);

    $input = [
        'fixture_key' => FIXTURE_KEY,
        'employee_number' => $employee['employee_number'],
        'payroll_period' => [PERIOD_START, PERIOD_END],
        'paid_minutes' => 10080,
        'target_minutes' => 10500,
        'validated_attendance_days' => 20,
        'previous_month_overtime_hours' => 4,
        'previous_month_overtime_period' => ['1979-12-01', '1979-12-31'],
        'note' => 'Seluruh kuantitas dan nilai dibuat sintetis hanya untuk UAT tampilan.',
    ];
    $details = fixtureDetails($input);
    $gross = '11184000.00';
    $deductions = '500000.00';
    $net = '10684000.00';
    $inputHash = hash('sha256', json_encode($input, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    $pdo->prepare(
        'INSERT INTO hr_payroll_periods(code,start_date,end_date,attendance_cutoff,payment_date,status,policy_id,version) VALUES (?,?,?,?,?,?,?,1)'
    )->execute([PERIOD_CODE, PERIOD_START, PERIOD_END, PERIOD_END, PERIOD_PAYMENT, 'finalized', $policy['id']]);
    $periodId = (int) $pdo->lastInsertId();

    $pdo->prepare(
        'INSERT INTO hr_payrolls(period_id,employee_id,gross,deductions,net,status,input_hash,calculated_at,finalized_at) VALUES (?,?,?,?,?,?,?,?,?)'
    )->execute([$periodId, $employee['id'], $gross, $deductions, $net, 'final', $inputHash, PERIOD_PAYMENT . ' 10:00:00', PERIOD_PAYMENT . ' 10:00:00']);
    $payrollId = (int) $pdo->lastInsertId();

    $insertDetail = $pdo->prepare(
        'INSERT INTO hr_payroll_details(payroll_id,component_id,source_type,source_id,description,quantity,rate,amount,metadata) VALUES (?,NULL,?,NULL,?,?,?,?,?)'
    );
    foreach ($details as $detail) {
        $insertDetail->execute([
            $payrollId,
            'uat_fixture',
            $detail['description'],
            $detail['quantity'],
            $detail['rate'],
            $detail['amount'],
            json_encode($detail['metadata'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    $source = ['fixture_key' => FIXTURE_KEY, 'input' => $input, 'details' => $details, 'input_hash' => $inputHash];
    $sourceJson = json_encode($source, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $sourceHash = hash('sha256', $sourceJson);
    $pdo->prepare(
        'INSERT INTO hr_payroll_input_snapshots(payroll_id,source,payload,source_hash,captured_at) VALUES (?,?,?,?,?)'
    )->execute([$payrollId, 'uat_synthetic_slip_fixture', $sourceJson, $sourceHash, PERIOD_PAYMENT . ' 10:00:00']);
    $inputSnapshotId = (int) $pdo->lastInsertId();

    $policySnapshot = [
        'fixture_key' => FIXTURE_KEY,
        'production_enabled' => false,
        'finalization_enabled' => false,
        'pph21_final' => false,
        'bpjs_final' => false,
        'note' => 'Policy sintetis untuk render UAT; bukan keputusan pajak, BPJS, atau finalisasi payroll.',
    ];
    $approvalSnapshot = [
        'fixture_key' => FIXTURE_KEY,
        'status' => 'not_a_real_approval',
        'request_id' => null,
        'decisions' => [],
        'note' => 'Tidak ada approval payroll yang dijalankan untuk fixture tampilan ini.',
    ];
    $finalHash = hash('sha256', json_encode([
        'fixture_key' => FIXTURE_KEY,
        'period_code' => PERIOD_CODE,
        'employee_number' => $employee['employee_number'],
        'source_hash' => $sourceHash,
        'gross' => $gross,
        'deductions' => $deductions,
        'net' => $net,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $correlationId = uuidV4();
    $timestamp = PERIOD_PAYMENT . ' 10:00:00';
    $pdo->prepare(
        'INSERT INTO hr_payroll_finalizations(period_id,actor_id,approval_request_id,policy_id,policy_version,policy_snapshot,source_snapshot_hash,approval_snapshot,final_hash,correlation_id,finalized_at,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $periodId,
        0,
        0,
        $policy['id'],
        $policy['version'],
        json_encode($policySnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $sourceHash,
        json_encode($approvalSnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $finalHash,
        $correlationId,
        $timestamp,
        $timestamp,
    ]);
    $finalizationId = (int) $pdo->lastInsertId();

    $snapshot = [
        'fixture_key' => FIXTURE_KEY,
        'fixture_notice' => 'Data sintetis untuk UAT lokal; bukan payroll, pajak, BPJS, atau pembayaran final.',
        'payroll' => [
            'id' => $payrollId,
            'period_id' => $periodId,
            'employee_id' => $employee['id'],
            'gross' => $gross,
            'deductions' => $deductions,
            'net' => $net,
            'status' => 'final',
            'input_hash' => $inputHash,
            'calculated_at' => $timestamp,
            'finalized_at' => $timestamp,
        ],
        'details' => $details,
        'policy' => $policySnapshot,
        'policy_version' => $policy['version'],
        'source' => $source,
        'approval' => $approvalSnapshot,
        'finalization_id' => $finalizationId,
    ];
    $snapshotJson = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $pdo->prepare(
        'INSERT INTO hr_payroll_slips(finalization_id,period_id,payroll_id,employee_id,gross,deductions,net,snapshot,slip_hash,source_snapshot_hash,status,finalized_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $finalizationId,
        $periodId,
        $payrollId,
        $employee['id'],
        $gross,
        $deductions,
        $net,
        $snapshotJson,
        hash('sha256', $snapshotJson),
        $sourceHash,
        'final',
        $timestamp,
    ]);
    $slipId = (int) $pdo->lastInsertId();

    registerFixture($pdo, ':period', 'payroll_period', $periodId);
    registerFixture($pdo, ':payroll', 'payroll', $payrollId);
    registerFixture($pdo, ':input-snapshot', 'payroll_input_snapshot', $inputSnapshotId);
    registerFixture($pdo, ':finalization', 'payroll_finalization', $finalizationId);
    registerFixture($pdo, ':slip', 'payroll_slip', $slipId);
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

echo "Fixture dibuat pada database development lokal.\n";
echo 'Periode UAT: ' . PERIOD_CODE . "\n";
echo "Slip ID: {$slipId}; payroll ID: {$payrollId}.\n";
echo "Tidak ada karyawan, assignment, approval, audit, policy, atau data payroll periode aktif yang diubah.\n";
echo "Finalisasi payroll aplikasi tetap nonaktif; baris ini hanya snapshot sintetis untuk render slip.\n";

/** @return array{apply:bool,cleanup:bool,confirm:?string} */
function parseOptions(array $argv): array
{
    $options = ['apply' => false, 'cleanup' => false, 'confirm' => null];
    foreach (array_slice($argv, 1) as $argument) {
        if ($argument === '--apply') {
            $options['apply'] = true;
        } elseif ($argument === '--cleanup') {
            $options['cleanup'] = true;
        } elseif (str_starts_with($argument, '--confirm=')) {
            $options['confirm'] = substr($argument, strlen('--confirm='));
        } else {
            throw new InvalidArgumentException('Opsi tidak dikenal: ' . $argument);
        }
    }
    if ($options['apply'] && $options['cleanup']) {
        throw new InvalidArgumentException('Pilih --apply atau --cleanup, bukan keduanya.');
    }
    return $options;
}

/** @return array{dsn:string,user:string,pass:string,host:string,name:string} */
function databaseConfig(): array
{
    $host = (string) ($_ENV['DB_HOST'] ?? '127.0.0.1');
    $port = (string) ($_ENV['DB_PORT'] ?? '3306');
    $name = (string) ($_ENV['DB_NAME'] ?? '');
    $user = (string) ($_ENV['DB_USER'] ?? '');
    $pass = (string) ($_ENV['DB_PASS'] ?? '');
    if ($name === '' || $user === '') {
        throw new RuntimeException('DB_NAME dan DB_USER harus tersedia di environment lokal.');
    }
    return [
        'dsn' => "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        'user' => $user,
        'pass' => $pass,
        'host' => $host,
        'name' => $name,
    ];
}

function assertLocalDatabase(array $config): void
{
    $host = strtolower((string) $config['host']);
    $name = strtolower((string) $config['name']);
    $environment = strtolower((string) ($_ENV['APP_ENV'] ?? $_ENV['ENVIRONMENT'] ?? ''));
    if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)
        || $name === 'testing_db'
        || str_contains($name, 'prod')
        || str_contains($name, 'production')
        || in_array($environment, ['prod', 'production'], true)) {
        throw new RuntimeException('Dibatalkan: fixture hanya boleh dipakai pada database development lokal yang diizinkan.');
    }
}

function assertSchema(PDO $pdo): void
{
    $required = [
        'hr_demo_fixture_registry', 'hr_employees', 'hr_payroll_policies', 'hr_payroll_periods',
        'hr_payrolls', 'hr_payroll_details', 'hr_payroll_input_snapshots',
        'hr_payroll_finalizations', 'hr_payroll_slips',
    ];
    $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');
    foreach ($required as $table) {
        $check->execute([$table]);
        if ((int) $check->fetchColumn() !== 1) {
            throw new RuntimeException('Schema belum lengkap untuk fixture slip UAT.');
        }
    }
}

function demoEmployee(PDO $pdo): array
{
    $statement = $pdo->prepare(
        "SELECT e.id,e.idAnggota,e.employee_number,e.employment_status,e.deleted_at
         FROM hr_demo_fixture_registry r JOIN hr_employees e ON e.id=r.entity_id
         WHERE r.fixture_key='DEMO-EMPLOYEE-EMPLOYEE' AND r.entity_type='employee' LIMIT 1"
    );
    $statement->execute();
    $employee = $statement->fetch();
    if (!is_array($employee)
        || !str_starts_with((string) $employee['employee_number'], 'UAT-')
        || (string) $employee['employment_status'] !== 'active'
        || $employee['deleted_at'] !== null
        || (int) $employee['idAnggota'] <= 0) {
        throw new RuntimeException('Akun employee sintetis bertanda UAT tidak ditemukan; tidak ada data yang diubah.');
    }
    return $employee;
}

function latestPolicy(PDO $pdo): array
{
    $policy = $pdo->query('SELECT id,version,config FROM hr_payroll_policies ORDER BY effective_from DESC,version DESC,id DESC LIMIT 1')->fetch();
    if (!is_array($policy)) {
        throw new RuntimeException('Policy payroll tidak ditemukan; tidak ada data yang diubah.');
    }
    $policy['config'] = json_decode((string) ($policy['config'] ?? '{}'), true) ?: [];
    return $policy;
}

function assertFinalizationStillDisabled(array $policy): void
{
    if (!empty($policy['config']['finalization_enabled']) || !empty($policy['config']['production_enabled'])) {
        throw new RuntimeException('Dibatalkan: policy aktif mengizinkan finalisasi/production; fixture display-only tidak boleh dibuat.');
    }
}

function assertPeriodAvailable(PDO $pdo, bool $lock = false): void
{
    $sql = 'SELECT id FROM hr_payroll_periods WHERE code=? OR (start_date<=? AND end_date>=?) LIMIT 1';
    if ($lock) {
        $sql .= ' FOR UPDATE';
    }
    $statement = $pdo->prepare($sql);
    $statement->execute([PERIOD_CODE, PERIOD_END, PERIOD_START]);
    if ($statement->fetch()) {
        throw new RuntimeException('Periode UAT khusus sudah dipakai atau bertumpang tindih; data tidak ditimpa.');
    }
}

function fixtureRegistry(PDO $pdo): array
{
    $statement = $pdo->prepare('SELECT fixture_key,entity_type,entity_id FROM hr_demo_fixture_registry WHERE fixture_key LIKE ? ORDER BY fixture_key');
    $statement->execute([FIXTURE_KEY . ':%']);
    return $statement->fetchAll();
}

function fixtureEmployeeFromRegistry(PDO $pdo, array $rows): array
{
    $expected = [':finalization', ':input-snapshot', ':payroll', ':period', ':slip'];
    $actual = array_map(static fn(array $row): string => substr((string) $row['fixture_key'], strlen(FIXTURE_KEY)), $rows);
    sort($expected);
    sort($actual);
    if ($actual !== $expected) {
        throw new RuntimeException('Registry fixture slip tidak lengkap; cleanup dibatalkan.');
    }
    $payrollId = 0;
    foreach ($rows as $row) {
        if (substr((string) $row['fixture_key'], strlen(FIXTURE_KEY)) === ':payroll') {
            $payrollId = (int) $row['entity_id'];
            break;
        }
    }
    $payroll = fetchById($pdo, 'hr_payrolls', $payrollId);
    $employeeId = (int) ($payroll['employee_id'] ?? 0);
    $statement = $pdo->prepare(
        "SELECT e.id,e.idAnggota,e.employee_number,e.employment_status,e.deleted_at
         FROM hr_demo_fixture_registry r JOIN hr_employees e ON e.id=r.entity_id
         WHERE r.entity_type='employee' AND r.fixture_key IN ('DEMO-EMPLOYEE-EMPLOYEE','DEMO-EMPLOYEE-BENDAHARA')
           AND e.id=? AND e.employee_number LIKE 'UAT-%' LIMIT 1"
    );
    $statement->execute([$employeeId]);
    $employee = $statement->fetch();
    if (!is_array($employee)
        || (string) $employee['employment_status'] !== 'active'
        || $employee['deleted_at'] !== null) {
        throw new RuntimeException('Owner fixture bukan karyawan demo UAT aktif; cleanup dibatalkan.');
    }
    return $employee;
}

function assertCompleteFixture(PDO $pdo, array $rows, array $employee): void
{
    $expected = [':finalization', ':input-snapshot', ':payroll', ':period', ':slip'];
    $actual = array_map(static fn(array $row): string => substr((string) $row['fixture_key'], strlen(FIXTURE_KEY)), $rows);
    sort($expected);
    sort($actual);
    if ($actual !== $expected) {
        throw new RuntimeException('Registry fixture slip tidak lengkap; tidak ada data yang diubah.');
    }
    $ids = [];
    foreach ($rows as $row) {
        $ids[substr((string) $row['fixture_key'], strlen(FIXTURE_KEY))] = (int) $row['entity_id'];
    }
    $period = fetchById($pdo, 'hr_payroll_periods', $ids[':period']);
    $payroll = fetchById($pdo, 'hr_payrolls', $ids[':payroll']);
    $finalization = fetchById($pdo, 'hr_payroll_finalizations', $ids[':finalization']);
    $slip = fetchById($pdo, 'hr_payroll_slips', $ids[':slip']);
    $input = fetchById($pdo, 'hr_payroll_input_snapshots', $ids[':input-snapshot']);
    if (($period['code'] ?? null) !== PERIOD_CODE
        || (int) ($payroll['period_id'] ?? 0) !== $ids[':period']
        || (int) ($payroll['employee_id'] ?? 0) !== (int) $employee['id']
        || (int) ($finalization['period_id'] ?? 0) !== $ids[':period']
        || (int) ($slip['finalization_id'] ?? 0) !== $ids[':finalization']
        || (int) ($slip['payroll_id'] ?? 0) !== $ids[':payroll']
        || (int) ($slip['employee_id'] ?? 0) !== (int) $employee['id']
        || (int) ($input['payroll_id'] ?? 0) !== $ids[':payroll']) {
        throw new RuntimeException('Data fixture tidak lagi sesuai registry; tidak ada data yang diubah.');
    }
}

function fetchById(PDO $pdo, string $table, int $id): array
{
    if (!in_array($table, ['hr_payroll_periods', 'hr_payrolls', 'hr_payroll_finalizations', 'hr_payroll_slips', 'hr_payroll_input_snapshots'], true)) {
        throw new InvalidArgumentException('Tabel tidak diizinkan.');
    }
    $statement = $pdo->prepare("SELECT * FROM `{$table}` WHERE id=? LIMIT 1");
    $statement->execute([$id]);
    return $statement->fetch() ?: [];
}

function registerFixture(PDO $pdo, string $suffix, string $type, int $id): void
{
    $pdo->prepare('INSERT INTO hr_demo_fixture_registry(fixture_key,entity_type,entity_id) VALUES (?,?,?)')
        ->execute([FIXTURE_KEY . $suffix, $type, $id]);
}

function fixtureDetails(array $input): array
{
    $paidMinutes = (int) $input['paid_minutes'];
    $targetMinutes = (int) $input['target_minutes'];
    $baseAmount = 8160000.00;
    $monthlyBase = 8500000.00;
    $attendanceDays = (int) $input['validated_attendance_days'];
    $overtimeHours = (int) $input['previous_month_overtime_hours'];
    $overtimePeriod = $input['previous_month_overtime_period'];

    return [
        fixtureDetail('base_salary', 'Gaji Pokok UAT', $paidMinutes, $monthlyBase, $paidMinutes, $monthlyBase, $baseAmount, [
            'formula_type' => 'protected_base_salary', 'classification' => 'earning', 'treatment' => 'employee_earning',
            'monthly_nominal' => $monthlyBase, 'quantity' => $paidMinutes, 'target_quantity' => $targetMinutes, 'unit' => 'menit',
            'source_code' => 'uat_paid_minutes', 'source_status' => 'synthetic fixture', 'source_period' => [PERIOD_START, PERIOD_END], 'cutoff' => PERIOD_END,
        ]),
        fixtureDetail('position_allowance', 'Tunjangan Jabatan UAT', 1, 15, 15, $baseAmount, 1224000.00, [
            'formula_type' => 'protected_position_allowance', 'classification' => 'earning', 'treatment' => 'employee_earning',
            'rate' => 15, 'base_component_code' => 'base_salary', 'base_amount' => $baseAmount,
            'source_code' => 'uat_employee_assignment', 'source_status' => 'synthetic fixture', 'source_period' => [PERIOD_START, PERIOD_END], 'cutoff' => PERIOD_START,
        ]),
        fixtureDetail('attendance_allowance', 'Tunjangan Kehadiran UAT', 1, 50000, $attendanceDays, 50000, 1000000.00, [
            'formula_type' => 'protected_attendance_allowance', 'classification' => 'earning', 'treatment' => 'employee_earning',
            'rate' => 50000, 'quantity' => $attendanceDays, 'unit' => 'hari',
            'source_code' => 'uat_validated_attendance_days', 'source_status' => 'synthetic fixture', 'source_period' => [PERIOD_START, PERIOD_END], 'cutoff' => PERIOD_END,
        ]),
        fixtureDetail('overtime_rate', 'Tarif Lembur UAT', 1, 75000, $overtimeHours, 75000, 300000.00, [
            'formula_type' => 'protected_overtime_rate', 'classification' => 'earning', 'treatment' => 'employee_earning',
            'rate' => 75000, 'quantity' => $overtimeHours, 'unit' => 'jam',
            'source_code' => 'uat_approved_overtime', 'source_status' => 'synthetic fixture', 'source_period' => $overtimePeriod, 'cutoff' => '1980-01-15',
        ]),
        fixtureDetail('uat_tax_deduction', 'Potongan pajak simulasi UAT', 1, 500000, 1, 500000, 500000.00, [
            'formula_type' => 'uat_fixture_amount', 'formula' => 'Nominal simulasi UAT; bukan perhitungan pajak final.',
            'classification' => 'deduction', 'treatment' => 'employee_deduction', 'include_in_gross_up' => true,
            'source_code' => 'uat_tax_fixture', 'source_status' => 'synthetic fixture', 'source_period' => [PERIOD_START, PERIOD_END], 'cutoff' => PERIOD_PAYMENT,
        ]),
        fixtureDetail('uat_gross_up', 'Pengganti potongan simulasi UAT (gross-up)', 1, 500000, 1, 500000, 500000.00, [
            'formula_type' => 'gross_up', 'classification' => 'gross_up', 'treatment' => 'employee_earning',
            'included_deductions' => ['uat_tax_deduction'],
            'source_code' => 'uat_post_ter_offset_fixture', 'source_status' => 'synthetic fixture', 'source_period' => [PERIOD_START, PERIOD_END], 'cutoff' => PERIOD_PAYMENT,
        ]),
        fixtureDetail('uat_employer_contribution', 'Kontribusi perusahaan simulasi UAT', 1, 3, 1, 3, 244800.00, [
            'formula_type' => 'percentage', 'classification' => 'employer_contribution', 'treatment' => 'employer_contribution',
            'rate' => 3, 'base_component_code' => 'base_salary', 'base_amount' => $baseAmount,
            'source_code' => 'uat_employer_contribution_fixture', 'source_status' => 'synthetic fixture', 'source_period' => [PERIOD_START, PERIOD_END], 'cutoff' => PERIOD_START,
        ]),
    ];
}

function fixtureDetail(string $code, string $description, int $quantity, float $rate, float $traceQuantity, float $traceRate, float $amount, array $metadata): array
{
    $metadata['component_code'] = $code;
    $metadata['component_name'] = $description;
    $metadata['source_hash'] = hash('sha256', json_encode([
        'fixture_key' => FIXTURE_KEY,
        'component_code' => $code,
        'quantity' => $traceQuantity,
        'amount' => $amount,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return [
        'description' => $description,
        'quantity' => $quantity,
        'rate' => $rate,
        'amount' => $amount,
        'metadata' => $metadata,
    ];
}

function cleanupFixture(PDO $pdo, array $employee): void
{
    $pdo->beginTransaction();
    try {
        $rows = fixtureRegistry($pdo);
        if ($rows === []) {
            $pdo->rollBack();
            echo "Fixture tidak ada; tidak ada data yang dihapus.\n";
            return;
        }
        assertCompleteFixture($pdo, $rows, $employee);
        $ids = [];
        foreach ($rows as $row) {
            $ids[substr((string) $row['fixture_key'], strlen(FIXTURE_KEY))] = (int) $row['entity_id'];
        }
        $payrollId = $ids[':payroll'];
        $periodId = $ids[':period'];
        $statement = $pdo->prepare("SELECT COUNT(*) FROM hr_payroll_details WHERE payroll_id=? AND (source_type IS NULL OR source_type<>'uat_fixture')");
        $statement->execute([$payrollId]);
        if ((int) $statement->fetchColumn() !== 0) {
            throw new RuntimeException('Ada detail non-fixture pada payroll target; cleanup dibatalkan.');
        }
        $statement = $pdo->prepare('SELECT COUNT(*) FROM hr_payroll_slips WHERE period_id=? AND id<>?');
        $statement->execute([$periodId, $ids[':slip']]);
        if ((int) $statement->fetchColumn() !== 0) {
            throw new RuntimeException('Ada slip lain pada periode fixture; cleanup dibatalkan.');
        }
        $statement = $pdo->prepare('SELECT COUNT(*) FROM hr_payrolls WHERE period_id=? AND id<>?');
        $statement->execute([$periodId, $payrollId]);
        if ((int) $statement->fetchColumn() !== 0) {
            throw new RuntimeException('Ada payroll lain pada periode fixture; cleanup dibatalkan.');
        }
        $pdo->prepare('DELETE FROM hr_payroll_slips WHERE id=?')->execute([$ids[':slip']]);
        $pdo->prepare('DELETE FROM hr_payroll_finalizations WHERE id=?')->execute([$ids[':finalization']]);
        $pdo->prepare('DELETE FROM hr_payroll_details WHERE payroll_id=? AND source_type=?')->execute([$payrollId, 'uat_fixture']);
        $pdo->prepare('DELETE FROM hr_payroll_input_snapshots WHERE id=? AND payroll_id=?')->execute([$ids[':input-snapshot'], $payrollId]);
        $pdo->prepare('DELETE FROM hr_payrolls WHERE id=? AND period_id=? AND employee_id=?')->execute([$payrollId, $periodId, $employee['id']]);
        $pdo->prepare('DELETE FROM hr_payroll_periods WHERE id=? AND code=?')->execute([$periodId, PERIOD_CODE]);
        $pdo->prepare('DELETE FROM hr_demo_fixture_registry WHERE fixture_key LIKE ?')->execute([FIXTURE_KEY . ':%']);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
    echo "Fixture sintetis dihapus; karyawan demo dan data lain tidak disentuh.\n";
}

function uuidV4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
}
