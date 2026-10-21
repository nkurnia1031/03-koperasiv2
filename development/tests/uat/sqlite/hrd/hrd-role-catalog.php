<?php

declare(strict_types=1);

use Tests\Access\SqliteAuthorizationFixture;
use router\RouteRegistry;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';
require_once $root . '/development/tests/Access/SqliteAuthorizationFixture.php';

$fixture = SqliteAuthorizationFixture::create();
$fixtureRoleCodes = array_values(array_map(
    static fn (array $role): string => $role['code'],
    array_filter(
        $fixture['roles'],
        static fn (array $role): bool => $role['workspace'] === 'hrd'
    )
));
$seedRoleCodes = $fixtureRoleCodes;
sort($seedRoleCodes, SORT_STRING);
sort($fixtureRoleCodes, SORT_STRING);

$permissions = SqliteAuthorizationFixture::hrdRoutePermissionRoles();
$registry = new RouteRegistry(require $root . '/router/routes.php');
$routes = [];
$blockedProtectedGetRoute = null;
foreach ($registry->all() as $route) {
    if ($route['workspace'] === 'hrd') {
        $routes[$route['route']] = [
            'route' => $route['route'],
            'workspace' => $route['workspace'],
            'permission' => $route['permission'],
            'methods' => $route['methods'],
            'response' => $route['response'],
            'status' => $route['status'],
        ];

        if ($route['permission'] !== 'auth: public' && !array_key_exists($route['permission'], $permissions)) {
            fwrite(STDERR, "An HRD route permission is missing from the explicit role policy.\n");
            exit(2);
        }
    }

    if ($blockedProtectedGetRoute === null
        && $route['status'] === 'blocked'
        && $route['permission'] !== 'auth: public'
        && in_array('GET', $route['methods'], true)
    ) {
        $blockedProtectedGetRoute = [
            'route' => $route['route'],
            'workspace' => $route['workspace'],
            'method' => 'GET',
            'response' => $route['response'],
            'status' => $route['status'],
        ];
    }
}

$policyRoleCodes = array_values(array_unique(array_merge(...array_values($permissions))));
$policyRoleCodes[] = 'super_admin';
$policyRoleCodes = array_values(array_unique($policyRoleCodes));
sort($policyRoleCodes, SORT_STRING);

if ($seedRoleCodes === []
    || $seedRoleCodes !== $policyRoleCodes
    || !isset($fixture['actors']['super_admin'])
    || $blockedProtectedGetRoute === null
) {
    fwrite(STDERR, "The live HRD role catalog, permission policy, or protected blocked route is incomplete.\n");
    exit(3);
}

fwrite(STDOUT, json_encode([
    'roles' => $seedRoleCodes,
    'seed_role_codes' => $seedRoleCodes,
    'fixture_role_codes' => $fixtureRoleCodes,
    'super_admin_seeded' => true,
    'permissions' => $permissions,
    'routes' => $routes,
    'blocked_protected_get_route' => $blockedProtectedGetRoute,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
