<?php

use PHPUnit\Framework\TestCase;

class ProsesLoginCurlTest extends TestCase
{

    private string $baseUrl = "http://localhost/2024/panel.koperasi-ppt.com/ProsesLogin";

    private function curlPost(array $data)
    {
        $ch = curl_init($this->baseUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_COOKIEJAR, __DIR__ . '/cookie.txt');
        curl_setopt($ch, CURLOPT_COOKIEFILE, __DIR__ . '/cookie.txt');
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    /** @test */
    public function test_token_tidak_dikirim()
    {
        $response = $this->curlPost([
            'username' => '000000',
            'password' => 'Bismillah@24434'
        ]);

        $this->assertFalse($response['status']);
        $this->assertStringContainsString('Token cloudflare tidak ditemukan', $response['data']['msg']);
    }

    /** @test */
    public function test_token_salah()
    {
        $response = $this->curlPost([
            'token' => 'token_invalid',
            'username' => '000000',
            'password' => 'Bismillah@24434'
        ]);

        $this->assertFalse($response['status']);
        $this->assertStringContainsString('Token cloudflare tidak valid', $response['data']['msg']);
    }

    /** @test */
    public function test_login_device_baru()
    {
        $response = $this->curlPost([
            'token' => 'token_valid_dari_cloudflare',
            'username' => '000000',
            'password' => 'Bismillah@24434'
        ]);

        $this->assertTrue($response['status']);
        $this->assertStringContainsString('Device baru terdeteksi. OTP telah dikirim ke email anda.', $response['data']['msg']);
    }
    public function test_login_berhasil()
    {
        $response = $this->curlPost([
            'token' => 'token_valid_dari_cloudflare',
            'username' => '000000',
            'password' => 'Bismillah@24434'
        ]);

        $this->assertTrue($response['status']);
        $this->assertStringContainsString('Selamat datang kembali :)', $response['data']['msg']);
    }
}
