<?php

declare(strict_types=1);

use app\DB;

$root = dirname(__DIR__, 3);
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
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
} catch (Throwable) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Payroll UAT application scope is unavailable.';
    exit;
}

$isPayrollComponentsDebugRequest = $requestPath === '/HRD-Payroll-Components'
    && getenv('PAYROLL_UAT_CI') === '1'
    && getenv('PAYROLL_UAT_PAGE_DEBUG') === '1';
if ($isPayrollComponentsDebugRequest) {
    error_log('[DEBUG-P28B-20261127] request_begin');
    register_shutdown_function(static function (): void {
        $lastError = error_get_last();
        $message = is_array($lastError) ? (string) ($lastError['message'] ?? '') : '';
        $errorCategory = 'unavailable';
        if (str_starts_with($message, 'Uncaught PDOException:')) {
            $errorCategory = 'uncaught_pdo_exception';
        } elseif (str_starts_with($message, 'Uncaught TypeError:')) {
            $errorCategory = 'uncaught_type_error';
        } elseif (preg_match('/^Uncaught (RuntimeException|Error|Exception):/', $message) === 1) {
            $errorCategory = 'uncaught_php_exception';
        } elseif (is_array($lastError) && in_array((int) ($lastError['type'] ?? 0), [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            $errorCategory = 'fatal_php_error';
        }

        $status = http_response_code();
        $uncaughtFailure = in_array($errorCategory, [
            'uncaught_pdo_exception',
            'uncaught_type_error',
            'uncaught_php_exception',
            'fatal_php_error',
        ], true);
        $result = $status >= 500 || $uncaughtFailure
            ? 'server_error'
            : ($status >= 400 ? 'client_error' : 'success');
        if ($result === 'server_error') {
            error_log('[DEBUG-P28B-20261127] request_error_category=' . $errorCategory);
        }
        error_log('[DEBUG-P28B-20261127] request_end=' . $result);
    });
}

$_SERVER['DOCUMENT_ROOT'] = $root;
$_SERVER['SCRIPT_FILENAME'] = $root . DIRECTORY_SEPARATOR . 'index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
if ($isPayrollComponentsDebugRequest) {
    error_log('[DEBUG-P28B-20261127] router_stage=application_dispatch_start');
}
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
    $period = (int) $connection->query(
        "SELECT COUNT(*) FROM hr_payroll_periods WHERE status='draft' AND start_date='2026-08-01' AND end_date='2026-08-31'"
    )->fetchColumn();
    if ((int) $marker->fetchColumn() !== 1 || (int) $employee->fetchColumn() !== 1 || $period !== 1) {
        throw new RuntimeException('The disposable payroll fixture is incomplete.');
    }
}
