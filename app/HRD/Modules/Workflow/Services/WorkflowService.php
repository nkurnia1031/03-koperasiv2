<?php

declare(strict_types=1);

namespace app\HRD\Modules\Workflow\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\RoleAuthorizationGate;
use app\HRD\Modules\Workflow\Contracts\ApprovalDecision;
use app\HRD\Modules\Workflow\Repositories\WorkflowRepository;
use app\HRD\Modules\Payroll\Repositories\PayrollApprovalRevisionRepository;
use app\HRD\Support\TransactionManager;

final class WorkflowService
{
    public function __construct(
        private readonly object $connection,
        private readonly WorkflowRepository $repository,
        private readonly TransactionManager $transactions,
        private readonly ApprovalDecisionSynchronizer $decisionSynchronizer,
        private readonly RoleAuthorizationGate $roleAuthorization
    ) {
    }

    public function submit(string $entityType, int $entityId, int $requesterId): int
    {
        $entityType = trim($entityType);
        $validRequester = $requesterId > 0
            || ($requesterId === 0 && $this->roleAuthorization->isSuperAdmin($requesterId));
        if ($entityType === '' || $entityId < 1 || !$validRequester) throw new HrValidationException('Data pengajuan approval tidak valid.');
        if ($this->repository->pendingRequest($entityType, $entityId)) throw new HrConflictException('Pengajuan ini masih memiliki approval yang berjalan.');
        $definition = $this->repository->definition($entityType, date('Y-m-d'));
        if (!$definition) throw new HrValidationException('Workflow untuk jenis pengajuan ini belum tersedia.');

        $correlationId = $this->uuid();
        $now = date('Y-m-d H:i:s');
        return (int) $this->transactions->run(function () use ($definition, $entityType, $entityId, $requesterId, $correlationId, $now): int {
            $payrollRevision = null;
            if ($entityType === 'payroll_period') {
                $payrollRevision = $this->assertPayrollPeriodReadyForApproval($entityId);
                if ($this->repository->pendingRequest($entityType, $entityId)) {
                    throw new HrConflictException('Pengajuan ini masih memiliki approval yang berjalan.');
                }
            }

            $this->connection->insert('hr_approval_requests', [
                'entity_type' => $entityType, 'entity_id' => $entityId, 'definition_id' => (int) $definition->definition_id,
                'requester_id' => $requesterId, 'status' => 'in_progress', 'current_sequence' => 1,
                'submitted_at' => $now, 'correlation_id' => $correlationId,
            ]);
            $requestId = (int) $this->connection->lastInsertId();
            if ($payrollRevision !== null) {
                (new PayrollApprovalRevisionRepository($this->connection))->captureForRequest(
                    $requestId,
                    $entityId,
                    $payrollRevision['run'],
                    $payrollRevision['employees'],
                    $payrollRevision['adjustments'],
                    $requesterId,
                    $now
                );
            }
            $payload = ['request_id' => $requestId, 'entity_type' => $entityType, 'entity_id' => $entityId, 'requester_id' => $requesterId];
            $this->audit($requesterId, 'hr.approval.submitted', $entityType, $entityId, $correlationId, null, $payload, $now);
            $this->outbox('hr.approval.submitted', $entityType, $entityId, $correlationId, $payload, $now);
            $this->notifyRoles(WorkflowRepository::parseRoles((string) $definition->approver_role_code), 'approval.submitted', 'Approval baru menunggu tindakan', "Pengajuan {$entityType} #{$entityId} menunggu persetujuan Anda.", 'HRD-Approval', $payload, $now);
            return $requestId;
        });
    }

