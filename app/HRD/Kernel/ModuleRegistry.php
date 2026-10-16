<?php

declare(strict_types=1);

namespace app\HRD\Kernel;

use app\HRD\Contracts\HrManifestException;
use ReflectionMethod;
use router\RouteRegistry as CentralRouteRegistry;

final class ModuleRegistry
{
    private string $moduleRoot;
    private ?array $centralRoutes;
    private bool $loadCentralRoutesFromRoot;

    /**
     * @param list<array<string, mixed>>|null $centralRoutes Test seam; production uses /router/routes.php.
     */
    public function __construct(?string $moduleRoot = null, ?array $centralRoutes = null)
    {
        $this->moduleRoot = $moduleRoot ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Modules';
        $this->centralRoutes = $centralRoutes;
        $this->loadCentralRoutesFromRoot = $centralRoutes === null;
    }

    /**
     * Module manifests own navigation presentation only. Route and permission
     * metadata come from /router and are projected for existing module
     * consumers.
     *
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        if (!is_dir($this->moduleRoot)) {
            return [];
        }

        $directories = glob($this->moduleRoot . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [];
        sort($directories, SORT_STRING);

        $manifests = [];
        foreach ($directories as $directory) {
            $manifestPath = $directory . DIRECTORY_SEPARATOR . 'module.php';
            if (!is_file($manifestPath)) {
                continue;
            }

            $normalized = $this->validateManifest(require $manifestPath, $manifestPath);
            $name = $normalized['name'];
            if (isset($manifests[$name])) {
                throw new HrManifestException("Nama modul HRD duplikat: {$name}");
            }

            $manifests[$name] = $normalized;
        }

        if ($manifests === []) {
            return [];
        }

        $routePermissions = [];
        foreach ($this->routeDefinitions() as $route) {
            if (($route['workspace'] ?? null) !== 'hrd') {
                continue;
            }

            $moduleName = $route['module'] ?? null;
            $routeName = $route['route'] ?? null;
            if (!is_string($moduleName) || !isset($manifests[$moduleName])) {
                throw new HrManifestException('Route HRD menunjuk modul yang tidak terdaftar: ' . (string) $routeName);
            }
            if (!is_string($routeName) || $routeName === '') {
                throw new HrManifestException('Route HRD pada registry root tidak memiliki nama.');
            }

            $handler = $route['handler'] ?? null;
            if (!is_string($handler) || substr_count($handler, '::') !== 1) {
                throw new HrManifestException("Handler route HRD tidak valid: {$routeName}");
            }
            [$class, $method] = explode('::', $handler, 2);
            if (!class_exists($class) || !method_exists($class, $method)) {
                throw new HrManifestException("Handler route HRD tidak ditemukan: {$routeName}");
            }
            if (!(new ReflectionMethod($class, $method))->isPublic()) {
                throw new HrManifestException("Handler route HRD harus public: {$routeName}");
            }

            $manifest = &$manifests[$moduleName];
            if (isset($manifest['routes'][$routeName])) {
                throw new HrManifestException("Route HRD duplikat: {$routeName}");
            }

            $permission = $route['permission'] ?? null;
            if (!is_string($permission) || $permission === '') {
                throw new HrManifestException("Permission route HRD tidak valid: {$routeName}");
            }

            $routePermissions[$permission] = true;
            $manifest['permissions'][] = $permission;
            $manifest['routes'][$routeName] = [
                'class' => $class,
                '@' => $method,
                'methods' => $route['methods'],
                'permission' => $permission,
                'response' => $route['response'],
                'aliases' => $route['aliases'],
            ];
            unset($manifest);
        }

        $supplementalPermissions = [];
        foreach ($this->supplementalPermissions() as $definition) {
            if (($definition['workspace'] ?? 'hrd') !== 'hrd') {
                continue;
            }
            $code = $definition['code'] ?? null;
            $moduleName = $definition['module'] ?? null;
            if (!is_string($code) || $code === '' || !is_string($moduleName) || $moduleName === '') {
                throw new HrManifestException('Permission HRD non-route harus memiliki code dan module.');
            }
            if (!isset($manifests[$moduleName])) {
                throw new HrManifestException("Permission HRD non-route menunjuk modul yang tidak terdaftar: {$moduleName}");
            }
            if (isset($routePermissions[$code]) || isset($supplementalPermissions[$code])) {
                throw new HrManifestException("Permission HRD non-route duplikat dengan registry route: {$code}");
            }

            $supplementalPermissions[$code] = true;
            $manifests[$moduleName]['permissions'][] = $code;
        }

        foreach ($manifests as &$manifest) {
            $manifest['permissions'] = array_values(array_unique($manifest['permissions']));
            foreach ($manifest['navigation'] as &$item) {
                $route = $manifest['routes'][$item['route']] ?? null;
                if (!is_array($route)) {
                    throw new HrManifestException(
                        "Navigation {$item['route']} tidak menunjuk route HRD di /router."
                    );
                }
                if ($route['response'] !== 'html' || $route['methods'] !== ['GET']) {
                    throw new HrManifestException('Navigation HRD wajib menunjuk route GET HTML: ' . $item['route']);
                }

                $item['permission'] = $route['permission'];
            }
            unset($item);
        }
        unset($manifest);

        ksort($manifests, SORT_STRING);

        return array_values($manifests);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function routeDefinitions(): array
    {
        if ($this->centralRoutes !== null) {
            return $this->centralRoutes;
        }
        if (!$this->loadCentralRoutesFromRoot) {
            return [];
        }

        $root = dirname(__DIR__, 3);
        return (new CentralRouteRegistry(require $root . '/router/routes.php'))->all();
    }

    /**
     * Service-level permissions have no direct route entry, but remain part of
     * the central permission catalog used by HRD services and Role & Akses.
     *
     * @return list<array<string, mixed>>
     */
    private function supplementalPermissions(): array
    {
        if (!$this->loadCentralRoutesFromRoot) {
            return [];
        }

        $path = dirname(__DIR__, 3) . '/router/permissions.php';
        if (!is_file($path)) {
            return [];
        }

        $permissions = require $path;
        if (!is_array($permissions)) {
            throw new HrManifestException('Katalog permission /router/permissions.php harus mengembalikan daftar.');
        }

        return $permissions;
    }

