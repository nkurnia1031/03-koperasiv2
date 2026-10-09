<?php

declare(strict_types=1);

use app\HRD\Modules\Payroll\Controllers\PayrollController;
use app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController;
use app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController;

return ['name'=>'payroll','workspace'=>'hrd','permissions'=>['hrd.payroll.prepare','hrd.payroll.review','hrd.payroll.finalize','hrd.payroll.approve','hrd.payroll.policy.manage','hrd.payroll.self','hrd.payroll.sensitive','hrd.payroll.adjustment.view','hrd.payroll.adjustment.create','hrd.payroll.adjustment.review','hrd.payroll.component.view','hrd.payroll.component.manage','hrd.payroll.component.assign'],'shared_permissions'=>['hrd.employee.manage'],'routes'=>[
 'HRD-Payroll'=>['class'=>PayrollController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.payroll.prepare','response'=>'html'],
 'HRD-Payroll-Period'=>['class'=>PayrollController::class,'@'=>'CreatePeriod','methods'=>['POST'],'permission'=>'hrd.payroll.prepare','response'=>'json'],
 'HRD-Payroll-Calculate'=>['class'=>PayrollController::class,'@'=>'Calculate','methods'=>['POST'],'permission'=>'hrd.payroll.prepare','response'=>'json'],
 'HRD-Payroll-Finalize'=>['class'=>PayrollController::class,'@'=>'Finalize','methods'=>['POST'],'permission'=>'hrd.payroll.finalize','response'=>'json'],
 'HRD-Payroll-Slip'=>['class'=>PayrollController::class,'@'=>'SlipPage','methods'=>['GET'],'permission'=>'hrd.payroll.review','response'=>'html'],
 'HRD-Payroll-My-Slips'=>['class'=>PayrollController::class,'@'=>'MySlipsPage','methods'=>['GET'],'permission'=>'hrd.payroll.self','response'=>'html'],
 'HRD-Payroll-My-Slip'=>['class'=>PayrollController::class,'@'=>'MySlipPage','methods'=>['GET'],'permission'=>'hrd.payroll.self','response'=>'html'],
 'HRD-Payroll-Review'=>['class'=>PayrollController::class,'@'=>'ReviewPage','methods'=>['GET'],'permission'=>'hrd.payroll.review','response'=>'html'],
 'HRD-Payroll-Review-Api'=>['class'=>PayrollController::class,'@'=>'ReviewApi','methods'=>['GET'],'permission'=>'hrd.payroll.review','response'=>'json'],
 'HRD-Payroll-Preview'=>['class'=>PayrollController::class,'@'=>'Preview','methods'=>['POST'],'permission'=>'hrd.payroll.review','response'=>'json'],
 'HRD-Payroll-Adjustment-Create'=>['class'=>PayrollController::class,'@'=>'CreateAdjustment','methods'=>['POST'],'permission'=>'hrd.payroll.adjustment.create','response'=>'json'],
 'HRD-Payroll-Adjustment-Review'=>['class'=>PayrollController::class,'@'=>'ReviewAdjustment','methods'=>['POST'],'permission'=>'hrd.payroll.adjustment.review','response'=>'json'],
 'HRD-Payroll-Review-Submit'=>['class'=>PayrollController::class,'@'=>'SubmitApproval','methods'=>['POST'],'permission'=>'hrd.payroll.review','response'=>'json'],
 'HRD-Payroll-Approval-Decision'=>['class'=>PayrollController::class,'@'=>'ApprovalDecision','methods'=>['POST'],'permission'=>'hrd.payroll.approve','response'=>'json'],
 'HRD-Payroll-Policy'=>['class'=>PayrollController::class,'@'=>'SavePolicy','methods'=>['POST'],'permission'=>'hrd.payroll.policy.manage','response'=>'json'],
 'HRD-Payroll-Calendar'=>['class'=>PayrollController::class,'@'=>'CalendarIndex','methods'=>['GET'],'permission'=>'hrd.payroll.prepare','response'=>'html'],
 'HRD-Payroll-Calendar-Api'=>['class'=>PayrollController::class,'@'=>'CalendarApi','methods'=>['GET'],'permission'=>'hrd.payroll.prepare','response'=>'json'],
 'HRD-Payroll-Calendar-Sync'=>['class'=>PayrollController::class,'@'=>'CalendarSync','methods'=>['POST'],'permission'=>'hrd.payroll.policy.manage','response'=>'json'],
 'HRD-Payroll-Calendar-Override'=>['class'=>PayrollController::class,'@'=>'CalendarOverride','methods'=>['POST'],'permission'=>'hrd.payroll.policy.manage','response'=>'json'],
 'HRD-Payroll-Components'=>['class'=>SalaryComponentController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.payroll.component.view','response'=>'html'],
 'HRD-Karyawan-Komponen-Gaji'=>['class'=>SalaryComponentController::class,'@'=>'Index','methods'=>['GET'],'permission'=>'hrd.employee.manage','response'=>'html'],
  'HRD-Payroll-Components-Api'=>['class'=>SalaryComponentController::class,'@'=>'IndexApi','methods'=>['GET'],'permission'=>'hrd.payroll.component.view','response'=>'json'],
  'HRD-Karyawan-Komponen-Gaji-Api'=>['class'=>SalaryComponentController::class,'@'=>'IndexApi','methods'=>['GET'],'permission'=>'hrd.employee.manage','response'=>'json'],
  'HRD-Payroll-Component-Options-Api'=>['class'=>SalaryComponentController::class,'@'=>'OptionsApi','methods'=>['GET'],'permission'=>'hrd.payroll.component.view','response'=>'json'],
  'HRD-Karyawan-Komponen-Gaji-Options-Api'=>['class'=>SalaryComponentController::class,'@'=>'OptionsApi','methods'=>['GET'],'permission'=>'hrd.employee.manage','response'=>'json'],
  'HRD-Payroll-Component-CRUD'=>['class'=>SalaryComponentController::class,'@'=>'SaveComponent','methods'=>['POST'],'permission'=>'hrd.payroll.component.manage','response'=>'json'],
  'HRD-Payroll-Level-CRUD'=>['class'=>SalaryComponentController::class,'@'=>'SaveLevel','methods'=>['POST'],'permission'=>'hrd.payroll.component.manage','response'=>'json'],
  'HRD-Payroll-Component-Archive'=>['class'=>SalaryComponentController::class,'@'=>'ArchiveComponent','methods'=>['POST'],'permission'=>'hrd.payroll.component.manage','response'=>'json'],
  'HRD-Payroll-Component-Restore'=>['class'=>SalaryComponentController::class,'@'=>'RestoreComponent','methods'=>['POST'],'permission'=>'hrd.payroll.component.manage','response'=>'json'],
  'HRD-Payroll-Level-Archive'=>['class'=>SalaryComponentController::class,'@'=>'ArchiveLevel','methods'=>['POST'],'permission'=>'hrd.payroll.component.manage','response'=>'json'],
  'HRD-Payroll-Level-Restore'=>['class'=>SalaryComponentController::class,'@'=>'RestoreLevel','methods'=>['POST'],'permission'=>'hrd.payroll.component.manage','response'=>'json'],
  'HRD-Payroll-Tax-Brackets-Api'=>['class'=>SalaryComponentController::class,'@'=>'TaxBracketApi','methods'=>['GET'],'permission'=>'hrd.employee.manage','response'=>'json'],
  'HRD-Payroll-Tax-Bracket-CRUD'=>['class'=>SalaryComponentController::class,'@'=>'SaveTaxBracket','methods'=>['POST'],'permission'=>'hrd.employee.manage','response'=>'json'],
  'HRD-Payroll-Tax-Bracket-Archive'=>['class'=>SalaryComponentController::class,'@'=>'ArchiveTaxBracket','methods'=>['POST'],'permission'=>'hrd.employee.manage','response'=>'json'],
  'HRD-Payroll-Employee-Compensation-Api'=>['class'=>SalaryAssignmentController::class,'@'=>'EmployeeCompensationApi','methods'=>['GET'],'permission'=>'hrd.payroll.component.assign','response'=>'json'],
  'HRD-Payroll-Employee-Options-Api'=>['class'=>SalaryAssignmentController::class,'@'=>'EmployeeOptionsApi','methods'=>['GET'],'permission'=>'hrd.payroll.component.assign','response'=>'json'],
  'HRD-Payroll-Employee-Overview-Api'=>['class'=>SalaryAssignmentController::class,'@'=>'EmployeeOverviewApi','methods'=>['GET'],'permission'=>'hrd.payroll.component.assign','response'=>'json'],
  'HRD-Payroll-Employee-Compensation-CRUD'=>['class'=>SalaryAssignmentController::class,'@'=>'SaveEmployeeCompensation','methods'=>['POST'],'permission'=>'hrd.payroll.component.assign','response'=>'json'],
  'HRD-Payroll-Employee-Compensation-Archive'=>['class'=>SalaryAssignmentController::class,'@'=>'ArchiveEmployeeCompensation','methods'=>['POST'],'permission'=>'hrd.payroll.component.assign','response'=>'json'],
  'HRD-Karyawan-Salary-Api'=>['class'=>SalaryAssignmentController::class,'@'=>'EmployeeCompensationApi','methods'=>['GET'],'permission'=>'hrd.employee.manage','response'=>'json'],
  'HRD-Karyawan-Salary-Options-Api'=>['class'=>SalaryAssignmentController::class,'@'=>'EmployeeOptionsApi','methods'=>['GET'],'permission'=>'hrd.employee.manage','response'=>'json'],
  'HRD-Karyawan-Salary-Overview-Api'=>['class'=>SalaryAssignmentController::class,'@'=>'EmployeeOverviewApi','methods'=>['GET'],'permission'=>'hrd.employee.manage','response'=>'json'],
  'HRD-Karyawan-Salary-CRUD'=>['class'=>SalaryAssignmentController::class,'@'=>'SaveEmployeeCompensation','methods'=>['POST'],'permission'=>'hrd.employee.manage','response'=>'json'],
  'HRD-Karyawan-Salary-Archive'=>['class'=>SalaryAssignmentController::class,'@'=>'ArchiveEmployeeCompensation','methods'=>['POST'],'permission'=>'hrd.employee.manage','response'=>'json'],
],'navigation'=>[['label'=>'Payroll','route'=>'HRD-Payroll','icon'=>'fa fa-money-check-alt','permission'=>'hrd.payroll.prepare','order'=>45],['label'=>'Komponen Gaji','route'=>'HRD-Karyawan-Komponen-Gaji','icon'=>'fa fa-sliders-h','permission'=>'hrd.employee.manage','order'=>11],['label'=>'Slip Gaji Saya','route'=>'HRD-Payroll-My-Slips','icon'=>'fa fa-file-invoice-dollar','permission'=>'hrd.payroll.self','audience'=>'employee','order'=>5]]];