    /** @return array{run:object,employees:list<object>,adjustments:list<object>} */
    private function assertPayrollPeriodReadyForApproval(int $periodId): array
    {
        $periodRows = $this->connection->run(
            'SELECT id,status,active_calculation_run_id FROM hr_payroll_periods WHERE id=? LIMIT 1 FOR UPDATE',
            $periodId
        ) ?: [];
        $period = $periodRows[0] ?? null;
        if (!is_object($period) || (string) ($period->status ?? '') !== 'review') {
            throw new HrConflictException('Periode payroll harus berada pada status review sebelum dikirim untuk approval.');
        }

        $proposed = $this->connection->run(
            "SELECT id FROM hr_payroll_adjustments
             WHERE period_id=? AND adjustment_type='paid_minutes_delta' AND status='proposed'
             ORDER BY id LIMIT 1 FOR UPDATE",
            $periodId
        ) ?: [];
        if (isset($proposed[0])) {
            throw new HrConflictException('Tentukan koreksi menit kerja yang masih menunggu sebelum mengirim payroll untuk approval.');
        }

        $activeRunId = (int) ($period->active_calculation_run_id ?? 0);
        if ($activeRunId < 1) {
            throw new HrConflictException('Periode payroll memerlukan revisi kalkulasi aktif sebelum dikirim untuk approval.');
        }
        $runRows = $this->connection->run(
            'SELECT id,period_id,revision_no,status,input_hash,source_hash FROM hr_payroll_calculation_runs WHERE id=? AND period_id=? LIMIT 1 FOR UPDATE',
            $activeRunId,
            $periodId
        ) ?: [];
        $activeRun = $runRows[0] ?? null;
        if (!is_object($activeRun) || (string) ($activeRun->status ?? '') !== 'complete') {
            throw new HrConflictException('Revisi payroll aktif harus berstatus lengkap sebelum dikirim untuk approval.');
        }

        $latestRunRows = $this->connection->run(
            'SELECT id FROM hr_payroll_calculation_runs WHERE period_id=? ORDER BY revision_no DESC,id DESC LIMIT 1 FOR UPDATE',
            $periodId
        ) ?: [];
        if (!isset($latestRunRows[0]) || (int) ($latestRunRows[0]->id ?? 0) !== $activeRunId) {
            throw new HrConflictException('Revisi aktif harus menjadi percobaan kalkulasi terbaru sebelum dikirim untuk approval.');
        }

        $latestFinalizationRows = $this->connection->run(
            'SELECT id,calculation_run_id,revision_no FROM hr_payroll_finalizations WHERE period_id=? ORDER BY COALESCE(revision_no,0) DESC,id DESC LIMIT 1 FOR UPDATE',
            $periodId
        ) ?: [];
        $latestFinalization = $latestFinalizationRows[0] ?? null;
        if (is_object($latestFinalization)
            && ((int) ($activeRun->revision_no ?? 0) <= (int) ($latestFinalization->revision_no ?? 0)
                || (int) ($latestFinalization->calculation_run_id ?? 0) === $activeRunId)) {
            throw new HrConflictException('Payroll final yang sudah ada memerlukan hitung ulang eksplisit sebelum revisi baru diajukan.');
        }

        $runEmployees = $this->connection->run(
            'SELECT payroll_id,employee_id,status,input_payload,input_hash,source_hash FROM hr_payroll_calculation_run_employees WHERE run_id=? ORDER BY employee_id FOR UPDATE',
            $activeRunId
        ) ?: [];
        if ($runEmployees === []) {
            throw new HrConflictException('Revisi payroll aktif belum memiliki snapshot karyawan untuk dikirim ke approval.');
        }

        $adjustments = $this->connection->run(
            'SELECT * FROM hr_payroll_adjustments WHERE period_id=? ORDER BY id FOR UPDATE',
            $periodId
        ) ?: [];
        foreach ($adjustments as $adjustment) {
            if (!in_array((string) ($adjustment->status ?? ''), ['accepted', 'rejected', 'voided'], true)) {
                throw new HrConflictException('Selesaikan semua adjustment payroll sebelum mengirim revisi untuk approval.');
            }
        }

        $acceptedCorrections = $this->connection->run(
            "SELECT id,employee_id FROM hr_payroll_adjustments
             WHERE period_id=? AND adjustment_type='paid_minutes_delta' AND status='accepted'
             ORDER BY id",
            $periodId
        ) ?: [];
        if ($acceptedCorrections === []) {
            return ['run' => $activeRun, 'employees' => $runEmployees, 'adjustments' => $adjustments];
        }
        $appliedCorrectionIdsByEmployee = [];
        foreach ($runEmployees as $runEmployee) {
            if (!is_object($runEmployee)) {
                continue;
            }
            $payload = json_decode((string) ($runEmployee->input_payload ?? ''), true);
            if (!is_array($payload) || !is_array($payload['payroll_adjustments'] ?? null)) {
                continue;
            }
            $employeeId = (int) ($runEmployee->employee_id ?? 0);
            foreach ($payload['payroll_adjustments'] as $adjustment) {
                if (!is_array($adjustment) || ($adjustment['adjustment_type'] ?? '') !== 'paid_minutes_delta'
                    || ($adjustment['applied'] ?? false) !== true) {
                    continue;
                }
                $correctionId = (int) ($adjustment['id'] ?? 0);
                if ($employeeId > 0 && $correctionId > 0) {
                    $appliedCorrectionIdsByEmployee[$employeeId][$correctionId] = true;
                }
            }
        }
        foreach ($acceptedCorrections as $correction) {
            $employeeId = (int) ($correction->employee_id ?? 0);
            $correctionId = (int) ($correction->id ?? 0);
            if (!isset($appliedCorrectionIdsByEmployee[$employeeId][$correctionId])) {
                throw new HrConflictException('Koreksi menit kerja yang diterima belum masuk ke revisi payroll aktif. Hitung ulang sebelum mengirim untuk approval.');
            }
        }

        return ['run' => $activeRun, 'employees' => $runEmployees, 'adjustments' => $adjustments];
    }

