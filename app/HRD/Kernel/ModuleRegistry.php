<?php

declare(strict_types=1);

namespace app\HRD\Kernel;

use app\HRD\Contracts\HrManifestException;

final class ModuleRegistry
{
    private string $moduleRoot;

    public function __construct(?string $moduleRoot = null)
    {
        $this->moduleRoot = $moduleRoot ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Modules';
    }

    /**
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
        $routeNames = [];
        $permissions = [];

        foreach ($directories as $directory) {
            $manifestPath = $directory . DIRECTORY_SEPARATOR . 'module.php';
            if (!is_file($manifestPath)) {
                continue;
            }

            $manifest = require $manifestPath;
            $normalized = $this->validateManifest($manifest, $manifestPath);

            if (isset($manifests[$normalized['name']])) {
                throw new HrManifestException("Nama modul HRD duplikat: {$normalized['name']}");
            }

            foreach (array_keys($normalized['routes']) as $routeName) {
                if (isset($routeNames[$routeName])) {
                    throw new HrManifestException("Route HRD duplikat: {$routeName}");
                }
                $routeNames[$routeName] = $normalized['name'];
            }

            foreach ($normalized['permissions'] as $permission) {
                if (isset($permissions[$permission])) {
                    throw new HrManifestException("Permission HRD duplikat: {$permission}");
                }
                $permissions[$permission] = $normalized['name'];
            }

            $manifests[$normalized['name']] = $normalized;
        }

        foreach ($manifests as $manifest) {
            foreach (($manifest['shared_permissions'] ?? []) as $permission) {
                if (!isset($permissions[$permission])) {
                    throw new HrManifestException("Shared permission HRD tidak ditemukan: {$permission}");
                }
            }
        }

        ksort($manifests, SORT_STRING);

        return array_values($manifests);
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

        foreach (['name', 'workspace', 'permissions', 'routes', 'navigation'] as $key) {
            if (!array_key_exists($key, $manifest)) {
                throw new HrManifestException("Manifest {$manifestPath} tidak memiliki key '{$key}'");
            }
        }

        $name = $manifest['name'];
        $workspace = $manifest['workspace'];
        if (!is_string($name) || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $name)) {
            throw new HrManifestException("Nama modul tidak valid pada {$manifestPath}");
        }
        if (!is_string($workspace) || $workspace === '') {
            throw new HrManifestException("Workspace manifest tidak valid pada {$manifestPath}");
        }
        if (!is_array($manifest['permissions']) || !is_array($manifest['routes']) || !is_array($manifest['navigation'])) {
            throw new HrManifestException("Struktur manifest tidak valid pada {$manifestPath}");
        }

        $permissions = [];
        foreach ($manifest['permissions'] as $permission) {
            if (!is_string($permission) || $permission === '') {
                throw new HrManifestException("Permission kosong/tidak valid pada {$manifestPath}");
            }
            if (isset($permissions[$permission])) {
                throw new HrManifestException("Permission duplikat dalam manifest {$manifestPath}: {$permission}");
            }
            $permissions[$permission] = true;
        }

        $sharedPermissions = [];
        foreach (($manifest['shared_permissions'] ?? []) as $permission) {
            if (!is_string($permission) || $permission === '') {
                throw new HrManifestException("Shared permission kosong/tidak valid pada {$manifestPath}");
            }
            if (isset($sharedPermissions[$permission])) {
                throw new HrManifestException("Shared permission duplikat dalam manifest {$manifestPath}: {$permission}");
            }
            $sharedPermissions[$permission] = true;
        }

        $routes = [];
        foreach ($manifest['routes'] as $routeName => $route) {
            $this->validateRouteName($routeName, $manifestPath);
            if (!is_array($route)) {
                throw new HrManifestException("Route {$routeName} harus berupa array pada {$manifestPath}");
            }
            foreach (['class', '@', 'methods', 'permission', 'response'] as $key) {
                if (!array_key_exists($key, $route)) {
                    throw new HrManifestException("Route {$routeName} tidak memiliki key '{$key}' pada {$manifestPath}");
                }
            }
            if (!is_string($route['class']) || !class_exists($route['class'])) {
                throw new HrManifestException("Class route {$routeName} tidak ditemukan pada {$manifestPath}");
            }
            if (!is_string($route['@']) || $route['@'] === '' || !method_exists($route['class'], $route['@'])) {
                throw new HrManifestException("Handler route {$routeName} tidak ditemukan pada {$manifestPath}");
            }
            $handler = new \ReflectionMethod($route['class'], $route['@']);
            if (!$handler->isPublic()) {
                throw new HrManifestException("Handler route {$routeName} harus public pada {$manifestPath}");
            }
            $methods = $this->validateMethods($route['methods'], $routeName, $manifestPath);
            $permission = $route['permission'];
            if (!is_string($permission) || $permission === '' || (!isset($permissions[$permission]) && !isset($sharedPermissions[$permission]))) {
                throw new HrManifestException("Permission route {$routeName} tidak terdaftar pada {$manifestPath}");
            }
            $response = $route['response'];
            if (!is_string($response) || !in_array($response, ['html', 'json', 'redirect', 'file'], true)) {
                throw new HrManifestException("Tipe response route {$routeName} tidak valid pada {$manifestPath}");
            }
            $route['methods'] = $methods;
            $routes[$routeName] = $route;
        }

        $navigation = [];
        foreach ($manifest['navigation'] as $index => $item) {
            if (!is_array($item)) {
                throw new HrManifestException("Navigation #{$index} harus berupa array pada {$manifestPath}");
            }
            foreach (['label', 'route', 'icon', 'permission', 'order'] as $key) {
                if (!array_key_exists($key, $item)) {
                    throw new HrManifestException("Navigation #{$index} tidak memiliki key '{$key}' pada {$manifestPath}");
                }
            }
            if (!is_string($item['label']) || $item['label'] === '' || !is_string($item['route']) || !isset($routes[$item['route']])) {
                throw new HrManifestException("Navigation #{$index} memiliki label/route tidak valid pada {$manifestPath}");
            }
            if (!is_string($item['permission']) || (!isset($permissions[$item['permission']]) && !isset($sharedPermissions[$item['permission']]))) {
                throw new HrManifestException("Permission navigation #{$index} tidak terdaftar pada {$manifestPath}");
            }
            $navigationRoute = $routes[$item['route']];
            if ($navigationRoute['response'] !== 'html' || $navigationRoute['methods'] !== ['GET']) {
                throw new HrManifestException("Navigation #{$index} wajib menunjuk route GET HTML pada {$manifestPath}");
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
            'permissions' => array_values($permissions ? array_keys($permissions) : []),
            'shared_permissions' => array_values($sharedPermissions ? array_keys($sharedPermissions) : []),
            'routes' => $routes,
            'navigation' => $navigation,
        ];
    }

    private function validateRouteName(mixed $routeName, string $manifestPath): void
    {
        if (!is_string($routeName) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9-]*$/', $routeName)) {
            throw new HrManifestException("Nama route tidak valid pada {$manifestPath}");
        }
    }

    /** @return list<string> */
    private function validateMethods(mixed $methods, string $routeName, string $manifestPath): array
    {
        $allowed = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];
        if (!is_array($methods) || $methods === []) {
            throw new HrManifestException("Method route {$routeName} tidak valid pada {$manifestPath}");
        }
        $normalized = [];
        foreach ($methods as $method) {
            $method = is_string($method) ? strtoupper($method) : '';
            if (!in_array($method, $allowed, true) || in_array($method, $normalized, true)) {
                throw new HrManifestException("Method route {$routeName} tidak valid pada {$manifestPath}");
            }
            $normalized[] = $method;
        }

        return $normalized;
    }
}
