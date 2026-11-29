<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Tax\Services;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Modules\Payroll\Services\PtkpStatus;
use app\HRD\Support\AuditContext;
use app\HRD\Support\CorrelationId;
use app\HRD\Support\TransactionManager;

final class TaxEmployeeStatusService
{
    private readonly AuditContext $auditContext;

    public function __construct(
        private readonly object $connection,
        private readonly TransactionManager $transactions,
        ?AuditContext $auditContext = null
    ) {
        $this->auditContext = $auditContext ?? AuditContext::fromServer('hrd');
    }

    /** @return list<object> */
    public function employees(): array
    {
        return $this->connection->run(
            "SELECT id, employee_number, ptkp_status
             FROM hr_employees WHERE deleted_at IS NULL AND employment_status='active'
             ORDER BY employee_number, id"
        ) ?: [];
    }

    public function save(int $employeeId, mixed $status, int $actorId): void
    {
        if ($employeeId <= 0) {
            throw new HrValidationException('Karyawan tidak valid. Muat ulang daftar PTKP.');
        }
        $normalized = strtoupper(trim((string) $status));
        if (!PtkpStatus::isValid($normalized)) {
            throw new HrValidationException(
                'Pilih status PTKP yang sesuai. Pilih 0 secara eksplisit bila pajak tidak diterapkan.',
                ['ptkp_status' => ['Pilih satu status PTKP.']]
            );
        }

        $this->transactions->run(function () use ($employeeId, $normalized, $actorId): void {
            $rows = $this->connection->run(
                "SELECT id, employee_number, ptkp_status FROM hr_employees
                 WHERE id=? AND deleted_at IS NULL AND employment_status='active' LIMIT 1 FOR UPDATE",
                $employeeId
            );
            $employee = is_array($rows) ? ($rows[0] ?? null) : null;
            if (!is_object($employee)) {
                throw new HrValidationException('Karyawan aktif tidak ditemukan. Muat ulang daftar PTKP.');
            }
            $before = (string) ($employee->ptkp_status ?? '');
            if ($before === $normalized) {
                return;
            }

            $correlationId = CorrelationId::generate();
            $this->connection->update('hr_employees', ['ptkp_status' => $normalized], ['id' => $employeeId]);
            $this->connection->insert('hr_audit_logs', [
                'actor_id' => $actorId,
                'event_name' => 'hr.payroll.employee_ptkp_status.updated',
                'aggregate_type' => 'hr_employee_tax_status',
                'aggregate_id' => $employeeId,
                ...$this->auditContext->attributes(),
                'correlation_id' => $correlationId,
                'before_payload' => json_encode(['ptkp_status' => $before], JSON_UNESCAPED_UNICODE),
                'after_payload' => json_encode(['ptkp_status' => $normalized], JSON_UNESCAPED_UNICODE),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        });
    }
}
