<?php

declare(strict_types=1);

use app\MigrationWebSalaryProposalImport;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

$token = (string) (getenv('PAYROLL_CI_UPLOAD_TOKEN') ?: '');
$authorization = trim((string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
$hostHeader = (string) ($_SERVER['HTTP_HOST'] ?? '');
$allowedHost = preg_match('/^127\.0\.0\.1:[0-9]{1,5}$/D', $hostHeader) === 1;
$allowedRequest = $_SERVER['REQUEST_METHOD'] === 'POST'
    && $requestPath === '/PayrollCiBaselineImportUpload.php'
    && $allowedHost
    && getenv('GITHUB_ACTIONS') === 'true'
    && getenv('PAYROLL_UAT_CI') === '1'
    && strlen($token) >= 32
    && hash_equals('Bearer ' . $token, $authorization);

if (!$allowedRequest) {
    http_response_code(403);
    echo json_encode(['staged' => false]);
    exit;
}

if (strtolower(trim((string) getenv('DB_HOST'))) !== '127.0.0.1'
    || (int) (getenv('DB_PORT') ?: 3306) !== 3306
    || getenv('DB_NAME') !== 'payroll_ci_source'
    || getenv('APP_ENV') !== 'development'
    || filter_var(getenv('HRD_DEMO_FIXTURES_ENABLED'), FILTER_VALIDATE_BOOLEAN) !== false
) {
    http_response_code(403);
    echo json_encode(['staged' => false]);
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=payroll_ci_source;charset=utf8mb4',
        (string) getenv('DB_USER'),
        (string) (getenv('DB_PASS') ?: ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $connection = new class($pdo) {
        public function __construct(private PDO $pdo)
        {
        }

        /** @return list<object> */
        public function run(string $sql, mixed ...$parameters): array
        {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($parameters);
            return $statement->fetchAll(PDO::FETCH_OBJ);
        }
    };
    $result = MigrationWebSalaryProposalImport::previewUpload($_FILES['workbook'] ?? [], $connection);
    $staged = ($result['staged'] ?? false) === true;
    if (!$staged) {
        http_response_code(422);
    }
    echo json_encode([
        'staged' => $staged,
        'row_count' => (int) ($result['row_count'] ?? 0),
        'tariff_count' => (int) ($result['tariff_count'] ?? 0),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable) {
    http_response_code(500);
    echo json_encode(['staged' => false]);
}
