<?php

declare(strict_types=1);

/**
 * Provision a marked payroll review fixture for Rencana 22 on a disposable
 * local database. It is idempotent and never changes attendance/source rows.
 */

$options = parseOptions($argv);
$config = databaseConfig();

if (!$options['apply']) {
    echo "Mode: dry-run\n";
    echo 'Database: ' . $config['name'] . " (tidak ada perubahan)\n";
    echo "Gunakan --apply --confirm=UAT-22-PAYROLL-APPLY hanya pada testing_db localhost.\n";
    exit(0);
}

if ($options['confirm'] !== 'UAT-22-PAYROLL-APPLY') {
    throw new RuntimeException('Apply membutuhkan --confirm=UAT-22-PAYROLL-APPLY.');
}
if (!in_array(strtolower($config['host']), ['localhost', '127.0.0.1', '::1'], true)) {
    throw new RuntimeException('Fixture payroll hanya boleh dibuat di localhost.');
}
if (strtolower($config['name']) !== 'testing_db') {
    throw new RuntimeException('Fixture payroll hanya boleh dibuat pada database testing_db.');
}

$pdo = new PDO(
    $config['dsn'],
    $config['user'],
    $config['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$pdo->beginTransaction();
try {
    $basePolicy = $pdo->query("SELECT config FROM hr_payroll_policies WHERE code='draft-default' ORDER BY id LIMIT 1")->fetch();
    if (!$basePolicy) {
        throw new RuntimeException('Policy draft-default tidak ditemukan.');
    }
    $policyConfig = json_decode((string) ($basePolicy['config'] ?? '{}'), true) ?: [];
    $policyConfig['bpjs'] = array_replace(is_array($policyConfig['bpjs'] ?? null) ? $policyConfig['bpjs'] : [], [
        'enabled' => true,
        'health_employee_rate' => 1.0,
        'health_wage_cap' => 12000000,
        'jht_employee_rate' => 2.0,
        'jp_employee_rate' => 1.0,
    ]);
    $uatPolicy = $pdo->query("SELECT id FROM hr_payroll_policies WHERE code='UAT-22-BPJS' ORDER BY id LIMIT 1")->fetchColumn();
    if ($uatPolicy === false) {
        $insertPolicy = $pdo->prepare('INSERT INTO hr_payroll_policies (code,version,effective_from,config) VALUES (?,?,?,?)');
        $insertPolicy->execute(['UAT-22-BPJS', 1, '2026-09-01', json_encode($policyConfig, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
        $uatPolicy = (int) $pdo->lastInsertId();
    } else {
        $updatePolicy = $pdo->prepare('UPDATE hr_payroll_policies SET config=? WHERE id=?');
        $updatePolicy->execute([json_encode($policyConfig, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), (int) $uatPolicy]);
    }
    $policy = (int) $uatPolicy;

    $periodCode = 'UAT-22-PAYROLL-202609';
    $periodStatement = $pdo->prepare('SELECT id FROM hr_payroll_periods WHERE code=? LIMIT 1');
    $periodStatement->execute([$periodCode]);
    $periodId = $periodStatement->fetchColumn();
    if ($periodId === false) {
        $insertPeriod = $pdo->prepare(
            'INSERT INTO hr_payroll_periods (code,start_date,end_date,attendance_cutoff,payment_date,status,policy_id,version)
             VALUES (?,?,?,?,?,?,?,?)'
        );
        $insertPeriod->execute([$periodCode, '2026-09-01', '2026-09-30', '2026-09-25', '2026-10-05', 'review', (int) $policy, 1]);
        $periodId = (int) $pdo->lastInsertId();
    } else {
        $periodId = (int) $periodId;
        $updatePeriodPolicy = $pdo->prepare('UPDATE hr_payroll_periods SET policy_id=? WHERE id=? AND status NOT IN (\'final\',\'locked\')');
        $updatePeriodPolicy->execute([$policy, $periodId]);
    }

    $employees = $pdo->query(
        "SELECT id,employee_number FROM hr_employees WHERE employee_number LIKE 'UAT-EMP-%' AND deleted_at IS NULL ORDER BY id"
    )->fetchAll();
    if ($employees === []) {
        throw new RuntimeException('Akun/employee UAT belum diprovision.');
    }

    $existingPayroll = $pdo->prepare('SELECT id FROM hr_payrolls WHERE period_id=? AND employee_id=? LIMIT 1');
    $insertPayroll = $pdo->prepare(
        'INSERT INTO hr_payrolls (period_id,employee_id,gross,deductions,net,status,input_hash,calculated_at)
         VALUES (?,?,?,?,?,?,?,?)'
    );
    $insertDetail = $pdo->prepare(
        'INSERT INTO hr_payroll_details (payroll_id,source_type,description,quantity,rate,amount,metadata)
         VALUES (?,?,?,?,?,?,?)'
    );
    $insertSnapshot = $pdo->prepare(
        'INSERT INTO hr_payroll_input_snapshots (payroll_id,source,payload,source_hash,captured_at)
         VALUES (?,?,?,?,?)'
    );
    $updatePayroll = $pdo->prepare('UPDATE hr_payrolls SET gross=?,deductions=?,net=?,input_hash=?,calculated_at=? WHERE id=? AND status NOT IN (\'final\',\'locked\')');
    $findSnapshot = $pdo->prepare('SELECT id FROM hr_payroll_input_snapshots WHERE payroll_id=? AND source=\'employee_compensation\' ORDER BY id LIMIT 1');
    $updateSnapshot = $pdo->prepare('UPDATE hr_payroll_input_snapshots SET payload=?,source_hash=?,captured_at=? WHERE id=?');
    $updateSalaryDetail = $pdo->prepare("UPDATE hr_payroll_details SET rate=?,amount=? WHERE payroll_id=? AND source_type='demo_salary'");
    $updateDeductionDetail = $pdo->prepare("UPDATE hr_payroll_details SET rate=?,amount=? WHERE payroll_id=? AND source_type='bpjs_health_employee'");
    $now = date('Y-m-d H:i:s');
    $created = 0;
    $updated = 0;
    foreach ($employees as $employee) {
        $existingPayroll->execute([$periodId, (int) $employee['id']]);
        $payrollId = $existingPayroll->fetchColumn();
        $baseSalary = 5000000.00;
        $gross = round($baseSalary * 9600 / 10380, 2);
        $deductions = 60000.00;
        $net = $gross - $deductions;
        $payload = [
            'fixture' => 'UAT-22',
            'paid_minutes' => 9600,
            'paid_minutes_target' => 10380,
            'attendance_minutes' => 9600,
            'compensation_items' => [[
                'component_code' => 'UAT-22-SALARY',
                'component_name' => 'UAT-22 salary source',
                'category' => 'base_salary',
                'type' => 'earning',
                'amount' => $baseSalary,
                'taxable' => 1,
                'calculation_basis' => 'monthly',
                'treatment' => 'employee_earning',
            ], [
                'component_code' => 'UAT-22-DEDUCTION',
                'component_name' => 'UAT-22 deduction source',
                'category' => 'deduction',
                'type' => 'deduction',
                'amount' => $deductions,
                'taxable' => 0,
                'calculation_basis' => 'one_off',
                'treatment' => 'employee_deduction',
            ]],
        ];
        $inputHash = hash('sha256', json_encode([$periodId, $employee['id'], $payload], JSON_THROW_ON_ERROR));
        $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR);
        if ($payrollId === false) {
            $insertPayroll->execute([$periodId, (int) $employee['id'], $gross, $deductions, $net, 'draft', $inputHash, $now]);
            $payrollId = (int) $pdo->lastInsertId();
            $insertDetail->execute([$payrollId, 'demo_salary', 'UAT-22 salary source', 1, $baseSalary, $baseSalary, json_encode(['fixture' => 'UAT-22'])]);
            $insertDetail->execute([$payrollId, 'bpjs_health_employee', 'UAT-22 deduction source', 1, $deductions, -$deductions, json_encode(['fixture' => 'UAT-22'])]);
            $insertSnapshot->execute([$payrollId, 'employee_compensation', $payloadJson, $inputHash, $now]);
            $created++;
        } else {
            $payrollId = (int) $payrollId;
            $updatePayroll->execute([$gross, $deductions, $net, $inputHash, $now, $payrollId]);
            $updateSalaryDetail->execute([$baseSalary, $baseSalary, $payrollId]);
            $updateDeductionDetail->execute([$deductions, -$deductions, $payrollId]);
            $findSnapshot->execute([$payrollId]);
            $snapshotId = $findSnapshot->fetchColumn();
            if ($snapshotId === false) {
                $insertSnapshot->execute([$payrollId, 'employee_compensation', $payloadJson, $inputHash, $now]);
            } else {
                $updateSnapshot->execute([$payloadJson, $inputHash, $now, (int) $snapshotId]);
            }
            $updated++;
        }
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

echo "Fixture payroll Rencana 22 berhasil dipastikan.\n";
echo "Period ID: {$periodId}\n";
echo "Payroll baru: {$created}; diperbarui: {$updated}\n";
echo "Attendance/source rows tidak diubah.\n";

/** @return array{apply:bool,confirm:?string} */
function parseOptions(array $argv): array
{
    $confirm = null;
    foreach ($argv as $argument) {
        if (str_starts_with($argument, '--confirm=')) {
            $confirm = substr($argument, strlen('--confirm='));
        }
    }
    return ['apply' => in_array('--apply', $argv, true), 'confirm' => $confirm];
}

/** @return array{dsn:string,user:string,pass:string,name:string,host:string} */
function databaseConfig(): array
{
    $value = static fn(string $key, string $default = ''): string => (string) (getenv($key) ?: ($_ENV[$key] ?? $default));
    $host = $value('DB_HOST', '127.0.0.1');
    $port = $value('DB_PORT', '3306');
    $name = $value('DB_NAME');
    $user = $value('DB_USER');
    $pass = $value('DB_PASS');
    if ($name === '' || $user === '') {
        throw new RuntimeException('DB_NAME dan DB_USER wajib tersedia.');
    }
    return [
        'dsn' => "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        'user' => $user,
        'pass' => $pass,
        'name' => $name,
        'host' => $host,
    ];
}
