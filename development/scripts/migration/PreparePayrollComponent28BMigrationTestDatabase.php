<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$root = dirname(__DIR__, 3);
Dotenv::createImmutable($root)->safeLoad();

$database = trim((string) ($argv[1] ?? ''));
if (!preg_match('/^kjppt_payroll_component_global_status_28b_test_[a-z0-9_]+$/', $database)) {
    throw new \RuntimeException('Nama schema wajib memakai prefix task payroll component 28B.');
}

$host = trim((string) ($_ENV['DB_HOST'] ?? '127.0.0.1'));
if (!in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
    throw new \RuntimeException('Schema migration test hanya boleh dibuat pada database lokal.');
}
$port = (int) ($_ENV['DB_PORT'] ?? 3306);
$user = (string) ($_ENV['DB_USER'] ?? 'root');
$password = (string) ($_ENV['DB_PASS'] ?? '');

$connection = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$quotedDatabase = '`' . $database . '`';
$connection->exec("CREATE DATABASE IF NOT EXISTS {$quotedDatabase} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

echo "Schema migration test lokal siap: {$database}" . PHP_EOL;
