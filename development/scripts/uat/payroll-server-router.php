<?php

declare(strict_types=1);

use app\DB;

require_once __DIR__ . DIRECTORY_SEPARATOR . 'Payroll56RequestScopePolicy.php';

$root = dirname(__DIR__, 3);
$pageDebugEnabled = getenv('PAYROLL_UAT_CI') === '1' && getenv('PAYROLL_UAT_PAGE_DEBUG') === '1';
$pageDebugRequestId = null;
if ($pageDebugEnabled) {
    $pageDebugRequestId = bin2hex(random_bytes(8));
    $_SERVER['PAYROLL_UAT_PAGE_DEBUG_REQUEST_ID'] = $pageDebugRequestId;
    header('X-Payroll-UAT-Debug-Request-Id: ' . $pageDebugRequestId);
    register_shutdown_function(static function () use ($pageDebugRequestId, $root): void {
        $lastError = error_get_last();
        $fatal = is_array($lastError)
            && in_array($lastError['type'] ?? null, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true);
        $status = http_response_code();
        if (is_array($lastError)
            && in_array($lastError['type'] ?? null, [E_WARNING, E_USER_WARNING, E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)
            && is_string($lastError['file'] ?? null)
            && is_int($lastError['line'] ?? null)) {
            $workspace = realpath($root);
            $errorFile = realpath($lastError['file']);
            if ($workspace !== false && $errorFile !== false
                && str_starts_with($errorFile, $workspace . DIRECTORY_SEPARATOR)) {
                $relativeErrorFile = str_replace(DIRECTORY_SEPARATOR, '/', substr($errorFile, strlen($workspace) + 1));
                if (preg_match('~^[A-Za-z0-9._/-]+$~', $relativeErrorFile) === 1) {
                    error_log(sprintf(
                        '[DEBUG-P28B-20261127] request_id=%s php_location=%s:%d',
                        $pageDebugRequestId,
                        $relativeErrorFile,
                        $lastError['line']
                    ));
                }
            }
        }
        error_log(sprintf(
            '[DEBUG-P28B-20261127] request_id=%s response_status=%d fatal=%d',
            $pageDebugRequestId,
            is_int($status) ? $status : 0,
            $fatal ? 1 : 0
        ));
    });
}
$recordPageDebugRouterStage = static function (string $stage) use ($pageDebugEnabled, $pageDebugRequestId): void {
    if (!$pageDebugEnabled || !in_array($stage, ['router_start', 'autoload_complete', 'scope_check_complete', 'index_start'], true)) {
        return;
    }

    error_log('[DEBUG-P28B-20261127] request_id=' . $pageDebugRequestId . ' router_stage=' . $stage);
};
$recordPageDebugRouterStage('router_start');
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
$routeSegments = array_values(array_filter(
    explode('/', trim($requestPath, '/')),
    static fn (string $segment): bool => $segment !== '' && $segment !== 'index.php'
));
$routeScope = 'other';
foreach ($routeSegments as $routeSegment) {
    if ($routeSegment === 'HRD-Payroll-Components') {
        $routeScope = 'payroll_components';
        break;
    }
    if ($routeSegment === 'HRD-Payroll') {
        $routeScope = 'payroll';
        break;
    }
    if ($routeSegment === 'Login') {
        $routeScope = 'login';
        break;
    }
    if (str_starts_with($routeSegment, 'HRD-Payroll-')) {
        $routeScope = 'payroll_action';
    }
}
if ($pageDebugEnabled) {
    error_log('[DEBUG-P28B-20261127] request_id=' . $pageDebugRequestId . ' route_scope=' . $routeScope);
}
if (str_contains($requestPath, "\0") || str_contains($requestPath, '\\') || in_array('..', explode('/', $requestPath), true)) {
    http_response_code(400);
    exit;
}

$relativePath = ltrim($requestPath, '/');
$candidatePath = $relativePath === '' ? false : realpath($root . DIRECTORY_SEPARATOR . $relativePath);
$isPublicAsset = str_starts_with($relativePath, 'assets/') || $relativePath === 'favicon.svg';
$staticExtensions = ['css', 'gif', 'ico', 'jpeg', 'jpg', 'js', 'png', 'svg', 'ttf', 'webp', 'woff', 'woff2'];
if ($isPublicAsset
    && $candidatePath !== false
    && is_file($candidatePath)
    && str_starts_with($candidatePath, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
    && in_array(strtolower(pathinfo($candidatePath, PATHINFO_EXTENSION)), $staticExtensions, true)) {
    return false;
}

try {
    require_once $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    $recordPageDebugRouterStage('autoload_complete');
    foreach ([
        'APP_ENV', 'DB_DRIVER', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_HOST', 'DB_PORT',
        'AUTH_BYPASS_LOGIN_CHALLENGES', 'HRD_DEMO_FIXTURES_ENABLED', 'PAYROLL_UAT_TARGET_SCHEMA', 'JWT_KEY',
    ] as $environmentName) {
        $environmentValue = getenv($environmentName);
        if ($environmentValue !== false) {
            $_SERVER[$environmentName] = $environmentValue;
            $_ENV[$environmentName] = $environmentValue;
        }
    }
    assertPayrollUatRequestScope($root);
    $recordPageDebugRouterStage('scope_check_complete');
} catch (Throwable) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Payroll UAT application scope is unavailable.';
    exit;
}

$_SERVER['DOCUMENT_ROOT'] = $root;
$_SERVER['SCRIPT_FILENAME'] = $root . DIRECTORY_SEPARATOR . 'index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$recordPageDebugRouterStage('index_start');
require $root . DIRECTORY_SEPARATOR . 'index.php';

function assertPayrollUatRequestScope(string $root): void
{
    $target = (string) (getenv('PAYROLL_UAT_TARGET_SCHEMA') ?: '');
    $runnerTemp = getenv('RUNNER_TEMP');
    $sessionDirectory = getenv('PAYROLL_UAT_SESSION_DIRECTORY');
    $validTarget = preg_match('/^kjppt_28b_uat_ci_[0-9]{1,16}_[0-9]{1,3}$/D', $target) === 1;
    $allowed = PHP_SAPI === 'cli-server'
        && getenv('GITHUB_ACTIONS') === 'true'
        && getenv('PAYROLL_UAT_CI') === '1'
        && getenv('APP_ENV') === 'development'
        && getenv('DB_DRIVER') === 'mysql'
        && getenv('DB_NAME') === $target
        && getenv('PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA') === 'KJPPT_28B_DISPOSABLE_ONLY'
        && getenv('HRD_DEMO_FIXTURES_ENABLED') === 'false'
        && $validTarget
        && is_string($runnerTemp)
        && is_string($sessionDirectory)
        && realpath($root) !== false;
    if (!$allowed) throw new RuntimeException('The application request is outside the approved payroll UAT scope.');

    $resolvedRunnerTemp = realpath($runnerTemp);
    $resolvedSessionDirectory = realpath($sessionDirectory);
    $resolvedRoot = realpath($root);
    if ($resolvedRunnerTemp === false
        || $resolvedSessionDirectory === false
        || $resolvedRoot === false
        || $resolvedRunnerTemp === $resolvedRoot
        || str_starts_with($resolvedRunnerTemp, rtrim($resolvedRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
        || $resolvedSessionDirectory === $resolvedRunnerTemp
        || !str_starts_with($resolvedSessionDirectory, rtrim($resolvedRunnerTemp, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
        || !is_dir($resolvedSessionDirectory)
        || session_save_path() !== $resolvedSessionDirectory) {
        throw new RuntimeException('The payroll UAT session directory is invalid.');
    }

    $connection = DB::pdo();
    if ($connection->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        throw new RuntimeException('The payroll UAT application connection is invalid.');
    }
    $currentSchema = (string) $connection->query('SELECT DATABASE()')->fetchColumn();
    if (!hash_equals($target, $currentSchema)) {
        throw new RuntimeException('The payroll UAT application is connected to a different schema.');
    }

    $marker = $connection->prepare(
        'SELECT COUNT(*) FROM hr_uat_fixture_markers WHERE id=1 AND task_code=? AND fixture_version=?'
    );
    $marker->execute(['PAYROLL-28B', 'KJPPT-UAT-28B-PROVISIONER-V1']);
    $employee = $connection->prepare('SELECT COUNT(*) FROM hr_employees WHERE employee_number=? AND employment_status=?');
    $employee->execute(['UAT-EMP-EMPLOYEE', 'active']);
    $period = $connection->prepare(
        'SELECT status FROM hr_payroll_periods WHERE start_date=? AND end_date=?'
    );
    $period->execute(['2026-08-01', '2026-08-31']);
    $periodStatuses = $period->fetchAll(PDO::FETCH_COLUMN);
    $authScope = getenv('PAYROLL_UAT_AUTH_SCOPE');
    if ((int) $marker->fetchColumn() !== 1
        || (int) $employee->fetchColumn() !== 1
        || count($periodStatuses) !== 1
        || !is_string($periodStatuses[0] ?? null)
        || !Payroll56RequestScopePolicy::allowsPeriodStatus(
            $periodStatuses[0],
            is_string($authScope) ? $authScope : '',
            getenv('PAYROLL_UAT_LIGHT_SMOKE') === '1'
        )) {
        throw new RuntimeException('The disposable payroll fixture is incomplete.');
    }
}
