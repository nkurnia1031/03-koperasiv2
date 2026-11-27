<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Repositories;

use app\HRD\Modules\Payroll\Contracts\PayrollPaymentStore;

final class PayrollPaymentRepository implements PayrollPaymentStore
{
    public function __construct(private readonly object $connection)
    {
    }

    public function periods(): array
    {
        return $this->connection->run(
            "SELECT p.id,p.code,p.start_date,p.end_date,p.payment_date,p.status,f.id finalization_id,
                    COALESCE(f.revision_no,0) revision_no,COUNT(s.id) slip_count
             FROM hr_payroll_periods p
             JOIN hr_payroll_finalizations f ON f.period_id=p.id
             JOIN hr_payroll_slips s ON s.finalization_id=f.id AND s.period_id=p.id AND s.status='final'
             WHERE NOT EXISTS (
                   SELECT 1 FROM hr_payroll_finalizations newer
                   WHERE newer.period_id=f.period_id
                     AND (COALESCE(newer.revision_no,0)>COALESCE(f.revision_no,0)
                       OR (COALESCE(newer.revision_no,0)=COALESCE(f.revision_no,0) AND newer.id>f.id))
               )
             GROUP BY p.id,p.code,p.start_date,p.end_date,p.payment_date,p.status,f.id,f.revision_no
             ORDER BY p.end_date DESC,p.id DESC"
        ) ?: [];
    }

    public function period(int $periodId, bool $lock = false): ?object
    {
        $sql = "SELECT id,code,start_date,end_date,payment_date,status FROM hr_payroll_periods WHERE id=? LIMIT 1";
        if ($lock) $sql .= ' FOR UPDATE';

        return $this->first($this->connection->run($sql, $periodId));
    }

    public function paymentRows(int $periodId): array
    {
        return $this->connection->run(
            "SELECT s.id slip_id,s.period_id,s.employee_id,s.net,s.finalized_at,
                    f.id finalization_id,COALESCE(f.revision_no,0) revision_no,
                    p.code period_code,p.payment_date,
                    e.employee_number,a.nama employee_name,
                    CASE WHEN s.net<=0 AND ps.payment_record_id IS NULL THEN 'not_due' ELSE COALESCE(ps.payment_status,'unpaid') END payment_status,
                    ps.updated_at recorded_at,ps.payment_record_id,
                    pr.amount paid_amount,pr.payment_date actual_payment_date,
                    pr.transaction_reference,pr.revision_no paid_revision,
                    pr.proof_sha256,pr.proof_extension,
                    COALESCE(base.base_paid_amount,0) base_paid_amount,
                    COALESCE(settlement.additional_paid_amount,0) additional_paid_amount,
                    COALESCE(settlement.refund_amount,0) refund_amount,
                    COALESCE(settlement.movement_count,0) settlement_movement_count,
                    COALESCE(base.base_payment_count,0) base_payment_count,
                    COALESCE(base.base_paid_amount,0)+COALESCE(settlement.additional_paid_amount,0)-COALESCE(settlement.refund_amount,0) actual_net_paid,
                    s.net-(COALESCE(base.base_paid_amount,0)+COALESCE(settlement.additional_paid_amount,0)-COALESCE(settlement.refund_amount,0)) settlement_due_amount,
                    CASE WHEN s.net<=0 AND COALESCE(base.base_paid_amount,0)+COALESCE(settlement.additional_paid_amount,0)-COALESCE(settlement.refund_amount,0)<=0 THEN 'not_due'
                         WHEN COALESCE(base.base_payment_count,0)=0 AND COALESCE(settlement.movement_count,0)=0 THEN 'unpaid'
                         WHEN s.net>(COALESCE(base.base_paid_amount,0)+COALESCE(settlement.additional_paid_amount,0)-COALESCE(settlement.refund_amount,0)) THEN 'additional_due'
                         WHEN s.net<(COALESCE(base.base_paid_amount,0)+COALESCE(settlement.additional_paid_amount,0)-COALESCE(settlement.refund_amount,0)) THEN 'refund_due'
                         ELSE 'settled' END settlement_status,
                    p.status period_status
             FROM hr_payroll_slips s
             JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
             JOIN hr_payroll_periods p ON p.id=s.period_id
             JOIN hr_employees e ON e.id=s.employee_id
             LEFT JOIN anggota a ON a.idAnggota=e.idAnggota
             LEFT JOIN hr_payroll_payment_statuses ps ON ps.period_id=s.period_id AND ps.employee_id=s.employee_id
             LEFT JOIN hr_payroll_payment_records pr ON pr.id=ps.payment_record_id
             LEFT JOIN (
                 SELECT period_id,employee_id,SUM(amount) base_paid_amount,COUNT(*) base_payment_count
                 FROM hr_payroll_payment_records WHERE period_id=? GROUP BY period_id,employee_id
             ) base ON base.period_id=s.period_id AND base.employee_id=s.employee_id
             LEFT JOIN (
                 SELECT period_id,employee_id,
                        SUM(CASE WHEN movement_type='additional_payment' THEN amount ELSE 0 END) additional_paid_amount,
                        SUM(CASE WHEN movement_type='refund' THEN amount ELSE 0 END) refund_amount,
                        COUNT(*) movement_count
                 FROM hr_payroll_settlement_movements WHERE period_id=? GROUP BY period_id,employee_id
             ) settlement ON settlement.period_id=s.period_id AND settlement.employee_id=s.employee_id
             WHERE s.period_id=? AND s.status='final'
               AND NOT EXISTS (
                   SELECT 1 FROM hr_payroll_finalizations newer
                   WHERE newer.period_id=f.period_id
                     AND (COALESCE(newer.revision_no,0)>COALESCE(f.revision_no,0)
                       OR (COALESCE(newer.revision_no,0)=COALESCE(f.revision_no,0) AND newer.id>f.id))
               )
             ORDER BY a.nama,e.employee_number,s.employee_id",
            $periodId,
            $periodId,
            $periodId
        ) ?: [];
    }

