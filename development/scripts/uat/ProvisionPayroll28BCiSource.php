<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/vendor/autoload.php';
require_once __DIR__ . '/Payroll28BProvisioningPolicy.php';

const PAYROLL_CI_SOURCE_SCHEMA = 'payroll_ci_source';

try {
    assertPayrollCiSourceEnvironment();
    $host = (string) getenv('DB_HOST');
    $port = (int) (getenv('DB_PORT') ?: 3306);
    $user = (string) getenv('DB_USER');
    $password = (string) (getenv('DB_PASS') ?: '');
    $server = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );

    $exists = $server->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');
    $exists->execute([PAYROLL_CI_SOURCE_SCHEMA]);
    if ((int) $exists->fetchColumn() !== 0) {
        throw new RuntimeException('Schema source CI sudah ada; runner harus memakai service database baru.');
    }

    $server->exec('CREATE DATABASE `payroll_ci_source` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $source = new PDO(
        "mysql:host={$host};port={$port};dbname=" . PAYROLL_CI_SOURCE_SCHEMA . ';charset=utf8mb4',
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    createLegacySchemaBaseline($source);
    runBaselineMigrations();
    verifyEmptySyntheticSource($source);

    fwrite(STDOUT, "Schema baseline CI siap pada versi migration yang ditetapkan; source tidak berisi baris akun atau payroll.\n");
} catch (Throwable) {
    fwrite(STDERR, "Bootstrap schema payroll CI berhenti aman. Service database runner dibuang saat job berakhir.\n");
    exit(1);
}

function assertPayrollCiSourceEnvironment(): void
{
    $valid = getenv('GITHUB_ACTIONS') === 'true'
        && getenv('PAYROLL_UAT_CI') === '1'
        && getenv('APP_ENV') === 'development'
        && getenv('DB_DRIVER') === 'mysql'
        && getenv('DB_NAME') === PAYROLL_CI_SOURCE_SCHEMA
        && in_array(strtolower(trim((string) getenv('DB_HOST'))), ['localhost', '127.0.0.1', '::1'], true)
        && (int) (getenv('DB_PORT') ?: 3306) === 3306
        && is_string(getenv('DB_USER'))
        && getenv('DB_USER') !== ''
        && filter_var(getenv('HRD_DEMO_FIXTURES_ENABLED'), FILTER_VALIDATE_BOOLEAN) === false;

    if (!$valid) {
        throw new RuntimeException('Bootstrap schema hanya diizinkan di service database payroll GitHub Actions.');
    }
}

function createLegacySchemaBaseline(PDO $connection): void
{
    $statements = [
        <<<'SQL'
CREATE TABLE anggota (
    idAnggota INT UNSIGNED NOT NULL AUTO_INCREMENT,
    noAnggota VARCHAR(255) NULL,
    nama VARCHAR(255) NULL,
    email VARCHAR(255) NULL,
    nomorPekerja VARCHAR(255) NULL,
    password VARCHAR(255) NULL,
    level VARCHAR(32) NOT NULL,
    login_status VARCHAR(24) NOT NULL DEFAULT 'active',
    status VARCHAR(24) NOT NULL DEFAULT 'Aktif',
    bagian VARCHAR(255) NULL,
    alamat TEXT NULL,
    tandaTangan LONGTEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (idAnggota)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE verifikasi (
    idVerifikasi INT UNSIGNED NOT NULL AUTO_INCREMENT,
    idAnggota INT UNSIGNED NOT NULL,
    oleh INT UNSIGNED NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (idVerifikasi),
    KEY idx_payroll_ci_verifikasi_member (idAnggota)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        <<<'SQL'
CREATE TABLE surat_kuasa (
    idAnggota BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    ttd LONGTEXT NULL,
    PRIMARY KEY (idAnggota)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    ];

    foreach ($statements as $statement) {
        $connection->exec($statement);
    }
}

function runBaselineMigrations(): void
{
    $root = dirname(__DIR__, 3);
    $command = [
        PHP_BINARY,
        $root . '/vendor/bin/phinx',
        'migrate',
        '-c',
        $root . '/phinx.php',
        '-e',
        'development',
        '--target=' . Payroll28BProvisioningPolicy::SOURCE_BASELINE_VERSION,
        '--no-interaction',
    ];
    $environment = getenv();
    if (!is_array($environment)) {
        throw new RuntimeException('Environment proses CI tidak tersedia.');
    }
    $environment['DB_NAME'] = PAYROLL_CI_SOURCE_SCHEMA;
    $environment['HRD_DEMO_FIXTURES_ENABLED'] = 'false';

    $pipes = [];
    $process = proc_open(
        $command,
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $root,
        $environment
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Phinx source baseline tidak dapat dimulai.');
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    if (is_string($stdout) && $stdout !== '') {
        fwrite(STDOUT, $stdout);
    }
    if ($exitCode !== 0) {
        if (is_string($stderr) && $stderr !== '') {
            fwrite(STDERR, $stderr);
        }
        throw new RuntimeException('Phinx tidak dapat membangun source baseline payroll CI.');
    }
}

function verifyEmptySyntheticSource(PDO $connection): void
{
    $requiredEmptyTables = ['anggota', 'verifikasi', 'surat_kuasa', 'hr_employees', 'hr_payroll_periods', 'hr_payrolls'];
    foreach ($requiredEmptyTables as $table) {
        $count = (int) $connection->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
        if ($count !== 0) {
            throw new RuntimeException('Source CI berisi baris yang tidak diizinkan.');
        }
    }

    $latest = (string) $connection->query('SELECT MAX(version) FROM phinxlog')->fetchColumn();
    if ($latest !== Payroll28BProvisioningPolicy::SOURCE_BASELINE_VERSION) {
        throw new RuntimeException('Versi migration source CI tidak sama dengan baseline terverifikasi.');
    }
}
