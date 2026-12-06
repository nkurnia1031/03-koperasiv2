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
    fwrite(STDERR, "HRD fixture setup requires a validated disposable SQLite E2E run.\n");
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
    fwrite(STDERR, "HRD fixture setup did not match this disposable SQLite run.\n");
    exit(3);
}

$invalidActors = (int) $pdo->query(
    "SELECT COUNT(*)
     FROM hr_account_roles ar
     JOIN hr_roles r ON r.id = ar.role_id
     JOIN anggota a ON a.idAnggota = ar.idAnggota
     WHERE r.workspace = 'hrd' AND a.nomorPekerja NOT LIKE 'SYNTHETIC-%'"
)->fetchColumn();
if ($invalidActors !== 0) {
    fwrite(STDERR, "HRD fixture contains a non-synthetic actor; no role dates were changed.\n");
    exit(4);
}

$updated = $pdo->exec(
    "UPDATE hr_account_roles
     SET effective_from = '2000-01-01', effective_until = NULL
     WHERE role_id IN (
         SELECT id FROM hr_roles WHERE workspace = 'hrd' AND is_active = 1 AND deleted_at IS NULL
     )"
);
$activeRoles = (int) $pdo->query(
    "SELECT COUNT(DISTINCT r.code)
     FROM hr_account_roles ar
     JOIN hr_roles r ON r.id = ar.role_id
     JOIN anggota a ON a.idAnggota = ar.idAnggota
     WHERE r.workspace = 'hrd'
       AND r.is_active = 1
       AND r.deleted_at IS NULL
       AND a.login_status = 'active'
       AND date(ar.effective_from) <= CURRENT_DATE
       AND (ar.effective_until IS NULL OR date(ar.effective_until) >= CURRENT_DATE)"
)->fetchColumn();
if ($updated === false || $activeRoles < 1) {
    fwrite(STDERR, "The synthetic HRD role assignments could not be activated for SQLite E2E.\n");
    exit(5);
}

$columnExists = static function (string $table, string $column) use ($pdo): bool {
    $rows = $pdo->query('PRAGMA table_info("' . $table . '")')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        if (($row['name'] ?? null) === $column) {
            return true;
        }
    }

    return false;
};
$addColumn = static function (string $table, string $column, string $definition) use ($pdo, $columnExists): void {
    if (!$columnExists($table, $column)) {
        $pdo->exec('ALTER TABLE "' . $table . '" ADD COLUMN "' . $column . '" ' . $definition);
    }
};

foreach ([
    'email' => 'TEXT NULL', 'noTelepon' => 'TEXT NULL', 'noKTP' => 'TEXT NULL', 'npwp' => 'TEXT NULL',
    'tempatLahir' => 'TEXT NULL', 'tanggalLahir' => 'TEXT NULL', 'foto' => 'TEXT NULL', 'alamat' => 'TEXT NULL',
    'kelurahan' => 'TEXT NULL', 'kecamatan' => 'TEXT NULL', 'kota' => 'TEXT NULL', 'kodePos' => 'TEXT NULL',
    'namaIbuKandung' => 'TEXT NULL', 'namaAhliWaris' => 'TEXT NULL', 'hubunganAhliWaris' => 'TEXT NULL',
    'statusPerkawinan' => 'TEXT NULL', 'statusTempatTinggal' => 'TEXT NULL', 'jk' => 'TEXT NULL',
    'agama' => 'TEXT NULL', 'pendidikan' => 'TEXT NULL', 'updated_at' => 'TEXT NULL',
] as $column => $definition) {
    $addColumn('anggota', $column, $definition);
}
foreach ([
    'employment_type' => 'TEXT NULL', 'ptkp_status' => 'TEXT NULL', 'join_date' => 'TEXT NULL',
    'end_date' => 'TEXT NULL', 'emergency_name' => 'TEXT NULL', 'emergency_phone' => 'TEXT NULL',
    'bank_name' => 'TEXT NULL', 'bank_account_number' => 'TEXT NULL', 'bank_account_holder' => 'TEXT NULL',
    'updated_at' => 'TEXT NULL',
] as $column => $definition) {
    $addColumn('hr_employees', $column, $definition);
}

