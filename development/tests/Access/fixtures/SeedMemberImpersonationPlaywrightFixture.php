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

$host = strtolower(trim((string) ($_ENV['DB_HOST'] ?? 'localhost')));
$port = trim((string) ($_ENV['DB_PORT'] ?? '3306'));
$sourceSchema = trim((string) ($_ENV['DB_NAME'] ?? ''));
$user = (string) ($_ENV['DB_USER'] ?? '');
$password = (string) ($_ENV['DB_PASS'] ?? '');
if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)
    || $sourceSchema === ''
    || $user === ''
    || str_contains(strtolower($sourceSchema), 'prod')
    || strcasecmp($sourceSchema, $schema) === 0) {
    throw new RuntimeException('Fixture hanya boleh memakai schema target terisolasi dan sumber MySQL lokal non-production.');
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
    'SELECT fixture_id, admin_id, member_id FROM member_route_fixture_marker LIMIT 2'
)->fetchAll();
if (count($marker) !== 1
    || $marker[0]['fixture_id'] !== 'github-issue-28-2026-10-16'
    || (int) $marker[0]['admin_id'] < 1
    || (int) $marker[0]['member_id'] < 1) {
    throw new RuntimeException('Marker fixture dan akun sintetis issue 28 tidak cocok; schema tidak disentuh.');
}
$adminId = (int) $marker[0]['admin_id'];
$memberId = (int) $marker[0]['member_id'];

$memberQuery = $pdo->prepare(
    "SELECT idAnggota FROM anggota
     WHERE idAnggota = ? AND noAnggota = 'UAT-MEMBER-28-001'
       AND level = 'Anggota' AND status = 'Aktif' AND login_status = 'active'"
);
$memberQuery->execute([$memberId]);
if ((int) $memberQuery->fetchColumn() !== $memberId) {
    throw new RuntimeException('Target harus anggota sintetis aktif issue 28; tidak ada perubahan dilakukan.');
}
$verifiedQuery = $pdo->prepare('SELECT 1 FROM verifikasi WHERE idAnggota = ? LIMIT 1');
$verifiedQuery->execute([$memberId]);
if (!$verifiedQuery->fetchColumn()) {
    throw new RuntimeException('Target anggota sintetis harus sudah terverifikasi.');
}

$definitions = require $root . '/router/routes.php';
$supplemental = require $root . '/router/permissions.php';
$permissionCodes = [];
foreach (array_merge($definitions, $supplemental) as $definition) {
    $code = $definition['permission'] ?? $definition['code'] ?? null;
    if (is_string($code)
        && $code !== 'auth: public'
        && in_array('cooperative_member', $definition['default_role_codes'] ?? [], true)) {
        $permissionCodes[$code] = true;
    }
}

$pdo->beginTransaction();
try {
    $roleQuery = $pdo->prepare('SELECT id, workspace FROM hr_roles WHERE code = ? LIMIT 1');
    $roleQuery->execute(['cooperative_member']);
    $role = $roleQuery->fetch();
    if ($role === false) {
        $insertRole = $pdo->prepare(
            'INSERT INTO hr_roles (code, name, workspace, is_system, is_active, deleted_at)
             VALUES (?, ?, ?, 1, 1, NULL)'
        );
        $insertRole->execute(['cooperative_member', 'Fixture Anggota Koperasi', 'cooperative']);
        $roleId = (int) $pdo->lastInsertId();
    } else {
        if ($role['workspace'] !== 'cooperative') {
            throw new RuntimeException('Role cooperative_member fixture memiliki workspace yang tidak sesuai.');
        }
        $roleId = (int) $role['id'];
        $pdo->prepare('UPDATE hr_roles SET is_active = 1, deleted_at = NULL WHERE id = ?')->execute([$roleId]);
    }

    $existingRoles = $pdo->prepare(
        "SELECT DISTINCT r.code
         FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id
         WHERE ar.idAnggota = ? AND r.workspace IN ('cooperative', 'hrd', 'global')
           AND r.is_active = 1 AND (r.deleted_at IS NULL OR r.deleted_at = '0000-00-00 00:00:00')
           AND ar.effective_from <= CURRENT_DATE()
           AND (ar.effective_until IS NULL OR ar.effective_until >= CURRENT_DATE())"
    );
    $existingRoles->execute([$memberId]);
    $existingRoleCodes = $existingRoles->fetchAll(PDO::FETCH_COLUMN);
    if (array_diff($existingRoleCodes, ['cooperative_member']) !== []) {
        throw new RuntimeException('Fixture target memiliki role tambahan; setup tidak mengubah grant tersebut.');
    }

    $permissionGrant = $pdo->prepare(
        'INSERT IGNORE INTO hr_role_permissions (role_id, permission_id)
         SELECT ?, id FROM hr_permissions WHERE code = ? AND is_active = 1'
    );
    $permissionExists = $pdo->prepare('SELECT 1 FROM hr_permissions WHERE code = ? AND is_active = 1 LIMIT 1');
    foreach (array_keys($permissionCodes) as $code) {
        $permissionExists->execute([$code]);
        if (!$permissionExists->fetchColumn()) {
            throw new RuntimeException('Permission fixture tidak tersedia di katalog: ' . $code);
        }
        $permissionGrant->execute([$roleId, $code]);
    }

    $assignment = $pdo->prepare(
        'SELECT id FROM hr_account_roles
         WHERE idAnggota = ? AND role_id = ? AND effective_until IS NULL LIMIT 1'
    );
    $assignment->execute([$memberId, $roleId]);
    if ($assignment->fetchColumn() === false) {
        $pdo->prepare(
            'INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
             VALUES (?, ?, CURRENT_DATE(), NULL, ?)'
        )->execute([$memberId, $roleId, $adminId]);
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

echo "Role koperasi sintetis siap untuk Login-as; schema={$schema}; source_rows_copied=no" . PHP_EOL;
