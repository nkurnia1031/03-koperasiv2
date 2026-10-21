<?php

declare(strict_types=1);

use app\DB;

function sqliteE2eFail(): never
{
    error_log('[SQLite E2E] Test runtime validation failed.');
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'SQLite test runtime configuration is invalid.';
    exit;
}

function sqliteE2eIsWithin(string $path, string $parent): bool
{
    $normalizedPath = rtrim(str_replace('\\', '/', $path), '/');
    $normalizedParent = rtrim(str_replace('\\', '/', $parent), '/');
    if (DIRECTORY_SEPARATOR === '\\') {
        $normalizedPath = strtolower($normalizedPath);
        $normalizedParent = strtolower($normalizedParent);
    }

    return $normalizedPath === $normalizedParent
        || str_starts_with($normalizedPath, $normalizedParent . '/');
}

$root = realpath(dirname(__DIR__, 3));
$temporaryRoot = realpath(sys_get_temp_dir());
if ($root === false || $temporaryRoot === false) {
    sqliteE2eFail();
}

$requiredEnvironment = [
    'APP_ENV' => 'testing',
    'DB_DRIVER' => 'sqlite',
    'DB_NAME' => 'kjppt_sqlite_e2e',
    'DB_USER' => 'synthetic',
    'DB_PASS' => 'synthetic-only',
    'JWT_KEY' => 'sqlite-e2e-only',
    'KJPPT_SQLITE_E2E' => '1',
];
foreach ($requiredEnvironment as $name => $expected) {
    $value = getenv($name);
    if (!is_string($value) || $value !== $expected) {
        sqliteE2eFail();
    }
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

$requiredValues = [
    'DB_SQLITE_PATH',
    'baseURL',
    'KJPPT_SQLITE_E2E_RUN_ID',
    'KJPPT_SQLITE_E2E_RUN_DIR',
    'KJPPT_SQLITE_E2E_SESSION_DIR',
    'KJPPT_SQLITE_E2E_CACHE_DIR',
    'KJPPT_SQLITE_E2E_OUTPUT_DIR',
    'KJPPT_SQLITE_E2E_PORT',
    'KJPPT_SQLITE_E2E_BASE_URL',
];
$values = [];
foreach ($requiredValues as $name) {
    $value = getenv($name);
    if (!is_string($value) || $value === '') {
        sqliteE2eFail();
    }
    $values[$name] = $value;
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

$runId = $values['KJPPT_SQLITE_E2E_RUN_ID'];
$port = filter_var($values['KJPPT_SQLITE_E2E_PORT'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);
$runDirectory = realpath($values['KJPPT_SQLITE_E2E_RUN_DIR']);
$sessionDirectory = realpath($values['KJPPT_SQLITE_E2E_SESSION_DIR']);
$cacheDirectory = realpath($values['KJPPT_SQLITE_E2E_CACHE_DIR']);
$databasePath = realpath($values['DB_SQLITE_PATH']);
$outputDirectory = realpath($values['KJPPT_SQLITE_E2E_OUTPUT_DIR']);
$outputRoot = realpath($root . '/development/test-results/sqlite-e2e');
$baseUrl = 'http://127.0.0.1:' . (string) $port;

if (preg_match('/^[a-z0-9-]{1,60}$/', $runId) !== 1
    || $port === false
    || $runDirectory === false
    || $sessionDirectory === false
    || $cacheDirectory === false
    || $databasePath === false
    || $outputDirectory === false
    || $outputRoot === false
    || !sqliteE2eIsWithin($runDirectory, $temporaryRoot)
    || $runDirectory === $temporaryRoot
    || !sqliteE2eIsWithin($sessionDirectory, $runDirectory)
    || !sqliteE2eIsWithin($cacheDirectory, $runDirectory)
    || dirname($databasePath) !== $runDirectory
    || !is_file($databasePath)
    || is_link($values['DB_SQLITE_PATH'])
    || !sqliteE2eIsWithin($outputDirectory, $outputRoot)
    || basename($outputDirectory) !== $runId
    || $values['KJPPT_SQLITE_E2E_BASE_URL'] !== $baseUrl
    || $values['baseURL'] !== $baseUrl
) {
    sqliteE2eFail();
}

if (ini_set('session.save_path', $sessionDirectory) === false
    || session_save_path() !== $sessionDirectory
) {
    sqliteE2eFail();
}

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
if (($requestPath === '/favicon.svg' || str_starts_with($requestPath, '/assets/'))
    && !str_contains($requestPath, "\0")
    && !str_contains($requestPath, '..')
) {
    $staticPath = realpath($root . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $requestPath), DIRECTORY_SEPARATOR));
    if ($staticPath !== false && is_file($staticPath) && sqliteE2eIsWithin($staticPath, $root)) {
        return false;
    }
}

$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
$_SERVER['DOCUMENT_ROOT'] = $root;

require_once $root . '/vendor/autoload.php';
try {
    $pdo = DB::pdo();
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $databaseList = $pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC);
    $mainDatabase = null;
    foreach ($databaseList as $database) {
        if (($database['name'] ?? null) === 'main') {
            $mainDatabase = realpath((string) ($database['file'] ?? ''));
            break;
        }
    }
    $schemaVersion = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    $storedRunId = (string) $pdo->query('SELECT run_id FROM e2e_run_marker LIMIT 1')->fetchColumn();
    $actorCount = (int) $pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();
    if ($driver !== 'sqlite'
        || $mainDatabase !== $databasePath
        || $schemaVersion !== 1
        || $storedRunId !== $runId
        || $actorCount < 1
    ) {
        sqliteE2eFail();
    }
} catch (Throwable) {
    sqliteE2eFail();
}

