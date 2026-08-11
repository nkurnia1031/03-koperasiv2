<?php

declare(strict_types=1);

use app\HRD\Modules\Payroll\Controllers\PayrollController;

return ['name'=>'payroll','workspace'=>'hrd','permissions'=>['hrd.payroll.prepare','hrd.payroll.review','hrd.payroll.finalize','hrd.payroll.policy.manage','hrd.payroll.self','hrd.payroll.sensitive'],'routes'=>[
 'HRD-Payroll'=>['class'=>PayrollController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.payroll.prepare','response'=>'html'],
 'HRD-Payroll-Period'=>['class'=>PayrollController::class,'@'=>'CreatePeriod','methods'=>['POST'],'permission'=>'hrd.payroll.prepare','response'=>'json'],
 'HRD-Payroll-Calculate'=>['class'=>PayrollController::class,'@'=>'Calculate','methods'=>['POST'],'permission'=>'hrd.payroll.prepare','response'=>'json'],
 'HRD-Payroll-Policy'=>['class'=>PayrollController::class,'@'=>'SavePolicy','methods'=>['POST'],'permission'=>'hrd.payroll.policy.manage','response'=>'json'],
],'navigation'=>[['label'=>'Payroll','route'=>'HRD-Payroll','icon'=>'fa fa-money-check-alt','permission'=>'hrd.payroll.prepare','order'=>45]]];
