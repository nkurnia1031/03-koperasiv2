<?php

declare(strict_types=1);

use app\HRD\Modules\Access\Controllers\AccessController;

return [
    'name' => 'access',
    'workspace' => 'hrd',
    'permissions' => [
        'access.role.view', 'access.role.manage', 'access.permission.view',
        'access.assignment.manage', 'access.audit.view',
    ],
    'routes' => [
        'Access-Role' => ['class' => AccessController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'access.role.view', 'response' => 'html'],
        'Access-Role-Api' => ['class' => AccessController::class, '@' => 'RoleApi', 'methods' => ['GET'], 'permission' => 'access.role.view', 'response' => 'json'],
        'Access-Permission-Api' => ['class' => AccessController::class, '@' => 'PermissionApi', 'methods' => ['GET'], 'permission' => 'access.permission.view', 'response' => 'json'],
        'Access-Role-CRUD' => ['class' => AccessController::class, '@' => 'RoleCrud', 'methods' => ['POST'], 'permission' => 'access.role.manage', 'response' => 'json'],
        'Access-Role-Permissions' => ['class' => AccessController::class, '@' => 'RolePermissions', 'methods' => ['POST'], 'permission' => 'access.role.manage', 'response' => 'json'],
        'Access-Account-Roles' => ['class' => AccessController::class, '@' => 'AccountRoles', 'methods' => ['POST', 'DELETE'], 'permission' => 'access.assignment.manage', 'response' => 'json'],
        'Access-Role-Archive' => ['class' => AccessController::class, '@' => 'ArchiveRole', 'methods' => ['POST'], 'permission' => 'access.role.manage', 'response' => 'json'],
        'Access-Role-Restore' => ['class' => AccessController::class, '@' => 'RestoreRole', 'methods' => ['POST'], 'permission' => 'access.role.manage', 'response' => 'json'],
        'Access-Audit-Api' => ['class' => AccessController::class, '@' => 'AuditApi', 'methods' => ['GET'], 'permission' => 'access.audit.view', 'response' => 'json'],
    ],
    'navigation' => [[
        'label' => 'Role & Akses', 'route' => 'Access-Role', 'icon' => 'fa fa-user-shield',
        'permission' => 'access.role.view', 'order' => 20,
    ]],
];
