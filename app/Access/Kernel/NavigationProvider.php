<?php

declare(strict_types=1);

namespace app\Access\Kernel;

use app\HRD\Contracts\PermissionGate;
use app\HRD\Contracts\RoleAuthorizationGate;
use router\RouteRegistry;

final class NavigationProvider
{
    private static ?RouteRegistry $rootRegistry = null;
    private readonly RouteRegistry $routeRegistry;

    public function __construct(
        private readonly PermissionGate $permissionGate,
        ?RouteRegistry $routeRegistry = null
    ) {
        if ($routeRegistry !== null) {
            $this->routeRegistry = $routeRegistry;
            return;
        }

        self::$rootRegistry ??= new RouteRegistry(
            require dirname(__DIR__, 3) . '/router/routes.php'
        );
        $this->routeRegistry = self::$rootRegistry;
    }

    /** @param list<array<string, mixed>> $manifests @return list<array<string, mixed>> */
    public function forManifests(array $manifests, string $workspace, int $actorId): array
    {
        $items = [];
        $isSuperAdmin = $workspace === 'hrd'
            && $this->permissionGate instanceof RoleAuthorizationGate
            && $this->permissionGate->isSuperAdmin($actorId);

        foreach ($manifests as $manifest) {
            if (($manifest['workspace'] ?? null) !== $workspace) {
                continue;
            }
            foreach (($manifest['navigation'] ?? []) as $item) {
                if ($isSuperAdmin && ($item['audience'] ?? null) === 'employee') {
                    continue;
                }
                if ($this->permissionGate->allows($actorId, (string) ($item['permission'] ?? ''))) {
                    $item['module'] = $manifest['name'];
                    $item['workspace'] = $workspace;
                    $items[] = $item;
                }
            }
        }

        usort($items, static fn (array $left, array $right): int => [$left['order'], $left['label']] <=> [$right['order'], $right['label']]);
        return $items;
    }

    /**
     * Filters a cooperative navigation item using the same route metadata and
     * permission gate as dispatch. Unknown and blocked routes stay hidden.
     */
    public function allowsCooperativeRoute(string $routeName, int $actorId): bool
    {
        $route = $this->routeRegistry->resolve($routeName);
        if ($route === null
            || ($route['workspace'] ?? null) !== 'cooperative'
            || ($route['status'] ?? null) === 'blocked'
            || !is_string($route['permission'] ?? null)
            || $route['permission'] === ''
        ) {
            return false;
        }

        if ($route['permission'] === 'auth: public') {
            return true;
        }

        return $this->permissionGate->allows($actorId, $route['permission']);
    }
}
