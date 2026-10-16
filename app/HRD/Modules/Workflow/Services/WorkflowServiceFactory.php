<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workflow\Services;

use app\Access\AccessPermissionGate;
use app\HRD\Modules\BusinessTrip\Services\BusinessTripApprovalDecisionHandler;
use app\HRD\Modules\Leave\Services\LeaveApprovalDecisionHandler;
use app\HRD\Modules\Leave\Services\PermissionApprovalDecisionHandler;
use app\HRD\Modules\Overtime\Services\OvertimeApprovalDecisionHandler;
use app\HRD\Modules\Payroll\Services\PayrollApprovalDecisionHandler;
use app\HRD\Modules\Payroll\Components\Services\SalaryComponentChangeApprovalHandler;
use app\HRD\Modules\Workflow\Repositories\WorkflowRepository;
use app\HRD\Support\TransactionManager;

final class WorkflowServiceFactory
{
    public static function make(object $connection): WorkflowService
    {
        $synchronizer = new ApprovalDecisionSynchronizer([
            new LeaveApprovalDecisionHandler($connection),
            new PermissionApprovalDecisionHandler($connection),
            new OvertimeApprovalDecisionHandler($connection),
            new BusinessTripApprovalDecisionHandler($connection),
            new PayrollApprovalDecisionHandler($connection),
            new SalaryComponentChangeApprovalHandler($connection),
        ]);

        return new WorkflowService(
            $connection,
            new WorkflowRepository($connection),
            new TransactionManager($connection),
            $synchronizer,
            new AccessPermissionGate($connection)
        );
    }
}
