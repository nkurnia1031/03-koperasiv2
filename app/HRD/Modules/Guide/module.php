<?php

declare(strict_types=1);

use app\HRD\Modules\Guide\Controllers\GuideController;

return [
    'name' => 'guide',
    'workspace' => 'hrd',
    'permissions' => ['hrd.guide.view'],
    'routes' => [
        'HRD-Guide' => ['class' => GuideController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.guide.view', 'response' => 'html'],
        'HRD-Guide-Detail' => ['class' => GuideController::class, '@' => 'detail', 'methods' => ['GET'], 'permission' => 'hrd.guide.view', 'response' => 'html'],
    ],
    'navigation' => [[
        'label' => 'Panduan', 'route' => 'HRD-Guide', 'icon' => 'fa fa-book-open',
        'permission' => 'hrd.guide.view', 'order' => 3,
    ]],
];
