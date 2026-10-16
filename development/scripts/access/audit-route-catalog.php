<?php

declare(strict_types=1);

/**
 * Read-only report for the production route and permission catalogs in /router.
 * With --write, only the development Markdown report is updated.
 */

$root = dirname(__DIR__, 3);
require $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

$routePath = $root . '/router/routes.php';
if (!is_file($routePath)) {
    throw new RuntimeException('Registry route root tidak ditemukan di /router/routes.php.');
}

$routes = (new router\RouteRegistry(require $routePath))->all();
$permissions = app\Access\PermissionCatalog::fromRuntime();
$modules = (new app\HRD\Kernel\ModuleRegistry())->all();

$workspaceCounts = [];
foreach ($routes as $route) {
    $workspaceCounts[$route['workspace']] = ($workspaceCounts[$route['workspace']] ?? 0) + 1;
}
ksort($workspaceCounts, SORT_STRING);

$markdown = [
    '# Registry Route dan Permission',
    '',
    '> Sumber runtime: definisi route dan permission di /router. Laporan ini hanya artefak dokumentasi.',
    '',
    '## Ringkasan',
    '',
    '- Route: **' . count($routes) . '**.',
    '- Permission katalog: **' . count($permissions) . '**, termasuk permission service tanpa route langsung.',
    '- Modul HRD: **' . count($modules) . '**.',
];
foreach ($workspaceCounts as $workspace => $count) {
    $markdown[] = '- Workspace ' . $workspace . ': **' . $count . '** route.';
}
$markdown[] = '';
$markdown[] = '## Routes';
$markdown[] = '';
$markdown[] = '| Route | Alias | Handler | Method | Response | Workspace | Permission | Status | Default roles |';
$markdown[] = '|---|---|---|---|---|---|---|---|---|';

foreach ($routes as $route) {
    $cell = static fn (string $value): string => str_replace(['|', "\r", "\n"], ['\\|', '', '<br>'], $value);
    $markdown[] = '| ' . $cell((string) $route['route'])
        . ' | ' . $cell(implode(', ', $route['aliases']))
        . ' | ' . $cell((string) $route['handler'])
        . ' | ' . $cell(implode(', ', $route['methods']))
        . ' | ' . $cell((string) $route['response'])
        . ' | ' . $cell((string) $route['workspace'])
        . ' | ' . $cell((string) $route['permission'])
        . ' | ' . $cell((string) $route['status'])
        . ' | ' . $cell(implode(', ', $route['default_role_codes'])) . ' |';
}

$supplemental = require $root . '/router/permissions.php';
$markdown[] = '';
$markdown[] = '## Permission Service Tanpa Route Langsung';
$markdown[] = '';
$markdown[] = '| Permission | Workspace | Modul | Risiko |';
$markdown[] = '|---|---|---|---|';
foreach ($supplemental as $permission) {
    $markdown[] = '| ' . $permission['code'] . ' | ' . $permission['workspace']
        . ' | ' . $permission['module'] . ' | ' . $permission['risk'] . ' |';
}
$markdown[] = '';
$output = implode(PHP_EOL, $markdown) . PHP_EOL;

if (in_array('--write', $argv, true)) {
    $directory = $root . '/development/Rencana/ACCESS';
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }
    $reportPath = $directory . DIRECTORY_SEPARATOR . 'ROUTE-PERMISSION-MATRIX.md';
    if (file_put_contents($reportPath, $output) === false) {
        throw new RuntimeException('Laporan route-permission gagal ditulis.');
    }
    echo 'Wrote ' . count($routes) . ' root routes and ' . count($permissions) . ' permissions to ' . $reportPath . PHP_EOL;
    exit(0);
}

echo $output;
