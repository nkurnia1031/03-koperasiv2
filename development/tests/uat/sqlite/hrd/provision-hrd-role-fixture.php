<?php

declare(strict_types=1);

use app\Database\DatabaseConfig;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';

function hrdFixturePathWithin(string $candidate, string $parent): bool
{
    $candidate = rtrim(str_replace('\\', '/', $candidate), '/');
    $parent = rtrim(str_replace('\\', '/', $parent), '/');
    if (DIRECTORY_SEPARATOR === '\\') {
        $candidate = strtolower($candidate);
        $parent = strtolower($parent);
    }

    return $candidate === $parent || str_starts_with($candidate, $parent . '/');
}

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
    || !hrdFixturePathWithin($runDirectory, $temporaryRoot)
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

fwrite(STDOUT, json_encode([
    'status' => 'ready',
    'synthetic_only' => true,
    'active_hrd_roles' => $activeRoles,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
