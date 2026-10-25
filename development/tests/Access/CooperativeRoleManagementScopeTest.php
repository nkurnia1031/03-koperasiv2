<?php

declare(strict_types=1);

namespace Tests\Access;

use app\Access\AccessAuditLogger;
use app\Access\AccessPermissionGate;
use app\Access\AccountRoleService;
use app\Access\Repositories\AccessRepository;
use app\Access\RoleService;
use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Access\Controllers\CooperativeAccessController;
use PHPUnit\Framework\TestCase;
use router\RouteRegistry;

final class CooperativeRoleManagementScopeTest extends TestCase
{
    /** @var array{connection:object,actors:array<string,int>,roles:list<array{code:string,workspace:string}>} */
    private array $fixture;

    protected function setUp(): void
    {
        $this->fixture = SqliteAuthorizationFixture::create();
    }

    public function testCooperativeCatalogHidesManagementRoleAndHrisData(): void
    {
        $repository = new AccessRepository($this->fixture['connection']);
        $roles = $repository->listCooperativeRoles();
        $codes = array_map(static fn (object $role): string => (string) $role->code, $roles);

        self::assertContains('cooperative_admin', $codes);
        self::assertNotContains('cooperative_access_manager', $codes);
        self::assertNotContains('super_admin', $codes);
        self::assertNotContains('manager', $codes);

        $gate = new AccessPermissionGate($this->fixture['connection']);
        self::assertTrue($gate->allows($this->fixture['actors']['cooperative_access_manager'], 'coop.access.manage'));
        self::assertFalse($gate->allows($this->fixture['actors']['cooperative_admin'], 'coop.access.manage'));
        self::assertTrue($gate->allows($this->fixture['actors']['super_admin'], 'coop.access.manage'));

        $managerId = $this->fixture['actors']['cooperative_access_manager'];
        $permissions = $repository->listCooperativePermissions($managerId);
        self::assertNotEmpty($permissions);
        foreach ($permissions as $permission) {
            self::assertSame('cooperative', (string) $permission->workspace);
            self::assertNotSame('coop.access.manage', (string) $permission->code);
            self::assertNotSame('coop.member.impersonate', (string) $permission->code);
        }

        foreach ($repository->listCooperativeAssignments() as $assignment) {
            self::assertSame('cooperative', (string) $assignment->workspace);
            self::assertNotSame('cooperative_access_manager', (string) $assignment->role_code);
            self::assertObjectNotHasProperty('employee_number', $assignment);
            self::assertObjectNotHasProperty('nomorPekerja', $assignment);
        }

        foreach ($repository->listCooperativeAccounts() as $account) {
            self::assertObjectNotHasProperty('employee_number', $account);
            self::assertObjectNotHasProperty('nomorPekerja', $account);
        }
    }

