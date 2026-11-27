<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
require_once $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Payroll28BProvisioningPolicy.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Payroll28BIsolatedSchemaProvisioner.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'PayrollUatFixtureFile.php';

try {
    Dotenv\Dotenv::createImmutable($root)->safeLoad();
    $options = parseProvisionerArguments(array_slice($argv, 1));
    $host = (string) ($_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: 'localhost');
    $port = (int) ($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: 3306);
    $schema = (string) ($_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: '');
    $user = (string) ($_ENV['DB_USER'] ?? getenv('DB_USER') ?: '');
    $password = (string) ($_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: '');
    $environment = (string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'development');

    if ($schema === '' || $user === '') {
        throw new RuntimeException('Konfigurasi koneksi sumber development belum lengkap.');
    }
    if (!Payroll28BProvisioningPolicy::localEndpointAllowed($host, $environment, $port)
        || !Payroll28BProvisioningPolicy::developmentSourceSchemaAllowed($schema)) {
        throw new RuntimeException('Endpoint/schema sumber tidak lolos allowlist UAT lokal.');
    }

    $connection = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4',
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $provisioner = new Payroll28BIsolatedSchemaProvisioner(
        $connection,
        ['host' => $host, 'port' => $port, 'name' => $schema, 'user' => $user, 'pass' => $password, 'environment' => $environment],
        $root,
        $options['ci']
    );
    $plan = $provisioner->plan($options['target']);

    if (!$options['write']) {
        echo "Mode: dry-run (tidak ada schema atau baris yang ditulis).\n";
        echo 'Target yang diperiksa: ' . $options['target'] . "\n";
        echo "Endpoint localhost dan pemisahan source/target: terverifikasi.\n";
        echo 'Baseline migration dan fingerprint DDL source: cocok; migration target yang tertinggal: ' . $plan['pending_migration_count'] . "\n";
        echo "Untuk menulis, jalankan ulang dengan --write dan PAYROLL_UAT_PROVISION_CONFIRM yang persis sama dengan target.\n";
        exit(0);
    }

    $credentials = [
        'admin_login' => (string) (getenv('PAYROLL_UAT_ADMIN_LOGIN') ?: ''),
        'admin_password' => (string) (getenv('PAYROLL_UAT_ADMIN_PASSWORD') ?: ''),
        'bendahara_login' => (string) (getenv('PAYROLL_UAT_BENDAHARA_LOGIN') ?: 'UAT-BENDAHARA'),
        'bendahara_password' => (string) (getenv('PAYROLL_UAT_BENDAHARA_PASSWORD') ?: ''),
        'employee_password' => (string) (getenv('PAYROLL_UAT_EMPLOYEE_PASSWORD') ?: ''),
    ];
    $fixture = $provisioner->provision(
        $options['target'],
        getenv('PAYROLL_UAT_PROVISION_CONFIRM') ?: null,
        $credentials
    );
    if ($options['ci']) {
        writePayrollUatGithubEnvironment($options['target'], $fixture, $root);
    }
    unset($credentials, $password);
    echo "Provisioning selesai: schema baru, role, dan fixture sintetis terverifikasi.\n";
    echo "Konfigurasi runner tersimpan di luar repository; detail fixture dan kredensial tidak ditampilkan.\n";
} catch (InvalidArgumentException | RuntimeException $exception) {
    fwrite(STDERR, 'Provisioning berhenti aman: ' . $exception->getMessage() . "\n");
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, "Provisioning berhenti aman karena kesalahan internal. Tidak ada cleanup otomatis; untuk retry gunakan target baru.\n");
    exit(1);
}

