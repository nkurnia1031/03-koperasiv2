<?php

declare(strict_types=1);

/**
 * Provision synthetic UAT accounts for the local database only.
 *
 * Default mode is dry-run. Applying requires:
 *   php development/scripts/uat/ProvisionUatFixtures.php --apply --confirm=UAT-LOCAL-APPLY
 *
 * Passwords are generated once and written outside the repository. They are never printed.
 */

use Dotenv\Dotenv;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$root = dirname(__DIR__, 3);
Dotenv::createImmutable($root)->safeLoad();

$options = parseOptions($argv);
$config = databaseConfig();
$fixtures = fixtures();
$credentialsFile = credentialsFile($root, $options);

if (!$options['apply']) {
    echo "Mode: dry-run\n";
    echo 'Database: ' . $config['name'] . " (tidak ada perubahan)\n";
    echo 'Fixture: ' . implode(', ', array_column($fixtures, 'key')) . "\n";
    echo "Gunakan --apply --confirm=UAT-LOCAL-APPLY hanya pada database localhost.\n";
    exit(0);
}

assertApplyAllowed($config, $options, $root, $credentialsFile);

$pdo = new PDO(
    $config['dsn'],
    $config['user'],
    $config['pass'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

assertSchema($pdo);
$actorId = adminActorId($pdo);
$existingCredentials = readCredentials($credentialsFile);
$newCredentials = $existingCredentials;
$created = [];

// A disposable backup is mandatory before any local write.
$backup = createBackup($config, $root);
echo 'Backup: ' . $backup['path'] . "\n";
echo 'Backup SHA-256: ' . $backup['sha256'] . "\n";

try {
    $pdo->beginTransaction();
    $roleIds = roleIds($pdo, $fixtures);
    $scheduleId = scheduleId($pdo);

    foreach ($fixtures as $fixture) {
        $account = findAccount($pdo, $fixture['worker_number']);
        $isNew = $account === null;
        if ($isNew) {
            $password = randomPassword();
            insertAccount($pdo, $fixture, $password);
            $account = findAccount($pdo, $fixture['worker_number']);
            if ($account === null) {
                throw new RuntimeException('Akun fixture gagal dibuat: ' . $fixture['key']);
            }
            $newCredentials['accounts'][$fixture['key']] = [
                'username' => $fixture['worker_number'],
                'password' => $password,
            ];
            $created[] = $fixture['key'];
        } elseif ($account['noAnggota'] !== null) {
            throw new RuntimeException(
                'Konflik kepentingan: akun ' . $fixture['worker_number'] . ' memiliki noAnggota. ' .
                'Fixture UAT hanya boleh memakai akun non-anggota.'
            );
        }

        $accountId = (int) $account['idAnggota'];
        ensureVerification($pdo, $accountId, $actorId);
        $employeeId = ensureEmployee($pdo, $accountId, $fixture);
        ensureAssignment($pdo, $employeeId, $scheduleId, $fixture['join_date']);
        ensureRole($pdo, $accountId, $roleIds['employee'], $actorId);
        ensureRole($pdo, $accountId, $roleIds[$fixture['role']], $actorId);
    }

    $pdo->commit();
    writeCredentials($credentialsFile, $newCredentials);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

echo 'Fixture berhasil dipastikan: ' . implode(', ', array_column($fixtures, 'key')) . "\n";
echo 'Akun baru: ' . ($created === [] ? 'tidak ada' : implode(', ', $created)) . "\n";
echo "Kredensial disimpan di luar repository: $credentialsFile\n";
echo "Password tidak ditampilkan.\n";

/** @return array{apply:bool,confirm:?string,credentials_file:?string} */
function parseOptions(array $argv): array
{
    $apply = in_array('--apply', $argv, true);
    $confirm = null;
    $credentialsFile = null;
    foreach ($argv as $argument) {
        if (str_starts_with($argument, '--confirm=')) {
            $confirm = substr($argument, strlen('--confirm='));
        }
        if (str_starts_with($argument, '--credentials-file=')) {
            $credentialsFile = substr($argument, strlen('--credentials-file='));
        }
    }
    return ['apply' => $apply, 'confirm' => $confirm, 'credentials_file' => $credentialsFile];
}

/** @return array{dsn:string,user:string,pass:string,name:string,host:string,port:string} */
function databaseConfig(): array
{
    // The project app defaults to localhost; use the explicit loopback address for CLI tools.
    $host = (string) ($_ENV['DB_HOST'] ?? '127.0.0.1');
    $port = (string) ($_ENV['DB_PORT'] ?? '3306');
    $name = (string) ($_ENV['DB_NAME'] ?? '');
    $user = (string) ($_ENV['DB_USER'] ?? '');
    $pass = (string) ($_ENV['DB_PASS'] ?? '');
    if ($name === '' || $user === '') {
        throw new RuntimeException('DB_NAME dan DB_USER wajib tersedia di .env.');
    }
    return [
        'dsn' => "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        'user' => $user,
        'pass' => $pass,
        'name' => $name,
        'host' => $host,
        'port' => $port,
    ];
}

/** @return list<array{key:string,role:string,name:string,worker_number:string,employee_number:string,email:string,join_date:string}> */
function fixtures(): array
{
    $roles = [
        ['ketua', 'Ketua'],
        ['bendahara', 'Bendahara'],
        ['manager', 'Manager'],
        ['payroll_admin', 'Admin Payroll'],
        ['auditor', 'Auditor'],
        ['employee', 'Karyawan'],
    ];
    $out = [];
    foreach ($roles as [$key, $label]) {
        $suffix = strtoupper(str_replace('_', '-', $key));
        $out[] = [
            'key' => $key,
            'role' => $key,
            'name' => 'UAT ' . $label,
            'worker_number' => 'UAT-' . $suffix,
            'employee_number' => 'UAT-EMP-' . $suffix,
            'email' => 'uat.' . str_replace('_', '.', $key) . '@example.invalid',
            'join_date' => '2026-01-01',
        ];
    }
    return $out;
}

function credentialsFile(string $root, array $options): string
{
    $path = $options['credentials_file']
        ?: ($_ENV['KJPPT_UAT_CREDENTIALS_FILE'] ?? dirname($root, 3) . '/backups/panel.koperasi-ppt.com/99-uat-credentials.json');
    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    $absolute = str_starts_with($path, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:\\\\/', $path) === 1
        ? $path
        : $root . DIRECTORY_SEPARATOR . $path;
    $rootReal = realpath($root);
    $parent = dirname($absolute);
    $parentReal = is_dir($parent) ? realpath($parent) : realpath(dirname($parent));
    if ($rootReal !== false && $parentReal !== false && str_starts_with(strtolower($parentReal), strtolower($rootReal))) {
        throw new RuntimeException('File kredensial harus berada di luar repository.');
    }
    return $absolute;
}

function assertApplyAllowed(array $config, array $options, string $root, string $credentialsFile): void
{
    if ($options['confirm'] !== 'UAT-LOCAL-APPLY') {
        throw new RuntimeException('Apply membutuhkan --confirm=UAT-LOCAL-APPLY.');
    }
    if (!in_array(strtolower($config['host']), ['localhost', '127.0.0.1', '::1'], true)) {
        throw new RuntimeException('Dibatalkan: provisioning UAT hanya boleh ke localhost.');
    }
    $name = strtolower($config['name']);
    if (str_contains($name, 'prod') || str_contains($name, 'production')) {
        throw new RuntimeException('Dibatalkan: nama database terlihat seperti production.');
    }
    if (str_starts_with(strtolower($credentialsFile), strtolower($root))) {
        throw new RuntimeException('File kredensial tidak boleh berada di repository.');
    }
    $parent = dirname($credentialsFile);
    if (!is_dir($parent) && !mkdir($parent, 0777, true) && !is_dir($parent)) {
        throw new RuntimeException('Folder kredensial tidak dapat dibuat.');
    }
    if (!is_writable($parent)) {
        throw new RuntimeException('Folder kredensial tidak dapat ditulis.');
    }
}

function assertSchema(PDO $pdo): void
{
    $tables = ['anggota', 'verifikasi', 'hr_roles', 'hr_employees', 'hr_account_roles', 'hr_employee_assignments', 'hr_work_schedules'];
    foreach ($tables as $table) {
        $statement = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $statement->execute([$table]);
        if ($statement->fetchColumn() === false) {
            throw new RuntimeException("Schema belum siap: tabel $table tidak ditemukan. Jalankan migration HRD terlebih dahulu.");
        }
    }
}

function adminActorId(PDO $pdo): int
{
    $statement = $pdo->prepare("SELECT idAnggota FROM anggota WHERE idAnggota = 1 AND LOWER(level) = 'admin' LIMIT 1");
    $statement->execute();
    $id = $statement->fetchColumn();
    if ($id === false) {
        throw new RuntimeException('Actor Admin idAnggota 1 tidak ditemukan; tidak ada fixture yang dibuat.');
    }
    return (int) $id;
}

/** @return array<string,int> */
function roleIds(PDO $pdo, array $fixtures): array
{
    $codes = array_values(array_unique(array_merge(['employee'], array_column($fixtures, 'role'))));
    $ids = [];
    $statement = $pdo->prepare('SELECT id FROM hr_roles WHERE code = ? AND is_active = 1 AND deleted_at IS NULL LIMIT 1');
    foreach ($codes as $code) {
        $statement->execute([$code]);
        $id = $statement->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Role $code belum tersedia atau sudah diarsipkan.");
        }
        $ids[$code] = (int) $id;
    }
    return $ids;
}

function scheduleId(PDO $pdo): ?int
{
    $statement = $pdo->query("SELECT id FROM hr_work_schedules WHERE code = 'NORMAL-0800' AND active = 1 AND deleted_at IS NULL LIMIT 1");
    $id = $statement->fetchColumn();
    return $id === false ? null : (int) $id;
}

function findAccount(PDO $pdo, string $workerNumber): ?array
{
    $statement = $pdo->prepare('SELECT idAnggota, noAnggota FROM anggota WHERE nomorPekerja = ? LIMIT 1');
    $statement->execute([$workerNumber]);
    $row = $statement->fetch();
    return is_array($row) ? $row : null;
}

function insertAccount(PDO $pdo, array $fixture, string $password): void
{
    $statement = $pdo->prepare(
        'INSERT INTO anggota (noAnggota, nama, email, nomorPekerja, password, level, created_at, updated_at)
         VALUES (NULL, ?, ?, ?, ?, \'Karyawan\', ?, ?)'
    );
    $now = date('Y-m-d H:i:s');
    $statement->execute([
        $fixture['name'],
        $fixture['email'],
        $fixture['worker_number'],
        password_hash($password, PASSWORD_DEFAULT),
        $now,
        $now,
    ]);
}

function ensureVerification(PDO $pdo, int $accountId, int $actorId): void
{
    $statement = $pdo->prepare('SELECT 1 FROM verifikasi WHERE idAnggota = ? LIMIT 1');
    $statement->execute([$accountId]);
    if ($statement->fetchColumn() !== false) return;
    $now = date('Y-m-d H:i:s');
    $insert = $pdo->prepare('INSERT INTO verifikasi (idAnggota, oleh, created_at, updated_at) VALUES (?, ?, ?, ?)');
    $insert->execute([$accountId, $actorId, $now, $now]);
}

function ensureEmployee(PDO $pdo, int $accountId, array $fixture): int
{
    $select = $pdo->prepare('SELECT id, deleted_at FROM hr_employees WHERE idAnggota = ? LIMIT 1');
    $select->execute([$accountId]);
    $row = $select->fetch();
    if (is_array($row)) {
        if ($row['deleted_at'] !== null) {
            throw new RuntimeException('Employee fixture terarsip, pemulihan manual diperlukan: ' . $fixture['key']);
        }
        return (int) $row['id'];
    }
    $insert = $pdo->prepare(
        'INSERT INTO hr_employees (idAnggota, employee_number, employment_type, employment_status, join_date)
         VALUES (?, ?, \'permanent\', \'active\', ?)'
    );
    $insert->execute([$accountId, $fixture['employee_number'], $fixture['join_date']]);
    return (int) $pdo->lastInsertId();
}

function ensureAssignment(PDO $pdo, int $employeeId, ?int $scheduleId, string $joinDate): void
{
    if ($scheduleId === null) return;
    $select = $pdo->prepare(
        'SELECT id FROM hr_employee_assignments WHERE employee_id = ? AND effective_from <= CURRENT_DATE()
         AND (effective_until IS NULL OR effective_until >= CURRENT_DATE()) LIMIT 1'
    );
    $select->execute([$employeeId]);
    if ($select->fetchColumn() !== false) return;
    $insert = $pdo->prepare(
        'INSERT INTO hr_employee_assignments (employee_id, schedule_id, effective_from, employment_type, status)
         VALUES (?, ?, ?, \'permanent\', \'active\')'
    );
    $insert->execute([$employeeId, $scheduleId, $joinDate]);
}

function ensureRole(PDO $pdo, int $accountId, int $roleId, int $actorId): void
{
    $select = $pdo->prepare(
        'SELECT id FROM hr_account_roles WHERE idAnggota = ? AND role_id = ? AND effective_from <= CURRENT_DATE()
         AND (effective_until IS NULL OR effective_until >= CURRENT_DATE()) LIMIT 1'
    );
    $select->execute([$accountId, $roleId]);
    if ($select->fetchColumn() !== false) return;
    $insert = $pdo->prepare(
        'INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
         VALUES (?, ?, CURRENT_DATE(), NULL, ?)'
    );
    $insert->execute([$accountId, $roleId, $actorId]);
}

/** @return array{path:string,sha256:string} */
function createBackup(array $config, string $root): array
{
    $laragonRoot = dirname($root, 3);
    $directory = $_ENV['KJPPT_UAT_BACKUP_DIR'] ?? $laragonRoot . '/backups/panel.koperasi-ppt.com';
    $directory = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $directory);
    if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder backup tidak dapat dibuat.');
    }
    $path = $directory . DIRECTORY_SEPARATOR . '99-uat-fixtures-before-' . date('Ymd-His') . '.sql';
    $dump = findMysqldump();
    $output = fopen($path, 'wb');
    if ($output === false) throw new RuntimeException('File backup tidak dapat dibuat.');
    // Preserve Windows system variables (SystemRoot/WINDIR) required by the MySQL client.
    $environment = getenv();
    if (!is_array($environment)) $environment = [];
    $environment['MYSQL_PWD'] = $config['pass'];
    // Laragon's MySQL listener is IPv6-capable; use its loopback for mysqldump while
    // PDO keeps the explicit IPv4 host used by the application configuration.
    $dumpHost = $config['host'] === '127.0.0.1' ? '::1' : $config['host'];
    $process = proc_open(
        [$dump, '--host=' . $dumpHost, '--port=' . $config['port'], '--user=' . $config['user'], '--single-transaction', '--routines', '--triggers', $config['name']],
        [1 => $output, 2 => ['pipe', 'w']],
        $pipes,
        $root,
        $environment,
        ['bypass_shell' => true]
    );
    if (!is_resource($process)) {
        fclose($output);
        throw new RuntimeException('mysqldump tidak dapat dijalankan.');
    }
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    fclose($output);
    $exitCode = proc_close($process);
    if ($exitCode !== 0) {
        @unlink($path);
        throw new RuntimeException('Backup gagal: ' . trim((string) $error));
    }
    return ['path' => $path, 'sha256' => hash_file('sha256', $path) ?: ''];
}

function findMysqldump(): string
{
    if (!empty($_ENV['KJPPT_MYSQLDUMP']) && is_file($_ENV['KJPPT_MYSQLDUMP'])) return $_ENV['KJPPT_MYSQLDUMP'];
    $candidates = glob('D:/Laragon/bin/mysql/*/bin/mysqldump.exe') ?: [];
    if ($candidates !== []) return $candidates[0];
    return 'mysqldump';
}

/** @return array{accounts:array<string,array{username:string,password:string}>} */
function readCredentials(string $path): array
{
    if (!is_file($path)) return ['accounts' => []];
    $contents = file_get_contents($path);
    $decoded = is_string($contents) ? json_decode($contents, true) : null;
    if (!is_array($decoded) || !isset($decoded['accounts']) || !is_array($decoded['accounts'])) {
        throw new RuntimeException('Format file kredensial UAT tidak valid: ' . $path);
    }
    return ['accounts' => $decoded['accounts']];
}

function writeCredentials(string $path, array $credentials): void
{
    $payload = [
        'generated_at' => date(DATE_ATOM),
        'warning' => 'Kredensial development UAT. Jangan dipindahkan ke repository atau production.',
        'accounts' => $credentials['accounts'],
    ];
    $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($path, $json . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException('File kredensial tidak dapat disimpan di luar repository.');
    }
}

function randomPassword(): string
{
    return 'Uat-' . bin2hex(random_bytes(12)) . '!';
}
