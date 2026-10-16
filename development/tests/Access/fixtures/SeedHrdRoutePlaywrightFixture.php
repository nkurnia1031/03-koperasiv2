<?php

declare(strict_types=1);

use Dotenv\Dotenv;

$root = dirname(__DIR__, 4);
require $root . '/vendor/autoload.php';
Dotenv::createImmutable($root)->safeLoad();

$schema = '';
foreach ($argv as $argument) {
    if (str_starts_with($argument, '--schema=')) {
        $schema = substr($argument, strlen('--schema='));
    }
}
if (!preg_match('/^kjppt_auth_2_member_route_28_test_[a-z0-9_]+$/', $schema)) {
    throw new RuntimeException('Schema harus memakai prefix fixture lokal issue 28.');
}

$host = trim((string) ($_ENV['DB_HOST'] ?? 'localhost'));
$port = trim((string) ($_ENV['DB_PORT'] ?? '3306'));
$sourceSchema = trim((string) ($_ENV['DB_NAME'] ?? ''));
$dbUser = (string) ($_ENV['DB_USER'] ?? '');
$dbPassword = (string) ($_ENV['DB_PASS'] ?? '');
if (!in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)
    || $sourceSchema === ''
    || strcasecmp($sourceSchema, $schema) === 0
    || str_contains(strtolower($sourceSchema), 'prod')
    || str_contains(strtolower($sourceSchema), 'production')
    || $dbUser === ''
) {
    throw new RuntimeException('Seeder hanya dapat memakai schema fixture lokal yang terpisah dari sumber.');
}

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$schema};charset=utf8mb4",
    $dbUser,
    $dbPassword,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
$marker = $pdo->query(
    "SELECT fixture_id, admin_id FROM member_route_fixture_marker"
)->fetchAll();
if (count($marker) !== 1
    || $marker[0]['fixture_id'] !== 'github-issue-28-2026-10-16'
    || (int) $marker[0]['admin_id'] < 1
) {
    throw new RuntimeException('Marker fixture issue 28 tidak valid; tidak ada perubahan dilakukan.');
}

$adminId = (int) $marker[0]['admin_id'];
$roleCode = 'e2e_hrd_dashboard_issue_30';
$roleName = 'Fixture HRD Dashboard Issue 30';
$permissionCode = 'hrd.workspace.access';
$username = 'UT30HRD001';
$accountName = 'UAT HRD Route 30';
$email = 'hrd-route-30@example.invalid';
$credentialsPath = $root . '/development/tests/browser/.auth/hrd-route-30-credentials.json';
$password = bin2hex(random_bytes(18));

