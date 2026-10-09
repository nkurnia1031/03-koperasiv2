<?php
session_start();
error_reporting(E_ALL & ~E_DEPRECATED);

// error_reporting(0);
// MODE_DEBUG allows to pinpoint troubles.
require_once "vendor/autoload.php";
require_once 'env.php';
require_once 'Link.php';
require_once 'vendor/phpqrcode/qrlib.php';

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

// Kegagalan manifest HRD tidak boleh menghilangkan route koperasi lama.
$route = (new app\HRD\Kernel\HrdBootstrap())->register($route);

use eftec\bladeone\BladeOne;

$views = __DIR__ . '/views';
$cache = __DIR__ . '/cache';
$blade = new BladeOne($views, $cache, BladeOne::MODE_DEBUG);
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
$Request = json_decode(json_encode($_REQUEST));
$num = strripos($_SERVER['PHP_SELF'], 'index.php');
//dd($_SERVER['REQUEST_URI']);
$hal = substr($_SERVER['REQUEST_URI'], $num);
$hal = explode("?", $hal);
$hal = $hal[0];
if ($hal == '') {
    echo "<script>location.href = 'Profil';</script>";
    die();
}

if (empty($route[$hal])) {
    (new app\HRD\Http\NotFoundResponder())->forRequest(
        $hal,
        (string) ($_SERVER['HTTP_ACCEPT'] ?? '')
    )->emit();
    die();
};

$ctr = $route[$hal]['class'];
$hal2 = $route[$hal]['@'];
$akses = $route[$hal]['akses'];
$dynamicRoute = app\Access\AccessConfig::shouldGuardRoute($hal, $route[$hal] ?? []);
if ($dynamicRoute) {
    $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
    if (isset($_SERVER['HTTP_X_HRD_CSRF']) && !isset($headers['X-HRD-CSRF'])) {
        $headers['X-HRD-CSRF'] = (string) $_SERVER['HTTP_X_HRD_CSRF'];
    }
    $guardResponse = (new app\Access\Http\AccessRouteGuard(
        new app\Access\AccessPermissionGate(app\DB::con())
    ))->authorize(
        $hal,
        $route[$hal],
        $Request,
        is_array($Session) ? $Session : [],
        (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        $headers
    );
    if ($guardResponse !== null) {
        $guardResponse->emit();
        die();
    }
} elseif (!is_null($akses)) {
    $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
    if (isset($headers['Authorization'])) {
        $auth_header = $headers['Authorization'];
        $jwt = str_replace("Bearer ", "", $auth_header);
        app\Master::cekToken($jwt);
        $Session = $_SESSION;
    }

    if (!isset($Session['admin'])) {
        $msg->error('Anda belum login, silahkan login');
        echo "<script>location.href = 'Logout';</script>";
        die();
    }
    $hasLegacyRouteAccess = in_array($Session['admin']->level, $akses, true);
    if (!$hasLegacyRouteAccess) {
        $currentAdmin = app\HRD\Support\SessionAdmin::fromSession($Session);
        if (app\HRD\Support\SessionAdmin::hasAccountId($currentAdmin)) {
            try {
                $hasLegacyRouteAccess = (new app\Access\AccessPermissionGate(app\DB::con()))
                    ->isSuperAdmin((int) $currentAdmin->idAnggota);
            } catch (Throwable $exception) {
                error_log('[Access] Superadmin check for legacy route failed: ' . $exception::class);
            }
        }
    }

    if (!$hasLegacyRouteAccess) {
        // Akun HRIS (terutama karyawan non-anggota) boleh ditolak dari route
        // koperasi, tetapi tidak boleh dipaksa Logout. Sesi yang sama masih
        // dibutuhkan untuk kembali ke workspace HRIS.
        if (!empty($Session['hrdCanAccess'])) {
            $message = htmlspecialchars(
                'Akun HRIS ini tidak memiliki akses ke halaman koperasi.',
                ENT_QUOTES,
                'UTF-8'
            );
            app\HRD\Http\HrdResponse::html(
                '<!doctype html><html lang="id"><head><meta charset="utf-8">'
                . '<meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<title>Akses koperasi ditolak</title></head>'
                . '<body style="margin:0;background:#f5f7f6;color:#1f2933;font-family:Arial,sans-serif">'
                . '<main style="max-width:680px;margin:64px auto;padding:24px;background:#fff;border:1px solid #d9e2e1;border-radius:12px">'
                . '<p style="color:#135058;font-weight:700;letter-spacing:.08em;text-transform:uppercase">HRIS KJPPT</p>'
                . '<h1>Akses tidak tersedia</h1><p>' . $message . '</p>'
                . '<p><a href="HRD-Dashboard" style="color:#135058;font-weight:700">Kembali ke Dashboard HRIS</a></p>'
                . '</main></body></html>',
                403
            )->emit();
            die();
        }
        $msg->error('Anda tidak memiliki akses ke halaman tujuan');
        echo "<script>location.href = 'Logout';</script>";
        die();
    }
}

$Controller = new $ctr;
$komponen = 'views/Komponen';

if (isset($route[$hal]['_hrd'])) {
    $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
    if (isset($_SERVER['HTTP_X_HRD_CSRF']) && !isset($headers['X-HRD-CSRF'])) {
        $headers['X-HRD-CSRF'] = (string) $_SERVER['HTTP_X_HRD_CSRF'];
    }

    $runtime = new app\HRD\Http\HrdRuntime(
        new app\HRD\Modules\Identity\Services\RbacPermissionGate(app\DB::con())
    );
    $runtime->dispatch(
        $route[$hal]['_hrd'],
        $Request,
        is_array($Session) ? $Session : [],
        (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        static fn () => $Controller->$hal2($Request, $Session, $blade),
        $headers
    )->emit();
    die();
}

$response = $Controller->$hal2($Request, $Session, $blade);

// Controller HRD menggunakan response envelope array; route lama tetap
// mengembalikan HTML/string. Jangan mencetak array langsung karena PHP akan
// menghasilkan warning "Array to string conversion".
if (is_array($response)) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} else {
    echo $response;
}

//include 'views/html.php';

/* Start to develop here. Best regards https://php-download.com/ */