    public function unpaidTransferRows(int $periodId): array
    {
        return $this->connection->run(
            "SELECT s.id slip_id,s.period_id,s.employee_id,s.net transfer_amount,p.payment_date,
                    e.employee_number,a.nama employee_name,
                    e.bank_name,e.bank_account_number,e.bank_account_holder
             FROM hr_payroll_slips s
             JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
             JOIN hr_payroll_periods p ON p.id=s.period_id AND p.status='finalized'
             JOIN hr_employees e ON e.id=s.employee_id
             LEFT JOIN anggota a ON a.idAnggota=e.idAnggota
             LEFT JOIN hr_payroll_payment_statuses ps ON ps.period_id=s.period_id AND ps.employee_id=s.employee_id
             WHERE s.period_id=? AND s.status='final' AND s.net>0 AND COALESCE(ps.payment_status,'unpaid')='unpaid'
               AND NOT EXISTS (
                   SELECT 1 FROM hr_payroll_finalizations newer
                   WHERE newer.period_id=f.period_id
                     AND (COALESCE(newer.revision_no,0)>COALESCE(f.revision_no,0)
                       OR (COALESCE(newer.revision_no,0)=COALESCE(f.revision_no,0) AND newer.id>f.id))
               )
             ORDER BY a.nama,e.employee_number,s.employee_id",
            $periodId
        ) ?: [];
    }

    public function currentFinalizedSlip(int $periodId, int $slipId, bool $lock = false): ?object
    {
        $sql = "SELECT s.id,s.period_id,s.employee_id,s.finalization_id,s.net,
                       COALESCE(f.revision_no,0) revision_no
                FROM hr_payroll_slips s
                JOIN hr_payroll_finalizations f ON f.id=s.finalization_id AND f.period_id=s.period_id
                WHERE s.period_id=? AND s.id=? AND s.status='final'
                  AND NOT EXISTS (
                      SELECT 1 FROM hr_payroll_finalizations newer
                      WHERE newer.period_id=f.period_id
                        AND (COALESCE(newer.revision_no,0)>COALESCE(f.revision_no,0)
                          OR (COALESCE(newer.revision_no,0)=COALESCE(f.revision_no,0) AND newer.id>f.id))
                  )
                LIMIT 1";
        if ($lock) $sql .= ' FOR UPDATE';

        return $this->first($this->connection->run($sql, $periodId, $slipId));
    }