$pdo->beginTransaction();
try {
    $roleQuery = $pdo->prepare('SELECT id, name, workspace FROM hr_roles WHERE code = ? LIMIT 1 FOR UPDATE');
    $roleQuery->execute([$roleCode]);
    $role = $roleQuery->fetch();
    if ($role === false) {
        $insertRole = $pdo->prepare(
            'INSERT INTO hr_roles (code, name, workspace, is_system, is_active, deleted_at)
             VALUES (?, ?, ?, 0, 1, NULL)'
        );
        $insertRole->execute([$roleCode, $roleName, 'hrd']);
        $roleId = (int) $pdo->lastInsertId();
    } else {
        if ($role['name'] !== $roleName || $role['workspace'] !== 'hrd') {
            throw new RuntimeException('Role HRD fixture sudah dipakai oleh data lain.');
        }
        $roleId = (int) $role['id'];
        $pdo->prepare('UPDATE hr_roles SET is_active = 1, deleted_at = NULL WHERE id = ?')->execute([$roleId]);
    }

    $permissionQuery = $pdo->prepare(
        'SELECT id FROM hr_permissions WHERE code = ? AND workspace = ? AND is_active = 1 LIMIT 1'
    );
    $permissionQuery->execute([$permissionCode, 'hrd']);
    $permissionId = $permissionQuery->fetchColumn();
    if ($permissionId === false) {
        throw new RuntimeException('Permission route HRD Dashboard belum ada pada fixture.');
    }

    $grantsQuery = $pdo->prepare(
        'SELECT p.code FROM hr_role_permissions rp
         JOIN hr_permissions p ON p.id = rp.permission_id
         WHERE rp.role_id = ? ORDER BY p.code'
    );
    $grantsQuery->execute([$roleId]);
    $grantedCodes = array_column($grantsQuery->fetchAll(), 'code');
    if ($grantedCodes !== [] && $grantedCodes !== [$permissionCode]) {
        throw new RuntimeException('Role HRD fixture memiliki grant di luar skenario yang ditetapkan.');
    }
    if ($grantedCodes === []) {
        $pdo->prepare(
            'INSERT INTO hr_role_permissions (role_id, permission_id, assigned_by) VALUES (?, ?, ?)'
        )->execute([$roleId, (int) $permissionId, $adminId]);
    }

    $accountQuery = $pdo->prepare(
        'SELECT idAnggota, nama, level FROM anggota WHERE nomorPekerja = ? LIMIT 1 FOR UPDATE'
    );
    $accountQuery->execute([$username]);
    $account = $accountQuery->fetch();
    if ($account === false) {
        $insertAccount = $pdo->prepare(
            "INSERT INTO anggota
                (noAnggota, nama, email, nomorPekerja, password, level, login_status, status, created_at)
             VALUES (NULL, ?, ?, ?, ?, 'Karyawan', 'active', 'Aktif', NOW())"
        );
        $insertAccount->execute([$accountName, $email, $username, password_hash($password, PASSWORD_DEFAULT)]);
        $accountId = (int) $pdo->lastInsertId();
    } else {
        if ($account['nama'] !== $accountName || $account['level'] !== 'Karyawan') {
            throw new RuntimeException('Akun HRD fixture sudah dipakai oleh data lain.');
        }
        $accountId = (int) $account['idAnggota'];
        $pdo->prepare(
            "UPDATE anggota SET password = ?, login_status = 'active', status = 'Aktif' WHERE idAnggota = ?"
        )->execute([password_hash($password, PASSWORD_DEFAULT), $accountId]);
    }

    $verifiedQuery = $pdo->prepare('SELECT idAnggota FROM verifikasi WHERE idAnggota = ? LIMIT 1');
    $verifiedQuery->execute([$accountId]);
    if ($verifiedQuery->fetchColumn() === false) {
        $pdo->prepare(
            'INSERT INTO verifikasi (idAnggota, oleh, created_at) VALUES (?, ?, NOW())'
        )->execute([$accountId, $adminId]);
    }

    $employeeQuery = $pdo->prepare(
        'SELECT employee_number, employment_status, deleted_at FROM hr_employees WHERE idAnggota = ? LIMIT 1 FOR UPDATE'
    );
    $employeeQuery->execute([$accountId]);
    $employee = $employeeQuery->fetch();
    if ($employee === false) {
        $pdo->prepare(
            "INSERT INTO hr_employees (idAnggota, employee_number, employment_status, join_date)
             VALUES (?, ?, 'active', CURRENT_DATE())"
        )->execute([$accountId, $username]);
    } elseif ($employee['employee_number'] !== $username
        || $employee['employment_status'] !== 'active'
        || $employee['deleted_at'] !== null
    ) {
        throw new RuntimeException('Profil karyawan HRD fixture tidak cocok atau tidak aktif.');
    }

    $accountRolesQuery = $pdo->prepare(
        'SELECT r.code FROM hr_account_roles ar
         JOIN hr_roles r ON r.id = ar.role_id
         WHERE ar.idAnggota = ? AND ar.effective_from <= CURRENT_DATE()
           AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())
         ORDER BY r.code'
    );
    $accountRolesQuery->execute([$accountId]);
    $accountRoleCodes = array_column($accountRolesQuery->fetchAll(), 'code');
    if ($accountRoleCodes !== [] && $accountRoleCodes !== [$roleCode]) {
        throw new RuntimeException('Akun HRD fixture memiliki role di luar skenario yang ditetapkan.');
    }
    if ($accountRoleCodes === []) {
        $pdo->prepare(
            'INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
             VALUES (?, ?, CURRENT_DATE(), NULL, ?)'
        )->execute([$accountId, $roleId, $adminId]);
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

$directory = dirname($credentialsPath);
if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
    throw new RuntimeException('Folder kredensial fixture tidak dapat disiapkan.');
}
$credentials = [
    'username' => $username,
    'password' => $password,
    'idAnggota' => $accountId,
];
if (file_put_contents(
    $credentialsPath,
    json_encode($credentials, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
    LOCK_EX
) === false) {
    throw new RuntimeException('Kredensial HRD fixture tidak dapat disimpan.');
}

echo "Akun HRD sintetis issue 30 siap; schema={$schema}; grant=hrd.workspace.access; source_rows_copied=no" . PHP_EOL;
