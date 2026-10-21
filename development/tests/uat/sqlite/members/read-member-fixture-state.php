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
    fwrite(STDERR, "Member fixture reads require an explicit isolated SQLite E2E run.\n");
    exit(2);
}

$pdo = DatabaseConfig::fromEnvironment([
    'APP_ENV' => 'testing',
    'DB_DRIVER' => 'sqlite',
    'DB_SQLITE_PATH' => $databasePath,
])->connect();
$version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
$storedRunId = (string) $pdo->query('SELECT run_id FROM e2e_run_marker LIMIT 1')->fetchColumn();
if ($version !== 1 || !hash_equals($runId, $storedRunId)) {
    fwrite(STDERR, "Member fixture read was outside its disposable run.\n");
    exit(3);
}

$scenario = (string) ($argv[1] ?? '');
$queries = [
    'other-profile' => ['SELECT namaIbuKandung FROM anggota WHERE idAnggota = 900001', []],
    'other-signature' => ["SELECT CASE WHEN tandaTangan IS NOT NULL AND tandaTangan <> '' THEN 1 ELSE 0 END FROM anggota WHERE idAnggota = 900001", []],
    'other-suggestion' => ['SELECT saran FROM saran_anggota WHERE idSaranAnggota = 980001', []],
];
if ($scenario === 'umrah-ownership') {
    $memberId = $pdo->query(
        "SELECT a.idAnggota
         FROM anggota a
         INNER JOIN hr_account_roles ar ON ar.idAnggota = a.idAnggota
         INNER JOIN hr_roles r ON r.id = ar.role_id
         WHERE r.code = 'cooperative_member'
         ORDER BY a.idAnggota
         LIMIT 1"
    )->fetchColumn();
    if (!is_numeric($memberId) || (int) $memberId <= 0) {
        fwrite(STDERR, "Synthetic member ownership actor is missing.\n");
        exit(4);
    }

    $ownPlans = $pdo->prepare(
        "SELECT COUNT(*) FROM umroh_tabungan WHERE idAnggota = ? AND status = 'Aktif'"
    );
    $ownPlans->execute([(int) $memberId]);
    $otherPlan = $pdo->query(
        'SELECT idAnggota, status FROM umroh_tabungan WHERE idTabunganUmroh = 990001'
    )->fetch(PDO::FETCH_ASSOC);
    $value = [
        'own_active_count' => (int) $ownPlans->fetchColumn(),
        'other_plan_owner_id' => is_array($otherPlan) ? (int) $otherPlan['idAnggota'] : null,
        'other_plan_status' => is_array($otherPlan) ? (string) $otherPlan['status'] : null,
    ];
} elseif (!isset($queries[$scenario])) {
    fwrite(STDERR, "Unknown member fixture read scenario.\n");
    exit(4);
} else {
    $statement = $pdo->prepare($queries[$scenario][0]);
    $statement->execute($queries[$scenario][1]);
    $value = $statement->fetchColumn();
    $value = $value === false ? null : $value;
}
fwrite(STDOUT, json_encode([
    'scenario' => $scenario,
    'value' => $value,
    'synthetic_only' => true,
], JSON_UNESCAPED_SLASHES) . PHP_EOL);
