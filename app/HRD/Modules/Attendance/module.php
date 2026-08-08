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
        'HRD-Absensi-QR' => ['class' => AttendanceController::class, '@' => 'QrPage', 'methods' => ['GET'], 'permission' => 'hrd.attendance.manage', 'response' => 'html'],
        'HRD-Absensi-CheckIn' => ['class' => AttendanceController::class, '@' => 'checkIn', 'methods' => ['POST'], 'permission' => 'hrd.attendance.self', 'response' => 'json'],
        'HRD-Absensi-CheckOut' => ['class' => AttendanceController::class, '@' => 'checkOut', 'methods' => ['POST'], 'permission' => 'hrd.attendance.self', 'response' => 'json'],
    ],
    'navigation' => [[
        'label' => 'Absensi', 'route' => 'HRD-Absensi', 'icon' => 'fa fa-clock',
        'permission' => 'hrd.attendance.self', 'order' => 20,
    ]],
];
