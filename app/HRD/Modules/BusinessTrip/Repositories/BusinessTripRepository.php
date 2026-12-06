<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Repositories;

final class BusinessTripRepository
{
    public function __construct(private readonly object $connection)
    {
    }

    public function employee(int $actorId): ?object
    {
        return $this->first($this->connection->run(
            "SELECT e.*, a.nama, a.email FROM hr_employees e
             JOIN anggota a ON a.idAnggota=e.idAnggota
             WHERE e.idAnggota=? AND e.deleted_at IS NULL AND e.employment_status='active' LIMIT 1",
            $actorId
        ));
    }

    public function employeeById(int $employeeId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT e.*, a.nama, a.email FROM hr_employees e JOIN anggota a ON a.idAnggota=e.idAnggota WHERE e.id=? LIMIT 1',
            $employeeId
        ));
    }

    public function trips(int $employeeId): array
    {
        return $this->connection->run(
            "SELECT t.*, s.status settlement_status, s.total_expense, s.payable_to_employee, s.refundable_by_employee,
                    COALESCE(rp.payment_status, 'unpaid') reimbursement_payment_status,
                    rp.paid_amount reimbursement_paid_amount,
                    rp.paid_date reimbursement_paid_date,
                    rp.transaction_reference reimbursement_transaction_reference,
                    rp.paid_at reimbursement_paid_at
             FROM hr_business_trips t
             LEFT JOIN hr_business_trip_settlements s ON s.trip_id=t.id
             LEFT JOIN hr_business_trip_reimbursement_payments rp ON rp.trip_id=t.id
             WHERE t.employee_id=? ORDER BY t.start_date DESC,t.id DESC LIMIT 100",
            $employeeId
        ) ?: [];
    }

    public function managementTrips(?string $status = null): array
    {
        $where = '';
        $params = [];
        if ($status !== null && $status !== '') {
            $where = ' WHERE t.status=?';
            $params[] = $status;
        }
        return $this->connection->run(
            "SELECT t.*, a.nama employee_name, e.idAnggota employee_account_id,
                    s.id settlement_id, s.status settlement_status, s.total_expense,
                    s.payable_to_employee, s.refundable_by_employee,
                    COALESCE(rp.payment_status, 'unpaid') reimbursement_payment_status,
                    rp.paid_amount reimbursement_paid_amount,
                    rp.paid_date reimbursement_paid_date,
                    rp.transaction_reference reimbursement_transaction_reference,
                    rp.paid_at reimbursement_paid_at,
                    COALESCE(cp.manual_claim_total, 0) manual_claim_total,
                    r.current_sequence approval_sequence, r.status approval_status,
                    ws.approver_role_code approval_role, ws.action_label approval_label
             FROM hr_business_trips t
             JOIN hr_employees e ON e.id=t.employee_id
             JOIN anggota a ON a.idAnggota=e.idAnggota
             LEFT JOIN hr_business_trip_settlements s ON s.trip_id=t.id
             LEFT JOIN hr_business_trip_reimbursement_payments rp ON rp.trip_id=t.id
             LEFT JOIN (
                 SELECT trip_id, SUM(planned_amount) manual_claim_total
                 FROM hr_business_trip_cost_plans GROUP BY trip_id
             ) cp ON cp.trip_id=t.id
             LEFT JOIN hr_approval_requests r ON r.id=t.approval_request_id
             LEFT JOIN hr_workflow_steps ws ON ws.definition_id=r.definition_id AND ws.sequence_no=r.current_sequence
             {$where}
             ORDER BY COALESCE(s.submitted_at, t.created_at) DESC, t.id DESC LIMIT 200",
            ...$params
        ) ?: [];
    }

    public function trip(int $id, int $employeeId, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_business_trips WHERE id=? AND employee_id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        return $this->first($this->connection->run($sql, $id, $employeeId));
    }

    public function tripForManagement(int $id, bool $lock = false): ?object
    {
        $sql = 'SELECT t.*, a.nama employee_name, a.email employee_email, e.idAnggota employee_account_id
                FROM hr_business_trips t JOIN hr_employees e ON e.id=t.employee_id
                JOIN anggota a ON a.idAnggota=e.idAnggota WHERE t.id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        return $this->first($this->connection->run($sql, $id));
    }

    public function settlement(int $tripId, bool $lock = false): ?object
    {
        $sql = 'SELECT * FROM hr_business_trip_settlements WHERE trip_id=? LIMIT 1';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        return $this->first($this->connection->run($sql, $tripId));
    }

    public function reimbursementPayment(int $tripId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT p.id, p.trip_id, p.settlement_id, p.payment_status, p.paid_amount, p.paid_date,
                    p.transaction_reference, p.note, p.paid_by, p.paid_at,
                    p.proof_mime_type, p.proof_extension, p.proof_file_size,
                    a.nama paid_by_name
             FROM hr_business_trip_reimbursement_payments p
             LEFT JOIN anggota a ON a.idAnggota = p.paid_by
             WHERE p.trip_id = ? LIMIT 1',
            $tripId
        ));
    }

    public function expenses(int $settlementId): array
    {
        return $this->connection->run(
            'SELECT x.*, d.code default_code, d.label default_label
             FROM hr_business_trip_expenses x
             LEFT JOIN hr_business_trip_expense_defaults d ON d.id=x.default_id
             WHERE x.settlement_id=? ORDER BY x.id ASC',
            $settlementId
        ) ?: [];
    }

    public function documents(int $tripId): array
    {
        return $this->connection->run(
            'SELECT * FROM hr_business_trip_documents WHERE trip_id=? AND (is_active=1 OR is_active IS NULL) ORDER BY kind, version, id',
            $tripId
        ) ?: [];
    }

    public function routes(int $tripId): array
    {
        return $this->connection->run(
            'SELECT * FROM hr_business_trip_routes WHERE trip_id=? ORDER BY sequence_no, id',
            $tripId
        ) ?: [];
    }

    public function costPlans(int $tripId): array
    {
        return $this->connection->run(
            'SELECT p.*, d.code default_code, d.label default_label
             FROM hr_business_trip_cost_plans p
             LEFT JOIN hr_business_trip_expense_defaults d ON d.id=p.default_id
             WHERE p.trip_id=? ORDER BY p.id ASC',
            $tripId
        ) ?: [];
    }

    public function defaults(bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : ' WHERE archived_at IS NULL';
        return $this->connection->run(
            "SELECT * FROM hr_business_trip_expense_defaults{$where}
             ORDER BY active DESC, category, code, role_code, effective_from DESC, id DESC",
        ) ?: [];
    }

    public function defaultById(int $id): ?object
    {
        return $this->first($this->connection->run('SELECT * FROM hr_business_trip_expense_defaults WHERE id=? LIMIT 1', $id));
    }

    public function defaultFor(string $code, ?string $roleCode, ?string $transportMode, ?string $transportClass, string $date): ?object
    {
        return $this->first($this->connection->run(
            'SELECT * FROM hr_business_trip_expense_defaults
             WHERE code=? AND active=1 AND archived_at IS NULL
               AND effective_from<=? AND (effective_until IS NULL OR effective_until>=?)
               AND (role_code IS NULL OR role_code=? )
               AND (transport_mode IS NULL OR transport_mode=? )
               AND (transport_class IS NULL OR transport_class=? )
             ORDER BY (role_code IS NULL), (transport_mode IS NULL), (transport_class IS NULL), effective_from DESC, id DESC LIMIT 1',
            $code,
            $date,
            $date,
            $roleCode,
            $transportMode,
            $transportClass
        ));
    }

    public function comments(int $tripId): array
    {
        return $this->connection->run(
            'SELECT c.*, a.nama actor_name FROM hr_business_trip_comments c
             LEFT JOIN anggota a ON a.idAnggota=c.actor_id
             WHERE c.trip_id=? ORDER BY c.created_at ASC, c.id ASC',
            $tripId
        ) ?: [];
    }

    public function changes(int $tripId): array
    {
        return $this->connection->run(
            'SELECT h.*, a.nama actor_name FROM hr_business_trip_change_history h
             LEFT JOIN anggota a ON a.idAnggota=h.actor_id
             WHERE h.trip_id=? ORDER BY h.created_at ASC, h.id ASC',
            $tripId
        ) ?: [];
    }

    public function settlementHistory(int $tripId): array
    {
        return $this->connection->run(
            'SELECT h.*, a.nama actor_name FROM hr_business_trip_settlement_history h
             LEFT JOIN anggota a ON a.idAnggota=h.actor_id
             WHERE h.trip_id=? ORDER BY h.created_at ASC, h.id ASC',
            $tripId
        ) ?: [];
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
