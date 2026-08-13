<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Script ini hanya boleh dijalankan melalui CLI PHP.\n");
    exit(1);
}

if (!class_exists('ZipArchive')) {
    fwrite(STDERR, "Ekstensi PHP ZipArchive belum aktif.\n");
    exit(1);
}

$root = dirname(__DIR__);
$parent = dirname($root);
$options = getopt('', ['release-id:', 'output::']);
$releaseId = (string) ($options['release-id'] ?? date('Ymd-His'));
$releaseId = preg_replace('/[^A-Za-z0-9._-]/', '-', $releaseId) ?? '';
$output = (string) ($options['output'] ?? '');

if ($releaseId === '' || preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,79}$/', $releaseId) !== 1) {
    fwrite(STDERR, "Release ID tidak valid.\n");
    exit(1);
}

if ($output === '') {
    $output = $parent . DIRECTORY_SEPARATOR . 'kjppt-release-' . $releaseId . '.zip';
} elseif (!str_starts_with($output, DIRECTORY_SEPARATOR) && preg_match('/^[A-Za-z]:[\\\\\/]/', $output) !== 1) {
    $output = getcwd() . DIRECTORY_SEPARATOR . $output;
}
$output = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $output);
$outputParent = dirname($output);
if (!is_dir($outputParent) && !mkdir($outputParent, 0750, true) && !is_dir($outputParent)) {
    throw new RuntimeException('Folder output ZIP tidak dapat dibuat.');
}
if (isWithin($output, $root)) {
    throw new RuntimeException('Output ZIP harus berada di luar direktori project.');
}

$sources = [
    'directories' => ['app', 'assets', 'db/migrations', 'views', 'vendor'],
    'files' => ['.htaccess', 'Link.php', 'index.php', 'phinx.php', 'composer.json', 'composer.lock'],
];
$files = [];
foreach ($sources['directories'] as $directory) {
    $source = joinPath($root, $directory);
    if (!is_dir($source)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_FILEINFO),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($iterator as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile() || $file->isLink()) {
            continue;
        }
        $relative = normalizePath(substr($file->getPathname(), strlen($root) + 1));
        $files[$relative] = [
            'source' => $file->getPathname(),
            'sha256' => hash_file('sha256', $file->getPathname()),
        ];
    }
}
foreach ($sources['files'] as $relative) {
    $source = joinPath($root, $relative);
    if (!is_file($source) || is_link($source)) {
        continue;
    }
    $relative = normalizePath($relative);
    $files[$relative] = [
        'source' => $source,
        'sha256' => hash_file('sha256', $source),
    ];
}
ksort($files, SORT_STRING);
if ($files === []) {
    throw new RuntimeException('Tidak ada file release yang dapat dikemas.');
}

$manifestFiles = [];
foreach ($files as $path => $file) {
    $manifestFiles[] = ['path' => $path, 'sha256' => $file['sha256']];
}
$manifest = [
    'schema' => 1,
    'release_id' => $releaseId,
    'built_at' => gmdate(DATE_ATOM),
    'files' => $manifestFiles,
    'delete' => [],
    'notes' => 'KJPPT production release package',
];

if (is_file($output) && !unlink($output)) {
    throw new RuntimeException('ZIP output lama tidak dapat diganti.');
}
$zip = new ZipArchive();
if ($zip->open($output, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    throw new RuntimeException('ZIP output tidak dapat dibuat.');
}
try {
    foreach ($files as $path => $file) {
        if (!$zip->addFile($file['source'], $path)) {
            throw new RuntimeException('File tidak dapat ditambahkan ke ZIP: ' . $path);
        }
    }
    if (!$zip->addFromString('release-manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR))) {
        throw new RuntimeException('Manifest release tidak dapat ditambahkan ke ZIP.');
    }
    if (!$zip->close()) {
        throw new RuntimeException('ZIP output tidak dapat ditutup dengan benar.');
    }
} catch (Throwable $exception) {
    $zip->close();
    @unlink($output);
    throw $exception;
}

$size = filesize($output);
$checksum = hash_file('sha256', $output);
printf("Release ZIP: %s\nSHA-256: %s\nFiles: %d\nSize: %d bytes\n", $output, $checksum, count($files), $size ?: 0);

function normalizePath(string $path): string
{
    return str_replace('\\', '/', ltrim($path, '/\\'));
}

function joinPath(string $base, string $relative): string
{
    return rtrim($base, '/\\') . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, normalizePath($relative));
}

function isWithin(string $path, string $parent): bool
{
    $normalize = static fn (string $value): string => strtolower(rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $value), DIRECTORY_SEPARATOR));
    $path = $normalize($path);
    $parent = $normalize($parent);

    return $path === $parent || str_starts_with($path, $parent . DIRECTORY_SEPARATOR);
}