    public function testCooperativeWorkspaceRejectsTamperedQueryEvenWithCooperativeInput(): void
    {
        $originalGet = $_GET;
        $_GET['workspace'] = 'hrd';
        $method = new \ReflectionMethod(CooperativeAccessController::class, 'workspace');
        $method->setAccessible(true);

        try {
            $method->invoke(new CooperativeAccessController(), 'cooperative');
            self::fail('The cooperative context must reject an HRIS query workspace.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        } finally {
            $_GET = $originalGet;
        }
    }

    public function testCooperativeManagerCanAssignCooperativeRolesButCannotAppointAnotherManager(): void
    {
        $actors = $this->fixture['actors'];
        $service = new AccountRoleService(
            $this->fixture['connection'],
            null,
            new AccessAuditLogger($this->fixture['connection'])
        );

        $assignmentId = $service->assign(
            $actors['cooperative_access_manager'],
            $actors['cooperative_member'],
            'cooperative_bendahara',
            date('Y-m-d'),
            null,
            'cooperative',
            'coop.access.manage'
        );

        self::assertGreaterThan(0, $assignmentId);
        $stored = $this->fixture['connection']->run(
            'SELECT r.code FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id WHERE ar.id = ?',
            $assignmentId
        );
        self::assertSame('cooperative_bendahara', (string) $stored[0]->code);

        try {
            $service->assign(
                $actors['cooperative_access_manager'],
                $actors['cooperative_member'],
                'cooperative_access_manager',
                date('Y-m-d'),
                null,
                'cooperative',
                'coop.access.manage'
            );
            self::fail('A cooperative manager must not appoint another access manager.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }

        foreach ([$actors['cooperative_member'], $actors['cooperative_access_manager']] as $targetId) {
            try {
                $service->assign(
                    $actors['cooperative_access_manager'],
                    $targetId,
                    'cooperative_access_manager',
                    date('Y-m-d'),
                    null,
                    'cooperative',
                    'coop.access.manage'
                );
                self::fail('A cooperative manager must not appoint or promote an access manager.');
            } catch (HrAuthorizationException) {
                self::assertTrue(true);
            }
        }

        try {
            $service->assign(
                $actors['cooperative_access_manager'],
                $actors['cooperative_member'],
                'super_admin',
                date('Y-m-d'),
                null,
                'cooperative',
                'coop.access.manage'
            );
            self::fail('A cooperative manager must not assign a global role.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }

        self::assertSame(1, (int) $this->fixture['connection']->run(
            'SELECT COUNT(*) AS total FROM access_audit_logs WHERE actor_id = ? AND action = ?',
            $actors['cooperative_access_manager'],
            'assignment.created'
        )[0]->total);
    }

    public function testOnlySuperAdminCanAppointManagerAndLastManagerCannotBeRevoked(): void
    {
        $actors = $this->fixture['actors'];
        $connection = $this->fixture['connection'];
        $service = new AccountRoleService(
            $connection,
            null,
            new AccessAuditLogger($connection)
        );

        $assignmentId = $service->assign(
            $actors['super_admin'],
            $actors['cooperative_member'],
            'cooperative_access_manager',
            date('Y-m-d'),
            null,
            null,
            'access.assignment.manage'
        );
        self::assertGreaterThan(0, $assignmentId);

        try {
            $service->revoke(
                $actors['cooperative_access_manager'],
                $assignmentId,
                'cooperative',
                'coop.access.manage'
            );
            self::fail('A cooperative manager must not revoke access manager appointments.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }

        $originalManager = $connection->run(
            'SELECT ar.id FROM hr_account_roles ar JOIN hr_roles r ON r.id = ar.role_id WHERE ar.idAnggota = ? AND r.code = ?',
            $actors['cooperative_access_manager'],
            'cooperative_access_manager'
        );
        $service->revoke($actors['super_admin'], (int) $originalManager[0]->id, null, 'access.assignment.manage');
        $revokedAssignment = $connection->run(
            'SELECT effective_until FROM hr_account_roles WHERE id = ?',
            (int) $originalManager[0]->id
        );
        self::assertSame(date('Y-m-d', strtotime('yesterday')), (string) $revokedAssignment[0]->effective_until);

        // Legacy revoke rows may still carry today's inclusive end date. The
        // audit event must keep the appointment revoked and out of active counts.
        $connection->update('hr_account_roles', ['effective_until' => date('Y-m-d')], ['id' => (int) $originalManager[0]->id]);
        self::assertFalse((new AccessPermissionGate($this->fixture['connection']))->allows($actors['cooperative_access_manager'], 'coop.access.manage'));

        try {
            $service->revoke($actors['super_admin'], $assignmentId, null, 'access.assignment.manage');
            self::fail('The final cooperative access manager must remain appointed.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }
    }

    public function testCooperativeRevocationTakesEffectImmediatelyAndKeepsClearHistory(): void
    {
        $actors = $this->fixture['actors'];
        $connection = $this->fixture['connection'];
        $service = new AccountRoleService(
            $connection,
            null,
            new AccessAuditLogger($connection)
        );
        $gate = new AccessPermissionGate($connection);
        $memberId = $actors['cooperative_member'];
        $roleSummaryBefore = array_values(array_filter(
            (new AccessRepository($connection))->listCooperativeRoles(),
            static fn (object $role): bool => (string) $role->code === SqliteAuthorizationFixture::DYNAMIC_ROLE
        ));
        self::assertCount(1, $roleSummaryBefore);
        $activeAssignmentsBefore = (int) $roleSummaryBefore[0]->active_accounts;

        $assignmentId = $service->assign(
            $actors['cooperative_access_manager'],
            $memberId,
            SqliteAuthorizationFixture::DYNAMIC_ROLE,
            date('Y-m-d'),
            null,
            'cooperative',
            'coop.access.manage'
        );
        self::assertTrue($gate->allows($memberId, 'coop.member.directory.view'));

        $service->revoke(
            $actors['cooperative_access_manager'],
            $assignmentId,
            'cooperative',
            'coop.access.manage'
        );

        $stored = $connection->run(
            'SELECT effective_until FROM hr_account_roles WHERE id = ?',
            $assignmentId
        );
        self::assertSame(date('Y-m-d', strtotime('yesterday')), (string) $stored[0]->effective_until);
        self::assertFalse($gate->allows($memberId, 'coop.member.directory.view'));

        // Older revocations stored today's date, which otherwise remains
        // effective until midnight. The audit entry must still close access.
        $connection->update('hr_account_roles', ['effective_until' => date('Y-m-d')], ['id' => $assignmentId]);
        self::assertFalse($gate->allows($memberId, 'coop.member.directory.view'));
        self::assertNotContains('coop.member.directory.view', (new AccessRepository($connection))->actorPermissionCodes($memberId));

        $history = array_values(array_filter(
            (new AccessRepository($connection))->listCooperativeAssignments(),
            static fn (object $assignment): bool => (int) $assignment->id === $assignmentId
        ));
        self::assertCount(1, $history);
        self::assertSame('ended', (string) $history[0]->assignment_status);
        $roleSummary = array_values(array_filter(
            (new AccessRepository($connection))->listCooperativeRoles(),
            static fn (object $role): bool => (string) $role->code === SqliteAuthorizationFixture::DYNAMIC_ROLE
        ));
        self::assertCount(1, $roleSummary);
        self::assertSame($activeAssignmentsBefore, (int) $roleSummary[0]->active_accounts);

        try {
            $service->revoke(
                $actors['cooperative_access_manager'],
                $assignmentId,
                'cooperative',
                'coop.access.manage'
            );
            self::fail('An ended cooperative assignment must not be revocable again.');
        } catch (HrConflictException) {
            self::assertTrue(true);
        }
    }

    public function testRevokingScheduledCooperativeAssignmentMarksItCancelled(): void
    {
        $actors = $this->fixture['actors'];
        $connection = $this->fixture['connection'];
        $service = new AccountRoleService($connection);
        $futureStart = date('Y-m-d', strtotime('+10 days'));
        $assignmentId = $service->assign(
            $actors['cooperative_access_manager'],
            $actors['cooperative_member'],
            SqliteAuthorizationFixture::DYNAMIC_ROLE,
            $futureStart,
            null,
            'cooperative',
            'coop.access.manage'
        );

        $service->revoke(
            $actors['cooperative_access_manager'],
            $assignmentId,
            'cooperative',
            'coop.access.manage'
        );

        $history = array_values(array_filter(
            (new AccessRepository($connection))->listCooperativeAssignments(),
            static fn (object $assignment): bool => (int) $assignment->id === $assignmentId
        ));
        self::assertCount(1, $history);
        self::assertSame('cancelled', (string) $history[0]->assignment_status);
        self::assertSame(date('Y-m-d', strtotime($futureStart . ' -1 day')), (string) $history[0]->effective_until);
    }

    public function testCooperativeRevokeChangeKeepsHrisAssignmentPeriodBehavior(): void
    {
        $actors = $this->fixture['actors'];
        $connection = $this->fixture['connection'];
        $service = new AccountRoleService($connection, null, new AccessAuditLogger($connection));
        $assignmentId = $service->assign(
            $actors['super_admin'],
            $actors['employee'],
            'employee',
            date('Y-m-d'),
            null
        );

        $service->revoke($actors['super_admin'], $assignmentId);

        $stored = $connection->run(
            'SELECT effective_until FROM hr_account_roles WHERE id = ?',
            $assignmentId
        );
        self::assertSame(date('Y-m-d'), (string) $stored[0]->effective_until);
    }

    public function testCooperativeRolePermissionsAreScopedAndPreserveLegacyOutOfScopeGrants(): void
    {
        $actors = $this->fixture['actors'];
        $connection = $this->fixture['connection'];
        $service = new RoleService($connection, null, new AccessAuditLogger($connection));
        $roleId = $service->create(
            $actors['cooperative_access_manager'],
            'cooperative_scope_test',
            'Scope test',
            'cooperative',
            'coop.access.manage',
            'cooperative'
        );
        $role = $connection->run('SELECT id FROM hr_roles WHERE code = ?', 'cooperative_scope_test')[0];
        $legacyGlobalPermission = $connection->run('SELECT id FROM hr_permissions WHERE code = ?', 'access.role.manage')[0];
        $connection->insert('hr_role_permissions', [
            'role_id' => (int) $role->id,
            'permission_id' => (int) $legacyGlobalPermission->id,
            'assigned_by' => $actors['super_admin'],
        ]);

        $service->replacePermissions(
            $actors['cooperative_access_manager'],
            $roleId,
            ['coop.member.directory.view'],
            [],
            'coop.access.manage',
            'cooperative'
        );
        $service->updateCustom(
            $actors['cooperative_access_manager'],
            $roleId,
            'cooperative_scope_test',
            'Scope updated',
            'cooperative',
            'cooperative_scope_test',
            'Scope test',
            'coop.access.manage',
            'cooperative'
        );
        $service->archive($actors['cooperative_access_manager'], $roleId, 'coop.access.manage', 'cooperative');
        $service->restore($actors['cooperative_access_manager'], $roleId, 'coop.access.manage', 'cooperative');
        $currentRole = $connection->run('SELECT name, is_active, deleted_at FROM hr_roles WHERE id = ?', $roleId)[0];
        self::assertSame('Scope updated', (string) $currentRole->name);
        self::assertSame(1, (int) $currentRole->is_active);
        self::assertNull($currentRole->deleted_at);

        $managerRole = $connection->run('SELECT id FROM hr_roles WHERE code = ?', 'cooperative_access_manager')[0];
        try {
            $service->updateCustom(
                $actors['cooperative_access_manager'],
                (int) $managerRole->id,
                'cooperative_access_manager',
                'Changed system role',
                'cooperative',
                null,
                null,
                'coop.access.manage',
                'cooperative'
            );
            self::fail('A system role must stay immutable.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }
        try {
            $service->archive($actors['cooperative_access_manager'], (int) $managerRole->id, 'coop.access.manage', 'cooperative');
            self::fail('A system role must not be archived.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }
        $codes = $connection->run(
            'SELECT p.code FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? ORDER BY p.code',
            $roleId
        );
        self::assertSame(['access.role.manage', 'coop.member.directory.view'], array_map(static fn (object $row): string => (string) $row->code, $codes));

        try {
            $service->replacePermissions(
                $actors['cooperative_access_manager'],
                $roleId,
                ['coop.access.manage'],
                ['coop.member.directory.view'],
                'coop.access.manage',
                'cooperative'
            );
            self::fail('The management capability must not be delegated as a normal permission.');
        } catch (HrAuthorizationException|HrConflictException) {
            self::assertTrue(true);
        }

        try {
            $service->create(
                $actors['cooperative_access_manager'],
                'hrd_scope_test',
                'HRIS scope test',
                'hrd',
                'coop.access.manage',
                'cooperative'
            );
            self::fail('The cooperative management capability must not create HRIS roles.');
        } catch (HrAuthorizationException) {
            self::assertTrue(true);
        }

        self::assertSame(1, (int) $connection->run(
            'SELECT COUNT(*) AS total FROM access_audit_logs WHERE actor_id = ? AND workspace = ? AND action = ?',
            $actors['cooperative_access_manager'],
            'cooperative',
            'role.created'
        )[0]->total);
        self::assertSame(1, (int) $connection->run(
            'SELECT COUNT(*) AS total FROM access_audit_logs WHERE actor_id = ? AND workspace = ? AND action = ?',
            $actors['cooperative_access_manager'],
            'cooperative',
            'role.permissions.replaced'
        )[0]->total);
    }

    public function testUnscopedRolePermissionAndArchiveRemainCompatible(): void
    {
        $actors = $this->fixture['actors'];
        $connection = $this->fixture['connection'];
        $service = new RoleService($connection, null, new AccessAuditLogger($connection));
        $roleId = $service->create(
            $actors['super_admin'],
            'unscoped_role_service_test',
            'Unscoped role service test',
            'cooperative'
        );

        $service->replacePermissions(
            $actors['super_admin'],
            $roleId,
            ['coop.member.directory.view'],
            []
        );
        $service->archive($actors['super_admin'], $roleId);

        $role = $connection->run('SELECT is_active FROM hr_roles WHERE id = ?', $roleId)[0];
        self::assertSame(0, (int) $role->is_active);
        $grants = $connection->run(
            'SELECT p.code FROM hr_role_permissions rp JOIN hr_permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?',
            $roleId
        );
        self::assertSame(['coop.member.directory.view'], array_map(static fn (object $grant): string => (string) $grant->code, $grants));
    }

    public function testCooperativeEndpointsRejectTamperedHrisWorkspace(): void
    {
        $controller = new CooperativeAccessController();

        $requests = [
            fn () => $controller->RoleApi(['workspace' => 'hrd'], []),
            fn () => $controller->PermissionApi(['workspace' => 'hrd'], []),
            fn () => $controller->RoleCrud(['workspace' => 'hrd'], []),
            fn () => $controller->RolePermissions(['workspace' => 'hrd'], []),
            fn () => $controller->AccountRoles(['workspace' => 'hrd'], []),
            fn () => $controller->ArchiveRole(['workspace' => 'hrd'], []),
            fn () => $controller->RestoreRole(['workspace' => 'hrd'], []),
            fn () => $controller->AuditApi(['workspace' => 'hrd'], []),
        ];
        foreach ($requests as $request) {
            http_response_code(200);
            $response = $request();
            self::assertSame(403, http_response_code());
            self::assertFalse($response['status']);
            self::assertStringContainsString('workspace lain', $response['message']);
        }
    }

    public function testCooperativeRoleCrudReturnsConflictEnvelopeForDuplicateCode(): void
    {
        $connection = $this->fixture['connection'];
        $actorId = $this->fixture['actors']['cooperative_access_manager'];
        $service = new RoleService($connection, null, new AccessAuditLogger($connection));
        $controller = new CooperativeAccessController(roleServiceOverride: $service);

        $response = $controller->RoleCrud([
            'code' => 'cooperative_access_manager',
            'name' => 'Peran duplikat',
            'workspace' => 'cooperative',
        ], ['admin' => ['idAnggota' => $actorId]]);

        self::assertFalse($response['status']);
        self::assertSame('Kode role sudah digunakan.', $response['message']);
        self::assertNull($response['data']);
    }

    public function testDedicatedRoutesAreRegisteredOnlyInCooperativeWorkspace(): void
    {
        $root = dirname(__DIR__, 3);
        $registry = new RouteRegistry(require $root . '/router/routes.php');
        $routes = [
            'Koperasi-Access-Role',
            'Koperasi-Access-Role-Api',
            'Koperasi-Access-Permission-Api',
            'Koperasi-Access-Role-CRUD',
            'Koperasi-Access-Role-Permissions',
            'Koperasi-Access-Account-Roles',
            'Koperasi-Access-Role-Archive',
            'Koperasi-Access-Role-Restore',
            'Koperasi-Access-Audit-Api',
        ];

        foreach ($routes as $routeName) {
            $route = $registry->resolve($routeName);
            self::assertIsArray($route);
            self::assertSame('cooperative', $route['workspace']);
            self::assertSame('coop.access.manage', $route['permission']);
        }
    }
}
