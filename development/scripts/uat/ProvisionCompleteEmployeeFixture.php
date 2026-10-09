<?php

declare(strict_types=1);

/**
 * Seed one fully connected, synthetic HRIS employee for local UAT.
 *
 * Default mode is dry-run. Applying requires:
 *   php development/scripts/uat/ProvisionCompleteEmployeeFixture.php --apply --confirm=UAT-COMPLETE-EMPLOYEE-APPLY
 *
 * This script never targets testing_db, production, or a remote database. It
 * creates a verified external backup before its first write and does not delete
 * or overwrite existing fixture or business records.
 */

use Dotenv\Dotenv;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$root = dirname(__DIR__, 3);
Dotenv::createImmutable($root)->safeLoad();

$options = parseOptions($argv);
$config = databaseConfig();
assertLocalDatabase($config);

if (!$options['apply']) {
    echo "Mode: dry-run (database tidak diubah)\n";
    echo "Scope: deployment lokal, satu karyawan sintetis bertanda UAT\n";
    echo "Rencana: profil, organisasi, 7 assignment gaji, absensi September, cuti/libur, lembur, dinas/settlement, dokumen privat, payroll draft\n";
    echo "Apply: --apply --confirm=UAT-COMPLETE-EMPLOYEE-APPLY\n";
    exit(0);
}

if ($options['confirm'] !== 'UAT-COMPLETE-EMPLOYEE-APPLY') {
    throw new RuntimeException('Apply membutuhkan --confirm=UAT-COMPLETE-EMPLOYEE-APPLY.');
}

$credentialsFile = credentialsFile($root, $options);
$backupDirectory = backupDirectory($root);
assertOutsideProject($root, $credentialsFile, 'File kredensial');
assertOutsideProject($root, $backupDirectory, 'Direktori backup');

