<?php

declare(strict_types=1);

use app\HRD\Modules\Leave\Controllers\LeaveController;

return ['name'=>'leave','workspace'=>'hrd','permissions'=>['hrd.leave.self','hrd.leave.view','hrd.leave.manage','hrd.leave.balance.adjust','hrd.permission.self','hrd.permission.manage'],'routes'=>[
    'HRD-Leave'=>['class'=>LeaveController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.leave.self','response'=>'html'],
    'HRD-Leave-Api'=>['class'=>LeaveController::class,'@'=>'StatusApi','methods'=>['GET'],'permission'=>'hrd.leave.self','response'=>'json'],
    'HRD-Leave-Preview-Api'=>['class'=>LeaveController::class,'@'=>'PreviewApi','methods'=>['GET'],'permission'=>'hrd.leave.self','response'=>'json'],
    'HRD-Leave-Submit'=>['class'=>LeaveController::class,'@'=>'Submit','methods'=>['POST'],'permission'=>'hrd.leave.self','response'=>'json'],
    'HRD-Leave-Update'=>['class'=>LeaveController::class,'@'=>'Update','methods'=>['POST'],'permission'=>'hrd.leave.self','response'=>'json'],
    'HRD-Leave-Cancel'=>['class'=>LeaveController::class,'@'=>'Cancel','methods'=>['POST'],'permission'=>'hrd.leave.self','response'=>'json'],
    'HRD-Permission-Submit'=>['class'=>LeaveController::class,'@'=>'PermissionSubmit','methods'=>['POST'],'permission'=>'hrd.permission.self','response'=>'json'],
    'HRD-Permission-Update'=>['class'=>LeaveController::class,'@'=>'PermissionUpdate','methods'=>['POST'],'permission'=>'hrd.permission.self','response'=>'json'],
    'HRD-Permission-Cancel'=>['class'=>LeaveController::class,'@'=>'PermissionCancel','methods'=>['POST'],'permission'=>'hrd.permission.self','response'=>'json'],
    'HRD-Leave-Management'=>['class'=>LeaveController::class,'@'=>'Management','methods'=>['GET'],'permission'=>'hrd.leave.manage','response'=>'html'],
    'HRD-Leave-Management-Api'=>['class'=>LeaveController::class,'@'=>'ManagementApi','methods'=>['GET'],'permission'=>'hrd.leave.manage','response'=>'json'],
    'HRD-Leave-Employee-Summary'=>['class'=>LeaveController::class,'@'=>'ManagementEmployeeSummary','methods'=>['GET'],'permission'=>'hrd.leave.manage','response'=>'json'],
    'HRD-Leave-Policy-Save'=>['class'=>LeaveController::class,'@'=>'PolicySave','methods'=>['POST'],'permission'=>'hrd.leave.manage','response'=>'json'],
    'HRD-Leave-Management-Decide'=>['class'=>LeaveController::class,'@'=>'ManagementDecide','methods'=>['POST'],'permission'=>'hrd.leave.manage','response'=>'json'],
    'HRD-Leave-Management-Bulk-Decide'=>['class'=>LeaveController::class,'@'=>'ManagementBulkDecide','methods'=>['POST'],'permission'=>'hrd.leave.manage','response'=>'json'],
],'navigation'=>[
    ['label'=>'Cuti & Izin','route'=>'HRD-Leave','icon'=>'fa fa-calendar-minus','permission'=>'hrd.leave.self','audience'=>'employee','order'=>30],
    ['label'=>'Manajemen Cuti & Izin','route'=>'HRD-Leave-Management','icon'=>'fa fa-calendar-check','permission'=>'hrd.leave.manage','order'=>31],
]];
