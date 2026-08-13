<?php

declare(strict_types=1);

/**
 * Standalone policy for the stable release updater.
 *
 * This file intentionally lives next to the updater and is excluded from
 * release packages. It must not depend on the application or Composer so the
 * update process can finish while application files are being replaced.
 */
final class KjpptReleaseUpdaterPolicy
{
    public const MANIFEST_NAME = 'release-manifest.json';

    /** @var list<string> */
    private const EXACT_ROOT_FILES = [
        '.htaccess',
        'Link.php',
        'index.php',
        'phinx.php',
        'composer.json',
        'composer.lock',
    ];

    /** @var list<string> */
    private const ALLOWED_ROOTS = [
        'app/',
        'assets/',
        'db/migrations/',
        'views/',
        'vendor/',
    ];

    /** @param mixed $manifest */
    public static function validateManifest(mixed $manifest, array $packageFiles): array
    {
        if (!is_array($manifest)) {
            throw new InvalidArgumentException('Manifest release tidak valid.');
        }

        $schema = filter_var($manifest['schema'] ?? null, FILTER_VALIDATE_INT);
        if ($schema !== 1) {
            throw new InvalidArgumentException('Versi manifest release tidak didukung.');
        }

        $releaseId = (string) ($manifest['release_id'] ?? '');
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,79}$/', $releaseId)) {
            throw new InvalidArgumentException('release_id manifest tidak valid.');
        }

        $files = self::normalizeFiles($manifest['files'] ?? null);
        $deletions = self::normalizePaths($manifest['delete'] ?? []);
        $packageFiles = array_values(array_unique(array_map([self::class, 'normalizePath'], $packageFiles)));
        sort($packageFiles, SORT_STRING);

        if (in_array(self::MANIFEST_NAME, $packageFiles, true)) {
            throw new InvalidArgumentException('Manifest tidak boleh diperlakukan sebagai file aplikasi.');
        }

        $declaredFiles = array_keys($files);
        sort($declaredFiles, SORT_STRING);
        if ($declaredFiles !== $packageFiles) {
            throw new InvalidArgumentException('Daftar file pada manifest tidak sama dengan isi ZIP.');
        }

        foreach ($declaredFiles as $path) {
            self::assertDeployablePath($path);
        }
        foreach ($deletions as $path) {
            self::assertDeployablePath($path);
        }

        return [
            'schema' => 1,
            'release_id' => $releaseId,
            'files' => $files,
            'delete' => $deletions,
            'notes' => is_string($manifest['notes'] ?? null) ? trim($manifest['notes']) : '',
        ];
    }

    public static function normalizePath(string $path): string
    {
        return str_replace('\\', '/', trim($path));
    }

    public static function assertSafeArchivePath(string $path): void
    {
        $path = self::normalizePath($path);
        if ($path === '' || str_contains($path, "\0") || str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path)) {
            throw new InvalidArgumentException('ZIP memiliki path yang tidak aman.');
        }
        if (preg_match('#(^|/)\.{1,2}(/|$)#', $path)) {
            throw new InvalidArgumentException('ZIP memiliki path traversal.');
        }
    }

    public static function assertDeployablePath(string $path): void
    {
        $path = self::normalizePath($path);
        self::assertSafeArchivePath($path);

        if ($path === self::MANIFEST_NAME || str_ends_with($path, '/')) {
            throw new InvalidArgumentException('Path release tidak boleh berupa manifest atau direktori.');
        }

        $blockedRoots = [
            '.env', '.git/', '.agents/', '.codex/', 'graphify-out/', 'tests/',
            'test-results/', 'playwright-report/', 'ref/', 'Rencana/', 'cache/',
            'upload/', 'migration-backups/', 'deployment/', '.deployment/',
            'node_modules/', 'AkunDemo.md',
        ];
        foreach ($blockedRoots as $blocked) {
            if ($path === $blocked || str_starts_with($path, $blocked)) {
                throw new InvalidArgumentException('Path release dilindungi dan tidak boleh ditimpa: ' . $path);
            }
        }

        foreach (self::EXACT_ROOT_FILES as $rootFile) {
            if ($path === $rootFile) {
                return;
            }
        }
        foreach (self::ALLOWED_ROOTS as $root) {
            if (str_starts_with($path, $root)) {
                return;
            }
        }

        throw new InvalidArgumentException('Path release berada di luar manifest upload yang diizinkan: ' . $path);
    }

    /** @return array<string, string> */
    private static function normalizeFiles(mixed $files): array
    {
        if (!is_array($files) || $files === []) {
            throw new InvalidArgumentException('Manifest harus memiliki daftar files.');
        }

        $normalized = [];
        foreach ($files as $entry) {
            if (!is_array($entry)) {
                throw new InvalidArgumentException('Format files manifest tidak valid.');
            }
            $path = self::normalizePath((string) ($entry['path'] ?? ''));
            $checksum = strtolower((string) ($entry['sha256'] ?? ''));
            if ($path === '' || !preg_match('/^[a-f0-9]{64}$/', $checksum)) {
                throw new InvalidArgumentException('Setiap file release wajib memiliki SHA-256 valid.');
            }
            if (isset($normalized[$path])) {
                throw new InvalidArgumentException('File release terdaftar lebih dari satu kali.');
            }
            $normalized[$path] = $checksum;
        }

        ksort($normalized, SORT_STRING);
        return $normalized;
    }

    /** @return list<string> */
    private static function normalizePaths(mixed $paths): array
    {
        if (!is_array($paths)) {
            throw new InvalidArgumentException('Format delete manifest tidak valid.');
        }
        $normalized = [];
        foreach ($paths as $path) {
            $path = self::normalizePath((string) $path);
            if ($path === '' || in_array($path, $normalized, true)) {
                continue;
            }
            $normalized[] = $path;
        }
        sort($normalized, SORT_STRING);
        return $normalized;
    }
}
