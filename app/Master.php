<?php

/**
 *
 */

namespace app;

use app\Crud as Crud;
use app\Model\Anggota as Anggotas;
use app\Model\Rekening as Rekenings;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Master
{
    public $models;
    public function __construct()
    {
        $this->models = (object) [];

        // $this->models->Pegawai = new Pegawais;
    }

    public function Daftar($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Daftar',
            'path' => 'Pages.Daftar',
            'link' => 'Daftar',
            'icon' => 'fa fa-address-card',

        ];
        $link = 'Dashboard';
        $data['rekening'] = new Rekenings;
        // dd(collect($data['rekening']->fields)->pluck('label'));

        $data['rekening']->fields = collect($data['rekening']->fields)->except(['idRekening', 'idAnggota', 'updated_at', 'created_at']);
        $data['anggota'] = new Anggotas;

        // dd(collect($data['anggota']->fields)->pluck('label'));
        $data['anggota']->fields = collect($data['anggota']->fields)->except(['idAnggota', 'directHire', 'noAnggota', 'simpananPokok', 'saldoAwal', 'level', 'foto', 'modalPenyertaan', 'updated_at', 'created_at', 'status', 'tandaTangan']);

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }
    public function BerhasilDaftar($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Pendaftaran Berhasil',
            'path' => 'Pages.BerhasilDaftar',
            'link' => 'Daftar',
            'icon' => 'fa fa-address-card',

        ];

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }
    public function Login($Request, $Session, $blade)
    {
        // dd(password_hash('admin', PASSWORD_DEFAULT));
        $data = [
            'judul' => 'Login',
            'path' => 'Pages.Login',
            'link' => 'Login',
            'icon' => 'fa fa-lock',

        ];
        $link = isset($Session['admin'])
            ? $this->establishLoginContext($Session['admin'])
            : 'Beranda';

        if (isset($Session['admin'])) {
            echo "<script>location.href = '$link';</script>";
            die();
        }
        // dd($_SERVER);

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }
    public function ProsesLogin($Request, $Session, $blade)
    {
        $link = 'Beranda';
        if (!is_object($Request)) {
            $Request = (object) $Request;
        }
        $bypassChallenges = $this->shouldBypassLoginChallenges();

        if (!$bypassChallenges) {
            // ✅ Validasi token Cloudflare
            if (empty($Request->token)) {
                return json_encode(['status' => false, 'data' => ['msg' => 'Token cloudflare tidak ditemukan']]);
            }

            $cek = Fungsi::turnstileVerify($Request->token);
            $cek = json_decode($cek);
            if (!$cek->success) {
                Fungsi::logError('Anggota', 'Login', 'Token cloudflare tidak valid, kemungkinan brute force', $Request->username);
                return json_encode(['status' => false, 'data' => ['msg' => 'Token cloudflare tidak valid']]);
            }
        }

        // ✅ Cari user berdasarkan username
        $data = collect(Crud::table('anggota')->select()->where('nomorPekerja', $Request->username)->get());
        if ($data->isEmpty()) {
            Fungsi::logError('Anggota', 'Login', 'Nomor pekerja tidak terdaftar', $Request->username);
            return json_encode(['status' => false, 'data' => ['msg' => 'Nomor Pekerja anda tidak terdaftar']]);
        }

        $user = $data->first();
        if (!password_verify($Request->password, $user->password)) {
            Fungsi::logError('Anggota', 'Login', 'Password salah', $Request->username);
            return json_encode(['status' => false, 'data' => ['msg' => 'Password anda salah']]);
        }

        if (isset($user->login_status) && (string) $user->login_status !== 'active') {
            return json_encode(['status' => false, 'data' => ['msg' => 'Akun belum aktif. Hubungi Admin HR untuk melengkapi kontak dan mengaktifkannya.']]);
        }

        // ✅ Cek apakah user sudah diverifikasi
        $verif = Crud::table('verifikasi')->select()->where('idAnggota', $user->idAnggota)->get();
        if (empty($verif)) {
            Fungsi::logError('Anggota', 'Login', 'Akun belum diverifikasi', $Request->username, $user->idAnggota);
            return json_encode(['status' => false, 'data' => ['msg' => 'Akun belum diverifikasi, silakan hubungi admin']]);
        }

        if ($bypassChallenges) {
            session_regenerate_id(true);
            $_SESSION['admin'] = (object)[
                'idAnggota' => $user->idAnggota,
                'level'     => $user->level,
                'nama'      => $user->nama
            ];
            (new \app\HRD\Support\CsrfGuard())->rotate();
            $redirect = $this->postLoginRedirect($user);

            Fungsi::logNormal('Anggota', 'Login', 'Login berhasil (tantangan anti-bot dan OTP dilewati di development)', $Request->username, $user->idAnggota);
            return json_encode(['status' => true, 'data' => [
                'msg' => 'Selamat datang kembali :)',
                'jwt' => Fungsi::generateJWT($user),
                'redirect' => $redirect,
            ]]);
        }

        // ✅ Identifikasi device dari cookie
        $cookie = $_COOKIE['device_token'] ?? null;
        $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $ip    = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $kota  = Fungsi::getCityFromIp($ip); // pakai GeoLite2 / IP2Location
        $now   = date('Y-m-d H:i:s');

        if ($cookie) {
            // Cari session berdasarkan cookie
            $session = DB::con()->run(
                'select * from user_session 
                join anggota on anggota.idAnggota = user_session.idAnggota 
                 where user_session.idAnggota = ? and cookie = ? and token_otp is null',
                $user->idAnggota,
                $cookie
            );
            $session = collect($session)->first();
            if (!empty($session)) {

                DB::con()->update('user_session', [
                    'ip'           => $ip,
                    'agent'        => $agent,
                    'kota'         => $kota,
                    'tgl_terakhir' => $now
                ], ['id' =>  $session->id]);

                $jwt = Fungsi::generateJWT($user);
                session_regenerate_id(true);
                $_SESSION['admin'] = (object)[
                    'idAnggota' => $user->idAnggota,
                    'level'     => $user->level,
                    'nama'      => $user->nama
                ];
                (new \app\HRD\Support\CsrfGuard())->rotate();
                $redirect = $this->postLoginRedirect($user);

                Fungsi::logNormal('Anggota', 'Login', 'Login berhasil dari device dikenal', $Request->username, $user->idAnggota);
                return json_encode(['status' => true, 'data' => [
                    'msg' => 'Selamat datang kembali :)',
                    'jwt' => $jwt,
                    'redirect' => $redirect,
                ]]);
            }
        }

        // Buat OTP untuk device baru
        $this->buatOtp($user, $agent, $now, $ip, $kota);

        $GLOBALS['msg']->warning('Device baru terdeteksi. OTP telah dikirim ke email anda.');
        return json_encode([
            'status' => true,
            'data'   => [
                'msg'   => 'Device baru terdeteksi. OTP telah dikirim ke email anda.',
                'redirect' => 'OTPLogin',
            ]
        ]);
    }
    public function ReSentOpt($Request, $Session, $blade)
    {
        if ($this->shouldBypassLoginChallenges()) {
            return json_encode([
                'status' => true,
                'data'   => [
                    'msg'   => 'OTP perangkat dimatikan di development.',
                    'btsOtp' => null,
                ]
            ]);
        }

        $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $ip    = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $kota  = Fungsi::getCityFromIp($ip); // pakai GeoLite2 / IP2Location
        $now   = date('Y-m-d H:i:s');
        $user = $_SESSION['temp_login'];
        $this->buatOtp($user, $agent, $now, $ip, $kota);
        return json_encode([
            'status' => true,
            'data'   => [
                'msg'   => 'OTP Baru telah dikirim ke email anda.',
                'btsOtp' => $_SESSION['temp_login']->batas_otp,
            ]
        ]);
    }

    public function buatOtp($user, $agent, $now, $ip, $kota)
    {
        $cookie = $_COOKIE['device_token'] ?? null;

        if (empty($cookie)) {
            // ✅ Device belum dikenal → buat session baru dan kirim OTP
            $cookie = bin2hex(random_bytes(32)); // device ID unik
            setcookie('device_token', $cookie, time() + (86400 * 365), '/'); // 1 tahun
        }

        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $batasOtp = date('Y-m-d H:i:s', time() + 300); // 5 menit dari sekarang

        DB::con()->insert('user_session', [
            'idAnggota'    => $user->idAnggota,
            'cookie'       => $cookie,
            'agent'        => $agent,
            'tgl_pertama'  => $now,
            'tgl_terakhir' => $now,
            'ip'           => $ip,
            'kota'         => $kota,
            'token_otp'    => $otp,
            'batas_otp'    => $batasOtp
        ]);

        // Kirim OTP via email (pseudo)
        $user->kota = $kota;
        $user->ip = $ip;
        $user->agent = $agent;
        $this->sendOtpEmail($user->email, $otp, $user);
        $_SESSION['temp_login'] = (object)[
            'idAnggota' => $user->idAnggota,
            'username'  => $user->username ?? $user->nomorPekerja,
            'newCookie' => $cookie,
            'batas_otp' => $batasOtp,
            'nama'      => $user->nama,
            'email' => $user->email,
        ];

        $user =  $_SESSION['temp_login'];
        Fungsi::logNormal('Anggota', 'Login', 'OTP dikirim untuk device baru', $user->username, $user->idAnggota);
        return  $batasOtp;
    }
    public function OTPLogin($Request, $Session, $blade)
    {
        if (empty($Session['temp_login'])) {
            return  "<script>location.href = 'Login';</script>";
        }
        $pendingLogin = $Session['temp_login'];
        if (is_object($pendingLogin) && isset($pendingLogin->login_status) && (string) $pendingLogin->login_status !== 'active') {
            unset($_SESSION['temp_login']);
            return json_encode(['status' => false, 'data' => ['msg' => 'Akun belum aktif. Hubungi Admin HR untuk melengkapi kontak dan mengaktifkannya.']]);
        }
        if ($this->shouldBypassLoginChallenges()) {
            $user = (object) [
                'idAnggota' => $Session['temp_login']->idAnggota,
                'level' => 'Karyawan',
                'nama' => $Session['temp_login']->nama ?? $Session['temp_login']->username ?? 'Pengguna',
                'nomorPekerja' => $Session['temp_login']->username ?? ($Session['temp_login']->nomorPekerja ?? ''),
            ];
            session_regenerate_id(true);
            $_SESSION['admin'] = (object)[
                'idAnggota' => $user->idAnggota,
                'level'     => $user->level,
                'nama'      => $user->nama
            ];
            (new \app\HRD\Support\CsrfGuard())->rotate();
            $redirect = $this->postLoginRedirect($user);
            Fungsi::logNormal('Anggota', 'Login', 'Login berhasil setelah verifikasi OTP (dilewati di development)', $user->nomorPekerja, $user->idAnggota);
            unset($_SESSION['temp_login']);
            return json_encode(['status' => true, 'data' => [
                'msg' => 'Selamat datang kembali :)',
                'jwt' => Fungsi::generateJWT($user),
                'redirect' => $redirect,
            ]]);
        }
        $data = [
            'judul' => 'Verifikasi OTP',
            'path' => 'Pages.OTPLogin',
            'link' => 'OTPLogin',
            'icon' => 'fa fa-lock',

        ];
        if (!is_object($Request)) {
            $Request = (object) $Request;
        }
        if (!empty($Request->otp)) {

            if (!$this->shouldBypassLoginChallenges()) {
                // ✅ Validasi token Cloudflare
                if (empty($Request->token)) {
                    return json_encode(['status' => false, 'data' => ['msg' => 'Token cloudflare tidak ditemukan']]);
                }

                $cek = Fungsi::turnstileVerify($Request->token);
                $cek = json_decode($cek);
                if (!$cek->success) {
                    Fungsi::logError('Anggota', 'Login', 'Token cloudflare tidak valid, kemungkinan brute force', $_SESSION['temp_login']->username, $_SESSION['temp_login']->idAnggota);
                    return json_encode(['status' => false, 'data' => ['msg' => 'Token cloudflare tidak valid']]);
                }
            }
            $otp = preg_replace('/\D/', '', (string) $Request->otp);
            if (strlen($otp) > 0 && strlen($otp) < 6) {
                $otp = str_pad($otp, 6, '0', STR_PAD_LEFT);
            }

            $cek = DB::con()->run('select * from user_session join anggota on anggota.idAnggota = user_session.idAnggota  where user_session.idAnggota = ? and token_otp = ? and batas_otp >= ?', $_SESSION['temp_login']->idAnggota, $otp, date('Y-m-d H:i:s'));
            $cek = collect($cek)->first();
            if (empty($cek)) {
                Fungsi::logError('Anggota', 'Login', 'Gagal: OTP tidak valid atau sudah kadaluarsa', $_SESSION['temp_login']->username, $_SESSION['temp_login']->idAnggota);
                return json_encode(['status' => false, 'data' => ['msg' => 'Gagal: OTP tidak valid atau sudah kadaluarsa']]);
            }
            if (isset($cek->login_status) && (string) $cek->login_status !== 'active') {
                unset($_SESSION['temp_login']);
                return json_encode(['status' => false, 'data' => ['msg' => 'Akun belum aktif. Hubungi Admin HR untuk melengkapi kontak dan mengaktifkannya.']]);
            }
            $now   = date('Y-m-d H:i:s');
            // hapus token otp biar gak bisa dipake lagi
            DB::con()->update('user_session', [
                'token_otp' => null,
                'batas_otp' => null,
                'tgl_terakhir' => $now

            ], ['id' => $cek->id]);

            $user =  $cek;
            $jwt = Fungsi::generateJWT($user);
            session_regenerate_id(true);
            $_SESSION['admin'] = (object)[
                'idAnggota' => $user->idAnggota,
                'level'     => $user->level,
                'nama'      => $user->nama
            ];
            (new \app\HRD\Support\CsrfGuard())->rotate();
            $redirect = $this->postLoginRedirect($user);
            Fungsi::logNormal('Anggota', 'Login', 'Login berhasil setelah verifikasi OTP', $user->nomorPekerja, $user->idAnggota);
            unset($_SESSION['temp_login']);
            return json_encode(['status' => true, 'data' => [
                'msg' => 'Selamat datang kembali :)',
                'jwt' => $jwt,
                'redirect' => $redirect,
            ]]);
        }
        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }
    public function sendOtpEmail($email, $otp, $key)
    {
        $array = [
            'subject' => "Kode OTP Login",
            'body'    => $GLOBALS['blade']->run('Pages.Email.OtpLogin', [
                'data' => [
                    'otp' => $otp,
                    'key' => $key,
                ],

            ]),
            'to'      => [$email, $key->nama],

        ];
        $array['body'];

        Fungsi::kirim($array);
    }

    private function postLoginRedirect(object $user): string
    {
        $defaultRoute = $this->establishLoginContext($user);
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }

        try {
            return (new \app\HRD\Modules\Identity\Services\LoginRedirectIntent())->consume(
                $_SESSION,
                (int) ($user->idAnggota ?? 0),
                new \app\HRD\Modules\Identity\Services\RbacPermissionGate(DB::con()),
                $defaultRoute
            );
        } catch (\Throwable $exception) {
            unset($_SESSION[\app\HRD\Modules\Identity\Services\LoginRedirectIntent::SESSION_KEY]);
            error_log('[Auth] Tujuan login absensi gagal: ' . $exception->getMessage());
            return $defaultRoute;
        }
    }

    private function establishLoginContext(object $user): string
    {
        try {
            $connection = DB::con();
            $workspace = new \app\HRD\Modules\Workspace\Services\WorkspaceContext(
                new \app\HRD\Modules\Identity\Services\RbacPermissionGate($connection),
                new \app\HRD\Modules\Workspace\Repositories\WorkspacePreferenceRepository($connection)
            );
            $target = $workspace->defaultFor((int) ($user->idAnggota ?? 0), (string) ($user->level ?? ''));
            $_SESSION['workspace'] = $target;
            return $workspace->defaultRoute($target);
        } catch (\Throwable $exception) {
            error_log('[Auth] Resolusi workspace gagal: ' . $exception->getMessage());
            $fallback = new \app\HRD\Modules\Identity\Services\LoginTargetResolver();
            $fallback->applyWorkspace($user->level ?? null);
            return $fallback->forLevel($user->level ?? null);
        }
    }

    private function shouldBypassLoginChallenges(): bool
    {
        $flag = $_ENV['AUTH_BYPASS_LOGIN_CHALLENGES'] ?? getenv('AUTH_BYPASS_LOGIN_CHALLENGES');
        if ($flag !== false && $flag !== null && $flag !== '') {
            return filter_var($flag, FILTER_VALIDATE_BOOLEAN);
        }

        $env = $_ENV['ENV'] ?? getenv('ENV') ?? '';
        return in_array(strtolower(trim((string) $env, " \t\n\r\0\x0B'\"")), ['dev', 'development'], true) && PHP_SAPI !== 'cli';
    }

    public static function cekToken($jwt)
    {
        // verifikasi token
        if ($jwt) {
            try {
                $decoded = JWT::decode($jwt, new Key($GLOBALS['jwtKey'], 'HS256'));

                $user = (object) $decoded->sub;
                if (!property_exists($user, 'idAnggota') || !is_numeric($user->idAnggota)) {
                    error_log('[Auth] JWT diabaikan karena idAnggota kosong. Session aktif tidak ditimpa.');
                    return;
                }
                $_SESSION['admin'] = $user;
                // user berhasil diotentikasi

            } catch (\UnexpectedValueException $e) {
                // token tidak valid
                $response = [
                    'success' => false,
                    'message' => 'Token tidak valid',
                ];
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode($response);
                die();
            }
        } else {
            // token tidak ditemukan di header
            $response = [
                'success' => false,
                'message' => 'Token tidak ditemukan di header',
            ];
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode($response);
            die();
        }
    }
    public function SearchBank($Request, $Session, $blade)
    {
        $file = 'bank.json';
        $data = json_decode(file_get_contents($file), true);
        $data = $data['bank'];
        $data = collect($data)->map(function ($item) {
            $item2['id'] = $item['bank'] . " (" . $item['kode'] . ")";
            $item2['text'] = $item2['id'];
            return $item2;
        });
        return json_encode($data);
    }

    public function Logout()
    {
        // error_reporting(0);
        session_destroy();
        // session_start();
        // $msg = new \Plasticbrain\FlashMessages\FlashMessages();
        // $msg->setCssClassMap([

        //     $msg::INFO => 'alert alert-info text-white  alert-dismissible fade show mb-4',
        //     $msg::SUCCESS => 'alert alert-success text-white alert-dismissible fade show mb-4',
        //     $msg::WARNING => 'alert alert-warning text-white alert-dismissible fade show  mb-4',
        //     $msg::ERROR => 'alert alert-danger  text-white alert-dismissible fade show mb-4',
        // ]);
        // $GLOBALS['msg'] = $msg;
        // $GLOBALS['msg']->success('Berhasil');

        echo "<script>location.href = 'Login';</script>";
        die();
    }
    public function Coming($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Coming',
            'path' => 'Pages.Coming',
            'induk' => 'Master',
            'link' => 'Home',
            'icon' => 'fa-home',

        ];

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);

        return $data;
    }

    public function Layout($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Home',
            'path' => 'Layout.html',
            'induk' => 'Master',
            'link' => 'Home',
            'icon' => 'fa-home',

        ];

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);

        return $data;
    }
    public function Convert($Request, $Session, $blade)
    {
        $link = 'Convert';

        foreach (['idBarang' => 'barang', 'idKategori' => 'kategori', 'idNamaBarang' => 'namabarang', 'idPenjualan' => 'penjualan', 'idUser' => 'user', 'idDetail' => 'detail'] as $k => $v) {
            $isi = collect(Crud::table($v)->select()->get());
            foreach ($isi as $k3 => $v3) {
                $up = [];
                foreach (['idBarang' => ['B-', 4], 'idNamaBarang' => ['N-', 3], 'idPenjualan' => ['P-', 10], 'idKategori' => ['K-', 2], 'idUser' => ['U-', 3]] as $k2 => $v2) {
                    if (isset($v3->$k2)) {
                        if (is_numeric($v3->$k2)) {
                            $up[$k2] = $v2[0] . str_pad($v3->$k2, $v2[1], '0', STR_PAD_LEFT);
                        }
                    }
                }
                if (!empty($up)) {
                    Crud::table($v)->update($up)->where($k, $v3->$k)->execute();
                }
            }
        }

        if ($link == end(explode("/", $_SERVER['HTTP_REFERER']))) {
            $link = "Dashboard";
        } else {
            $link = $_SERVER['HTTP_REFERER'];
        }
        echo "<script>location.href = '$link';</script>";
        die();
    }

    public function Dashboard($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Dashboard',
            'induk' => 'Menu',
            'path' => 'Pages.Dashboard.Index',
            'link' => 'Dashboard',
            'icon' => 'fas fa-fw fa-home',

        ];

        $admin = \app\HRD\Support\SessionAdmin::fromSession($Session);
        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,
            'demoReadiness' => \app\DemoReadinessCatalog::summary(
                new \app\Access\AccessPermissionGate(DB::con()),
                (int) ($admin->idAnggota ?? 0)
            ),

        ]);
    }
    public function Pengaturan($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Pengaturan',
            'induk' => 'Menu',
            'path' => 'Pages.Pengaturan.Index',
            'link' => 'Pengaturan',
            'icon' => 'fas  fa-fw fa-cog',

        ];
        $data['field'] = [
            "pokok" => ["name" => "pokok", "label" => "Simpanan Pokok", "type" => "text", "max" => null, "val" => 500000, "red" => "required", "input" => true],
            "wajib" => ["name" => "wajib", "label" => "Simpanan Wajib", "type" => "text", "max" => null, "val" => 200000, "red" => "required", "input" => true],
        ];

        $data['field']['wajib']['red'] = 'required data-inputmask="\'alias\': \'numeric\', \'groupSeparator\': \',\', \'digits\': 0, \'digitsOptional\': false, \'prefix\': \'Rp. \', \'placeholder\': \'0\'"';
        $data['field']['pokok']['red'] = 'required data-inputmask="\'alias\': \'numeric\', \'groupSeparator\': \',\', \'digits\': 0, \'digitsOptional\': false, \'prefix\': \'Rp. \', \'placeholder\': \'0\'"';
        $data['field'] = (object) $data['field'];
        foreach ($data['field'] as $k => $v) {
            $data['field']->$k = (object) $data['field']->$k;
        }

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }
    public function checkForTokenConflict($token, $expiryTime)
    {

        // Buat query untuk memeriksa apakah token sudah ada dalam tabel dan masih berlaku
        $cek = DB::con()->safeQuery("SELECT token FROM reset_password WHERE token = ? AND exp >= ? AND status = 1", [$token, $expiryTime]);
        return !empty($cek);
    }
    public function GetIdAnggota($token, $expiryTime)
    {
        $cek = DB::con()->safeQuery("SELECT idAnggota FROM reset_password WHERE token = ? AND exp >= ? AND status = 1", [$token, $expiryTime]);
        return $cek;
    }
    public function generateRandomToken()
    {
        return mt_rand(000000, 999999); // Menghasilkan angka acak antara 100000 dan 999999
    }
    public function TokenReset($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Konfimasi Reset Password',
            'induk' => 'Menu',
            'path' => 'Pages.ResetPass',
            'link' => 'TokenReset',
            'icon' => 'fas fa-fw fa-home',

        ];
        try {

            $data['anggota'] = new Anggotas;

            $data['anggota']->fields = collect($data['anggota']->fields)->only(['password']);
            if (isset($Request->token)) {
                $data['id'] = $this->GetIdAnggota($Request->token, time());
                if (empty($data['id'])) {
                    throw new \Exception('Kode token tidak valid');
                }
            }
            $link = "TokenReset";

            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                // $GLOBALS['msg'] = $msg;
                if ($Request->input->password != $Request->input->password2) {
                    throw new \Exception('Password tidak sesuai satu sama lain');
                }

                // $cek = Crud::table('reset_password')->select()->where('token', $Request->)->get();
                // $cek = collect($cek)->first();

                $id = $data['id'][0]->idAnggota;

                DB::con()->update('anggota', [
                    'password' => password_hash($Request->input->password, PASSWORD_DEFAULT),
                ], ['idAnggota' => $id]);

                DB::con()->update('reset_password', [
                    'status' => 0,
                ], ['idAnggota' => $id]);
                $GLOBALS['msg']->success('Berhasil: Silahkan Login');
                echo "<script>location.href = '$link';</script>";
                die();
            }
        } catch (\Exception $e) {
            $GLOBALS['msg']->error('Gagal: ' . $e->getMessage());
            $link = "TokenReset";
            echo "<script>location.href = '$link';</script>";
            die();
        }

        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }

    public function ResetPass($Request, $Session, $blade)
    {
        $status = true;
        $out = [];

        try {
            if (!empty($Request->token)) {
                $cek = Fungsi::turnstileVerify($Request->token);
                $cek = json_decode($cek);
            } else {
                $cek = (object) ['success' => false];
            }
            if (!$cek->success) {
                throw new \Exception('Token cloudflare tidak valid');
            }
            //code...
            $cek = Crud::table('anggota')->select()->where('email', $Request->email)->get();
            $cek = collect($cek)->first();
            if (empty($cek)) {
                throw new \Exception('Email tidak terdaftar dalam sistem kami, silakan hubungi pengurus untuk konfirmasi lebih lanjut');
            }

            // Mendapatkan timestamp UNIX untuk waktu kedaluwarsa (10 menit dari sekarang)
            $expiryTime = time() + (10 * 60); // 10 menit dalam detik

            // Lakukan iterasi untuk memastikan tidak ada token yang bentrok dalam rentang waktu yang sama
            $token = $this->generateRandomToken();
            while ($conflictToken = $this->checkForTokenConflict($token, $expiryTime)) {
                $token = $this->generateRandomToken(); // Buat token baru jika ada bentrok
            }
            $data = [
                'token' => $token,
                'key' => $cek,
            ];

            $array = [
                'subject' => "Konfirmasi Reset Password",
                'body' => $GLOBALS['blade']->run('Pages.Email.ResetPass', [
                    'data' => $data,
                    'Request' => $Request,
                    'Session' => $Session,
                ]),
                'to' => [$cek->email, $cek->nama],

            ];
            // return  $array['body'];

            Fungsi::kirim($array);
            $expiryTime = time() + (10 * 60);
            DB::con()->update('reset_password', [
                'status' => 0,
            ], ['idAnggota' => $cek->idAnggota]);
            DB::con()->insert('reset_password', [
                'idAnggota' => $cek->idAnggota,
                'token' => $token,
                'exp' => $expiryTime,
                'status' => 1,
            ]);
            DB::con()->insert('log', [
                'tipe' => 'Normal',
                'entitas ' => 'reset_password',
                'aksi' => 'Request Reset Password',
                'tambahan' => '',
                'idAnggota ' => $cek->idAnggota,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);

            $out['msg'] = 'Email konfirmasi berhasil dikirim, silahkan cek inbox anda';
        } catch (\Throwable $th) {
            // dd($th);
            // Penanganan pengecualian
            DB::con()->insert('log', [
                'tipe' => 'Error',
                'entitas ' => 'reset_password',
                'aksi' => 'Request Reset Password',
                'tambahan'   => json_encode([
                    'request' => $Request,
                    'message' => $th->getMessage(),
                    'device'  => [
                        'ip'         => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'method'     => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                        'uri'        => $_SERVER['REQUEST_URI'] ?? '-',
                    ]
                ]),
                'idAnggota ' => $Request->email,
                'created_at ' => date('Y-m-d H:i:s'),

            ]);
            $status = false;
            $out['msg'] = $th->getMessage();
        }

        return json_encode(
            ['status' => $status, 'data' => $out]
        );
    }

    public function Laporan($Request, $Session, $blade)
    {
        $data = [
            'judul' => 'Laporan Rekap Penjualan',
            'induk' => 'Hasil Sistem',
            'path' => 'Pages.LapRekap',
            'link' => 'LapRekap',
            'icon' => 'fas fa-fw fa-home',

        ];
        $data['filter'] = [];
        $data['filter']['tgl'][0] = "";
        $data['filter']['tgl'][1] = "";
        $data['filter']['idBarang'] = "";
        $data['filter']['idNamaBarang'] = "";
        $data['filter']['idKategori'] = "";
        if (isset($Request->filter)) {
            foreach ($Request->filter as $k => $v) {
                $data['filter'][$k] = (array) $v;
            }
        }

        $data['barang'] = $this->models->Barangs;
        $data['barang']->data = $data['barang']->all();
        $data['kategori'] = $this->models->Kategoris;
        $data['kategori']->data = $data['kategori']->all();
        $data['namaBarang'] = $this->models->namaBarangs;
        $data['namaBarang']->data = $data['namaBarang']->all();

        $data['detail'] = $this->models->Details;

        $data['detail']->data = $data['detail']->all();
        if (!empty($data['filter']['tgl'][0])) {
            $data['detail']->data = $data['detail']->data->where('tanggal', '>=', $data['filter']['tgl'][0]);
        }
        if (!empty($data['filter']['tgl'][1])) {
            $data['detail']->data = $data['detail']->data->where('tanggal', '<=', $data['filter']['tgl'][1]);
        }
        if (!empty($data['filter']['idBarang'])) {
            $data['detail']->data = $data['detail']->data->whereIn('idBarang', $data['filter']['idBarang']);
            $data['Barang'] = $data['barang']->data->whereIn('idBarang', $data['filter']['idBarang'])->implode('ket2', ', ');
            $data['filter']['idKategori'] = $data['detail']->data->unique('idKategori')->pluck('idKategori')->toArray();
            $data['filter']['idNamaBarang'] = $data['detail']->data->unique('idNamaBarang')->pluck('idNamaBarang')->toArray();
        }
        if (!empty($data['filter']['idNamaBarang'])) {
            $data['detail']->data = $data['detail']->data->whereIn('idNamaBarang', $data['filter']['idNamaBarang']);
            $data['NamaBarang'] = $data['namaBarang']->data->whereIn('idNamaBarang', $data['filter']['idNamaBarang'])->unique('namaBarang')->implode('namaBarang', ', ');
            $data['filter']['idKategori'] = $data['namaBarang']->data->whereIn('idNamaBarang', $data['filter']['idNamaBarang'])->unique('idKategori')->pluck('idKategori')->toArray();
        }
        if (!empty($data['filter']['idKategori'])) {
            $data['detail']->data = $data['detail']->data->whereIn('idKategori', $data['filter']['idKategori']);
            $data['Kategori'] = $data['kategori']->data->whereIn('idKategori', $data['filter']['idKategori'])->implode('kategori', ', ');
        }

        $data['detail']->data = $data['detail']->data->map(function ($detail) {
            $detail->id = Fungsi::HapusHuruf($detail->idPenjualan);

            $detail->total = $detail->qty * $detail->harga;
            return $detail;
        });

        $data['detail']->data = $data['detail']->data->where('idBarang', '!=', '')->sortBy('id')->values();

        if (isset($Request->ttd)) {
            file_put_contents('ttd.json', json_encode($Request->ttd));
        }
        $data['ttd'] = json_decode(file_get_contents('ttd.json'));
        return $blade->run($data['path'], [
            'data' => $data,
            'Request' => $Request,
            'Session' => $Session,

        ]);
    }
}

/*
$period = new DatePeriod(
new DateTime('2010-10-01'),
new DateInterval('P1D'),
new DateTime('2010-10-05')
);
foreach ($period as $key => $value) {
$tgl = $value->format('Y-m-d');
$x = [
'tgl' => $tgl,
'tgl' => $tgl,
];
}
 */
