<?php

declare(strict_types=1);

use app\HRD\Modules\MasterData\Controllers\MasterDataController;

return [
    'name' => 'master-data', 'workspace' => 'hrd',
    'permissions' => ['hrd.master.view', 'hrd.master.manage', 'hrd.assignment.view', 'hrd.assignment.manage'],
    'routes' => [
        'HRD-MasterData-Index' => ['class' => MasterDataController::class, '@' => 'index', 'methods' => ['GET'], 'permission' => 'hrd.master.view'],
        'HRD-MasterData-Department' => ['class' => MasterDataController::class, '@' => 'department', 'methods' => ['POST'], 'permission' => 'hrd.master.manage'],
        'HRD-MasterData-Assignment' => ['class' => MasterDataController::class, '@' => 'assignment', 'methods' => ['POST'], 'permission' => 'hrd.assignment.manage'],
        'HRD-MasterData-Archive' => ['class' => MasterDataController::class, '@' => 'archive', 'methods' => ['POST'], 'permission' => 'hrd.master.manage'],
    ],
    'navigation' => [
        ['label' => 'Data Karyawan', 'route' => 'HRD-MasterData-Index', 'icon' => 'fa fa-id-badge', 'permission' => 'hrd.master.view', 'order' => 20],
        ['label' => 'Organisasi', 'route' => 'HRD-MasterData-Index', 'icon' => 'fa fa-sitemap', 'permission' => 'hrd.master.view', 'order' => 21],
    ],
];
