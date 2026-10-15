<?php

declare(strict_types=1);

use Phinx\Db\Adapter\MysqlAdapter;
use Symfony\Component\Console\Output\NullOutput;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

const DATABASE_PREFIX = 'kjppt_surat_kuasa_multirapat_test_pw_';
const FIXTURE_MARKER = 'surat-kuasa-playwright-fixture-v1';
const MIGRATION_VERSION = 20261015010000;

$database = trim((string) getenv('KJPPT_SURAT_KUASA_PLAYWRIGHT_DB'));
if (!preg_match('/^' . preg_quote(DATABASE_PREFIX, '/') . '[a-zA-Z0-9_]+$/', $database)) {
    fwrite(STDERR, "Set KJPPT_SURAT_KUASA_PLAYWRIGHT_DB ke nama schema disposable dengan prefix khusus Surat Kuasa.\n");
    exit(2);
}

$host = trim((string) (getenv('KJPPT_MIGRATION_TEST_DB_HOST') ?: '127.0.0.1'));
$port = (int) (getenv('KJPPT_MIGRATION_TEST_DB_PORT') ?: 3306);
$user = (string) (getenv('KJPPT_MIGRATION_TEST_DB_USER') ?: 'root');
$password = (string) (getenv('KJPPT_MIGRATION_TEST_DB_PASS') ?: '');
$mode = strtolower(trim((string) ($argv[1] ?? 'provision')));

