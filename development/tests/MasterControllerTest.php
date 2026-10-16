<?php

use PHPUnit\Framework\TestCase;
use app\Master;
use eftec\bladeone\BladeOne;
use app\Crud as Crud;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class MasterControllerTest extends TestCase
{
    protected $controller;
    protected $mockBlade;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new Master();

        // Mock BladeOne
        $this->mockBlade = Mockery::mock(BladeOne::class);
        $this->mockBlade->shouldReceive('run')->andReturn('rendered_view');
    }

    /** @test */
    public function redirect_ke_login_jika_temp_login_kosong()
    {
        $Session = [];
        $Request = new stdClass();

        $result = $this->controller->OTPLogin($Request, $Session, $this->mockBlade);

        $this->assertStringContainsString("location.href = 'Login'", $result);
    }

    public function testCekTokenRejectsNonNumericIdentityButKeepsSuperAdminIdZero(): void
    {
        $previousSession = $_SESSION ?? [];
        $hadJwtKey = array_key_exists('jwtKey', $GLOBALS);
        $previousJwtKey = $GLOBALS['jwtKey'] ?? null;
        $GLOBALS['jwtKey'] = str_repeat('k', 32);

        try {
            $_SESSION = ['admin' => (object) ['idAnggota' => 7, 'level' => 'Anggota']];
            $invalidIdentityToken = \Firebase\JWT\JWT::encode([
                'sub' => ['idAnggota' => 'not-numeric', 'level' => 'Admin'],
            ], $GLOBALS['jwtKey'], 'HS256');
            Master::cekToken($invalidIdentityToken);

            self::assertSame(7, $_SESSION['admin']->idAnggota);

            $superAdminToken = \Firebase\JWT\JWT::encode([
                'sub' => ['idAnggota' => 0, 'level' => 'Admin'],
            ], $GLOBALS['jwtKey'], 'HS256');
            Master::cekToken($superAdminToken);

            self::assertSame(0, $_SESSION['admin']->idAnggota);
        } finally {
            $_SESSION = $previousSession;
            if ($hadJwtKey) {
                $GLOBALS['jwtKey'] = $previousJwtKey;
            } else {
                unset($GLOBALS['jwtKey']);
            }
        }
    }

    /** @test */
    public function gagal_jika_token_cloudflare_tidak_dikirim()
    {
        $_SESSION['temp_login'] = (object)['idAnggota' => 1, 'username' => 'tesuser'];
        $Session = $_SESSION;
        $Request = (object)['otp' => '123456']; // tanpa token

        $result = json_decode($this->controller->OTPLogin($Request, $Session, $this->mockBlade), true);

        $this->assertFalse($result['status']);
        $this->assertEquals('Token cloudflare tidak ditemukan', $result['data']['msg']);
    }

    /** @test */
    public function gagal_jika_token_cloudflare_tidak_valid()
    {
        $_SESSION['temp_login'] = (object)['idAnggota' => 1, 'username' => 'tesuser'];
        $Session = $_SESSION;
        $Request = (object)['otp' => '123456', 'token' => 'invalidtoken'];

        // Mock alias class Fungsi
        $fungsiMock = Mockery::mock('alias:app\Fungsi');
        $fungsiMock->shouldReceive('turnstileVerify')->andReturn(json_encode(['success' => false]));
        $fungsiMock->shouldReceive('logError');

        $result = json_decode($this->controller->OTPLogin($Request, $Session, $this->mockBlade), true);

        $this->assertFalse($result['status']);
        $this->assertEquals('Token cloudflare tidak valid', $result['data']['msg']);
    }

    /** @test */
    public function gagal_jika_otp_tidak_valid()
    {
        $_SESSION['temp_login'] = (object)['idAnggota' => 1, 'username' => 'tesuser'];
        $Session = $_SESSION;
        $Request = (object)['otp' => '000000', 'token' => 'validtoken'];

        $fungsiMock = Mockery::mock('alias:app\Fungsi');
        $fungsiMock->shouldReceive('turnstileVerify')->andReturn(json_encode(['success' => true]));
        $fungsiMock->shouldReceive('logError');



        $result = json_decode($this->controller->OTPLogin($Request, $Session, $this->mockBlade), true);

        $this->assertFalse($result['status']);
        $this->assertStringContainsString('OTP tidak valid', $result['data']['msg']);
    }

    /** @test */
    public function berhasil_login_dengan_otp_valid()
    {
        // reset semua alias mock dari test sebelumnya

        Mockery::close();
        // class_alias(\app\Crud::class, 'app\Crud');

        // Setup ulang controller (karena mock sebelumnya ditutup)
        $this->controller = new \app\Master();

        $accountId = getenv('LOGIN_UNIT_ACCOUNT_ID');
        if (!is_string($accountId) || !ctype_digit($accountId)) {
            self::markTestSkipped('Set LOGIN_UNIT_ACCOUNT_ID ke akun database testing untuk menguji OTP valid.');
        }

        // Mock Fungsi (boleh karena bukan DB)
        $fungsiMock = Mockery::mock('alias:app\Fungsi')->shouldIgnoreMissing();
        $fungsiMock->shouldReceive('turnstileVerify')->andReturn(json_encode(['success' => true]));
        $fungsiMock->shouldReceive('generateJWT')->andReturn('fake_jwt_token');
        $fungsiMock->shouldReceive('logNormal');
        $fungsiMock->shouldReceive('logError');

        // Ambil EasyDB & PDO
        $db = \app\DB::con();

        $account = $db->run('SELECT idAnggota, nomorPekerja FROM anggota WHERE idAnggota = ? LIMIT 1', (int) $accountId)[0] ?? null;
        if (!$account) self::markTestSkipped('LOGIN_UNIT_ACCOUNT_ID tidak ditemukan pada database testing.');
        $cookie = 'phpunit-' . bin2hex(random_bytes(8));
        $db->insert('user_session', [
            'idAnggota' => (int) $account->idAnggota,
            'token_otp' => '123456',
            'cookie' => $cookie,
            'batas_otp' => date('Y-m-d H:i:s', strtotime('+5 minutes')),
            'tgl_pertama' => date('Y-m-d H:i:s'),
            'tgl_terakhir' => date('Y-m-d H:i:s'),
            'agent' => 'phpunit',
            'ip' => '127.0.0.1',
            'kota' => 'Testing',
        ]);
        $_SESSION['temp_login'] = (object) ['idAnggota' => (int) $account->idAnggota, 'username' => $account->nomorPekerja];
        $Session = $_SESSION;
        $Request = (object) ['otp' => '123456', 'token' => 'validtoken'];

        try {
            // Jalankan fungsi yang diuji
            $result = json_decode($this->controller->OTPLogin($Request, $Session, $this->mockBlade), true);

            // Assertions
            $this->assertTrue($result['status']);
            $this->assertEquals('fake_jwt_token', $result['data']['jwt']);
            $this->assertStringContainsString('Selamat datang kembali', $result['data']['msg']);
        } finally {
            $db->delete('user_session', ['cookie' => $cookie]);
        }
    }
}
