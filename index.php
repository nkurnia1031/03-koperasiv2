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

// Compile manifest HRD setelah autoloader siap, tanpa menghapus route koperasi lama.
$hrdManifests = (new app\HRD\Kernel\ModuleRegistry())->all();
$route = (new app\HRD\Kernel\RouteRegistry())->compile($route, $hrdManifests);

use eftec\bladeone\BladeOne;

$views = __DIR__ . '/views';
$cache = __DIR__ . '/cache';
$blade = new BladeOne($views, $cache, BladeOne::MODE_DEBUG);
$blade->addInclude('Komponen.input', 'input');
$Session = $_SESSION;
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
    header('Content-Type: image/png');
    readfile('upload/no-img-placeholder.png');
    die();
};

$ctr = $route[$hal]['class'];
$hal2 = $route[$hal]['@'];
$akses = $route[$hal]['akses'];
if (!is_null($akses)) {
    $headers = apache_request_headers();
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
    if (!in_array($Session['admin']->level, $akses)) {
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
