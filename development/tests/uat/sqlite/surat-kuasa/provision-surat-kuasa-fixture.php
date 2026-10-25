<?php

declare(strict_types=1);

use app\Database\DatabaseConfig;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';

$runId = (string) (getenv('KJPPT_SQLITE_E2E_RUN_ID') ?: '');
$runDirectoryValue = (string) (getenv('KJPPT_SQLITE_E2E_RUN_DIR') ?: '');
$databasePathValue = (string) (getenv('DB_SQLITE_PATH') ?: '');
$temporaryRoot = realpath(sys_get_temp_dir());
$runDirectory = $runDirectoryValue === '' ? false : realpath($runDirectoryValue);
$databasePath = $databasePathValue === '' ? false : realpath($databasePathValue);

if (getenv('KJPPT_SQLITE_E2E') !== '1'
    || getenv('APP_ENV') !== 'testing'
    || getenv('DB_DRIVER') !== 'sqlite'
    || preg_match('/^[a-z0-9-]{1,60}$/', $runId) !== 1
    || $temporaryRoot === false
    || $runDirectory === false
    || $databasePath === false
    || dirname($runDirectory) !== $temporaryRoot
    || !str_starts_with(basename($runDirectory), 'kjppt-sqlite-e2e-')
    || dirname($databasePath) !== $runDirectory
    || basename($databasePath) !== 'authorization.sqlite'
) {
    fwrite(STDERR, "Surat Kuasa fixture requires the dedicated disposable SQLite E2E runtime.\n");
    exit(2);
}

$config = DatabaseConfig::fromEnvironment([
    'APP_ENV' => 'testing',
    'DB_DRIVER' => 'sqlite',
    'DB_SQLITE_PATH' => $databasePath,
]);
$pdo = $config->connect();
$schemaVersion = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
$storedRunId = (string) $pdo->query('SELECT run_id FROM e2e_run_marker LIMIT 1')->fetchColumn();
if ($schemaVersion !== 1 || !hash_equals($runId, $storedRunId)) {
    fwrite(STDERR, "Surat Kuasa fixture does not match the active disposable SQLite run.\n");
    exit(3);
}

$adminQuery = $pdo->prepare(
    "SELECT a.idAnggota
     FROM anggota a
     INNER JOIN hr_account_roles ar ON ar.idAnggota=a.idAnggota
     INNER JOIN hr_roles r ON r.id=ar.role_id
     WHERE r.code='cooperative_admin' AND a.nomorPekerja LIKE 'SYNTHETIC-%'
     ORDER BY a.idAnggota LIMIT 1"
);
$adminQuery->execute();
$adminId = (int) $adminQuery->fetchColumn();
if ($adminId <= 0) {
    fwrite(STDERR, "A synthetic cooperative Admin actor is required for the Surat Kuasa fixture.\n");
    exit(4);
}

