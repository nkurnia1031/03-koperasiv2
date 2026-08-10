<?php

declare(strict_types=1);

namespace app\HRD\Modules\ESS\Services;

use app\HRD\Modules\ESS\Repositories\EssRepository;
use app\HRD\Modules\Workflow\Repositories\WorkflowRepository;

final class EmployeeSelfServiceFacade
{
    public function __construct(
        private readonly EssRepository $ess,
        private readonly WorkflowRepository $workflow
    ) {
    }

    /** @return array<string, mixed> */
    public function home(int $actorId): array
    {
        $employee = $this->ess->employeeForActor($actorId);
        $notifications = $this->workflow->notifications($actorId, true, 5);
        $roles = $this->workflow->rolesForActor($actorId);

        if (!$employee) {
            return [
                'employee' => null,
                'today' => null,
                'leaveBalances' => [],
                'requestCounts' => ['leave' => 0, 'overtime' => 0, 'trip' => 0],
                'notifications' => $notifications,
                'approvals' => $this->workflow->inbox($actorId, $roles, 5),
                'payroll' => null,
            ];
        }

        return [
            'employee' => $employee,
            'today' => $this->ess->today((int) $employee->id, date('Y-m-d')),
            'leaveBalances' => $this->ess->leaveBalances((int) $employee->id, (int) date('Y')),
            'requestCounts' => $this->ess->activeRequestCounts((int) $employee->id),
            'notifications' => $notifications,
            'approvals' => $this->workflow->inbox($actorId, $roles, 5),
            'payroll' => $this->ess->latestPayroll((int) $employee->id),
        ];
    }
}
