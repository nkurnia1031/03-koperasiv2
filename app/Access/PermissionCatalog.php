<?php

declare(strict_types=1);

namespace app\Access;

final class PermissionCatalog
{
    /** @return list<array<string, mixed>> */
    public static function fromRuntime(): array
    {
        $catalog = [];
        $root = dirname(__DIR__, 2);
        $routePath = $root . '/router/routes.php';
        if (!is_file($routePath)) {
            return [];
        }

        foreach ((new \router\RouteRegistry(require $routePath))->all() as $route) {
            $code = (string) $route['permission'];
            if ($code === 'auth: public') {
                continue;
            }
            $catalog[$code] = self::record(
                $code,
                (string) $route['workspace'],
                (string) ($route['module'] ?? self::moduleFromCode($code)),
                (int) (($route['risk'] ?? 'medium') === 'critical' ? 0 : 100),
                (string) ($route['risk'] ?? 'medium')
            );
        }

        $supplementalPath = $root . '/router/permissions.php';
        if (is_file($supplementalPath)) {
            $supplemental = require $supplementalPath;
            if (!is_array($supplemental)) {
                throw new \UnexpectedValueException('Katalog /router/permissions.php harus mengembalikan daftar.');
            }
            foreach ($supplemental as $permission) {
                $code = $permission['code'] ?? null;
                if (!is_string($code) || $code === '' || $code === 'auth: public') {
                    throw new \UnexpectedValueException('Permission non-route /router harus memiliki code yang valid.');
                }
                if (isset($catalog[$code])) {
                    throw new \UnexpectedValueException('Permission non-route duplikat dengan registry route: ' . $code);
                }
                $catalog[$code] = self::record(
                    $code,
                    (string) ($permission['workspace'] ?? self::workspaceFromCode($code)),
                    (string) ($permission['module'] ?? self::moduleFromCode($code)),
                    (int) (($permission['risk'] ?? 'medium') === 'critical' ? 0 : 100),
                    (string) ($permission['risk'] ?? 'medium')
                );
            }
        }

        ksort($catalog, SORT_STRING);
        return array_values($catalog);
    }

    /** @return array<string, mixed> */
    public static function record(
        string $code,
        string $workspace,
        ?string $module = null,
        int $sortOrder = 100,
        string $risk = 'medium'
    ): array {
        return [
            'code' => $code,
            'name' => ucwords(str_replace(['.', '_', '-'], ' ', $code)),
            'description' => 'Permission ' . $code,
            'workspace' => $workspace,
            'module' => $module ?: self::moduleFromCode($code),
            'group_label' => ucfirst($module ?: self::moduleFromCode($code)),
            'risk_level' => in_array($risk, ['low', 'medium', 'high', 'critical'], true) ? $risk : 'medium',
            'sort_order' => $sortOrder,
            'is_system' => 1,
            'is_active' => 1,
        ];
    }

    private static function workspaceFromCode(string $code): string
    {
        return str_starts_with($code, 'coop.') ? 'cooperative' : 'hrd';
    }

    private static function moduleFromCode(string $code): string
    {
        $parts = explode('.', $code);
        return $parts[1] ?? $parts[0] ?? 'system';
    }
}
