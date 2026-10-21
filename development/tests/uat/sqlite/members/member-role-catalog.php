<?php

declare(strict_types=1);

use router\RouteRegistry;

$root = dirname(__DIR__, 5);
require $root . '/vendor/autoload.php';

$registry = new RouteRegistry(require $root . '/router/routes.php');
$codes = [];
foreach ($registry->all() as $route) {
    if (($route['workspace'] ?? null) !== 'cooperative') {
        continue;
    }
    foreach (($route['default_role_codes'] ?? []) as $code) {
        if (is_string($code) && str_starts_with($code, 'cooperative_member')) {
            $codes[$code] = true;
        }
    }
}

$codes = array_keys($codes);
sort($codes, SORT_STRING);
fwrite(STDOUT, json_encode($codes, JSON_UNESCAPED_SLASHES) . PHP_EOL);
