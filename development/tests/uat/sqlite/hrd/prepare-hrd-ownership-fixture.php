<?php

declare(strict_types=1);

use app\Database\DatabaseConfig;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';
require_once __DIR__ . '/hrd-role-test-paths.php';

$runId = (string) (getenv('KJPPT_SQLITE_E2E_RUN_ID') ?: '');
$runDirectoryValue = (string) (getenv('KJPPT_SQLITE_E2E_RUN_DIR') ?: '');
$databasePath = (string) (getenv('DB_SQLITE_PATH') ?: '');
$temporaryRoot = realpath(sys_get_temp_dir());
$runDirectory = $runDirectoryValue === '' ? false : realpath($runDirectoryValue);
if (getenv('KJPPT_SQLITE_E2E') !== '1'
    || getenv('APP_ENV') !== 'testing'
    || getenv('DB_DRIVER') !== 'sqlite'
    || preg_match('/^[a-z0-9-]{1,60}$/', $runId) !== 1
    || $temporaryRoot === false
    || $runDirectory === false
    || is_link($runDirectoryValue)
    || !hrdRoleTestPathWithin($runDirectory, $temporaryRoot)
    || dirname($runDirectory) !== $temporaryRoot
    || !str_starts_with(basename($runDirectory), 'kjppt-sqlite-e2e-')
    || $databasePath !== $runDirectory . DIRECTORY_SEPARATOR . 'authorization.sqlite'
    || !is_file($databasePath)
) {
    fwrite(STDERR, "HRD ownership setup requires a validated disposable SQLite E2E run.\n");
    exit(2);
}

$pdo = DatabaseConfig::fromEnvironment([
    'APP_ENV' => 'testing',
    'DB_DRIVER' => 'sqlite',
    'DB_SQLITE_PATH' => $databasePath,
])->connect();
$runMarker = $pdo->query('SELECT run_id FROM e2e_run_marker LIMIT 1')->fetchColumn();
if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() !== 1
    || !is_string($runMarker)
    || !hash_equals($runId, $runMarker)
) {
    fwrite(STDERR, "HRD ownership setup did not match this disposable SQLite run.\n");
    exit(3);
}

$actorIds = [];
$actorQuery = $pdo->prepare('SELECT idAnggota FROM anggota WHERE nomorPekerja=? LIMIT 1');
foreach (['super_admin' => 'SYNTHETIC-SUPER_ADMIN', 'employee' => 'SYNTHETIC-EMPLOYEE'] as $roleCode => $workerNumber) {
    $actorQuery->execute([$workerNumber]);
    $actorId = (int) $actorQuery->fetchColumn();
    if ($actorId < 1) {
        fwrite(STDERR, "A synthetic actor required for the ownership check is missing.\n");
        exit(4);
    }
    $actorIds[$roleCode] = $actorId;
}

$employeeQuery = $pdo->prepare('SELECT id FROM hr_employees WHERE idAnggota=? AND deleted_at IS NULL LIMIT 1');
$employeeQuery->execute([$actorIds['super_admin']]);
$superAdminEmployeeId = $employeeQuery->fetchColumn();
if ($superAdminEmployeeId === false) {
    $pdo->prepare(
        'INSERT INTO hr_employees (idAnggota, employee_number, employment_status, employment_type, join_date, deleted_at)
         VALUES (?, ?, \'active\', \'permanent\', \'2000-01-01\', NULL)'
    )->execute([$actorIds['super_admin'], 'SYNTHETIC-SUPER_ADMIN']);
    $superAdminEmployeeId = (int) $pdo->lastInsertId();
} else {
    $superAdminEmployeeId = (int) $superAdminEmployeeId;
}
$employeeQuery->execute([$actorIds['employee']]);
$foreignEmployeeId = (int) $employeeQuery->fetchColumn();
if ($foreignEmployeeId < 1 || $foreignEmployeeId === $superAdminEmployeeId) {
    fwrite(STDERR, "The synthetic foreign employee is not separate from superadmin.\n");
    exit(5);
}

$assignmentExists = $pdo->prepare('SELECT 1 FROM hr_employee_assignments WHERE employee_id=? LIMIT 1');
$assignmentExists->execute([$superAdminEmployeeId]);
if ($assignmentExists->fetchColumn() === false) {
    $pdo->prepare('INSERT INTO hr_employee_assignments (employee_id, effective_from) VALUES (?, \'2000-01-01\')')
        ->execute([$superAdminEmployeeId]);
}
$insertDocument = $pdo->prepare(
    'INSERT INTO hr_employee_documents (employee_id, original_name, storage_path, mime_type, file_size, created_at, uploaded_by, archived_at)
     VALUES (?, ?, ?, ?, 1, CURRENT_TIMESTAMP, ?, NULL)'
);
$insertDocument->execute([
    $foreignEmployeeId,
    'synthetic-owner-check.pdf',
    '../../outside-synthetic-owner-check.pdf',
    'application/pdf',
    $actorIds['super_admin'],
]);

fwrite(STDOUT, json_encode([
    'status' => 'ready',
    'synthetic_only' => true,
    'foreign_document_id' => (int) $pdo->lastInsertId(),
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
