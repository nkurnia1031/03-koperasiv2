<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$root = dirname(__DIR__, 3);
Dotenv::createImmutable($root)->safeLoad();

$options = parseOptions($argv);
$database = $options['schema'];
if (!preg_match('/^kjppt_auth_2_member_route_28_test_[a-z0-9_]+$/', $database)) {
    throw new RuntimeException('Schema harus memakai prefix khusus fixture issue 28.');
}

$config = databaseConfig();
assertLocalSource($config, $database);
$pdo = new PDO(
    "mysql:host={$config['host']};port={$config['port']};charset=utf8mb4",
    $config['user'],
    $config['pass'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

$sourceTables = sourceTables($pdo, $config['name']);
if (count($sourceTables) < 40) {
    throw new RuntimeException('Schema aplikasi sumber tidak memiliki struktur yang diharapkan.');
}

$quotedDatabase = quoteIdentifier($database);
$schemaExists = schemaExists($pdo, $database);
if ($options['apply'] && $options['confirm'] !== 'UAT-MEMBER-ROUTE-28-APPLY') {
    throw new RuntimeException('Apply membutuhkan --confirm=UAT-MEMBER-ROUTE-28-APPLY.');
}

if (!$schemaExists) {
    if ($options['apply']) {
        $pdo->exec("CREATE DATABASE {$quotedDatabase} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        foreach ($sourceTables as $table) {
            $quotedTable = quoteIdentifier($table);
            $quotedSource = quoteIdentifier($config['name']);
            $pdo->exec("CREATE TABLE {$quotedDatabase}.{$quotedTable} LIKE {$quotedSource}.{$quotedTable}");
        }
        createMarkerTable($pdo, $quotedDatabase);
        $insertMarker = $pdo->prepare(
            "INSERT INTO {$quotedDatabase}.member_route_fixture_marker (fixture_id) VALUES (?)"
        );
        $insertMarker->execute(['github-issue-28-2026-10-16']);
    }
} else {
    assertFixtureMarker($pdo, $quotedDatabase);
    if ($options['apply']) {
        ensureMarkerColumns($pdo, $quotedDatabase);
    }
}

$credentialFile = $root . '/development/tests/browser/.auth/member-route-28-credentials.json';
$marker = fixtureMarker($pdo, $quotedDatabase);
if ($marker !== null && ($marker['admin_id'] !== null || $marker['member_id'] !== null)) {
    assertReusableFixture($pdo, $quotedDatabase, $marker, $credentialFile);
    echo "Fixture issue 28 sudah disiapkan; schema={$database}; table_count=" . count($sourceTables) . "; data sumber disalin=tidak\n";
    exit(0);
}

if (is_file($credentialFile)) {
    throw new RuntimeException('Kredensial fixture ada tetapi marker belum berisi akun; schema tidak disentuh.');
}

if (!$options['apply']) {
    echo "Dry-run: schema={$database}; empty_structure_tables=" . count($sourceTables)
        . '; synthetic_accounts=2; source_rows_copied=no; apply=--apply --confirm=UAT-MEMBER-ROUTE-28-APPLY' . PHP_EOL;
    exit(0);
}

if (is_file($credentialFile)) {
    throw new RuntimeException('File kredensial fixture sudah ada; tidak akan ditimpa.');
}
assertEmptyFixtureSchema($pdo, $quotedDatabase);

$username = 'UT28ADMIN001';
$password = bin2hex(random_bytes(18));
$adminId = null;
$memberId = null;
$credentialCreated = false;
$pdo->beginTransaction();
try {
    $insertAdmin = $pdo->prepare(
        "INSERT INTO {$quotedDatabase}.anggota
            (noAnggota, nama, email, nomorPekerja, password, level, login_status, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, 'active', 'Aktif', NOW())"
    );
    $insertAdmin->execute([
        null,
        'UAT Super Admin Issue 28',
        'admin28@example.invalid',
        $username,
        password_hash($password, PASSWORD_DEFAULT),
        'Admin',
    ]);
    $adminId = (int) $pdo->lastInsertId();

    $insertMember = $pdo->prepare(
        "INSERT INTO {$quotedDatabase}.anggota
            (noAnggota, nama, namaKartu, jk, agama, noKTP, tempatLahir, tanggalLahir,
             alamat, kelurahan, kecamatan, kota, kodePos, noTelepon, email,
             statusTempatTinggal, pendidikan, statusPerkawinan, namaAhliWaris,
             hubunganAhliWaris, npwp, unit, bagian, directHire, nomorPekerja,
             pengangkatanKaryawanTetap, simpananPokok, saldoAwal, modalPenyertaan,
             password, level, login_status, status, namaIbuKandung, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 'Aktif', ?, NOW())"
    );
    $insertMember->execute([
        'UAT-MEMBER-28-001',
        'UAT Member 28',
        'UAT MEMBER 28',
        'Laki-Laki',
        'Islam',
        '0000000000000028',
        'Dumai',
        '1990-01-01',
        'Alamat sintetis untuk Playwright issue 28',
        'UAT',
        'UAT',
        'Dumai',
        '28800',
        '080000000028',
        'member28@example.invalid',
        'Milik sendiri',
        'Sarjana',
        'Belum Menikah',
        'UAT Ahli Waris',
        'Orang Tua',
        '00.000.000.0-000.028',
        'RU II Dumai',
        'UAT',
        'PT KPI',
        'UT28MEMBER001',
        '2020-01-01',
        500000,
        0,
        0,
        password_hash(bin2hex(random_bytes(18)), PASSWORD_DEFAULT),
        'Anggota',
        'UAT Ibu Kandung',
    ]);
    $memberId = (int) $pdo->lastInsertId();

    $verified = $pdo->prepare(
        "INSERT INTO {$quotedDatabase}.verifikasi (idAnggota, oleh, created_at) VALUES (?, ?, NOW())"
    );
    $verified->execute([$adminId, $adminId]);
    $verified->execute([$memberId, $adminId]);

    $rekening = $pdo->prepare(
        "INSERT INTO {$quotedDatabase}.rekening (idAnggota, atasNama, noRekening, bank, cabang)
         VALUES (?, ?, ?, ?, ?)"
    );
    $rekening->execute([$memberId, 'UAT Member 28', 'UAT-REKENING-28', 'Bank UAT', 'Cabang UAT']);

    $whitelist = $pdo->prepare(
        "INSERT INTO {$quotedDatabase}.hr_superadmin_whitelist
            (nomorPekerja, idAnggota, is_active, created_by, created_at)
         VALUES (?, ?, 1, ?, NOW())"
    );
    $whitelist->execute([$username, $adminId, $adminId]);

    $updateMarker = $pdo->prepare(
        "UPDATE {$quotedDatabase}.member_route_fixture_marker SET admin_id = ?, member_id = ? WHERE fixture_id = ?"
    );
    $updateMarker->execute([$adminId, $memberId, 'github-issue-28-2026-10-16']);

    $credentials = [
        'username' => $username,
        'password' => $password,
        'member_id' => $memberId,
    ];
    $file = fopen($credentialFile, 'x');
    if (!is_resource($file)) {
        throw new RuntimeException('File kredensial lokal tidak dapat dibuat.');
    }
    $credentialCreated = true;
    fwrite($file, json_encode($credentials, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
    fclose($file);
    @chmod($credentialFile, 0600);

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($credentialCreated && is_file($credentialFile)) {
        @unlink($credentialFile);
    }
    throw $exception;
}

echo "Fixture issue 28 siap; schema={$database}; admin_id={$adminId}; member_id={$memberId}; source_rows_copied=no" . PHP_EOL;
echo 'Kredensial sintetis disimpan di development/tests/browser/.auth/member-route-28-credentials.json.' . PHP_EOL;

/** @return array{schema:string,apply:bool,confirm:?string} */
function parseOptions(array $argv): array
{
    $schema = '';
    $confirm = null;
    foreach ($argv as $argument) {
        if (str_starts_with($argument, '--schema=')) {
            $schema = substr($argument, strlen('--schema='));
        } elseif (str_starts_with($argument, '--confirm=')) {
            $confirm = substr($argument, strlen('--confirm='));
        }
    }

    return [
        'schema' => $schema,
        'apply' => in_array('--apply', $argv, true),
        'confirm' => $confirm,
    ];
}

/** @return array{host:string,port:string,name:string,user:string,pass:string} */
function databaseConfig(): array
{
    $config = [
        'host' => trim((string) ($_ENV['DB_HOST'] ?? 'localhost')),
        'port' => trim((string) ($_ENV['DB_PORT'] ?? '3306')),
        'name' => trim((string) ($_ENV['DB_NAME'] ?? '')),
        'user' => (string) ($_ENV['DB_USER'] ?? ''),
        'pass' => (string) ($_ENV['DB_PASS'] ?? ''),
    ];
    if ($config['name'] === '' || $config['user'] === '') {
        throw new RuntimeException('DB_NAME dan DB_USER wajib tersedia di .env.');
    }

    return $config;
}

function assertLocalSource(array $config, string $target): void
{
    if (!in_array(strtolower($config['host']), ['localhost', '127.0.0.1', '::1'], true)) {
        throw new RuntimeException('Fixture hanya boleh dibuat di MySQL lokal.');
    }
    $source = strtolower($config['name']);
    if ($source === 'testing_db' || str_contains($source, 'prod') || str_contains($source, 'production')) {
        throw new RuntimeException('Schema sumber tidak diizinkan untuk fixture ini.');
    }
    if (strtolower($config['name']) === strtolower($target)) {
        throw new RuntimeException('Schema fixture tidak boleh sama dengan schema sumber.');
    }
}

/** @return list<string> */
function sourceTables(PDO $pdo, string $source): array
{
    $statement = $pdo->prepare(
        'SELECT table_name FROM information_schema.tables WHERE table_schema = ? AND table_type = ? ORDER BY table_name'
    );
    $statement->execute([$source, 'BASE TABLE']);
    $tables = $statement->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $table)) {
            throw new RuntimeException('Nama tabel sumber tidak dapat digunakan pada cloning schema.');
        }
    }

    return $tables;
}

function schemaExists(PDO $pdo, string $schema): bool
{
    $statement = $pdo->prepare('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?');
    $statement->execute([$schema]);
    return (bool) $statement->fetchColumn();
}

function assertFixtureMarker(PDO $pdo, string $schema): void
{
    $statement = $pdo->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ?'
    );
    $statement->execute([trim($schema, '`'), 'member_route_fixture_marker']);
    if (!$statement->fetchColumn()) {
        throw new RuntimeException('Schema target sudah ada tanpa marker fixture; schema tidak disentuh.');
    }
    $markerRows = $pdo->query("SELECT fixture_id FROM {$schema}.member_route_fixture_marker")
        ->fetchAll(PDO::FETCH_COLUMN);
    if (count($markerRows) !== 1) {
        throw new RuntimeException('Schema harus memiliki tepat satu marker fixture issue 28.');
    }
    $fixtureId = $markerRows[0];
    if ($fixtureId !== 'github-issue-28-2026-10-16') {
        throw new RuntimeException('Marker schema tidak cocok dengan issue 28; schema tidak disentuh.');
    }
}

