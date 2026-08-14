<?php

declare(strict_types=1);

/**
 * Stable, dependency-free release updater.
 *
 * This endpoint is intentionally kept outside application packages. Every
 * release manifest rejects deployment/ so this process remains available
 * while app/, views/, vendor/, and the front controller are replaced.
 */
require_once __DIR__ . DIRECTORY_SEPARATOR . 'ReleaseUpdaterPolicy.php';

$kjpptReleaseRoot = dirname(__DIR__);
$kjpptReleaseEnv = kjpptReleaseReadEnv($kjpptReleaseRoot . DIRECTORY_SEPARATOR . '.env');
$kjpptReleaseEnabled = filter_var($kjpptReleaseEnv['MIGRATION_WEB_ENABLED'] ?? '', FILTER_VALIDATE_BOOLEAN) === true;
$kjpptReleaseSecret = trim((string) ($kjpptReleaseEnv['MIGRATION_WEB_SECRET'] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    kjpptReleaseHandlePost($kjpptReleaseRoot, $kjpptReleaseEnv, $kjpptReleaseEnabled, $kjpptReleaseSecret);
    exit;
}

kjpptReleaseRenderForm($kjpptReleaseRoot, $kjpptReleaseEnv, $kjpptReleaseEnabled, $kjpptReleaseSecret);

/** @return array<string, string> */
function kjpptReleaseReadEnv(string $path): array
{
    if (!is_readable($path)) {
        return [];
    }

    $values = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if (!preg_match('/^\s*([A-Z][A-Z0-9_]*)\s*=\s*(.*?)\s*$/', (string) $line, $matches)) {
            continue;
        }
        $value = trim($matches[2]);
        if (strlen($value) >= 2 && (($value[0] === "'" && substr($value, -1) === "'") || ($value[0] === '"' && substr($value, -1) === '"'))) {
            $value = substr($value, 1, -1);
        }
        $values[$matches[1]] = $value;
    }
    return $values;
}

function kjpptReleaseHandlePost(string $root, array $env, bool $enabled, string $secret): void
{
    try {
        if (!$enabled || strlen($secret) < 32) {
            throw new RuntimeException('Updater release belum diaktifkan atau secret belum memenuhi syarat.');
        }
        kjpptReleaseAssertAdmin();
        kjpptReleaseAssertCsrf((string) ($_POST['_migration_csrf'] ?? ''));
        kjpptReleaseAssertActionToken($secret, (string) ($_POST['_release_timestamp'] ?? ''), (string) ($_POST['_release_token'] ?? ''));
        if (!hash_equals($secret, (string) ($_POST['migration_secret'] ?? ''))) {
            throw new RuntimeException('Secret deployment tidak sesuai.');
        }
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Ekstensi ZIP PHP tidak tersedia pada server.');
        }

        $privateRoot = kjpptReleasePrivateRoot($root, $env);
        $lock = kjpptReleaseOpenLock($privateRoot . DIRECTORY_SEPARATOR . 'release.lock');
        try {
            $result = kjpptReleaseApply($root, $privateRoot, $env, $_FILES['release_zip'] ?? null);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        kjpptReleaseRenderResult(200, true, (string) ($result['message'] ?? 'Release berhasil diterapkan.'), $result);
    } catch (Throwable $exception) {
        $status = kjpptReleaseHttpStatus($exception);
        error_log('[ReleaseUpdater] ' . $exception::class . ': ' . $exception->getMessage());
        kjpptReleaseRenderResult($status, false, kjpptReleaseUserMessage($exception), []);
    }
}

function kjpptReleaseAssertCsrf(string $provided): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $expected = $_SESSION['_migration_web_csrf'] ?? '';
    if (!is_string($expected) || $expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        throw new RuntimeException('Token keamanan tidak valid atau sudah kedaluwarsa. Muat ulang halaman.');
    }
}

function kjpptReleaseAssertAdmin(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $admin = $_SESSION['admin'] ?? null;
    $level = is_object($admin) ? ($admin->level ?? null) : (is_array($admin) ? ($admin['level'] ?? null) : null);
    if (!is_string($level) || strtolower(trim($level)) !== 'admin') {
        throw new RuntimeException('Akses updater release hanya tersedia untuk Admin.');
    }
}

