<?php

declare(strict_types=1);

use app\Database\DatabaseConfig;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';

$runId = (string) (getenv('KJPPT_SQLITE_E2E_RUN_ID') ?: '');
$databasePath = (string) (getenv('DB_SQLITE_PATH') ?: '');
$roleCode = (string) ($argv[1] ?? '');
if (getenv('KJPPT_SQLITE_E2E') !== '1'
    || getenv('APP_ENV') !== 'testing'
    || getenv('DB_DRIVER') !== 'sqlite'
    || preg_match('/^[a-z0-9-]{1,60}$/', $runId) !== 1
    || preg_match('/^cooperative_[a-z0-9_]{1,56}$/', $roleCode) !== 1
    || $roleCode === 'cooperative_member'
) {
    fwrite(STDERR, "Role profile reads require an explicit synthetic SQLite E2E run and role code.\n");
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
    fwrite(STDERR, "Role profile read did not match this disposable SQLite run.\n");
    exit(3);
}

$query = $pdo->prepare(<<<'SQL'
SELECT a.idAnggota, a.noAnggota, a.nomorPekerja, a.namaIbuKandung
FROM anggota a
INNER JOIN hr_account_roles ar ON ar.idAnggota = a.idAnggota
INNER JOIN hr_roles r ON r.id = ar.role_id
WHERE r.code = ? AND r.workspace = 'cooperative' AND r.is_system = 1
ORDER BY a.idAnggota
LIMIT 1
SQL);
$query->execute([$roleCode]);
$actor = $query->fetch(PDO::FETCH_ASSOC);
if (!is_array($actor)
    || ($actor['noAnggota'] ?? null) !== 'SYN-MEMBER-' . strtoupper($roleCode)
    || ($actor['nomorPekerja'] ?? null) !== 'SYNTHETIC-' . strtoupper($roleCode)
) {
    fwrite(STDERR, "The requested role actor is not a seeded synthetic cooperative account.\n");
    exit(4);
}

fwrite(STDOUT, json_encode([
    'role_code' => $roleCode,
    'actor_id' => (int) $actor['idAnggota'],
    'namaIbuKandung' => $actor['namaIbuKandung'],
    'synthetic_only' => true,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
