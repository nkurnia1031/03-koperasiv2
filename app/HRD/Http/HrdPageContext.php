<?php

declare(strict_types=1);

namespace app\HRD\Http;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Kernel\ModuleRegistry;
use app\HRD\Kernel\NavigationRegistry;
use app\HRD\Modules\Workspace\Services\WorkspaceContext;

final class HrdPageContext
{
    public function __construct(
        private readonly PermissionGate $permissionGate,
        private readonly ?ModuleRegistry $modules = null
    ) {
    }

    /** @return array<string, mixed> */
    public function forActor(int $actorId, string $legacyLevel, string $activeRoute): array
    {
        $manifests = ($this->modules ?? new ModuleRegistry())->all();
        $navigation = (new NavigationRegistry($this->permissionGate))
            ->forActor($manifests, WorkspaceContext::HRD, $actorId, $legacyLevel);
        $workspace = new WorkspaceContext($this->permissionGate);

        return [
            'navigation' => $navigation,
            'activeRoute' => $activeRoute,
            'workspace' => $workspace->current(),
            'availableWorkspaces' => $workspace->availableFor($actorId, $legacyLevel),
        ];
    }
}
