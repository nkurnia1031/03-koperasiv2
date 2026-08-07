<?php

declare(strict_types=1);

namespace app\HRD\Kernel;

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
    public function forActor(array $manifests, string $workspace, int $actorId): array
    {
        $items = [];
        foreach ($manifests as $manifest) {
            if ($manifest['workspace'] !== $workspace) {
                continue;
            }
            foreach ($manifest['navigation'] as $item) {
                if ($this->permissionGate->allows($actorId, $item['permission'])) {
                    $item['module'] = $manifest['name'];
                    $items[] = $item;
                }
            }
        }

        usort($items, static function (array $left, array $right): int {
            return [$left['order'], $left['label']] <=> [$right['order'], $right['label']];
        });

        return $items;
    }
}
