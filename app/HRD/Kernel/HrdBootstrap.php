<?php

declare(strict_types=1);

namespace app\HRD\Kernel;

use Throwable;

final class HrdBootstrap
{
    public function __construct(
        private readonly ?ModuleRegistry $modules = null,
        private readonly ?RouteRegistry $routes = null
    ) {
    }

    /**
     * @param array<string, array<string, mixed>> $legacyRoutes
     * @return array<string, array<string, mixed>>
     */
    public function register(array $legacyRoutes): array
    {
        try {
            $manifests = ($this->modules ?? new ModuleRegistry())->all();
            return ($this->routes ?? new RouteRegistry())->compile($legacyRoutes, $manifests);
        } catch (Throwable $exception) {
            error_log(sprintf('[HRD bootstrap] %s: %s', $exception::class, $exception->getMessage()));
            return $legacyRoutes;
        }
    }
}
