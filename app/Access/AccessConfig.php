<?php

declare(strict_types=1);

namespace app\Access;

use app\Access\Kernel\AccessRouteCatalog;

final class AccessConfig
{
    public static function dynamicAuthorizationEnabled(): bool
    {
        $value = $_ENV['ACCESS_DYNAMIC_AUTHORIZATION']
            ?? $_SERVER['ACCESS_DYNAMIC_AUTHORIZATION']
            ?? getenv('ACCESS_DYNAMIC_AUTHORIZATION');

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Returns temporary compatibility groups consumed by PermissionEvaluator.
     * They no longer select whether a root registry route is centrally guarded.
     *
     * @return list<string>
     */
    public static function dynamicAuthorizationGroups(): array
    {
        if (self::dynamicAuthorizationEnabled()) {
            return ['*'];
        }

        $value = $_ENV['ACCESS_DYNAMIC_GROUPS']
            ?? $_SERVER['ACCESS_DYNAMIC_GROUPS']
            ?? getenv('ACCESS_DYNAMIC_GROUPS');
        $groups = preg_split('/[,;\s]+/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_map(
            static fn (string $group): string => strtolower(trim($group)),
            is_array($groups) ? $groups : []
        )));
    }

    public static function shouldGuardRoute(string $routeName, array $route = []): bool
    {
        if (isset($route['_hrd'])) {
            return false;
        }

        $metadata = (new AccessRouteCatalog())->forRoute($routeName, $route);
        // Root registry routes always pass through the central gate. Rollout
        // flags remain only for PermissionEvaluator's temporary legacy grant
        // adapter; they no longer choose a cooperative route's auth path.
        return ($metadata['source'] ?? null) === 'router/routes.php';
    }

    /** @return array<string, list<string>> */
    public static function rolloutRouteGroups(): array
    {
        return (new AccessRouteCatalog())->rolloutGroups();
    }
}