function kjpptReleaseAssertActionToken(string $secret, string $timestamp, string $provided): void
{
    if (!ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 600) {
        throw new RuntimeException('Token upload release sudah kedaluwarsa. Muat ulang halaman.');
    }
    $expected = hash_hmac('sha256', 'release-upload|' . $timestamp, $secret);
    if ($provided === '' || !hash_equals($expected, $provided)) {
        throw new RuntimeException('Token upload release tidak valid.');
    }
}

function kjpptReleasePrivateRoot(string $root, array $env): string
{
    $configured = trim((string) ($env['MIGRATION_WEB_RELEASE_DIR'] ?? ''));
    $environment = strtolower(trim((string) ($env['ENV'] ?? $env['APP_ENV'] ?? 'production')));
    if ($configured === '') {
        if (!in_array($environment, ['development', 'local', 'testing'], true)) {
            throw new RuntimeException('Folder release privat belum dikonfigurasi di luar web root.');
        }
        $configured = dirname($root) . DIRECTORY_SEPARATOR . 'migration-releases';
    } elseif (!str_starts_with($configured, '/') && !str_starts_with($configured, '\\') && preg_match('/^[A-Za-z]:/', $configured) !== 1) {
        $configured = dirname($root) . DIRECTORY_SEPARATOR . $configured;
    }

    $configured = rtrim($configured, "\\/");
    if ($configured === '' || kjpptReleaseIsWithin($configured, $root)) {
        throw new RuntimeException('Folder release harus berada di luar web root aplikasi.');
    }
    if (!is_dir($configured) && !mkdir($configured, 0750, true) && !is_dir($configured)) {
        throw new RuntimeException('Folder release privat tidak dapat dibuat.');
    }
    if (!is_writable($configured)) {
        throw new RuntimeException('Folder release privat tidak dapat ditulis oleh PHP.');
    }
    return $configured;
}

function kjpptReleaseOpenLock(string $path): mixed
{
    $lock = fopen($path, 'c');
    if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        throw new RuntimeException('Updater sedang digunakan oleh proses lain. Coba lagi setelah proses selesai.');
    }
    return $lock;
}

