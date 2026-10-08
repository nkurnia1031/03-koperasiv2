<?php

declare(strict_types=1);

// Local browser verification only. Keep this router under development/ and bind
// the server to loopback; the normal Apache application keeps its own database.
foreach (['DB_NAME' => 'testing_db', 'DB_USER' => 'root', 'DB_PASS' => ''] as $name => $value) {
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
    putenv($name . '=' . $value);
}
$_SERVER['PHP_SELF'] = '/index.php';

$repositoryRoot = dirname(__DIR__, 3);
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$staticFile = $repositoryRoot . DIRECTORY_SEPARATOR . ltrim((string) $requestPath, '/\\');

if (is_file($staticFile)) {
    return false;
}

require $repositoryRoot . DIRECTORY_SEPARATOR . 'index.php';