/** @param list<string> $arguments @return array{target:string,write:bool,ci:bool} */
function parseProvisionerArguments(array $arguments): array
{
    $target = '';
    $ciMode = false;
    foreach ($arguments as $argument) {
        if (str_starts_with($argument, '--target=')) {
            $target = substr($argument, strlen('--target='));
            continue;
        }
        if ($argument === '--write') {
            continue;
        }
        if ($argument === '--ci') {
            $ciMode = true;
            continue;
        }
        throw new InvalidArgumentException('Argumen tidak dikenal. Gunakan --target=<nama-schema> dan opsional --write.');
    }

    if ($target === '') {
        throw new InvalidArgumentException('Nama schema target wajib diberikan dengan --target=<nama-schema>.');
    }

    if ($ciMode && (getenv('GITHUB_ACTIONS') !== 'true' || getenv('PAYROLL_UAT_CI') !== '1')) {
        throw new RuntimeException('Mode --ci hanya diizinkan oleh job UAT payroll GitHub Actions.');
    }

    return [
        'target' => $target,
        'write' => Payroll28BProvisioningPolicy::writeRequested($arguments),
        'ci' => $ciMode,
    ];
}

/** @param array{period_id:int,employee_id:int,component_id:int,create_amount:string,edit_amount:string} $fixture */
function writePayrollUatGithubEnvironment(string $target, array $fixture, string $root): void
{
    $path = getenv('GITHUB_ENV');
    $runnerTemp = getenv('RUNNER_TEMP');
    if (!is_string($path) || !is_file($path) || !is_string($runnerTemp) || realpath($runnerTemp) === false) {
        throw new RuntimeException('File environment GitHub Actions tidak tersedia untuk fixture payroll.');
    }

    $runnerRoot = rtrim((string) realpath($runnerTemp), DIRECTORY_SEPARATOR);
    $parent = realpath(dirname($path));
    $environmentFile = realpath($path);
    $repositoryRoot = realpath($root);
    if ($parent === false
        || $environmentFile === false
        || is_link($path)
        || strncasecmp($parent, $runnerRoot . DIRECTORY_SEPARATOR, strlen($runnerRoot . DIRECTORY_SEPARATOR)) !== 0
        || strncasecmp($environmentFile, $runnerRoot . DIRECTORY_SEPARATOR, strlen($runnerRoot . DIRECTORY_SEPARATOR)) !== 0
        || !Payroll28BProvisioningPolicy::validCiTarget($target)
        || $repositoryRoot === false
        || strncasecmp($parent, rtrim($repositoryRoot, DIRECTORY_SEPARATOR), strlen(rtrim($repositoryRoot, DIRECTORY_SEPARATOR))) === 0
        || strncasecmp($environmentFile, rtrim($repositoryRoot, DIRECTORY_SEPARATOR), strlen(rtrim($repositoryRoot, DIRECTORY_SEPARATOR))) === 0) {
        throw new RuntimeException('File environment CI atau target schema tidak lolos pemeriksaan path.');
    }

    $fixturePath = mergePayrollUatFixtureFile([
        'period_id' => $fixture['period_id'],
        'employee_id' => $fixture['employee_id'],
        'component_id' => $fixture['component_id'],
        'employee_query' => 'UAT-EMP-EMPLOYEE',
        'create_amount' => $fixture['create_amount'],
        'edit_amount' => $fixture['edit_amount'],
    ], $root);

    $values = [
        'DB_NAME' => $target,
        'PAYROLL_UAT_TARGET_SCHEMA' => $target,
        'PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA' => 'KJPPT_28B_DISPOSABLE_ONLY',
        'PAYROLL_UAT_FIXTURE_FILE' => $fixturePath,
        'PAYROLL_UAT_ADMIN_AUTH_FILE' => 'tests/browser/.auth/admin.json',
        'PAYROLL_UAT_BENDAHARA_AUTH_FILE' => 'tests/browser/.auth/payroll-28b-bendahara.json',
        'PAYROLL_UAT_DENIED_AUTH_FILE' => 'tests/browser/.auth/payroll-28b-employee-denied.json',
    ];
    foreach ($values as $name => $value) {
        if (preg_match('/^[A-Z0-9_]+$/D', $name) !== 1 || str_contains($value, "\n") || str_contains($value, "\r")) {
            throw new RuntimeException('Environment fixture payroll CI berisi nilai tidak valid.');
        }
    }

    $lines = implode('', array_map(
        static fn (string $name, string $value): string => $name . '=' . $value . "\n",
        array_keys($values),
        array_values($values)
    ));
    if (file_put_contents($path, $lines, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Environment fixture payroll tidak dapat diteruskan ke job berikutnya.');
    }
}
