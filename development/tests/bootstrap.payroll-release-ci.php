<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

if (getenv('GITHUB_ACTIONS') !== 'true' || getenv('PAYROLL_RELEASE_GATE_CI') !== '1') {
    throw new RuntimeException('Payroll release integration bootstrap is restricted to its GitHub Actions job.');
}

$runId = (string) (getenv('GITHUB_RUN_ID') ?: '');
$runAttempt = (string) (getenv('GITHUB_RUN_ATTEMPT') ?: '');
$target = 'kjppt_28b_uat_ci_' . $runId . '_' . $runAttempt;
$database = (string) (getenv('DB_NAME') ?: '');
if (getenv('DB_DRIVER') !== 'mysql'
    || getenv('PAYROLL_UAT_CI') !== '1'
    || getenv('PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA') !== 'KJPPT_28B_DISPOSABLE_ONLY'
    || preg_match('/^\d{1,16}$/D', $runId) !== 1
    || preg_match('/^\d{1,3}$/D', $runAttempt) !== 1
    || $database !== $target) {
    throw new RuntimeException('Payroll release integration is not connected to its exact disposable Actions schema.');
}

$host = (string) (getenv('DB_HOST') ?: '');
$port = (int) (getenv('DB_PORT') ?: 0);
$username = (string) (getenv('DB_USER') ?: '');
if (!in_array($host, ['127.0.0.1', 'localhost'], true) || $port < 1 || $username === '') {
    throw new RuntimeException('Payroll release integration requires the local MySQL service in GitHub Actions.');
}

$pdo = new PDO(
    'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';charset=utf8mb4',
    $username,
    (string) (getenv('DB_PASS') ?: ''),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
);
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== $target) {
    throw new RuntimeException('Payroll release integration connected to a database outside its exact disposable target.');
}

$GLOBALS['payroll_release_gate_ci_pdo'] = $pdo;
