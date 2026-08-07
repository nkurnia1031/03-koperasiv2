<?php

declare(strict_types=1);

namespace app\HRD\Kernel;

final class ModuleValidator
{
    public function __construct(private readonly ModuleRegistry $registry)
    {
    }

    /**
     * @return array{modules:int,routes:int,permissions:int,navigation:int}
     */
    public function summary(): array
    {
        $modules = $this->registry->all();
        $routes = 0;
        $permissions = 0;
        $navigation = 0;

        foreach ($modules as $module) {
            $routes += count($module['routes']);
            $permissions += count($module['permissions']);
            $navigation += count($module['navigation']);
        }

        return [
            'modules' => count($modules),
            'routes' => $routes,
            'permissions' => $permissions,
            'navigation' => $navigation,
        ];
    }
}
