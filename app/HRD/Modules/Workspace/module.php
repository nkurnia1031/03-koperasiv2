<?php

declare(strict_types=1);

use app\HRD\Modules\Workspace\Controllers\WorkspaceController;

return [
    'name' => 'workspace',
    'workspace' => 'hrd',
    'permissions' => ['hrd.workspace.access', 'hrd.workspace.switch'],
    'routes' => [
        'HRD-Dashboard' => ['class' => WorkspaceController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.workspace.access', 'response' => 'html'],
        'Workspace-Switch' => ['class' => WorkspaceController::class, '@' => 'switchWorkspace', 'methods' => ['POST'], 'permission' => 'hrd.workspace.access', 'response' => 'redirect'],
        'HRD-Karyawan-Stop-Impersonation' => ['class' => WorkspaceController::class, '@' => 'stopImpersonation', 'methods' => ['POST'], 'permission' => 'hrd.workspace.access', 'response' => 'redirect'],
    ],
    'navigation' => [[
        'label' => 'Dashboard HRD', 'route' => 'HRD-Dashboard', 'icon' => 'fa fa-th-large',
        'permission' => 'hrd.workspace.access', 'order' => 1,
    ]],
];