function kjpptReleaseApply(string $root, string $privateRoot, array $env, mixed $upload): array
{
    if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File ZIP release belum dipilih atau upload gagal.');
    }
    $maxZip = kjpptReleaseLimit($env, 'MIGRATION_WEB_RELEASE_MAX_ZIP_BYTES', 100 * 1024 * 1024);
    $size = (int) ($upload['size'] ?? 0);
    $tmpUpload = (string) ($upload['tmp_name'] ?? '');
    if ($size <= 0 || $size > $maxZip || !is_uploaded_file($tmpUpload)) {
        throw new RuntimeException('Ukuran ZIP release tidak valid atau melebihi batas server.');
    }

    $zip = new ZipArchive();
    if ($zip->open($tmpUpload) !== true) {
        throw new RuntimeException('ZIP release tidak dapat dibuka.');
    }
    $staging = null;
    $backupRoot = null;
    $inventory = [];
    $releaseId = '';
    $statusPath = null;
    $zipClosed = false;
    try {
        $packageFiles = kjpptReleaseInspectArchive($zip, $env);
        $manifestRaw = $zip->getFromName(KjpptReleaseUpdaterPolicy::MANIFEST_NAME);
        if (!is_string($manifestRaw)) {
            throw new RuntimeException('ZIP wajib memiliki release-manifest.json.');
        }
        $manifest = json_decode($manifestRaw, true, 512, JSON_THROW_ON_ERROR);
        $manifest = KjpptReleaseUpdaterPolicy::validateManifest($manifest, $packageFiles);
        $releaseId = $manifest['release_id'];
        $suffix = $releaseId . '-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(4));
        $staging = $privateRoot . DIRECTORY_SEPARATOR . 'staging' . DIRECTORY_SEPARATOR . $suffix;
        $backupRoot = $privateRoot . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . $suffix;
        kjpptReleaseEnsureDirectory($staging);
        kjpptReleaseEnsureDirectory($backupRoot . DIRECTORY_SEPARATOR . 'files');
        $statusPath = $backupRoot . DIRECTORY_SEPARATOR . 'release.json';
        kjpptReleaseWriteJson($statusPath, ['release_id' => $releaseId, 'status' => 'staged', 'started_at' => gmdate(DATE_ATOM)]);

        foreach ($manifest['files'] as $path => $checksum) {
            $target = kjpptReleaseJoin($staging, $path);
            kjpptReleaseEnsureDirectory(dirname($target));
            kjpptReleaseCopyZipEntry($zip, $path, $target);
            if (!hash_equals($checksum, hash_file('sha256', $target) ?: '')) {
                throw new RuntimeException('Checksum file release tidak sesuai: ' . $path);
            }
        }
        $zip->close();
        $zipClosed = true;

        $affectedPaths = array_values(array_unique(array_merge(array_keys($manifest['files']), $manifest['delete'])));
        foreach ($affectedPaths as $path) {
            $target = kjpptReleaseJoin($root, $path);
            if (is_dir($target)) {
                throw new RuntimeException('Target release adalah direktori, bukan file: ' . $path);
            }
            $existed = is_file($target);
            $backupPath = kjpptReleaseJoin($backupRoot . DIRECTORY_SEPARATOR . 'files', $path);
            if ($existed) {
                kjpptReleaseEnsureDirectory(dirname($backupPath));
                if (!copy($target, $backupPath)) {
                    throw new RuntimeException('Backup file aplikasi gagal dibuat.');
                }
            }
            $inventory[] = ['path' => $path, 'existed' => $existed, 'backup' => $existed ? $backupPath : null, 'mode' => $existed ? (fileperms($target) & 0777) : 0644];
        }
        kjpptReleaseWriteJson($statusPath, ['release_id' => $releaseId, 'status' => 'applying', 'started_at' => gmdate(DATE_ATOM), 'files' => count($manifest['files']), 'delete' => count($manifest['delete'])]);

        foreach ($manifest['files'] as $path => $checksum) {
            $source = kjpptReleaseJoin($staging, $path);
            $target = kjpptReleaseJoin($root, $path);
            kjpptReleaseReplaceFile($source, $target, (int) ($inventory[array_search($path, array_column($inventory, 'path'), true)]['mode'] ?? 0644));
            if (!hash_equals($checksum, hash_file('sha256', $target) ?: '')) {
                throw new RuntimeException('Verifikasi file setelah penerapan gagal: ' . $path);
            }
        }
        foreach ($manifest['delete'] as $path) {
            $target = kjpptReleaseJoin($root, $path);
            if (is_file($target) && !unlink($target)) {
                throw new RuntimeException('File lama tidak dapat dihapus: ' . $path);
            }
        }

        $runtimeCacheReset = kjpptReleaseResetRuntimeCache();
        $result = ['release_id' => $releaseId, 'status' => 'committed', 'message' => 'ZIP release berhasil divalidasi dan diterapkan. Migration database tidak dijalankan otomatis.', 'files' => count($manifest['files']), 'deleted' => count($manifest['delete']), 'runtime_cache_reset' => $runtimeCacheReset, 'finished_at' => gmdate(DATE_ATOM)];
        kjpptReleaseWriteJson($statusPath, $result);
        kjpptReleaseWriteJson($privateRoot . DIRECTORY_SEPARATOR . 'latest.json', $result);
        kjpptReleaseAppendJournal($privateRoot, $result);
        kjpptReleaseRemoveTree((string) $staging, $privateRoot);
        return $result;
    } catch (Throwable $exception) {
        if (is_array($inventory) && $inventory !== []) {
            kjpptReleaseRestoreInventory($root, $inventory);
        }
        if ($statusPath !== null) {
            kjpptReleaseWriteJson($statusPath, ['release_id' => $releaseId, 'status' => 'failed_rolled_back', 'finished_at' => gmdate(DATE_ATOM)]);
        }
        if ($staging !== null) {
            kjpptReleaseRemoveTree($staging, $privateRoot);
        }
        throw $exception;
    } finally {
        if (!$zipClosed) {
            $zip->close();
        }
    }
}

/**
 * Replaced PHP files can remain in a production OPcache with timestamp checks
 * disabled. Reset it after the atomic release swap so the next request loads
 * the new migration/controller source without requiring SSH or a PHP-FPM restart.
 */
function kjpptReleaseResetRuntimeCache(): bool
{
    clearstatcache(true);
    if (!function_exists('opcache_reset')) {
        return false;
    }

    return @opcache_reset();
}

