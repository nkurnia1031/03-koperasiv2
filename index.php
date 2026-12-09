<?php
$payrollUatDispatchRequestId = $_SERVER['PAYROLL_UAT_PAGE_DEBUG_REQUEST_ID'] ?? null;
$recordPayrollUatDispatchStage = static function (string $stage) use ($payrollUatDispatchRequestId): void {
    $allowedStages = [
        'index_entry',
        'session_start_complete',
        'autoload_complete',
        'environment_loaded',
        'qr_library_loaded',
        'csrf_initialized',
        'renderer_initialized',
        'hrd_access_checked',
        'route_parsed',
        'route_resolution_complete',
        'route_not_found',
        'authorization_complete',
        'guard_response_4xx',
        'guard_response_500',
        'guard_response_other',
        'controller_construction_start',
        'controller_construction_failure',
        'controller_constructed',
        'hrd_handler_complete',
        'legacy_handler_complete',
        'response_emit_start',
        'response_emit_complete',
    ];
    if (getenv('PAYROLL_UAT_CI') !== '1'
        || getenv('PAYROLL_UAT_PAGE_DEBUG') !== '1'
        || !is_string($payrollUatDispatchRequestId)
        || preg_match('/^[a-f0-9]{16}$/D', $payrollUatDispatchRequestId) !== 1
        || !in_array($stage, $allowedStages, true)) {
        return;
    }

    error_log('[DEBUG-P28B-20261127] request_id=' . $payrollUatDispatchRequestId . ' index_stage=' . $stage);
};
$recordPayrollUatDispatchStage('index_entry');
session_start();
$recordPayrollUatDispatchStage('session_start_complete');
error_reporting(E_ALL & ~E_DEPRECATED);

// error_reporting(0);
// MODE_DEBUG allows to pinpoint troubles.
require_once "vendor/autoload.php";
$recordPayrollUatDispatchStage('autoload_complete');
require_once 'env.php';
$recordPayrollUatDispatchStage('environment_loaded');
require_once 'vendor/phpqrcode/qrlib.php';
$recordPayrollUatDispatchStage('qr_library_loaded');

spl_autoload_register(function ($className) {
    $ds = DIRECTORY_SEPARATOR;
    $dir = __DIR__;

    // replace namespace separator with directory separator (prolly not required)
    $className = str_replace('\\', $ds, $className);

    // get full name of file containing the required class
    $file = "{$dir}{$ds}{$className}.php";

    // get file if it is readable
    if (is_readable($file)) {
        require_once $file;
    }
});

// Ensure every server-rendered form can carry the same session CSRF token used
// by the central router middleware.
(new app\HRD\Support\CsrfGuard())->token();
$recordPayrollUatDispatchStage('csrf_initialized');

use eftec\bladeone\BladeOne;

$views = __DIR__ . '/views';
$cache = __DIR__ . '/cache';
if (getenv('KJPPT_SQLITE_E2E') === '1') {
    $testEnvironment = strtolower(trim((string) (getenv('APP_ENV') ?: '')));
    $testCachePath = getenv('KJPPT_SQLITE_E2E_CACHE_DIR');
    $temporaryRoot = realpath(sys_get_temp_dir());
    $resolvedTestCache = is_string($testCachePath) ? realpath($testCachePath) : false;
    $normalizedTemporaryRoot = $temporaryRoot === false
        ? ''
        : rtrim(str_replace('\\', '/', $temporaryRoot), '/');
    $normalizedTestCache = $resolvedTestCache === false
        ? ''
        : rtrim(str_replace('\\', '/', $resolvedTestCache), '/');
    if (DIRECTORY_SEPARATOR === '\\') {
        $normalizedTemporaryRoot = strtolower($normalizedTemporaryRoot);
        $normalizedTestCache = strtolower($normalizedTestCache);
    }

    if ($testEnvironment !== 'testing'
        || $temporaryRoot === false
        || $resolvedTestCache === false
        || !is_dir($resolvedTestCache)
        || $normalizedTestCache === $normalizedTemporaryRoot
        || !str_starts_with($normalizedTestCache, $normalizedTemporaryRoot . '/')
    ) {
        throw new RuntimeException('SQLite E2E cache must stay inside its temporary run directory.');
    }
    $cache = $resolvedTestCache;
} elseif (!is_dir($cache)) {
    @mkdir($cache, 0775, true);
}
$blade = new BladeOne($views, $cache, BladeOne::MODE_DEBUG);
$recordPayrollUatDispatchStage('renderer_initialized');
$blade->addInclude('Komponen.input', 'input');
$Session = $_SESSION;
$sessionAdmin = app\HRD\Support\SessionAdmin::fromSession($Session);
if ($sessionAdmin !== null) {
    // Session lama/JWT dapat mengembalikan admin sebagai array. Normalisasi
    // sekali agar controller koperasi dan HRD membaca identitas yang sama.
    $_SESSION['admin'] = $sessionAdmin;
    $Session['admin'] = $sessionAdmin;

    try {
        $Session['hrdCanAccess'] = (new app\HRD\Modules\Identity\Services\RbacPermissionGate(app\DB::con()))
            ->allows((int) $sessionAdmin->idAnggota, 'hrd.workspace.access');
    } catch (Throwable $exception) {
        error_log('[HRD bootstrap] Pemeriksaan akses workspace gagal: ' . $exception->getMessage());
        $Session['hrdCanAccess'] = false;
    }
}
$recordPayrollUatDispatchStage('hrd_access_checked');
$Request = json_decode(json_encode($_REQUEST));
$getRequestHeaders = static function (): array {
    $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
    if (isset($_SERVER['HTTP_X_HRD_CSRF']) && !isset($headers['X-HRD-CSRF'])) {
        $headers['X-HRD-CSRF'] = (string) $_SERVER['HTTP_X_HRD_CSRF'];
    }

    return $headers;
};
$num = strripos($_SERVER['PHP_SELF'], 'index.php');
//dd($_SERVER['REQUEST_URI']);
$hal = substr($_SERVER['REQUEST_URI'], $num);
$hal = explode("?", $hal);
$hal = $hal[0];
$recordPayrollUatDispatchStage('route_parsed');
if ($hal == '') {
    echo "<script>location.href = 'Profil';</script>";
    die();
}

