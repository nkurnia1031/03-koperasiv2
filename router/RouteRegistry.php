<?php

declare(strict_types=1);

namespace router;

use InvalidArgumentException;

/**
 * Validated lookup for executable route definitions.
 * Policy data is kept with the route so dispatch cannot select a handler without
 * also carrying its method, response, workspace, status, and permission.
 */
final class RouteRegistry
{
    /** @var list<string> */
    private const STATUSES = ['active', 'migrated', 'legacy', 'blocked'];

    /** @var list<array<string, mixed>> */
    private array $routes = [];

    /** @var array<string, array<string, mixed>> */
    private array $lookups = [];

    /** @param list<array<string, mixed>> $routes */
    public function __construct(array $routes)
    {
        foreach ($routes as $route) {
            $normalized = $this->validateAndNormalize($route);
            $name = $normalized['route'];

            if (isset($this->lookups[$name])) {
                throw new InvalidArgumentException('Nama route atau alias duplikat: ' . $name);
            }
            $this->lookups[$name] = $normalized;
            $this->routes[] = $normalized;

            foreach ($normalized['aliases'] as $alias) {
                if (isset($this->lookups[$alias])) {
                    throw new InvalidArgumentException('Nama route atau alias duplikat: ' . $alias);
                }
                $this->lookups[$alias] = $normalized;
            }
        }
    }

    /** @return array<string, mixed>|null */
    public function resolve(string $nameOrAlias): ?array
    {
        return $this->lookups[$nameOrAlias] ?? null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->routes;
    }

    /** @param array<string, mixed> $route @return array<string, mixed> */
    private function validateAndNormalize(array $route): array
    {
        $name = $route['route'] ?? null;
        $handler = $route['handler'] ?? null;
        $permission = $route['permission'] ?? null;
        $status = $route['status'] ?? null;
        $workspace = $route['workspace'] ?? null;
        $response = $route['response'] ?? null;
        $methods = $route['methods'] ?? null;
        $aliases = $route['aliases'] ?? [];
        $defaultRoleCodes = $route['default_role_codes'] ?? [];

        if (!is_string($name) || trim($name) === '') {
            throw new InvalidArgumentException('Route wajib memiliki nama yang tidak kosong.');
        }
        if (!is_string($handler) || trim($handler) === '') {
            throw new InvalidArgumentException('Route wajib memiliki handler yang tidak kosong: ' . $name);
        }
        $handlerParts = explode('::', trim($handler));
        if (count($handlerParts) !== 2 || trim($handlerParts[0]) === '' || trim($handlerParts[1]) === '') {
            throw new InvalidArgumentException('Handler route harus memakai format Class::method: ' . $name);
        }
        if (!is_string($permission) || trim($permission) === '') {
            throw new InvalidArgumentException('Route wajib memiliki permission yang tidak kosong: ' . $name);
        }
        if (!is_string($status) || !in_array(trim($status), self::STATUSES, true)) {
            throw new InvalidArgumentException('Status route tidak dikenal: ' . $name);
        }
        if (!in_array($workspace, ['public', 'cooperative', 'hrd'], true)) {
            throw new InvalidArgumentException('Workspace route tidak dikenal: ' . $name);
        }
        if (!in_array($response, ['html', 'json', 'download', 'file', 'redirect'], true)) {
            throw new InvalidArgumentException('Format response route tidak dikenal: ' . $name);
        }
        if (!is_array($methods) || $methods === []) {
            throw new InvalidArgumentException('Route wajib memiliki minimal satu method: ' . $name);
        }

        $normalizedMethods = [];
        foreach ($methods as $method) {
            if (!is_string($method)) {
                throw new InvalidArgumentException('Method route harus berupa string: ' . $name);
            }
            $method = strtoupper(trim($method));
            if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                throw new InvalidArgumentException('Method route tidak didukung: ' . $name);
            }
            if (in_array($method, $normalizedMethods, true)) {
                throw new InvalidArgumentException('Method route duplikat: ' . $name);
            }
            $normalizedMethods[] = $method;
        }

        if (!is_array($aliases)) {
            throw new InvalidArgumentException('Alias route harus berupa daftar: ' . $name);
        }
        $normalizedAliases = [];
        foreach ($aliases as $alias) {
            if (!is_string($alias) || trim($alias) === '' || $alias === $name) {
                throw new InvalidArgumentException('Alias route tidak valid: ' . $name);
            }
            if (in_array($alias, $normalizedAliases, true)) {
                throw new InvalidArgumentException('Alias route duplikat: ' . $alias);
            }
            $normalizedAliases[] = $alias;
        }

        if (!is_array($defaultRoleCodes)) {
            throw new InvalidArgumentException('Default role route harus berupa daftar: ' . $name);
        }
        $normalizedDefaultRoleCodes = [];
        foreach ($defaultRoleCodes as $roleCode) {
            if (!is_string($roleCode) || preg_match('/^cooperative_[a-z0-9_]+$/', $roleCode) !== 1) {
                throw new InvalidArgumentException('Kode default role route tidak valid: ' . $name);
            }
            if (!in_array($roleCode, $normalizedDefaultRoleCodes, true)) {
                $normalizedDefaultRoleCodes[] = $roleCode;
            }
        }

        $route['route'] = $name;
        $route['aliases'] = $normalizedAliases;
        $route['default_role_codes'] = $normalizedDefaultRoleCodes;
        $route['handler'] = trim($handler);
        $route['methods'] = $normalizedMethods;
        $route['response'] = $response;
        $route['workspace'] = $workspace;
        $route['permission'] = trim($permission);
        $route['status'] = trim($status);

        return $route;
    }
}
