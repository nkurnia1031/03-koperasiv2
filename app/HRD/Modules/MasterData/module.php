<?php

declare(strict_types=1);

use app\HRD\Modules\MasterData\Controllers\MasterDataController;

return [
    'name' => 'master-data', 'workspace' => 'hrd',
    'permissions' => ['hrd.master.view', 'hrd.master.manage', 'hrd.assignment.view', 'hrd.assignment.manage'],
    'routes' => [
        'HRD-Organisasi' => ['class' => MasterDataController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.master.view', 'response' => 'html'],
        'HRD-MasterData-Index' => ['class' => MasterDataController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.master.view', 'response' => 'html'],
        'HRD-Organisasi-Api' => ['class' => MasterDataController::class, '@' => 'IndexApi', 'methods' => ['GET'], 'permission' => 'hrd.master.view', 'response' => 'json'],
        'HRD-MasterData-Index-Api' => ['class' => MasterDataController::class, '@' => 'IndexApi', 'methods' => ['GET'], 'permission' => 'hrd.master.view', 'response' => 'json'],
        'HRD-Organisasi-Save' => ['class' => MasterDataController::class, '@' => 'save', 'methods' => ['POST'], 'permission' => 'hrd.master.manage', 'response' => 'json'],
        'HRD-MasterData-Department' => ['class' => MasterDataController::class, '@' => 'department', 'methods' => ['POST'], 'permission' => 'hrd.master.manage', 'response' => 'json'],
        'HRD-MasterData-Assignment' => ['class' => MasterDataController::class, '@' => 'assignment', 'methods' => ['POST'], 'permission' => 'hrd.assignment.manage', 'response' => 'json'],
        'HRD-Organisasi-Assignment' => ['class' => MasterDataController::class, '@' => 'assignment', 'methods' => ['POST'], 'permission' => 'hrd.assignment.manage', 'response' => 'json'],
        'HRD-Organisasi-Employee-Api' => ['class' => MasterDataController::class, '@' => 'employeeApi', 'methods' => ['GET'], 'permission' => 'hrd.assignment.view', 'response' => 'json'],
        'HRD-Organisasi-Archive' => ['class' => MasterDataController::class, '@' => 'archive', 'methods' => ['POST'], 'permission' => 'hrd.master.manage', 'response' => 'json'],
        'HRD-MasterData-Archive' => ['class' => MasterDataController::class, '@' => 'archive', 'methods' => ['POST'], 'permission' => 'hrd.master.manage', 'response' => 'json'],
        'HRD-Organisasi-Restore' => ['class' => MasterDataController::class, '@' => 'restore', 'methods' => ['POST'], 'permission' => 'hrd.master.manage', 'response' => 'json'],
    ],
    'navigation' => [[
        'label' => 'Organisasi', 'route' => 'HRD-Organisasi', 'icon' => 'fa fa-sitemap',
        'permission' => 'hrd.master.view', 'order' => 30,
    ]],
];
