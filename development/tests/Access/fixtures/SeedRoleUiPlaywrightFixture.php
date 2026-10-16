<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use app\Access\PermissionCatalog;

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
$user = (string) ($_ENV['DB_USER'] ?? '');
$password = (string) ($_ENV['DB_PASS'] ?? '');
if (!in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)
    || $sourceSchema === ''
    || $user === ''
    || str_contains(strtolower($sourceSchema), 'prod')
    || str_contains(strtolower($sourceSchema), 'production')
    || strcasecmp($sourceSchema, $schema) === 0
) {
    throw new RuntimeException('Sumber harus database lokal non-production dan berbeda dari fixture.');
}

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$schema};charset=utf8mb4",
    $user,
    $password,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
$marker = $pdo->query(
    'SELECT fixture_id, admin_id, member_id FROM member_route_fixture_marker'
)->fetchAll();
if (count($marker) !== 1
    || $marker[0]['fixture_id'] !== 'github-issue-28-2026-10-16'
    || (int) $marker[0]['admin_id'] < 1
    || (int) $marker[0]['member_id'] < 1
) {
    throw new RuntimeException('Marker dan akun sintetis fixture issue 28 harus valid; tidak ada perubahan dilakukan.');
}

$adminId = (int) $marker[0]['admin_id'];
$pdo->beginTransaction();
try {
    $permissionUpsert = $pdo->prepare(
        'INSERT INTO hr_permissions
            (code, name, description, workspace, module, group_label, risk_level, sort_order, is_system, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description),
            workspace = VALUES(workspace), module = VALUES(module), group_label = VALUES(group_label),
            risk_level = VALUES(risk_level), sort_order = VALUES(sort_order), is_system = VALUES(is_system),
            is_active = VALUES(is_active)'
    );
    foreach (PermissionCatalog::fromRuntime() as $permission) {
        $permissionUpsert->execute([
            $permission['code'],
            $permission['name'],
            $permission['description'],
            $permission['workspace'],
            $permission['module'],
            $permission['group_label'],
            $permission['risk_level'],
            $permission['sort_order'],
            $permission['is_system'],
            $permission['is_active'],
        ]);
    }

    $superAdmin = $pdo->prepare('SELECT id, name, workspace FROM hr_roles WHERE code = ? LIMIT 1');
    $superAdmin->execute(['super_admin']);
    $superAdminRow = $superAdmin->fetch();
    if ($superAdminRow === false) {
        $insertSuperAdmin = $pdo->prepare(
            'INSERT INTO hr_roles (code, name, workspace, is_system, is_active, deleted_at)
             VALUES (?, ?, ?, 1, 1, NULL)'
        );
        $insertSuperAdmin->execute(['super_admin', 'Fixture Super Admin', 'global']);
        $superAdminId = (int) $pdo->lastInsertId();
    } else {
        if ($superAdminRow['name'] !== 'Fixture Super Admin' || $superAdminRow['workspace'] !== 'global') {
            throw new RuntimeException('Role superadmin fixture tidak cocok; tidak ada perubahan dilakukan.');
        }
        $superAdminId = (int) $superAdminRow['id'];
        $activateSuperAdmin = $pdo->prepare('UPDATE hr_roles SET is_active = 1, deleted_at = NULL WHERE id = ?');
        $activateSuperAdmin->execute([$superAdminId]);
    }

    $grantAllFixturePermissions = $pdo->prepare(
        'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id, assigned_by)
         SELECT ?, id, ? FROM hr_permissions WHERE is_active = 1'
    );
    $grantAllFixturePermissions->execute([$superAdminId, $adminId]);

    $assignment = $pdo->prepare(
        'SELECT id FROM hr_account_roles WHERE idAnggota = ? AND role_id = ? AND effective_until IS NULL LIMIT 1'
    );
    $assignment->execute([$adminId, $superAdminId]);
    if ($assignment->fetchColumn() === false) {
        $assignSuperAdmin = $pdo->prepare(
            'INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
             VALUES (?, ?, CURRENT_DATE(), NULL, ?)'
        );
        $assignSuperAdmin->execute([$adminId, $superAdminId, $adminId]);
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

$code = 'e2e_fixture_cooperative_access';
$name = 'Fixture Role Koperasi';
$existing = $pdo->prepare('SELECT code, name, workspace FROM hr_roles WHERE code = ? LIMIT 1');
$existing->execute([$code]);
$role = $existing->fetch();
if ($role !== false) {
    if ($role['name'] !== $name || $role['workspace'] !== 'cooperative') {
        throw new RuntimeException('Kode fixture role sudah dipakai oleh data lain; tidak ada perubahan dilakukan.');
    }
    $update = $pdo->prepare('UPDATE hr_roles SET is_active = 1, deleted_at = NULL WHERE code = ?');
    $update->execute([$code]);
    echo "Role sintetis fixture issue 29 sudah tersedia; schema={$schema}; source_rows_copied=no" . PHP_EOL;
    exit(0);
}

$insert = $pdo->prepare(
    'INSERT INTO hr_roles (code, name, workspace, is_system, is_active, deleted_at)
     VALUES (?, ?, ?, 0, 1, NULL)'
);
$insert->execute([$code, $name, 'cooperative']);
echo "Role sintetis fixture issue 29 disiapkan; schema={$schema}; source_rows_copied=no" . PHP_EOL;