$memberQuery = $pdo->prepare(
    "SELECT a.idAnggota
     FROM anggota a
     INNER JOIN hr_account_roles ar ON ar.idAnggota=a.idAnggota
     INNER JOIN hr_roles r ON r.id=ar.role_id
     WHERE r.code='cooperative_member' AND r.is_active=1 AND r.deleted_at IS NULL
       AND a.login_status='active' AND a.nomorPekerja LIKE 'SYNTHETIC-%'
       AND date(ar.effective_from) <= CURRENT_DATE
       AND (ar.effective_until IS NULL OR date(ar.effective_until) >= CURRENT_DATE)
     ORDER BY a.idAnggota LIMIT 1"
);
$memberQuery->execute();
$fixtureMemberId = (int) $memberQuery->fetchColumn();
if ($fixtureMemberId <= 0) {
    fwrite(STDERR, "A synthetic cooperative member actor is required for the Surat Kuasa fixture.\n");
    exit(5);
}
$syntheticIdBase = (int) $pdo->query('SELECT COALESCE(MAX(idAnggota),0) FROM anggota')->fetchColumn() + 100;
$fixtureNow = new DateTimeImmutable();
$fixtureYear = (int) $fixtureNow->format('Y');
$fixtureMonth = (int) $fixtureNow->format('m');
$fixtureTimestamp = $fixtureNow->format('Y-m-d H:i:s');
$letterheadSnapshot = [
    'cooperative_name' => "KOPERASI JASA\nPEKERJA PUTRI TUJUH",
    'address_line' => 'ALAMAT : JL. CILACAP BUKIT DATUK – DUMAI 28825, Telp. 443369, 443398 Facs. 0765-31532 Website: https://koperasi-ppt.com/ | Email: kop-ppt@yahoo.com',
    'left_logo' => 'data:image/png;base64,' . base64_encode((string) file_get_contents($root . '/upload/koperasi.png')),
    'right_logo' => 'data:image/png;base64,' . base64_encode((string) file_get_contents($root . '/upload/logo2.png')),
];
$letterheadSnapshotJson = json_encode($letterheadSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$letterheadSnapshotKey = hash('sha256', $letterheadSnapshotJson);

$pdo->exec(<<<'SQL'
CREATE TABLE sk_meeting_types (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    archived_at TEXT NULL,
    created_by INTEGER NOT NULL,
    updated_by INTEGER NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE TABLE sk_campaigns (
    id INTEGER PRIMARY KEY,
    meeting_type_id INTEGER NOT NULL,
    campaign_year INTEGER NOT NULL,
    letter_title TEXT NOT NULL,
    letter_body TEXT NOT NULL,
    status TEXT NOT NULL,
    source TEXT NOT NULL,
    cohort_snapshot_at TEXT NOT NULL,
    created_by INTEGER NOT NULL,
    updated_by INTEGER NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    archived_at TEXT NULL
);
CREATE TABLE sk_campaign_members (
    campaign_id INTEGER NOT NULL,
    idAnggota INTEGER NOT NULL,
    status TEXT NOT NULL,
    snapshotted_at TEXT NOT NULL,
    PRIMARY KEY (campaign_id, idAnggota)
);
CREATE TABLE sk_annual_sequences (
    approval_year INTEGER PRIMARY KEY,
    last_serial INTEGER NOT NULL DEFAULT 0,
    updated_at TEXT NOT NULL
);
CREATE TABLE sk_approval_letterhead_snapshots (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    snapshot_key TEXT NOT NULL UNIQUE,
    snapshot_json TEXT NOT NULL,
    created_at TEXT NOT NULL
);
CREATE TABLE sk_approvals (
    id INTEGER PRIMARY KEY,
    campaign_id INTEGER NOT NULL,
    idAnggota INTEGER NOT NULL,
    approval_no TEXT NOT NULL,
    approved_at TEXT NOT NULL,
    actor_id INTEGER NOT NULL,
    document_snapshot TEXT NOT NULL,
    member_snapshot TEXT NOT NULL,
    signature_snapshot TEXT NOT NULL,
    letterhead_snapshot_id INTEGER NOT NULL,
    is_legacy INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL,
    revoked_at TEXT NULL,
    revoked_by INTEGER NULL,
    revocation_reason TEXT NULL
);
CREATE UNIQUE INDEX uq_sk_active_approval_number ON sk_approvals(approval_no) WHERE revoked_at IS NULL;
CREATE UNIQUE INDEX uq_sk_active_approval_campaign_member ON sk_approvals(campaign_id,idAnggota) WHERE revoked_at IS NULL;
CREATE TABLE sk_campaign_audits (
    id INTEGER PRIMARY KEY,
    campaign_id INTEGER NOT NULL,
    actor_id INTEGER NOT NULL,
    event_type TEXT NOT NULL,
    changes_payload TEXT NOT NULL,
    created_at TEXT NOT NULL
);
SQL);

$letterheadInsert = $pdo->prepare('INSERT INTO sk_approval_letterhead_snapshots (id,snapshot_key,snapshot_json,created_at) VALUES (1,?,?,?)');
$letterheadInsert->execute([$letterheadSnapshotKey, $letterheadSnapshotJson, $fixtureTimestamp]);

$sequenceInsert = $pdo->prepare('INSERT INTO sk_annual_sequences (approval_year,last_serial,updated_at) VALUES (?,4,?)');
$sequenceInsert->execute([$fixtureYear, $fixtureTimestamp]);

$meetingTypeInsert = $pdo->prepare(
    'INSERT INTO sk_meeting_types (id,name,created_by,updated_by,created_at,updated_at) VALUES (?,?,?,?,?,?)'
);
foreach ([
    1 => 'Rapat Anggota Tahunan',
    2 => 'Rapat Anggota Rencana Kerja dan Rencana Anggaran Pendapatan dan Belanja Koperasi',
    3 => 'Rapat Anggota Khusus',
    4 => 'Rapat Anggota Luar Biasa',
] as $id => $name) {
    $meetingTypeInsert->execute([$id, $name, $adminId, $adminId, $fixtureTimestamp, $fixtureTimestamp]);
}

$campaignId = 804020;
$campaignInsert = $pdo->prepare(
    'INSERT INTO sk_campaigns (id,meeting_type_id,campaign_year,letter_title,letter_body,status,source,cohort_snapshot_at,created_by,updated_by,created_at,updated_at,archived_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NULL)'
);
$campaignInsert->execute([
    $campaignId,
    3,
    $fixtureYear,
    'SURAT KUASA',
    'Saya menyetujui keputusan {{meeting_name}} tahun buku {{campaign_year}}.',
    'open',
    'synthetic_fixture',
    $fixtureTimestamp,
    $adminId,
    $adminId,
    $fixtureTimestamp,
    $fixtureTimestamp,
]);

$memberInsert = $pdo->prepare(
    'INSERT INTO sk_campaign_members (campaign_id,idAnggota,status,snapshotted_at) VALUES (?,?,?,?)'
);
$approvalInsert = $pdo->prepare(
    'INSERT INTO sk_approvals (id,campaign_id,idAnggota,approval_no,approved_at,actor_id,document_snapshot,member_snapshot,signature_snapshot,letterhead_snapshot_id,is_legacy,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,0,?)'
);
$signature = 'data:image/svg+xml;charset=utf-8,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="36" viewBox="0 0 120 36"><path d="M4 27 C18 3 28 34 40 15 S65 24 80 8 S100 28 116 9" fill="none" stroke="#111" stroke-width="2"/></svg>'
);
$profileSignature = $pdo->prepare('UPDATE anggota SET tandaTangan=? WHERE idAnggota=? AND nomorPekerja LIKE ?');
$profileSignature->execute([$signature, $fixtureMemberId, 'SYNTHETIC-%']);
for ($index = 1; $index <= 5; $index++) {
    $memberId = $index === 1 ? $fixtureMemberId : $syntheticIdBase + $index;
    $approved = $index <= 4;
    $memberInsert->execute([
        $campaignId,
        $memberId,
        $approved ? 'approved' : 'pending',
        $fixtureTimestamp,
    ]);

    if (!$approved) {
        continue;
    }

    $approvalNumber = sprintf('%03d/SK-A/%02d/%04d', $index, $fixtureMonth, $fixtureYear);
    $approvedAt = $fixtureNow->setTime(17, 10 + $index)->format('Y-m-d H:i:s');
    $memberSnapshot = [
        'idAnggota' => $memberId,
        'nama' => sprintf('Anggota Uji %02d', $index),
        'noAnggota' => sprintf('SYN-KJ-%04d', $index),
        'nomorPekerja' => sprintf('SYNTHETIC-WORKER-%04d', $index),
        'bagian' => 'Unit Uji',
        'alamat' => sprintf('Alamat Uji %02d', $index),
    ];
    $documentSnapshot = [
        'letter_title' => 'SURAT KUASA',
        'meeting_name' => 'Rapat Anggota Khusus',
        'campaign_year' => $fixtureYear,
        'letter_body_template' => 'Saya menyetujui keputusan {{meeting_name}} tahun buku {{campaign_year}}.',
        'letter_body' => sprintf('Saya menyetujui keputusan Rapat Anggota Khusus tahun buku %d.', $fixtureYear),
        'approval_no' => $approvalNumber,
        'approved_at' => $approvedAt,
        'legacy' => false,
    ];
    $approvalInsert->execute([
        91000 + $index,
        $campaignId,
        $memberId,
        $approvalNumber,
        $approvedAt,
        $memberId,
        json_encode($documentSnapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        json_encode($memberSnapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        $signature,
        1,
        $approvedAt,
    ]);
}

$partialCampaignId = 804021;
$campaignInsert->execute([
    $partialCampaignId,
    4,
    $fixtureYear,
    'SURAT KUASA',
    '',
    'archived',
    'synthetic_incomplete_snapshot_fixture',
    $fixtureTimestamp,
    $adminId,
    $adminId,
    $fixtureTimestamp,
    $fixtureTimestamp,
]);
$partialLetterheadId = (int) $pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM sk_approval_letterhead_snapshots')->fetchColumn();
$partialLetterheadInsert = $pdo->prepare(
    'INSERT INTO sk_approval_letterhead_snapshots (id,snapshot_key,snapshot_json,created_at) VALUES (?,?,?,?)'
);
$partialLetterheadInsert->execute([
    $partialLetterheadId,
    hash('sha256', 'synthetic-incomplete-letterhead'),
    '{}',
    $fixtureTimestamp,
]);
$partialApprovalNo = sprintf('005/SK-A/%02d/%04d', $fixtureMonth, $fixtureYear);
$approvalInsert->execute([
    91005,
    $partialCampaignId,
    $fixtureMemberId,
    $partialApprovalNo,
    $fixtureTimestamp,
    $fixtureMemberId,
    '{}',
    '{}',
    '',
    $partialLetterheadId,
    $fixtureTimestamp,
]);

$pdo->exec("UPDATE sk_campaigns SET letter_body='Isi campaign yang berubah setelah approval.' WHERE id={$campaignId}");
$pdo->exec("UPDATE anggota SET nama='Profil berubah setelah approval',alamat='Alamat profil terbaru' WHERE nomorPekerja LIKE 'SYNTHETIC-WORKER-%'");

fwrite(STDOUT, json_encode([
    'status' => 'ready',
    'synthetic_only' => true,
    'campaign_id' => $campaignId,
    'partial_campaign_id' => $partialCampaignId,
    'member_id' => $fixtureMemberId,
    'partial_approval_id' => 91005,
    'partial_approval_no' => $partialApprovalNo,
    'campaign_year' => $fixtureYear,
    'approval_period' => sprintf('%02d/%04d', $fixtureMonth, $fixtureYear),
    'approved_count' => 4,
    'cohort_count' => 5,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
