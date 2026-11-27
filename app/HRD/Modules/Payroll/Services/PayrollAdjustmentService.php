<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\Identity\Services\RbacPermissionGate;
use app\HRD\Modules\Payroll\Repositories\PayrollAdjustmentRepository;
use app\HRD\Support\TransactionManager;

final class PayrollAdjustmentService
{
    private const TYPES = [
        'bonus', 'allowance_one_off', 'other_earning',
        'overtime_correction', 'claim_correction', 'deduction',
        'statutory_recalculation', 'post_final_correction',
    ];

    private const ONE_PERIOD_COMPONENT_TYPES = ['bonus', 'allowance_one_off', 'other_earning', 'deduction'];

    private const MUTABLE_PERIOD_STATUSES = ['draft', 'calculating', 'review', 'approved'];

    private const FINAL_PAYROLL_STATUSES = ['final', 'locked'];

    public function __construct(
        private readonly object $connection,
        private readonly PayrollAdjustmentRepository $repository,
        private readonly TransactionManager $transactions,
        private readonly ?PermissionGate $permissions = null
    ) {
    }

    public function create(array $input, int $actorId): int
    {
        $this->assertActor($actorId);
        $this->permissionGate()->assertAllowed($actorId, 'hrd.payroll.adjustment.one_period.create');
        $normalized = $this->normalize($input);

        return (int) $this->transactions->run(function () use ($normalized, $actorId): int {
            $period = $this->repository->period($normalized['period_id'], true);
            if ($period === null) {
                throw new HrValidationException('Periode payroll tidak ditemukan.', ['period_id' => ['Pilih periode payroll yang valid.']]);
            }
            $isPostFinalCorrection = $normalized['adjustment_type'] === 'post_final_correction';
            if (!in_array((string) $period->status, self::MUTABLE_PERIOD_STATUSES, true)
                && !($isPostFinalCorrection && (string) $period->status === 'finalized')) {
                throw new HrConflictException('Periode payroll sudah disetujui atau dikunci. Penyesuaian harus memakai period baru.');
            }

            if ($this->repository->employee($normalized['employee_id']) === null) {
                throw new HrValidationException('Karyawan aktif tidak ditemukan.', ['employee_id' => ['Pilih karyawan yang masih aktif.']]);
            }

            if ($normalized['idempotency_key'] !== null && $this->repository->byIdempotencyKey($normalized['idempotency_key'], true) !== null) {
                throw new HrConflictException('Kunci idempotensi sudah digunakan untuk penyesuaian lain.');
            }
            if ($normalized['source_reference'] !== null
                && $this->repository->bySourceReference($normalized['employee_id'], $normalized['period_id'], $normalized['source_reference'], true) !== null
            ) {
                throw new HrConflictException('Referensi sumber sudah memiliki penyesuaian pada periode ini.');
            }

            $component = $this->resolveComponent($normalized);
            $componentSnapshot = $component === null ? null : $this->componentSnapshot($component, $normalized);
            $payroll = $this->repository->payrollForEmployee($normalized['period_id'], $normalized['employee_id'], true);
            $referencePayroll = $normalized['reference_payroll_id'] === null
                ? null
                : $this->repository->payroll($normalized['reference_payroll_id'], true);
            if ($normalized['reference_payroll_id'] !== null && $referencePayroll === null) {
                throw new HrValidationException('Payroll referensi tidak ditemukan.', ['reference_payroll_id' => ['Pilih payroll referensi yang valid.']]);
            }
            if ($referencePayroll !== null && (int) $referencePayroll->employee_id !== $normalized['employee_id']) {
                throw new HrValidationException('Payroll referensi tidak sesuai dengan karyawan.', ['reference_payroll_id' => ['Gunakan payroll milik karyawan yang sama.']]);
            }
            if ($isPostFinalCorrection) {
                if ($referencePayroll === null
                    || (int) $referencePayroll->period_id !== (int) $period->id
                    || !$this->repository->hasFinalizedSlipForPayroll(
                        (int) $period->id,
                        $normalized['employee_id'],
                        (int) $referencePayroll->id
                    )) {
                    throw new HrConflictException('Koreksi pasca-final harus merujuk slip final pegawai pada periode yang sama.');
                }
            }

            $now = date('Y-m-d H:i:s');
            $correlationId = $this->uuid();
            $componentCode = $component === null ? ($normalized['component_code'] ?? $normalized['adjustment_type']) : (string) $component->code;
            $status = $componentSnapshot === null ? 'proposed' : 'accepted';
            $record = [
                'payroll_id' => $payroll === null ? null : (int) $payroll->id,
                'period_id' => $normalized['period_id'],
                'employee_id' => $normalized['employee_id'],
                'target_period' => (string) $period->code,
                'adjustment_type' => $normalized['adjustment_type'],
                'direction' => $normalized['direction'],
                'component' => $componentCode,
                'component_id' => $component === null ? null : (int) $component->id,
                'component_code' => $componentCode,
                'component_snapshot' => $componentSnapshot === null ? null : json_encode($componentSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'amount' => $normalized['amount'],
                'minutes_delta' => $normalized['minutes_delta'],
                'reason' => $normalized['reason'],
                'description' => $normalized['description'],
                'evidence_reference' => $normalized['evidence_reference'],
                'source_reference' => $normalized['source_reference'],
                'reference_payroll_id' => $normalized['reference_payroll_id'],
                'status' => $status,
                'version' => 1,
                'created_by' => $actorId,
                'updated_by' => $actorId,
                'updated_at' => $now,
                'created_at' => $now,
                'correlation_id' => $correlationId,
            ];
            $this->connection->insert('hr_payroll_adjustments', $record);
            $id = (int) $this->connection->lastInsertId();
            $this->event($id, 'created', $actorId, null, $status, null, $record, $normalized['reason'], $correlationId, $now);
            if ((string) $period->status !== 'finalized') {
                $preserveApproved = $this->repository->finalizationForPeriod((int) $period->id) !== null;
                $this->invalidatePendingApproval((int) $period->id, $actorId, 'Perubahan adjustment memerlukan review payroll ulang.', $preserveApproved);
            }
            if ((string) $period->status === 'approved') {
                $this->reopenApprovedPeriod((int) $period->id, (int) ($period->version ?? 0), $actorId);
            } elseif ((string) $period->status === 'finalized') {
                $this->reopenFinalizedPeriod((int) $period->id, (int) ($period->version ?? 0), $actorId);
            }

            return $id;
        });
    }

    public function review(int $adjustmentId, int $actorId, string $decision, ?string $reason = null, ?int $expectedVersion = null): void
    {
        $this->assertActor($actorId);
        $this->permissionGate()->assertAllowed($actorId, 'hrd.payroll.adjustment.review');
        $decision = strtolower(trim($decision));
        if (!in_array($decision, ['accepted', 'rejected', 'voided'], true)) {
            throw new HrValidationException('Keputusan penyesuaian tidak valid.', ['decision' => ['Gunakan accepted, rejected, atau voided.']]);
        }
        $reason = trim((string) $reason);
        if (in_array($decision, ['rejected', 'voided'], true) && $reason === '') {
            throw new HrValidationException('Alasan keputusan wajib diisi.', ['reason' => ['Tuliskan alasan penolakan atau pembatalan.']]);
        }

        $this->transactions->run(function () use ($adjustmentId, $actorId, $decision, $reason, $expectedVersion): void {
            $adjustment = $this->repository->adjustment($adjustmentId, true);
            if ($adjustment === null) {
                throw new HrValidationException('Penyesuaian payroll tidak ditemukan.');
            }
            if ((string) ($adjustment->adjustment_type ?? '') === 'paid_minutes_delta') {
                throw new HrAuthorizationException('Koreksi menit kerja harus diproses melalui alur koreksi terjadwal khusus.');
            }
            $currentStatus = (string) ($adjustment->status ?? 'legacy');
            $currentVersion = (int) ($adjustment->version ?? 1);
            if ($expectedVersion !== null && $expectedVersion !== $currentVersion) {
                throw new HrConflictException('Versi penyesuaian sudah berubah. Muat ulang sebelum memproses.');
            }
            if ($currentStatus === 'legacy') {
                throw new HrConflictException('Data penyesuaian legacy tidak dapat diproses melalui ledger baru.');
            }
            if ($decision !== 'voided' && $currentStatus !== 'proposed') {
                throw new HrConflictException('Hanya penyesuaian proposed yang dapat diterima atau ditolak.');
            }
            if ($decision === 'voided' && !in_array($currentStatus, ['proposed', 'accepted'], true)) {
                throw new HrConflictException('Status penyesuaian tidak dapat dibatalkan.');
            }
            if ($decision !== 'voided' && (int) ($adjustment->created_by ?? -1) === $actorId) {
                throw new HrAuthorizationException('Pembuat penyesuaian tidak boleh menyetujui atau menolak usulannya sendiri.');
            }

            $period = $this->repository->period((int) $adjustment->period_id, true);
            if ($period === null || !in_array((string) $period->status, self::MUTABLE_PERIOD_STATUSES, true)) {
                throw new HrConflictException('Periode payroll sudah disetujui atau dikunci.');
            }

            $now = date('Y-m-d H:i:s');
            $data = [
                'status' => $decision,
                'version' => $currentVersion + 1,
                'updated_by' => $actorId,
                'updated_at' => $now,
                'reviewed_by' => $actorId,
                'reviewed_at' => $now,
            ];
            if ($decision === 'voided') {
                $data['voided_at'] = $now;
            }
            $changed = $this->connection->update('hr_payroll_adjustments', $data, ['id' => $adjustmentId, 'version' => $currentVersion]);
            if ((int) $changed !== 1) {
                throw new HrConflictException('Penyesuaian berubah bersamaan. Muat ulang sebelum memproses.');
            }
            $this->event(
                $adjustmentId,
                $decision,
                $actorId,
                $currentStatus,
                $decision,
                get_object_vars($adjustment),
                array_merge(get_object_vars($adjustment), $data),
                $reason !== '' ? $reason : null,
                (string) ($adjustment->correlation_id ?? $this->uuid()),
                $now
            );
            $preserveApproved = $this->repository->finalizationForPeriod((int) $period->id) !== null;
            $this->invalidatePendingApproval((int) $period->id, $actorId, 'Perubahan adjustment memerlukan review ulang.', $preserveApproved);
        });
    }

    /** @return list<object> */
    public function forPeriod(int $periodId, ?int $employeeId = null): array
    {
        $this->assertActorIdForRead($periodId, $employeeId);

        return $this->repository->forPeriod($periodId, $employeeId);
    }

    /** @return list<object> */
    public function acceptedForPayroll(int $periodId, int $employeeId): array
    {
        return $this->repository->acceptedForPayroll($periodId, $employeeId);
    }

    /** @return array<string,mixed> */
    private function normalize(array $input): array
    {
        $employeeId = $this->positiveInt($input['employee_id'] ?? null, 'employee_id');
        $periodId = $this->positiveInt($input['period_id'] ?? null, 'period_id');
        if ($employeeId === null || $periodId === null) {
            throw new HrValidationException('Employee dan periode payroll wajib dipilih.', [
                'employee_id' => $employeeId === null ? ['Pilih karyawan aktif.'] : [],
                'period_id' => $periodId === null ? ['Pilih periode payroll.'] : [],
            ]);
        }

        $type = trim((string) ($input['adjustment_type'] ?? ''));
        if ($type === 'paid_minutes_delta') {
            throw new HrValidationException('Gunakan alur koreksi menit kerja terjadwal.', ['adjustment_type' => ['Pilih alur koreksi terjadwal yang meminta tanggal, konfirmasi supervisor, dan bukti.']]);
        }
        if (!in_array($type, self::TYPES, true)) {
            throw new HrValidationException('Jenis penyesuaian tidak valid.', ['adjustment_type' => ['Pilih jenis penyesuaian yang tersedia.']]);
        }
        $minutesDelta = $this->nullableInt($input['minutes_delta'] ?? null, 'minutes_delta');
        if ($type === 'paid_minutes_delta' && ($minutesDelta === null || $minutesDelta === 0)) {
            throw new HrValidationException('Perubahan menit berbayar wajib diisi dan tidak boleh nol.', ['minutes_delta' => ['Gunakan menit signed yang bukan nol.']]);
        }
        if ($type !== 'paid_minutes_delta' && $minutesDelta !== null) {
            throw new HrValidationException('Menit delta hanya berlaku untuk koreksi paid minutes.', ['minutes_delta' => ['Kosongkan field menit untuk jenis lain.']]);
        }

        $amount = $this->decimal($input['amount'] ?? '0', 'amount');
        $direction = strtolower(trim((string) ($input['direction'] ?? '')));
        if ($type === 'paid_minutes_delta') {
            $expectedDirection = $minutesDelta !== null && $minutesDelta > 0 ? 'earning' : 'deduction';
            if ($direction !== '' && $direction !== $expectedDirection) {
                throw new HrValidationException('Arah menit delta tidak sesuai.', ['direction' => ['Gunakan earning untuk menit positif dan deduction untuk menit negatif.']]);
            }
            $direction = $expectedDirection;
            if ($amount !== '0.00') {
                throw new HrValidationException('Paid minutes delta tidak menerima nominal manual.', ['amount' => ['Gunakan 0.00; nominal diturunkan dari tarif hourly tersnapshot.']]);
            }
        }
        if ($type === 'statutory_recalculation' && $direction === '') {
            $direction = 'neutral';
        }
        if (!in_array($direction, ['earning', 'deduction', 'neutral'], true)) {
            throw new HrValidationException('Arah penyesuaian tidak valid.', ['direction' => ['Gunakan earning, deduction, atau neutral untuk recalculation.']]);
        }
        if ($type === 'statutory_recalculation' && ($amount !== '0.00' || $direction !== 'neutral')) {
            throw new HrValidationException('Statutory recalculation tidak menerima nominal bebas.', ['amount' => ['Gunakan 0.00 dan biarkan calculator menghitung ulang.']]);
        }
        if ($direction === 'neutral' && $type !== 'statutory_recalculation') {
            throw new HrValidationException('Arah neutral hanya berlaku untuk statutory recalculation.', ['direction' => ['Pilih earning atau deduction.']]);
        }
        if ($type !== 'statutory_recalculation' && $type !== 'paid_minutes_delta' && $amount === '0.00') {
            throw new HrValidationException('Nominal penyesuaian tidak boleh nol.', ['amount' => ['Masukkan nominal koreksi.']]);
        }
        if ($direction === 'earning' && $amount !== '0.00' && str_starts_with($amount, '-')) {
            throw new HrValidationException('Nominal earning harus positif.', ['amount' => ['Gunakan arah deduction untuk nominal negatif.']]);
        }
        if ($direction === 'deduction' && $amount !== '0.00' && !str_starts_with($amount, '-')) {
            throw new HrValidationException('Nominal deduction harus negatif.', ['amount' => ['Gunakan arah earning untuk nominal positif.']]);
        }
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reason === '' || strlen($reason) > 4000) {
            throw new HrValidationException('Alasan penyesuaian wajib diisi.', ['reason' => ['Isi alasan maksimal 4000 karakter.']]);
        }
        $evidence = $this->reference($input['evidence_reference'] ?? null, 'evidence_reference');
        if ($evidence === null) {
            throw new HrValidationException('Referensi bukti wajib diisi.', ['evidence_reference' => ['Gunakan nomor dokumen atau referensi file berizin.']]);
        }
        $source = $this->reference($input['source_reference'] ?? null, 'source_reference');
        if (in_array($type, ['paid_minutes_delta', 'overtime_correction', 'claim_correction', 'post_final_correction'], true) && $source === null) {
            throw new HrValidationException('Referensi sumber wajib diisi untuk jenis penyesuaian ini.', ['source_reference' => ['Isi nomor sumber attendance, lembur, settlement, atau payroll.']]);
        }

        $componentId = $this->positiveInt($input['component_id'] ?? null, 'component_id');
        $componentCode = $this->componentCode($input['component_code'] ?? null);
        if (in_array($type, ['bonus', 'allowance_one_off', 'other_earning', 'deduction'], true) && $componentId === null && $componentCode === null) {
            throw new HrValidationException('Komponen penyesuaian wajib dipilih.', ['component_id' => ['Pilih component ID atau code yang aktif.']]);
        }
        $description = trim((string) ($input['description'] ?? ''));
        $treatment = trim((string) ($input['treatment'] ?? ''));
        if (in_array($type, self::ONE_PERIOD_COMPONENT_TYPES, true)) {
            if ($description === '' || strlen($description) > 1000) {
                throw new HrValidationException('Keterangan adjustment wajib diisi.', ['description' => ['Isi keterangan maksimal 1000 karakter.']]);
            }
            if (!in_array($treatment, ['employee_earning', 'employee_deduction', 'employer_contribution'], true)) {
                throw new HrValidationException('Perlakuan adjustment tidak valid.', ['treatment' => ['Pilih perlakuan dari konfigurasi komponen.']]);
            }
        } else {
            $description = $description === '' ? null : substr($description, 0, 1000);
            $treatment = '';
        }

        return [
            'employee_id' => $employeeId,
            'period_id' => $periodId,
            'adjustment_type' => $type,
            'direction' => $direction,
            'amount' => $amount,
            'minutes_delta' => $minutesDelta,
            'reason' => $reason,
            'description' => $description,
            'treatment' => $treatment,
            'evidence_reference' => $evidence,
            'source_reference' => $source,
            'component_id' => $componentId,
            'component_code' => $componentCode,
            'reference_payroll_id' => $this->positiveInt($input['reference_payroll_id'] ?? null, 'reference_payroll_id'),
            'idempotency_key' => $this->reference($input['idempotency_key'] ?? null, 'idempotency_key'),
        ];
    }

