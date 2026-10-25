<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\PermissionCatalog;
use app\Database\DatabaseConfig;
use ParagonIE\EasyDB\EasyDB;
use PDO;
use RuntimeException;
use router\RouteRegistry;

/** Synthetic, versioned SQLite data shared by authorization PHPUnit and E2E tests. */
final class SqliteAuthorizationFixture
{
    public const DYNAMIC_ROLE = 'fixture_dynamic_role';
    public const DYNAMIC_PERMISSION = 'coop.member.directory.view';

    /** @return array{connection:EasyDB,actors:array<string,int>,roles:list<array{code:string,workspace:string}>} */
    public static function create(): array
    {
        $config = DatabaseConfig::fromEnvironment([
            'APP_ENV' => 'testing',
            'DB_DRIVER' => 'sqlite',
            'DB_SQLITE_PATH' => ':memory:',
        ]);
        $pdo = $config->connect();
        $actors = self::install($pdo);

        $connection = new EasyDB(
            $pdo,
            'sqlite',
            [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ]
        );

        return [
            'connection' => $connection,
            'actors' => $actors,
            'roles' => self::roleRows($connection),
        ];
    }

    /** Install the fixture in a new in-memory or disposable SQLite database. @return array<string,int> */
    public static function install(PDO $pdo): array
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new RuntimeException('Authorization fixture only accepts SQLite connections.');
        }
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() !== 0) {
            throw new RuntimeException('Authorization fixture requires a new SQLite database.');
        }

        $schemaPath = __DIR__ . '/fixtures/sqlite-authorization-schema-v1.sql';
        $schema = file_get_contents($schemaPath);
        if (!is_string($schema) || $schema === '') {
            throw new RuntimeException('Versioned SQLite authorization schema is missing.');
        }
        $pdo->exec($schema);
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() !== 1) {
            throw new RuntimeException('SQLite authorization schema version was not installed.');
        }

        $root = dirname(__DIR__, 3);
        $registry = new RouteRegistry(require $root . '/router/routes.php');
        $supplementalPermissions = require $root . '/router/permissions.php';
        $rolePolicy = require __DIR__ . '/fixtures/hrd-route-role-policy.php';
        $hrdRoles = self::hrdSeedRoles($root);
        $hrdRoleCodes = array_keys($hrdRoles);

        $expectedHrdRoleCodes = $rolePolicy['roles'] ?? null;
        if (!is_array($expectedHrdRoleCodes)) {
            throw new RuntimeException('HRD route-role policy must declare its expected role catalog.');
        }
        sort($hrdRoleCodes, SORT_STRING);
        sort($expectedHrdRoleCodes, SORT_STRING);
        if ($hrdRoleCodes !== $expectedHrdRoleCodes) {
            throw new RuntimeException('HRD system-role seeds changed; review the explicit route-role policy.');
        }

        $routePermissions = [];
        $cooperativeRoleCodes = [];
        $cooperativePermissionCodes = [];
        foreach ($registry->all() as $route) {
            if ($route['workspace'] === 'hrd' && $route['permission'] !== 'auth: public') {
                $routePermissions[$route['permission']] = true;
            }
            if ($route['workspace'] === 'cooperative') {
                if ($route['permission'] !== 'auth: public') {
                    $cooperativePermissionCodes[$route['permission']] = true;
                }
                foreach ($route['default_role_codes'] as $roleCode) {
                    $cooperativeRoleCodes[$roleCode] = true;
                }
            }
        }

        foreach ($supplementalPermissions as $permission) {
            if (($permission['workspace'] ?? null) === 'cooperative') {
                $cooperativePermissionCodes[(string) $permission['code']] = true;
            }
            foreach (($permission['default_role_codes'] ?? []) as $roleCode) {
                if (str_starts_with($roleCode, 'cooperative_')) {
                    $cooperativeRoleCodes[$roleCode] = true;
                }
            }
        }

        $permissionRoles = $rolePolicy['permissions'] ?? [];
        foreach (array_keys($routePermissions) as $permissionCode) {
            if (!array_key_exists($permissionCode, $permissionRoles)) {
                throw new RuntimeException('HRD route permission lacks an explicit role policy: ' . $permissionCode);
            }
        }

        $permissions = PermissionCatalog::fromRuntime();
        $insertPermission = $pdo->prepare(
            'INSERT INTO hr_permissions (code, name, description, workspace, is_active) VALUES (?, ?, ?, ?, 1)'
        );
        $permissionIds = [];
        foreach ($permissions as $permission) {
            $insertPermission->execute([
                $permission['code'],
                $permission['name'],
                $permission['description'],
                $permission['workspace'],
            ]);
            $permissionIds[$permission['code']] = (int) $pdo->lastInsertId();
        }

        $roles = [];
        foreach (array_keys($cooperativeRoleCodes) as $roleCode) {
            $roles[$roleCode] = ['workspace' => 'cooperative', 'is_system' => 1];
        }
        foreach ($hrdRoles as $roleCode => $isSystem) {
            $roles[$roleCode] = ['workspace' => 'hrd', 'is_system' => $isSystem];
        }
        $roles[self::DYNAMIC_ROLE] = ['workspace' => 'cooperative', 'is_system' => 0];
        ksort($roles, SORT_STRING);

        $insertRole = $pdo->prepare(
            'INSERT INTO hr_roles (code, name, workspace, is_system, is_active, deleted_at) VALUES (?, ?, ?, ?, 1, NULL)'
        );
        $roleIds = [];
        foreach ($roles as $roleCode => $definition) {
            $insertRole->execute([
                $roleCode,
                ucwords(str_replace('_', ' ', $roleCode)),
                $definition['workspace'],
                $definition['is_system'],
            ]);
            $roleIds[$roleCode] = (int) $pdo->lastInsertId();
        }

        $insertGrant = $pdo->prepare(
            'INSERT OR IGNORE INTO hr_role_permissions (role_id, permission_id, assigned_by) VALUES (?, ?, NULL)'
        );
        $grant = static function (string $roleCode, string $permissionCode) use ($insertGrant, $roleIds, $permissionIds): void {
            if (!isset($roleIds[$roleCode], $permissionIds[$permissionCode])) {
                throw new RuntimeException('Fixture grant refers to an unknown role or permission.');
            }
            $insertGrant->execute([$roleIds[$roleCode], $permissionIds[$permissionCode]]);
        };

        foreach ($registry->all() as $route) {
            if ($route['workspace'] !== 'cooperative'
                || $route['status'] === 'blocked'
                || $route['permission'] === 'auth: public'
            ) {
                continue;
            }
            foreach ($route['default_role_codes'] as $roleCode) {
                $grant($roleCode, $route['permission']);
            }
        }

        foreach ($supplementalPermissions as $permission) {
            foreach (($permission['default_role_codes'] ?? []) as $roleCode) {
                $grant($roleCode, $permission['code']);
            }
        }

        foreach ($permissionRoles as $permissionCode => $roleCodes) {
            if (!is_array($roleCodes)) {
                throw new RuntimeException('Expected role grants must be a list: ' . $permissionCode);
            }
            foreach ($roleCodes as $roleCode) {
                if ($roleCode === 'super_admin' || !in_array($roleCode, $hrdRoleCodes, true)) {
                    throw new RuntimeException('HRD policy contains an unsupported default role: ' . $roleCode);
                }
                $grant($roleCode, $permissionCode);
            }
        }

        // The root router migration gives cooperative administrators the
        // active cooperative catalog, excluding management and bootstrap-only
        // capabilities from the delegable menu/action catalog.
        foreach (array_keys($cooperativePermissionCodes) as $permissionCode) {
            if (!in_array($permissionCode, ['coop.access.manage', 'coop.system.migration', 'coop.member.impersonate'], true)) {
                $grant('cooperative_admin', $permissionCode);
                $grant('cooperative_access_manager', $permissionCode);
            }
        }

        $grant(self::DYNAMIC_ROLE, self::DYNAMIC_PERMISSION);

        return self::seedActors($pdo, $roles, $roleIds);
    }

    /** @return list<array{code:string,workspace:string,is_system:int}> */
    public static function roleRows(EasyDB $connection): array
    {
        $rows = $connection->run('SELECT code, workspace, is_system FROM hr_roles ORDER BY workspace, code');
        return array_map(
            static fn (object $row): array => [
                'code' => (string) $row->code,
                'workspace' => (string) $row->workspace,
                'is_system' => (int) $row->is_system,
            ],
            $rows ?: []
        );
    }

    /** @return array<string,list<string>> */
    public static function hrdRoutePermissionRoles(): array
    {
        $policy = require __DIR__ . '/fixtures/hrd-route-role-policy.php';
        return $policy['permissions'];
    }

    /** @return array<string,list<string>> */
    public static function cooperativeRoutePermissionRoles(): array
    {
        $root = dirname(__DIR__, 3);
        $registry = new RouteRegistry(require $root . '/router/routes.php');
        $supplementalPermissions = require $root . '/router/permissions.php';
        $rolePolicy = [];

        foreach ($registry->all() as $route) {
            if ($route['workspace'] !== 'cooperative' || $route['permission'] === 'auth: public') {
                continue;
            }
            $rolePolicy[$route['permission']] = array_values(array_unique(array_merge(
                $rolePolicy[$route['permission']] ?? [],
                $route['default_role_codes']
            )));
        }

        foreach ($supplementalPermissions as $permission) {
            if (($permission['workspace'] ?? null) !== 'cooperative') {
                continue;
            }
            $code = (string) $permission['code'];
            $rolePolicy[$code] = array_values(array_unique(array_merge(
                $rolePolicy[$code] ?? [],
                $permission['default_role_codes'] ?? []
            )));
        }

        foreach (array_keys($rolePolicy) as $permissionCode) {
            if (!in_array($permissionCode, ['coop.access.manage', 'coop.system.migration', 'coop.member.impersonate'], true)) {
                $rolePolicy[$permissionCode][] = 'cooperative_admin';
                $rolePolicy[$permissionCode][] = 'cooperative_access_manager';
                $rolePolicy[$permissionCode] = array_values(array_unique($rolePolicy[$permissionCode]));
            }
        }

        return $rolePolicy;
    }

    /** @return list<string> */
    private static function hrdSeedRoles(string $root): array
    {
        $seedPath = $root . '/db/migrations/20260810010000_hr_identity_rbac.php';
        $source = file_get_contents($seedPath);
        if (!is_string($source)
            || preg_match('/\$roles\s*=\s*\[(.*?)\];\s*foreach\s*\(\$roles\s+as/s', $source, $matches) !== 1
        ) {
            throw new RuntimeException('Cannot discover HRD system roles from the current seed source.');
        }

        preg_match_all("/\\[\\s*'([a-z0-9_]+)'\\s*,\\s*'[^']+'\\s*,\\s*([01])\\s*\\]/", $matches[1], $roleMatches);
        $roles = [];
        foreach ($roleMatches[1] ?? [] as $index => $code) {
            $roles[$code] = (int) $roleMatches[2][$index];
        }
        if ($roles === []) {
            throw new RuntimeException('HRD role seed source produced no role codes.');
        }

        return $roles;
    }

    /** @param array<string,array{workspace:string,is_system:int}> $roles @param array<string,int> $roleIds
     *  @return array<string,int>
     */
    private static function seedActors(PDO $pdo, array $roles, array $roleIds): array
    {
        $insertAccount = $pdo->prepare(
            'INSERT INTO anggota (idAnggota, noAnggota, nama, nomorPekerja, level, login_status) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insertAssignment = $pdo->prepare(
            'INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by) VALUES (?, ?, ?, NULL, ?)'
        );
        $insertEmployee = $pdo->prepare(
            'INSERT INTO hr_employees (idAnggota, employee_number, employment_status, deleted_at) VALUES (?, ?, ?, NULL)'
        );
        $insertSuperAdmin = $pdo->prepare(
            'INSERT INTO hr_superadmin_whitelist (nomorPekerja, idAnggota, is_active) VALUES (?, ?, 1)'
        );

        $actors = [];
        $accountId = 1000;
        foreach ($roles as $roleCode => $definition) {
            $workerNumber = 'SYNTHETIC-' . strtoupper($roleCode);
            $isCooperative = $definition['workspace'] === 'cooperative';
            $membershipNumber = $isCooperative ? 'SYN-MEMBER-' . strtoupper($roleCode) : null;
            $level = $roleCode === 'cooperative_member' ? 'Anggota' : ($isCooperative ? 'Admin' : 'Karyawan');

            $insertAccount->execute([
                $accountId,
                $membershipNumber,
                'Synthetic ' . ucwords(str_replace('_', ' ', $roleCode)),
                $workerNumber,
                $level,
                'active',
            ]);
            $insertAssignment->execute([$accountId, $roleIds[$roleCode], date('Y-m-d'), $accountId]);

            if (in_array($roleCode, ['employee', 'manager'], true)) {
                $insertEmployee->execute([$accountId, $workerNumber, 'active']);
            }
            if ($roleCode === 'super_admin') {
                $insertSuperAdmin->execute([$workerNumber, $accountId]);
            }

            $actors[$roleCode] = $accountId;
            $accountId++;
        }

        return $actors;
    }
}
