<?php

declare(strict_types=1);

namespace app\Access\Kernel;

use app\Access\AccessConfig;
use app\HRD\Contracts\PermissionGate;

final class NavigationProvider
{
    public function __construct(private readonly PermissionGate $permissionGate)
    {
    }

    /** @param list<array<string, mixed>> $manifests @return list<array<string, mixed>> */
    public function forManifests(array $manifests, string $workspace, int $actorId, string $legacyLevel = ''): array
    {
        $items = [];
        $isAdmin = strtolower(trim($legacyLevel)) === 'admin';
        foreach ($manifests as $manifest) {
            if (($manifest['workspace'] ?? null) !== $workspace) {
                continue;
            }
            foreach (($manifest['navigation'] ?? []) as $item) {
                if ($isAdmin && ($item['audience'] ?? 'all') === 'employee') {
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

    /** @param list<array<string, mixed>> $items @return list<array<string, mixed>> */
    public function filterLegacy(array $items, string $workspace, int $actorId): array
    {
        $catalog = new AccessRouteCatalog();
        $visible = [];
        foreach ($items as $item) {
            $route = (string) ($item['route'] ?? '');
            $metadata = $catalog->forRoute($route, []);
            if (($metadata['workspace'] ?? null) !== $workspace || ($metadata['status'] ?? '') === 'blocked') {
                continue;
            }
            if ($metadata['permission'] === 'auth: public' || $this->permissionGate->allows($actorId, (string) $metadata['permission'])) {
                $item['workspace'] = $workspace;
                $visible[] = $item;
            }
        }
        return $visible;
    }

    /**
     * Keeps legacy navigation intact until its rollout group is enabled.
     * Once enabled, the same route metadata and gate as the dispatcher decide
     * whether an item is visible.
     */
    public function allowsCooperativeRoute(string $routeName, int $actorId): bool
    {
        if (!AccessConfig::shouldGuardRoute($routeName)) {
            return true;
        }

        $metadata = (new AccessRouteCatalog())->forRoute($routeName, []);
        if (($metadata['workspace'] ?? null) !== 'cooperative'
            || ($metadata['status'] ?? '') === 'blocked'
            || ($metadata['permission'] ?? '') === ''
            || ($metadata['permission'] ?? '') === 'auth: public'
        ) {
            return false;
        }

        return $this->permissionGate->allows($actorId, (string) $metadata['permission']);
    }
}