    public function decide(int $requestId, int $actorId, string $decision, ?string $note = null): void
    {
        $decision = strtolower(trim($decision));
        if (!in_array($decision, ['approved', 'rejected', 'returned'], true)) throw new HrValidationException('Keputusan approval tidak valid.');
        $note = trim((string) $note);
        if (in_array($decision, ['rejected', 'returned'], true) && $note === '') throw new HrValidationException('Catatan wajib diisi untuk keputusan ditolak atau dikembalikan.');
        $this->transactions->run(function () use ($requestId, $actorId, $decision, $note): void {
            $unlockedRequest = $this->repository->request($requestId);
            if (!$unlockedRequest) {
                throw new HrConflictException('Approval sudah selesai atau tidak ditemukan.');
            }
            if ((string) $unlockedRequest->entity_type === 'payroll_period') {
                $periodRows = $this->connection->run(
                    'SELECT id FROM hr_payroll_periods WHERE id=? LIMIT 1 FOR UPDATE',
                    (int) $unlockedRequest->entity_id
                ) ?: [];
                if (!isset($periodRows[0])) {
                    throw new HrConflictException('Periode payroll untuk approval tidak ditemukan.');
                }
            }
            $request = $this->repository->request($requestId, true);
            if (!$request || !in_array($request->status, ['submitted', 'in_progress'], true)) throw new HrConflictException('Approval sudah selesai atau tidak ditemukan.');
            if ((string) $request->entity_type !== (string) $unlockedRequest->entity_type
                || (int) $request->entity_id !== (int) $unlockedRequest->entity_id) {
                throw new HrConflictException('Entity approval berubah saat keputusan dimulai. Muat ulang lalu coba lagi.');
            }
            if ((int) $request->requester_id === $actorId) throw new HrAuthorizationException('Pembuat pengajuan tidak boleh menyetujui pengajuannya sendiri.');
            $allowedStepRoles = WorkflowRepository::parseRoles((string) $request->approver_role_code);
            $actorAllowed = false;
            foreach ($allowedStepRoles as $roleCode) {
                if ($this->roleAuthorization->allowsRole($actorId, $roleCode)) {
                    $actorAllowed = true;
                    break;
                }
            }
            if (!$actorAllowed) throw new HrAuthorizationException('Anda tidak memiliki role untuk memutuskan langkah approval ini.');

            $before = ['status' => $request->status, 'current_sequence' => (int) $request->current_sequence];
            $now = date('Y-m-d H:i:s');
            $this->connection->insert('hr_approval_decisions', [
                'request_id' => $requestId, 'step_id' => (int) $request->step_id, 'actor_id' => $actorId,
                'decision' => $decision, 'note' => trim((string) $note) ?: null, 'decided_at' => $now,
            ]);

            $next = $this->nextStep((int) $request->definition_id, (int) $request->current_sequence);
            if ($decision === 'approved' && $next) {
                $this->connection->update('hr_approval_requests', ['status' => 'in_progress', 'current_sequence' => (int) $next->sequence_no], ['id' => $requestId]);
                $event = 'hr.approval.approved';
                $after = ['status' => 'in_progress', 'current_sequence' => (int) $next->sequence_no];
                $payload = ['request_id' => $requestId, 'entity_type' => $request->entity_type, 'entity_id' => (int) $request->entity_id, 'actor_id' => $actorId, 'decision' => $decision, 'next_sequence' => (int) $next->sequence_no];
                $this->notifyRoles(WorkflowRepository::parseRoles((string) $next->approver_role_code), 'approval.next', 'Approval berikutnya tersedia', "Pengajuan {$request->entity_type} #{$request->entity_id} membutuhkan tindakan Anda.", 'HRD-Approval', $payload, $now);
            } else {
                $status = $decision === 'approved' ? 'approved' : ($decision === 'rejected' ? 'rejected' : 'returned');
                $this->connection->update('hr_approval_requests', ['status' => $status, 'completed_at' => $now], ['id' => $requestId]);
                $this->decisionSynchronizer->synchronize(new ApprovalDecision(
                    $requestId,
                    (string) $request->entity_type,
                    (int) $request->entity_id,
                    $status,
                    $actorId,
                    $now
                ));
                $event = 'hr.approval.' . $status;
                $after = ['status' => $status, 'current_sequence' => (int) $request->current_sequence];
                $payload = ['request_id' => $requestId, 'entity_type' => $request->entity_type, 'entity_id' => (int) $request->entity_id, 'actor_id' => $actorId, 'decision' => $decision];
                $this->notifyAccount((int) $request->requester_id, 'approval.' . $status, 'Status approval diperbarui', "Pengajuan {$request->entity_type} #{$request->entity_id}: {$status}.", 'HRD-Approval', $payload, $now);
            }
            $this->audit($actorId, $event, (string) $request->entity_type, (int) $request->entity_id, (string) $request->correlation_id, $before, $after, $now);
            $this->outbox($event, (string) $request->entity_type, (int) $request->entity_id, (string) $request->correlation_id, $payload, $now);
        });
    }

