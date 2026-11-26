<?php

declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require dirname(__DIR__, 3) . '/vendor/autoload.php';
require_once __DIR__ . '/Payroll28BProvisioningPolicy.php';

const PAYROLL_CI_SOURCE_SCHEMA = 'payroll_ci_source';
const PAYROLL_CI_PRE_IMPORT_VERSION = '20261010010000';
const PAYROLL_CI_VERIFY_ACCOUNT = 201;
const PAYROLL_CI_VERIFY_EMPLOYEE = 202;
const PAYROLL_CI_VERIFY_EMPTY_PAYROLL = 203;
const PAYROLL_CI_VERIFY_VERSION = 204;
const PAYROLL_CI_VERIFY_STAGING_CLEANUP = 205;

$stagingDirectory = null;
$workbookPath = null;
$failed = false;
$phase = 'validate CI database environment';

try {
    assertPayrollCiSourceEnvironment();
    $phase = 'create private staging directory';
    $stagingDirectory = createPayrollCiStagingDirectory();
    configurePayrollCiStaging($stagingDirectory);

    $phase = 'connect to the disposable MySQL service';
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

    $phase = 'create disposable payroll source schema';
    $server->exec('CREATE DATABASE `payroll_ci_source` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $source = new PDO(
        "mysql:host={$host};port={$port};dbname=" . PAYROLL_CI_SOURCE_SCHEMA . ';charset=utf8mb4',
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $phase = 'create synthetic legacy schema';
    createLegacySchemaBaseline($source);
    $phase = 'migrate synthetic schema to pre-import version';
    runBaselineMigrations(PAYROLL_CI_PRE_IMPORT_VERSION);

    $phase = 'generate synthetic import workbook';
    $bootstrapWorkerNumber = 'UAT-CI-BOOTSTRAP-' . strtoupper(bin2hex(random_bytes(8)));
    $workbookPath = createSyntheticPayrollBootstrapWorkbook($stagingDirectory, $bootstrapWorkerNumber);
    $phase = 'stage synthetic import workbook';
    stageSyntheticPayrollImport($workbookPath, $stagingDirectory);
    $phase = 'migrate to pinned payroll source baseline';
    runBaselineMigrations(Payroll28BProvisioningPolicy::SOURCE_BASELINE_VERSION);
    $phase = 'verify synthetic payroll source baseline';
    verifySyntheticPayrollCiSource($source, $bootstrapWorkerNumber);

    fwrite(STDOUT, "Synthetic payroll CI source baseline siap pada versi migration terverifikasi; tidak ada payroll period atau payroll run.");
    fwrite(STDOUT, PHP_EOL);
} catch (Throwable $exception) {
    if (getenv('GITHUB_ACTIONS') === 'true' && getenv('PAYROLL_UAT_CI') === '1') {
        $cause = get_debug_type($exception);
        $code = $exception instanceof PDOException ? (string) $exception->getCode() : 'non-pdo';
        $exceptionCode = $exception->getCode();
        $verificationCodes = [
            PAYROLL_CI_VERIFY_ACCOUNT => 'verify-account',
            PAYROLL_CI_VERIFY_EMPLOYEE => 'verify-employee',
            PAYROLL_CI_VERIFY_EMPTY_PAYROLL => 'verify-empty-payroll',
            PAYROLL_CI_VERIFY_VERSION => 'verify-version',
            PAYROLL_CI_VERIFY_STAGING_CLEANUP => 'verify-staging-cleanup',
        ];
        if (!$exception instanceof PDOException && isset($verificationCodes[$exceptionCode])) {
            $code = $verificationCodes[$exceptionCode];
        } elseif (!$exception instanceof PDOException && is_int($exceptionCode) && $exceptionCode >= 1 && $exceptionCode <= 127) {
            $code = 'process-' . $exceptionCode;
        }
        fwrite(STDERR, 'Payroll CI bootstrap diagnostic: phase=' . $phase . '; cause=' . $cause . '; code=' . $code . PHP_EOL);
    }
    fwrite(STDERR, "Bootstrap schema payroll CI berhenti aman. Service database runner dibuang saat job berakhir.\n");
    $failed = true;
} finally {
    if (is_string($workbookPath) && is_file($workbookPath) && !is_link($workbookPath)) {
        @unlink($workbookPath);
    }
    cleanupPayrollCiStaging($stagingDirectory);
}

if ($failed) {
    exit(1);
}

function assertPayrollCiSourceEnvironment(): void
{
    $valid = getenv('GITHUB_ACTIONS') === 'true'
        && getenv('PAYROLL_UAT_CI') === '1'
        && getenv('APP_ENV') === 'development'
        && getenv('DB_DRIVER') === 'mysql'
        && getenv('DB_NAME') === PAYROLL_CI_SOURCE_SCHEMA
        && in_array(strtolower(trim((string) getenv('DB_HOST'))), ['127.0.0.1', '::1'], true)
        && (int) (getenv('DB_PORT') ?: 3306) === 3306
        && is_string(getenv('DB_USER'))
        && getenv('DB_USER') !== ''
        && filter_var(getenv('HRD_DEMO_FIXTURES_ENABLED'), FILTER_VALIDATE_BOOLEAN) === false;

    if (!$valid) {
        throw new RuntimeException('Bootstrap schema hanya diizinkan di service database payroll GitHub Actions.');
    }
}

function createPayrollCiStagingDirectory(): string
{
    $runnerTemp = getenv('RUNNER_TEMP');
    $temporaryRoot = is_string($runnerTemp) ? realpath($runnerTemp) : false;
    $repositoryRoot = realpath(dirname(__DIR__, 3));
    if (!is_string($temporaryRoot) || !is_dir($temporaryRoot) || !is_string($repositoryRoot)) {
        throw new RuntimeException('Folder sementara runner tidak dapat diverifikasi.');
    }

    $repositoryPrefix = strtolower(rtrim($repositoryRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
    if (str_starts_with(strtolower(rtrim($temporaryRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR), $repositoryPrefix)) {
        throw new RuntimeException('Folder staging CI harus berada di luar web root repository.');
    }

    $directory = rtrim($temporaryRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'payroll-ci-import-' . bin2hex(random_bytes(8));
    if (file_exists($directory) || is_link($directory) || !mkdir($directory, 0700)) {
        throw new RuntimeException('Folder staging CI tidak dapat dibuat.');
    }
    @chmod($directory, 0700);
    $resolvedDirectory = realpath($directory);
    $temporaryPrefix = strtolower(rtrim($temporaryRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
    if (!is_string($resolvedDirectory)
        || !str_starts_with(strtolower(rtrim($resolvedDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR), $temporaryPrefix)
        || str_starts_with(strtolower(rtrim($resolvedDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR), $repositoryPrefix)) {
        throw new RuntimeException('Folder staging CI tidak lolos pemeriksaan lokasi.');
    }

    return $resolvedDirectory;
}

function configurePayrollCiStaging(string $directory): void
{
    $secret = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    foreach ([
        'MIGRATION_WEB_BACKUP_DIR' => $directory,
        'MIGRATION_WEB_SECRET' => $secret,
    ] as $name => $value) {
        if (!putenv($name . '=' . $value)) {
            throw new RuntimeException('Konfigurasi staging sintetis CI tidak dapat disiapkan.');
        }
        $_ENV[$name] = $value;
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
    pendidikan VARCHAR(255) NULL,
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
CREATE TABLE log (
    idLog BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipe VARCHAR(32) NOT NULL DEFAULT '',
    entitas VARCHAR(80) NOT NULL DEFAULT '',
    aksi VARCHAR(80) NOT NULL DEFAULT '',
    tambahan LONGTEXT NOT NULL,
    idAnggota BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idLog)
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

function createSyntheticPayrollBootstrapWorkbook(string $temporaryDirectory, string $workerNumber): string
{
    $path = tempnam($temporaryDirectory, 'payroll-bootstrap-');
    if (!is_string($path)) {
        throw new RuntimeException('Workbook bootstrap sintetis tidak dapat dibuat.');
    }

    $workbook = new Spreadsheet();
    try {
        $salary = $workbook->getActiveSheet();
        $salary->setTitle('Drafter Remunerasi KJPPT 2026');
        foreach ([
            'B5' => 'Nama Karyawan',
            'C5' => 'Lulusan',
            'D5' => 'Nopek',
            'E5' => 'Jabatan',
            'I5' => 'BS (Upah Setelah Kenaikan)',
            'K5' => 'Tunjangan Jabatan',
            'L5' => 'Tunjangan Kehadiran',
            'N5' => 'Tarif Lembur/Jam',
            'B6' => 'CI Synthetic Payroll Bootstrap',
            'C6' => 'Synthetic CI',
            'D6' => $workerNumber,
            'E6' => 'Synthetic CI Payroll Role',
            'I6' => random_int(1000000, 2000000),
            'K6' => random_int(100000, 250000),
            'L6' => random_int(50000, 150000),
            'N6' => random_int(25000, 50000),
        ] as $cell => $value) {
            $salary->setCellValue($cell, $value);
        }

        $tariffs = $workbook->createSheet();
        $tariffs->setTitle('TARIF DINAS');
        foreach ([
            'B4' => 'NO', 'C4' => 'ITEM', 'D4' => 'PRICE', 'E4' => 'DEPARTURE', 'F4' => 'ACTIVITY', 'G4' => 'ARRIVAL',
        ] as $cell => $value) {
            $tariffs->setCellValue($cell, $value);
        }
        foreach ([
            5 => [1, 'Transport per arah', random_int(250000, 500000)],
            6 => [2, 'Uang harian', random_int(100000, 200000)],
            7 => [3, 'Laundry', random_int(25000, 50000)],
            8 => [4, 'Hotel', random_int(600000, 900000)],
            9 => [5, 'Pesawat ekonomi', null],
            10 => [6, 'Kereta eksekutif', null],
            11 => [7, 'Grab bandara hotel sesuai bill', null],
        ] as $row => [$number, $item, $price]) {
            $tariffs->setCellValue('B' . $row, $number);
            $tariffs->setCellValue('C' . $row, $item);
            $tariffs->setCellValue('D' . $row, $price);
        }

        (new Xlsx($workbook))->save($path);
    } catch (Throwable $exception) {
        @unlink($path);
        throw $exception;
    } finally {
        $workbook->disconnectWorksheets();
    }

    return $path;
}

function stageSyntheticPayrollImport(string $workbookPath, string $stagingDirectory): void
{
    $port = reservePayrollCiLoopbackPort();
    $token = bin2hex(random_bytes(32));
    if (!putenv('PAYROLL_CI_UPLOAD_TOKEN=' . $token)) {
        throw new RuntimeException('Token staging sintetis CI tidak dapat disiapkan.');
    }

    $runnerTemp = getenv('RUNNER_TEMP');
    if (!is_string($runnerTemp) || realpath($runnerTemp) === false) {
        throw new RuntimeException('Folder sementara runner tidak dapat diverifikasi.');
    }
    $serverLog = rtrim((string) realpath($runnerTemp), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR . 'payroll-ci-upload-' . bin2hex(random_bytes(8)) . '.log';
    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/PayrollCiBaselineImportUpload.php'],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', $serverLog, 'a'], 2 => ['file', $serverLog, 'a']],
        $pipes,
        dirname(__DIR__, 3),
        getenv()
    );
    if (!is_resource($server)) {
        throw new RuntimeException('Endpoint staging sintetis CI tidak dapat dimulai.');
    }

    try {
        waitForPayrollCiUploadServer($server, $port);
        $response = runPayrollCiCurl([
            'curl',
            '--fail',
            '--silent',
            '--show-error',
            '--noproxy',
            '*',
            '--max-time',
            '30',
            '--form',
            'workbook=@' . $workbookPath . ';filename=synthetic-payroll-bootstrap.xlsx',
            '--header',
            'Authorization: Bearer ' . $token,
            'http://127.0.0.1:' . $port . '/PayrollCiBaselineImportUpload.php',
        ]);
        $result = json_decode($response, true);
        if (!is_array($result)
            || ($result['staged'] ?? false) !== true
            || (int) ($result['row_count'] ?? 0) !== 1
            || (int) ($result['tariff_count'] ?? 0) !== 7) {
            throw new RuntimeException('Workbook bootstrap sintetis tidak berhasil distaging.');
        }
    } finally {
        proc_terminate($server);
        proc_close($server);
        if (is_file($serverLog) && !is_link($serverLog)) {
            @unlink($serverLog);
        }
    }
}

function reservePayrollCiLoopbackPort(): int
{
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage, STREAM_SERVER_BIND);
    if (!is_resource($socket)) {
        throw new RuntimeException('Port loopback untuk staging payroll CI tidak tersedia.');
    }
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    if (!is_string($address) || !str_contains($address, ':')) {
        throw new RuntimeException('Port loopback staging payroll CI tidak dapat dibaca.');
    }

    return (int) substr($address, (int) strrpos($address, ':') + 1);
}

/** @param resource $server */
function waitForPayrollCiUploadServer($server, int $port): void
{
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $status = proc_get_status($server);
        if (!$status['running']) {
            throw new RuntimeException('Endpoint staging sintetis CI berhenti sebelum siap.');
        }
        $socket = @stream_socket_client('tcp://127.0.0.1:' . $port, $errorCode, $errorMessage, 0.1);
        if (is_resource($socket)) {
            fclose($socket);
            return;
        }
        usleep(100000);
    }

    throw new RuntimeException('Endpoint staging sintetis CI tidak siap tepat waktu.');
}

/** @param list<string> $command */
function runPayrollCiCurl(array $command): string
{
    $process = proc_open(
        $command,
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        dirname(__DIR__, 3),
        getenv()
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Permintaan staging sintetis CI tidak dapat dimulai.');
    }

    fclose($pipes[0]);
    $response = stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    if ($exitCode !== 0 || !is_string($response)) {
        $safeCode = is_int($exitCode) && $exitCode >= 1 && $exitCode <= 127 ? $exitCode : 0;
        throw new RuntimeException('Permintaan staging sintetis CI gagal.', $safeCode);
    }

    return $response;
}

function runBaselineMigrations(string $targetVersion): void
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
        '--target=' . $targetVersion,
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

function verifySyntheticPayrollCiSource(PDO $connection, string $workerNumber): void
{
    $syntheticAccount = $connection->prepare(
        'SELECT COUNT(*) FROM anggota WHERE nama=? AND nomorPekerja=? AND level=?'
    );
    $syntheticAccount->execute(['CI Synthetic Payroll Bootstrap', $workerNumber, 'Karyawan']);
    $accountCount = (int) $connection->query('SELECT COUNT(*) FROM anggota')->fetchColumn();
    if ($accountCount !== 1 || (int) $syntheticAccount->fetchColumn() !== 1) {
        throw new RuntimeException('Source CI tidak berisi tepat satu akun bootstrap sintetis.', PAYROLL_CI_VERIFY_ACCOUNT);
    }

    $expectedEmployeeNumber = 'HRIS-' . $workerNumber;
    $syntheticEmployee = $connection->prepare('SELECT COUNT(*) FROM hr_employees WHERE employee_number=?');
    $syntheticEmployee->execute([$expectedEmployeeNumber]);
    $employeeCount = (int) $connection->query('SELECT COUNT(*) FROM hr_employees')->fetchColumn();
    if ($employeeCount !== 1 || (int) $syntheticEmployee->fetchColumn() !== 1) {
        throw new RuntimeException('Source CI tidak berisi tepat satu profil karyawan bootstrap sintetis.', PAYROLL_CI_VERIFY_EMPLOYEE);
    }

    foreach (['hr_payroll_periods', 'hr_payrolls', 'hr_payroll_slips'] as $table) {
        $count = (int) $connection->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
        if ($count !== 0) {
            throw new RuntimeException('Source CI berisi data payroll yang tidak diizinkan.', PAYROLL_CI_VERIFY_EMPTY_PAYROLL);
        }
    }

    $latest = (string) $connection->query('SELECT MAX(version) FROM phinxlog')->fetchColumn();
    if ($latest !== Payroll28BProvisioningPolicy::SOURCE_BASELINE_VERSION) {
        throw new RuntimeException('Versi migration source CI tidak sama dengan baseline terverifikasi.', PAYROLL_CI_VERIFY_VERSION);
    }
    if (app\MigrationWebSalaryProposalImport::status()['staged']) {
        throw new RuntimeException('Payload import sintetis belum dibersihkan setelah migration.', PAYROLL_CI_VERIFY_STAGING_CLEANUP);
    }
}

function cleanupPayrollCiStaging(?string $directory): void
{
    if (!is_string($directory) || is_link($directory) || !is_dir($directory)) {
        return;
    }

    $resolved = realpath($directory);
    $runnerTemp = getenv('RUNNER_TEMP');
    $temporaryRoot = is_string($runnerTemp) ? realpath($runnerTemp) : false;
    $temporaryPrefix = is_string($temporaryRoot)
        ? strtolower(rtrim($temporaryRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
        : '';
    if (!is_string($resolved)
        || !is_string($temporaryRoot)
        || strcasecmp($resolved, $temporaryRoot) === 0
        || !str_starts_with(strtolower(rtrim($resolved, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR), $temporaryPrefix)) {
        return;
    }

    $payloadDirectory = $resolved . DIRECTORY_SEPARATOR . 'hris-import';
    if (is_dir($payloadDirectory) && !is_link($payloadDirectory)) {
        foreach (['salary-proposal-import.json', 'salary-proposal-import.lock'] as $name) {
            $path = $payloadDirectory . DIRECTORY_SEPARATOR . $name;
            if (is_file($path) && !is_link($path)) {
                @unlink($path);
            }
        }
        @rmdir($payloadDirectory);
    }
    @rmdir($resolved);
}
