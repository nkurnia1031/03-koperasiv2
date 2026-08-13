<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || !class_exists('ZipArchive')) {
    fwrite(STDERR, "Script membutuhkan CLI PHP dan ekstensi ZipArchive.\n");
    exit(1);
}

$zipPath = $argv[1] ?? '';
if ($zipPath === '' || !is_file($zipPath)) {
    fwrite(STDERR, "Gunakan: php scripts/verify-release-zip.php <release.zip>\n");
    exit(1);
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'deployment' . DIRECTORY_SEPARATOR . 'ReleaseUpdaterPolicy.php';
$zip = new ZipArchive();
if ($zip->open($zipPath) !== true) {
    throw new RuntimeException('ZIP tidak dapat dibuka.');
}

try {
    $packageFiles = [];
    for ($index = 0; $index < $zip->numFiles; $index++) {
        $name = KjpptReleaseUpdaterPolicy::normalizePath((string) $zip->getNameIndex($index));
        KjpptReleaseUpdaterPolicy::assertSafeArchivePath($name);
        if ($name !== KjpptReleaseUpdaterPolicy::MANIFEST_NAME && !str_ends_with($name, '/')) {
            $packageFiles[] = $name;
        }
    }
    $manifest = json_decode((string) $zip->getFromName(KjpptReleaseUpdaterPolicy::MANIFEST_NAME), true, 512, JSON_THROW_ON_ERROR);
    $normalized = KjpptReleaseUpdaterPolicy::validateManifest($manifest, $packageFiles);
    foreach ($normalized['files'] as $path => $checksum) {
        $stream = $zip->getStream($path);
        if ($stream === false) {
            throw new RuntimeException('File manifest tidak ditemukan di ZIP: ' . $path);
        }
        $context = hash_init('sha256');
        hash_update_stream($context, $stream);
        fclose($stream);
        $actual = hash_final($context);
        if (!hash_equals($checksum, $actual)) {
            throw new RuntimeException('Checksum tidak sesuai: ' . $path);
        }
    }
    printf("Release valid: %s\nFiles tervalidasi: %d\n", (string) $normalized['release_id'], count($normalized['files']));
} finally {
    $zip->close();
}
