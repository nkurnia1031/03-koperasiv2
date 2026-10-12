<?php

declare(strict_types=1);

/**
 * Create one synthetic, auditable attendance source for PAYROLL-COMP-27E.
 *
 * Dry-run by default. Apply only to a local development database with:
 *   php development/scripts/uat/ProvisionPayroll27EAttendanceFixture.php --apply --confirm=PAYROLL-COMP-27E-ATTENDANCE
 *
 * The seed starts as invalid and must be explicitly restored to accepted in the
 * HRD attendance UI before it can feed payroll. Existing attendance is never
 * overwritten.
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

$host = (string) ($_ENV['DB_HOST'] ?? '127.0.0.1');
$port = (string) ($_ENV['DB_PORT'] ?? '3306');
$database = (string) ($_ENV['DB_NAME'] ?? '');
$user = (string) ($_ENV['DB_USER'] ?? '');
$password = (string) ($_ENV['DB_PASS'] ?? '');

if (!in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
    throw new RuntimeException('Fixture ini hanya boleh berjalan pada database localhost.');
}
if ($database === '' || $user === '') {
    throw new RuntimeException('DB_NAME dan DB_USER wajib tersedia di .env.');
}
if (strtolower($database) === 'testing_db' || preg_match('/prod|production/i', $database)) {
    throw new RuntimeException('Database target tidak diizinkan untuk fixture UAT ini.');
}
if (in_array(strtolower((string) ($_ENV['APP_ENV'] ?? $_ENV['ENVIRONMENT'] ?? '')), ['prod', 'production'], true)) {
    throw new RuntimeException('Environment production tidak diizinkan untuk fixture UAT ini.');
}

$employeeNumber = 'UAT-EMPLOYEE';
$workDate = '2026-10-12';
$periodCode = 'UAT-PAYROLL-COMP-27E-2026-10';
$fixtureVersion = 'uat-payroll-component-v1';
$fixtureTag = 'PAYROLL-COMP-27E';

if (!$apply) {
    echo "Mode: dry-run (database tidak diubah)\n";
    echo "Scope: satu absensi sintetis UAT pada {$workDate}, status awal invalid sampai dipulihkan lewat UI\n";
    echo "Apply: --apply --confirm=PAYROLL-COMP-27E-ATTENDANCE\n";
    exit(0);
}
if ($confirm !== 'PAYROLL-COMP-27E-ATTENDANCE') {
    throw new RuntimeException('Apply membutuhkan --confirm=PAYROLL-COMP-27E-ATTENDANCE.');
}

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$requiredTables = [
    'anggota', 'hr_employees', 'hr_employee_assignments', 'hr_payroll_periods',
    'hr_attendances', 'hr_attendance_logs', 'hr_attendance_reviews',
    'hr_business_trips', 'hr_leave_days', 'hr_leave_requests', 'hr_holidays',
];
$tableCheck = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1');
foreach ($requiredTables as $table) {
    $tableCheck->execute([$table]);
    if ($tableCheck->fetchColumn() === false) {
        throw new RuntimeException('Schema belum lengkap untuk fixture attendance PAYROLL-COMP-27E.');
    }
}

$periodQuery = $pdo->prepare(
    'SELECT id, status FROM hr_payroll_periods WHERE code=? AND start_date<=? AND end_date>=? LIMIT 1'
);
$periodQuery->execute([$periodCode, $workDate, $workDate]);
$period = $periodQuery->fetch();
if (!is_array($period) || $period['status'] !== 'draft') {
    throw new RuntimeException('Periode UAT yang sesuai harus ada dan tetap berstatus draft.');
}

$employeeQuery = $pdo->prepare(
    "SELECT e.id, e.idAnggota FROM hr_employees e
     JOIN anggota a ON a.idAnggota=e.idAnggota
     WHERE a.nomorPekerja=? AND e.deleted_at IS NULL AND e.employment_status='active' LIMIT 1"
);
$employeeQuery->execute([$employeeNumber]);
$employee = $employeeQuery->fetch();
if (!is_array($employee)) {
    throw new RuntimeException('Profil karyawan sintetis UAT belum tersedia.');
}

$existingQuery = $pdo->prepare(
    'SELECT id, calculation_version FROM hr_attendances WHERE employee_id=? AND work_date=? LIMIT 1'
);
$existingQuery->execute([(int) $employee['id'], $workDate]);
$existing = $existingQuery->fetch();
if (is_array($existing)) {
    if ((string) $existing['calculation_version'] === $fixtureVersion) {
        echo "Fixture sudah ada; tidak ada data yang ditimpa.\n";
        exit(0);
    }
    throw new RuntimeException('Absensi pada tanggal fixture sudah ada dan bukan milik fixture ini; data tidak diubah.');
}

$tripQuery = $pdo->prepare(
    "SELECT 1 FROM hr_business_trips
     WHERE employee_id=? AND status IN ('approved','ongoing','awaiting_settlement','completed','settled')
       AND start_date<=? AND end_date>=? LIMIT 1"
);
$tripQuery->execute([(int) $employee['id'], $workDate, $workDate]);
if ($tripQuery->fetchColumn() !== false) {
    throw new RuntimeException('Tanggal fixture bertabrakan dengan perjalanan dinas aktif.');
}

$leaveQuery = $pdo->prepare(
    "SELECT 1 FROM hr_leave_days ld JOIN hr_leave_requests lr ON lr.id=ld.request_id
     WHERE lr.employee_id=? AND lr.status='approved' AND ld.leave_date=? LIMIT 1"
);
$leaveQuery->execute([(int) $employee['id'], $workDate]);
if ($leaveQuery->fetchColumn() !== false) {
    throw new RuntimeException('Tanggal fixture bertabrakan dengan cuti yang disetujui.');
}

$holidayQuery = $pdo->prepare(
    "SELECT 1 FROM hr_holidays
     WHERE holiday_date=? AND active=1 AND deleted_at IS NULL
       AND day_type IN ('national_holiday','collective_leave') LIMIT 1"
);
$holidayQuery->execute([$workDate]);
if ($holidayQuery->fetchColumn() !== false) {
    throw new RuntimeException('Tanggal fixture bertabrakan dengan hari libur.');
}

$scheduleQuery = $pdo->prepare(
    "SELECT s.id, s.code, s.start_time, s.end_time, s.break_minutes
     FROM hr_employee_assignments x
     LEFT JOIN hr_work_schedules s ON s.id=x.schedule_id AND s.active=1 AND s.deleted_at IS NULL
     WHERE x.employee_id=? AND x.effective_from<=?
       AND (x.effective_until IS NULL OR x.effective_until>=?)
     ORDER BY x.effective_from DESC, x.id DESC LIMIT 1"
);
$scheduleQuery->execute([(int) $employee['id'], $workDate, $workDate]);
$schedule = $scheduleQuery->fetch() ?: null;
$scheduleId = isset($schedule['id']) ? (int) $schedule['id'] : null;
$snapshot = [
    'code' => (string) ($schedule['code'] ?? 'NORMAL-0800'),
    'source' => 'uat_fixture',
    'fixture' => $fixtureTag,
    'start_time' => (string) ($schedule['start_time'] ?? '08:00:00'),
    'end_time' => (string) ($schedule['end_time'] ?? '17:00:00'),
    'break_minutes' => (int) ($schedule['break_minutes'] ?? 60),
];

$pdo->beginTransaction();
try {
    $insertAttendance = $pdo->prepare(
        'INSERT INTO hr_attendances
         (employee_id, work_date, schedule_id, schedule_snapshot, scheduled_start_at, scheduled_end_at,
          break_minutes, check_in_at, check_out_at, status, work_minutes, effective_work_minutes,
          overtime_evidence_minutes, calculation_version)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'present\', 480, 480, 0, ?)'
    );
    $insertAttendance->execute([
        (int) $employee['id'], $workDate, $scheduleId, json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $workDate . ' 08:00:00', $workDate . ' 17:00:00', (int) $snapshot['break_minutes'],
        $workDate . ' 08:00:00', $workDate . ' 17:00:00', $fixtureVersion,
    ]);
    $attendanceId = (int) $pdo->lastInsertId();

    $metadata = json_encode(['fixture' => $fixtureTag, 'synthetic' => true], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $insertLog = $pdo->prepare(
        'INSERT INTO hr_attendance_logs (attendance_id,event,server_at,source,actor_id,metadata)
         VALUES (?, ?, ?, \'uat_fixture\', ?, ?)'
    );
    $insertLog->execute([$attendanceId, 'check_in', $workDate . ' 08:00:00', (int) $employee['idAnggota'], $metadata]);
    $insertLog->execute([$attendanceId, 'check_out', $workDate . ' 17:00:00', (int) $employee['idAnggota'], $metadata]);

    $insertReview = $pdo->prepare(
        "INSERT INTO hr_attendance_reviews (attendance_id,validity_status,reason,reviewed_by,reviewed_at,created_at)
         VALUES (?, 'invalid', ?, NULL, NULL, CURRENT_TIMESTAMP)"
    );
    $insertReview->execute([$attendanceId, 'Fixture UAT menunggu pemeriksaan keabsahan melalui HRD.']);
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

echo "Absensi sintetis PAYROLL-COMP-27E berhasil dibuat dan menunggu pemulihan eksplisit ke Diterima di UI HRD.\n";
echo "Tanggal sumber: {$workDate}; status keabsahan awal: invalid; menit kerja: 480.\n";
