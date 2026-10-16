<?php

declare(strict_types=1);

$repositoryRoot = dirname(__DIR__, 3);
$assetRoot = realpath($repositoryRoot . DIRECTORY_SEPARATOR . 'assets');
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
$localBaseUrl = getenv('E2E_BASE_URL');

if (
    is_string($localBaseUrl)
    && preg_match('~^http://127\.0\.0\.1:(\d{4,5})$~', $localBaseUrl, $matches) === 1
    && (int) $matches[1] >= 1024
    && (int) $matches[1] <= 65535
) {
    $_ENV['baseURL'] = $localBaseUrl;
    $_SERVER['baseURL'] = $localBaseUrl;
    putenv('baseURL=' . $localBaseUrl);
}

$fixtureDatabase = getenv('DB_NAME');
if (
    is_string($fixtureDatabase)
    && preg_match('/^kjppt_auth_2_member_route_28_test_[a-zA-Z0-9_]+$/', $fixtureDatabase) === 1
) {
    $_ENV['DB_NAME'] = $fixtureDatabase;
    $_SERVER['DB_NAME'] = $fixtureDatabase;
    putenv('DB_NAME=' . $fixtureDatabase);
}

if (
    $assetRoot !== false
    && str_starts_with($requestPath, '/assets/')
    && !str_contains($requestPath, "\0")
) {
    $relativePath = ltrim($requestPath, '/\\');
    $assetFile = realpath($repositoryRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
    $assetPrefix = rtrim($assetRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

    if (
        $assetFile !== false
        && is_file($assetFile)
        && str_starts_with(strtolower($assetFile), strtolower($assetPrefix))
    ) {
        return false;
    }
}

$publicLogoPaths = ['/upload/logo.png', '/upload/logo2.png'];
$uploadRoot = realpath($repositoryRoot . DIRECTORY_SEPARATOR . 'upload');
if ($uploadRoot !== false && in_array($requestPath, $publicLogoPaths, true)) {
    $logoFile = realpath($repositoryRoot . str_replace('/', DIRECTORY_SEPARATOR, $requestPath));
    $uploadPrefix = rtrim($uploadRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

    if (
        $logoFile !== false
        && is_file($logoFile)
        && str_starts_with(strtolower($logoFile), strtolower($uploadPrefix))
    ) {
        return false;
    }
}

require $repositoryRoot . DIRECTORY_SEPARATOR . 'index.php';
