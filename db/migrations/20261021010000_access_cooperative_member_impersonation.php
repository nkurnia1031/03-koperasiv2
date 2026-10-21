<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use router\RouteRegistry;

final class AccessCooperativeMemberImpersonation extends AbstractMigration
{
    public function up(): void
    {
        foreach (['hr_roles', 'hr_permissions', 'hr_role_permissions'] as $table) {
            if (!$this->hasTable($table)) {
                throw new RuntimeException('Migration login-as anggota membutuhkan tabel ' . $table . '.');
            }
        }

        $routesPath = dirname(__DIR__, 2) . '/router/routes.php';
        if (!is_file($routesPath)) {
            throw new RuntimeException('Registry route-permission tidak ditemukan: /router/routes.php.');
        }

        $registry = new RouteRegistry(require $routesPath);
        $groups = [
            'coop.member.directory.view' => [
                'routes' => ['Anggota', 'Anggota-Api', 'Master-Anggota'],
                'name' => 'Melihat Daftar Anggota',
                'description' => 'Membuka daftar dan data seluruh anggota untuk pengelolaan koperasi.',
            ],
            'coop.member.impersonate' => [
                'routes' => ['Anggota-Login-As'],
                'name' => 'Login-as Anggota Lokal',
                'description' => 'Mengganti sesi Admin sementara untuk menguji pengalaman anggota pada development lokal.',
            ],
        ];

        foreach ($groups as $permission => $definition) {
            $routes = [];
            foreach ($definition['routes'] as $routeName) {
                $route = $registry->resolve($routeName);
                $expectedMethods = $permission === 'coop.member.impersonate' ? ['POST'] : ['GET'];
                if ($route === null
                    || ($route['permission'] ?? null) !== $permission
                    || ($route['workspace'] ?? null) !== 'cooperative'
                    || ($route['methods'] ?? null) !== $expectedMethods) {
                    throw new RuntimeException('Route permission anggota tidak cocok dengan registry pusat: ' . $routeName);
                }
                $routes[] = $route;
            }

            $risk = $permission === 'coop.member.impersonate' ? 'high' : 'medium';
            $this->execute(
                'INSERT INTO hr_permissions
                    (code,name,description,workspace,module,group_label,risk_level,sort_order,is_system,is_active)
                 VALUES (?,?,?,?,?,?,?,?,1,1)
                 ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),
                    workspace=VALUES(workspace),module=VALUES(module),group_label=VALUES(group_label),
                    risk_level=VALUES(risk_level),sort_order=VALUES(sort_order),is_system=1,is_active=1',
                [
                    $permission,
                    $definition['name'],
                    $definition['description'],
                    'cooperative',
                    'member',
                    'Data Anggota',
                    $risk,
                    100,
                ]
            );

            $defaultRoles = [];
            foreach ($routes as $route) {
                array_push($defaultRoles, ...($route['default_role_codes'] ?? []));
            }
            foreach (array_values(array_unique($defaultRoles)) as $roleCode) {
                $this->execute(
                    'INSERT IGNORE INTO hr_role_permissions (role_id,permission_id)
                     SELECT r.id,p.id FROM hr_roles r CROSS JOIN hr_permissions p
                     WHERE r.code=? AND r.is_active=1 AND r.deleted_at IS NULL
                       AND p.code=? AND p.is_active=1',
                    [(string) $roleCode, $permission]
                );
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Grant Role & Akses dapat sudah diedit; rollback otomatis dapat mencabut grant yang sudah diubah.'
        );
    }
}
