<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 4);
$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$testSessionMatch = [];
if (preg_match('#^/__test/surat-kuasa/session/([0-9]+)$#', $requestPath, $testSessionMatch) === 1) {
    $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $memberId = (int) $testSessionMatch[1];
    if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true) || !in_array($memberId, [0, 1, 2, 6, 7, 90], true)) {
        http_response_code(403);
        exit;
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['admin'] = (object) [
        'idAnggota' => $memberId,
        'level' => $memberId === 90 ? 'Admin' : ($memberId === 0 ? 'SuperAdmin' : ($memberId === 7 ? 'Manajemen' : 'Anggota')),
    ];
    http_response_code(200);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Synthetic test session configured.';
    exit;
}
$requestedFile = realpath($projectRoot . DIRECTORY_SEPARATOR . ltrim($requestPath, '/\\'));
$rootPrefix = strtolower($projectRoot . DIRECTORY_SEPARATOR);

if (
    $requestedFile !== false
    && is_file($requestedFile)
    && str_starts_with(strtolower($requestedFile), $rootPrefix)
    && strtolower(pathinfo($requestedFile, PATHINFO_EXTENSION)) !== 'php'
) {
    return false;
}

$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
foreach (['DB_NAME', 'DB_USER', 'DB_PASS'] as $key) {
    $value = getenv($key);
    if ($value !== false) {
        $_ENV[$key] = $value;
    }
}
$_ENV['ACCESS_DYNAMIC_GROUPS'] = '';
$_SERVER['ACCESS_DYNAMIC_GROUPS'] = '';
putenv('ACCESS_DYNAMIC_GROUPS=');
$_ENV['ACCESS_DYNAMIC_AUTHORIZATION'] = 'false';
$_SERVER['ACCESS_DYNAMIC_AUTHORIZATION'] = 'false';
putenv('ACCESS_DYNAMIC_AUTHORIZATION=false');
$scheme = (string) ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$_ENV['baseURL'] = $scheme . '://' . $host . '/';
$_SERVER['baseURL'] = $_ENV['baseURL'];
require $projectRoot . DIRECTORY_SEPARATOR . 'index.php';
