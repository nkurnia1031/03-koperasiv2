<?php

declare(strict_types=1);

use Tests\Access\SqliteAuthorizationFixture;
use router\RouteRegistry;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';
require_once $root . '/development/tests/Access/SqliteAuthorizationFixture.php';

$fixture = SqliteAuthorizationFixture::create();
$roles = array_values(array_filter(
    $fixture['roles'],
    static fn (array $role): bool => $role['workspace'] === 'cooperative'
        && $role['is_system'] === 1
        && $role['code'] !== 'cooperative_member'
));
$roleCodes = array_values(array_map(
    static fn (array $role): string => $role['code'],
    $roles
));
sort($roleCodes, SORT_STRING);

$registry = new RouteRegistry(require $root . '/router/routes.php');
$routes = [];
$blockedProtectedGetRoute = null;
foreach ($registry->all() as $route) {
    if ($route['workspace'] === 'cooperative') {
        $routes[$route['route']] = [
            'route' => $route['route'],
            'workspace' => $route['workspace'],
            'permission' => $route['permission'],
            'methods' => $route['methods'],
            'response' => $route['response'],
            'status' => $route['status'],
            'default_role_codes' => $route['default_role_codes'],
        ];
    }

    if ($blockedProtectedGetRoute === null
        && $route['status'] === 'blocked'
        && $route['permission'] !== 'auth: public'
        && in_array('GET', $route['methods'], true)
    ) {
        $blockedProtectedGetRoute = [
            'route' => $route['route'],
            'method' => 'GET',
            'workspace' => $route['workspace'],
        ];
    }
}

if ($roleCodes === [] || !isset($fixture['actors']['super_admin']) || $blockedProtectedGetRoute === null) {
    fwrite(STDERR, "The live cooperative role catalog or protected blocked route is incomplete.\n");
    exit(2);
}

fwrite(STDOUT, json_encode([
    'roles' => $roleCodes,
    'super_admin_seeded' => true,
    'routes' => $routes,
    'blocked_protected_get_route' => $blockedProtectedGetRoute,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
