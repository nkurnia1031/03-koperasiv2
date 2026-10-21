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
        static fn (array $role): bool => $role['workspace'] === 'cooperative'
    )
));

$seedPath = $root . '/db/migrations/20260812013000_access_cooperative_role_mapping.php';
$seedSource = file_get_contents($seedPath);
if (!is_string($seedSource)
    || preg_match('/private\s+const\s+ROLES\s*=\s*\[(.*?)^\s*\];/ms', $seedSource, $seedMatches) !== 1
) {
    fwrite(STDERR, "Cannot discover cooperative roles from the current role seed source.\n");
    exit(2);
}

$declaredRoleCount = preg_match_all(
    "/^[ \\t]*'(?P<code>cooperative_[a-z0-9_]+)'[ \\t]*=>/m",
    $seedMatches[1],
    $declaredRoleMatches
);
$parsedRoleCount = preg_match_all(
    "/^[ \\t]*'(?P<code>[a-z0-9_]+)'[ \\t]*=>[ \\t]*\\[[ \\t]*'[^']*',[ \\t]*'(?P<workspace>[a-z_]+)',[ \\t]*(?P<is_system>[01])[ \\t]*\\],[ \\t]*$/m",
    $seedMatches[1],
    $seedRoleMatches,
    PREG_SET_ORDER
);
$seedRoles = [];
foreach ($seedRoleMatches as $seedRole) {
    if ($seedRole['workspace'] === 'cooperative') {
        $seedRoles[$seedRole['code']] = (int) $seedRole['is_system'];
    }
}
if ($declaredRoleCount === false
    || $parsedRoleCount === false
    || $declaredRoleCount < 1
    || $declaredRoleCount !== $parsedRoleCount
    || count($seedRoles) !== $declaredRoleCount
) {
    fwrite(STDERR, "The cooperative role seed source contains a role entry the catalog cannot parse safely.\n");
    exit(2);
}

$seedRoleCodes = array_values(array_filter(
    array_keys($seedRoles),
    static fn (string $roleCode): bool => $roleCode !== 'cooperative_member'
));
sort($seedRoleCodes, SORT_STRING);

$registry = new RouteRegistry(require $root . '/router/routes.php');
$routes = [];
$routeRoleCodes = [];
$blockedProtectedGetRoute = null;
foreach ($registry->all() as $route) {
    if ($route['workspace'] === 'cooperative') {
        foreach ($route['default_role_codes'] as $roleCode) {
            if ($roleCode !== 'cooperative_member' && $roleCode !== 'super_admin') {
                $routeRoleCodes[$roleCode] = true;
            }
        }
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

$routeRoleCodes = array_keys($routeRoleCodes);
sort($routeRoleCodes, SORT_STRING);
$roleCodes = array_values(array_unique(array_merge($seedRoleCodes, $routeRoleCodes)));
sort($roleCodes, SORT_STRING);
sort($fixtureRoleCodes, SORT_STRING);

if ($roleCodes === [] || !isset($fixture['actors']['super_admin']) || $blockedProtectedGetRoute === null) {
    fwrite(STDERR, "The live cooperative role catalog or protected blocked route is incomplete.\n");
    exit(2);
}

fwrite(STDOUT, json_encode([
    'roles' => $roleCodes,
    'seed_role_codes' => $seedRoleCodes,
    'route_role_codes' => $routeRoleCodes,
    'fixture_role_codes' => $fixtureRoleCodes,
    'super_admin_seeded' => true,
    'routes' => $routes,
    'blocked_protected_get_route' => $blockedProtectedGetRoute,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
