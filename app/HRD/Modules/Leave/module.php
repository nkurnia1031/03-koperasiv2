<?php

declare(strict_types=1);

use app\HRD\Modules\Leave\Controllers\LeaveController;

return ['name'=>'leave','workspace'=>'hrd','permissions'=>['hrd.leave.self','hrd.leave.view','hrd.leave.manage','hrd.leave.balance.adjust','hrd.permission.self','hrd.permission.manage'],'routes'=>[
    'HRD-Leave'=>['class'=>LeaveController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.leave.self','response'=>'html'],
    'HRD-Leave-Api'=>['class'=>LeaveController::class,'@'=>'StatusApi','methods'=>['GET'],'permission'=>'hrd.leave.self','response'=>'json'],
    'HRD-Leave-Submit'=>['class'=>LeaveController::class,'@'=>'Submit','methods'=>['POST'],'permission'=>'hrd.leave.self','response'=>'json'],
    'HRD-Leave-Cancel'=>['class'=>LeaveController::class,'@'=>'Cancel','methods'=>['POST'],'permission'=>'hrd.leave.self','response'=>'json'],
],'navigation'=>[['label'=>'Cuti & Izin','route'=>'HRD-Leave','icon'=>'fa fa-calendar-minus','permission'=>'hrd.leave.self','order'=>30]]];
