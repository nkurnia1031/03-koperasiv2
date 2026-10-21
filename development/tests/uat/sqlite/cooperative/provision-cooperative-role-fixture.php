<?php

declare(strict_types=1);

use app\Database\DatabaseConfig;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';

$runId = (string) (getenv('KJPPT_SQLITE_E2E_RUN_ID') ?: '');
$databasePath = (string) (getenv('DB_SQLITE_PATH') ?: '');
if (getenv('KJPPT_SQLITE_E2E') !== '1'
    || getenv('APP_ENV') !== 'testing'
    || getenv('DB_DRIVER') !== 'sqlite'
    || preg_match('/^[a-z0-9-]{1,60}$/', $runId) !== 1
) {
    fwrite(STDERR, "Cooperative role fixtures require an explicit isolated SQLite E2E run.\n");
    exit(2);
}

$pdo = DatabaseConfig::fromEnvironment([
    'APP_ENV' => 'testing',
    'DB_DRIVER' => 'sqlite',
    'DB_SQLITE_PATH' => $databasePath,
])->connect();
$version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
$runMarker = $pdo->query('SELECT run_id FROM e2e_run_marker LIMIT 1')->fetchColumn();
if ($version !== 1 || !is_string($runMarker) || !hash_equals($runId, $runMarker)) {
    fwrite(STDERR, "Cooperative role fixtures did not match this disposable SQLite run.\n");
    exit(3);
}

$syntheticActors = (int) $pdo->query(
    "SELECT COUNT(*) FROM anggota WHERE nomorPekerja LIKE 'SYNTHETIC-%'"
)->fetchColumn();
if ($syntheticActors < 2) {
    fwrite(STDERR, "The disposable SQLite run does not contain synthetic role actors.\n");
    exit(4);
}

$pdo->exec(<<<'SQL'
UPDATE hr_account_roles
SET effective_from = '2000-01-01'
WHERE idAnggota IN (
    SELECT idAnggota FROM anggota WHERE nomorPekerja LIKE 'SYNTHETIC-%'
)
SQL);

$adjustedAssignments = (int) $pdo->query(<<<'SQL'
SELECT COUNT(*)
FROM hr_account_roles ar
INNER JOIN anggota a ON a.idAnggota = ar.idAnggota
WHERE a.nomorPekerja LIKE 'SYNTHETIC-%'
  AND date(ar.effective_from) <= CURRENT_DATE
SQL)->fetchColumn();
if ($adjustedAssignments < 2) {
    fwrite(STDERR, "Synthetic role assignments were not made active for SQLite's current date.\n");
    exit(5);
}

fwrite(STDOUT, json_encode([
    'status' => 'ready',
    'adjusted_assignments' => $adjustedAssignments,
    'synthetic_only' => true,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
