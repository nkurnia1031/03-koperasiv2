<?php

declare(strict_types=1);

/** @return array<string, scalar|null> */
function readPayrollUatFixtureFile(string $repositoryRoot): array
{
    $path = payrollUatFixtureFilePath($repositoryRoot);
    if (!is_file($path)) {
        throw new RuntimeException('Fixture UAT runner tidak tersedia.');
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Fixture UAT runner tidak dapat dibaca.');
    }

    $fixture = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($fixture)) {
        throw new RuntimeException('Fixture UAT runner tidak valid.');
    }

    return $fixture;
}

/** @param array<string, scalar|null> $values */
function mergePayrollUatFixtureFile(array $values, string $repositoryRoot): string
{
    $path = payrollUatFixtureFilePath($repositoryRoot);
    $fixture = is_file($path) ? readPayrollUatFixtureFile($repositoryRoot) : [];
    foreach ($values as $name => $value) {
        if (preg_match('/^[A-Za-z0-9_]+$/D', $name) !== 1 || is_array($value) || is_object($value)) {
            throw new RuntimeException('Fixture UAT runner memiliki field yang tidak valid.');
        }
    }

    $temporaryPath = $path . '.tmp';
    if (is_link($temporaryPath)) {
        throw new RuntimeException('Path sementara fixture UAT tidak valid.');
    }

    $contents = json_encode(array_merge($fixture, $values), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    $previousUmask = umask(0077);
    $handle = @fopen($temporaryPath, 'xb');
    umask($previousUmask);
    if ($handle === false) {
        throw new RuntimeException('Fixture UAT runner tidak dapat disimpan dengan aman.');
    }

    $writeSucceeded = false;
    try {
        if (!chmod($temporaryPath, 0600) || !flock($handle, LOCK_EX)) {
            throw new RuntimeException('Fixture UAT runner tidak dapat disimpan dengan aman.');
        }

        $written = 0;
        $length = strlen($contents);
        while ($written < $length) {
            $chunkLength = fwrite($handle, substr($contents, $written));
            if ($chunkLength === false || $chunkLength === 0) {
                throw new RuntimeException('Fixture UAT runner tidak dapat disimpan dengan aman.');
            }
            $written += $chunkLength;
        }
        $writeSucceeded = fflush($handle);
    } catch (Throwable $exception) {
        fclose($handle);
        @unlink($temporaryPath);
        throw new RuntimeException('Fixture UAT runner tidak dapat disimpan dengan aman.', 0, $exception);
    }
    fclose($handle);

    if (!$writeSucceeded || !rename($temporaryPath, $path) || !chmod($path, 0600)) {
        @unlink($temporaryPath);
        throw new RuntimeException('Fixture UAT runner tidak dapat disimpan dengan aman.');
    }

    return $path;
}

function payrollUatFixtureFilePath(string $repositoryRoot): string
{
    $runnerTempValue = getenv('RUNNER_TEMP');
    $configuredPath = getenv('PAYROLL_UAT_FIXTURE_FILE');
    $runnerTemp = is_string($runnerTempValue) ? realpath($runnerTempValue) : false;
    $repository = realpath($repositoryRoot);
    if ($runnerTemp === false || $repository === false) {
        throw new RuntimeException('Lokasi fixture UAT runner tidak dapat diverifikasi.');
    }

    $path = is_string($configuredPath) && $configuredPath !== ''
        ? $configuredPath
        : $runnerTemp . DIRECTORY_SEPARATOR . 'payroll-uat-fixture.json';
    $parent = realpath(dirname($path));
    $resolvedPath = realpath($path);
    if (is_link($path)
        || basename($path) !== 'payroll-uat-fixture.json'
        || $parent !== $runnerTemp
        || ($resolvedPath !== false && (!is_file($resolvedPath) || dirname($resolvedPath) !== $runnerTemp))
        || $runnerTemp === $repository
        || str_starts_with($runnerTemp, rtrim($repository, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('Fixture UAT runner harus berada di direktori temporary Actions.');
    }

    return $resolvedPath !== false ? $resolvedPath : $path;
}
