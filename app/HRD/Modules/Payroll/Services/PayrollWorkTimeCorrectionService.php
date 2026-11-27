<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use app\HRD\Support\AuditContext;
use app\HRD\Support\CorrelationId;
use app\HRD\Support\TransactionManager;

final class PayrollWorkTimeCorrectionService
{
    private const MUTABLE_PERIOD_STATUSES = ['draft', 'calculating', 'review'];

    private readonly AuditContext $auditContext;

    public function __construct(
        private readonly object $connection,
        private readonly PayrollAdjustmentRepository $repository,
        private readonly TransactionManager $transactions,
        private readonly ?PermissionGate $permissions = null,
        ?AuditContext $auditContext = null
    ) {
        $this->auditContext = $auditContext ?? AuditContext::fromServer('hrd');
    }

    /** @param array<string,mixed> $input */
    public function create(array $input, int $actorId): int
    {
        $this->assertActor($actorId);
        $this->permissionGate()->assertAllowed($actorId, 'hrd.payroll.correction.create');
        $normalized = $this->normalize($input);
        $idempotencyKey = $this->idempotencyKey($normalized);

        return (int) $this->transactions->run(function () use ($normalized, $actorId, $idempotencyKey): int {
            $period = $this->repository->period($normalized['period_id'], true);
            if ($period === null) {
                throw new HrValidationException('Periode payroll tidak ditemukan.', ['period_id' => ['Pilih periode payroll yang valid.']]);
            }

            $existing = $this->repository->byIdempotencyKey($idempotencyKey, true);
            if ($existing !== null) {
                if (!$this->sameCorrection($existing, $normalized)) {
                    throw new HrConflictException('Permintaan koreksi yang sama telah dipakai untuk data berbeda.');
                }

                return (int) $existing->id;
            }

            $this->assertMutablePeriod($period);
            if ($normalized['work_date'] < (string) $period->start_date || $normalized['work_date'] > (string) $period->end_date) {
                throw new HrValidationException('Tanggal kerja harus berada dalam periode payroll.', ['work_date' => ['Pilih tanggal di dalam periode payroll.']]);
            }
            $this->assertNoPendingApproval((int) $period->id);
            if ($this->repository->employee($normalized['employee_id']) === null) {
                throw new HrValidationException('Karyawan aktif tidak ditemukan.', ['employee_id' => ['Pilih karyawan yang masih aktif.']]);
            }

            $schedule = (new PaidMinutesResolver($this->connection))->scheduledWorkForDate(
                $normalized['employee_id'],
                $normalized['work_date']
            );
            if ($schedule === null) {
                throw new HrValidationException('Tanggal tersebut tidak memiliki jadwal kerja aktif yang dapat dibuktikan.', ['work_date' => ['Koreksi hanya dapat dibuat untuk tanggal dengan assignment jadwal kerja aktif.']]);
            }
            if (abs($normalized['minutes_delta']) > $schedule['scheduled_minutes']) {
                throw new HrValidationException('Koreksi menit melebihi jadwal kerja tanggal tersebut.', ['minutes_delta' => ['Batas koreksi mengikuti menit jadwal pada tanggal kerja.']]);
            }
            $this->assertCorrectionFitsCurrentDay(
                $normalized['employee_id'],
                $period,
                $normalized['work_date'],
                $normalized['minutes_delta'],
                $schedule,
                false
            );
            if ($this->repository->activeWorkTimeCorrectionForDate(
                (int) $period->id,
                $normalized['employee_id'],
                $normalized['work_date'],
                true
            ) !== null) {
                throw new HrConflictException('Tanggal kerja ini sudah memiliki koreksi yang masih menunggu atau sudah diterima.');
            }

            $now = date('Y-m-d H:i:s');
            $correlationId = CorrelationId::generate();
            $status = 'proposed';
            $record = [
                'payroll_id' => null,
                'period_id' => (int) $period->id,
                'employee_id' => $normalized['employee_id'],
                'target_period' => (string) $period->code,
                'adjustment_type' => 'paid_minutes_delta',
                'direction' => $normalized['minutes_delta'] > 0 ? 'earning' : 'deduction',
                'component' => 'scheduled_work_correction',
                'component_id' => null,
                'component_code' => 'scheduled_work_correction',
                'component_snapshot' => null,
                'amount' => '0.00',
                'minutes_delta' => $normalized['minutes_delta'],
                'work_date' => $normalized['work_date'],
                'schedule_assignment_id' => $schedule['assignment_id'],
                'schedule_id' => $schedule['schedule_id'],
                'scheduled_minutes' => $schedule['scheduled_minutes'],
                'supervisor_confirmation_reference' => $normalized['supervisor_confirmation_reference'],
                'reason' => $normalized['reason'],
                'description' => 'Koreksi menit kerja terjadwal ' . $normalized['work_date'],
                'evidence_reference' => $normalized['evidence_reference'],
                'source_reference' => 'schedule-assignment:' . $schedule['assignment_id'],
                'reference_payroll_id' => null,
                'status' => $status,
                'version' => 1,
                'created_by' => $actorId,
                'updated_by' => $actorId,
                'updated_at' => $now,
                'created_at' => $now,
                'idempotency_key' => $idempotencyKey,
                'correlation_id' => $correlationId,
            ];
            $this->connection->insert('hr_payroll_adjustments', $record);
            $id = (int) $this->connection->lastInsertId();
            $this->event($id, 'created', $actorId, null, $status, null, $record, null, $correlationId, $now);
            $this->audit($actorId, 'hr.payroll.work_time_correction.created', $id, null, $this->auditPayload($record), $correlationId, $now);

            return $id;
        });
    }

