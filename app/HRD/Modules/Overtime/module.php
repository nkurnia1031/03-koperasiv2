<?php

declare(strict_types=1);

use app\HRD\Modules\Overtime\Controllers\OvertimeController;

return ['name'=>'overtime','workspace'=>'hrd','permissions'=>['hrd.overtime.self','hrd.overtime.view','hrd.overtime.manage','hrd.overtime.rule.manage','hrd.overtime.payroll'],'routes'=>[
    'HRD-Overtime'=>['class'=>OvertimeController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.overtime.self','response'=>'html'],
    'HRD-Overtime-Api'=>['class'=>OvertimeController::class,'@'=>'StatusApi','methods'=>['GET'],'permission'=>'hrd.overtime.self','response'=>'json'],
    'HRD-Overtime-Submit'=>['class'=>OvertimeController::class,'@'=>'Submit','methods'=>['POST'],'permission'=>'hrd.overtime.self','response'=>'json'],
    'HRD-Overtime-Cancel'=>['class'=>OvertimeController::class,'@'=>'Cancel','methods'=>['POST'],'permission'=>'hrd.overtime.self','response'=>'json'],
    'HRD-Overtime-Order'=>['class'=>OvertimeController::class,'@'=>'Order','methods'=>['POST'],'permission'=>'hrd.overtime.manage','response'=>'json'],
    'HRD-Overtime-Limit'=>['class'=>OvertimeController::class,'@'=>'UpdateLimit','methods'=>['POST'],'permission'=>'hrd.overtime.rule.manage','response'=>'json'],
    'HRD-Overtime-Recap'=>['class'=>OvertimeController::class,'@'=>'Recap','methods'=>['GET'],'permission'=>'hrd.overtime.manage','response'=>'html'],
    'HRD-Overtime-Pdf'=>['class'=>OvertimeController::class,'@'=>'Pdf','methods'=>['GET'],'permission'=>'hrd.overtime.view','response'=>'html'],
],'navigation'=>[
    ['label'=>'Lembur','route'=>'HRD-Overtime','icon'=>'fa fa-business-time','permission'=>'hrd.overtime.self','order'=>35],
    ['label'=>'Rekapan Lembur','route'=>'HRD-Overtime-Recap','icon'=>'fa fa-clipboard-list','permission'=>'hrd.overtime.manage','order'=>36]
]];
