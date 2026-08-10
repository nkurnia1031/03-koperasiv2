<?php

declare(strict_types=1);

namespace app\HRD\Modules\Overtime\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecisionHandler;

final class OvertimeApprovalDecisionHandler implements ApprovalDecisionHandler
{
    public function __construct(private readonly object $connection)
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
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