    public function decide(int $adjustmentId, int $actorId, string $decision, ?string $reason, ?int $expectedVersion): void
    {
        $this->assertActor($actorId);
        $this->permissionGate()->assertAllowed($actorId, 'hrd.payroll.correction.decide');
        $decision = strtolower(trim($decision));
        if (!in_array($decision, ['accepted', 'rejected'], true)) {
            throw new HrValidationException('Keputusan koreksi tidak valid.', ['decision' => ['Gunakan accepted atau rejected.']]);
        }
        if ($expectedVersion === null || $expectedVersion < 1) {
            throw new HrValidationException('Versi koreksi wajib disertakan.', ['version' => ['Muat ulang koreksi sebelum memproses keputusan.']]);
        }
        $reason = trim((string) $reason);
        if ($decision === 'rejected' && $reason === '') {
            throw new HrValidationException('Alasan penolakan wajib diisi.', ['reason' => ['Jelaskan alasan penolakan koreksi.']]);
        }

        $this->transactions->run(function () use ($adjustmentId, $actorId, $decision, $reason, $expectedVersion): void {
            $lookup = $this->repository->adjustment($adjustmentId);
            if ($lookup === null || (string) ($lookup->adjustment_type ?? '') !== 'paid_minutes_delta'
                || trim((string) ($lookup->work_date ?? '')) === '') {
                throw new HrValidationException('Koreksi menit kerja tidak ditemukan.');
            }
            $periodId = (int) ($lookup->period_id ?? 0);
            $period = $this->repository->period($periodId, true);
            if ($period === null || !in_array((string) ($period->status ?? ''), self::MUTABLE_PERIOD_STATUSES, true)) {
                throw new HrConflictException('Periode payroll sudah disetujui atau dikunci.');
            }

            // All correction mutations lock the period before the ledger row.
            $adjustment = $this->repository->adjustment($adjustmentId, true);
            if ($adjustment === null || (int) ($adjustment->period_id ?? 0) !== $periodId
                || (string) ($adjustment->adjustment_type ?? '') !== 'paid_minutes_delta'
                || trim((string) ($adjustment->work_date ?? '')) === '') {
                throw new HrConflictException('Koreksi berubah saat keputusan diproses. Muat ulang sebelum melanjutkan.');
            }
            if ((int) ($adjustment->version ?? 0) !== $expectedVersion) {
                throw new HrConflictException('Versi koreksi sudah berubah. Muat ulang sebelum memproses.');
            }
            if ((string) ($adjustment->status ?? '') !== 'proposed') {
                throw new HrConflictException('Hanya koreksi yang menunggu keputusan yang dapat diproses.');
            }
            if (trim((string) ($adjustment->evidence_reference ?? '')) === ''
                || trim((string) ($adjustment->supervisor_confirmation_reference ?? '')) === '') {
                throw new HrConflictException('Koreksi tidak memiliki referensi bukti atau konfirmasi supervisor yang lengkap.');
            }

            $this->assertNoPendingApproval((int) $period->id);

            $schedule = (new PaidMinutesResolver($this->connection))->scheduledWorkForDate(
                (int) $adjustment->employee_id,
                (string) $adjustment->work_date
            );
            if ($schedule === null
                || $schedule['assignment_id'] !== (int) $adjustment->schedule_assignment_id
                || $schedule['schedule_id'] !== (int) $adjustment->schedule_id
                || $schedule['scheduled_minutes'] !== (int) $adjustment->scheduled_minutes
                || abs((int) $adjustment->minutes_delta) > $schedule['scheduled_minutes']) {
                throw new HrConflictException('Assignment jadwal berubah setelah koreksi dicatat. Koreksi perlu dibuat ulang dengan bukti terbaru.');
            }
            $this->assertCorrectionFitsCurrentDay(
                (int) $adjustment->employee_id,
                $period,
                (string) $adjustment->work_date,
                (int) $adjustment->minutes_delta,
                $schedule,
                true
            );

            $now = date('Y-m-d H:i:s');
            $nextVersion = $expectedVersion + 1;
            $data = [
                'status' => $decision,
                'version' => $nextVersion,
                'updated_by' => $actorId,
                'updated_at' => $now,
                'reviewed_by' => $actorId,
                'reviewed_at' => $now,
            ];
            $changed = $this->connection->update(
                'hr_payroll_adjustments',
                $data,
                ['id' => $adjustmentId, 'version' => $expectedVersion, 'status' => 'proposed']
            );
            if ((int) $changed !== 1) {
                throw new HrConflictException('Koreksi berubah bersamaan. Muat ulang sebelum memproses.');
            }

            $correlationId = (string) ($adjustment->correlation_id ?? CorrelationId::generate());
            $decisionPayload = array_merge(
                $this->auditPayload($adjustment),
                $data,
                ['decision' => $decision, 'decision_reason' => $reason !== '' ? $reason : null]
            );
            $this->event(
                $adjustmentId,
                $decision,
                $actorId,
                'proposed',
                $decision,
                $this->auditPayload($adjustment),
                $decisionPayload,
                null,
                $correlationId,
                $now
            );
            $this->audit(
                $actorId,
                'hr.payroll.work_time_correction.' . $decision,
                $adjustmentId,
                $this->auditPayload($adjustment),
                $decisionPayload,
                $correlationId,
                $now
            );
        });
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    private function normalize(array $input): array
    {
        $employeeId = $this->positiveInt($input['employee_id'] ?? null, 'employee_id');
        $periodId = $this->positiveInt($input['period_id'] ?? null, 'period_id');
        $minutesDelta = filter_var($input['minutes_delta'] ?? null, FILTER_VALIDATE_INT);
        if ($employeeId === null || $periodId === null) {
            throw new HrValidationException('Karyawan dan periode payroll wajib dipilih.', [
                'employee_id' => $employeeId === null ? ['Pilih karyawan aktif.'] : [],
                'period_id' => $periodId === null ? ['Pilih periode payroll.'] : [],
            ]);
        }
        if ($minutesDelta === false || $minutesDelta === 0) {
            throw new HrValidationException('Koreksi menit harus berupa angka bulat bukan nol.', ['minutes_delta' => ['Masukkan angka menit positif atau negatif.']]);
        }

        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reason === '' || strlen($reason) > 4000) {
            throw new HrValidationException('Alasan koreksi wajib diisi.', ['reason' => ['Isi alasan maksimal 4000 karakter.']]);
        }

        return [
            'employee_id' => $employeeId,
            'period_id' => $periodId,
            'work_date' => $this->date($input['work_date'] ?? null),
            'minutes_delta' => (int) $minutesDelta,
            'reason' => $reason,
            'supervisor_confirmation_reference' => $this->reference($input['supervisor_confirmation_reference'] ?? null, 'supervisor_confirmation_reference'),
            'evidence_reference' => $this->reference($input['evidence_reference'] ?? null, 'evidence_reference'),
        ];
    }

