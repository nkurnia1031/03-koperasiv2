<?php

/**
 * Temporary compatibility bridge for controllers and the staged HRD bootstrap.
 * Route policy lives in /router and is never copied into this legacy shape.
 * This bridge is removed with the final dispatcher migration in issue #32.
 *
 * @var array<string, array{class: string, '@': string}> $route
 */
$route = [];
$rootRouteRegistry = new \router\RouteRegistry(require __DIR__ . '/router/routes.php');

foreach ($rootRouteRegistry->all() as $definition) {
    [$class, $method] = explode('::', $definition['handler'], 2);
    $legacyHandler = ['class' => $class, '@' => $method];
    $route[$definition['route']] = $legacyHandler;

    foreach ($definition['aliases'] as $alias) {
        $route[$alias] = $legacyHandler;
    }
}
