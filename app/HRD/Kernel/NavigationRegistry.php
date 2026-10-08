<?php

declare(strict_types=1);

namespace app\HRD\Kernel;

use app\Access\Kernel\NavigationProvider;
use app\HRD\Contracts\PermissionGate;

final class NavigationRegistry
{
    public function __construct(private readonly PermissionGate $permissionGate)
    {
    }

    /**
     * @param list<array<string, mixed>> $manifests
     * @return list<array<string, mixed>>
     */
    public function forActor(array $manifests, string $workspace, int $actorId, string $legacyLevel = ''): array
    {
        return (new NavigationProvider($this->permissionGate))->forManifests($manifests, $workspace, $actorId, $legacyLevel);
    }
}
