<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecisionHandler;
use app\HRD\Modules\Payroll\Repositories\PayrollRepository;
use app\HRD\Modules\Payroll\Services\EffectiveCompensationResolver;

final class OvertimeApprovalDecisionHandler implements ApprovalDecisionHandler
{
    public function __construct(private readonly object $connection, private readonly ?OvertimeCalculator $calculator = null)
    {
    }

    public function entityType(): string
    {
        return 'overtime';
    }

    public function synchronize(ApprovalDecision $decision): void
    {
        $request = $this->first($this->connection->run(
            'SELECT * FROM hr_overtime_requests
             WHERE id = ? AND approval_request_id = ? LIMIT 1 FOR UPDATE',
            $decision->entityId,
            $decision->requestId
        ));
        if ($request === null) {
            throw new HrConflictException('Pengajuan lembur sumber tidak ditemukan atau tidak terhubung dengan approval ini.');
        }
        if ((string) $request->status === $decision->status) {
            return;
        }
        if (!in_array((string) $request->status, ['submitted', 'in_approval'], true)) {
            throw new HrConflictException('Status pengajuan lembur sudah berubah. Muat ulang inbox approval sebelum melanjutkan.');
        }

        $this->connection->update('hr_overtime_requests', [
            'status' => $decision->status,
            'approved_at' => $decision->status === 'approved' ? $decision->occurredAt : null,
        ], ['id' => $decision->entityId, 'approval_request_id' => $decision->requestId]);

        if ($decision->status === 'approved') {
            $calculation = $this->first($this->connection->run(
                'SELECT * FROM hr_overtime_calculations WHERE overtime_id = ? LIMIT 1 FOR UPDATE',
                $decision->entityId
            ));
            $employee = $this->first($this->connection->run(
                'SELECT * FROM hr_employees WHERE id = ? LIMIT 1',
                $request->employee_id
            ));

            if ($calculation && $employee) {
                $workDate = (string) ($request->work_date ?? date('Y-m-d'));
                $resolved = (new EffectiveCompensationResolver())->resolve(
                    $employee,
                    (new PayrollRepository($this->connection))->effectiveCompensations((int) $request->employee_id, $workDate),
                    $workDate
                );
                $baseSalary = 0.0;
                $fixedAllowance = 0.0;
                foreach ($resolved['items'] as $item) {
                    if ($item['treatment'] !== 'employee_earning' || $item['type'] === 'deduction') {
                        continue;
                    }
                    if ($item['category'] === 'base_salary') {
                        $baseSalary += (float) $item['amount'];
                    } elseif ((int) ($item['is_fixed'] ?? 0) === 1) {
                        $fixedAllowance += (float) $item['amount'];
                    }
                }

                $rule = json_decode((string)$calculation->rule_snapshot, true);
                if ($rule) {
                    $calc = $this->calculator ?? new OvertimeCalculator();
                    $result = $calc->calculate(
                        (int)$request->actual_minutes,
                        $baseSalary,
                        $fixedAllowance,
                        (float)($rule['divisor'] ?? 173),
                        (float)($rule['multiplier'] ?? 1.5),
                        (int)($rule['rounding_minutes'] ?? 1),
                        isset($rule['minimum_minutes']) ? (int)$rule['minimum_minutes'] : null,
                        isset($rule['maximum_minutes']) ? (int)$rule['maximum_minutes'] : null
                    );

                    $this->connection->update('hr_overtime_calculations', [
                        'eligible_minutes' => $result['minutes'],
                        'base_amount' => $result['base_amount'],
                        'amount' => $result['amount'],
                        'calculated_at' => date('Y-m-d H:i:s')
                    ], ['id' => $calculation->id]);
                }
            }
        }
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
