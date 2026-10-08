<?php

declare(strict_types=1);

namespace app\HRD\Support;

use app\HRD\Contracts\HrValidationException;

class DataUrlImageStorage
{
    public function __construct(
        private readonly ?string $projectRoot = null,
        private readonly int $maxBytes = 3145728
    ) {
    }

    public function store(?string $dataUrl, string $directory, string $prefix): ?string
    {
        if ($dataUrl === null || trim($dataUrl) === '') {
            return null;
        }
        if (!preg_match('#^data:image/(jpeg|png|webp);base64,([A-Za-z0-9+/=\r\n]+)$#', $dataUrl, $matches)) {
            throw new HrValidationException('Format foto tidak didukung.', ['photo' => ['Gunakan foto JPG, PNG, atau WebP.']]);
        }

        $binary = base64_decode(preg_replace('/\s+/', '', $matches[2]), true);
        if ($binary === false || $binary === '' || strlen($binary) > $this->maxBytes) {
            throw new HrValidationException('Ukuran foto tidak valid.', ['photo' => ['Ukuran foto maksimal 3 MB.']]);
        }
        $image = @getimagesizefromstring($binary);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = is_array($image) ? ($image['mime'] ?? '') : '';
        if (!isset($extensions[$mime])) {
            throw new HrValidationException('Isi file bukan gambar yang valid.', ['photo' => ['Ambil ulang foto lalu coba lagi.']]);
        }

        $directory = trim(str_replace('\\', '/', $directory), '/');
        if ($directory === '' || str_contains($directory, '..')) {
            throw new \RuntimeException('Direktori penyimpanan foto tidak valid.');
        }
        $relative = $directory . '/' . preg_replace('/[^a-z0-9_-]/i', '-', $prefix)
            . '-' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
        $absolute = $this->root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $folder = dirname($absolute);
        if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
            throw new \RuntimeException('Direktori penyimpanan foto tidak dapat dibuat.');
        }
        if (file_put_contents($absolute, $binary, LOCK_EX) === false) {
            throw new \RuntimeException('Foto tidak dapat disimpan.');
        }

        return $relative;
    }

    public function delete(?string $relativePath): void
    {
        if (!$relativePath || str_contains($relativePath, '..')) return;
        $absolute = $this->root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($relativePath, '/'));
        if (is_file($absolute)) @unlink($absolute);
    }

    public function absolutePath(?string $relativePath): ?string
    {
        if (!$relativePath || str_contains($relativePath, '..')) return null;
        $root = realpath($this->root());
        if ($root === false) return null;
        $candidate = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($relativePath, '/\\'));
        $absolute = realpath($candidate);
        if ($absolute === false || !is_file($absolute)) return null;
        $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        return str_starts_with(strtolower($absolute), strtolower($prefix)) ? $absolute : null;
    }

    private function root(): string
    {
        return $this->projectRoot ?: dirname(__DIR__, 3);
    }
}
