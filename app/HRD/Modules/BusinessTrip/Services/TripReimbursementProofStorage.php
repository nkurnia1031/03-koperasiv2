<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Services;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\BusinessTrip\Contracts\TripReimbursementProofStorageInterface;

final class TripReimbursementProofStorage implements TripReimbursementProofStorageInterface
{
    private const MAX_UPLOAD_BYTES = 10485760;
    private const ALLOWED_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(
        private readonly ?string $projectRoot = null,
        private readonly ?string $documentRoot = null
    ) {
    }

    public function inspect(array $upload): array
    {
        $error = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        $tmp = $upload['tmp_name'] ?? null;
        if ($error !== UPLOAD_ERR_OK || !is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
            throw new HrValidationException('Bukti pembayaran reimbursement wajib diunggah.', ['proof' => ['Unggah file bukti PDF, JPG, atau PNG.']]);
        }

        $size = filesize($tmp);
        if (!is_int($size) || $size < 1 || $size > self::MAX_UPLOAD_BYTES || (int) ($upload['size'] ?? 0) !== $size) {
            throw new HrValidationException('Ukuran bukti pembayaran tidak valid.', ['proof' => ['Ukuran maksimal bukti adalah 10 MB.']]);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        $extension = self::ALLOWED_TYPES[$mime] ?? null;
        $hash = hash_file('sha256', $tmp);
        if ($extension === null || !is_string($hash)) {
            throw new HrValidationException('Format bukti pembayaran tidak didukung.', ['proof' => ['Gunakan PDF, JPG, atau PNG yang valid.']]);
        }

        return [
            'tmp_name' => $tmp,
            'sha256' => $hash,
            'mime_type' => $mime,
            'extension' => $extension,
            'file_size' => $size,
        ];
    }

    public function store(array $inspection): array
    {
        $tmp = $inspection['tmp_name'] ?? null;
        $mime = (string) ($inspection['mime_type'] ?? '');
        $extension = self::ALLOWED_TYPES[$mime] ?? null;
        $hash = (string) ($inspection['sha256'] ?? '');
        $size = (int) ($inspection['file_size'] ?? 0);
        if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp) || $extension === null
            || preg_match('/^[a-f0-9]{64}$/D', $hash) !== 1 || $size < 1 || $size > self::MAX_UPLOAD_BYTES) {
            throw new HrValidationException('Bukti pembayaran tidak dapat disimpan.', ['proof' => ['Unggah ulang bukti pembayaran yang valid.']]);
        }

        $root = $this->privateRoot();
        $this->assertPrivateRoot($root);
        if (!is_dir($root) && !mkdir($root, 0770, true) && !is_dir($root)) {
            throw new HrValidationException('Penyimpanan bukti pembayaran belum tersedia.');
        }
        $this->assertPrivateRoot($root);

