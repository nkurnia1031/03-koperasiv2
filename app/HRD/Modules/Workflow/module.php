<?php

declare(strict_types=1);

use app\HRD\Modules\Workflow\Controllers\WorkflowController;

return [
    'name' => 'workflow',
    'workspace' => 'hrd',
    // hrd.audit.view is owned by the Identity module; do not redeclare it globally.
    'permissions' => ['hrd.approval.inbox', 'hrd.approval.decide', 'hrd.workflow.manage', 'hrd.notification.view'],
    'routes' => [
        'HRD-Approval' => ['class' => WorkflowController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.approval.inbox', 'response' => 'html'],
        'HRD-Approval-Api' => ['class' => WorkflowController::class, '@' => 'InboxApi', 'methods' => ['GET'], 'permission' => 'hrd.approval.inbox', 'response' => 'json'],
        'HRD-Approval-Detail-Api' => ['class' => WorkflowController::class, '@' => 'DetailApi', 'methods' => ['GET'], 'permission' => 'hrd.approval.inbox', 'response' => 'json'],
        'HRD-Approval-Submit' => ['class' => WorkflowController::class, '@' => 'submit', 'methods' => ['POST'], 'permission' => 'hrd.approval.decide', 'response' => 'json'],
        'HRD-Approval-Decide' => ['class' => WorkflowController::class, '@' => 'decide', 'methods' => ['POST'], 'permission' => 'hrd.approval.decide', 'response' => 'json'],
        'HRD-Notifikasi' => ['class' => WorkflowController::class, '@' => 'NotificationsPage', 'methods' => ['GET'], 'permission' => 'hrd.notification.view', 'response' => 'html'],
        'HRD-Notifikasi-Api' => ['class' => WorkflowController::class, '@' => 'notificationsApi', 'methods' => ['GET'], 'permission' => 'hrd.notification.view', 'response' => 'json'],
        'HRD-Notifikasi-Read' => ['class' => WorkflowController::class, '@' => 'readNotification', 'methods' => ['POST'], 'permission' => 'hrd.notification.view', 'response' => 'json'],
    ],
    'navigation' => [[
        'label' => 'Approval', 'route' => 'HRD-Approval', 'icon' => 'fa fa-check-circle', 'permission' => 'hrd.approval.inbox', 'order' => 40,
    ], [
        'label' => 'Notifikasi', 'route' => 'HRD-Notifikasi', 'icon' => 'fa fa-bell', 'permission' => 'hrd.notification.view', 'order' => 50,
    ]],
];
