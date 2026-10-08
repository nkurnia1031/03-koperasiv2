<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;

final class PayrollReviewService
{
    public function __construct(
        private readonly PayrollAdjustmentRepository $repository,
        private readonly ?PayrollAdjustmentPreviewService $preview = null
    ) {
    }

    /** @return array<string,mixed> */
    public function review(int $periodId, ?int $employeeId = null): array
    {
        $period = $this->repository->periodWithPolicy($periodId);
        if ($period === null) {
            throw new HrValidationException('Periode payroll tidak ditemukan.');
        }

        $policy = array_replace_recursive(
            PayrollPolicyService::defaults(),
            json_decode((string) ($period->policy_config ?? '{}'), true) ?: []
        );
        $rows = [];
        foreach ($this->repository->payrollsForPeriod($periodId, $employeeId) as $payroll) {
            $input = $this->repository->snapshottedInput((int) $payroll->id);
            $adjustments = $this->repository->forPeriod($periodId, (int) $payroll->employee_id);
            $preview = ($this->preview ?? new PayrollAdjustmentPreviewService())->preview($input, $policy, $adjustments, [
                'gross' => round((float) ($payroll->gross ?? 0), 2),
                'deductions' => round((float) ($payroll->deductions ?? 0), 2),
                'net' => round((float) ($payroll->net ?? 0), 2),
                'employer_contributions' => 0.0,
                'details' => [],
                'warnings' => (float) ($payroll->net ?? 0) < 0 ? ['Net payroll negatif. Draft perlu dikoreksi sebelum finalisasi.'] : [],
                'can_finalize' => (float) ($payroll->net ?? 0) >= 0,
            ]);
            $rows[] = [
                'payroll' => $payroll,
                'input' => $input,
                'adjustments' => $adjustments,
                'preview' => $preview,
            ];
        }

        return [
            'period' => $period,
            'policy' => [
                'id' => (int) ($period->policy_id ?? 0),
                'version' => (int) ($period->policy_version ?? 0),
                'config' => $policy,
            ],
            'approval' => $this->repository->approvalForPeriod($periodId),
            'components' => $this->repository->components(),
            'rows' => $rows,
            'employee_id' => $employeeId,
        ];
    }
}