    public function paymentByIdempotencyKey(string $key): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id,period_id,employee_id,idempotency_key,request_hash,proof_sha256 FROM hr_payroll_payment_records WHERE idempotency_key=? LIMIT 1',
            $key
        ));
    }

    public function paymentForPeriodEmployee(int $periodId, int $employeeId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id,period_id,employee_id,slip_id,revision_no,amount,payment_date,transaction_reference,proof_sha256,idempotency_key,request_hash
             FROM hr_payroll_payment_records WHERE period_id=? AND employee_id=? ORDER BY id LIMIT 1 FOR UPDATE',
            $periodId,
            $employeeId
        ));
    }

    public function paymentStatusForPeriodEmployee(int $periodId, int $employeeId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id,period_id,employee_id,slip_id,payment_status,payment_record_id,idempotency_key,request_hash,actor_id,updated_at
             FROM hr_payroll_payment_statuses WHERE period_id=? AND employee_id=? LIMIT 1 FOR UPDATE',
            $periodId,
            $employeeId
        ));
    }

    public function paymentProof(int $paymentRecordId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT pr.id,pr.storage_path,pr.proof_sha256,pr.proof_mime_type,pr.proof_extension,pr.proof_file_size
             FROM hr_payroll_payment_records pr
             JOIN hr_payroll_payment_statuses ps ON ps.payment_record_id=pr.id AND ps.payment_status=\'paid\'
             WHERE pr.id=? LIMIT 1',
            $paymentRecordId
        ));
    }

    public function settlementMovementByIdempotencyKey(string $key): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id,period_id,employee_id,slip_id,movement_type,idempotency_key,request_hash
             FROM hr_payroll_settlement_movements WHERE idempotency_key=? LIMIT 1',
            $key
        ));
    }

    public function settlementTotalsForPeriodEmployee(int $periodId, int $employeeId): ?object
    {
        return $this->first($this->connection->run(
            "SELECT
                (SELECT COALESCE(SUM(amount),0) FROM hr_payroll_payment_records WHERE period_id=? AND employee_id=?) base_paid_amount,
                (SELECT COUNT(*) FROM hr_payroll_payment_records WHERE period_id=? AND employee_id=?) base_payment_count,
                (SELECT COALESCE(SUM(amount),0) FROM hr_payroll_settlement_movements WHERE period_id=? AND employee_id=? AND movement_type='additional_payment') additional_paid_amount,
                (SELECT COALESCE(SUM(amount),0) FROM hr_payroll_settlement_movements WHERE period_id=? AND employee_id=? AND movement_type='refund') refund_amount,
                (SELECT COUNT(*) FROM hr_payroll_settlement_movements WHERE period_id=? AND employee_id=?) movement_count",
            $periodId, $employeeId,
            $periodId, $employeeId,
            $periodId, $employeeId,
            $periodId, $employeeId,
            $periodId, $employeeId
        ));
    }

    public function settlementMovementsForPeriod(int $periodId, ?int $employeeId = null): array
    {
        $sql = 'SELECT id,period_id,finalization_id,slip_id,employee_id,movement_type,amount,actual_date,
                       transaction_reference,proof_sha256,actor_id,created_at
                FROM hr_payroll_settlement_movements WHERE period_id=?';
        $params = [$periodId];
        if ($employeeId !== null) {
            $sql .= ' AND employee_id=?';
            $params[] = $employeeId;
        }
        $sql .= ' ORDER BY employee_id,created_at,id';

        return $this->connection->run($sql, ...$params) ?: [];
    }

    public function settlementProof(int $movementId): ?object
    {
        return $this->first($this->connection->run(
            'SELECT id,storage_path,proof_sha256,proof_mime_type,proof_extension,proof_file_size
             FROM hr_payroll_settlement_movements WHERE id=? LIMIT 1',
            $movementId
        ));
    }

    public function createPaymentRecord(array $record): int
    {
        $this->connection->insert('hr_payroll_payment_records', $record);

        return (int) $this->connection->lastInsertId();
    }

    public function createSettlementMovement(array $movement): int
    {
        $this->connection->insert('hr_payroll_settlement_movements', $movement);

        return (int) $this->connection->lastInsertId();
    }

    public function savePaymentStatus(array $status): void
    {
        $this->connection->run(
            'INSERT INTO hr_payroll_payment_statuses
                (period_id,employee_id,slip_id,payment_status,payment_record_id,idempotency_key,request_hash,actor_id,updated_at)
             VALUES (?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE slip_id=VALUES(slip_id),payment_status=VALUES(payment_status),
                payment_record_id=VALUES(payment_record_id),idempotency_key=VALUES(idempotency_key),
                request_hash=VALUES(request_hash),actor_id=VALUES(actor_id),updated_at=VALUES(updated_at)',
            $status['period_id'],
            $status['employee_id'],
            $status['slip_id'],
            $status['payment_status'],
            $status['payment_record_id'],
            $status['idempotency_key'],
            $status['request_hash'],
            $status['actor_id'],
            $status['updated_at']
        );
    }

    public function writeAudit(array $event): void
    {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => (int) $event['actor_id'],
            'event_name' => (string) $event['event_name'],
            'aggregate_type' => 'payroll_payment',
            'aggregate_id' => (int) $event['aggregate_id'],
            'workspace' => (string) $event['workspace'],
            'ip_address' => $event['ip_address'] ?? null,
            'user_agent' => $event['user_agent'] ?? null,
            'correlation_id' => (string) $event['correlation_id'],
            'before_payload' => isset($event['before']) ? json_encode($event['before'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'after_payload' => json_encode($event['after'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => (string) $event['created_at'],
        ]);
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;

        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
