<?php

declare(strict_types=1);

namespace Tests\Router;

use PHPUnit\Framework\TestCase;
use router\Authorization\PermissionEvaluator;

final class PermissionEvaluatorTest extends TestCase
{
    public function testActiveRoleGrantAllowsItsPermission(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->activeAssignment = true;
        $connection->grantedPermissions = ['coop.feature.view'];

        self::assertTrue((new PermissionEvaluator($connection))->allows(42, 'coop.feature.view'));
    }

    public function testActiveRoleWithoutPermissionIsAnExplicitDenial(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->activeAssignment = true;

        self::assertFalse((new PermissionEvaluator($connection))->allows(42, 'coop.feature.view'));
    }

    public function testAccountLevelAdminCannotBypassAnUnregisteredPermission(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->legacyAccount = (object) ['level' => 'Admin', 'noAnggota' => ''];

        self::assertFalse((new PermissionEvaluator($connection))->allows(42, 'coop.feature.unregistered'));
    }

    public function testLegacyZeroIdAdminCannotBypassPermissions(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->zeroIdAdmin = true;

        self::assertFalse((new PermissionEvaluator($connection))->allows(0, 'coop.feature.unregistered'));
    }
}

final class PermissionEvaluatorFakeConnection
{
    public bool $activeAssignment = false;
    public bool $zeroIdAdmin = false;
    public ?object $legacyAccount = null;

    /** @var list<string> */
    public array $grantedPermissions = [];

    /** @return list<object> */
    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'information_schema.columns')) {
            return [(object) ['found' => 1]];
        }
        if (str_contains($sql, 'JOIN hr_superadmin_whitelist')) {
            return [];
        }
        if (str_contains($sql, 'JOIN hr_employees e')) {
            return [];
        }
        if (str_contains($sql, 'JOIN hr_role_permissions rp')) {
            $permission = (string) ($parameters[1] ?? '');
            return in_array($permission, $this->grantedPermissions, true)
                ? [(object) ['id' => 1]]
                : [];
        }
        if (str_contains($sql, 'FROM hr_account_roles ar JOIN hr_roles r')) {
            return $this->activeAssignment ? [(object) ['found' => 1]] : [];
        }
        if (str_contains($sql, "FROM anggota WHERE idAnggota = 0 AND LOWER(level) = 'admin'")) {
            return $this->zeroIdAdmin ? [(object) ['found' => 1]] : [];
        }
        if (str_contains($sql, 'SELECT level, noAnggota FROM anggota WHERE idAnggota = ?')) {
            return $this->legacyAccount === null ? [] : [$this->legacyAccount];
        }

        return [];
    }
}
