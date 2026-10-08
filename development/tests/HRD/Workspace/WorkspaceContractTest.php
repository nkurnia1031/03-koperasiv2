<?php

declare(strict_types=1);

namespace Tests\HRD\Workspace;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Kernel\ModuleRegistry;
use app\HRD\Modules\Workspace\Services\WorkspaceContext;
use app\HRD\Modules\Workspace\Repositories\WorkspacePreferenceRepository;
use PHPUnit\Framework\TestCase;

final class WorkspaceContractTest extends TestCase
{
    public function testAdminCanUseBothWorkspacesWhenPermissionExists(): void
    {
        $gate = new class implements PermissionGate { public function allows(int $actorId, string $permission): bool { return $permission === 'hrd.workspace.access'; } public function assertAllowed(int $actorId, string $permission): void {} };
        $context = new WorkspaceContext($gate);
        self::assertSame(['cooperative', 'hrd'], $context->availableFor(1, 'Admin'));
        self::assertSame('hrd', $context->switchTo('hrd', 1, 'Admin'));
    }

    public function testNonMemberEmployeeOnlyGetsHrdWorkspace(): void
    {
        $gate = new class implements PermissionGate { public function allows(int $actorId, string $permission): bool { return $permission === 'hrd.workspace.access'; } public function assertAllowed(int $actorId, string $permission): void {} };
        self::assertSame(['hrd'], (new WorkspaceContext($gate))->availableFor(7, 'Karyawan'));
    }

    public function testUnknownWorkspaceIsRejected(): void
    {
        $gate = new class implements PermissionGate { public function allows(int $actorId, string $permission): bool { return false; } public function assertAllowed(int $actorId, string $permission): void {} };
        $this->expectException(\app\HRD\Contracts\HrValidationException::class);
        (new WorkspaceContext($gate))->switchTo('unknown', 1, 'Admin');
    }

    public function testWorkspaceManifestIsDiscoverable(): void
    {
        $modules = (new ModuleRegistry(dirname(__DIR__, 4) . '/app/HRD/Modules'))->all();
        $workspace = collect($modules)->firstWhere('name', 'workspace');
        self::assertNotNull($workspace);
        self::assertArrayHasKey('HRD-Dashboard', $workspace['routes']);
        self::assertSame('hrd.workspace.access', $workspace['routes']['Workspace-Switch']['permission']);
    }

    public function testInvalidStoredPreferenceFallsBackToAvailableWorkspace(): void
    {
        $_SESSION['workspace'] = 'invalid';
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return $permission === 'hrd.workspace.access'; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $connection = new class {
            public function run(string $sql, mixed ...$params): array { return [(object) ['last_workspace' => 'invalid']]; }
        };
        $context = new WorkspaceContext($gate, new WorkspacePreferenceRepository($connection));
        self::assertSame('cooperative', $context->defaultFor(1, 'Admin'));
        unset($_SESSION['workspace']);
    }

    public function testMissingPreferenceTableDoesNotBlockWorkspaceSwitch(): void
    {
        $gate = new class implements PermissionGate {
            public function allows(int $actorId, string $permission): bool { return $permission === 'hrd.workspace.access'; }
            public function assertAllowed(int $actorId, string $permission): void {}
        };
        $connection = new class {
            public function run(string $sql, mixed ...$params): array
            {
                throw new \PDOException("Table 'hr_account_preferences' doesn't exist");
            }

            public function insertOnDuplicateKeyUpdate(string $table, array $values, array $updates): void
            {
                throw new \PDOException("Table 'hr_account_preferences' doesn't exist");
            }
        };
        $context = new WorkspaceContext($gate, new WorkspacePreferenceRepository($connection));

        $_SESSION['workspace'] = 'invalid';
        self::assertSame('cooperative', $context->defaultFor(1, 'Admin'));
        self::assertSame('hrd', $context->switchTo('hrd', 1, 'Admin'));
        self::assertSame('hrd', $_SESSION['workspace']);
        unset($_SESSION['workspace']);
    }
}
