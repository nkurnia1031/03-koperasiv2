<?php

declare(strict_types=1);

const PAYROLL_CI_LETTERHEAD_FILES = ['koperasi.png', 'logo.png', 'logo2.png'];

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $operation = $argv[1] ?? '';
    try {
        if (!in_array($operation, ['create', 'cleanup'], true)) {
            throw new RuntimeException('Invalid fixture operation.');
        }

        $context = payrollCiLetterheadContext();
        if ($operation === 'create') {
            createPayrollCiLetterheadAssets($context);
            fwrite(STDOUT, "Synthetic letterhead assets prepared.\n");
        } else {
            cleanupPayrollCiLetterheadAssets($context);
            fwrite(STDOUT, "Synthetic letterhead assets cleaned up.\n");
        }
    } catch (Throwable) {
        fwrite(STDERR, "Synthetic letterhead fixture operation stopped safely.\n");
        exit(1);
    }
}

/** @return array{root:string,upload:string,marker:string} */
function payrollCiLetterheadContext(): array
{
    if (getenv('GITHUB_ACTIONS') !== 'true' || getenv('PAYROLL_UAT_CI') !== '1') {
        throw new RuntimeException('Fixture operation is restricted to the payroll GitHub Actions job.');
    }

    $root = realpath(dirname(__DIR__, 3));
    $runnerTemp = realpath((string) getenv('RUNNER_TEMP'));
    $runId = (string) getenv('GITHUB_RUN_ID');
    $attempt = (string) getenv('GITHUB_RUN_ATTEMPT');
    if (!is_string($root)
        || !is_string($runnerTemp)
        || !preg_match('/^\d+$/', $runId)
        || !preg_match('/^\d+$/', $attempt)) {
        throw new RuntimeException('Fixture locations cannot be verified.');
    }

    $rootPrefix = strtolower(rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
    if (str_starts_with(strtolower(rtrim($runnerTemp, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR), $rootPrefix)) {
        throw new RuntimeException('Fixture marker must remain outside the repository.');
    }

    return [
        'root' => $root,
        'upload' => $root . DIRECTORY_SEPARATOR . 'upload',
        'marker' => $runnerTemp . DIRECTORY_SEPARATOR . 'payroll-ci-letterhead-' . $runId . '-' . $attempt . '.json',
    ];
}

/** @param array{root:string,upload:string,marker:string} $context */
function createPayrollCiLetterheadAssets(array $context): void
{
    $marker = $context['marker'];
    if (file_exists($marker) || is_link($marker) || file_exists($marker . '.tmp') || is_link($marker . '.tmp')) {
        throw new RuntimeException('Fixture marker already exists.');
    }

    $upload = $context['upload'];
    if (is_link($upload) || (file_exists($upload) && !is_dir($upload))) {
        throw new RuntimeException('Fixture asset directory is not a safe directory.');
    }
    $directoryCreated = false;
    if (!is_dir($upload)) {
        if (!@mkdir($upload, 0700)) {
            throw new RuntimeException('Fixture asset directory could not be created.');
        }
        $directoryCreated = true;
    }
    if (realpath($upload) !== $context['root'] . DIRECTORY_SEPARATOR . 'upload') {
        throw new RuntimeException('Fixture asset directory is outside the expected location.');
    }

    $syntheticPalette = [
        'koperasi.png' => [19, 80, 88],
        'logo.png' => [25, 110, 120],
        'logo2.png' => [45, 143, 156],
    ];
    $pathsToCreate = [];
    foreach (PAYROLL_CI_LETTERHEAD_FILES as $filename) {
        $path = $upload . DIRECTORY_SEPARATOR . $filename;
        if (is_link($path)) {
            throw new RuntimeException('Fixture asset path is an unsafe symlink.');
        }
        if (file_exists($path)) {
            if (!is_file($path)) {
                throw new RuntimeException('Fixture asset path is not a regular file.');
            }
            continue;
        }
        $pathsToCreate[$filename] = $path;
    }

    $assets = [];
    $hashes = [];
    foreach ($pathsToCreate as $filename => $path) {
        [$r, $g, $b] = $syntheticPalette[$filename];
        $bytes = payrollCiSyntheticPng($r, $g, $b);
        $assets[$filename] = $bytes;
        $hashes[$filename] = hash('sha256', $bytes);
    }

    writePayrollCiLetterheadMarker($marker, [
        'directory_created' => $directoryCreated,
        'files' => $hashes,
    ]);

    foreach ($assets as $filename => $bytes) {
        writePayrollCiLetterheadFile($pathsToCreate[$filename], $bytes);
    }
}

/** @param array{root:string,upload:string,marker:string} $context */
function cleanupPayrollCiLetterheadAssets(array $context): void
{
    $marker = $context['marker'];
    if (!file_exists($marker) && !is_link($marker)) {
        return;
    }
    if (is_link($marker) || !is_file($marker)) {
        throw new RuntimeException('Fixture marker is not a regular file.');
    }

    $contents = @file_get_contents($marker);
    $manifest = is_string($contents) ? json_decode($contents, true) : null;
    if (!is_array($manifest)
        || !is_bool($manifest['directory_created'] ?? null)
        || !is_array($manifest['files'] ?? null)) {
        throw new RuntimeException('Fixture marker is invalid.');
    }
    foreach ($manifest['files'] as $filename => $hash) {
        if (!in_array($filename, PAYROLL_CI_LETTERHEAD_FILES, true)
            || !is_string($hash)
            || preg_match('/^[a-f0-9]{64}$/', $hash) !== 1) {
            throw new RuntimeException('Fixture marker is invalid.');
        }
    }

    $upload = $context['upload'];
    if (is_link($upload) || (file_exists($upload) && !is_dir($upload))) {
        throw new RuntimeException('Fixture asset directory changed unexpectedly.');
    }
    foreach ($manifest['files'] as $filename => $expectedHash) {
        $path = $upload . DIRECTORY_SEPARATOR . $filename;
        if (!file_exists($path) && !is_link($path)) {
            continue;
        }
        if (is_link($path) || !is_file($path)) {
            throw new RuntimeException('Fixture asset changed unexpectedly.');
        }
        $actualHash = @hash_file('sha256', $path);
        if (!is_string($actualHash) || !hash_equals($expectedHash, $actualHash)) {
            throw new RuntimeException('Fixture asset changed unexpectedly.');
        }
        if (!@unlink($path)) {
            throw new RuntimeException('Fixture asset could not be removed.');
        }
    }

    if ($manifest['directory_created'] && is_dir($upload)) {
        $entries = @scandir($upload);
        if (is_array($entries) && array_diff($entries, ['.', '..']) === []) {
            @rmdir($upload);
        }
    }
    if (!@unlink($marker)) {
        throw new RuntimeException('Fixture marker could not be removed.');
    }
}

function payrollCiSyntheticPng(int $red, int $green, int $blue): string
{
    if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
        throw new RuntimeException('GD is unavailable.');
    }
    $image = imagecreatetruecolor(2, 2);
    if ($image === false) {
        throw new RuntimeException('Synthetic image could not be created.');
    }

    $color = imagecolorallocate($image, $red, $green, $blue);
    imagefill($image, 0, 0, $color);
    ob_start();
    $written = imagepng($image);
    $bytes = ob_get_clean();
    imagedestroy($image);
    if (!$written || !is_string($bytes) || $bytes === '') {
        throw new RuntimeException('Synthetic image could not be encoded.');
    }

    return $bytes;
}

/** @param array{directory_created:bool,files:array<string,string>} $manifest */
function writePayrollCiLetterheadMarker(string $path, array $manifest): void
{
    $temporary = $path . '.tmp';
    $handle = @fopen($temporary, 'xb');
    if (!is_resource($handle)) {
        throw new RuntimeException('Fixture marker could not be created.');
    }

    try {
        $contents = json_encode($manifest, JSON_THROW_ON_ERROR);
        $written = fwrite($handle, $contents);
        if ($written !== strlen($contents) || !fflush($handle)) {
            throw new RuntimeException('Fixture marker could not be written.');
        }
    } finally {
        fclose($handle);
    }
    @chmod($temporary, 0600);
    if (!@rename($temporary, $path)) {
        @unlink($temporary);
        throw new RuntimeException('Fixture marker could not be finalized.');
    }
}

function writePayrollCiLetterheadFile(string $path, string $bytes): void
{
    $handle = @fopen($path, 'xb');
    if (!is_resource($handle)) {
        throw new RuntimeException('Fixture image could not be created.');
    }

    try {
        $written = fwrite($handle, $bytes);
        if ($written !== strlen($bytes) || !fflush($handle)) {
            throw new RuntimeException('Fixture image could not be written.');
        }
    } finally {
        fclose($handle);
    }
    @chmod($path, 0600);
}
