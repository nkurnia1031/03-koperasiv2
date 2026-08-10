<?php

declare(strict_types=1);

namespace app\HRD\Modules\Leave\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecisionHandler;

final class LeaveApprovalDecisionHandler implements ApprovalDecisionHandler
{
    public function __construct(private readonly object $connection)
    {
    }

    public function entityType(): string
    {
        return 'leave';
    }

    public function synchronize(ApprovalDecision $decision): void
    {
        $request = $this->first($this->connection->run(
            'SELECT r.*, t.deducts_balance
             FROM hr_leave_requests r
             JOIN hr_leave_types t ON t.id = r.leave_type_id
             WHERE r.id = ? AND r.approval_request_id = ? LIMIT 1 FOR UPDATE',
            $decision->entityId,
            $decision->requestId
        ));
        if ($request === null) {
            throw new HrConflictException('Pengajuan cuti sumber tidak ditemukan atau tidak terhubung dengan approval ini.');
        }
        if ((string) $request->status === $decision->status) {
            return;
        }
        if (!in_array((string) $request->status, ['submitted', 'in_progress'], true)) {
            throw new HrConflictException('Status pengajuan cuti sudah berubah. Muat ulang inbox approval sebelum melanjutkan.');
        }

        $deductsBalance = (int) $request->deducts_balance === 1;
        if ($deductsBalance) {
            $balance = $this->first($this->connection->run(
                'SELECT * FROM hr_leave_balances
                 WHERE employee_id = ? AND leave_type_id = ? AND year = ? LIMIT 1 FOR UPDATE',
                (int) $request->employee_id,
                (int) $request->leave_type_id,
                (int) substr((string) $request->start_date, 0, 4)
            ));
            if ($balance === null) {
                throw new HrConflictException('Saldo cuti sumber tidak ditemukan. Keputusan belum disimpan.');
            }

            $days = (float) $request->requested_days;
            $reserved = (float) $balance->reserved;
            if ($reserved + 0.0001 < $days) {
                throw new HrConflictException('Reservasi saldo cuti tidak konsisten. Keputusan belum disimpan.');
            }

            $this->connection->update('hr_leave_balances', [
                'reserved' => max(0, $reserved - $days),
                'used' => $decision->status === 'approved'
                    ? (float) $balance->used + $days
                    : (float) $balance->used,
                'version' => (int) $balance->version + 1,
            ], ['id' => (int) $balance->id]);
        }

        $this->connection->update('hr_leave_requests', [
            'status' => $decision->status,
        ], ['id' => $decision->entityId, 'approval_request_id' => $decision->requestId]);
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
