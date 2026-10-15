<?php

declare(strict_types=1);

use app\HRD\Modules\Overtime\Controllers\OvertimeController;

return ['name'=>'overtime','workspace'=>'hrd','permissions'=>['hrd.overtime.self','hrd.overtime.view','hrd.overtime.manage','hrd.overtime.rule.manage','hrd.overtime.payroll'],'routes'=>[
    'HRD-Overtime'=>['class'=>OvertimeController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.overtime.self','response'=>'html'],
    'HRD-Overtime-Api'=>['class'=>OvertimeController::class,'@'=>'StatusApi','methods'=>['GET'],'permission'=>'hrd.overtime.self','response'=>'json'],
    'HRD-Overtime-Submit'=>['class'=>OvertimeController::class,'@'=>'Submit','methods'=>['POST'],'permission'=>'hrd.overtime.self','response'=>'json'],
    'HRD-Overtime-Update'=>['class'=>OvertimeController::class,'@'=>'Update','methods'=>['POST'],'permission'=>'hrd.overtime.self','response'=>'json'],
    'HRD-Overtime-Cancel'=>['class'=>OvertimeController::class,'@'=>'Cancel','methods'=>['POST'],'permission'=>'hrd.overtime.self','response'=>'json'],
    'HRD-Overtime-Order'=>['class'=>OvertimeController::class,'@'=>'OrderRemoved','methods'=>['POST'],'permission'=>'hrd.overtime.manage','response'=>'json'],
    'HRD-Overtime-Limit'=>['class'=>OvertimeController::class,'@'=>'UpdateLimit','methods'=>['POST'],'permission'=>'hrd.overtime.rule.manage','response'=>'json'],
    'HRD-Overtime-Justification-Save'=>['class'=>OvertimeController::class,'@'=>'JustificationSave','methods'=>['POST'],'permission'=>'hrd.overtime.manage','response'=>'json'],
    'HRD-Overtime-Justification-Toggle'=>['class'=>OvertimeController::class,'@'=>'JustificationToggle','methods'=>['POST'],'permission'=>'hrd.overtime.manage','response'=>'json'],
    'HRD-Overtime-Justification-Delete'=>['class'=>OvertimeController::class,'@'=>'JustificationDelete','methods'=>['POST'],'permission'=>'hrd.overtime.manage','response'=>'json'],
    'HRD-Overtime-Management-Decide'=>['class'=>OvertimeController::class,'@'=>'ManagementDecide','methods'=>['POST'],'permission'=>'hrd.overtime.manage','response'=>'json'],
    'HRD-Overtime-Management-Bulk-Decide'=>['class'=>OvertimeController::class,'@'=>'ManagementBulkDecide','methods'=>['POST'],'permission'=>'hrd.overtime.manage','response'=>'json'],
    'HRD-Overtime-Employee-Summary'=>['class'=>OvertimeController::class,'@'=>'ManagementEmployeeSummary','methods'=>['GET'],'permission'=>'hrd.overtime.manage','response'=>'json'],
    'HRD-Overtime-Management-Data'=>['class'=>OvertimeController::class,'@'=>'ManagementData','methods'=>['GET'],'permission'=>'hrd.overtime.manage','response'=>'json'],
    'HRD-Overtime-Management-XLSX'=>['class'=>OvertimeController::class,'@'=>'ManagementExcelExport','methods'=>['GET'],'permission'=>'hrd.overtime.manage','response'=>'file'],
    'HRD-Overtime-Management'=>['class'=>OvertimeController::class,'@'=>'Recap','methods'=>['GET'],'permission'=>'hrd.overtime.manage','response'=>'html'],
    'HRD-Overtime-Recap'=>['class'=>OvertimeController::class,'@'=>'Recap','methods'=>['GET'],'permission'=>'hrd.overtime.manage','response'=>'html'],
    'HRD-Overtime-Pdf'=>['class'=>OvertimeController::class,'@'=>'Pdf','methods'=>['GET'],'permission'=>'hrd.overtime.view','response'=>'html'],
    'HRD-Overtime-Management-Pdf'=>['class'=>OvertimeController::class,'@'=>'Pdf','methods'=>['GET'],'permission'=>'hrd.overtime.manage','response'=>'html'],
],'navigation'=>[
    ['label'=>'Lembur','route'=>'HRD-Overtime','icon'=>'fa fa-business-time','permission'=>'hrd.overtime.self','audience'=>'employee','order'=>35],
    ['label'=>'Manajemen Lembur','route'=>'HRD-Overtime-Management','icon'=>'fa fa-clipboard-list','permission'=>'hrd.overtime.manage','order'=>36]
]];
