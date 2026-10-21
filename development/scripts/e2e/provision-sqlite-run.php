<?php

declare(strict_types=1);

use app\Database\DatabaseConfig;
use Tests\Access\SqliteAuthorizationFixture;

function sqliteE2ePathIsWithin(string $path, string $parent): bool
{
    $normalizedPath = rtrim(str_replace('\\', '/', $path), '/');
    $normalizedParent = rtrim(str_replace('\\', '/', $parent), '/');
    if (DIRECTORY_SEPARATOR === '\\') {
        $normalizedPath = strtolower($normalizedPath);
        $normalizedParent = strtolower($normalizedParent);
    }

    return $normalizedPath !== $normalizedParent
        && str_starts_with($normalizedPath, $normalizedParent . '/');
}

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
require_once $root . '/development/tests/Access/SqliteAuthorizationFixture.php';

$runId = (string) (getenv('KJPPT_SQLITE_E2E_RUN_ID') ?: '');
if (getenv('KJPPT_SQLITE_E2E') !== '1'
    || getenv('APP_ENV') !== 'testing'
    || getenv('DB_DRIVER') !== 'sqlite'
    || preg_match('/^[a-z0-9-]{1,60}$/', $runId) !== 1
) {
    fwrite(STDERR, "SQLite E2E provisioning requires an explicit synthetic test run.\n");
    exit(2);
}

$temporaryRoot = realpath(sys_get_temp_dir());
$runDirectoryValue = (string) (getenv('KJPPT_SQLITE_E2E_RUN_DIR') ?: '');
$databasePath = (string) (getenv('DB_SQLITE_PATH') ?: '');
$runDirectory = $runDirectoryValue === '' ? false : realpath($runDirectoryValue);
$databaseParent = $databasePath === '' ? false : realpath(dirname($databasePath));
if ($temporaryRoot === false
    || $runDirectory === false
    || !is_dir($runDirectory)
    || is_link($runDirectoryValue)
    || !sqliteE2ePathIsWithin($runDirectory, $temporaryRoot)
    || dirname($runDirectory) !== $temporaryRoot
    || !str_starts_with(basename($runDirectory), 'kjppt-sqlite-e2e-')
    || $databaseParent !== $runDirectory
    || basename($databasePath) !== 'authorization.sqlite'
    || file_exists($databasePath)
    || is_link($databasePath)
) {
    fwrite(STDERR, "Synthetic SQLite database must be a new file inside its unique run-specific directory.\n");
    exit(2);
}

$config = DatabaseConfig::fromEnvironment([
    'APP_ENV' => (string) getenv('APP_ENV'),
    'DB_DRIVER' => (string) getenv('DB_DRIVER'),
    'DB_SQLITE_PATH' => getenv('DB_SQLITE_PATH'),
]);
$pdo = $config->connect();
$pdo->exec('PRAGMA journal_mode = DELETE');
$actors = SqliteAuthorizationFixture::install($pdo);
$pdo->exec('CREATE TABLE e2e_run_marker (run_id TEXT PRIMARY KEY)');
$marker = $pdo->prepare('INSERT INTO e2e_run_marker (run_id) VALUES (?)');
$marker->execute([$runId]);

$schemaVersion = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
$integrity = (string) $pdo->query('PRAGMA integrity_check')->fetchColumn();
if ($schemaVersion !== 1 || $integrity !== 'ok' || $actors === []) {
    fwrite(STDERR, "SQLite E2E fixture did not pass its integrity check.\n");
    exit(3);
}

fwrite(STDOUT, json_encode([
    'status' => 'ready',
    'schema_version' => $schemaVersion,
    'synthetic_actor_count' => count($actors),
], JSON_UNESCAPED_SLASHES) . PHP_EOL);