    private function assertMutablePeriod(object $period): void
    {
        if (!in_array((string) ($period->status ?? ''), self::MUTABLE_PERIOD_STATUSES, true)) {
            throw new HrConflictException('Koreksi hanya dapat dibuat pada periode payroll yang masih draft atau review.');
        }
    }

    private function assertNoPendingApproval(int $periodId): void
    {
        if ($this->repository->blockingApprovalForPeriod($periodId) !== null) {
            throw new HrConflictException('Perubahan koreksi dikunci selama pengajuan payroll masih berjalan atau sudah disetujui.');
        }
    }

    /** @param array{assignment_id:int,schedule_id:int,scheduled_minutes:int,location_id:?int} $schedule */
    private function assertCorrectionFitsCurrentDay(
        int $employeeId,
        object $period,
        string $workDate,
        int $minutesDelta,
        array $schedule,
        bool $deciding
    ): void {
        $resolved = (new PaidMinutesResolver($this->connection))->resolve(
            $employeeId,
            (string) $period->start_date,
            (string) $period->end_date,
            (string) $period->attendance_cutoff
        );
        $day = null;
        foreach ($resolved['days'] as $candidate) {
            if ((string) ($candidate['date'] ?? '') === $workDate) {
                $day = $candidate;
                break;
            }
        }

        $supported = is_array($day)
            && (int) ($day['schedule_assignment_id'] ?? 0) === $schedule['assignment_id']
            && (int) ($day['schedule_id'] ?? 0) === $schedule['schedule_id']
            && (int) ($day['scheduled_minutes'] ?? 0) === $schedule['scheduled_minutes'];
        if (!$supported) {
            if ($deciding) {
                throw new HrConflictException('Tanggal kerja tidak lagi memiliki jadwal kerja aktif yang sama. Koreksi perlu dibuat ulang.');
            }
            throw new HrValidationException('Tanggal kerja tidak tersedia pada sumber paid-time periode ini.', ['work_date' => ['Pilih tanggal kerja yang tercakup dalam periode dan sumber payroll.']]);
        }

        $paidMinutes = max(0, (int) ($day['paid_minutes'] ?? 0));
        $fitsDay = $minutesDelta > 0
            ? $minutesDelta <= $schedule['scheduled_minutes'] - $paidMinutes
            : -$minutesDelta <= $paidMinutes;
        if (!$fitsDay) {
            if ($deciding) {
                throw new HrConflictException('Menit koreksi tidak lagi sesuai dengan sisa jadwal atau paid-time pada tanggal kerja.');
            }
            throw new HrValidationException('Menit koreksi melebihi sisa paid-time yang tersedia pada tanggal kerja.', ['minutes_delta' => ['Koreksi positif harus berada dalam sisa jadwal; koreksi negatif tidak boleh melebihi paid-time hari tersebut.']]);
        }
    }

