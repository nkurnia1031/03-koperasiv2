<?php

declare(strict_types=1);

use app\HRD\Modules\Identity\Controllers\IdentityController;

return [
    'name' => 'identity',
    'workspace' => 'hrd',
    'permissions' => [
        'hrd.workspace.access', 'hrd.employee.view', 'hrd.employee.manage',
        'hrd.employee.sensitive', 'hrd.role.manage', 'hrd.audit.view',
    ],
    'routes' => [
        'HRD-Identity-Employees' => ['class' => IdentityController::class, '@' => 'index', 'methods' => ['GET'], 'permission' => 'hrd.employee.view'],
        'HRD-Identity-Link' => ['class' => IdentityController::class, '@' => 'link', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage'],
        'HRD-Identity-Roles' => ['class' => IdentityController::class, '@' => 'assignRole', 'methods' => ['POST'], 'permission' => 'hrd.role.manage'],
        'HRD-Identity-Roles-Revoke' => ['class' => IdentityController::class, '@' => 'revokeRole', 'methods' => ['DELETE'], 'permission' => 'hrd.role.manage'],
    ],
    'navigation' => [[
        'label' => 'Karyawan', 'route' => 'HRD-Identity-Employees', 'icon' => 'fa fa-users',
        'permission' => 'hrd.employee.view', 'order' => 10,
    ]],
];
