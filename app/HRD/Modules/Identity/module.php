<?php

declare(strict_types=1);

use app\HRD\Modules\Identity\Controllers\IdentityController;

return [
    'name' => 'identity',
    'workspace' => 'hrd',
    'permissions' => [
        'hrd.employee.view', 'hrd.employee.manage',
        'hrd.employee.sensitive', 'hrd.role.manage', 'hrd.audit.view',
    ],
    'routes' => [
        'HRD-Karyawan' => ['class' => IdentityController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.employee.view', 'response' => 'html'],
        'HRD-Karyawan-Api' => ['class' => IdentityController::class, '@' => 'IndexApi', 'methods' => ['GET'], 'permission' => 'hrd.employee.view', 'response' => 'json'],
        'HRD-Karyawan-Options-Api' => ['class' => IdentityController::class, '@' => 'OptionsApi', 'methods' => ['GET'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-Karyawan-Detail-Api' => ['class' => IdentityController::class, '@' => 'DetailApi', 'methods' => ['GET'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-Karyawan-IDCard' => ['class' => IdentityController::class, '@' => 'IdCard', 'methods' => ['GET'], 'permission' => 'hrd.employee.view', 'response' => 'html'],
        'HRD-Karyawan-CRUD' => ['class' => IdentityController::class, '@' => 'create', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-Karyawan-Update' => ['class' => IdentityController::class, '@' => 'update', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-Karyawan-Activate-Pending' => ['class' => IdentityController::class, '@' => 'activatePending', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-Karyawan-Bulk-Status' => ['class' => IdentityController::class, '@' => 'bulkStatus', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-Karyawan-Separate' => ['class' => IdentityController::class, '@' => 'separate', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-Karyawan-Archive' => ['class' => IdentityController::class, '@' => 'archive', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-Karyawan-Login-As' => ['class' => IdentityController::class, '@' => 'loginAs', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'redirect'],
        'HRD-Identity-Employees' => ['class' => IdentityController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.employee.view', 'response' => 'html'],
        'HRD-Identity-Employees-Api' => ['class' => IdentityController::class, '@' => 'IndexApi', 'methods' => ['GET'], 'permission' => 'hrd.employee.view', 'response' => 'json'],
        'HRD-Identity-Link' => ['class' => IdentityController::class, '@' => 'link', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-Identity-Roles' => ['class' => IdentityController::class, '@' => 'assignRole', 'methods' => ['POST'], 'permission' => 'hrd.role.manage', 'response' => 'json'],
        'HRD-Identity-Roles-Revoke' => ['class' => IdentityController::class, '@' => 'revokeRole', 'methods' => ['DELETE'], 'permission' => 'hrd.role.manage', 'response' => 'json'],
    ],
    'navigation' => [[
        'label' => 'Karyawan', 'route' => 'HRD-Karyawan', 'icon' => 'fa fa-users',
        'permission' => 'hrd.employee.view', 'order' => 10,
    ]],
];
