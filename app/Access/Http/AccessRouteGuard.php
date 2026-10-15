<?php

declare(strict_types=1);

namespace app\Access\Http;

use InvalidArgumentException;
use app\Access\Kernel\AccessRouteCatalog;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Http\HrdResponse;
use app\HRD\Http\RequestNormalizer;
use app\HRD\Support\CsrfGuard;
use app\HRD\Support\JsonResponder;
use router\Authorization\AuthorizationMiddleware;
use router\RouteRegistry;

/** Compatibility adapter for legacy dispatchers migrating to the root router. */
final class AccessRouteGuard
{
    private readonly AuthorizationMiddleware $middleware;

    public function __construct(
        PermissionGate $permissionGate,
        private readonly ?AccessRouteCatalog $catalog = null,
        ?CsrfGuard $csrfGuard = null,
        ?RequestNormalizer $requestNormalizer = null,
        ?JsonResponder $jsonResponder = null
    ) {
        $this->middleware = new AuthorizationMiddleware(
            $permissionGate,
            $csrfGuard,
            $requestNormalizer,
            $jsonResponder
        );
    }

    /**
     * @param array<string, mixed> $legacyRoute
     * @param array<string, mixed> $session
     * @param array<string, string> $headers
     */
    public function authorize(
        string $routeName,
        array $legacyRoute,
        mixed $request,
        array $session,
        string $method,
        array $headers = []
    ): ?HrdResponse {
        $metadata = ($this->catalog ?? new AccessRouteCatalog())->forRoute($routeName, $legacyRoute);
        $handlerClass = $legacyRoute['class'] ?? null;
        $handlerMethod = $legacyRoute['@'] ?? null;
        if (!is_string($handlerClass) || trim($handlerClass) === ''
            || !is_string($handlerMethod) || trim($handlerMethod) === '') {
            $metadata['status'] = 'unclassified';
            $registry = new RouteRegistry([]);
        } else {
            $metadata['handler'] = trim($handlerClass) . '::' . trim($handlerMethod);
            $metadata['aliases'] = is_array($legacyRoute['aliases'] ?? null)
                ? array_values($legacyRoute['aliases'])
                : [];
            try {
                $registry = new RouteRegistry([$metadata]);
            } catch (InvalidArgumentException) {
                $registry = new RouteRegistry([]);
            }
        }

        return $this->middleware->authorize(
            $routeName,
            $registry,
            $request,
            $session,
            $method,
            $headers,
            is_string($metadata['response'] ?? null) ? $metadata['response'] : 'html'
        );
    }
}
