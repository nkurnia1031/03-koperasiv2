<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Components\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Components\Repositories\SalaryComponentChangeRepository;
use app\HRD\Modules\Workflow\Services\WorkflowServiceFactory;

final class SalaryComponentChangeWorkflow
{
    public function __construct(
        private readonly object $connection,
        private readonly SalaryComponentChangeRepository $changes
    ) {
    }

    public function submit(int $proposalId, int $actorId): int
    {
        $proposal = $this->changes->proposal($proposalId);
        if ($proposal === null) {
            throw new HrValidationException('Pengajuan perubahan komponen tidak ditemukan.');
        }
        if ((int) $proposal->requested_by !== $actorId) {
            throw new HrAuthorizationException('Hanya pembuat pengajuan yang dapat mengirimkannya ke workflow.');
        }

        $requestId = (int) ($proposal->workflow_request_id ?? 0);
        if (in_array((string) $proposal->status, ['submitted', 'approved', 'rejected', 'returned'], true) && $requestId > 0) {
            return $requestId;
        }
        if ((string) $proposal->status !== 'draft') {
            throw new HrConflictException('Pengajuan sudah diputuskan atau tidak lagi dapat dikirim.');
        }

        if ($requestId <= 0) {
            $existingRequest = $this->changes->workflowRequest($proposalId);
            if ($existingRequest !== null) {
                if (!in_array((string) $existingRequest->status, ['submitted', 'in_progress'], true)) {
                    throw new HrConflictException('Workflow pengajuan sudah selesai. Buat proposal baru untuk perubahan berikutnya.');
                }
                $requestId = (int) $existingRequest->id;
            }
        }

        if ($requestId > 0) {
            $this->changes->markSubmitted($proposalId, $requestId);
            return $requestId;
        }

        $requestId = WorkflowServiceFactory::make($this->connection)->submit(
            'payroll_component_change',
            $proposalId,
            $actorId
        );
        $this->changes->markSubmitted($proposalId, $requestId);

        return $requestId;
    }
}