    /** @param array<string,mixed> $normalized */
    private function idempotencyKey(array $normalized): string
    {
        return hash('sha256', json_encode([
            'period_id' => $normalized['period_id'],
            'employee_id' => $normalized['employee_id'],
            'work_date' => $normalized['work_date'],
            'minutes_delta' => $normalized['minutes_delta'],
            'reason' => $normalized['reason'],
            'supervisor_confirmation_reference' => $normalized['supervisor_confirmation_reference'],
            'evidence_reference' => $normalized['evidence_reference'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
    }

    /** @param array<string,mixed> $normalized */
    private function sameCorrection(object $existing, array $normalized): bool
    {
        return (int) ($existing->period_id ?? 0) === $normalized['period_id']
            && (int) ($existing->employee_id ?? 0) === $normalized['employee_id']
            && (string) ($existing->work_date ?? '') === $normalized['work_date']
            && (int) ($existing->minutes_delta ?? 0) === $normalized['minutes_delta']
            && (string) ($existing->reason ?? '') === $normalized['reason']
            && (string) ($existing->supervisor_confirmation_reference ?? '') === $normalized['supervisor_confirmation_reference']
            && (string) ($existing->evidence_reference ?? '') === $normalized['evidence_reference'];
    }

    private function event(
        int $id,
        string $action,
        int $actorId,
        ?string $fromStatus,
        ?string $toStatus,
        ?array $before,
        array $after,
        ?string $reason,
        string $correlationId,
        string $now
    ): void {
        $this->connection->insert('hr_payroll_adjustment_events', [
            'adjustment_id' => $id,
            'action' => $action,
            'actor_id' => $actorId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'reason' => $reason,
            'correlation_id' => $correlationId,
            'created_at' => $now,
        ]);
    }

    private function audit(
        int $actorId,
        string $event,
        int $aggregateId,
        ?array $before,
        array $after,
        string $correlationId,
        string $now
    ): void {
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => $event,
            'aggregate_type' => 'payroll_adjustment',
            'aggregate_id' => $aggregateId,
            ...$this->auditContext->attributes(),
            'correlation_id' => $correlationId,
            'before_payload' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => $now,
        ]);
    }

    /** @return array<string,mixed> */
    private function auditPayload(array|object $record): array
    {
        $values = is_object($record) ? get_object_vars($record) : $record;
        return array_intersect_key($values, array_flip([
            'employee_id', 'period_id', 'adjustment_type', 'minutes_delta', 'work_date',
            'schedule_assignment_id', 'schedule_id', 'scheduled_minutes', 'supervisor_confirmation_reference',
            'evidence_reference', 'reason', 'status', 'version', 'created_by', 'updated_by',
            'reviewed_by', 'reviewed_at', 'created_at', 'updated_at',
        ]));
    }

    private function date(mixed $value): string
    {
        $date = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new HrValidationException('Tanggal kerja tidak valid.', ['work_date' => ['Gunakan format YYYY-MM-DD.']]);
        }

        return $date;
    }

    private function reference(mixed $value, string $field): string
    {
        $reference = trim((string) $value);
        if ($reference === '' || strlen($reference) > 255 || preg_match('/[\x00-\x1F\x7F]/', $reference)) {
            $label = $field === 'supervisor_confirmation_reference' ? 'Referensi konfirmasi supervisor wajib diisi maksimal 255 karakter.' : 'Referensi bukti wajib diisi maksimal 255 karakter.';
            throw new HrValidationException($label, [$field => [$label]]);
        }

        return $reference;
    }

    private function positiveInt(mixed $value, string $field): ?int
    {
        if (!is_scalar($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
            return null;
        }
        $id = (int) $value;
        if ($id < 1) {
            return null;
        }

        return $id;
    }

    private function assertActor(int $actorId): void
    {
        if ($actorId < 1) {
            throw new HrAuthorizationException('Aktor koreksi payroll tidak valid.');
        }
    }

    private function permissionGate(): PermissionGate
    {
        return $this->permissions ?? new RbacPermissionGate($this->connection);
    }
}
