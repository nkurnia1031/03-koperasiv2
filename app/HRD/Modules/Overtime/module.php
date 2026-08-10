<?php

declare(strict_types=1);

use app\HRD\Modules\Overtime\Controllers\OvertimeController;

return ['name'=>'overtime','workspace'=>'hrd','permissions'=>['hrd.overtime.self','hrd.overtime.view','hrd.overtime.manage','hrd.overtime.rule.manage','hrd.overtime.payroll'],'routes'=>[
    'HRD-Overtime'=>['class'=>OvertimeController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.overtime.self','response'=>'html'],
    'HRD-Overtime-Api'=>['class'=>OvertimeController::class,'@'=>'StatusApi','methods'=>['GET'],'permission'=>'hrd.overtime.self','response'=>'json'],
    'HRD-Overtime-Submit'=>['class'=>OvertimeController::class,'@'=>'Submit','methods'=>['POST'],'permission'=>'hrd.overtime.self','response'=>'json'],
    'HRD-Overtime-Cancel'=>['class'=>OvertimeController::class,'@'=>'Cancel','methods'=>['POST'],'permission'=>'hrd.overtime.self','response'=>'json'],
],'navigation'=>[['label'=>'Lembur','route'=>'HRD-Overtime','icon'=>'fa fa-business-time','permission'=>'hrd.overtime.self','order'=>35]]];