/** @return list<string> */
function kjpptReleaseInspectArchive(ZipArchive $zip, array $env): array
{
    $maxEntries = kjpptReleaseLimit($env, 'MIGRATION_WEB_RELEASE_MAX_ENTRIES', 10000);
    $maxUncompressed = kjpptReleaseLimit($env, 'MIGRATION_WEB_RELEASE_MAX_UNCOMPRESSED_BYTES', 500 * 1024 * 1024);
    if ($zip->numFiles <= 1 || $zip->numFiles > $maxEntries) {
        throw new RuntimeException('Jumlah entry ZIP release tidak valid.');
    }
    $files = [];
    $uncompressed = 0;
    for ($index = 0; $index < $zip->numFiles; $index++) {
        $name = $zip->getNameIndex($index);
        if (!is_string($name)) {
            throw new RuntimeException('Entry ZIP release tidak dapat dibaca.');
        }
        $name = KjpptReleaseUpdaterPolicy::normalizePath($name);
        KjpptReleaseUpdaterPolicy::assertSafeArchivePath($name);
        if (str_ends_with($name, '/')) {
            continue;
        }
        if ($name === KjpptReleaseUpdaterPolicy::MANIFEST_NAME) {
            continue;
        }
        $opsys = 0;
        $attributes = 0;
        if (method_exists($zip, 'getExternalAttributesIndex') && $zip->getExternalAttributesIndex($index, $opsys, $attributes)) {
            $fileType = (($attributes >> 16) & 0xF000);
            if ($fileType === 0xA000) {
                throw new RuntimeException('ZIP release tidak boleh berisi symbolic link.');
            }
        }
        $stat = $zip->statIndex($index);
        $uncompressed += (int) ($stat['size'] ?? 0);
        if ($uncompressed > $maxUncompressed) {
            throw new RuntimeException('Ukuran hasil ekstraksi ZIP release melebihi batas server.');
        }
        if (in_array($name, $files, true)) {
            throw new RuntimeException('ZIP memiliki entry duplikat.');
        }
        $files[] = $name;
    }
    if ($zip->getFromName(KjpptReleaseUpdaterPolicy::MANIFEST_NAME) === false) {
        throw new RuntimeException('release-manifest.json tidak ditemukan di root ZIP.');
    }
    sort($files, SORT_STRING);
    return $files;
}

function kjpptReleaseCopyZipEntry(ZipArchive $zip, string $path, string $target): void
{
    $stream = $zip->getStream($path);
    if ($stream === false) {
        throw new RuntimeException('Entry ZIP tidak dapat diekstrak: ' . $path);
    }
    $output = fopen($target, 'wb');
    if ($output === false) {
        fclose($stream);
        throw new RuntimeException('File staging tidak dapat dibuat.');
    }
    $copied = stream_copy_to_stream($stream, $output);
    fclose($stream);
    fclose($output);
    if ($copied === false) {
        throw new RuntimeException('Ekstraksi file release gagal.');
    }
}

function kjpptReleaseReplaceFile(string $source, string $target, int $mode): void
{
    kjpptReleaseEnsureDirectory(dirname($target));
    $temporary = $target . '.kjppt-release-' . bin2hex(random_bytes(4)) . '.part';
    if (!copy($source, $temporary)) {
        throw new RuntimeException('Penyalinan file release gagal.');
    }
    @chmod($temporary, $mode > 0 ? $mode : 0644);
    if (is_file($target) && !unlink($target)) {
        @unlink($temporary);
        throw new RuntimeException('File lama tidak dapat diganti.');
    }
    if (!rename($temporary, $target)) {
        @unlink($temporary);
        throw new RuntimeException('File release tidak dapat dipasang.');
    }
}

function kjpptReleaseRestoreInventory(string $root, array $inventory): void
{
    foreach (array_reverse($inventory) as $item) {
        $target = kjpptReleaseJoin($root, (string) $item['path']);
        if (($item['existed'] ?? false) === true && is_string($item['backup'] ?? null) && is_file($item['backup'])) {
            kjpptReleaseEnsureDirectory(dirname($target));
            @copy($item['backup'], $target);
            @chmod($target, (int) ($item['mode'] ?? 0644));
            continue;
        }
        if (is_file($target)) {
            @unlink($target);
        }
    }
}

function kjpptReleaseEnsureDirectory(string $path): void
{
    if (is_dir($path)) {
        return;
    }
    if (!mkdir($path, 0750, true) && !is_dir($path)) {
        throw new RuntimeException('Direktori updater tidak dapat dibuat.');
    }
}

function kjpptReleaseJoin(string $base, string $relative): string
{
    $relative = KjpptReleaseUpdaterPolicy::normalizePath($relative);
    KjpptReleaseUpdaterPolicy::assertSafeArchivePath($relative);
    $base = rtrim($base, "\\/");
    $target = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (kjpptReleaseIsWithin($target, $base) === false) {
        throw new RuntimeException('Path updater keluar dari direktori yang diizinkan.');
    }
    return $target;
}