        $relative = date('Y/m') . '/' . bin2hex(random_bytes(24)) . '.' . $extension;
        $target = $this->absolutePath($relative, true);
        $directory = dirname($target);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new HrValidationException('Penyimpanan bukti pembayaran belum tersedia.');
        }
        $this->assertPrivateRoot($root);
        if (!move_uploaded_file($tmp, $target)) {
            throw new HrValidationException('Bukti pembayaran belum dapat disimpan.');
        }
        if (!chmod($target, 0600)) {
            @unlink($target);
            throw new HrValidationException('Bukti pembayaran belum dapat diamankan.');
        }

        $storedHash = hash_file('sha256', $target);
        if (!is_string($storedHash) || !hash_equals($hash, $storedHash)) {
            @unlink($target);
            throw new HrValidationException('Bukti pembayaran berubah saat disimpan.');
        }

        return [
            'storage_path' => $relative,
            'sha256' => $storedHash,
            'mime_type' => $mime,
            'extension' => $extension,
            'file_size' => $size,
        ];
    }

    public function read(array $proof): array
    {
        $path = $this->absolutePath((string) ($proof['storage_path'] ?? ''), false);
        $mime = (string) ($proof['proof_mime_type'] ?? '');
        $extension = (string) ($proof['proof_extension'] ?? '');
        $expectedExtension = self::ALLOWED_TYPES[$mime] ?? null;
        $expectedHash = (string) ($proof['proof_sha256'] ?? '');
        $expectedSize = (int) ($proof['proof_file_size'] ?? 0);
        $actualSize = filesize($path);
        $actualMime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
        $actualHash = hash_file('sha256', $path);
        if ($expectedExtension === null || $extension !== $expectedExtension
            || !is_int($actualSize) || $actualSize !== $expectedSize || $actualSize > self::MAX_UPLOAD_BYTES
            || $actualMime !== $mime || !is_string($actualHash) || !hash_equals($expectedHash, $actualHash)) {
            throw new HrValidationException('Bukti pembayaran tidak ditemukan atau tidak dapat diverifikasi.');
        }

        $content = file_get_contents($path);
        if (!is_string($content)) {
            throw new HrValidationException('Bukti pembayaran tidak dapat dibaca.');
        }

        return ['content' => $content, 'mime_type' => $mime, 'extension' => $extension];
    }

    public function delete(string $storagePath): void
    {
        $path = $this->absolutePath($storagePath, false);
        if (!unlink($path)) {
            throw new \RuntimeException('Bukti pembayaran sementara gagal dibersihkan.');
        }
    }

    private function absolutePath(string $relative, bool $create): string
    {
        $relative = str_replace('\\', '/', $relative);
        if ($relative === '' || str_starts_with($relative, '/') || preg_match('~(^|/)\.\.?($|/)~', $relative) === 1) {
            throw new \RuntimeException('Lokasi bukti pembayaran tidak valid.');
        }
        $root = $this->privateRoot();
        $this->assertPrivateRoot($root);
        $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if ($create) {
            return $target;
        }

        $realRoot = realpath($root);
        $realTarget = realpath($target);
        if ($realRoot === false || $realTarget === false || !is_file($realTarget)
            || !str_starts_with(strtolower($realTarget), strtolower(rtrim($realRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) {
            throw new HrValidationException('Bukti pembayaran tidak ditemukan atau tidak dapat diakses.');
        }

        return $realTarget;
    }

    private function privateRoot(): string
    {
        $configured = trim((string) ($_ENV['HRD_PRIVATE_STORAGE_PATH'] ?? getenv('HRD_PRIVATE_STORAGE_PATH') ?: ''));
        $base = $configured !== '' ? rtrim($configured, '/\\') : dirname($this->projectRoot ?: dirname(__DIR__, 5), 3) . DIRECTORY_SEPARATOR . 'hrd-private-documents';

        return $base . DIRECTORY_SEPARATOR . 'trip-reimbursement-proofs';
    }

    private function assertPrivateRoot(string $privateRoot): void
    {
        $projectRoot = $this->projectRoot ?: dirname(__DIR__, 5);
        $projectRoot = realpath($projectRoot) ?: $projectRoot;
        $normalizedProject = rtrim(str_replace('\\', '/', $projectRoot), '/');
        $lexicalPrivate = rtrim(str_replace('\\', '/', $privateRoot), '/');
        $absolute = str_starts_with($lexicalPrivate, '/') || preg_match('/^[A-Za-z]:\//', $lexicalPrivate) === 1;
        if (!$absolute || preg_match('~(^|/)\.\.?(/|$)~', $lexicalPrivate) === 1) {
            throw new \RuntimeException('Penyimpanan bukti harus menggunakan path absolut yang valid.');
        }
        $documentRoot = trim($this->documentRoot ?? (string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($documentRoot === '') {
            throw new \RuntimeException('Web root tidak dapat diverifikasi untuk penyimpanan bukti.');
        }
        $resolvedDocumentRoot = realpath($documentRoot);
        if ($resolvedDocumentRoot === false || !is_dir($resolvedDocumentRoot)) {
            throw new \RuntimeException('Web root tidak dapat diverifikasi untuk penyimpanan bukti.');
        }
        $normalizedDocumentRoot = rtrim(str_replace('\\', '/', $resolvedDocumentRoot), '/');
        $ancestor = $privateRoot;
        $missing = [];
        while (!file_exists($ancestor)) {
            $parent = dirname($ancestor);
            if ($parent === $ancestor) {
                throw new \RuntimeException('Lokasi penyimpanan bukti tidak valid.');
            }
            array_unshift($missing, basename($ancestor));
            $ancestor = $parent;
        }
        $resolvedAncestor = realpath($ancestor);
        if ($resolvedAncestor === false) {
            throw new \RuntimeException('Lokasi penyimpanan bukti tidak dapat diverifikasi.');
        }
        $normalizedPrivate = rtrim(str_replace('\\', '/', $resolvedAncestor . ($missing === [] ? '' : '/' . implode('/', $missing))), '/');
        if (DIRECTORY_SEPARATOR === '\\') {
            $normalizedProject = strtolower($normalizedProject);
            $normalizedDocumentRoot = strtolower($normalizedDocumentRoot);
            $normalizedPrivate = strtolower($normalizedPrivate);
        }
        if ($normalizedPrivate === $normalizedProject
            || str_starts_with($normalizedPrivate . '/', $normalizedProject . '/')
            || $normalizedPrivate === $normalizedDocumentRoot
            || str_starts_with($normalizedPrivate . '/', $normalizedDocumentRoot . '/')) {
            throw new \RuntimeException('Penyimpanan bukti harus berada di luar web root.');
        }
    }
}
