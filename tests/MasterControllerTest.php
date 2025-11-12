<?php

use PHPUnit\Framework\TestCase;
use app\Master;
use eftec\bladeone\BladeOne;
use app\Crud as Crud;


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

        // Session dummy
        $_SESSION['temp_login'] = (object)['idAnggota' => 398, 'username' => 'tesuser'];
        $Session = $_SESSION;
        $Request = (object)['otp' => '123456', 'token' => 'validtoken'];

        // Mock Fungsi (boleh karena bukan DB)
        $fungsiMock = Mockery::mock('alias:app\Fungsi')->shouldIgnoreMissing();
        $fungsiMock->shouldReceive('turnstileVerify')->andReturn(json_encode(['success' => true]));
        $fungsiMock->shouldReceive('generateJWT')->andReturn('fake_jwt_token');
        $fungsiMock->shouldReceive('logNormal');
        $fungsiMock->shouldReceive('logError');

        // Ambil EasyDB & PDO
        $db = \app\DB::con();

        try {


            // Insert dummy data
            // $id = $db->insertReturnId('anggota', [
            //     'level' => 'user',
            //     'nama' => 'Tester Dummy',
            //     'nomorPekerja' => 'P000'
            // ]);

            // $db->insert('user_session', [
            //     'idAnggota' =>  $id,
            //     'token_otp' => '123456',
            //     'cookie' => '123456',
            //     'batas_otp' => date('Y-m-d H:i:s', strtotime('+5 minutes')),
            //     'tgl_pertama' => date('Y-m-d H:i:s'),
            //     'tgl_terakhir' => date('Y-m-d H:i:s')
            // ]);

            // Jalankan fungsi yang diuji
            $result = json_decode($this->controller->OTPLogin($Request, $Session, $this->mockBlade), true);

            // Assertions
            $this->assertTrue($result['status']);
            $this->assertEquals('fake_jwt_token', $result['data']['jwt']);
            $this->assertStringContainsString('Selamat datang kembali', $result['data']['msg']);
        } catch (\Throwable $e) {
            // $r =  $db->delete('anggota', ['idAnggota' =>  $id]);

            // $r2 = $db->delete('user_session', ['idAnggota' =>  $id]);
            // dd($r2, $id);

            throw $e;
        }
    }
}
