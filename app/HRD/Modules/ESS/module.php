<?php

declare(strict_types=1);

use app\HRD\Modules\ESS\Controllers\EssController;

return [
    'name' => 'ess',
    'workspace' => 'hrd',
    'permissions' => ['hrd.ess.self'],
    'shared_permissions' => ['hrd.employee.manage'],
    'routes' => [
        'HRD-ESS' => ['class' => EssController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.ess.self', 'response' => 'html'],
        'HRD-ESS-Api' => ['class' => EssController::class, '@' => 'StatusApi', 'methods' => ['GET'], 'permission' => 'hrd.ess.self', 'response' => 'json'],
        'HRD-ESS-Profile' => ['class' => EssController::class, '@' => 'ProfilePage', 'methods' => ['GET'], 'permission' => 'hrd.ess.self', 'response' => 'html'],
        'HRD-ESS-Profile-Update' => ['class' => EssController::class, '@' => 'ProfileUpdate', 'methods' => ['POST'], 'permission' => 'hrd.ess.self', 'response' => 'json'],
        'HRD-ESS-Downloads' => ['class' => EssController::class, '@' => 'DownloadsPage', 'methods' => ['GET'], 'permission' => 'hrd.ess.self', 'response' => 'html'],
        'HRD-ESS-Document-Download' => ['class' => EssController::class, '@' => 'DocumentDownload', 'methods' => ['GET'], 'permission' => 'hrd.ess.self', 'response' => 'file'],
        'HRD-ESS-Documents-Admin' => ['class' => EssController::class, '@' => 'DocumentsAdminPage', 'methods' => ['GET'], 'permission' => 'hrd.employee.manage', 'response' => 'html'],
        'HRD-ESS-Document-Upload' => ['class' => EssController::class, '@' => 'DocumentUpload', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-ESS-Document-Archive' => ['class' => EssController::class, '@' => 'DocumentArchive', 'methods' => ['POST'], 'permission' => 'hrd.employee.manage', 'response' => 'json'],
        'HRD-ESS-Document-Admin-Download' => ['class' => EssController::class, '@' => 'ManagementDocumentDownload', 'methods' => ['GET'], 'permission' => 'hrd.employee.manage', 'response' => 'file'],
    ],
    'navigation' => [[
        'label' => 'Beranda Saya', 'route' => 'HRD-ESS', 'icon' => 'fa fa-home',
        'permission' => 'hrd.ess.self', 'audience' => 'employee', 'order' => 2,
    ], [
        'label' => 'Profil Saya', 'route' => 'HRD-ESS-Profile', 'icon' => 'fa fa-user-circle',
        'permission' => 'hrd.ess.self', 'audience' => 'employee', 'order' => 3,
    ], [
        'label' => 'Unduhan Saya', 'route' => 'HRD-ESS-Downloads', 'icon' => 'fa fa-download',
        'permission' => 'hrd.ess.self', 'audience' => 'employee', 'order' => 4,
    ], [
        'label' => 'Dokumen Karyawan', 'route' => 'HRD-ESS-Documents-Admin', 'icon' => 'fa fa-file-upload',
        'permission' => 'hrd.employee.manage', 'order' => 12,
    ]],
];
