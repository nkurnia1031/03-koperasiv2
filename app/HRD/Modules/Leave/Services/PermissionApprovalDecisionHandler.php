<?php

declare(strict_types=1);

namespace app\HRD\Modules\Leave\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecisionHandler;

final class PermissionApprovalDecisionHandler implements ApprovalDecisionHandler
{
    public function __construct(private readonly object $connection) {}

    public function entityType(): string { return 'permission'; }

    public function synchronize(ApprovalDecision $decision): void
    {
        $rows=$this->connection->run('SELECT * FROM hr_permission_requests WHERE id=? AND approval_request_id=? LIMIT 1 FOR UPDATE',$decision->entityId,$decision->requestId);
        $request=is_array($rows)?($rows[0]??null):null; if(!$request)throw new HrConflictException('Pengajuan izin sumber tidak ditemukan atau tidak terhubung dengan approval ini.');
        if((string)$request->status===$decision->status)return;
        if(!in_array((string)$request->status,['submitted','in_progress'],true))throw new HrConflictException('Status pengajuan izin sudah berubah. Muat ulang inbox approval sebelum melanjutkan.');
        $this->connection->update('hr_permission_requests',[
            'status'=>$decision->status,
            'payroll_status'=>$decision->status === 'approved' ? 'valid' : ($decision->status === 'rejected' ? 'invalid' : 'pending'),
        ],['id'=>$decision->entityId,'approval_request_id'=>$decision->requestId]);
    }
}
