<?php

declare(strict_types=1);

use app\HRD\Modules\Attendance\Controllers\AttendanceController;

return [
    'name' => 'attendance',
    'workspace' => 'hrd',
    'permissions' => ['hrd.attendance.self', 'hrd.attendance.view', 'hrd.attendance.manage'],
    'routes' => [
        'HRD-Absensi' => ['class' => AttendanceController::class, '@' => 'Index', 'methods' => ['GET'], 'permission' => 'hrd.attendance.self', 'response' => 'html'],
        'HRD-Absensi-Api' => ['class' => AttendanceController::class, '@' => 'StatusApi', 'methods' => ['GET'], 'permission' => 'hrd.attendance.self', 'response' => 'json'],
        'HRD-Absensi-Location-Check' => ['class' => AttendanceController::class, '@' => 'ValidateLocation', 'methods' => ['POST'], 'permission' => 'hrd.attendance.self', 'response' => 'json'],
        'HRD-Absensi-Management' => ['class' => AttendanceController::class, '@' => 'Management', 'methods' => ['GET'], 'permission' => 'hrd.attendance.view', 'response' => 'html'],
        'HRD-Absensi-Management-Api' => ['class' => AttendanceController::class, '@' => 'ManagementApi', 'methods' => ['GET'], 'permission' => 'hrd.attendance.view', 'response' => 'json'],
        'HRD-Absensi-Management-Invalidate' => ['class' => AttendanceController::class, '@' => 'Invalidate', 'methods' => ['POST'], 'permission' => 'hrd.attendance.manage', 'response' => 'json'],
        'HRD-Absensi-Management-Restore' => ['class' => AttendanceController::class, '@' => 'Restore', 'methods' => ['POST'], 'permission' => 'hrd.attendance.manage', 'response' => 'json'],
        'HRD-Absensi-Management-Bulk-Validity' => ['class' => AttendanceController::class, '@' => 'BulkValidity', 'methods' => ['POST'], 'permission' => 'hrd.attendance.manage', 'response' => 'json'],
        'HRD-Absensi-Management-Location' => ['class' => AttendanceController::class, '@' => 'SaveLocation', 'methods' => ['POST'], 'permission' => 'hrd.attendance.manage', 'response' => 'json'],
        'HRD-Absensi-Management-Geofence' => ['class' => AttendanceController::class, '@' => 'SaveGeofenceSetting', 'methods' => ['POST'], 'permission' => 'hrd.attendance.manage', 'response' => 'json'],
        'HRD-Absensi-Management-Photo' => ['class' => AttendanceController::class, '@' => 'Proof', 'methods' => ['GET'], 'permission' => 'hrd.attendance.view', 'response' => 'file'],
        'HRD-Absensi-QR' => ['class' => AttendanceController::class, '@' => 'QrPage', 'methods' => ['GET'], 'permission' => 'hrd.attendance.manage', 'response' => 'html'],
        'HRD-Absensi-CheckIn' => ['class' => AttendanceController::class, '@' => 'checkIn', 'methods' => ['POST'], 'permission' => 'hrd.attendance.self', 'response' => 'json'],
        'HRD-Absensi-CheckOut' => ['class' => AttendanceController::class, '@' => 'checkOut', 'methods' => ['POST'], 'permission' => 'hrd.attendance.self', 'response' => 'json'],
    ],
    'navigation' => [
        [
            'label' => 'Absensi', 'route' => 'HRD-Absensi', 'icon' => 'fa fa-user-clock',
            'permission' => 'hrd.attendance.self', 'audience' => 'employee', 'order' => 25,
        ],
        [
            'label' => 'Manajemen Absensi', 'route' => 'HRD-Absensi-Management', 'icon' => 'fa fa-clipboard-check',
            'permission' => 'hrd.attendance.view', 'order' => 20,
        ],
    ],
];
