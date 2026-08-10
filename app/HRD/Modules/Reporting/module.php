<?php

declare(strict_types=1);

use app\HRD\Modules\Reporting\Controllers\ReportingController;

return ['name'=>'reporting','workspace'=>'hrd','permissions'=>['hrd.dashboard.view','hrd.report.attendance','hrd.report.leave','hrd.report.overtime','hrd.report.trip','hrd.report.payroll','hrd.report.audit','hrd.report.export'],'routes'=>[
 'HRD-Reporting'=>['class'=>ReportingController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.dashboard.view','response'=>'html'],
 'HRD-Reporting-Attendance-Api'=>['class'=>ReportingController::class,'@'=>'AttendanceApi','methods'=>['GET'],'permission'=>'hrd.report.attendance','response'=>'json'],
 'HRD-Reporting-Attendance-XLSX'=>['class'=>ReportingController::class,'@'=>'AttendanceExport','methods'=>['GET'],'permission'=>'hrd.report.export','response'=>'file'],
],'navigation'=>[['label'=>'Dashboard & Laporan','route'=>'HRD-Reporting','icon'=>'fa fa-chart-bar','permission'=>'hrd.dashboard.view','order'=>50]]];
