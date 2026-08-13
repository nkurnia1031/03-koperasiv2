<?php

declare(strict_types=1);

namespace app\Access;

use app\HRD\Kernel\ModuleRegistry;

final class PermissionCatalog
{
    /** @return list<array<string, mixed>> */
    public static function fromRuntime(?ModuleRegistry $registry = null): array
    {
        $catalog = [];
        foreach (($registry ?? new ModuleRegistry())->all() as $module) {
            foreach ($module['permissions'] as $index => $code) {
                $catalog[$code] = self::record((string) $code, (string) $module['workspace'], (string) $module['name'], $index);
            }
        }

        $matrixPath = dirname(__DIR__, 2) . '/Rencana/ACCESS/route-permission-matrix.php';
        if (is_file($matrixPath)) {
            $matrix = require $matrixPath;
            foreach (($matrix['routes'] ?? []) as $route) {
                $code = $route['permission'] ?? null;
                if (!is_string($code) || $code === '' || $code === 'auth: public') {
                    continue;
                }
                $workspace = (string) ($route['workspace'] ?? self::workspaceFromCode($code));
                $catalog[$code] = self::record(
                    $code,
                    $workspace,
                    self::moduleFromCode($code),
                    (int) ($route['risk'] === 'critical' ? 0 : 100),
                    (string) ($route['risk'] ?? 'medium')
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
