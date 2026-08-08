<?php

declare(strict_types=1);

use app\HRD\Modules\MasterData\Controllers\MasterDataController;

return [
    'name' => 'master-data', 'workspace' => 'hrd',
    'permissions' => ['hrd.master.view', 'hrd.master.manage', 'hrd.assignment.view', 'hrd.assignment.manage'],
    'routes' => [
        'HRD-MasterData-Index' => ['class' => MasterDataController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.master.view', 'response' => 'html'],
        'HRD-MasterData-Index-Api' => ['class' => MasterDataController::class, '@' => 'IndexApi', 'methods' => ['GET'], 'permission' => 'hrd.master.view', 'response' => 'json'],
        'HRD-MasterData-Department' => ['class' => MasterDataController::class, '@' => 'department', 'methods' => ['POST'], 'permission' => 'hrd.master.manage', 'response' => 'json'],
        'HRD-MasterData-Assignment' => ['class' => MasterDataController::class, '@' => 'assignment', 'methods' => ['POST'], 'permission' => 'hrd.assignment.manage', 'response' => 'json'],
        'HRD-MasterData-Archive' => ['class' => MasterDataController::class, '@' => 'archive', 'methods' => ['POST'], 'permission' => 'hrd.master.manage', 'response' => 'json'],
    ],
    // Tahap 04C akan mempublikasikan menu Organisasi. Route lama tetap
    // tersedia sebagai alias tersembunyi agar bookmark demo tidak rusak.
    'navigation' => [],
];
