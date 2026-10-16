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

    public function testLegacyAdminLevelCannotGrantPermissionWithoutAnAccountRoleAssignment(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->legacyAccount = (object) ['level' => 'Admin', 'noAnggota' => ''];
        $connection->grantedPermissions = ['coop.feature.view'];

        self::assertFalse((new PermissionEvaluator($connection))->allows(42, 'coop.feature.view'));
    }

    public function testLegacyZeroIdAdminCannotBypassPermissions(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->zeroIdAdmin = true;

        self::assertFalse((new PermissionEvaluator($connection))->allows(0, 'coop.feature.unregistered'));
    }

    public function testWhitelistedZeroIdSuperAdminUsesCentralPermissionBypass(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->superAdmin = true;

        self::assertTrue((new PermissionEvaluator($connection))->allows(0, 'coop.feature.unregistered'));
    }

    public function testSuperAdminStillRespectsSeparatedEmployeeHrisStatus(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->superAdmin = true;
        $connection->separatedEmployee = true;

        self::assertFalse((new PermissionEvaluator($connection))->allows(42, 'hrd.employee.manage'));
        self::assertTrue((new PermissionEvaluator($connection))->allows(42, 'coop.members.view'));
    }

    public function testActiveRoleAuthorizationIsResolvedCentrally(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->assignedRoles = ['bendahara'];

        $evaluator = new PermissionEvaluator($connection);
        self::assertTrue($evaluator->allowsRole(42, 'bendahara'));
        self::assertFalse($evaluator->allowsRole(42, 'ketua'));
    }

    public function testActorCanHaveMultipleActiveWorkflowRoles(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->assignedRoles = ['bendahara', 'manager'];
        $evaluator = new PermissionEvaluator($connection);

        self::assertSame(['bendahara', 'manager'], $evaluator->roleCodesForActor(42));
        self::assertTrue($evaluator->allowsRole(42, 'bendahara'));
        self::assertTrue($evaluator->allowsRole(42, 'manager'));
    }

    public function testSuperAdminCanActForConfiguredWorkflowRole(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->superAdmin = true;

        self::assertTrue((new PermissionEvaluator($connection))->allowsRole(42, 'bendahara'));
    }

    public function testSeparatedSuperAdminCannotUseHrdWorkflowRoleAuthorization(): void
    {
        $connection = new PermissionEvaluatorFakeConnection();
        $connection->superAdmin = true;
        $connection->separatedEmployee = true;

        self::assertFalse((new PermissionEvaluator($connection))->allowsRole(42, 'bendahara'));
    }
}

final class PermissionEvaluatorFakeConnection
{
    public bool $activeAssignment = false;
    public bool $zeroIdAdmin = false;
    public bool $superAdmin = false;
    public bool $separatedEmployee = false;
    public ?object $legacyAccount = null;

    /** @var list<string> */
    public array $assignedRoles = [];

    /** @var list<string> */
    public array $grantedPermissions = [];

    /** @return list<object> */
    public function run(string $sql, mixed ...$parameters): array
    {
        if (str_contains($sql, 'information_schema.columns')) {
            return [(object) ['found' => 1]];
        }
        if (str_contains($sql, 'JOIN hr_superadmin_whitelist')) {
            return $this->superAdmin ? [(object) ['found' => 1]] : [];
        }
        if (str_contains($sql, 'JOIN hr_employees e')) {
            return $this->separatedEmployee
                && (in_array('hrd.employee.manage', $parameters, true) || in_array('hrd.workflow.manage', $parameters, true))
                ? [(object) ['found' => 1]]
                : [];
        }
        if (str_contains($sql, 'FROM hr_account_roles ar') && str_contains($sql, 'JOIN hr_role_permissions rp')) {
            $permission = (string) ($parameters[1] ?? '');
            return $this->activeAssignment && in_array($permission, $this->grantedPermissions, true)
                ? [(object) ['id' => 1]]
                : [];
        }
        if (str_contains($sql, 'FROM hr_account_roles ar') && str_contains($sql, 'JOIN hr_roles r')) {
            if (str_contains($sql, 'SELECT r.code')) {
                $rows = array_map(static fn (string $code): object => (object) ['code' => $code], $this->assignedRoles);
                if (preg_match('/\bLIMIT\s+(\d+)\b/i', $sql, $matches) === 1) {
                    return array_slice($rows, 0, (int) $matches[1]);
                }
                return $rows;
            }
            $roleCode = (string) ($parameters[1] ?? '');
            return ($this->activeAssignment || in_array($roleCode, $this->assignedRoles, true))
                ? [(object) ['found' => 1]]
                : [];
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
