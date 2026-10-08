<?php

use PHPUnit\Framework\TestCase;

class ProsesLoginCurlTest extends TestCase
{
    private string $baseUrl;
    private string $cookieFile;

    protected function setUp(): void
    {
        parent::setUp();
        $baseUrl = getenv('LOGIN_SMOKE_BASE_URL');
        if (!is_string($baseUrl) || trim($baseUrl) === '') {
            self::markTestSkipped('Set LOGIN_SMOKE_BASE_URL untuk menjalankan smoke test login HTTP.');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kjppt-login-' . bin2hex(random_bytes(6)) . '.txt';
    }

    protected function tearDown(): void
    {
        if (isset($this->cookieFile) && is_file($this->cookieFile)) unlink($this->cookieFile);
        parent::tearDown();
    }

    private function curlPost(array $data)
    {
        $ch = curl_init($this->baseUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $this->cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $this->cookieFile);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    /** @test */
    public function test_token_tidak_dikirim()
    {
        $response = $this->curlPost([
            'username' => 'smoke-no-token',
            'password' => 'invalid'
        ]);

        $this->assertFalse($response['status']);
        $this->assertStringContainsString('Token cloudflare tidak ditemukan', $response['data']['msg']);
    }

    /** @test */
    public function test_token_salah()
    {
        $response = $this->curlPost([
            'token' => 'token_invalid',
            'username' => 'smoke-invalid-token',
            'password' => 'invalid'
        ]);

        $this->assertFalse($response['status']);
        $this->assertStringContainsString('Token cloudflare tidak valid', $response['data']['msg']);
    }

    /** @test */
    public function test_login_device_baru()
    {
        $credentials = $this->validCredentials();
        $response = $this->curlPost([
            'token' => $credentials['token'],
            'username' => $credentials['username'],
            'password' => $credentials['password'],
        ]);

        $this->assertTrue($response['status']);
        $this->assertStringContainsString('Device baru terdeteksi. OTP telah dikirim ke email anda.', $response['data']['msg']);
    }
    public function test_login_berhasil()
    {
        $credentials = $this->validCredentials();
        $response = $this->curlPost([
            'token' => $credentials['token'],
            'username' => $credentials['username'],
            'password' => $credentials['password'],
        ]);

        $this->assertTrue($response['status']);
        $this->assertStringContainsString('Selamat datang kembali :)', $response['data']['msg']);
    }

    /** @return array{token:string,username:string,password:string} */
    private function validCredentials(): array
    {
        $values = [
            'token' => getenv('LOGIN_SMOKE_TURNSTILE_TOKEN'),
            'username' => getenv('LOGIN_SMOKE_USERNAME'),
            'password' => getenv('LOGIN_SMOKE_PASSWORD'),
        ];
        foreach ($values as $value) {
            if (!is_string($value) || $value === '') {
                self::markTestSkipped('Set LOGIN_SMOKE_TURNSTILE_TOKEN, LOGIN_SMOKE_USERNAME, dan LOGIN_SMOKE_PASSWORD untuk skenario login berhasil.');
            }
        }
        return $values;
    }
}