    /**
     * @param mixed $manifest
     * @return array<string, mixed>
     */
    private function validateManifest(mixed $manifest, string $manifestPath): array
    {
        if (!is_array($manifest)) {
            throw new HrManifestException("Manifest harus mengembalikan array: {$manifestPath}");
        }

        foreach (['name', 'workspace', 'navigation'] as $key) {
            if (!array_key_exists($key, $manifest)) {
                throw new HrManifestException("Manifest {$manifestPath} tidak memiliki key '{$key}'");
            }
        }
        if (array_key_exists('routes', $manifest)) {
            throw new HrManifestException("Manifest {$manifestPath} tidak boleh mendefinisikan route; gunakan /router.");
        }
        if (array_key_exists('permissions', $manifest) || array_key_exists('shared_permissions', $manifest)) {
            throw new HrManifestException("Manifest {$manifestPath} tidak boleh mendefinisikan permission; gunakan /router.");
        }

        $name = $manifest['name'];
        $workspace = $manifest['workspace'];
        if (!is_string($name) || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $name)) {
            throw new HrManifestException("Nama modul tidak valid pada {$manifestPath}");
        }
        if (!is_string($workspace) || $workspace === '') {
            throw new HrManifestException("Workspace manifest tidak valid pada {$manifestPath}");
        }
        if ($workspace !== 'hrd') {
            throw new HrManifestException("Workspace module manifest harus HRD pada {$manifestPath}");
        }
        if (!is_array($manifest['navigation'])) {
            throw new HrManifestException("Struktur manifest tidak valid pada {$manifestPath}");
        }

        $navigation = [];
        foreach ($manifest['navigation'] as $index => $item) {
            if (!is_array($item)) {
                throw new HrManifestException("Navigation #{$index} harus berupa array pada {$manifestPath}");
            }
            foreach (['label', 'route', 'icon', 'order'] as $key) {
                if (!array_key_exists($key, $item)) {
                    throw new HrManifestException("Navigation #{$index} tidak memiliki key '{$key}' pada {$manifestPath}");
                }
            }
            if (array_key_exists('permission', $item)) {
                throw new HrManifestException("Permission navigation {$index} harus mengikuti registry /router pada {$manifestPath}");
            }
            if (!is_string($item['label']) || $item['label'] === ''
                || !is_string($item['route']) || $item['route'] === ''
                || !is_string($item['icon'])
            ) {
                throw new HrManifestException("Navigation #{$index} memiliki label/route/icon tidak valid pada {$manifestPath}");
            }
            if (!is_int($item['order']) && !is_numeric($item['order'])) {
                throw new HrManifestException("Order navigation #{$index} tidak valid pada {$manifestPath}");
            }
            $item['order'] = (int) $item['order'];
            $navigation[] = $item;
        }

        return [
            'name' => $name,
            'workspace' => $workspace,
            'permissions' => [],
            'routes' => [],
            'navigation' => $navigation,
        ];
    }
}
