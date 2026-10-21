<?php

declare(strict_types=1);

use app\Database\DatabaseConfig;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';

function hrdE2ePathWithin(string $candidate, string $parent): bool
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
$sessionDirectoryValue = (string) (getenv('KJPPT_SQLITE_E2E_SESSION_DIR') ?: '');
$databasePath = (string) (getenv('DB_SQLITE_PATH') ?: '');
$sessionId = (string) ($argv[1] ?? '');
$temporaryRoot = realpath(sys_get_temp_dir());
$runDirectory = $runDirectoryValue === '' ? false : realpath($runDirectoryValue);
$sessionDirectory = $sessionDirectoryValue === '' ? false : realpath($sessionDirectoryValue);

if (getenv('KJPPT_SQLITE_E2E') !== '1'
    || getenv('APP_ENV') !== 'testing'
    || getenv('DB_DRIVER') !== 'sqlite'
    || preg_match('/^[a-z0-9-]{1,60}$/', $runId) !== 1
    || preg_match('/^[A-Za-z0-9,-]{22,256}$/', $sessionId) !== 1
    || $temporaryRoot === false
    || $runDirectory === false
    || $sessionDirectory === false
    || is_link($runDirectoryValue)
    || is_link($sessionDirectoryValue)
    || !hrdE2ePathWithin($runDirectory, $temporaryRoot)
    || dirname($runDirectory) !== $temporaryRoot
    || !str_starts_with(basename($runDirectory), 'kjppt-sqlite-e2e-')
    || $sessionDirectory !== $runDirectory . DIRECTORY_SEPARATOR . 'sessions'
    || $databasePath !== $runDirectory . DIRECTORY_SEPARATOR . 'authorization.sqlite'
    || !is_file($databasePath)
) {
    fwrite(STDERR, "HRD session reads require a validated synthetic SQLite E2E run.\n");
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
    fwrite(STDERR, "HRD session reads did not match this disposable SQLite run.\n");
    exit(3);
}

session_save_path($sessionDirectory);
session_id($sessionId);
if (session_save_path() !== $sessionDirectory || session_id() !== $sessionId) {
    fwrite(STDERR, "HRD synthetic session storage could not be selected.\n");
    exit(4);
}
if (!session_start()) {
    fwrite(STDERR, "HRD synthetic session could not be read.\n");
    exit(5);
}
$admin = $_SESSION['admin'] ?? null;
$actorId = is_object($admin) && isset($admin->idAnggota) ? (int) $admin->idAnggota : 0;
$workspace = $_SESSION['workspace'] ?? null;
$hasImpersonation = isset($_SESSION['hrd_impersonation']);
$csrfToken = is_string($_SESSION['_hrd_csrf'] ?? null) ? $_SESSION['_hrd_csrf'] : '';
session_write_close();
if ($actorId < 1 || preg_match('/^[a-f0-9]{64}$/', $csrfToken) !== 1) {
    fwrite(STDERR, "The selected session does not contain a synthetic HRD actor.\n");
    exit(6);
}

$roleQuery = $pdo->prepare(
    'SELECT r.code
     FROM hr_account_roles ar
     JOIN hr_roles r ON r.id = ar.role_id
     WHERE ar.idAnggota = ? AND r.workspace = ? AND r.is_active = 1 AND r.deleted_at IS NULL
     ORDER BY r.code'
);
$roleQuery->execute([$actorId, 'hrd']);
$roleCodes = array_map(static fn (array $row): string => (string) $row['code'], $roleQuery->fetchAll(PDO::FETCH_ASSOC));
if ($roleCodes === []) {
    fwrite(STDERR, "The selected session actor is not assigned a seeded HRD role.\n");
    exit(7);
}

fwrite(STDOUT, json_encode([
    'actor_id' => $actorId,
    'workspace' => is_string($workspace) ? $workspace : null,
    'role_codes' => $roleCodes,
    'hrd_impersonation' => $hasImpersonation,
    'csrf_token' => $csrfToken,
    'synthetic_only' => true,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
