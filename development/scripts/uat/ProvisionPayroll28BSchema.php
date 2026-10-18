<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
require_once $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Payroll28BProvisioningPolicy.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Payroll28BIsolatedSchemaProvisioner.php';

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
        $root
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
    ];
    $provisioner->provision(
        $options['target'],
        getenv('PAYROLL_UAT_PROVISION_CONFIRM') ?: null,
        $credentials
    );
    unset($credentials, $password);
    echo "Provisioning selesai: schema baru, role, dan fixture sintetis terverifikasi.\n";
    echo "Input runner lokal tersimpan di luar repository; ID fixture, nominal, dan kredensial tidak ditampilkan.\n";
} catch (InvalidArgumentException | RuntimeException $exception) {
    fwrite(STDERR, 'Provisioning berhenti aman: ' . $exception->getMessage() . "\n");
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, "Provisioning berhenti aman karena kesalahan internal. Tidak ada cleanup otomatis; untuk retry gunakan target baru.\n");
    exit(1);
}

/** @param list<string> $arguments @return array{target:string,write:bool} */
function parseProvisionerArguments(array $arguments): array
{
    $target = '';
    foreach ($arguments as $argument) {
        if (str_starts_with($argument, '--target=')) {
            $target = substr($argument, strlen('--target='));
            continue;
        }
        if ($argument === '--write') {
            continue;
        }
        throw new InvalidArgumentException('Argumen tidak dikenal. Gunakan --target=<nama-schema> dan opsional --write.');
    }

    if ($target === '') {
        throw new InvalidArgumentException('Nama schema target wajib diberikan dengan --target=<nama-schema>.');
    }

    return ['target' => $target, 'write' => Payroll28BProvisioningPolicy::writeRequested($arguments)];
}