    /** @param array<string,mixed> $normalized */
    private function resolveComponent(array $normalized): ?object
    {
        $component = $this->repository->component($normalized['component_id'], $normalized['component_code']);
        if ($component === null && ($normalized['component_id'] !== null || $normalized['component_code'] !== null)) {
            throw new HrValidationException('Komponen penyesuaian tidak ditemukan.', ['component_id' => ['Pilih komponen yang aktif.']]);
        }
        if ($component !== null && ((int) ($component->active ?? 0) !== 1 || ($component->deleted_at ?? null) !== null)) {
            throw new HrValidationException('Komponen penyesuaian tidak aktif.', ['component_id' => ['Pilih komponen yang masih aktif.']]);
        }
        if ($component !== null && $normalized['component_code'] !== null && (string) $component->code !== $normalized['component_code']) {
            throw new HrValidationException('Component ID dan code tidak cocok.', ['component_code' => ['Gunakan component ID dan code dari komponen yang sama.']]);
        }

        return $component;
    }

    /** @param array<string,mixed> $normalized @return array<string,mixed>|null */
    private function componentSnapshot(object $component, array $normalized): ?array
    {
        if (!in_array($normalized['adjustment_type'], self::ONE_PERIOD_COMPONENT_TYPES, true)) {
            return null;
        }

        $treatment = (string) $normalized['treatment'];
        $direction = $treatment === 'employee_deduction' ? 'deduction' : 'earning';
        if ((string) $normalized['direction'] !== $direction) {
            throw new HrValidationException('Arah nominal tidak sesuai dengan perlakuan komponen.', [
                'direction' => ['Potongan karyawan memakai nominal negatif; pendapatan atau kontribusi perusahaan memakai nominal positif.'],
            ]);
        }
        $componentType = strtolower((string) ($component->type ?? ''));
        if (!in_array($componentType, ['earning', 'deduction'], true)
            || ($treatment === 'employee_earning' && $componentType !== 'earning')
            || ($treatment === 'employee_deduction' && $componentType !== 'deduction')
        ) {
            throw new HrValidationException('Perlakuan tidak sesuai dengan jenis komponen.', [
                'treatment' => ['Gunakan jenis komponen katalog untuk menentukan pendapatan atau potongan; kontribusi perusahaan tetap dapat dipilih.'],
            ]);
        }
        $includeInGrossUp = (int) ($component->include_in_gross_up ?? 0);
        if ($includeInGrossUp === 1 && $treatment !== 'employee_deduction') {
            throw new HrValidationException('Komponen gross-up harus menjadi potongan karyawan.', [
                'treatment' => ['Pilih perlakuan potongan karyawan untuk komponen ini.'],
            ]);
        }

        return [
            'schema_version' => 1,
            'component_id' => (int) $component->id,
            'component_code' => (string) $component->code,
            'component_name' => (string) ($component->name ?? $component->code),
            'component_type' => $componentType,
            'category' => (string) ($component->category ?? 'other'),
            'taxable' => (int) ($component->taxable ?? 0),
            'include_in_gross_up' => $includeInGrossUp,
            'treatment' => $treatment,
            'formula_type' => 'one_off_adjustment',
            'calculation_basis' => 'one_off',
        ];
    }

