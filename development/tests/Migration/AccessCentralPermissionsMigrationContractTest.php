<?php

declare(strict_types=1);

namespace Tests\Migration;

use PHPUnit\Framework\TestCase;
use router\RouteRegistry;
use ReflectionClass;
use ReflectionMethod;

final class AccessCentralPermissionsMigrationContractTest extends TestCase
{
    public function testRootPermissionMigrationAcceptsCooperativeSupplementalPermissions(): void
    {
        $root = dirname(__DIR__, 3);
        require_once $root . '/db/migrations/20261016010000_access_root_router_permissions.php';

        $migration = (new ReflectionClass('AccessRootRouterPermissions'))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod($migration, 'permissionRows');
        $method->setAccessible(true);
        $rows = $method->invoke(
            $migration,
            (new RouteRegistry(require $root . '/router/routes.php'))->all(),
            require $root . '/router/permissions.php'
        );

        foreach (['coop.workspace.access', 'coop.proxy.view.all', 'coop.shu.view.all', 'coop.savings.view.all'] as $code) {
            self::assertSame('cooperative', $rows[$code]['workspace'], $code);
        }
        foreach ([
            'coop.member.view.all' => 'cooperative',
            'coop.member.profile.manage' => 'cooperative',
            'coop.feedback.respond' => 'cooperative',
            'coop.demo.readiness.view' => 'cooperative',
            'hrd.demo.readiness.view' => 'hrd',
        ] as $code => $workspace) {
            self::assertSame($workspace, $rows[$code]['workspace'], $code);
        }
    }

    public function testUpgradeMigrationUsesConfiguredRoleGrantsAndNonDestructiveRollback(): void
    {
        $root = dirname(__DIR__, 3);
        require_once $root . '/db/migrations/20261016020000_access_central_cooperative_permissions.php';

        $migration = (new ReflectionClass('AccessCentralCooperativePermissions'))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod($migration, 'defaultRoleCodes');
        $method->setAccessible(true);
        $roles = $method->invoke($migration, [
            'default_role_codes' => ['cooperative_admin', 'cooperative_pengawas'],
        ]);

        self::assertSame(['cooperative_admin', 'cooperative_pengawas'], $roles);

        $source = file_get_contents($root . '/db/migrations/20261016020000_access_central_cooperative_permissions.php');
        self::assertIsString($source);
        self::assertStringContainsString('INSERT IGNORE INTO hr_role_permissions', $source);
        self::assertStringContainsString('DELETE rp FROM hr_role_permissions', $source);
        self::assertStringContainsString('rollback otomatis tidak aman', $source);
    }
}