try {
    $server = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $exists = $server->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');
    $exists->execute([$database]);
    $schemaExists = $exists->fetchColumn() !== false;

    if ($mode === 'cleanup') {
        if (!$schemaExists) {
            fwrite(STDOUT, "Schema fixture sudah tidak ada.\n");
            exit(0);
        }
        $connection = new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $user,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $marker = $connection->query("SELECT marker FROM sk_playwright_fixture_guard LIMIT 1")->fetchColumn();
        if ($marker !== FIXTURE_MARKER) {
            fwrite(STDERR, "Cleanup ditolak: penanda schema tidak cocok.\n");
            exit(3);
        }
        $server->exec("DROP DATABASE `{$database}`");
        fwrite(STDOUT, "Schema fixture Surat Kuasa terhapus.\n");
        exit(0);
    }

    if ($mode !== 'provision') {
        fwrite(STDERR, "Mode harus provision atau cleanup.\n");
        exit(2);
    }
    if ($schemaExists) {
        fwrite(STDERR, "Provision ditolak: nama schema sudah dipakai. Pilih nama fixture baru.\n");
        exit(3);
    }

    $server->exec("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    try {
        $connection = new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $user,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $connection->exec("CREATE TABLE sk_playwright_fixture_guard (marker VARCHAR(80) NOT NULL PRIMARY KEY) ENGINE=InnoDB");
        $guard = $connection->prepare('INSERT INTO sk_playwright_fixture_guard (marker) VALUES (?)');
        $guard->execute([FIXTURE_MARKER]);
        $connection->exec("CREATE TABLE anggota (idAnggota BIGINT UNSIGNED NOT NULL PRIMARY KEY,nama VARCHAR(120) NOT NULL,noAnggota VARCHAR(40) NULL,nomorPekerja VARCHAR(40) NULL,bagian VARCHAR(120) NULL,alamat VARCHAR(255) NULL,tandaTangan LONGTEXT NULL,status VARCHAR(24) NOT NULL,level VARCHAR(32) NOT NULL,kodePos VARCHAR(10) NULL,noKTP VARCHAR(24) NULL,email VARCHAR(255) NULL,npwp VARCHAR(40) NULL,password VARCHAR(255) NULL,saldoAwal DECIMAL(18,2) NOT NULL DEFAULT 0,simpananPokok DECIMAL(18,2) NOT NULL DEFAULT 0,modalPenyertaan DECIMAL(18,2) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $connection->exec("CREATE TABLE hr_superadmin_whitelist (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,nomorPekerja VARCHAR(40) NOT NULL,idAnggota BIGINT UNSIGNED NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,KEY idx_pw_superadmin_worker (nomorPekerja),KEY idx_pw_superadmin_member (idAnggota)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $connection->exec("CREATE TABLE verifikasi (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,idAnggota BIGINT UNSIGNED NOT NULL,KEY idx_pw_verifikasi_member (idAnggota)) ENGINE=InnoDB");
        $connection->exec("CREATE TABLE surat_kuasa (idAnggota BIGINT UNSIGNED NOT NULL PRIMARY KEY,created_at DATETIME NOT NULL,ttd LONGTEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $members = [
            [1, 'QA Member 001', 'QA-001', 'QA-WORKER-001', 'QA Unit', 'Synthetic Address', 'qa-signature-001', 'Aktif', 'Anggota'],
            [2, 'QA Member 002', 'QA-002', 'QA-WORKER-002', 'QA Unit', 'Synthetic Address', 'qa-signature-002', 'Aktif', 'Anggota'],
            [3, 'QA Member 003', 'QA-003', 'QA-WORKER-003', 'QA Unit', 'Synthetic Address', 'qa-signature-003', 'Aktif', 'Anggota'],
            [4, 'QA Member 004', 'QA-004', 'QA-WORKER-004', 'QA Unit', 'Synthetic Address', 'qa-signature-004', 'Aktif', 'Anggota'],
            [5, 'QA Legacy Signer', 'QA-005', 'QA-WORKER-005', 'QA Unit', 'Synthetic Address', 'qa-signature-005', 'Pensiun', 'Anggota'],
            [6, 'QA Member Outside Cohort', 'QA-006', 'QA-WORKER-006', 'QA Unit', 'Synthetic Address', 'qa-signature-006', 'Aktif', 'Anggota'],
            [7, 'QA Management', 'QA-007', 'QA-WORKER-007', 'QA Unit', 'Synthetic Address', 'qa-signature-007', 'Aktif', 'Manajemen'],
            [90, 'QA Admin Actor', 'QA-ADMIN', 'QA-ADMIN', 'QA Unit', 'Synthetic Address', 'qa-signature-admin', 'Aktif', 'Admin'],
            [0, 'QA Superadmin Actor', 'QA-SUPERADMIN', 'QA-SUPERADMIN', 'QA Unit', 'Synthetic Address', 'qa-signature-superadmin', 'Aktif', 'SuperAdmin'],
        ];
        $memberInsert = $connection->prepare('INSERT INTO anggota (idAnggota,nama,noAnggota,nomorPekerja,bagian,alamat,tandaTangan,status,level) VALUES (?,?,?,?,?,?,?,?,?)');
        foreach ($members as $member) {
            $memberInsert->execute($member);
        }
        $connection->exec("INSERT INTO hr_superadmin_whitelist (nomorPekerja,idAnggota,is_active) VALUES ('QA-SUPERADMIN',0,1)");
        $connection->exec('INSERT INTO verifikasi (idAnggota) VALUES (1),(2),(3),(4),(5),(7)');
        $connection->exec("INSERT INTO surat_kuasa (idAnggota,created_at,ttd) VALUES (5,'2025-01-02 09:00:00','qa-signature-005')");

        require_once dirname(__DIR__, 3) . '/db/migrations/' . MIGRATION_VERSION . '_surat_kuasa_multi_meeting_foundation.php';
        $adapter = new MysqlAdapter(['connection' => $connection, 'name' => $database]);
        $migration = new SuratKuasaMultiMeetingFoundation('surat_kuasa_playwright_fixture', MIGRATION_VERSION);
        $migration->setAdapter($adapter);
        $migration->setOutput(new NullOutput());
        $migration->up();
    } catch (Throwable $exception) {
        $server->exec("DROP DATABASE `{$database}`");
        throw $exception;
    }

    fwrite(STDOUT, "Schema fixture Surat Kuasa siap untuk Playwright.\n");
} catch (Throwable) {
    fwrite(STDERR, "Fixture gagal disiapkan atau dibersihkan; detail koneksi/database disembunyikan.\n");
    exit(1);
}
