<?php
$payrollUatDebugPageRequest = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) === '/HRD-Payroll-Components';
$recordPayrollUatIndexStage = static function (string $stage) use ($payrollUatDebugPageRequest): void {
    if (!$payrollUatDebugPageRequest
        || getenv('PAYROLL_UAT_CI') !== '1'
        || getenv('PAYROLL_UAT_PAGE_DEBUG') !== '1'
        || !in_array($stage, [
            'index_start',
            'session_started',
            'autoload_loaded',
            'environment_loaded',
            'helpers_loaded',
            'blade_initialized',
            'session_identity_resolved',
            'workspace_access_check_start',
            'workspace_access_check_complete',
            'workspace_access_check_failed',
            'route_parsed',
            'route_registry_ready',
            'route_resolved',
            'route_unregistered',
            'authorization_start',
            'authorization_complete',
            'authorization_rejected',
            'controller_initialization_start',
            'controller_initialized',
            'hrd_handler_dispatch_start',
            'hrd_handler_dispatch_complete',
            'response_emitted',
        ], true)) {
        return;
    }

    error_log('[DEBUG-P28B-20261127] index_stage=' . $stage);
};
$recordPayrollUatIndexStage('index_start');
session_start();
$recordPayrollUatIndexStage('session_started');
error_reporting(E_ALL & ~E_DEPRECATED);

// error_reporting(0);
// MODE_DEBUG allows to pinpoint troubles.
require_once "vendor/autoload.php";
$recordPayrollUatIndexStage('autoload_loaded');
require_once 'env.php';
$recordPayrollUatIndexStage('environment_loaded');
require_once 'vendor/phpqrcode/qrlib.php';
$recordPayrollUatIndexStage('helpers_loaded');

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
}
$blade = new BladeOne($views, $cache, BladeOne::MODE_DEBUG);
$blade->addInclude('Komponen.input', 'input');
$recordPayrollUatIndexStage('blade_initialized');
$Session = $_SESSION;
$sessionAdmin = app\HRD\Support\SessionAdmin::fromSession($Session);
$recordPayrollUatIndexStage('session_identity_resolved');
if ($sessionAdmin !== null) {
    // Session lama/JWT dapat mengembalikan admin sebagai array. Normalisasi
    // sekali agar controller koperasi dan HRD membaca identitas yang sama.
    $_SESSION['admin'] = $sessionAdmin;
    $Session['admin'] = $sessionAdmin;

    $recordPayrollUatIndexStage('workspace_access_check_start');
    try {
        $Session['hrdCanAccess'] = (new app\HRD\Modules\Identity\Services\RbacPermissionGate(app\DB::con()))
            ->allows((int) $sessionAdmin->idAnggota, 'hrd.workspace.access');
        $recordPayrollUatIndexStage('workspace_access_check_complete');
    } catch (Throwable $exception) {
        error_log('[HRD bootstrap] Pemeriksaan akses workspace gagal: ' . $exception->getMessage());
        $Session['hrdCanAccess'] = false;
        $recordPayrollUatIndexStage('workspace_access_check_failed');
    }
}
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
$recordPayrollUatIndexStage('route_parsed');
if ($hal == '') {
    echo "<script>location.href = 'Profil';</script>";
    die();
}

$rootRouteRegistry = new router\RouteRegistry(require __DIR__ . '/router/routes.php');
$recordPayrollUatIndexStage('route_registry_ready');
$rootRoute = $rootRouteRegistry->resolve($hal);
if ($rootRoute === null) {
    $recordPayrollUatIndexStage('route_unregistered');
    (new app\HRD\Http\NotFoundResponder())->forRequest(
        $hal,
        (string) ($_SERVER['HTTP_ACCEPT'] ?? '')
    )->emit();
    die();
}
$recordPayrollUatIndexStage('route_resolved');

$routeHandler = $rootRoute['handler'];
[$ctr, $hal2] = explode('::', $routeHandler, 2);
if (($rootRoute['response'] ?? null) === 'json' && !headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}
$headers = $getRequestHeaders();
$recordPayrollUatIndexStage('authorization_start');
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
$recordPayrollUatIndexStage('authorization_complete');
if ($guardResponse !== null) {
    $recordPayrollUatIndexStage('authorization_rejected');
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

$recordPayrollUatIndexStage('controller_initialization_start');
$Controller = new $ctr;
$recordPayrollUatIndexStage('controller_initialized');
$komponen = 'views/Komponen';

if (($rootRoute['workspace'] ?? null) === 'hrd') {
    $recordPayrollUatIndexStage('hrd_handler_dispatch_start');
    $response = (new app\HRD\Http\HrdRuntime())->respond(
        $rootRoute,
        static fn () => $Controller->$hal2($Request, $Session, $blade)
    );
    $recordPayrollUatIndexStage('hrd_handler_dispatch_complete');
    $response->emit();
    $recordPayrollUatIndexStage('response_emitted');
    die();
}

$response = $Controller->$hal2($Request, $Session, $blade);

// Controller HRD menggunakan response envelope array; route lama tetap
// mengembalikan HTML/string. Jangan mencetak array langsung karena PHP akan
// menghasilkan warning "Array to string conversion".
if ($response instanceof app\HRD\Http\HrdResponse) {
    $response->emit();
} elseif (is_array($response)) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} else {
    echo $response;
}

//include 'views/html.php';

/* Start to develop here. Best regards https://php-download.com/ */