/** @param array{fixture_id:string,admin_id:?int,member_id:?int} $marker */
function assertReusableFixture(PDO $pdo, string $schema, array $marker, string $credentialFile): void
{
    if ($marker['admin_id'] === null || $marker['member_id'] === null || $marker['admin_id'] < 1 || $marker['member_id'] < 1) {
        throw new RuntimeException('Marker fixture tidak memiliki dua ID akun yang valid.');
    }
    if ($marker['admin_id'] === $marker['member_id']) {
        throw new RuntimeException('ID Admin dan anggota fixture harus berbeda.');
    }
    if (!is_file($credentialFile)) {
        throw new RuntimeException('Fixture sudah ada tetapi kredensial lokalnya tidak tersedia; schema tidak disentuh.');
    }

    try {
        $credentials = json_decode((string) file_get_contents($credentialFile), true, 512, JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        throw new RuntimeException('File kredensial fixture tidak valid; schema tidak disentuh.', 0, $exception);
    }
    if (!is_array($credentials)
        || ($credentials['username'] ?? null) !== 'UT28ADMIN001'
        || (int) ($credentials['member_id'] ?? 0) !== $marker['member_id']
        || !is_string($credentials['password'] ?? null)
        || $credentials['password'] === '') {
        throw new RuntimeException('Identitas kredensial tidak cocok dengan marker fixture; schema tidak disentuh.');
    }

    $accounts = $pdo->prepare(
        "SELECT idAnggota, noAnggota, nomorPekerja, password, level FROM {$schema}.anggota WHERE idAnggota IN (?, ?)"
    );
    $accounts->execute([$marker['admin_id'], $marker['member_id']]);
    $accountsById = [];
    foreach ($accounts->fetchAll() as $account) {
        $accountsById[(int) $account['idAnggota']] = $account;
    }
    $admin = $accountsById[$marker['admin_id']] ?? null;
    $member = $accountsById[$marker['member_id']] ?? null;
    if (!is_array($admin)
        || $admin['nomorPekerja'] !== 'UT28ADMIN001'
        || $admin['level'] !== 'Admin'
        || !password_verify($credentials['password'], (string) $admin['password'])) {
        throw new RuntimeException('Akun Admin fixture tidak cocok dengan kredensial sintetis yang disimpan.');
    }
    $memberMismatches = [];
    if (!is_array($member)) {
        $memberMismatches[] = 'id';
    } else {
        if ($member['noAnggota'] !== 'UAT-MEMBER-28-001') {
            $memberMismatches[] = 'noAnggota';
        }
        if ($member['level'] !== 'Anggota') {
            $memberMismatches[] = 'level';
        }
    }
    if ($memberMismatches !== []) {
        throw new RuntimeException('Akun anggota fixture tidak cocok pada field: ' . implode(', ', $memberMismatches) . '.');
    }

    $whitelist = $pdo->prepare(
        "SELECT COUNT(*) FROM {$schema}.hr_superadmin_whitelist
         WHERE nomorPekerja = ? AND idAnggota = ? AND is_active = 1"
    );
    $whitelist->execute(['UT28ADMIN001', $marker['admin_id']]);
    if ((int) $whitelist->fetchColumn() !== 1) {
        throw new RuntimeException('Grant superadmin sintetis fixture tidak ditemukan atau tidak unik.');
    }
}

function ensureMarkerColumns(PDO $pdo, string $schema): void
{
    $columns = $pdo->query("SHOW COLUMNS FROM {$schema}.member_route_fixture_marker")
        ->fetchAll(PDO::FETCH_COLUMN);
    $missing = [];
    if (!in_array('admin_id', $columns, true)) {
        $missing[] = 'ADD COLUMN admin_id INT UNSIGNED NULL';
    }
    if (!in_array('member_id', $columns, true)) {
        $missing[] = 'ADD COLUMN member_id INT UNSIGNED NULL';
    }
    if ($missing !== []) {
        $pdo->exec("ALTER TABLE {$schema}.member_route_fixture_marker " . implode(', ', $missing));
    }
}

function createMarkerTable(PDO $pdo, string $schema): void
{
    $pdo->exec(
        "CREATE TABLE {$schema}.member_route_fixture_marker (
            fixture_id VARCHAR(100) NOT NULL PRIMARY KEY,
            admin_id INT UNSIGNED NULL,
            member_id INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/** @return array{fixture_id:string,admin_id:?int,member_id:?int}|null */
function fixtureMarker(PDO $pdo, string $schema): ?array
{
    try {
        $columns = $pdo->query("SHOW COLUMNS FROM {$schema}.member_route_fixture_marker")
            ->fetchAll(PDO::FETCH_COLUMN);
        $adminColumn = in_array('admin_id', $columns, true) ? 'admin_id' : 'NULL AS admin_id';
        $memberColumn = in_array('member_id', $columns, true) ? 'member_id' : 'NULL AS member_id';
        $row = $pdo->query(
            "SELECT fixture_id, {$adminColumn}, {$memberColumn} FROM {$schema}.member_route_fixture_marker LIMIT 1"
        )->fetch();
    } catch (Throwable) {
        return null;
    }
    if (!is_array($row)) {
        return null;
    }

    return [
        'fixture_id' => (string) $row['fixture_id'],
        'admin_id' => isset($row['admin_id']) ? (int) $row['admin_id'] : null,
        'member_id' => isset($row['member_id']) ? (int) $row['member_id'] : null,
    ];
}

function assertEmptyFixtureSchema(PDO $pdo, string $schema): void
{
    $tables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = "
        . $pdo->quote(trim($schema, '`')) . " AND table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        if ($table === 'member_route_fixture_marker') {
            continue;
        }
        $quotedTable = quoteIdentifier((string) $table);
        $count = (int) $pdo->query("SELECT COUNT(*) FROM {$schema}.{$quotedTable}")->fetchColumn();
        if ($count !== 0) {
            throw new RuntimeException('Schema fixture tidak kosong; tidak ada record yang ditimpa.');
        }
    }
}

function quoteIdentifier(string $identifier): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $identifier)) {
        throw new RuntimeException('Identifier database di luar scope fixture.');
    }
    return '`' . $identifier . '`';
}
