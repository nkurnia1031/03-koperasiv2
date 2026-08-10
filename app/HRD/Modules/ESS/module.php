<?php

declare(strict_types=1);

use app\HRD\Modules\ESS\Controllers\EssController;

return [
    'name' => 'ess',
    'workspace' => 'hrd',
    'permissions' => ['hrd.ess.self'],
    'routes' => [
        'HRD-ESS' => ['class' => EssController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.ess.self', 'response' => 'html'],
        'HRD-ESS-Api' => ['class' => EssController::class, '@' => 'StatusApi', 'methods' => ['GET'], 'permission' => 'hrd.ess.self', 'response' => 'json'],
    ],
    'navigation' => [[
        'label' => 'Beranda Saya', 'route' => 'HRD-ESS', 'icon' => 'fa fa-home',
        'permission' => 'hrd.ess.self', 'order' => 2,
    ]],
];