$rootRouteRegistry = new router\RouteRegistry(require __DIR__ . '/router/routes.php');
$rootRoute = $rootRouteRegistry->resolve($hal);
$recordPayrollUatDispatchStage('route_resolution_complete');
if ($rootRoute === null) {
    $recordPayrollUatDispatchStage('route_not_found');
    (new app\HRD\Http\NotFoundResponder())->forRequest(
        $hal,
        (string) ($_SERVER['HTTP_ACCEPT'] ?? '')
    )->emit();
    die();
}

$routeHandler = $rootRoute['handler'];
[$ctr, $hal2] = explode('::', $routeHandler, 2);
if (($rootRoute['response'] ?? null) === 'json' && !headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}
$headers = $getRequestHeaders();
$guardResponse = (new router\Authorization\AuthorizationMiddleware(
    new app\Access\AccessPermissionGate(app\DB::con())
))->authorize(
    $hal,
    $rootRouteRegistry,
    $Request,
    is_array($Session) ? $Session : [],
    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    $headers
);
$recordPayrollUatDispatchStage('authorization_complete');
if ($guardResponse !== null) {
    $guardStatus = $guardResponse->status();
    $recordPayrollUatDispatchStage(match (true) {
        $guardStatus >= 500 => 'guard_response_500',
        $guardStatus >= 400 => 'guard_response_4xx',
        default => 'guard_response_other',
    });
    $guardResponse->emit();
    die();
}
if (is_object($Request)) {
    unset($Request->_hrd_csrf);
    if (isset($Request->input) && is_object($Request->input)) {
        unset($Request->input->_hrd_csrf);
    }
}
unset($_REQUEST['_hrd_csrf'], $_POST['_hrd_csrf']);

