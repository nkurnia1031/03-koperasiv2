<?php

declare(strict_types=1);

namespace Tests\HRD\Workspace;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Kernel\ModuleRegistry;
use app\HRD\Modules\Workspace\Services\WorkspaceContext;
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

    public function testUnknownWorkspaceIsRejected(): void
    {
        $gate = new class implements PermissionGate { public function allows(int $actorId, string $permission): bool { return false; } public function assertAllowed(int $actorId, string $permission): void {} };
        $this->expectException(\app\HRD\Contracts\HrValidationException::class);
        (new WorkspaceContext($gate))->switchTo('unknown', 1, 'Admin');
    }

    public function testWorkspaceManifestIsDiscoverable(): void
    {
        $modules = (new ModuleRegistry(dirname(__DIR__, 3) . '/app/HRD/Modules'))->all();
        $workspace = collect($modules)->firstWhere('name', 'workspace');
        self::assertNotNull($workspace);
        self::assertArrayHasKey('HRD-Dashboard', $workspace['routes']);
    }
}