function kjpptReleaseIsWithin(string $path, string $parent): bool
{
    $normalize = static fn (string $value): string => strtolower(rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $value), DIRECTORY_SEPARATOR));
    $path = $normalize($path);
    $parent = $normalize($parent);
    return $path === $parent || str_starts_with($path, $parent . DIRECTORY_SEPARATOR);
}

function kjpptReleaseWriteJson(string $path, array $data): void
{
    kjpptReleaseEnsureDirectory(dirname($path));
    $temporary = $path . '.part';
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (file_put_contents($temporary, $json . PHP_EOL, LOCK_EX) === false || !rename($temporary, $path)) {
        @unlink($temporary);
        throw new RuntimeException('Status updater tidak dapat disimpan.');
    }
}

function kjpptReleaseAppendJournal(string $privateRoot, array $data): void
{
    $entry = ['release_id' => $data['release_id'] ?? null, 'status' => $data['status'] ?? null, 'files' => $data['files'] ?? 0, 'deleted' => $data['deleted'] ?? 0, 'finished_at' => $data['finished_at'] ?? gmdate(DATE_ATOM)];
    file_put_contents($privateRoot . DIRECTORY_SEPARATOR . 'release-operations.jsonl', json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function kjpptReleaseRemoveTree(string $path, string $privateRoot): void
{
    if (!kjpptReleaseIsWithin($path, $privateRoot) || !is_dir($path)) {
        return;
    }
    foreach (scandir($path) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $child = $path . DIRECTORY_SEPARATOR . $entry;
        if (is_dir($child) && !is_link($child)) {
            kjpptReleaseRemoveTree($child, $privateRoot);
        } else {
            @unlink($child);
        }
    }
    @rmdir($path);
}

function kjpptReleaseLimit(array $env, string $key, int $default): int
{
    $value = filter_var($env[$key] ?? null, FILTER_VALIDATE_INT);
    return is_int($value) && $value > 0 ? $value : $default;
}

function kjpptReleaseRenderForm(string $root, array $env, bool $enabled, string $secret): void
{
    $csrf = kjpptReleaseSessionToken();
    $timestamp = (string) time();
    $token = $enabled && strlen($secret) >= 32 ? hash_hmac('sha256', 'release-upload|' . $timestamp, $secret) : '';
    $status = [];
    if ($enabled) {
        try {
            $status = kjpptReleaseReadStatus(kjpptReleasePrivateRoot($root, $env));
        } catch (Throwable) {
            $status = [];
        }
    }
    kjpptReleaseHeaders(200);
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Release Updater KJPPT</title><style>body{font-family:Arial,sans-serif;background:#f5f7f6;color:#1f2933;margin:0;padding:32px}.box{max-width:760px;margin:auto;background:#fff;border:1px solid #d9e2e1;border-radius:12px;padding:24px;box-shadow:0 4px 14px #13505818}h1{color:#135058}label{display:block;font-weight:700;margin-top:16px}input{width:100%;box-sizing:border-box;padding:10px;border:1px solid #b8c8c6;border-radius:6px}button{margin-top:20px;background:#135058;color:#fff;border:0;border-radius:6px;padding:11px 16px;font-weight:700}code{background:#eef4f3;padding:2px 4px;border-radius:3px}.alert{padding:12px;border-radius:6px;background:#fff4d6;margin:16px 0}.status{background:#eef8f4;padding:12px;border-radius:6px;margin-top:16px}</style></head><body><main class="box"><h1>Release Updater KJPPT</h1>';
    if (!$enabled || strlen($secret) < 32) {
        echo '<div class="alert">Updater release tidak aktif. Aktifkan sementara melalui konfigurasi environment production.</div>';
    } else {
        echo '<p>Upload ZIP release yang memiliki <code>release-manifest.json</code>. Updater ini sengaja berada di jalur stabil dan tidak boleh ikut ditimpa oleh ZIP.</p><div class="alert"><strong>Penting:</strong> file migration tidak dijalankan otomatis. Setelah kode berhasil diterapkan, buka Migration Web untuk backup dan migrasi database.</div><form method="post" enctype="multipart/form-data"><input type="hidden" name="_migration_csrf" value="' . kjpptReleaseEscape($csrf) . '"><input type="hidden" name="_release_timestamp" value="' . kjpptReleaseEscape($timestamp) . '"><input type="hidden" name="_release_token" value="' . kjpptReleaseEscape($token) . '"><label for="release_zip">ZIP release</label><input id="release_zip" name="release_zip" type="file" accept=".zip,application/zip" required><label for="migration_secret">Migration secret</label><input id="migration_secret" name="migration_secret" type="password" minlength="32" autocomplete="current-password" required><button type="submit">Validasi dan Terapkan ZIP</button></form>';
    }
    if ($status !== []) {
        echo '<div class="status"><strong>Release terakhir:</strong> ' . kjpptReleaseEscape((string) ($status['release_id'] ?? '-')) . ' — ' . kjpptReleaseEscape((string) ($status['status'] ?? '-')) . '<br>' . kjpptReleaseEscape((string) ($status['finished_at'] ?? '-')) . '</div>';
    }
    echo '</main></body></html>';
}

function kjpptReleaseRenderResult(int $status, bool $success, string $message, array $data): void
{
    kjpptReleaseHeaders($status);
    $class = $success ? 'status' : 'alert';
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Hasil Release Updater</title><style>body{font-family:Arial,sans-serif;background:#f5f7f6;color:#1f2933;margin:0;padding:32px}.box{max-width:760px;margin:auto;background:#fff;border:1px solid #d9e2e1;border-radius:12px;padding:24px}.status{padding:14px;border-radius:6px;background:#eef8f4}.alert{padding:14px;border-radius:6px;background:#fff0f0;color:#8a1f1f}a{color:#135058;font-weight:700}</style></head><body><main class="box"><h1>Release Updater KJPPT</h1><div class="' . $class . '">' . kjpptReleaseEscape($message) . '</div>';
    if ($data !== []) {
        echo '<p>Release: <code>' . kjpptReleaseEscape((string) ($data['release_id'] ?? '-')) . '</code><br>File diterapkan: ' . (int) ($data['files'] ?? 0) . '<br>File dihapus: ' . (int) ($data['deleted'] ?? 0) . '</p>';
    }
    echo '<p><a href="../Migration-Web">Kembali ke Migration Web</a></p></main></body></html>';
}

function kjpptReleaseSessionToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!isset($_SESSION['_migration_web_csrf']) || !is_string($_SESSION['_migration_web_csrf'])) {
        $_SESSION['_migration_web_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_migration_web_csrf'];
}

function kjpptReleaseReadStatus(string $privateRoot): array
{
    $path = $privateRoot . DIRECTORY_SEPARATOR . 'latest.json';
    if (!is_readable($path)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function kjpptReleaseHeaders(int $status): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
}

function kjpptReleaseEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function kjpptReleaseHttpStatus(Throwable $exception): int
{
    $message = strtolower($exception->getMessage());
    if (str_contains($message, 'secret') || str_contains($message, 'token')) {
        return 403;
    }
    if (str_contains($message, 'ukuran') || str_contains($message, 'entry') || str_contains($message, 'zip') || str_contains($message, 'manifest') || str_contains($message, 'path') || str_contains($message, 'checksum')) {
        return 422;
    }
    if (str_contains($message, 'digunakan')) {
        return 409;
    }
    if (str_contains($message, 'tidak tersedia') || str_contains($message, 'belum dikonfigurasi')) {
        return 503;
    }
    return 500;
}

function kjpptReleaseUserMessage(Throwable $exception): string
{
    $message = $exception->getMessage();
    $safeMessages = [
        'Token keamanan tidak valid atau sudah kedaluwarsa. Muat ulang halaman.',
        'Token upload release sudah kedaluwarsa. Muat ulang halaman.',
        'Token upload release tidak valid.',
        'Secret deployment tidak sesuai.',
        'Akses updater release hanya tersedia untuk Admin.',
        'Updater release belum diaktifkan atau secret belum memenuhi syarat.',
        'Ekstensi ZIP PHP tidak tersedia pada server.',
        'Folder release privat belum dikonfigurasi di luar web root.',
        'Folder release privat tidak dapat dibuat.',
        'Folder release privat tidak dapat ditulis oleh PHP.',
        'Updater sedang digunakan oleh proses lain. Coba lagi setelah proses selesai.',
        'File ZIP release belum dipilih atau upload gagal.',
        'Ukuran ZIP release tidak valid atau melebihi batas server.',
    ];
    if (in_array($message, $safeMessages, true)) {
        return $message;
    }
    return 'Release tidak diterapkan. File aplikasi dikembalikan ke kondisi sebelum proses. Periksa log server atau manifest release.';
}