$recordPayrollUatDispatchStage('controller_construction_start');
try {
    $Controller = new $ctr;
} catch (\Throwable $exception) {
    $recordPayrollUatDispatchStage('controller_construction_failure');
    $requestId = $_SERVER['PAYROLL_UAT_PAGE_DEBUG_REQUEST_ID'] ?? null;
    app\HRD\Http\HrdRuntime::recordSafeUatExceptionLocation(
        is_string($requestId) ? $requestId : null,
        $exception
    );
    if (getenv('PAYROLL_UAT_CI') === '1'
        && getenv('PAYROLL_UAT_PAGE_DEBUG') === '1'
        && is_string($requestId)
        && preg_match('/^[a-f0-9]{16}$/D', $requestId) === 1) {
        $errorMessage = $exception instanceof \Error ? $exception->getMessage() : '';
        $failureDetail = match (true) {
            preg_match('/^Attempt to assign property .+ on null$/D', $errorMessage) === 1 => 'null_property_assignment',
            preg_match('/^Attempt to read property .+ on null$/D', $errorMessage) === 1 => 'null_property_read',
            preg_match('/^Call to a member function .+ on null$/D', $errorMessage) === 1 => 'null_method_call',
            preg_match('/^Call to undefined method .+$/D', $errorMessage) === 1 => 'undefined_method',
            preg_match('/^Call to undefined function .+$/D', $errorMessage) === 1 => 'undefined_function',
            preg_match('/^Class .+ not found$/D', $errorMessage) === 1 => 'class_not_found',
            $exception instanceof \PDOException && stripos($exception->getMessage(), 'unknown column') !== false => 'database_unknown_column',
            $exception instanceof \PDOException && stripos($exception->getMessage(), "doesn't exist") !== false => 'database_missing_table',
            $exception instanceof \PDOException => 'database_exception',
            $exception instanceof \TypeError => 'type_error',
            default => 'unclassified_exception',
        };
        $failureCategory = match (true) {
            $exception instanceof \ParseError => 'parse_error',
            $exception instanceof \TypeError => 'type_error',
            $exception instanceof \PDOException => 'database_exception',
            $exception instanceof \Error && preg_match('/^Class .+ not found$/D', $errorMessage) === 1 => 'class_not_found',
            $exception instanceof \Error && str_starts_with($errorMessage, 'Call to undefined method ') => 'undefined_method',
            $exception instanceof \Error && str_starts_with($errorMessage, 'Call to undefined function ') => 'undefined_function',
            $exception instanceof \Error && str_starts_with($errorMessage, 'Cannot instantiate abstract class ') => 'abstract_class',
            $exception instanceof \Error => 'php_error',
            $exception instanceof \RuntimeException => 'runtime_exception',
            default => 'other_exception',
        };
        $failureSite = 'unknown';
        foreach ($exception->getTrace() as $frame) {
            $frameClass = is_string($frame['class'] ?? null) ? $frame['class'] : '';
            $frameFunction = is_string($frame['function'] ?? null) ? $frame['function'] : '';
            if ($frameClass === 'Composer\\Autoload\\ClassLoader' && $frameFunction === 'loadClass') {
                $failureSite = 'composer_autoload';
                break;
            }
            if ($frameClass === 'app\\HRD\\Http\\HrdController' && $frameFunction === '__construct') {
                $failureSite = 'hrd_controller_constructor';
                break;
            }
            if ($frameClass === 'app\\HRD\\Modules\\Payroll\\Components\\Assignment\\Controllers\\SalaryAssignmentController'
                && $frameFunction === '__construct') {
                $failureSite = 'salary_assignment_constructor';
                break;
            }
            if ($frameFunction === '__construct') {
                $failureSite = 'other_constructor';
            }
        }
        error_log('[DEBUG-P28B-20261127] request_id=' . $requestId . ' controller_failure=' . $failureCategory);
        error_log('[DEBUG-P28B-20261127] request_id=' . $requestId . ' controller_failure_site=' . $failureSite);
        error_log('[DEBUG-P28B-20261127] request_id=' . $requestId . ' controller_failure_detail=' . $failureDetail);
        $routeName = $rootRoute['route'] ?? null;
        $handlerParts = explode('::', (string) ($rootRoute['handler'] ?? ''), 2);
        $handlerClassParts = explode('\\', $handlerParts[0] ?? '');
        $handlerClass = end($handlerClassParts);
        $handlerMethod = $handlerParts[1] ?? '';
        if (is_string($routeName)
            && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,95}$/D', $routeName) === 1
            && is_string($handlerClass)
            && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,95}$/D', $handlerClass) === 1
            && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,95}$/D', $handlerMethod) === 1) {
            error_log('[DEBUG-P28B-20261127] request_id=' . $requestId
                . ' failed_route=' . $routeName
                . ' handler=' . $handlerClass . '::' . $handlerMethod);
        }
    }
    throw $exception;
}
$recordPayrollUatDispatchStage('controller_constructed');
$komponen = 'views/Komponen';

if (($rootRoute['workspace'] ?? null) === 'hrd') {
    (new app\HRD\Http\HrdRuntime())->respond(
        $rootRoute,
        static fn () => $Controller->$hal2($Request, $Session, $blade)
    )->emit();
    $recordPayrollUatDispatchStage('hrd_handler_complete');
    die();
}

$response = $Controller->$hal2($Request, $Session, $blade);
$recordPayrollUatDispatchStage('legacy_handler_complete');

// Controller HRD menggunakan response envelope array; route lama tetap
// mengembalikan HTML/string. Jangan mencetak array langsung karena PHP akan
// menghasilkan warning "Array to string conversion".
if ($response instanceof app\HRD\Http\HrdResponse) {
    $recordPayrollUatDispatchStage('response_emit_start');
    $response->emit();
    $recordPayrollUatDispatchStage('response_emit_complete');
} elseif (is_array($response)) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} else {
    echo $response;
}

//include 'views/html.php';

/* Start to develop here. Best regards https://php-download.com/ */
