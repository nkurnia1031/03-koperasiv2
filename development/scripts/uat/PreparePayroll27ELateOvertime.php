<?php

declare(strict_types=1);

/**
 * Prepare the marked PAYROLL-COMP-27E draft for a late-overtime browser UAT.
 *
 * This temporarily excludes non-UAT active profiles from the global payroll
 * calculator, because a complete run is required before overtime allocation.
 * Run --restore immediately after the browser calculation. Only employee IDs
 * and prior employment statuses are stored in the temporary backup.
 *
 *   php development/scripts/uat/PreparePayroll27ELateOvertime.php --prepare --confirm=PAYROLL-COMP-27E-LATE-OT
 *   php development/scripts/uat/PreparePayroll27ELateOvertime.php --restore --confirm=PAYROLL-COMP-27E-LATE-OT
 */

use Dotenv\Dotenv;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$root = dirname(__DIR__, 3);
Dotenv::createImmutable($root)->safeLoad();

$prepare = in_array('--prepare', $argv, true);
$restore = in_array('--restore', $argv, true);
$confirmed = in_array('--confirm=PAYROLL-COMP-27E-LATE-OT', $argv, true);
if ($prepare === $restore || !$confirmed) {
    throw new RuntimeException('Pilih tepat satu mode dan sertakan token konfirmasi PAYROLL-COMP-27E-LATE-OT.');
}

$host = (string) ($_ENV['DB_HOST'] ?? '127.0.0.1');
$port = (string) ($_ENV['DB_PORT'] ?? '3306');
$database = (string) ($_ENV['DB_NAME'] ?? '');
$user = (string) ($_ENV['DB_USER'] ?? '');
$password = (string) ($_ENV['DB_PASS'] ?? '');
if (!in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)
    || $database === ''
    || $user === ''
    || strtolower($database) === 'testing_db'
    || preg_match('/prod|production/i', $database)
    || in_array(strtolower((string) ($_ENV['APP_ENV'] ?? $_ENV['ENVIRONMENT'] ?? '')), ['prod', 'production'], true)
) {
    throw new RuntimeException('Fixture hanya boleh berjalan pada database development lokal.');
}

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
$backupPath = $root . '/development/Rencana/temp/PAYROLL-COMP-27E-active-status.json';
$periodCode = 'UAT-PAYROLL-COMP-27E-2026-10';
$employeeNumber = 'UAT-EMPLOYEE';