$pdo = new PDO(
    $config['dsn'],
    $config['user'],
    $config['pass'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

assertSchema($pdo);
$fixtureKey = 'UAT-COMPLETE-EMPLOYEE';
$employeeRegistryKey = $fixtureKey . ':employee';
if (registryId($pdo, $employeeRegistryKey) !== null) {
    normalizeFixtureRegistryTypes($pdo, $fixtureKey, $config, $root, $backupDirectory);
    echo "Fixture sudah ada; tidak ada data yang ditimpa.\n";
    exit(0);
}

$actors = resolveActors($pdo);
$payrollPolicyId = draftPayrollPolicyId($pdo);
$oldCredentials = is_file($credentialsFile) ? file_get_contents($credentialsFile) : null;
$credentialData = readCredentials($credentialsFile);
$createdPrivateFile = null;
$credentialsChanged = false;
$credentialUsername = null;
$attendanceCount = 0;
$assignmentCount = 0;

// Do not mutate the local deployment unless a non-empty full dump can be verified.
$backup = createVerifiedBackup($config, $root, $backupDirectory);
echo "Backup: terverifikasi di luar repository\n";

$privateRoot = privateDocumentRoot($root);
assertOutsideProject($root, $privateRoot, 'Penyimpanan dokumen privat');
$documentRelativePath = 'uat/complete-employee/surat-keterangan-kerja.pdf';
$documentAbsolutePath = privateDocumentPath($privateRoot, $documentRelativePath, true);

$pdo->beginTransaction();
try {
    $now = '2026-10-08 10:00:00';
    $account = ensureAccount($pdo, $fixtureKey, $actors['super_admin'], $credentialData, $credentialUsername);
    $employeeId = ensureEmployee($pdo, $fixtureKey, $account['id'], $credentialUsername);

    $masters = ensureOrganization($pdo, $fixtureKey);
    ensureAssignment($pdo, $fixtureKey, $employeeId, $masters, '2024-03-04');

    $salary = ensureCompensation($pdo, $fixtureKey, $employeeId);
    $assignmentCount = count($salary['assignment_ids']);

    $holidayDate = '2026-09-16';
    ensureHoliday($pdo, $fixtureKey, $masters['location_id'], $actors['super_admin'], $holidayDate);
    $attendanceByDate = ensureAttendanceHistory(
        $pdo,
        $fixtureKey,
        $employeeId,
        $account['id'],
        $masters,
        $holidayDate,
        '2026-09-17'
    );
    $attendanceCount = count($attendanceByDate);
    ensureAttendanceReview($pdo, $fixtureKey, $attendanceByDate['2026-09-08'], $actors['manager']);

    $leave = ensureLeaveHistory(
        $pdo,
        $fixtureKey,
        $employeeId,
        $account['id'],
        $actors,
        $attendanceByDate
    );
    $overtime = ensureOvertimeHistory(
        $pdo,
        $fixtureKey,
        $employeeId,
        $account['id'],
        $actors,
        $attendanceByDate,
        $salary
    );
    $trip = ensureBusinessTripHistory(
        $pdo,
        $fixtureKey,
        $employeeId,
        $account['id'],
        $actors
    );
    $payroll = ensureDraftPayroll(
        $pdo,
        $fixtureKey,
        $employeeId,
        $payrollPolicyId,
        $salary,
        $overtime,
        '2026-09-01',
        '2026-09-30'
    );

    if (is_file($documentAbsolutePath)) {
        throw new RuntimeException('File dokumen UAT sudah ada tanpa record fixture; file tidak ditimpa.');
    }
    $pdf = minimalPdf([
        'UAT - SURAT KETERANGAN KERJA',
        'Dokumen sintetis untuk pengujian lokal HRIS.',
        'Fixture: UAT-COMPLETE-EMPLOYEE',
        'Nomor dokumen: UAT-SK-2026-001',
        'Dokumen ini bukan surat resmi dan tidak berlaku di luar UAT.',
    ]);
    if ((new finfo(FILEINFO_MIME_TYPE))->buffer($pdf) !== 'application/pdf' || !str_starts_with($pdf, '%PDF-')) {
        throw new RuntimeException('Dokumen sintetis bukan PDF yang valid.');
    }
    if (file_put_contents($documentAbsolutePath, $pdf, LOCK_EX) === false) {
        throw new RuntimeException('Dokumen privat sintetis gagal dibuat.');
    }
    $createdPrivateFile = $documentAbsolutePath;
    $documentId = insertEmployeeDocument(
        $pdo,
        $fixtureKey,
        $employeeId,
        $documentRelativePath,
        $pdf,
        $actors['super_admin'],
        $now
    );

    ensureNotification($pdo, $fixtureKey, $account['id'], $now);
    ensureAudit($pdo, $fixtureKey, $actors['super_admin'], $employeeId, $now, [
        'profile', 'organization', 'compensation', 'attendance', 'leave', 'holiday',
        'overtime', 'business_trip', 'employee_document', 'payroll_draft',
    ]);

    if ($credentialUsername !== null) {
        writeCredentials($credentialsFile, $credentialData);
        $credentialsChanged = true;
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($createdPrivateFile !== null && is_file($createdPrivateFile)) {
        @unlink($createdPrivateFile);
    }
    if ($credentialsChanged) {
        restoreCredentials($credentialsFile, $oldCredentials);
    }
    throw $exception;
}

echo "Fixture berhasil dibuat: UAT-COMPLETE-EMPLOYEE\n";
echo "Employee number: UAT-EMP-COMPLETE-001\n";
echo "No. Pekerja: UAT-WORKER-COMPLETE-001\n";
echo "Absensi September: {$attendanceCount} hari kerja dengan log GPS\n";
echo "Assignment gaji: {$assignmentCount}; lembur: 2 pengajuan; dinas: settlement terverifikasi\n";
echo "Cuti: 1 disetujui + 1 menunggu; libur: 1 khusus lokasi UAT\n";
echo "Dokumen: 1 PDF privat (ID {$documentId})\n";
echo 'Payroll: ' . $payroll['code'] . ' dalam status draft; finalisasi dan slip final tidak dibuat.' . "\n";
echo 'Backup SHA-256: ' . $backup['sha256'] . "\n";
if ($credentialUsername !== null) {
    echo "Login UAT: {$credentialUsername}; kredensial tersimpan di {$credentialsFile}.\n";
} else {
    echo "Akun sudah tersedia dari fixture ini; password tidak diubah.\n";
}

/** @return array{apply:bool,confirm:?string,credentials_file:?string} */
function parseOptions(array $argv): array
{
    $confirm = null;
    $credentialsFile = null;
    foreach ($argv as $argument) {
        if (str_starts_with($argument, '--confirm=')) {
            $confirm = substr($argument, strlen('--confirm='));
        }
        if (str_starts_with($argument, '--credentials-file=')) {
            $credentialsFile = substr($argument, strlen('--credentials-file='));
        }
    }
    return [
        'apply' => in_array('--apply', $argv, true),
        'confirm' => $confirm,
        'credentials_file' => $credentialsFile,
    ];
}

/** @return array{dsn:string,user:string,pass:string,name:string,host:string,port:string} */
function databaseConfig(): array
{
    $host = (string) ($_ENV['DB_HOST'] ?? '127.0.0.1');
    $port = (string) ($_ENV['DB_PORT'] ?? '3306');
    $name = (string) ($_ENV['DB_NAME'] ?? '');
    $user = (string) ($_ENV['DB_USER'] ?? '');
    $pass = (string) ($_ENV['DB_PASS'] ?? '');
    if ($name === '' || $user === '') {
        throw new RuntimeException('DB_NAME dan DB_USER wajib tersedia di .env.');
    }
    return [
        'dsn' => "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        'user' => $user,
        'pass' => $pass,
        'name' => $name,
        'host' => $host,
        'port' => $port,
    ];
}

function assertLocalDatabase(array $config): void
{
    if (!in_array(strtolower($config['host']), ['localhost', '127.0.0.1', '::1'], true)) {
        throw new RuntimeException('Dibatalkan: fixture ini hanya boleh dipakai pada deployment lokal.');
    }
    $name = strtolower($config['name']);
    if ($name === 'testing_db' || str_contains($name, 'prod') || str_contains($name, 'production')) {
        throw new RuntimeException('Dibatalkan: target database tidak diizinkan untuk fixture ini.');
    }
    $environment = strtolower((string) ($_ENV['APP_ENV'] ?? $_ENV['ENVIRONMENT'] ?? ''));
    if (in_array($environment, ['prod', 'production'], true)) {
        throw new RuntimeException('Dibatalkan: environment production tidak diizinkan.');
    }
}

function credentialsFile(string $root, array $options): string
{
    $path = $options['credentials_file']
        ?: ($_ENV['KJPPT_UAT_CREDENTIALS_FILE'] ?? dirname($root, 3) . '/backups/panel.koperasi-ppt.com/uat-complete-employee-credentials.json');
    return absolutePath($root, (string) $path);
}

function backupDirectory(string $root): string
{
    $path = $_ENV['KJPPT_UAT_BACKUP_DIR'] ?? dirname($root, 3) . '/backups/panel.koperasi-ppt.com';
    return absolutePath($root, (string) $path);
}

function absolutePath(string $root, string $path): string
{
    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    $isAbsolute = str_starts_with($path, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:\\\\/', $path) === 1;
    return $isAbsolute ? $path : $root . DIRECTORY_SEPARATOR . $path;
}

function assertOutsideProject(string $root, string $path, string $label): void
{
    $rootReal = realpath($root) ?: $root;
    $pathReal = realpath($path) ?: $path;
    $rootNormalized = strtolower(rtrim(str_replace('\\', '/', $rootReal), '/') . '/');
    $pathNormalized = strtolower(rtrim(str_replace('\\', '/', $pathReal), '/') . '/');
    if ($pathNormalized === $rootNormalized || str_starts_with($pathNormalized, $rootNormalized)) {
        throw new RuntimeException($label . ' harus berada di luar repository/web root.');
    }
}

function assertSchema(PDO $pdo): void
{
    $required = [
        'anggota', 'verifikasi', 'hr_demo_fixture_registry', 'hr_roles', 'hr_account_roles',
        'hr_employees', 'hr_departments', 'hr_grades', 'hr_positions', 'hr_work_locations',
        'hr_work_schedules', 'hr_schedule_days', 'hr_employee_assignments',
        'hr_salary_components', 'hr_salary_component_levels', 'hr_employee_compensations',
        'hr_holidays', 'hr_attendances', 'hr_attendance_logs', 'hr_attendance_reviews',
        'hr_leave_types', 'hr_leave_balances', 'hr_leave_requests', 'hr_leave_days',
        'hr_overtime_justifications', 'hr_overtime_orders', 'hr_overtime_requests',
        'hr_overtime_calculations', 'hr_business_trips', 'hr_business_trip_routes',
        'hr_business_trip_cost_plans', 'hr_business_trip_settlements',
        'hr_business_trip_expenses', 'hr_business_trip_settlement_history',
        'hr_workflow_definitions', 'hr_workflow_steps', 'hr_approval_requests',
        'hr_approval_decisions', 'hr_payroll_policies', 'hr_payroll_periods', 'hr_payrolls',
        'hr_payroll_details', 'hr_payroll_input_snapshots', 'hr_employee_documents',
        'hr_notifications', 'hr_audit_logs',
    ];
    $statement = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1');
    foreach ($required as $table) {
        $statement->execute([$table]);
        if ($statement->fetchColumn() === false) {
            throw new RuntimeException('Schema HRIS belum lengkap untuk membuat fixture UAT.');
        }
    }
}

function registryId(PDO $pdo, string $key): ?int
{
    $statement = $pdo->prepare('SELECT entity_id FROM hr_demo_fixture_registry WHERE fixture_key=? LIMIT 1');
    $statement->execute([$key]);
    $id = $statement->fetchColumn();
    return $id === false ? null : (int) $id;
}

function recordFixture(PDO $pdo, string $key, string $type, int $entityId): void
{
    $existing = registryId($pdo, $key);
    if ($existing !== null) {
        if ($existing !== $entityId) {
            throw new RuntimeException('Registry fixture bertentangan; tidak ada data yang ditimpa.');
        }
        return;
    }
    $statement = $pdo->prepare('INSERT INTO hr_demo_fixture_registry(fixture_key,entity_type,entity_id) VALUES (?,?,?)');
    // Keep this fixture independent from the historical demo-fixture migration's down cleanup.
    $statement->execute([$key, 'uat_complete_' . $type, $entityId]);
}

function normalizeFixtureRegistryTypes(PDO $pdo, string $fixtureKey, array $config, string $root, string $backupDirectory): void
{
    $prefix = $fixtureKey . ':%';
    $count = $pdo->prepare('SELECT COUNT(*) FROM hr_demo_fixture_registry WHERE fixture_key LIKE ? AND LEFT(entity_type,13)<>?');
    $count->execute([$prefix, 'uat_complete_']);
    if ((int) $count->fetchColumn() === 0) return;

    createVerifiedBackup($config, $root, $backupDirectory);
    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare('UPDATE hr_demo_fixture_registry SET entity_type=CONCAT(?,entity_type) WHERE fixture_key LIKE ? AND LEFT(entity_type,13)<>?');
        $update->execute(['uat_complete_', $prefix, 'uat_complete_']);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $exception;
    }
}

/** @return array{id:int,new_password:?string} */
function ensureAccount(PDO $pdo, string $fixtureKey, int $adminId, array &$credentials, ?string &$credentialUsername): array
{
    $key = $fixtureKey . ':account';
    $accountId = registryId($pdo, $key);
    $workerNumber = 'UAT-WORKER-COMPLETE-001';
    if ($accountId !== null) {
        $statement = $pdo->prepare('SELECT idAnggota,noAnggota FROM anggota WHERE idAnggota=? LIMIT 1');
        $statement->execute([$accountId]);
        $row = $statement->fetch();
        if (!is_array($row) || $row['noAnggota'] !== null) {
            throw new RuntimeException('Akun fixture tidak valid atau sudah menjadi anggota koperasi.');
        }
        ensureVerification($pdo, $fixtureKey, $accountId, $adminId);
        ensureEmployeeRole($pdo, $fixtureKey, $accountId, $adminId);
        return ['id' => $accountId, 'new_password' => null];
    }

    $find = $pdo->prepare('SELECT idAnggota FROM anggota WHERE nomorPekerja=? LIMIT 1');
    $find->execute([$workerNumber]);
    if ($find->fetchColumn() !== false) {
        throw new RuntimeException('Nomor pekerja UAT sudah dipakai akun lain; tidak ada akun yang diubah.');
    }

    $password = 'Uat-' . bin2hex(random_bytes(12)) . '!';
    $now = date('Y-m-d H:i:s');
    $values = [
        'UAT Raka Pratama', 'Raka Pratama', 'Laki-laki', 'Islam', '9999000000000001', 'Bandung (UAT)',
        '1993-04-12', 'Jl. Contoh UAT No. 1', 'Kelurahan Contoh', 'Kecamatan Contoh',
        'Kota Contoh', '99999', '080000000001', 'uat.complete.employee@example.invalid',
        'Milik sendiri', 'S1', 'Menikah', 'Keluarga UAT', 'Pasangan', '99.999.999.9-999.999',
        'Operasional UAT', 'Layanan UAT', 'Tidak', $workerNumber, '2024-03-04', 0, 0, 0,
        password_hash($password, PASSWORD_DEFAULT), 'Karyawan', 'Aktif', 'Ibu UAT', $now, $now,
    ];
    $insert = $pdo->prepare(
        'INSERT INTO anggota (
            noAnggota,nama,namaKartu,jk,agama,noKTP,tempatLahir,tanggalLahir,alamat,kelurahan,
            kecamatan,kota,kodePos,noTelepon,email,statusTempatTinggal,pendidikan,statusPerkawinan,
            namaAhliWaris,hubunganAhliWaris,npwp,unit,bagian,directHire,nomorPekerja,
            pengangkatanKaryawanTetap,simpananPokok,saldoAwal,modalPenyertaan,password,level,status,
            namaIbuKandung,created_at,updated_at
         ) VALUES (NULL,' . implode(',', array_fill(0, count($values), '?')) . ')'
    );
    $insert->execute($values);
    $accountId = (int) $pdo->lastInsertId();
    recordFixture($pdo, $key, 'account', $accountId);
    ensureVerification($pdo, $fixtureKey, $accountId, $adminId);
    ensureEmployeeRole($pdo, $fixtureKey, $accountId, $adminId);

    $credentials['accounts']['complete_employee'] = [
        'username' => $workerNumber,
        'password' => $password,
    ];
    $credentials['generated_at'] = date(DATE_ATOM);
    $credentials['warning'] = 'Kredensial development UAT. Jangan dipindahkan ke repository atau production.';
    $credentialUsername = $workerNumber;
    return ['id' => $accountId, 'new_password' => $password];
}

function ensureVerification(PDO $pdo, string $fixtureKey, int $accountId, int $adminId): void
{
    $key = $fixtureKey . ':verification';
    if (registryId($pdo, $key) !== null) return;
    $find = $pdo->prepare('SELECT idVerifikasi FROM verifikasi WHERE idAnggota=? LIMIT 1');
    $find->execute([$accountId]);
    $existing = $find->fetchColumn();
    if ($existing !== false) {
        recordFixture($pdo, $key, 'verification', (int) $existing);
        return;
    }
    $insert = $pdo->prepare('INSERT INTO verifikasi(idAnggota,oleh,created_at,updated_at) VALUES (?,?,?,?)');
    $now = date('Y-m-d H:i:s');
    $insert->execute([$accountId, $adminId, $now, $now]);
    recordFixture($pdo, $key, 'verification', (int) $pdo->lastInsertId());
}

function ensureEmployeeRole(PDO $pdo, string $fixtureKey, int $accountId, int $adminId): void
{
    $key = $fixtureKey . ':account-role';
    if (registryId($pdo, $key) !== null) return;
    $roleId = roleId($pdo, 'employee');
    $find = $pdo->prepare(
        'SELECT id FROM hr_account_roles WHERE idAnggota=? AND role_id=? AND effective_from<=CURRENT_DATE()
         AND (effective_until IS NULL OR effective_until>=CURRENT_DATE()) LIMIT 1'
    );
    $find->execute([$accountId, $roleId]);
    $existing = $find->fetchColumn();
    if ($existing !== false) {
        recordFixture($pdo, $key, 'account_role', (int) $existing);
        return;
    }
    $insert = $pdo->prepare('INSERT INTO hr_account_roles(idAnggota,role_id,effective_from,effective_until,assigned_by) VALUES (?,?,CURRENT_DATE(),NULL,?)');
    $insert->execute([$accountId, $roleId, $adminId]);
    recordFixture($pdo, $key, 'account_role', (int) $pdo->lastInsertId());
}

function roleId(PDO $pdo, string $code): int
{
    $statement = $pdo->prepare('SELECT id FROM hr_roles WHERE code=? AND is_active=1 AND deleted_at IS NULL LIMIT 1');
    $statement->execute([$code]);
    $id = $statement->fetchColumn();
    if ($id === false) throw new RuntimeException('Role HRIS yang dibutuhkan belum tersedia: ' . $code);
    return (int) $id;
}

/** @return array<string,int> */
function resolveActors(PDO $pdo): array
{
    $actors = [];
    $spec = [
        'super_admin' => null,
        'manager' => 'UAT-MANAGER',
        'bendahara' => 'UAT-BENDAHARA',
        'ketua' => 'UAT-KETUA',
    ];
    foreach ($spec as $role => $workerNumber) {
        $sql = 'SELECT a.idAnggota FROM anggota a JOIN hr_account_roles ar ON ar.idAnggota=a.idAnggota
                JOIN hr_roles r ON r.id=ar.role_id WHERE r.code=? AND r.is_active=1 AND r.deleted_at IS NULL
                AND ar.effective_from<=CURRENT_DATE() AND (ar.effective_until IS NULL OR ar.effective_until>=CURRENT_DATE())';
        $params = [$role];
        if ($workerNumber !== null) {
            $sql .= ' AND a.nomorPekerja=?';
            $params[] = $workerNumber;
        }
        $sql .= ' ORDER BY a.idAnggota LIMIT 1';
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $id = $statement->fetchColumn();
        if ($id === false) {
            throw new RuntimeException('Aktor UAT ber-role ' . $role . ' belum diprovision; tidak ada data dibuat.');
        }
        $actors[$role] = (int) $id;
    }
    return $actors;
}

function ensureEmployee(PDO $pdo, string $fixtureKey, int $accountId, ?string &$credentialUsername): int
{
    $key = $fixtureKey . ':employee';
    $existingId = registryId($pdo, $key);
    if ($existingId !== null) {
        $statement = $pdo->prepare('SELECT id,idAnggota,deleted_at FROM hr_employees WHERE id=? LIMIT 1');
        $statement->execute([$existingId]);
        $row = $statement->fetch();
        if (!is_array($row) || (int) $row['idAnggota'] !== $accountId || $row['deleted_at'] !== null) {
            throw new RuntimeException('Data karyawan fixture tidak konsisten.');
        }
        return $existingId;
    }
    $find = $pdo->prepare('SELECT id FROM hr_employees WHERE employee_number=? LIMIT 1');
    $find->execute(['UAT-EMP-COMPLETE-001']);
    if ($find->fetchColumn() !== false) {
        throw new RuntimeException('Employee number UAT sudah dipakai; tidak ada profil yang diubah.');
    }
    $insert = $pdo->prepare(
        'INSERT INTO hr_employees (
            idAnggota,employee_number,employment_type,employment_status,join_date,end_date,
            emergency_name,emergency_phone,ptkp_status,bpjs_health_number,bpjs_employment_number,
            bank_name,bank_account_number,bank_account_holder
         ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $insert->execute([
        $accountId, 'UAT-EMP-COMPLETE-001', 'permanent', 'active', '2024-03-04', null,
        'Kontak Darurat UAT', '080000000002', 'TK/0', 'UAT-BPJS-KES-001', 'UAT-BPJS-TK-001',
        'Bank UAT', '000000000001', 'UAT Raka Pratama',
    ]);
    $id = (int) $pdo->lastInsertId();
    recordFixture($pdo, $key, 'employee', $id);
    return $id;
}

/** @return array{department_id:int,grade_id:int,position_id:int,location_id:int,schedule_id:int} */
function ensureOrganization(PDO $pdo, string $fixtureKey): array
{
    $department = ensureMaster($pdo, $fixtureKey . ':department', 'department', 'hr_departments', 'UAT-COMPLETE-OPS',
        'INSERT INTO hr_departments(code,name,active) VALUES (?,?,1)', ['UAT-COMPLETE-OPS', '[UAT] Operasional Layanan']);
    $grade = ensureMaster($pdo, $fixtureKey . ':grade', 'grade', 'hr_grades', 'UAT-COMPLETE-G1',
        'INSERT INTO hr_grades(code,name,sort_order,active) VALUES (?,?,?,1)', ['UAT-COMPLETE-G1', '[UAT] Grade 1', 1]);
    $position = ensureMaster($pdo, $fixtureKey . ':position', 'position', 'hr_positions', 'UAT-COMPLETE-STAFF',
        'INSERT INTO hr_positions(code,name,department_id,level_rank,active) VALUES (?,?,?,?,1)', ['UAT-COMPLETE-STAFF', '[UAT] Staf Operasional', $department, 1]);
    $location = ensureMaster($pdo, $fixtureKey . ':location', 'location', 'hr_work_locations', 'UAT-COMPLETE-JKT',
        'INSERT INTO hr_work_locations(code,name,address,latitude,longitude,geofence_radius_meter,timezone,active) VALUES (?,?,?,?,?,?,?,1)',
        ['UAT-COMPLETE-JKT', '[UAT] Lokasi Kerja Jakarta', 'Lokasi sintetis untuk pengujian HRIS', -6.2005000, 106.8171000, 150, 'Asia/Jakarta']);
    $schedule = ensureMaster($pdo, $fixtureKey . ':schedule', 'schedule', 'hr_work_schedules', 'UAT-COMPLETE-0800',
        'INSERT INTO hr_work_schedules(code,name,start_time,end_time,break_minutes,tolerance_minutes,crosses_midnight,active) VALUES (?,?,?,?,?,?,0,1)',
        ['UAT-COMPLETE-0800', '[UAT] Senin-Jumat 08.00-17.00', '08:00:00', '17:00:00', 60, 10]);

    $day = $pdo->prepare('SELECT 1 FROM hr_schedule_days WHERE schedule_id=? AND weekday=? LIMIT 1');
    $insertDay = $pdo->prepare('INSERT INTO hr_schedule_days(schedule_id,weekday,is_workday,start_time,end_time,break_minutes) VALUES (?,?,1,?,?,60)');
    for ($weekday = 1; $weekday <= 5; $weekday++) {
        $day->execute([$schedule, $weekday]);
        if ($day->fetchColumn() === false) $insertDay->execute([$schedule, $weekday, '08:00:00', '17:00:00']);
    }

    return [
        'department_id' => $department,
        'grade_id' => $grade,
        'position_id' => $position,
        'location_id' => $location,
        'schedule_id' => $schedule,
    ];
}

function ensureMaster(PDO $pdo, string $key, string $type, string $table, string $code, string $insertSql, array $values): int
{
    $registered = registryId($pdo, $key);
    if ($registered !== null) return $registered;
    $find = $pdo->prepare("SELECT id FROM {$table} WHERE code=? LIMIT 1");
    $find->execute([$code]);
    if ($find->fetchColumn() !== false) {
        throw new RuntimeException('Kode master UAT sudah ada tanpa registry; master tidak diubah: ' . $code);
    }
    $insert = $pdo->prepare($insertSql);
    $insert->execute($values);
    $id = (int) $pdo->lastInsertId();
    recordFixture($pdo, $key, $type, $id);
    return $id;
}

function ensureAssignment(PDO $pdo, string $fixtureKey, int $employeeId, array $masters, string $effectiveFrom): void
{
    $key = $fixtureKey . ':organization-assignment';
    if (registryId($pdo, $key) !== null) return;
    $existing = $pdo->prepare('SELECT id FROM hr_employee_assignments WHERE employee_id=? AND effective_from<=CURRENT_DATE() AND (effective_until IS NULL OR effective_until>=CURRENT_DATE()) LIMIT 1');
    $existing->execute([$employeeId]);
    if ($existing->fetchColumn() !== false) {
        throw new RuntimeException('Assignment aktif karyawan fixture sudah ada tanpa registry; data tidak diubah.');
    }
    $insert = $pdo->prepare(
        'INSERT INTO hr_employee_assignments(employee_id,department_id,position_id,grade_id,location_id,supervisor_employee_id,schedule_id,effective_from,effective_until,employment_type,status)
         VALUES (?,?,?,?,?,?,?,?,NULL,?,?)'
    );
    $insert->execute([
        $employeeId, $masters['department_id'], $masters['position_id'], $masters['grade_id'],
        $masters['location_id'], findEmployeeId($pdo, 'UAT-EMP-MANAGER'), $masters['schedule_id'],
        $effectiveFrom, 'permanent', 'active',
    ]);
    recordFixture($pdo, $key, 'assignment', (int) $pdo->lastInsertId());
}

function findEmployeeId(PDO $pdo, string $employeeNumber): ?int
{
    $statement = $pdo->prepare('SELECT id FROM hr_employees WHERE employee_number=? AND deleted_at IS NULL LIMIT 1');
    $statement->execute([$employeeNumber]);
    $id = $statement->fetchColumn();
    return $id === false ? null : (int) $id;
}

/** @return array{assignment_ids:array<string,int>,component_ids:array<string,int>,amounts:array<string,float>,overtime_rule:array<string,mixed>} */
function ensureCompensation(PDO $pdo, string $fixtureKey, int $employeeId): array
{
    $components = [];
    foreach ([
        'base_salary' => ['base_salary', 'Gaji Pokok UAT', 'base_salary', 'earning', 'level', 1, 0, 1],
        'position_allowance' => ['position_allowance', 'Tunjangan Jabatan UAT', 'position_allowance', 'earning', 'level', 1, 0, 2],
        'transport_allowance' => ['transport_allowance', 'Tunjangan Transport UAT', 'transport_allowance', 'earning', 'level', 1, 0, 3],
        'fixed_allowance' => ['fixed_allowance', 'Tunjangan Tetap', 'other', 'earning', 'employee_amount', 1, 0, 4],
        'overtime_rate' => ['overtime_rate', 'Upah Lembur per Jam', 'overtime', 'earning', 'employee_amount', 1, 0, 5],
    ] as $key => $expected) {
        $statement = $pdo->prepare('SELECT id,category,type,assignment_mode,active,deleted_at FROM hr_salary_components WHERE code=? LIMIT 1');
        $statement->execute([$expected[0]]);
        $row = $statement->fetch();
        if (!is_array($row) || $row['deleted_at'] !== null || (int) $row['active'] !== 1
            || $row['category'] !== $expected[2] || $row['type'] !== $expected[3] || $row['assignment_mode'] !== $expected[4]) {
            throw new RuntimeException('Komponen gaji master yang dibutuhkan tidak tersedia dalam status aktif: ' . $expected[0]);
        }
        $components[$key] = (int) $row['id'];
    }

    $components['bpjs_health'] = ensureUatDeductionComponent(
        $pdo, $fixtureKey, 'UAT-COMPLETE-BPJS-HEALTH', '[UAT] BPJS Kesehatan (gross-up)', 'bpjs'
    );
    $components['jht_employee'] = ensureUatDeductionComponent(
        $pdo, $fixtureKey, 'UAT-COMPLETE-JHT', '[UAT] Jamsostek JHT (gross-up)', 'jamsostek'
    );

    $levels = [
        'base_salary' => ensureSalaryLevel($pdo, $fixtureKey, $components['base_salary'], 'BASE', 'Gaji Pokok UAT', 8500000, '2024-03-04'),
        'position_allowance' => ensureSalaryLevel($pdo, $fixtureKey, $components['position_allowance'], 'POSITION', 'Tunjangan Jabatan UAT', 1500000, '2024-03-04'),
        'transport_allowance' => ensureSalaryLevel($pdo, $fixtureKey, $components['transport_allowance'], 'TRANSPORT', 'Tunjangan Transport UAT', 750000, '2024-03-04'),
    ];

    $amounts = [
        'fixed_allowance' => 1000000.0,
        'bpjs_health' => 107500.0,
        'jht_employee' => 170000.0,
    ];
    $rule = $pdo->prepare('SELECT code,divisor,multiplier,rounding_minutes FROM hr_overtime_rules WHERE active=1 AND effective_from<=? AND (effective_until IS NULL OR effective_until>=?) ORDER BY effective_from DESC,id DESC LIMIT 1');
    $rule->execute(['2026-09-10', '2026-09-10']);
    $overtimeRule = $rule->fetch();
    if (!is_array($overtimeRule) || (float) $overtimeRule['divisor'] <= 0 || (float) $overtimeRule['multiplier'] <= 0) {
        throw new RuntimeException('Aturan lembur aktif untuk periode fixture tidak ditemukan.');
    }
    $amounts['overtime_rate'] = round(8500000 / (float) $overtimeRule['divisor'], 2);

    $assignments = [];
    foreach (['base_salary', 'position_allowance', 'transport_allowance'] as $key) {
        $assignments[$key] = ensureCompensationRow($pdo, $fixtureKey, $employeeId, $components[$key], $levels[$key], null, 'employee_earning', '2024-03-04');
    }
    $assignments['fixed_allowance'] = ensureCompensationRow($pdo, $fixtureKey, $employeeId, $components['fixed_allowance'], null, $amounts['fixed_allowance'], 'employee_earning', '2024-03-04');
    $assignments['overtime_rate'] = ensureCompensationRow($pdo, $fixtureKey, $employeeId, $components['overtime_rate'], null, $amounts['overtime_rate'], 'employee_earning', '2024-03-04');
    $assignments['bpjs_health'] = ensureCompensationRow($pdo, $fixtureKey, $employeeId, $components['bpjs_health'], null, $amounts['bpjs_health'], 'employee_deduction', '2026-01-01');
    $assignments['jht_employee'] = ensureCompensationRow($pdo, $fixtureKey, $employeeId, $components['jht_employee'], null, $amounts['jht_employee'], 'employee_deduction', '2026-01-01');

    return [
        'assignment_ids' => $assignments,
        'component_ids' => $components,
        'level_ids' => $levels,
        'amounts' => $amounts,
        'base_amounts' => ['base_salary' => 8500000.0, 'position_allowance' => 1500000.0, 'transport_allowance' => 750000.0],
        'overtime_rule' => $overtimeRule,
    ];
}

function ensureUatDeductionComponent(PDO $pdo, string $fixtureKey, string $code, string $name, string $category): int
{
    $registryKey = $fixtureKey . ':salary-component:' . $code;
    $registered = registryId($pdo, $registryKey);
    if ($registered !== null) return $registered;
    $find = $pdo->prepare('SELECT id FROM hr_salary_components WHERE code=? LIMIT 1');
    $find->execute([$code]);
    if ($find->fetchColumn() !== false) {
        throw new RuntimeException('Komponen gaji UAT sudah ada tanpa registry; komponen tidak diubah: ' . $code);
    }
    $insert = $pdo->prepare(
        'INSERT INTO hr_salary_components(code,name,category,assignment_mode,calculation_basis,type,taxable,include_in_gross_up,is_fixed,default_amount,active,deleted_at)
         VALUES (?,?,?,\'employee_amount\',\'monthly\',\'deduction\',0,1,1,0,1,NULL)'
    );
    $insert->execute([$code, $name, $category]);
    $id = (int) $pdo->lastInsertId();
    recordFixture($pdo, $registryKey, 'salary_component', $id);
    return $id;
}

function ensureSalaryLevel(PDO $pdo, string $fixtureKey, int $componentId, string $suffix, string $name, float $amount, string $effectiveFrom): int
{
    $key = $fixtureKey . ':salary-level:' . $suffix;
    $registered = registryId($pdo, $key);
    if ($registered !== null) return $registered;
    $code = 'UAT-COMPLETE-' . $suffix;
    $find = $pdo->prepare('SELECT id FROM hr_salary_component_levels WHERE component_id=? AND level_code=? AND deleted_at IS NULL LIMIT 1');
    $find->execute([$componentId, $code]);
    if ($find->fetchColumn() !== false) {
        throw new RuntimeException('Level gaji UAT sudah ada tanpa registry; level tidak diubah: ' . $code);
    }
    $insert = $pdo->prepare(
        'INSERT INTO hr_salary_component_levels(component_id,level_code,level_name,amount,effective_from,effective_until,sort_order,active,deleted_at)
         VALUES (?,?,?,?,?,NULL,1,1,NULL)'
    );
    $insert->execute([$componentId, $code, $name, $amount, $effectiveFrom]);
    $id = (int) $pdo->lastInsertId();
    recordFixture($pdo, $key, 'salary_level', $id);
    return $id;
}

function ensureCompensationRow(PDO $pdo, string $fixtureKey, int $employeeId, int $componentId, ?int $levelId, ?float $amount, string $treatment, string $effectiveFrom): int
{
    $componentCode = (string) $pdo->query('SELECT code FROM hr_salary_components WHERE id=' . $componentId)->fetchColumn();
    $key = $fixtureKey . ':compensation:' . $componentCode;
    $registered = registryId($pdo, $key);
    if ($registered !== null) return $registered;
    $idempotencyKey = hash('sha256', $key);
    $find = $pdo->prepare('SELECT id,employee_id,component_id FROM hr_employee_compensations WHERE employee_id=? AND idempotency_key=? LIMIT 1');
    $find->execute([$employeeId, $idempotencyKey]);
    $existing = $find->fetch();
    if (is_array($existing)) {
        if ((int) $existing['component_id'] !== $componentId) throw new RuntimeException('Assignment gaji fixture memiliki komponen berbeda.');
        recordFixture($pdo, $key, 'compensation', (int) $existing['id']);
        return (int) $existing['id'];
    }
    if ($levelId !== null) {
        $level = $pdo->prepare('SELECT amount FROM hr_salary_component_levels WHERE id=? AND component_id=? AND active=1 AND deleted_at IS NULL LIMIT 1');
        $level->execute([$levelId, $componentId]);
        $levelAmount = $level->fetchColumn();
        if ($levelAmount === false) throw new RuntimeException('Level gaji fixture tidak cocok dengan komponen.');
        $amount = (float) $levelAmount;
    }
    $payloadHash = hash('sha256', json_encode([
        'employee_id' => $employeeId,
        'component_id' => $componentId,
        'level_id' => $levelId,
        'amount' => $amount,
        'treatment' => $treatment,
        'effective_from' => $effectiveFrom,
    ], JSON_THROW_ON_ERROR));
    $insert = $pdo->prepare(
        'INSERT INTO hr_employee_compensations(employee_id,component_id,level_id,amount,formula_key,treatment,idempotency_key,idempotency_hash,effective_from,effective_until,status)
         VALUES (?,?,?,?,NULL,?,?,?,?,NULL,\'active\')'
    );
    $insert->execute([$employeeId, $componentId, $levelId, $amount ?? 0, $treatment, $idempotencyKey, $payloadHash, $effectiveFrom]);
    $id = (int) $pdo->lastInsertId();
    recordFixture($pdo, $key, 'compensation', $id);
    return $id;
}

function ensureHoliday(PDO $pdo, string $fixtureKey, int $locationId, int $actorId, string $date): void
{
    $key = $fixtureKey . ':holiday:' . $date;
    if (registryId($pdo, $key) !== null) return;
    $find = $pdo->prepare('SELECT id FROM hr_holidays WHERE holiday_date=? AND location_id=? AND deleted_at IS NULL LIMIT 1');
    $find->execute([$date, $locationId]);
    if ($find->fetchColumn() !== false) throw new RuntimeException('Kalender lokasi UAT sudah memiliki libur tanpa registry.');
    $insert = $pdo->prepare(
        'INSERT INTO hr_holidays(holiday_date,name,location_id,is_collective_leave,day_type,paid_minutes,source,source_reference,is_override,override_reason,created_by,updated_by,active,deleted_at)
         VALUES (?,?,?,0,\'company_holiday\',480,\'manual\',?,0,NULL,?,?,1,NULL)'
    );
    $insert->execute([$date, '[UAT] Hari libur perusahaan', $locationId, $fixtureKey, $actorId, $actorId]);
    recordFixture($pdo, $key, 'holiday', (int) $pdo->lastInsertId());
}

/** @return array<string,int> attendance IDs keyed by ISO date */
function ensureAttendanceHistory(PDO $pdo, string $fixtureKey, int $employeeId, int $accountId, array $masters, string $holidayDate, string $leaveDate): array
{
    $location = $pdo->prepare('SELECT latitude,longitude,geofence_radius_meter FROM hr_work_locations WHERE id=? LIMIT 1');
    $location->execute([$masters['location_id']]);
    $coordinates = $location->fetch();
    if (!is_array($coordinates)) throw new RuntimeException('Lokasi fixture UAT tidak ditemukan.');
    $latitude = (float) $coordinates['latitude'];
    $longitude = (float) $coordinates['longitude'];
    $radius = (int) $coordinates['geofence_radius_meter'];
    $attendanceIds = [];
    $start = new DateTimeImmutable('2026-09-01');
    $end = new DateTimeImmutable('2026-10-01');
    $insert = $pdo->prepare(
        'INSERT INTO hr_attendances(employee_id,work_date,schedule_id,schedule_snapshot,scheduled_start_at,scheduled_end_at,break_minutes,check_in_at,check_out_at,status,late_minutes,early_leave_minutes,work_minutes,effective_work_minutes,overtime_evidence_minutes,calculation_version)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $existingForDay = $pdo->prepare('SELECT id FROM hr_attendances WHERE employee_id=? AND work_date=? LIMIT 1');
    $insertLog = $pdo->prepare(
        'INSERT INTO hr_attendance_logs(attendance_id,event,server_at,device_at,latitude,longitude,accuracy_meter,photo_path,geofence_status,distance_meter,source,actor_id,location_id,target_latitude,target_longitude,target_radius_meter,ip_address,user_agent_hash,device_id_hash,qr_action,metadata)
         VALUES (?,?,?,?,?,?,?,NULL,?,?,?,?,?,?,?,?,?,?,?, ?,?)'
    );
    for ($day = $start; $day < $end; $day = $day->modify('+1 day')) {
        $date = $day->format('Y-m-d');
        if ((int) $day->format('N') > 5 || $date === $holidayDate || $date === $leaveDate) continue;
        $key = $fixtureKey . ':attendance:' . $date;
        $registered = registryId($pdo, $key);
        if ($registered !== null) {
            $attendanceIds[$date] = $registered;
            continue;
        }
        $existingForDay->execute([$employeeId, $date]);
        if ($existingForDay->fetchColumn() !== false) {
            throw new RuntimeException('Absensi fixture sudah ada tanpa registry pada ' . $date . '; data tidak diubah.');
        }
        $lateMinutes = $date === '2026-09-08' ? 12 : 0;
        $earlyLeave = $date === '2026-09-24' ? 15 : 0;
        $checkIn = $date . ($lateMinutes > 0 ? ' 08:12:00' : ' 08:00:00');
        $checkOut = $date . ($earlyLeave > 0 ? ' 16:45:00' : ' 17:00:00');
        $workMinutes = 480 - $lateMinutes - $earlyLeave;
        $overtimeEvidence = $date === '2026-09-10' ? 120 : 0;
        $scheduleSnapshot = json_encode([
            'fixture' => $fixtureKey,
            'code' => 'UAT-COMPLETE-0800',
            'start' => '08:00',
            'end' => '17:00',
            'break_minutes' => 60,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $insert->execute([
            $employeeId, $date, $masters['schedule_id'], $scheduleSnapshot,
            $date . ' 08:00:00', $date . ' 17:00:00', 60, $checkIn, $checkOut,
            'present', $lateMinutes, $earlyLeave, $workMinutes, $workMinutes,
            $overtimeEvidence, 'uat-2026.10',
        ]);
        $attendanceId = (int) $pdo->lastInsertId();
        recordFixture($pdo, $key, 'attendance', $attendanceId);
        $attendanceIds[$date] = $attendanceId;
        foreach ([['check_in', $checkIn], ['check_out', $checkOut]] as [$event, $timestamp]) {
            $insertLog->execute([
                $attendanceId, $event, $timestamp, $timestamp,
                round($latitude + 0.00004, 7), round($longitude - 0.00003, 7), 8.5,
                'inside', 5.6, 'demo_seed', $accountId, $masters['location_id'],
                $latitude, $longitude, $radius, '127.0.0.1',
                hash('sha256', 'uat-complete-employee-browser'),
                hash('sha256', 'uat-complete-employee-device'), $event,
                json_encode(['fixture' => $fixtureKey, 'synthetic_gps' => true], JSON_THROW_ON_ERROR),
            ]);
        }
    }
    return $attendanceIds;
}

function ensureAttendanceReview(PDO $pdo, string $fixtureKey, int $attendanceId, int $reviewerId): void
{
    $key = $fixtureKey . ':attendance-review';
    if (registryId($pdo, $key) !== null) return;
    $insert = $pdo->prepare('INSERT INTO hr_attendance_reviews(attendance_id,validity_status,reason,reviewed_by,reviewed_at) VALUES (?,?,?,?,?)');
    $insert->execute([$attendanceId, 'accepted', 'Review contoh untuk keterlambatan 12 menit; data absensi sintetis UAT.', $reviewerId, '2026-09-08 10:00:00']);
    recordFixture($pdo, $key, 'attendance_review', (int) $pdo->lastInsertId());
}

/** @return array{approved_request_id:int,pending_request_id:int} */
function ensureLeaveHistory(PDO $pdo, string $fixtureKey, int $employeeId, int $accountId, array $actors, array $attendanceByDate): array
{
    $leaveType = $pdo->prepare('SELECT id FROM hr_leave_types WHERE code=? AND active=1 AND deleted_at IS NULL LIMIT 1');
    $leaveType->execute(['annual']);
    $leaveTypeId = $leaveType->fetchColumn();
    if ($leaveTypeId === false) throw new RuntimeException('Master cuti tahunan aktif tidak ditemukan.');
    $leaveTypeId = (int) $leaveTypeId;

    $balanceKey = $fixtureKey . ':leave-balance-2026';
    if (registryId($pdo, $balanceKey) === null) {
        $find = $pdo->prepare('SELECT id FROM hr_leave_balances WHERE employee_id=? AND leave_type_id=? AND year=2026 LIMIT 1');
        $find->execute([$employeeId, $leaveTypeId]);
        if ($find->fetchColumn() !== false) throw new RuntimeException('Saldo cuti fixture sudah ada tanpa registry.');
        $insert = $pdo->prepare('INSERT INTO hr_leave_balances(employee_id,leave_type_id,year,opening,earned,used,reserved,adjusted,version) VALUES (?,?,2026,12,0,1,1,0,1)');
        $insert->execute([$employeeId, $leaveTypeId]);
        recordFixture($pdo, $balanceKey, 'leave_balance', (int) $pdo->lastInsertId());
    }

    $approvedKey = $fixtureKey . ':leave-approved';
    $approvedId = registryId($pdo, $approvedKey);
    if ($approvedId === null) {
        $insert = $pdo->prepare('INSERT INTO hr_leave_requests(employee_id,leave_type_id,start_date,end_date,requested_days,reason,attachment_path,status,approval_request_id,submitted_at,cancelled_at) VALUES (?,?,?,?,?,?,NULL,\'approved\',NULL,?,NULL)');
        $insert->execute([$employeeId, $leaveTypeId, '2026-09-17', '2026-09-17', 1, 'UAT-COMPLETE-EMPLOYEE: cuti tahunan untuk keperluan keluarga.', '2026-09-14 09:15:00']);
        $approvedId = (int) $pdo->lastInsertId();
        recordFixture($pdo, $approvedKey, 'leave_request', $approvedId);
        $day = $pdo->prepare('INSERT INTO hr_leave_days(request_id,leave_date,portion,minutes) VALUES (?,?,\'full\',480)');
        $day->execute([$approvedId, '2026-09-17']);
        recordFixture($pdo, $fixtureKey . ':leave-approved-day', 'leave_day', (int) $pdo->lastInsertId());
        $approvalId = ensureApproval($pdo, $fixtureKey . ':approval-leave-approved', 'leave', $approvedId, 'LEAVE-V2-ADMIN-KETUA', $accountId, 'approved', ['super_admin', 'ketua'], $actors, '2026-09-14 09:15:00', '2026-09-14 16:00:00');
        $update = $pdo->prepare('UPDATE hr_leave_requests SET approval_request_id=? WHERE id=?');
        $update->execute([$approvalId, $approvedId]);
    }

    $pendingKey = $fixtureKey . ':leave-pending';
    $pendingId = registryId($pdo, $pendingKey);
    if ($pendingId === null) {
        $insert = $pdo->prepare('INSERT INTO hr_leave_requests(employee_id,leave_type_id,start_date,end_date,requested_days,reason,attachment_path,status,approval_request_id,submitted_at,cancelled_at) VALUES (?,?,?,?,?,?,NULL,\'in_progress\',NULL,?,NULL)');
        $insert->execute([$employeeId, $leaveTypeId, '2026-10-19', '2026-10-19', 1, 'UAT-COMPLETE-EMPLOYEE: permohonan cuti untuk urusan keluarga.', '2026-10-08 09:00:00']);
        $pendingId = (int) $pdo->lastInsertId();
        recordFixture($pdo, $pendingKey, 'leave_request', $pendingId);
        $approvalId = ensureApproval($pdo, $fixtureKey . ':approval-leave-pending', 'leave', $pendingId, 'LEAVE-V2-ADMIN-KETUA', $accountId, 'in_progress', [], $actors, '2026-10-08 09:00:00', null);
        $update = $pdo->prepare('UPDATE hr_leave_requests SET approval_request_id=? WHERE id=?');
        $update->execute([$approvalId, $pendingId]);
    }
    return ['approved_request_id' => $approvedId, 'pending_request_id' => $pendingId];
}

/** @return array<string,mixed> */
function ensureOvertimeHistory(PDO $pdo, string $fixtureKey, int $employeeId, int $accountId, array $actors, array $attendanceByDate, array $salary): array
{
    $justification = $pdo->query('SELECT code FROM hr_overtime_justifications WHERE active=1 ORDER BY sort_order,id LIMIT 1')->fetchColumn();
    if ($justification === false) throw new RuntimeException('Master alasan lembur aktif tidak ditemukan.');
    $rule = $salary['overtime_rule'];
    $hourly = $salary['amounts']['overtime_rate'];
    $minutes = 120;
    $baseAmount = round($hourly * $minutes / 60, 2);
    $overtimeAmount = round($baseAmount * (float) $rule['multiplier'], 2);
    $approvedDate = '2026-09-10';
    $order = ensureOvertimeOrder($pdo, $fixtureKey, 'approved', $employeeId, $actors['manager'], 'UAT-COMPLETE-OT-APPROVED', $approvedDate);
    $approvedId = registryId($pdo, $fixtureKey . ':overtime-approved');
    if ($approvedId === null) {
        $insert = $pdo->prepare(
            'INSERT INTO hr_overtime_requests(request_number,employee_id,order_id,work_date,planned_start,planned_end,actual_minutes,reason,justification_codes,project,evidence_notes,attendance_id,status,approval_request_id,submitted_at,approved_at,cancelled_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NULL,?,?,NULL)'
        );
        $insert->execute([
            'UAT-COMPLETE-OT-APPROVED', $employeeId, $order, $approvedDate,
            $approvedDate . ' 17:00:00', $approvedDate . ' 19:00:00', $minutes,
            'UAT-COMPLETE-EMPLOYEE: penyelesaian laporan bulanan.', json_encode([(string) $justification], JSON_THROW_ON_ERROR),
            'Rekonsiliasi data bulanan', 'Pekerjaan tambahan 120 menit sesudah jam kerja.',
            $attendanceByDate[$approvedDate], 'approved', '2026-09-10 16:30:00', '2026-09-10 19:15:00',
        ]);
        $approvedId = (int) $pdo->lastInsertId();
        recordFixture($pdo, $fixtureKey . ':overtime-approved', 'overtime_request', $approvedId);
        $approvalId = ensureApproval($pdo, $fixtureKey . ':approval-overtime-approved', 'overtime', $approvedId, 'OVERTIME-V1', $accountId, 'approved', ['manager', 'bendahara', 'ketua'], $actors, '2026-09-10 16:30:00', '2026-09-10 19:15:00');
        $update = $pdo->prepare('UPDATE hr_overtime_requests SET approval_request_id=? WHERE id=?');
        $update->execute([$approvalId, $approvedId]);
        $snapshot = json_encode([
            'fixture' => $fixtureKey,
            'rule_code' => $rule['code'],
            'base_component' => 'overtime_rate',
            'divisor' => (float) $rule['divisor'],
            'multiplier' => (float) $rule['multiplier'],
            'hourly_amount' => $hourly,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $calculation = $pdo->prepare('INSERT INTO hr_overtime_calculations(overtime_id,rule_snapshot,eligible_minutes,base_amount,amount,calculated_at,calculation_version) VALUES (?,?,?,?,?,?,?)');
        $calculation->execute([$approvedId, $snapshot, $minutes, $baseAmount, $overtimeAmount, '2026-09-10 19:15:00', 'uat-2026.10']);
        recordFixture($pdo, $fixtureKey . ':overtime-calculation', 'overtime_calculation', (int) $pdo->lastInsertId());
    }

    $pendingDate = '2026-09-25';
    $pendingOrder = ensureOvertimeOrder($pdo, $fixtureKey, 'pending', $employeeId, $actors['manager'], 'UAT-COMPLETE-OT-PENDING', $pendingDate);
    $pendingId = registryId($pdo, $fixtureKey . ':overtime-pending');
    if ($pendingId === null) {
        $insert = $pdo->prepare(
            'INSERT INTO hr_overtime_requests(request_number,employee_id,order_id,work_date,planned_start,planned_end,actual_minutes,reason,justification_codes,project,evidence_notes,attendance_id,status,approval_request_id,submitted_at,approved_at,cancelled_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NULL,?,NULL,NULL)'
        );
        $insert->execute([
            'UAT-COMPLETE-OT-PENDING', $employeeId, $pendingOrder, $pendingDate,
            $pendingDate . ' 17:00:00', $pendingDate . ' 18:30:00', 90,
            'UAT-COMPLETE-EMPLOYEE: penutupan laporan mingguan.', json_encode([(string) $justification], JSON_THROW_ON_ERROR),
            'Rekap mingguan', 'Menunggu persetujuan; data ini sintetis.',
            $attendanceByDate[$pendingDate], 'in_approval', '2026-09-25 16:40:00',
        ]);
        $pendingId = (int) $pdo->lastInsertId();
        recordFixture($pdo, $fixtureKey . ':overtime-pending', 'overtime_request', $pendingId);
        $approvalId = ensureApproval($pdo, $fixtureKey . ':approval-overtime-pending', 'overtime', $pendingId, 'OVERTIME-V1', $accountId, 'in_progress', [], $actors, '2026-09-25 16:40:00', null);
        $update = $pdo->prepare('UPDATE hr_overtime_requests SET approval_request_id=? WHERE id=?');
        $update->execute([$approvalId, $pendingId]);
    }

    return [
        'approved_request_id' => $approvedId,
        'pending_request_id' => $pendingId,
        'amount' => $overtimeAmount,
        'base_amount' => $baseAmount,
        'minutes' => $minutes,
    ];
}

function ensureOvertimeOrder(PDO $pdo, string $fixtureKey, string $suffix, int $employeeId, int $managerId, string $number, string $date): int
{
    $key = $fixtureKey . ':overtime-order:' . $suffix;
    $registered = registryId($pdo, $key);
    if ($registered !== null) return $registered;
    $find = $pdo->prepare('SELECT id FROM hr_overtime_orders WHERE order_number=? LIMIT 1');
    $find->execute([$number]);
    if ($find->fetchColumn() !== false) throw new RuntimeException('Nomor SPKL UAT sudah dipakai; data tidak diubah.');
    $insert = $pdo->prepare('INSERT INTO hr_overtime_orders(order_number,employee_id,work_date,description,issued_by,status) VALUES (?,?,?,?,?,?)');
    $insert->execute([$number, $employeeId, $date, 'UAT-COMPLETE-EMPLOYEE: perintah lembur ' . $suffix . '.', $managerId, $suffix === 'approved' ? 'approved' : 'active']);
    $id = (int) $pdo->lastInsertId();
    recordFixture($pdo, $key, 'overtime_order', $id);
    return $id;
}

/** @return array{trip_id:int,settlement_id:int} */
function ensureBusinessTripHistory(PDO $pdo, string $fixtureKey, int $employeeId, int $accountId, array $actors): array
{
    $tripKey = $fixtureKey . ':business-trip';
    $tripId = registryId($pdo, $tripKey);
    if ($tripId !== null) {
        return ['trip_id' => $tripId, 'settlement_id' => (int) registryId($pdo, $fixtureKey . ':trip-settlement')];
    }
    $number = 'UAT-COMPLETE-TRIP-202608';
    $find = $pdo->prepare('SELECT id FROM hr_business_trips WHERE trip_number=? LIMIT 1');
    $find->execute([$number]);
    if ($find->fetchColumn() !== false) throw new RuntimeException('Nomor perjalanan dinas UAT sudah dipakai; data tidak diubah.');

    $insert = $pdo->prepare(
        'INSERT INTO hr_business_trips(trip_number,trip_name,employee_id,purpose,trip_type,route_type,start_date,end_date,origin,destination,transport_mode,transport_land,hotel_plan,status,version,submitted_payload,last_edited_by,approval_request_id,advance_amount,approved_at,completed_at,claim_status)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,\'settled\',1,?, ?,NULL,?,?,?,\'verified\')'
    );
    $insert->execute([
        $number, '[UAT] Kunjungan koordinasi cabang', $employeeId,
        'UAT-COMPLETE-EMPLOYEE: koordinasi layanan dan rekonsiliasi dokumen.', 'domestic', 'single',
        '2026-08-10', '2026-08-12', 'Jakarta (UAT)', 'Bandung (UAT)', 'Darat',
        'Kendaraan operasional UAT', 'Hotel UAT',
        json_encode(['fixture' => $fixtureKey, 'route' => ['Jakarta (UAT)', 'Bandung (UAT)']], JSON_THROW_ON_ERROR),
        $accountId, 1000000, '2026-08-07 14:00:00', '2026-08-12 18:00:00',
    ]);
    $tripId = (int) $pdo->lastInsertId();
    recordFixture($pdo, $tripKey, 'business_trip', $tripId);
    $approvalId = ensureApproval($pdo, $fixtureKey . ':approval-business-trip', 'business_trip', $tripId, 'BUSINESS-TRIP-V1', $accountId, 'approved', ['manager', 'bendahara'], $actors, '2026-08-07 14:00:00', '2026-08-08 10:00:00');
    $updateTrip = $pdo->prepare('UPDATE hr_business_trips SET approval_request_id=? WHERE id=?');
    $updateTrip->execute([$approvalId, $tripId]);

    $route = $pdo->prepare('INSERT INTO hr_business_trip_routes(trip_id,sequence_no,departure_date,departure_time,origin,destination,transport_mode,transport_class,booking_mode,is_trip_destination,notes,version,updated_by,distance_km) VALUES (?,?,?,?,?,?,?,?,?,1,?,1,?,?)');
    $route->execute([$tripId, 1, '2026-08-10', '07:30:00', 'Jakarta (UAT)', 'Bandung (UAT)', 'Darat', 'Ekonomi', 'company_booked', 'Rute sintetis untuk fixture UAT.', $accountId, 148.0]);
    recordFixture($pdo, $fixtureKey . ':trip-route', 'trip_route', (int) $pdo->lastInsertId());

    $costPlan = $pdo->prepare('INSERT INTO hr_business_trip_cost_plans(trip_id,expense_type,description,unit,source,quantity,unit_amount,planned_amount,entered_by,entered_at,approval_status,approved_amount,version) VALUES (?,?,?,\'day\',\'manual\',?,?,?,?,?,\'approved\',?,1)');
    foreach ([
        ['transport', 'Transport Jakarta-Bandung', 1, 350000.0, 350000.0],
        ['hotel', 'Penginapan dua malam', 2, 325000.0, 650000.0],
        ['meal', 'Konsumsi perjalanan dinas', 3, 100000.0, 300000.0],
    ] as $cost) {
        $costPlan->execute([$tripId, $cost[0], '[UAT] ' . $cost[1], $cost[2], $cost[3], $cost[4], $accountId, '2026-08-07 14:05:00', $cost[4]]);
        recordFixture($pdo, $fixtureKey . ':trip-cost:' . $cost[0], 'trip_cost_plan', (int) $pdo->lastInsertId());
    }

    $settlement = $pdo->prepare('INSERT INTO hr_business_trip_settlements(trip_id,submitted_at,verified_by,verified_at,total_expense,advance_amount,payable_to_employee,refundable_by_employee,status,version,last_edited_by,note) VALUES (?,?,?,?,?,?,?,? ,\'verified\',1,?,?)');
    $settlement->execute([$tripId, '2026-08-13 09:30:00', $actors['bendahara'], '2026-08-14 11:00:00', 1300000, 1000000, 300000, 0, $accountId, 'UAT settlement: biaya perjalanan diverifikasi.']);
    $settlementId = (int) $pdo->lastInsertId();
    recordFixture($pdo, $fixtureKey . ':trip-settlement', 'settlement', $settlementId);

    $expense = $pdo->prepare('INSERT INTO hr_business_trip_expenses(settlement_id,expense_type,description,unit,booking_mode,quantity,unit_amount,rate_snapshot,total_amount,approved_amount,approval_status,route_id,entered_by,entered_at,version,currency,receipt_path,occurred_on) VALUES (?,?,?,?,?,?,?,?,?,?,\'approved\',?,?,?,1,\'IDR\',NULL,?)');
    foreach ([
        ['transport', 'Tiket perjalanan UAT', 'trip', 1, 350000.0, 350000.0, '2026-08-10'],
        ['hotel', 'Penginapan UAT', 'night', 2, 325000.0, 650000.0, '2026-08-10'],
        ['meal', 'Konsumsi UAT', 'day', 3, 100000.0, 300000.0, '2026-08-11'],
    ] as $line) {
        $expense->execute([$settlementId, $line[0], '[UAT] ' . $line[1], $line[2], 'self_reimburse', $line[3], $line[4], $line[4], $line[5], $line[5], $tripId, $accountId, '2026-08-13 09:20:00', $line[6]]);
        recordFixture($pdo, $fixtureKey . ':trip-expense:' . $line[0], 'trip_expense', (int) $pdo->lastInsertId());
    }

    $history = $pdo->prepare('INSERT INTO hr_business_trip_settlement_history(settlement_id,trip_id,actor_id,action,status_before,status_after,total_expense,advance_amount,payable_to_employee,refundable_by_employee,note,expenses_json,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $history->execute([
        $settlementId, $tripId, $actors['bendahara'], 'verified', 'submitted', 'verified',
        1300000, 1000000, 300000, 0, 'Verifikasi settlement contoh UAT.',
        json_encode(['fixture' => $fixtureKey, 'expense_count' => 3, 'receipts' => 'synthetic-no-file'], JSON_THROW_ON_ERROR),
        '2026-08-14 11:00:00',
    ]);
    recordFixture($pdo, $fixtureKey . ':trip-settlement-history', 'settlement_history', (int) $pdo->lastInsertId());
    return ['trip_id' => $tripId, 'settlement_id' => $settlementId];
}

function ensureApproval(PDO $pdo, string $key, string $entityType, int $entityId, string $definitionCode, int $requesterId, string $status, array $approvedRoles, array $actors, string $submittedAt, ?string $completedAt): int
{
    $registered = registryId($pdo, $key);
    if ($registered !== null) return $registered;
    $definition = $pdo->prepare('SELECT id FROM hr_workflow_definitions WHERE code=? AND entity_type=? AND active=1 AND effective_from<=? AND (effective_until IS NULL OR effective_until>=?) ORDER BY version DESC LIMIT 1');
    $definition->execute([$definitionCode, $entityType, substr($submittedAt, 0, 10), substr($submittedAt, 0, 10)]);
    $definitionId = $definition->fetchColumn();
    if ($definitionId === false) throw new RuntimeException('Workflow aktif tidak ditemukan untuk ' . $entityType . '.');
    $stepsQuery = $pdo->prepare('SELECT id,sequence_no,approver_role_code FROM hr_workflow_steps WHERE definition_id=? ORDER BY sequence_no');
    $stepsQuery->execute([(int) $definitionId]);
    $steps = $stepsQuery->fetchAll();
    if ($steps === []) throw new RuntimeException('Workflow fixture tidak mempunyai langkah approval.');

    $correlationId = uuidV4();
    $currentSequence = $status === 'approved' ? (int) $steps[array_key_last($steps)]['sequence_no'] : 1;
    $insert = $pdo->prepare('INSERT INTO hr_approval_requests(entity_type,entity_id,definition_id,requester_id,status,current_sequence,submitted_at,completed_at,correlation_id) VALUES (?,?,?,?,?,?,?,?,?)');
    $insert->execute([$entityType, $entityId, (int) $definitionId, $requesterId, $status, $currentSequence, $submittedAt, $completedAt, $correlationId]);
    $requestId = (int) $pdo->lastInsertId();
    recordFixture($pdo, $key, 'approval_request', $requestId);

    if ($status === 'approved') {
        $decision = $pdo->prepare('INSERT INTO hr_approval_decisions(request_id,step_id,actor_id,decision,note,decided_at) VALUES (?,?,?,\'approved\',?,?)');
        foreach ($steps as $step) {
            $role = (string) $step['approver_role_code'];
            if (!in_array($role, $approvedRoles, true) || !isset($actors[$role])) {
                throw new RuntimeException('Aktor UAT untuk langkah workflow ' . $role . ' tidak tersedia.');
            }
            $decision->execute([$requestId, (int) $step['id'], $actors[$role], 'Keputusan approval sintetis untuk fixture UAT.', $completedAt ?? $submittedAt]);
        }
    }
    return $requestId;
}

function uuidV4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
}

function ensureDraftPayroll(PDO $pdo, string $fixtureKey, int $employeeId, int $policyId, array $salary, array $overtime, string $startDate, string $endDate): array
{
    $periodCode = 'UAT-COMPLETE-2026-09';
    $periodKey = $fixtureKey . ':payroll-period';
    $periodId = registryId($pdo, $periodKey);
    if ($periodId === null) {
        $find = $pdo->prepare('SELECT id FROM hr_payroll_periods WHERE code=? LIMIT 1');
        $find->execute([$periodCode]);
        if ($find->fetchColumn() !== false) throw new RuntimeException('Periode payroll UAT sudah ada tanpa registry.');
        $insert = $pdo->prepare('INSERT INTO hr_payroll_periods(code,start_date,end_date,attendance_cutoff,payment_date,status,policy_id,version) VALUES (?,?,?,?,?,\'review\',?,1)');
        $insert->execute([$periodCode, $startDate, $endDate, $endDate, '2026-10-05', $policyId]);
        $periodId = (int) $pdo->lastInsertId();
        recordFixture($pdo, $periodKey, 'payroll_period', $periodId);
    }

    $payrollKey = $fixtureKey . ':payroll';
    $existingPayroll = registryId($pdo, $payrollKey);
    if ($existingPayroll !== null) return ['id' => $existingPayroll, 'code' => $periodCode, 'status' => 'draft'];
    $find = $pdo->prepare('SELECT id FROM hr_payrolls WHERE period_id=? AND employee_id=? LIMIT 1');
    $find->execute([$periodId, $employeeId]);
    if ($find->fetchColumn() !== false) throw new RuntimeException('Payroll periode UAT sudah ada tanpa registry.');

    $amounts = $salary['amounts'];
    $baseAmounts = $salary['base_amounts'];
    $overtimeAmount = (float) $overtime['amount'];
    $grossUp = $amounts['bpjs_health'] + $amounts['jht_employee'];
    $employeeEarnings = array_sum($baseAmounts) + $amounts['fixed_allowance'] + $overtimeAmount;
    $gross = $employeeEarnings + $grossUp;
    $deductions = $grossUp;
    $net = $gross - $deductions;
    $now = '2026-10-08 10:00:00';
    $snapshot = [
        'fixture' => $fixtureKey,
        'projection_only' => true,
        'finalization_enabled' => false,
        'pph21_enabled' => false,
        'as_of_date' => $endDate,
        'compensation_items' => [
            ['component_code' => 'base_salary', 'amount' => $baseAmounts['base_salary'], 'treatment' => 'employee_earning'],
            ['component_code' => 'position_allowance', 'amount' => $baseAmounts['position_allowance'], 'treatment' => 'employee_earning'],
            ['component_code' => 'transport_allowance', 'amount' => $baseAmounts['transport_allowance'], 'treatment' => 'employee_earning'],
            ['component_code' => 'fixed_allowance', 'amount' => $amounts['fixed_allowance'], 'treatment' => 'employee_earning'],
            ['component_code' => 'UAT-COMPLETE-BPJS-HEALTH', 'amount' => $amounts['bpjs_health'], 'treatment' => 'employee_deduction', 'include_in_gross_up' => true],
            ['component_code' => 'UAT-COMPLETE-JHT', 'amount' => $amounts['jht_employee'], 'treatment' => 'employee_deduction', 'include_in_gross_up' => true],
        ],
        'approved_overtime' => ['request_id' => $overtime['approved_request_id'], 'minutes' => $overtime['minutes'], 'amount' => $overtimeAmount],
        'gross_up_offset' => $grossUp,
        'gross' => $gross,
        'deductions' => $deductions,
        'net' => $net,
    ];
    $snapshotJson = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $inputHash = hash('sha256', $snapshotJson);
    $insertPayroll = $pdo->prepare('INSERT INTO hr_payrolls(period_id,employee_id,gross,deductions,net,status,input_hash,calculated_at,finalized_at) VALUES (?,?,?,?,?,\'draft\',?,?,NULL)');
    $insertPayroll->execute([$periodId, $employeeId, $gross, $deductions, $net, $inputHash, $now]);
    $payrollId = (int) $pdo->lastInsertId();
    recordFixture($pdo, $payrollKey, 'payroll', $payrollId);

    $details = [
        ['base_salary', $salary['component_ids']['base_salary'], $salary['assignment_ids']['base_salary'], 'Gaji pokok UAT', 1, $baseAmounts['base_salary'], $baseAmounts['base_salary']],
        ['position_allowance', $salary['component_ids']['position_allowance'], $salary['assignment_ids']['position_allowance'], 'Tunjangan jabatan UAT', 1, $baseAmounts['position_allowance'], $baseAmounts['position_allowance']],
        ['transport_allowance', $salary['component_ids']['transport_allowance'], $salary['assignment_ids']['transport_allowance'], 'Tunjangan transport UAT', 1, $baseAmounts['transport_allowance'], $baseAmounts['transport_allowance']],
        ['fixed_allowance', $salary['component_ids']['fixed_allowance'], $salary['assignment_ids']['fixed_allowance'], 'Tunjangan tetap UAT', 1, $amounts['fixed_allowance'], $amounts['fixed_allowance']],
        ['overtime', $salary['component_ids']['overtime_rate'], $overtime['approved_request_id'], 'Upah lembur disetujui (2 jam)', 2, round($overtimeAmount / 2, 2), $overtimeAmount],
        ['bpjs_health_employee', $salary['component_ids']['bpjs_health'], $salary['assignment_ids']['bpjs_health'], 'BPJS Kesehatan pekerja UAT', 1, $amounts['bpjs_health'], -$amounts['bpjs_health']],
        ['jamsostek_employee', $salary['component_ids']['jht_employee'], $salary['assignment_ids']['jht_employee'], 'Jamsostek JHT pekerja UAT', 1, $amounts['jht_employee'], -$amounts['jht_employee']],
        ['gross_up_offset', null, null, 'Gross-up potongan BPJS dan Jamsostek UAT', 1, $grossUp, $grossUp],
    ];
    $insertDetail = $pdo->prepare('INSERT INTO hr_payroll_details(payroll_id,component_id,source_type,source_id,description,quantity,rate,amount,metadata) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($details as [$sourceType, $componentId, $sourceId, $description, $quantity, $rate, $amount]) {
        $metadata = json_encode(['fixture' => $fixtureKey, 'projection_only' => true], JSON_THROW_ON_ERROR);
        $insertDetail->execute([$payrollId, $componentId, $sourceType, $sourceId, $description, $quantity, $rate, $amount, $metadata]);
    }
    $insertSnapshot = $pdo->prepare('INSERT INTO hr_payroll_input_snapshots(payroll_id,source,payload,source_hash,captured_at) VALUES (?,?,?,?,?)');
    $insertSnapshot->execute([$payrollId, 'employee_compensation', $snapshotJson, $inputHash, $now]);
    recordFixture($pdo, $fixtureKey . ':payroll-snapshot', 'payroll_snapshot', (int) $pdo->lastInsertId());
    $activity = json_encode([
        'fixture' => $fixtureKey,
        'attendance_days' => 20,
        'leave_days' => 1,
        'holiday_days' => 1,
        'overtime_minutes' => $overtime['minutes'],
        'projection_only' => true,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    $insertSnapshot->execute([$payrollId, 'attendance_overtime', $activity, hash('sha256', $activity), $now]);
    recordFixture($pdo, $fixtureKey . ':payroll-attendance-snapshot', 'payroll_snapshot', (int) $pdo->lastInsertId());
    return ['id' => $payrollId, 'code' => $periodCode, 'status' => 'draft'];
}

function draftPayrollPolicyId(PDO $pdo): int
{
    $statement = $pdo->prepare('SELECT id,config FROM hr_payroll_policies WHERE code=? ORDER BY version DESC LIMIT 1');
    $statement->execute(['draft-default']);
    $row = $statement->fetch();
    if (!is_array($row)) throw new RuntimeException('Policy draft-default tidak ditemukan.');
    $config = json_decode((string) $row['config'], true);
    if (!is_array($config)) throw new RuntimeException('Policy payroll draft tidak valid.');
    if (($config['finalization_enabled'] ?? false) === true || ($config['production_enabled'] ?? false) === true) {
        throw new RuntimeException('Policy payroll mengizinkan finalisasi/produksi; fixture draft dibatalkan.');
    }
    return (int) $row['id'];
}

function insertEmployeeDocument(PDO $pdo, string $fixtureKey, int $employeeId, string $relativePath, string $contents, int $uploaderId, string $createdAt): int
{
    $key = $fixtureKey . ':employee-document';
    $registered = registryId($pdo, $key);
    if ($registered !== null) return $registered;
    $find = $pdo->prepare('SELECT id FROM hr_employee_documents WHERE employee_id=? AND original_name=? LIMIT 1');
    $find->execute([$employeeId, 'UAT-SK-Karyawan.pdf']);
    if ($find->fetchColumn() !== false) throw new RuntimeException('Dokumen UAT sudah ada tanpa registry; record tidak diubah.');
    $insert = $pdo->prepare('INSERT INTO hr_employee_documents(employee_id,original_name,storage_path,mime_type,extension,file_size,sha256,uploaded_by,created_at,archived_at,archived_by) VALUES (?,?,?,?,?,?,?,?,?,NULL,NULL)');
    $insert->execute([$employeeId, 'UAT-SK-Karyawan.pdf', $relativePath, 'application/pdf', 'pdf', strlen($contents), hash('sha256', $contents), $uploaderId, $createdAt]);
    $id = (int) $pdo->lastInsertId();
    recordFixture($pdo, $key, 'employee_document', $id);
    return $id;
}

function ensureNotification(PDO $pdo, string $fixtureKey, int $recipientId, string $createdAt): void
{
    $key = $fixtureKey . ':notification';
    if (registryId($pdo, $key) !== null) return;
    $insert = $pdo->prepare('INSERT INTO hr_notifications(recipient_id,type,title,message,route,payload,read_at,created_at) VALUES (?,?,?,?,?,?,NULL,?)');
    $payload = json_encode(['fixture' => $fixtureKey, 'synthetic' => true], JSON_THROW_ON_ERROR);
    $insert->execute([$recipientId, 'uat_fixture', 'UAT: Data HRIS karyawan siap diuji', 'Profil dan data terkait sudah disiapkan untuk pengujian lokal.', 'HRD-Dashboard', $payload, $createdAt]);
    recordFixture($pdo, $key, 'notification', (int) $pdo->lastInsertId());
}

function ensureAudit(PDO $pdo, string $fixtureKey, int $actorId, int $employeeId, string $createdAt, array $modules): void
{
    $key = $fixtureKey . ':audit';
    if (registryId($pdo, $key) !== null) return;
    $correlation = uuidV4();
    $after = json_encode(['fixture' => $fixtureKey, 'employee_id' => $employeeId, 'modules' => $modules, 'synthetic' => true], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    $insert = $pdo->prepare('INSERT INTO hr_audit_logs(actor_id,event_name,aggregate_type,aggregate_id,correlation_id,before_payload,after_payload,created_at) VALUES (?,?,?,?,?,NULL,?,?)');
    $insert->execute([$actorId, 'hr.uat.complete_employee.seeded', 'employee', $employeeId, $correlation, $after, $createdAt]);
    recordFixture($pdo, $key, 'audit_log', (int) $pdo->lastInsertId());
}

function privateDocumentRoot(string $root): string
{
    $configured = trim((string) ($_ENV['HRD_PRIVATE_STORAGE_PATH'] ?? getenv('HRD_PRIVATE_STORAGE_PATH') ?: ''));
    if ($configured !== '') return absolutePath($root, $configured);
    return dirname($root, 3) . DIRECTORY_SEPARATOR . 'hrd-private-documents';
}

function privateDocumentPath(string $privateRoot, string $relativePath, bool $createDirectory): string
{
    $normalized = str_replace('\\', '/', $relativePath);
    if ($normalized === '' || str_starts_with($normalized, '/') || preg_match('~(^|/)\.\.?(/|$)~', $normalized)) {
        throw new RuntimeException('Path dokumen privat fixture tidak valid.');
    }
    $target = rtrim($privateRoot, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
    $directory = dirname($target);
    if ($createDirectory && !is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
        throw new RuntimeException('Direktori dokumen privat tidak dapat dibuat.');
    }
    return $target;
}

function minimalPdf(array $lines): string
{
    $commands = ["BT", "/F1 16 Tf", "50 790 Td"];
    foreach ($lines as $index => $line) {
        if ($index > 0) $commands[] = '0 -32 Td';
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $line);
        $commands[] = '(' . $escaped . ') Tj';
    }
    $commands[] = 'ET';
    $stream = implode("\n", $commands) . "\n";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream',
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    for ($index = 1; $index < count($offsets); $index++) {
        $pdf .= sprintf('%010d 00000 n ', $offsets[$index]) . "\n";
    }
    $pdf .= 'trailer' . "\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    return $pdf;
}

/** @return array{accounts:array<string,mixed>,generated_at?:string,warning?:string} */
function readCredentials(string $path): array
{
    if (!is_file($path)) return ['accounts' => []];
    $contents = file_get_contents($path);
    $decoded = is_string($contents) ? json_decode($contents, true) : null;
    if (!is_array($decoded) || !isset($decoded['accounts']) || !is_array($decoded['accounts'])) {
        throw new RuntimeException('File kredensial UAT memiliki format yang tidak valid.');
    }
    return $decoded;
}

function writeCredentials(string $path, array $credentials): void
{
    $json = json_encode($credentials, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) throw new RuntimeException('Kredensial UAT tidak dapat diserialisasi.');
    $directory = dirname($path);
    if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
        throw new RuntimeException('Direktori kredensial privat tidak dapat dibuat.');
    }
    $temporary = $path . '.tmp-' . bin2hex(random_bytes(6));
    if (file_put_contents($temporary, $json . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException('File kredensial UAT tidak dapat ditulis.');
    }
    @chmod($temporary, 0600);
    if (!rename($temporary, $path)) {
        @unlink($temporary);
        throw new RuntimeException('File kredensial UAT tidak dapat dipasang.');
    }
    @chmod($path, 0600);
}

function restoreCredentials(string $path, ?string $contents): void
{
    if ($contents === null) {
        if (is_file($path)) @unlink($path);
        return;
    }
    file_put_contents($path, $contents, LOCK_EX);
    @chmod($path, 0600);
}

function createVerifiedBackup(array $config, string $root, string $directory): array
{
    if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
        throw new RuntimeException('Direktori backup lokal tidak dapat dibuat.');
    }
    if (!is_writable($directory)) throw new RuntimeException('Direktori backup lokal tidak dapat ditulis.');
    $path = $directory . DIRECTORY_SEPARATOR . 'uat-complete-employee-before-' . date('Ymd-His') . '.sql';
    $dump = findMysqldump();
    $output = fopen($path, 'wb');
    if ($output === false) throw new RuntimeException('File backup lokal tidak dapat dibuat.');
    $environment = getenv();
    if (!is_array($environment)) $environment = [];
    $environment['MYSQL_PWD'] = $config['pass'];
    $dumpHost = $config['host'] === '127.0.0.1' ? '::1' : $config['host'];
    $process = proc_open(
        [$dump, '--host=' . $dumpHost, '--port=' . $config['port'], '--user=' . $config['user'], '--single-transaction', '--routines', '--triggers', $config['name']],
        [1 => $output, 2 => ['pipe', 'w']],
        $pipes,
        $root,
        $environment,
        ['bypass_shell' => true]
    );
    if (!is_resource($process)) {
        fclose($output);
        @unlink($path);
        throw new RuntimeException('mysqldump lokal tidak dapat dijalankan.');
    }
    stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    fclose($output);
    $exitCode = proc_close($process);
    $size = is_file($path) ? (int) filesize($path) : 0;
    $sha256 = $size > 0 ? (hash_file('sha256', $path) ?: '') : '';
    if ($exitCode !== 0 || $size < 1024 || $sha256 === '') {
        @unlink($path);
        throw new RuntimeException('Backup penuh lokal gagal diverifikasi; tidak ada data yang dibuat.');
    }
    return ['path' => $path, 'sha256' => $sha256, 'size' => $size];
}

function findMysqldump(): string
{
    $configured = (string) ($_ENV['KJPPT_MYSQLDUMP'] ?? '');
    if ($configured !== '' && is_file($configured)) return $configured;
    $candidates = glob('D:/Laragon/bin/mysql/*/bin/mysqldump.exe') ?: [];
    return $candidates[0] ?? 'mysqldump';
}
