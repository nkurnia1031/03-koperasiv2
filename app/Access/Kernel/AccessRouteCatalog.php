<?php

declare(strict_types=1);

namespace app\Access\Kernel;

final class AccessRouteCatalog
{
    /** @var array<string, array<string, mixed>>|null */
    private static ?array $routes = null;

    /** @return array<string, mixed> */
    public function forRoute(string $routeName, array $fallback = []): array
    {
        $routes = $this->routes();
        $entry = $routes[$routeName] ?? null;

        if ($entry === null) {
            foreach ($routes as $candidate) {
                if (in_array($routeName, $candidate['aliases'] ?? [], true)) {
                    $entry = $candidate;
                    break;
                }
            }
        }

        if (is_array($entry)) {
            return [
                'route' => $routeName,
                'methods' => array_values($entry['methods'] ?? ['GET']),
                'response' => (string) ($entry['response'] ?? 'html'),
                'workspace' => (string) ($entry['workspace'] ?? 'unknown'),
                'permission' => (string) ($entry['permission'] ?? ''),
                'status' => (string) ($entry['status'] ?? 'legacy'),
                'rollout_group' => $entry['rollout_group'] ?? null,
                'capability' => (string) ($entry['capability'] ?? 'view'),
                'risk' => (string) ($entry['risk'] ?? 'medium'),
                'source' => (string) ($entry['source'] ?? 'app/Access'),
            ];
        }

        $hrd = is_array($fallback['_hrd'] ?? null) ? $fallback['_hrd'] : [];
        return [
            'route' => $routeName,
            'methods' => array_values($hrd['methods'] ?? $this->inferMethods($routeName, $fallback)),
            'response' => (string) ($hrd['response'] ?? $this->inferResponse($routeName, $fallback)),
            'workspace' => (string) ($hrd['workspace'] ?? 'unknown'),
            'permission' => (string) ($hrd['permission'] ?? ''),
            'status' => 'unclassified',
            'rollout_group' => null,
            'capability' => 'view',
            'risk' => 'critical',
            'source' => 'runtime-fallback',
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private function routes(): array
    {
        if (self::$routes !== null) {
            return self::$routes;
        }

        $routes = [];
        $routerPath = dirname(__DIR__, 3) . '/router/routes.php';
        if (is_file($routerPath)) {
            $routerRoutes = require $routerPath;
            foreach ($routerRoutes as $entry) {
                if (!is_array($entry) || !is_string($entry['route'] ?? null)) {
                    continue;
                }
                $entry['source'] = 'router/routes.php';
                $routes[$entry['route']] = $entry;
                foreach (($entry['aliases'] ?? []) as $alias) {
                    if (is_string($alias) && $alias !== '') {
                        $routes[$alias] = $entry;
                    }
                }
            }
        }

        return self::$routes = $routes;
    }

    /** @return array<string, list<string>> */
    public function rolloutGroups(): array
    {
        $groups = [];
        foreach ($this->routes() as $entry) {
            $group = $entry['rollout_group'] ?? null;
            if (!is_string($group) || $group === ''
                || ($entry['workspace'] ?? null) !== 'cooperative'
                || ($entry['status'] ?? null) === 'blocked'
            ) {
                continue;
            }
            $groups[$group][] = (string) ($entry['route'] ?? '');
        }

        foreach ($groups as &$routes) {
            $routes = array_values(array_unique(array_filter($routes)));
            sort($routes, SORT_STRING);
        }
        unset($routes);
        ksort($groups, SORT_STRING);

        return $groups;
    }

    /** @return list<string> */
    private function inferMethods(string $routeName, array $fallback): array
    {
        if (isset($fallback['methods']) && is_array($fallback['methods'])) {
            return array_values(array_map('strtoupper', $fallback['methods']));
        }
        if (str_contains(strtolower($routeName), 'crud') || str_contains(strtolower($routeName), 'delete')) {
            return ['POST', 'PUT', 'PATCH', 'DELETE'];
        }
        return ['GET'];
    }

    private function inferResponse(string $routeName, array $fallback): string
    {
        if (isset($fallback['response']) && is_string($fallback['response'])) {
            return $fallback['response'];
        }
        if (str_contains(strtolower($routeName), 'api') || str_contains(strtolower($routeName), 'crud')) {
            return 'json';
        }
        if (str_contains(strtolower($routeName), 'xlsx') || str_contains(strtolower($routeName), 'cetak')) {
            return 'file';
        }
        return 'html';
    }
}