if ($prepare) {
    if (is_file($backupPath)) {
        throw new RuntimeException('Backup isolasi sudah ada. Pulihkan terlebih dahulu sebelum menyiapkan ulang.');
    }

    $pdo->beginTransaction();
    try {
        $periodQuery = $pdo->prepare('SELECT id,code,status,version,attendance_cutoff,start_date,end_date FROM hr_payroll_periods WHERE code=? LIMIT 1 FOR UPDATE');
        $periodQuery->execute([$periodCode]);
        $period = $periodQuery->fetch();
        if (!is_array($period) || $period['status'] !== 'draft'
            || $period['start_date'] > '2026-10-12' || $period['end_date'] < '2026-10-12'
        ) {
            throw new RuntimeException('Periode UAT Oktober harus ada, berstatus draft, dan mencakup 2026-10-12.');
        }

        $targetQuery = $pdo->prepare(
            "SELECT e.id FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota
             WHERE a.nomorPekerja=? AND e.deleted_at IS NULL AND e.employment_status='active' LIMIT 1 FOR UPDATE"
        );
        $targetQuery->execute([$employeeNumber]);
        $targetId = (int) $targetQuery->fetchColumn();
        if ($targetId <= 0) {
            throw new RuntimeException('Karyawan sintetis UAT harus aktif sebelum isolasi payroll.');
        }

        $activeRows = $pdo->query("SELECT id,employment_status FROM hr_employees WHERE deleted_at IS NULL AND employment_status='active' ORDER BY id FOR UPDATE")->fetchAll();
        $statusById = [];
        foreach ($activeRows as $row) {
            $statusById[(string) (int) $row['id']] = (string) $row['employment_status'];
        }
        if (!isset($statusById[(string) $targetId])) {
            throw new RuntimeException('Karyawan sintetis UAT tidak termasuk daftar aktif yang akan dihitung.');
        }

        $backup = [
            'task' => 'PAYROLL-COMP-27E',
            'period_id' => (int) $period['id'],
            'period_code' => $periodCode,
            'target_employee_id' => $targetId,
            'employee_statuses' => $statusById,
        ];
        $directory = dirname($backupPath);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Direktori backup fixture tidak dapat disiapkan.');
        }
        if (file_put_contents($backupPath, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) {
            throw new RuntimeException('Backup isolasi sementara tidak dapat ditulis.');
        }

        $deactivate = $pdo->prepare("UPDATE hr_employees SET employment_status='inactive' WHERE deleted_at IS NULL AND employment_status='active' AND id<>?");
        $deactivate->execute([$targetId]);
        $cutoff = $pdo->prepare('UPDATE hr_payroll_periods SET attendance_cutoff=?,version=version+1 WHERE id=? AND status=\'draft\'');
        $cutoff->execute(['2026-10-12', (int) $period['id']]);
        if ($cutoff->rowCount() !== 1) {
            throw new RuntimeException('Cutoff periode UAT gagal disesuaikan.');
        }
        $pdo->commit();

        echo "UAT siap: satu profil sintetis aktif untuk payroll; profil aktif lain disimpan untuk dipulihkan. Cutoff periode ditetapkan 2026-10-12.\n";
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (is_file($backupPath)) {
            unlink($backupPath);
        }
        throw $exception;
    }

    exit(0);
}

if (!is_file($backupPath)) {
    throw new RuntimeException('Backup isolasi tidak ditemukan; tidak ada status karyawan yang diubah.');
}
$backup = json_decode((string) file_get_contents($backupPath), true);
if (!is_array($backup) || ($backup['task'] ?? '') !== 'PAYROLL-COMP-27E'
    || ($backup['period_code'] ?? '') !== $periodCode
    || !is_array($backup['employee_statuses'] ?? null)
) {
    throw new RuntimeException('Backup isolasi tidak cocok dengan task dan periode UAT.');
}

$pdo->beginTransaction();
try {
    $ids = array_map('intval', array_keys($backup['employee_statuses']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $currentQuery = $pdo->prepare("SELECT id,employment_status,deleted_at FROM hr_employees WHERE id IN ({$placeholders}) FOR UPDATE");
    $currentQuery->execute($ids);
    $currentRows = [];
    foreach ($currentQuery->fetchAll() as $row) {
        $currentRows[(string) (int) $row['id']] = $row;
    }
    if (count($currentRows) !== count($ids)) {
        throw new RuntimeException('Sebagian profil fixture berubah sejak isolasi; pulihkan manual setelah ditinjau.');
    }

    $targetId = (int) $backup['target_employee_id'];
    foreach ($backup['employee_statuses'] as $id => $previousStatus) {
        $row = $currentRows[(string) (int) $id];
        $expectedCurrent = (int) $id === $targetId ? (string) $previousStatus : 'inactive';
        if ($row['deleted_at'] !== null || (string) $row['employment_status'] !== $expectedCurrent) {
            throw new RuntimeException('Profil fixture berubah saat UAT; pemulihan dihentikan agar perubahan lain tidak tertimpa.');
        }
    }

    $restoreStatus = $pdo->prepare('UPDATE hr_employees SET employment_status=? WHERE id=?');
    foreach ($backup['employee_statuses'] as $id => $previousStatus) {
        if ((int) $id !== $targetId) {
            $restoreStatus->execute([(string) $previousStatus, (int) $id]);
        }
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

if (!unlink($backupPath)) {
    throw new RuntimeException('Status karyawan sudah dipulihkan, tetapi file backup sementara masih ada.');
}
echo "Profil aktif non-UAT telah dipulihkan; snapshot payroll sintetis tetap utuh.\n";
