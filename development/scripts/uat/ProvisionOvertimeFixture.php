<?php

declare(strict_types=1);

/**
 * Provision one idempotent local-only UAT fixture for the overtime browser scope.
 *
 * Run after ProvisionUatFixtures.php:
 *   php development/scripts/uat/ProvisionOvertimeFixture.php
 *   php development/scripts/uat/ProvisionOvertimeFixture.php --apply --confirm=UAT-OVERTIME-APPLY
 *
 * The fixture is intentionally retained in development for approval traceability.
 * It never runs against a non-local database.
 */

use Dotenv\Dotenv;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$root = dirname(__DIR__, 3);
Dotenv::createImmutable($root)->safeLoad();

$apply = in_array('--apply', $argv, true);
$confirm = null;
foreach ($argv as $argument) {
    if (str_starts_with($argument, '--confirm=')) {
        $confirm = substr($argument, strlen('--confirm='));
    }
}

$config = [
    'host' => (string) ($_ENV['DB_HOST'] ?? '127.0.0.1'),
    'port' => (string) ($_ENV['DB_PORT'] ?? '3306'),
    'name' => (string) ($_ENV['DB_NAME'] ?? ''),
    'user' => (string) ($_ENV['DB_USER'] ?? ''),
    'pass' => (string) ($_ENV['DB_PASS'] ?? ''),
];

if (!$apply) {
    echo "Mode: dry-run\n";
    echo "Fixture: UAT-OT-20260820 / UAT-EMPLOYEE / attendance 120 menit\n";
    echo "Gunakan --apply --confirm=UAT-OVERTIME-APPLY hanya pada database localhost.\n";
    exit(0);
}

if ($confirm !== 'UAT-OVERTIME-APPLY') {
    throw new RuntimeException('Apply membutuhkan --confirm=UAT-OVERTIME-APPLY.');
}
if (!in_array(strtolower($config['host']), ['localhost', '127.0.0.1', '::1'], true)) {
    throw new RuntimeException('Dibatalkan: fixture lembur hanya boleh ke localhost.');
}
if ($config['name'] === '' || $config['user'] === '') {
    throw new RuntimeException('DB_NAME dan DB_USER wajib tersedia di .env.');
}
if (preg_match('/prod|production/i', $config['name'])) {
    throw new RuntimeException('Dibatalkan: nama database terlihat seperti production.');
}

$pdo = new PDO(
    "mysql:host={$config['host']};port={$config['port']};dbname={$config['name']};charset=utf8mb4",
    $config['user'],
    $config['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$requiredTables = ['anggota', 'hr_employees', 'hr_work_schedules', 'hr_attendances', 'hr_attendance_logs', 'hr_overtime_orders'];
$checkTable = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
foreach ($requiredTables as $table) {
    $checkTable->execute([$table]);
    if ($checkTable->fetchColumn() === false) {
        throw new RuntimeException("Schema belum siap: tabel {$table} tidak ditemukan.");
    }
}

$employee = $pdo->prepare(
    "SELECT e.id, e.idAnggota FROM hr_employees e
     JOIN anggota a ON a.idAnggota = e.idAnggota
     WHERE a.nomorPekerja = 'UAT-EMPLOYEE' AND e.deleted_at IS NULL AND e.employment_status = 'active' LIMIT 1"
);
$employee->execute();
$employee = $employee->fetch();
if (!is_array($employee)) {
    throw new RuntimeException('Fixture UAT-EMPLOYEE belum tersedia. Jalankan ProvisionUatFixtures.php terlebih dahulu.');
}

$schedule = $pdo->query("SELECT id FROM hr_work_schedules WHERE code = 'NORMAL-0800' AND active = 1 AND deleted_at IS NULL LIMIT 1")->fetchColumn();
$workDate = '2026-08-20';
$orderNumber = 'UAT-OT-20260820';

$pdo->beginTransaction();
try {
    $orderStatement = $pdo->prepare('SELECT id FROM hr_overtime_orders WHERE order_number = ? LIMIT 1');
    $orderStatement->execute([$orderNumber]);
    $orderId = $orderStatement->fetchColumn();
    if ($orderId === false) {
        $insertOrder = $pdo->prepare(
            'INSERT INTO hr_overtime_orders (order_number, employee_id, work_date, description, issued_by, status)
             VALUES (?, ?, ?, ?, ?, \'active\')'
        );
        $insertOrder->execute([$orderNumber, (int) $employee['id'], $workDate, 'UAT lembur browser: penyelesaian pekerjaan akhir bulan', 1]);
        $orderId = (int) $pdo->lastInsertId();
    } else {
        $orderId = (int) $orderId;
    }

    $attendanceStatement = $pdo->prepare('SELECT id FROM hr_attendances WHERE employee_id = ? AND work_date = ? LIMIT 1');
    $attendanceStatement->execute([(int) $employee['id'], $workDate]);
    $attendanceId = $attendanceStatement->fetchColumn();
    if ($attendanceId === false) {
        $insertAttendance = $pdo->prepare(
            'INSERT INTO hr_attendances
             (employee_id, work_date, schedule_id, schedule_snapshot, scheduled_start_at, scheduled_end_at,
              break_minutes, check_in_at, check_out_at, status, work_minutes, effective_work_minutes,
              overtime_evidence_minutes, calculation_version)
             VALUES (?, ?, ?, ?, ?, ?, 60, ?, ?, \'present\', 600, 600, 120, \'uat-v1\')'
        );
        $insertAttendance->execute([
            (int) $employee['id'], $workDate, $schedule ?: null,
            json_encode(['code' => 'NORMAL-0800', 'source' => 'uat-fixture'], JSON_UNESCAPED_UNICODE),
            "$workDate 08:00:00", "$workDate 17:00:00", "$workDate 08:00:00", "$workDate 19:00:00",
        ]);
        $attendanceId = (int) $pdo->lastInsertId();
    } else {
        $attendanceId = (int) $attendanceId;
    }

    $logStatement = $pdo->prepare('SELECT COUNT(*) FROM hr_attendance_logs WHERE attendance_id = ? AND source = \'uat_fixture\'');
    $logStatement->execute([$attendanceId]);
    if ((int) $logStatement->fetchColumn() === 0) {
        $insertLog = $pdo->prepare(
            'INSERT INTO hr_attendance_logs
             (attendance_id, event, server_at, source, actor_id, metadata)
             VALUES (?, ?, ?, \'uat_fixture\', ?, ?)'
        );
        $metadata = json_encode(['fixture' => 'UAT-OT-20260820'], JSON_UNESCAPED_UNICODE);
        $insertLog->execute([$attendanceId, 'check_in', "$workDate 08:00:00", (int) $employee['idAnggota'], $metadata]);
        $insertLog->execute([$attendanceId, 'check_out', "$workDate 19:00:00", (int) $employee['idAnggota'], $metadata]);
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}

echo "Fixture lembur berhasil dipastikan.\n";
echo "Employee ID: " . (int) $employee['id'] . "\n";
echo "Order ID: " . (int) $orderId . " ($orderNumber)\n";
echo "Attendance ID: " . (int) $attendanceId . " ($workDate, 120 menit bukti)\n";
echo "Data sintetis dipertahankan di development untuk traceability.\n";
