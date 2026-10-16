<?php

declare(strict_types=1);

namespace Tests\HRD\Workspace;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Workspace\Services\WorkspaceContext;
use PHPUnit\Framework\TestCase;

final class WorkspaceContextAuthorizationTest extends TestCase
{
    public function testLegacyAdminLevelDoesNotGrantCooperativeWorkspace(): void
    {
        $context = new WorkspaceContext(new WorkspacePermissionGate());

        self::assertSame([], $context->availableFor(42));
    }

    public function testExplicitWorkspaceGrantsDetermineAvailableWorkspaces(): void
    {
        $gate = new WorkspacePermissionGate();
        $gate->permissions = [
            'coop.workspace.access' => true,
            'hrd.workspace.access' => true,
        ];

        self::assertSame(
            [WorkspaceContext::COOPERATIVE, WorkspaceContext::HRD],
            (new WorkspaceContext($gate))->availableFor(42)
        );
    }
}

final class WorkspacePermissionGate implements PermissionGate
{
    /** @var array<string, bool> */
    public array $permissions = [];

    public function allows(int $actorId, string $permission): bool
    {
        return $this->permissions[$permission] ?? false;
    }

    public function isSuperAdmin(int $actorId): bool
    {
        return false;
    }

    public function assertAllowed(int $actorId, string $permission): void
    {
    }
}
