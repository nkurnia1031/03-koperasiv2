<?php

declare(strict_types=1);

use app\Database\DatabaseConfig;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';

$runId = (string) (getenv('KJPPT_SQLITE_E2E_RUN_ID') ?: '');
$databasePath = (string) (getenv('DB_SQLITE_PATH') ?: '');
if (getenv('KJPPT_SQLITE_E2E') !== '1'
    || getenv('APP_ENV') !== 'testing'
    || getenv('DB_DRIVER') !== 'sqlite'
    || preg_match('/^[a-z0-9-]{1,60}$/', $runId) !== 1
) {
    fwrite(STDERR, "Member fixtures require an explicit isolated SQLite E2E run.\n");
    exit(2);
}

$pdo = DatabaseConfig::fromEnvironment([
    'APP_ENV' => 'testing',
    'DB_DRIVER' => 'sqlite',
    'DB_SQLITE_PATH' => $databasePath,
])->connect();
$version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
$runMarker = $pdo->query('SELECT run_id FROM e2e_run_marker LIMIT 1')->fetchColumn();
if ($version !== 1 || !is_string($runMarker) || !hash_equals($runId, $runMarker)) {
    fwrite(STDERR, "Member fixtures did not match this disposable SQLite run.\n");
    exit(3);
}

$columns = [
    'namaKartu' => 'TEXT NULL',
    'directHire' => 'TEXT NULL',
    'unit' => 'TEXT NULL',
    'bagian' => 'TEXT NULL',
    'pengangkatanKaryawanTetap' => 'DATE NULL',
    'noTelepon' => 'TEXT NULL',
    'email' => 'TEXT NULL',
    'noKTP' => 'TEXT NULL',
    'npwp' => 'TEXT NULL',
    'alamat' => 'TEXT NULL',
    'kelurahan' => 'TEXT NULL',
    'kecamatan' => 'TEXT NULL',
    'kota' => 'TEXT NULL',
    'kodePos' => 'TEXT NULL',
    'namaIbuKandung' => 'TEXT NULL',
    'namaAhliWaris' => 'TEXT NULL',
    'statusPerkawinan' => 'TEXT NULL',
    'statusTempatTinggal' => 'TEXT NULL',
    'jk' => 'TEXT NULL',
    'agama' => 'TEXT NULL',
    'pendidikan' => 'TEXT NULL',
    'tempatLahir' => 'TEXT NULL',
    'tanggalLahir' => 'DATE NULL',
    'tandaTangan' => 'TEXT NULL',
    'foto' => 'TEXT NULL',
    'status' => "TEXT NOT NULL DEFAULT 'Aktif'",
    'simpananPokok' => 'INTEGER NOT NULL DEFAULT 0',
    'saldoAwal' => 'INTEGER NOT NULL DEFAULT 0',
    'modalPenyertaan' => 'INTEGER NOT NULL DEFAULT 0',
    'password' => 'TEXT NULL',
    'created_at' => 'TEXT NULL',
    'updated_at' => 'TEXT NULL',
];
$existingColumns = [];
foreach ($pdo->query('PRAGMA table_info(anggota)')->fetchAll(PDO::FETCH_ASSOC) as $column) {
    $existingColumns[(string) $column['name']] = true;
}
foreach ($columns as $name => $definition) {
    if (!isset($existingColumns[$name])) {
        $pdo->exec('ALTER TABLE anggota ADD COLUMN "' . $name . '" ' . $definition);
    }
}