header('X-KJPPT-Test-Database-Driver: sqlite');
header('X-KJPPT-Test-Run-Id: ' . $runId);
header('X-KJPPT-Test-Schema-Version: 1');
header('X-KJPPT-Test-Fixture-Actors: ' . $actorCount);

$respondWithJson = static function (int $status, array $payload): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if ($requestPath === '/__sqlite-e2e/session') {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        $respondWithJson(405, ['error' => 'method_not_allowed']);
    }

    $providedToken = (string) ($_SERVER['HTTP_X_KJPPT_SQLITE_E2E_TOKEN'] ?? '');
    if (!hash_equals($runId, $providedToken)) {
        $respondWithJson(403, ['error' => 'invalid_test_run_token']);
    }

    if ($method === 'GET') {
        session_start();
        $admin = $_SESSION['admin'] ?? null;
        if (!is_object($admin) || !isset($admin->idAnggota)) {
            session_write_close();
            $respondWithJson(401, ['error' => 'synthetic_session_required']);
        }

        $roleQuery = $pdo->prepare(
            'SELECT r.code
             FROM hr_account_roles ar
             INNER JOIN hr_roles r ON r.id = ar.role_id
             WHERE ar.idAnggota = ?
               AND r.is_active = 1
               AND r.deleted_at IS NULL
               AND date(ar.effective_from) <= CURRENT_DATE
               AND (ar.effective_until IS NULL OR date(ar.effective_until) >= CURRENT_DATE)
             ORDER BY r.code'
        );
        $roleQuery->execute([(int) $admin->idAnggota]);
        $roleCodes = array_map(
            static fn (array $row): string => (string) $row['code'],
            $roleQuery->fetchAll(PDO::FETCH_ASSOC)
        );
        session_write_close();
        $respondWithJson(200, [
            'actor_id' => (int) $admin->idAnggota,
            'actor_name' => (string) ($admin->nama ?? ''),
            'actor_number' => (string) ($admin->nomorPekerja ?? ''),
            'role_codes' => $roleCodes,
        ]);
    }

    $payload = json_decode((string) file_get_contents('php://input'), true);
    $roleCode = is_array($payload) ? (string) ($payload['role_code'] ?? '') : '';
    if (preg_match('/^[a-z0-9_]{1,64}$/', $roleCode) !== 1) {
        $respondWithJson(400, ['error' => 'invalid_synthetic_role']);
    }

    $actorQuery = $pdo->prepare(
        'SELECT a.idAnggota, a.noAnggota, a.nama, a.nomorPekerja, a.level, a.login_status
         FROM anggota a
         INNER JOIN hr_account_roles ar ON ar.idAnggota = a.idAnggota
         INNER JOIN hr_roles r ON r.id = ar.role_id
         WHERE r.code = ?
           AND r.is_active = 1
           AND r.deleted_at IS NULL
           AND a.login_status = ?
           AND date(ar.effective_from) <= CURRENT_DATE
           AND (ar.effective_until IS NULL OR date(ar.effective_until) >= CURRENT_DATE)
         ORDER BY a.idAnggota
         LIMIT 1'
    );
    $actorQuery->execute([$roleCode, 'active']);
    $actor = $actorQuery->fetch(PDO::FETCH_ASSOC);
    if (!is_array($actor)) {
        $respondWithJson(404, ['error' => 'synthetic_role_not_found']);
    }

    session_start();
    if (!session_regenerate_id(true)) {
        session_write_close();
        $respondWithJson(500, ['error' => 'synthetic_session_unavailable']);
    }
    $_SESSION['admin'] = (object) $actor;
    $_SESSION['_hrd_csrf'] = bin2hex(random_bytes(32));
    session_write_close();

    $respondWithJson(200, [
        'actor_id' => (int) $actor['idAnggota'],
        'actor_name' => (string) $actor['nama'],
        'actor_number' => (string) $actor['nomorPekerja'],
        'role_code' => $roleCode,
    ]);
}

require $root . '/index.php';
