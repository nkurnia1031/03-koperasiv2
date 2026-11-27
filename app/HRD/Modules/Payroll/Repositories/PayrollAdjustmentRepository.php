<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Repositories;

final class PayrollAdjustmentRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    public function adjustment(int $id, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_payroll_adjustments WHERE id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $id));
    }

    public function byIdempotencyKey(string $key, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_payroll_adjustments WHERE idempotency_key=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $key));
    }

    public function bySourceReference(int $employeeId, int $periodId, string $reference, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_payroll_adjustments WHERE employee_id=? AND period_id=? AND source_reference=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $employeeId, $periodId, $reference));
    }

    public function activeWorkTimeCorrectionForDate(int $periodId, int $employeeId, string $workDate, bool $lock = false): ?object
    {
        $sql = "SELECT id,status,version FROM hr_payroll_adjustments
                WHERE period_id=? AND employee_id=? AND adjustment_type='paid_minutes_delta'
                  AND work_date=? AND status IN ('proposed','accepted')
                ORDER BY id DESC LIMIT 1";
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $periodId, $employeeId, $workDate));
    }

    public function period(int $id, bool $lock = false): ?object
    {
        $sql = 'SELECT id,code,status,version,payment_date,start_date,end_date,attendance_cutoff FROM hr_payroll_periods WHERE id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $id));
    }

    public function employee(int $id): ?object
    {
        return $this->first($this->connection->run(
            "SELECT id,employment_status,deleted_at FROM hr_employees WHERE id=? AND deleted_at IS NULL AND employment_status='active' LIMIT 1",
            $id
        ));
    }

    public function payrollForEmployee(int $periodId, int $employeeId, bool $lock = false): ?object
    {
        $sql = 'SELECT id,period_id,employee_id,status,gross,deductions,net FROM hr_payrolls WHERE period_id=? AND employee_id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $periodId, $employeeId));
    }

    public function payroll(int $id, bool $lock = false): ?object
    {
        $sql = 'SELECT id,period_id,employee_id,status,gross,deductions,net FROM hr_payrolls WHERE id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $id));
    }

    public function component(?int $id, ?string $code): ?object
    {
        if ($id !== null) {
            return $this->first($this->connection->run(
                'SELECT id,code,name,type,taxable,include_in_gross_up,category,active,deleted_at FROM hr_salary_components WHERE id=? LIMIT 1',
                $id
            ));
        }
        if ($code === null || $code === '') {
            return null;
        }

        return $this->first($this->connection->run(
            'SELECT id,code,name,type,taxable,include_in_gross_up,category,active,deleted_at FROM hr_salary_components WHERE code=? LIMIT 1',
            $code
        ));
    }

    /** @return list<object> */
    public function forPeriod(int $periodId, ?int $employeeId = null): array
    {
        try {
            if ($employeeId === null) {
                return $this->connection->run(
                    'SELECT a.*, c.name component_name, c.type component_type, c.category component_category, c.taxable taxable, c.include_in_gross_up component_include_in_gross_up
                     FROM hr_payroll_adjustments a
                     LEFT JOIN hr_salary_components c ON c.id=a.component_id
                     WHERE a.period_id=? ORDER BY a.employee_id,a.id',
                    $periodId
                ) ?: [];
            }

            return $this->connection->run(
                'SELECT a.*, c.name component_name, c.type component_type, c.category component_category, c.taxable taxable, c.include_in_gross_up component_include_in_gross_up
                 FROM hr_payroll_adjustments a
                 LEFT JOIN hr_salary_components c ON c.id=a.component_id
                 WHERE a.period_id=? AND a.employee_id=? ORDER BY a.id',
                $periodId,
                $employeeId
            ) ?: [];
        } catch (\Throwable $exception) {
            if ($this->isMissingLedgerSchema($exception)) {
                return [];
            }
            throw $exception;
        }
    }

    /** @return list<object> */
    public function acceptedForPayroll(int $periodId, int $employeeId): array
    {
        try {
            return $this->connection->run(
                "SELECT a.*, c.name component_name, c.type component_type, c.category component_category, c.taxable component_taxable, c.include_in_gross_up component_include_in_gross_up
                 FROM hr_payroll_adjustments a
                 LEFT JOIN hr_salary_components c ON c.id=a.component_id
                 WHERE a.period_id=? AND a.employee_id=? AND a.status='accepted' ORDER BY a.id",
                $periodId,
                $employeeId
            ) ?: [];
        } catch (\Throwable $exception) {
            if ($this->isMissingLedgerSchema($exception)) {
                return [];
            }
            throw $exception;
        }
    }

    /** @return list<object> */
    public function payrollsForPeriod(int $periodId, ?int $employeeId = null): array
    {
        $sql = 'SELECT p.*, e.employee_number, e.idAnggota, a.nama employee_name
                FROM hr_payrolls p
                JOIN hr_employees e ON e.id=p.employee_id
                LEFT JOIN anggota a ON a.idAnggota=e.idAnggota
                WHERE p.period_id=?';
        $parameters = [$periodId];
        if ($employeeId !== null) {
            $sql .= ' AND p.employee_id=?';
            $parameters[] = $employeeId;
        }
        $sql .= ' ORDER BY employee_name, p.employee_id';

        return $this->connection->run($sql, ...$parameters) ?: [];
    }

    /** @return array<string,mixed> */
    public function snapshottedInput(int $payrollId): array
    {
        $activeRunId = 0;
        try {
            $activeRows = $this->connection->run(
                'SELECT active_calculation_run_id FROM hr_payrolls WHERE id=? LIMIT 1',
                $payrollId
            ) ?: [];
            $activeRunId = (int) ($activeRows[0]->active_calculation_run_id ?? 0);
        } catch (\Throwable $exception) {
            if (!preg_match('/(unknown column|table .* doesn.t exist|base table or view not found)/i', $exception->getMessage())) {
                throw $exception;
            }
        }

        try {
            $rows = $activeRunId > 0
                ? ($this->connection->run(
                    'SELECT source,payload FROM hr_payroll_input_snapshots WHERE payroll_id=? AND calculation_run_id=? ORDER BY id',
                    $payrollId,
                    $activeRunId
                ) ?: [])
                : ($this->connection->run(
                    'SELECT source,payload FROM hr_payroll_input_snapshots WHERE payroll_id=? AND calculation_run_id IS NULL ORDER BY id',
                    $payrollId
                ) ?: []);
        } catch (\Throwable $exception) {
            if (!preg_match('/(unknown column|table .* doesn.t exist|base table or view not found)/i', $exception->getMessage())) {
                throw $exception;
            }
            $rows = $this->connection->run(
                'SELECT source,payload FROM hr_payroll_input_snapshots WHERE payroll_id=? ORDER BY id',
                $payrollId
            ) ?: [];
        }
        $input = [];
        foreach ($rows as $row) {
            $payload = json_decode((string) ($row->payload ?? '{}'), true);
            if (!is_array($payload)) {
                continue;
            }
            $source = (string) ($row->source ?? '');
            if ($source === 'employee_compensation') {
                $items = $payload['items'] ?? $payload['compensation_items'] ?? [];
                $input['compensation_items'] = is_array($items) ? $items : [];
                $input['assigned_contribution_categories'] = is_array($payload['assigned_contribution_categories'] ?? null)
                    ? $payload['assigned_contribution_categories']
                    : [];
                $input['shortage_base'] = $payload['shortage_base'] ?? 0;
                // Keep old snapshots readable while all new payroll inputs use PTKP.
                $input['ptkp_status'] = (string) ($payload['ptkp_status'] ?? '0');
                $input['attendance_minutes'] = (int) ($payload['attendance_minutes'] ?? 0);
                $input['paid_minutes'] = (int) ($payload['paid_minutes'] ?? 0);
                $input['paid_minutes_target'] = (int) ($payload['paid_minutes_target'] ?? 9600);
                $input['paid_time_sources'] = $payload['paid_time_sources'] ?? [];
                $input['quantity_sources'] = is_array($payload['quantity_sources'] ?? null)
                    ? $payload['quantity_sources']
                    : [];
            }
            if ($source === 'paid_time' && !isset($input['paid_minutes'])) {
                $input['paid_minutes'] = (int) ($payload['paid_minutes'] ?? 0);
                $input['paid_minutes_target'] = (int) ($payload['target_minutes'] ?? 9600);
                $input['attendance_minutes'] = (int) ($payload['sources']['attendance'] ?? 0);
                $input['paid_time_sources'] = $payload['sources'] ?? [];
            }
        }

        if (!is_array($input['compensation_items'] ?? null)) {
            $input['compensation_items'] = [];
        }
        $claimRows = $this->connection->run(
            "SELECT source_type,source_id,description,quantity,rate,amount,metadata
             FROM hr_payroll_details
             WHERE payroll_id=? AND source_type IN ('overtime_approved','trip_verified') ORDER BY id",
            $payrollId
        ) ?: [];
        foreach ($claimRows as $row) {
            $amount = (float) ($row->amount ?? 0);
            if ($amount === 0.0) {
                continue;
            }
            $input['compensation_items'][] = [
                'component_id' => null,
                'component_code' => (string) $row->source_type,
                'component_name' => (string) $row->description,
                'category' => 'source_claim',
                'type' => $amount < 0 ? 'deduction' : 'earning',
                'amount' => abs($amount),
                'calculation_basis' => 'one_off',
                'treatment' => $amount < 0 ? 'employee_deduction' : 'employee_earning',
                'taxable' => 1,
                'source_type' => (string) $row->source_type,
                'source_id' => isset($row->source_id) ? (int) $row->source_id : null,
            ];
        }

        return $input;
    }

    public function periodWithPolicy(int $periodId, bool $lock = false): ?object
    {
        $sql = 'SELECT p.*, policy.config policy_config, policy.version policy_version
                FROM hr_payroll_periods p
                JOIN hr_payroll_policies policy ON policy.id=p.policy_id
                WHERE p.id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return $this->first($this->connection->run($sql, $periodId));
    }

    public function approvalForPeriod(int $periodId): ?object
    {
        try {
            return $this->first($this->connection->run(
                'SELECT r.*, s.sequence_no, s.approver_role_code, s.action_label
                 FROM hr_approval_requests r
                 LEFT JOIN hr_workflow_steps s ON s.definition_id=r.definition_id AND s.sequence_no=r.current_sequence
                 WHERE r.entity_type=? AND r.entity_id=?
                 ORDER BY r.id DESC LIMIT 1',
                'payroll_period',
                $periodId
            ));
        } catch (\Throwable $exception) {
            if ($this->isMissingLedgerSchema($exception)) {
                return null;
            }
            throw $exception;
        }
    }

    public function blockingApprovalForPeriod(int $periodId): ?object
    {
        try {
            return $this->first($this->connection->run(
                'SELECT r.id, r.status
                 FROM hr_approval_requests r
                 WHERE r.entity_type=? AND r.entity_id=? AND r.status IN (?, ?, ?)
                   AND (r.status<>? OR NOT EXISTS (
                       SELECT 1 FROM hr_payroll_finalizations f WHERE f.approval_request_id=r.id
                   ))
                 ORDER BY r.id DESC LIMIT 1',
                'payroll_period',
                $periodId,
                'submitted',
                'in_progress',
                'approved',
                'approved'
            ));
        } catch (\Throwable $exception) {
            if ($this->isMissingLedgerSchema($exception)) {
                return null;
            }
            throw $exception;
        }
    }

    public function finalizationForPeriod(int $periodId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT * FROM hr_payroll_finalizations WHERE period_id=? ORDER BY COALESCE(revision_no,0) DESC,id DESC LIMIT 1',
            $periodId
        ));
    }

    public function hasFinalizedSlipForPayroll(int $periodId, int $employeeId, int $payrollId): bool
    {
        return $this->first($this->connection->run(
            "SELECT s.id FROM hr_payroll_slips s
             JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
             WHERE s.period_id=? AND s.employee_id=? AND s.payroll_id=? AND s.status='final'
             LIMIT 1 FOR UPDATE",
            $periodId,
            $employeeId,
            $payrollId
        )) !== null;
    }

    /** @return list<object> */
    public function slipsForPeriod(int $periodId, ?int $employeeId = null): array
    {
        if ($employeeId === null) {
            return $this->connection->run(
                'SELECT s.*, f.revision_no final_revision, a.nama employee_name, e.employee_number
                 FROM hr_payroll_slips s
                 JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
                 JOIN hr_employees e ON e.id=s.employee_id
                 LEFT JOIN anggota a ON a.idAnggota=e.idAnggota
                 WHERE s.period_id=? ORDER BY employee_name, s.employee_id',
                $periodId
            ) ?: [];
        }

        return $this->connection->run(
            'SELECT s.*, f.revision_no final_revision, a.nama employee_name, e.employee_number
             FROM hr_payroll_slips s
             JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
             JOIN hr_employees e ON e.id=s.employee_id
             LEFT JOIN anggota a ON a.idAnggota=e.idAnggota
             WHERE s.period_id=? AND s.employee_id=? ORDER BY s.id',
            $periodId,
            $employeeId
        ) ?: [];
    }

    /** @return list<object> */
    public function components(): array
    {
        try {
            return $this->connection->run(
                'SELECT id,code,name,type,taxable,category FROM hr_salary_components WHERE active=1 AND deleted_at IS NULL ORDER BY name, id'
            ) ?: [];
        } catch (\Throwable $exception) {
            if ($this->isMissingLedgerSchema($exception)) {
                return [];
            }
            throw $exception;
        }
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }

    private function isMissingLedgerSchema(\Throwable $exception): bool
    {
        return (bool) preg_match('/unknown column|table .*doesn.t exist|base table or view not found/i', $exception->getMessage());
    }
}