$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS hr_departments (id INTEGER PRIMARY KEY, name TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL);
CREATE TABLE IF NOT EXISTS hr_positions (id INTEGER PRIMARY KEY, name TEXT NOT NULL, department_id INTEGER NULL, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL);
CREATE TABLE IF NOT EXISTS hr_grades (id INTEGER PRIMARY KEY, name TEXT NOT NULL, sort_order INTEGER NOT NULL DEFAULT 0, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL);
CREATE TABLE IF NOT EXISTS hr_work_locations (id INTEGER PRIMARY KEY, name TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL);
CREATE TABLE IF NOT EXISTS hr_work_schedules (id INTEGER PRIMARY KEY, name TEXT NOT NULL, start_time TEXT NULL, end_time TEXT NULL, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL);
CREATE TABLE IF NOT EXISTS hr_employee_assignments (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, effective_from TEXT NOT NULL,
    effective_until TEXT NULL, department_id INTEGER NULL, position_id INTEGER NULL, grade_id INTEGER NULL,
    location_id INTEGER NULL, schedule_id INTEGER NULL
);
CREATE TABLE IF NOT EXISTS hr_employee_documents (
    id INTEGER PRIMARY KEY AUTOINCREMENT, employee_id INTEGER NOT NULL, original_name TEXT NOT NULL,
    storage_path TEXT NOT NULL, mime_type TEXT NOT NULL, file_size INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL, uploaded_by INTEGER NOT NULL, archived_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS hr_audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INTEGER NOT NULL, event_name TEXT NOT NULL,
    aggregate_type TEXT NOT NULL, aggregate_id INTEGER NOT NULL, before_payload TEXT NULL,
    after_payload TEXT NULL, created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS hr_salary_components (
    id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL, name TEXT NOT NULL, type TEXT NOT NULL,
    taxable INTEGER NOT NULL DEFAULT 0, include_in_gross_up INTEGER NOT NULL DEFAULT 0, is_fixed INTEGER NOT NULL DEFAULT 0,
    default_amount TEXT NOT NULL DEFAULT '0', category TEXT NOT NULL, assignment_mode TEXT NOT NULL,
    calculation_basis TEXT NOT NULL, formula_type TEXT NOT NULL, quantity_source_code TEXT NULL,
    base_component_code TEXT NULL, active INTEGER NOT NULL DEFAULT 1, is_system_default INTEGER NOT NULL DEFAULT 0,
    deleted_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS hr_salary_component_levels (
    id INTEGER PRIMARY KEY AUTOINCREMENT, component_id INTEGER NOT NULL, level_code TEXT NOT NULL,
    level_name TEXT NOT NULL, amount TEXT NOT NULL, effective_from TEXT NOT NULL, effective_until TEXT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS hr_salary_component_global_statuses (
    id INTEGER PRIMARY KEY AUTOINCREMENT, component_id INTEGER NOT NULL, is_enabled INTEGER NOT NULL,
    effective_from TEXT NOT NULL, actor_id INTEGER NOT NULL, created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS hr_salary_component_changes (
    id INTEGER PRIMARY KEY AUTOINCREMENT, component_id INTEGER NULL, component_code TEXT NOT NULL DEFAULT '',
    proposal_type TEXT NOT NULL, status TEXT NOT NULL, requested_by INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS hr_payroll_tax_rule_versions (
    id INTEGER PRIMARY KEY AUTOINCREMENT, source_reference TEXT NOT NULL, source_version TEXT NOT NULL,
    effective_from TEXT NOT NULL, draft_effective_date TEXT NULL, status TEXT NOT NULL DEFAULT 'draft',
    approved_effective_date TEXT NULL, approved_by INTEGER NULL, approved_at TEXT NULL,
    created_by INTEGER NULL, updated_by INTEGER NULL, created_at TEXT NULL, updated_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS hr_payroll_tax_brackets (
    id INTEGER PRIMARY KEY AUTOINCREMENT, tax_rule_version_id INTEGER NOT NULL DEFAULT 0, ptkp_status TEXT NOT NULL,
    gross_min TEXT NOT NULL, gross_max TEXT NULL, rate_percent TEXT NOT NULL, effective_from TEXT NOT NULL,
    effective_until TEXT NULL, active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT NULL,
    created_by INTEGER NULL, updated_by INTEGER NULL, created_at TEXT NULL, updated_at TEXT NULL
);
SQL);

$actors = $pdo->query(
    "SELECT DISTINCT a.idAnggota, a.nomorPekerja
     FROM anggota a
     JOIN hr_account_roles ar ON ar.idAnggota = a.idAnggota
     JOIN hr_roles r ON r.id = ar.role_id
     WHERE r.workspace = 'hrd' AND a.nomorPekerja LIKE 'SYNTHETIC-%'
     ORDER BY a.idAnggota"
)->fetchAll(PDO::FETCH_ASSOC);
$employeeIdsByWorkerNumber = [];
$insertEmployee = $pdo->prepare(
    'INSERT INTO hr_employees (idAnggota, employee_number, employment_status, employment_type, join_date, deleted_at)
     VALUES (?, ?, \'active\', \'permanent\', \'2000-01-01\', NULL)'
);
$findEmployee = $pdo->prepare('SELECT id FROM hr_employees WHERE idAnggota=? AND deleted_at IS NULL LIMIT 1');
$insertAssignment = $pdo->prepare(
    'INSERT INTO hr_employee_assignments (employee_id, effective_from, effective_until) VALUES (?, \'2000-01-01\', NULL)'
);
foreach ($actors as $actor) {
    $workerNumber = (string) $actor['nomorPekerja'];
    $actorId = (int) $actor['idAnggota'];
    $pdo->prepare('UPDATE anggota SET email=?, noTelepon=?, alamat=? WHERE idAnggota=?')
        ->execute([strtolower($workerNumber) . '@example.test', '0000000000', 'Alamat sintetis', $actorId]);

    if (!in_array($workerNumber, ['SYNTHETIC-EMPLOYEE', 'SYNTHETIC-MANAGER'], true)) {
        continue;
    }

    $findEmployee->execute([$actorId]);
    $employeeId = $findEmployee->fetchColumn();
    if ($employeeId === false) {
        $insertEmployee->execute([$actorId, $workerNumber]);
        $employeeId = (int) $pdo->lastInsertId();
    } else {
        $employeeId = (int) $employeeId;
        $pdo->prepare(
            "UPDATE hr_employees SET employment_status='active', employment_type='permanent', join_date='2000-01-01' WHERE id=?"
        )->execute([$employeeId]);
    }
    $employeeIdsByWorkerNumber[$workerNumber] = $employeeId;
    $assignmentExists = $pdo->prepare('SELECT 1 FROM hr_employee_assignments WHERE employee_id=? LIMIT 1');
    $assignmentExists->execute([$employeeId]);
    if ($assignmentExists->fetchColumn() === false) {
        $insertAssignment->execute([$employeeId]);
    }
}

$employeeId = $employeeIdsByWorkerNumber['SYNTHETIC-EMPLOYEE'] ?? 0;
if ($employeeId < 1) {
    fwrite(STDERR, "The synthetic employee identity is required for HRD role workflows.\n");
    exit(6);
}

fwrite(STDOUT, json_encode([
    'status' => 'ready',
    'synthetic_only' => true,
    'active_hrd_roles' => $activeRoles,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
