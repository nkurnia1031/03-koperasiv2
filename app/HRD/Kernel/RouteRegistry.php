<?php

declare(strict_types=1);

namespace app\HRD\Kernel;

use app\HRD\Contracts\HrManifestException;

final class RouteRegistry
{
    /**
     * @param array<string, array<string, mixed>> $legacyRoutes
     * @param list<array<string, mixed>> $manifests
     * @return array<string, array<string, mixed>>
     */
    public function compile(array $legacyRoutes, array $manifests): array
    {
        $compiled = $legacyRoutes;

        foreach ($manifests as $manifest) {
            foreach ($manifest['routes'] as $name => $definition) {
                if (array_key_exists($name, $compiled)) {
                    throw new HrManifestException("Route HRD bertabrakan dengan route lama: {$name}");
                }

                $compiled[$name] = [
                    'class' => $definition['class'],
                    '@' => $definition['@'],
                    'akses' => null,
                    '_hrd' => [
                        'route' => $name,
                        'workspace' => $manifest['workspace'],
                        'module' => $manifest['name'],
                        'methods' => $definition['methods'],
                        'permission' => $definition['permission'],
                        'response' => $definition['response'],
                    ],
                ];
            }
        }

        return $compiled;
    }
}
