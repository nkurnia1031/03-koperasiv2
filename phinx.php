<?php
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

$developmentHost = 'localhost';
$developmentPort = '3306';
$payrollCiHost = strtolower(trim((string) (getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? ''))));
$payrollCiPort = (int) (getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306'));
if (getenv('PAYROLL_UAT_CI') === '1'
    && in_array($payrollCiHost, ['localhost', '127.0.0.1', '::1'], true)
    && $payrollCiPort === 3306
) {
    $developmentHost = $payrollCiHost;
}

return
    [
        'paths' => [
            'migrations' => '%%PHINX_CONFIG_DIR%%/db/migrations',
            'seeds' => '%%PHINX_CONFIG_DIR%%/db/seeds'
        ],
        'environments' => [
            'default_migration_table' => 'phinxlog',
            'default_environment' => 'development',
            'production' => [
                'adapter' => 'mysql',
                'host' => 'localhost',
                'name' => 'production_db',
                'user' => 'root',
                'pass' => '',
                'port' => '3306',
                'charset' => 'utf8',
            ],
            'development' => [
                'adapter' => 'mysql',
                'host' => $developmentHost,
                'name' => getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? ''),
                'user' => getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? ''),
                'pass' => getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? ''),
                'port' => $developmentPort,
                'charset' => 'utf8',
            ],
            'testing' => [
                'adapter' => 'mysql',
                'host' => 'localhost',
                'name' => 'testing_db',
                'user' => 'root',
                'pass' => '',
                'port' => '3306',
                'charset' => 'utf8',
            ]
        ],
        'version_order' => 'creation'
    ];