    /** @param array<string,mixed>|null $before @param array<string,mixed> $after */
    private function event(int $adjustmentId, string $action, int $actorId, ?string $fromStatus, ?string $toStatus, ?array $before, ?array $after, ?string $reason, string $correlationId, string $now): void
    {
        $this->connection->insert('hr_payroll_adjustment_events', [
            'adjustment_id' => $adjustmentId,
            'action' => $action,
            'actor_id' => $actorId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'before_payload' => $this->safePayload($before),
            'after_payload' => $this->safePayload($after),
            'reason' => $reason === null ? null : substr($reason, 0, 255),
            'correlation_id' => $correlationId,
            'created_at' => $now,
        ]);
    }

    /** @param array<string,mixed>|null $payload */
    private function safePayload(?array $payload): ?string
    {
        if ($payload === null) {
            return null;
        }
        $allowed = ['id', 'payroll_id', 'period_id', 'employee_id', 'reference_payroll_id', 'adjustment_type', 'direction', 'component_id', 'component_code', 'minutes_delta', 'source_reference', 'status', 'version', 'created_by', 'updated_by', 'reviewed_by', 'voided_at'];
        $result = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $payload)) {
                $result[$key] = $payload[$key];
            }
        }
        if (array_key_exists('amount', $payload)) {
            $result['amount_hash'] = hash('sha256', (string) $payload['amount']);
        }
        if (array_key_exists('description', $payload)) {
            $result['description_hash'] = hash('sha256', (string) $payload['description']);
        }
        if (array_key_exists('component_snapshot', $payload) && $payload['component_snapshot'] !== null) {
            $result['component_snapshot_hash'] = hash('sha256', (string) $payload['component_snapshot']);
        }

        return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
    }

    private function permissionGate(): PermissionGate
    {
        return $this->permissions ?? new RbacPermissionGate($this->connection);
    }

    private function assertActor(int $actorId): void
    {
        if ($actorId < 0) {
            throw new HrAuthorizationException('Aktor payroll tidak valid.');
        }
    }

    private function invalidatePendingApproval(int $periodId, int $actorId, string $reason, bool $preserveApproved = false): void
    {
        $statuses = $preserveApproved ? "('submitted','in_progress')" : "('submitted','in_progress','approved')";
        $rows = $this->connection->run(
            "SELECT id,correlation_id FROM hr_approval_requests WHERE entity_type='payroll_period' AND entity_id=? AND status IN {$statuses} ORDER BY id DESC LIMIT 1 FOR UPDATE",
            $periodId
        ) ?: [];
        $request = $rows[0] ?? null;
        if (!is_object($request)) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->connection->update('hr_approval_requests', ['status' => 'returned', 'completed_at' => $now], ['id' => (int) $request->id]);
        $payload = json_encode([
            'request_id' => (int) $request->id,
            'period_id' => $periodId,
            'actor_id' => $actorId,
            'reason' => $reason,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => 'hr.payroll.approval.invalidated',
            'aggregate_type' => 'payroll_period',
            'aggregate_id' => $periodId,
            'correlation_id' => (string) ($request->correlation_id ?? ''),
            'before_payload' => null,
            'after_payload' => $payload,
            'created_at' => $now,
        ]);
        $this->connection->insert('hr_outbox_events', [
            'event_id' => $this->uuid(),
            'event_name' => 'hr.payroll.approval.invalidated',
            'aggregate_type' => 'payroll_period',
            'aggregate_id' => $periodId,
            'correlation_id' => (string) ($request->correlation_id ?? $this->uuid()),
            'payload' => $payload ?: '{}',
            'occurred_at' => $now,
        ]);
    }

    private function reopenApprovedPeriod(int $periodId, int $version, int $actorId): void
    {
        $now = date('Y-m-d H:i:s');
        $this->connection->update('hr_payroll_periods', [
            'status' => 'review',
            'version' => $version + 1,
        ], ['id' => $periodId, 'status' => 'approved', 'version' => $version]);
        $this->connection->update('hr_payrolls', ['status' => 'draft'], ['period_id' => $periodId]);
        $payload = json_encode([
            'period_id' => $periodId,
            'actor_id' => $actorId,
            'reason' => 'Adjustment baru setelah approval membuka review ulang.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => 'hr.payroll.period.reopened_for_adjustment',
            'aggregate_type' => 'payroll_period',
            'aggregate_id' => $periodId,
            'correlation_id' => $this->uuid(),
            'before_payload' => json_encode(['status' => 'approved', 'version' => $version], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'after_payload' => $payload,
            'created_at' => $now,
        ]);
    }

    private function reopenFinalizedPeriod(int $periodId, int $version, int $actorId): void
    {
        $now = date('Y-m-d H:i:s');
        $latestFinalization = $this->repository->finalizationForPeriod($periodId);
        $changed = $this->connection->update('hr_payroll_periods', [
            'status' => 'draft',
            'version' => $version + 1,
        ], ['id' => $periodId, 'status' => 'finalized', 'version' => $version]);
        if ((int) $changed !== 1) {
            throw new HrConflictException('Periode payroll berubah bersamaan. Revisi pasca-final dibatalkan.');
        }
        $this->connection->update('hr_payrolls', ['status' => 'draft'], ['period_id' => $periodId]);
        $before = ['status' => 'finalized', 'version' => $version];
        $after = [
            'status' => 'draft',
            'finalization_id' => (int) ($latestFinalization->id ?? 0),
            'revision' => (int) ($latestFinalization->revision_no ?? 0),
            'actor_id' => $actorId,
            'reason' => 'Koreksi periode sama membuka revisi baru; snapshot final sebelumnya tetap tersimpan.',
        ];
        $this->connection->insert('hr_audit_logs', [
            'actor_id' => $actorId,
            'event_name' => 'hr.payroll.period.reopened_for_revision',
            'aggregate_type' => 'payroll_period',
            'aggregate_id' => $periodId,
            'correlation_id' => $this->uuid(),
            'before_payload' => json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'after_payload' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'created_at' => $now,
        ]);
    }

    private function assertActorIdForRead(int $periodId, ?int $employeeId): void
    {
        if ($periodId < 1 || ($employeeId !== null && $employeeId < 1)) {
            throw new HrValidationException('Scope payroll tidak valid.');
        }
    }

    private function positiveInt(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new HrValidationException('Identitas data tidak valid.', [$field => ['Gunakan ID angka yang valid.']]);
        }

        return (int) $id;
    }

    private function nullableInt(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if ($number === false) {
            throw new HrValidationException('Nilai menit tidak valid.', [$field => ['Gunakan bilangan bulat signed.']]);
        }

        return (int) $number;
    }

    private function decimal(mixed $value, string $field): string
    {
        $raw = trim((string) $value);
        if (!preg_match('/^-?\d{1,13}(?:\.\d{1,2})?$/', $raw)) {
            throw new HrValidationException('Nominal penyesuaian tidak valid.', [$field => ['Gunakan nominal dengan maksimal dua desimal.']]);
        }
        $negative = str_starts_with($raw, '-');
        $raw = ltrim($raw, '+-');
        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;
        $value = $whole . '.' . str_pad($fraction, 2, '0');
        if ($value === '0.00') {
            return '0.00';
        }

        return $negative ? '-' . $value : $value;
    }

    private function reference(mixed $value, string $field): ?string
    {
        $reference = trim((string) $value);
        if ($reference === '') {
            return null;
        }
        if (strlen($reference) > 255) {
            throw new HrValidationException('Referensi terlalu panjang.', [$field => ['Maksimal 255 karakter.']]);
        }
        if ($field === 'idempotency_key' && strlen($reference) > 120) {
            throw new HrValidationException('Kunci idempotensi terlalu panjang.', [$field => ['Maksimal 120 karakter.']]);
        }

        return $reference;
    }

    private function componentCode(mixed $value): ?string
    {
        $code = trim((string) $value);
        if ($code === '') {
            return null;
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $code)) {
            throw new HrValidationException('Component code tidak valid.', ['component_code' => ['Gunakan karakter sederhana maksimal 80 karakter.']]);
        }

        return $code;
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