$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS rekening (
    idRekening INTEGER PRIMARY KEY AUTOINCREMENT,
    idAnggota INTEGER NOT NULL,
    bank TEXT NOT NULL DEFAULT '',
    noRekening TEXT NOT NULL DEFAULT '',
    atasNama TEXT NOT NULL DEFAULT '',
    cabang TEXT NOT NULL DEFAULT '',
    created_at TEXT NULL,
    updated_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS verifikasi (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idAnggota INTEGER NOT NULL,
    oleh INTEGER NULL,
    created_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS simpanan (
    idSimpanan INTEGER PRIMARY KEY AUTOINCREMENT,
    idAnggota INTEGER NOT NULL,
    thn INTEGER NOT NULL DEFAULT 0,
    bln INTEGER NOT NULL DEFAULT 0,
    jumlah INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS shu (
    idShu INTEGER PRIMARY KEY AUTOINCREMENT,
    idAnggota INTEGER NOT NULL,
    tahun INTEGER NOT NULL DEFAULT 0,
    shu INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS log (
    idLog INTEGER PRIMARY KEY AUTOINCREMENT,
    tipe TEXT NOT NULL DEFAULT '',
    entitas TEXT NOT NULL DEFAULT '',
    aksi TEXT NOT NULL DEFAULT '',
    tambahan TEXT NOT NULL DEFAULT '',
    idAnggota INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT ''
);
CREATE TABLE IF NOT EXISTS saran_anggota (
    idSaranAnggota INTEGER PRIMARY KEY AUTOINCREMENT,
    idAnggota INTEGER NOT NULL,
    tanggal TEXT NOT NULL,
    saran TEXT NOT NULL,
    ttdAnggota TEXT NOT NULL,
    tanggapan TEXT NULL,
    idPengurus INTEGER NULL,
    ttdPengurus TEXT NULL,
    fileSurat TEXT NULL
);
CREATE TABLE IF NOT EXISTS umroh_paket (
    idPaketUmroh INTEGER PRIMARY KEY AUTOINCREMENT,
    kodePaket TEXT NOT NULL,
    namaPaket TEXT NOT NULL,
    namaPpiu TEXT NOT NULL DEFAULT '',
    noIzinPpiu TEXT NOT NULL DEFAULT '',
    jenisPaket TEXT NOT NULL DEFAULT '',
    hargaDasar INTEGER NOT NULL,
    uangMukaMinimal INTEGER NOT NULL,
    durasiHari INTEGER NOT NULL DEFAULT 0,
    hotelMakkah TEXT NOT NULL DEFAULT '',
    hotelMadinah TEXT NOT NULL DEFAULT '',
    maskapai TEXT NOT NULL DEFAULT '',
    fasilitas TEXT NOT NULL DEFAULT '',
    deskripsi TEXT NOT NULL DEFAULT '',
    gambar TEXT NULL,
    brosur TEXT NULL,
    status TEXT NOT NULL,
    urutan INTEGER NOT NULL DEFAULT 0,
    deleted_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS umroh_jadwal_keberangkatan (
    idJadwalUmroh INTEGER PRIMARY KEY AUTOINCREMENT,
    idPaketUmroh INTEGER NOT NULL,
    tanggalBerangkat TEXT NOT NULL,
    tanggalPulang TEXT NULL,
    hargaPaket INTEGER NOT NULL DEFAULT 0,
    deadlinePelunasan TEXT NULL,
    kuota INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL,
    deleted_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS umroh_tabungan (
    idTabunganUmroh INTEGER PRIMARY KEY AUTOINCREMENT,
    idAnggota INTEGER NOT NULL,
    idPaketUmroh INTEGER NOT NULL,
    idJadwalUmroh INTEGER NULL,
    jumlahOrang INTEGER NOT NULL,
    targetDana INTEGER NOT NULL,
    uangMuka INTEGER NOT NULL,
    setoranRencanaBulanan INTEGER NOT NULL,
    tanggalMulai TEXT NOT NULL,
    status TEXT NOT NULL,
    catatan TEXT NULL
);
CREATE TABLE IF NOT EXISTS umroh_tabungan_mutasi (
    idMutasiUmroh INTEGER PRIMARY KEY AUTOINCREMENT,
    idTabunganUmroh INTEGER NOT NULL,
    tanggal TEXT NOT NULL,
    tipe TEXT NOT NULL,
    nominal INTEGER NOT NULL,
    keterangan TEXT NULL
);
CREATE TABLE IF NOT EXISTS umroh_tabungan_tiket (
    idTiketUmroh INTEGER PRIMARY KEY AUTOINCREMENT,
    idTabunganUmroh INTEGER NOT NULL,
    idAnggota INTEGER NOT NULL DEFAULT 0,
    nomorTiket TEXT NOT NULL DEFAULT '',
    jenis TEXT NOT NULL DEFAULT '',
    judul TEXT NOT NULL DEFAULT '',
    detail TEXT NOT NULL DEFAULT '',
    status TEXT NOT NULL DEFAULT 'Menunggu Review',
    created_at TEXT NULL,
    updated_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS umroh_tabungan_tiket_pesan (
    idPesanTiketUmroh INTEGER PRIMARY KEY AUTOINCREMENT,
    idTiketUmroh INTEGER NOT NULL,
    pengirimRole TEXT NOT NULL DEFAULT '',
    idPengirim INTEGER NOT NULL DEFAULT 0,
    pesan TEXT NOT NULL DEFAULT '',
    created_at TEXT NULL
);
CREATE TABLE IF NOT EXISTS umroh_tabungan_tiket_audit (
    idAuditTiketUmroh INTEGER PRIMARY KEY AUTOINCREMENT,
    idTiketUmroh INTEGER NOT NULL,
    roleAktor TEXT NOT NULL DEFAULT '',
    idAktor INTEGER NOT NULL DEFAULT 0,
    aksi TEXT NOT NULL DEFAULT '',
    keputusan TEXT NULL,
    statusSebelum TEXT NULL,
    statusSesudah TEXT NULL,
    catatan TEXT NULL,
    created_at TEXT NULL
);
SQL);

$member = $pdo->query(
    "SELECT a.idAnggota, a.noAnggota, a.nama, a.nomorPekerja, a.level, a.login_status
     FROM anggota a
     INNER JOIN hr_account_roles ar ON ar.idAnggota = a.idAnggota
     INNER JOIN hr_roles r ON r.id = ar.role_id
     WHERE r.code = 'cooperative_member'
     ORDER BY a.idAnggota
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);
if (!is_array($member)
    || !is_numeric($member['idAnggota'] ?? null)
    || (int) $member['idAnggota'] <= 0
    || ($member['noAnggota'] ?? null) !== 'SYN-MEMBER-COOPERATIVE_MEMBER'
    || ($member['nama'] ?? null) !== 'Synthetic Cooperative Member'
    || ($member['nomorPekerja'] ?? null) !== 'SYNTHETIC-COOPERATIVE_MEMBER'
    || ($member['level'] ?? null) !== 'Anggota'
    || ($member['login_status'] ?? null) !== 'active'
) {
    fwrite(STDERR, "The synthetic cooperative-member actor is missing.\n");
    exit(4);
}
$memberId = (int) $member['idAnggota'];
$stableRoleStart = $pdo->prepare(
    "UPDATE hr_account_roles SET effective_from = '2000-01-01'
     WHERE idAnggota = ? AND role_id = (SELECT id FROM hr_roles WHERE code = 'cooperative_member')"
);
$stableRoleStart->execute([$memberId]);
$profile = $pdo->prepare(<<<'SQL'
UPDATE anggota SET
    namaKartu = ?, directHire = ?, unit = ?, bagian = ?, pengangkatanKaryawanTetap = ?,
    noTelepon = ?, email = ?, noKTP = ?, npwp = ?, alamat = ?, kelurahan = ?, kecamatan = ?,
    kota = ?, kodePos = ?, namaIbuKandung = ?, namaAhliWaris = ?, statusPerkawinan = ?,
    statusTempatTinggal = ?, jk = ?, agama = ?, pendidikan = ?, tempatLahir = ?, tanggalLahir = ?,
    tandaTangan = NULL, foto = ?, status = 'Aktif', simpananPokok = 500000, saldoAwal = 0,
    modalPenyertaan = 0, created_at = COALESCE(created_at, '2026-01-01 00:00:00')
WHERE idAnggota = ?
SQL);
$profile->execute([
    'Synthetic Member', 'PT KPI', 'Synthetic Unit', 'Synthetic Bagian', '2024-01-01',
    '081200000001', 'synthetic-member@example.invalid', '0000000000000001', '00.000.000.0-000.001',
    'Alamat sintetis', 'Kelurahan Sintetis', 'Kecamatan Sintetis', 'Dumai', '28800',
    'Ibu Sintetis', 'Ahli Waris Sintetis', 'Belum Menikah', 'Milik Sendiri', 'Perempuan',
    'Islam', 'SMA', 'Dumai', '1990-01-01', 'no-img-placeholder.png', $memberId,
]);

$otherMemberId = 900001;
$otherMember = $pdo->prepare(<<<'SQL'
INSERT OR IGNORE INTO anggota (
    idAnggota, noAnggota, nama, nomorPekerja, level, login_status, namaKartu, directHire, unit,
    bagian, noTelepon, email, noKTP, npwp, alamat, kelurahan, kecamatan, kota, kodePos,
    namaIbuKandung, namaAhliWaris, statusPerkawinan, statusTempatTinggal, jk, agama,
    pendidikan, tempatLahir, tanggalLahir, status, simpananPokok, saldoAwal, modalPenyertaan
) VALUES (?, ?, ?, ?, 'Anggota', 'active', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Aktif', 0, 0, 0)
SQL);
$otherMember->execute([
    $otherMemberId, 'SYN-OTHER-MEMBER', 'Synthetic Other Member', 'SYNTHETIC-OTHER-MEMBER',
    'Synthetic Other Member', 'PT KPI', 'Synthetic Unit', 'Synthetic Bagian', '081200000002',
    'synthetic-other@example.invalid', '0000000000000002', '00.000.000.0-000.002',
    'Alamat anggota lain sintetis', 'Kelurahan Sintetis', 'Kecamatan Sintetis', 'Dumai', '28800',
    'Ibu Sintetis', 'Ahli Waris Sintetis', 'Belum Menikah', 'Milik Sendiri', 'Perempuan', 'Islam',
    'SMA', 'Dumai', '1991-01-01',
]);

$account = $pdo->prepare('INSERT OR IGNORE INTO rekening (idAnggota, bank, noRekening, atasNama, cabang) VALUES (?, ?, ?, ?, ?)');
$account->execute([$memberId, 'Bank BCA (Bank Central Asia) (14)', '0000000001', 'Synthetic Member', 'Dumai']);
$account->execute([$otherMemberId, 'Bank BCA (Bank Central Asia) (14)', '0000000002', 'Synthetic Other Member', 'Dumai']);

$suggestion = $pdo->prepare(<<<'SQL'
INSERT OR IGNORE INTO saran_anggota
    (idSaranAnggota, idAnggota, tanggal, saran, ttdAnggota, tanggapan, idPengurus, ttdPengurus)
VALUES (980001, ?, '2026-01-01', 'Synthetic other-member suggestion', 'data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=', NULL, NULL, NULL)
SQL);
$suggestion->execute([$otherMemberId]);

$package = $pdo->prepare(<<<'SQL'
INSERT OR IGNORE INTO umroh_paket
    (idPaketUmroh, kodePaket, namaPaket, namaPpiu, noIzinPpiu, jenisPaket, hargaDasar,
     uangMukaMinimal, durasiHari, status, urutan)
VALUES (1, 'SYN-UMROH-01', 'Synthetic Umroh Package', 'Synthetic Travel', 'SYN-PIU-01',
        'Reguler', 1000000, 100000, 9, 'Aktif', 1)
SQL);
$package->execute();

$otherSavingsPlan = $pdo->prepare(<<<'SQL'
INSERT OR IGNORE INTO umroh_tabungan
    (idTabunganUmroh, idAnggota, idPaketUmroh, idJadwalUmroh, jumlahOrang, targetDana,
     uangMuka, setoranRencanaBulanan, tanggalMulai, status, catatan)
VALUES (990001, 900001, 1, NULL, 1, 1000000, 100000, 37500, '2026-01-01', 'Aktif',
        'Synthetic other-member ownership fixture.')
SQL);
$otherSavingsPlan->execute();

fwrite(STDOUT, json_encode([
    'status' => 'ready',
    'role_code' => 'cooperative_member',
    'actor_id' => $memberId,
    'other_member_id' => $otherMemberId,
    'synthetic_only' => true,
], JSON_UNESCAPED_SLASHES) . PHP_EOL);
