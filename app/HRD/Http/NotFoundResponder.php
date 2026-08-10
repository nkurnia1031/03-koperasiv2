<?php

declare(strict_types=1);

namespace app\HRD\Http;

final class NotFoundResponder
{
    public function forRequest(string $path, string $accept = ''): HrdResponse
    {
        $expectsJson = str_contains(strtolower($accept), 'application/json')
            || str_ends_with(strtolower($path), '-api');

        if ($expectsJson) {
            return HrdResponse::json([
                'status' => false,
                'message' => 'Endpoint yang diminta tidak ditemukan.',
                'data' => null,
                'errors' => [],
            ], 404);
        }

        return HrdResponse::html(
            '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Halaman tidak ditemukan</title></head>'
            . '<body><main style="max-width:680px;margin:64px auto;font-family:sans-serif">'
            . '<h1>Halaman tidak ditemukan</h1><p>Alamat yang Anda buka tidak tersedia atau sudah dipindahkan.</p>'
            . '<p><a href="Beranda">Kembali ke beranda</a></p></main></body></html>',
            404
        );
    }
}