    public function inboxFor(int $actorId, int $limit = 100): array
    {
        if ($this->roleAuthorization->isSuperAdmin($actorId)) {
            return $this->repository->inboxForSuperAdmin($limit);
        }

        $roles = $this->roleAuthorization->roleCodesForActor($actorId);
        return $this->repository->inbox($actorId, $roles, $limit);
    }

    public function detail(int $requestId): array
    {
        $request = $this->repository->request($requestId);
        if (!$request) throw new HrValidationException('Approval tidak ditemukan.');
        return ['request' => $request, 'decisions' => $this->repository->decisions($requestId)];
    }

    public function notifications(int $recipientId, bool $unreadOnly = false): array
    {
        return $this->repository->notifications($recipientId, $unreadOnly);
    }

    public function markNotificationRead(int $notificationId, int $recipientId): void
    {
        if (!$this->repository->notification($notificationId, $recipientId)) throw new HrValidationException('Notifikasi tidak ditemukan.');
        $this->connection->update('hr_notifications', ['read_at' => date('Y-m-d H:i:s')], ['id' => $notificationId, 'recipient_id' => $recipientId]);
    }

    private function nextStep(int $definitionId, int $sequence): ?object
    {
        $rows = $this->connection->run('SELECT * FROM hr_workflow_steps WHERE definition_id=? AND sequence_no>? ORDER BY sequence_no LIMIT 1', $definitionId, $sequence);
        return is_array($rows) && isset($rows[0]) ? $rows[0] : null;
    }

    private function notifyRoles(array $roles, string $type, string $title, string $message, ?string $route, array $payload, string $now): void
    {
        foreach ($this->repository->accountIdsForRoles($roles) as $recipientId) $this->notifyAccount($recipientId, $type, $title, $message, $route, $payload, $now);
    }

    private function notifyAccount(int $recipientId, string $type, string $title, string $message, ?string $route, array $payload, string $now): void
    {
        $this->connection->insert('hr_notifications', ['recipient_id' => $recipientId, 'type' => $type, 'title' => $title, 'message' => $message, 'route' => $route, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE), 'created_at' => $now]);
    }

    private function audit(int $actorId, string $event, string $aggregateType, int $aggregateId, ?string $correlationId, ?array $before, array $after, string $now): void
    {
        $this->connection->insert('hr_audit_logs', ['actor_id' => $actorId, 'event_name' => $event, 'aggregate_type' => $aggregateType, 'aggregate_id' => $aggregateId, 'correlation_id' => $correlationId, 'before_payload' => $before === null ? null : json_encode($before), 'after_payload' => json_encode($after), 'created_at' => $now]);
    }

    private function outbox(string $event, string $aggregateType, int $aggregateId, string $correlationId, array $payload, string $now): void
    {
        $this->connection->insert('hr_outbox_events', ['event_id' => $this->uuid(), 'event_name' => $event, 'aggregate_type' => $aggregateType, 'aggregate_id' => $aggregateId, 'correlation_id' => $correlationId, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE), 'occurred_at' => $now]);
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
