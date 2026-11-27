<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Contracts\RoleAuthorizationGate;
use app\HRD\Modules\Payroll\Contracts\PayrollPaymentProofStorageInterface;
use app\HRD\Modules\Payroll\Contracts\PayrollPaymentStore;
use app\HRD\Support\AuditContext;
use app\HRD\Support\CorrelationId;
use app\HRD\Support\TransactionManager;
use DateTimeImmutable;
use Throwable;

final class PayrollPaymentService
{
    private readonly AuditContext $auditContext;

    public function __construct(
        private readonly PayrollPaymentStore $store,
        private readonly TransactionManager $transactions,
        private readonly PermissionGate $permissions,
        private readonly RoleAuthorizationGate $roles,
        private readonly PayrollPaymentProofStorageInterface $proofStorage,
        private readonly ?PayrollTransferExportBuilder $exportBuilder = null,
        private readonly ?DateTimeImmutable $today = null,
        ?AuditContext $auditContext = null
    ) {
        $this->auditContext = $auditContext ?? AuditContext::fromServer('hrd');
    }

    /** @return array<string,mixed> */
    public function page(int $actorId, ?int $periodId = null): array
    {
        $this->permissions->assertAllowed($actorId, 'hrd.payroll.payment.view');
        $this->assertPaymentViewer($actorId);
        $periods = $this->store->periods();
        $selectedPeriodId = (int) ($periodId ?? 0);
        if ($selectedPeriodId < 1 && $periods !== []) $selectedPeriodId = (int) ($periods[0]->id ?? 0);
        $selected = null;
        foreach ($periods as $period) {
            if ((int) ($period->id ?? 0) === $selectedPeriodId) {
                $selected = $period;
                break;
            }
        }
        if ($selectedPeriodId > 0 && $selected === null) {
            throw new HrValidationException('Periode payroll final tidak ditemukan.');
        }

        $rows = $selectedPeriodId > 0 ? $this->store->paymentRows($selectedPeriodId) : [];
        $paidCount = count(array_filter($rows, static fn(object $row): bool => (string) ($row->payment_status ?? '') === 'paid'));
        $unpaidCount = count(array_filter($rows, static fn(object $row): bool => (string) ($row->payment_status ?? '') === 'unpaid'));

        return [
            'periods' => $periods,
            'selectedPeriod' => $selected,
            'periodId' => $selectedPeriodId,
            'rows' => $rows,
            'paidCount' => $paidCount,
            'unpaidCount' => $unpaidCount,
            'canRecord' => $this->canRecord($actorId),
            'canExport' => $this->canExport($actorId),
            'canViewProof' => $this->canViewProof($actorId),
        ];
    }

    /** @return array{content:string,mime_type:string,filename:string} */
    public function export(int $actorId, int $periodId, string $format): array
    {
        $this->assertBendahara($actorId, 'hrd.payroll.payment.export', true);
        $period = $this->store->period($periodId);
        if ($period === null || (string) ($period->status ?? '') !== 'finalized') {
            throw new HrValidationException('Periode payroll final tidak ditemukan.');
        }

        $rows = $this->store->unpaidTransferRows($periodId);
        foreach ($rows as $row) {
            $missing = trim((string) ($row->bank_name ?? '')) === ''
                || trim((string) ($row->bank_account_number ?? '')) === ''
                || trim((string) ($row->bank_account_holder ?? '')) === '';
            if ($missing) {
                throw new HrConflictException('Ekspor dibatalkan karena ada data rekening yang belum lengkap. Perbarui profil pegawai terlebih dahulu.');
            }
            $amount = $this->normalizeMoney($row->transfer_amount ?? null);
            if ($amount === null || $amount === '0.00') {
                throw new HrConflictException('Ekspor dibatalkan karena ada slip dengan nominal transfer yang tidak valid.');
            }
        }

        $built = ($this->exportBuilder ?? new PayrollTransferExportBuilder())->build($rows, $format);
        $code = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) ($period->code ?? 'payroll')) ?: 'payroll';
        $this->store->writeAudit([
            'actor_id' => $actorId,
            'event_name' => 'hr.payroll.transfer.exported',
            'aggregate_id' => $periodId,
            'created_at' => date('Y-m-d H:i:s'),
            ...$this->auditContext->attributes(),
            'correlation_id' => CorrelationId::generate(),
            'after' => ['period_id' => $periodId, 'format' => strtolower(trim($format)), 'row_count' => count($rows)],
        ]);

        return [
            'content' => $built['content'],
            'mime_type' => $built['mime_type'],
            'filename' => 'payroll-transfer-' . $code . '-unpaid.' . $built['extension'],
        ];
    }

    /** @param array<string,mixed> $input @param array<string,mixed> $proofUpload @return array<string,mixed> */
    public function record(int $actorId, int $periodId, int $slipId, array $input, array $proofUpload): array
    {
        $this->assertBendahara($actorId, 'hrd.payroll.payment.record');
        if ($periodId < 1 || $slipId < 1) throw new HrValidationException('Pilih slip final yang akan dicatat.');

        $status = strtolower(trim((string) ($input['status'] ?? '')));
        if (!in_array($status, ['paid', 'unpaid'], true)) {
            throw new HrValidationException('Pilih status pembayaran yang valid.', ['status' => ['Pilih sudah dibayar atau belum dibayar.']]);
        }
        $idempotencyKey = strtolower(trim((string) ($input['idempotency_key'] ?? '')));
        if (preg_match('/^[a-f0-9]{64}$/D', $idempotencyKey) !== 1) {
            throw new HrValidationException('Token pencatatan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $amount = null;
        $paymentDate = null;
        $reference = null;
        $proofInspection = null;
        if ($status === 'paid') {
            $amount = $this->normalizeMoney($input['amount'] ?? null);
            if ($amount === null || $amount === '0.00') {
                throw new HrValidationException('Nominal pembayaran tidak valid.', ['amount' => ['Masukkan nominal positif dengan maksimal dua angka desimal.']]);
            }
            $paymentDate = trim((string) ($input['payment_date'] ?? ''));
            if (!$this->validPaymentDate($paymentDate)) {
                throw new HrValidationException('Tanggal pembayaran tidak valid.', ['payment_date' => ['Gunakan tanggal aktual hari ini atau sebelumnya.']]);
            }
            $reference = trim((string) ($input['transaction_reference'] ?? ''));
            $referenceLength = function_exists('mb_strlen') ? mb_strlen($reference) : strlen($reference);
            if ($reference === '' || $referenceLength > 120 || preg_match('/[\x00-\x1F\x7F]/', $reference) === 1) {
                throw new HrValidationException('Referensi transaksi wajib diisi.', ['transaction_reference' => ['Masukkan referensi transaksi maksimal 120 karakter.']]);
            }
            $proofInspection = $this->proofStorage->inspect($proofUpload);
        }

        $requestHash = $this->requestHash($actorId, $periodId, $slipId, $status, $amount, $paymentDate, $reference, $proofInspection);
        $storedPath = null;
        try {
            return $this->transactions->run(function () use (
                $actorId,
                $periodId,
                $slipId,
                $status,
                $idempotencyKey,
                $requestHash,
                $amount,
                $paymentDate,
                $reference,
                $proofInspection,
                &$storedPath
            ): array {
                $period = $this->store->period($periodId, true);
                if ($period === null || (string) ($period->status ?? '') !== 'finalized') {
                    throw new HrValidationException('Periode payroll final tidak ditemukan.');
                }
                $slip = $this->store->currentFinalizedSlip($periodId, $slipId, true);
                if ($slip === null) throw new HrValidationException('Slip final tidak ditemukan pada periode ini.');
                $employeeId = (int) ($slip->employee_id ?? 0);
                if ($employeeId < 1) throw new HrConflictException('Slip final tidak memiliki pegawai yang valid.');
                $expectedAmount = $this->normalizeMoney($slip->net ?? null);
                if ($expectedAmount === null || $expectedAmount === '0.00') {
                    throw new HrConflictException('Slip ini tidak memiliki nominal transfer positif.');
                }
                if ($status === 'paid' && !hash_equals($expectedAmount, (string) $amount)) {
                    throw new HrValidationException('Nominal pembayaran harus sama dengan net slip final.', ['amount' => ['Periksa kembali nominal transfer terhadap slip final.']]);
                }

                $knownRequest = $this->store->paymentByIdempotencyKey($idempotencyKey);
                if ($knownRequest !== null) {
                    if (!hash_equals((string) ($knownRequest->request_hash ?? ''), $requestHash)
                        || (int) ($knownRequest->period_id ?? 0) !== $periodId
                        || (int) ($knownRequest->employee_id ?? 0) !== $employeeId) {
                        throw new HrConflictException('Token pencatatan ini sudah digunakan untuk permintaan lain.');
                    }

                    return ['payment_status' => 'paid', 'payment_record_id' => (int) $knownRequest->id, 'duplicate' => true];
                }

                $knownStatus = $this->store->paymentStatusForPeriodEmployee($periodId, $employeeId);
                if ($knownStatus !== null && (string) ($knownStatus->idempotency_key ?? '') === $idempotencyKey) {
                    if (!hash_equals((string) ($knownStatus->request_hash ?? ''), $requestHash)) {
                        throw new HrConflictException('Token pencatatan ini sudah digunakan untuk permintaan lain.');
                    }

                    return [
                        'payment_status' => (string) $knownStatus->payment_status,
                        'payment_record_id' => (int) ($knownStatus->payment_record_id ?? 0) ?: null,
                        'duplicate' => true,
                    ];
                }

                $existingPayment = $this->store->paymentForPeriodEmployee($periodId, $employeeId);
                if ((string) ($knownStatus->payment_status ?? '') === 'paid' || $existingPayment !== null) {
                    throw new HrConflictException('Pembayaran periode ini sudah tercatat dan tidak dapat diposting ulang.');
                }
                if ($status === 'unpaid' && (string) ($knownStatus->payment_status ?? '') === 'unpaid') {
                    return ['payment_status' => 'unpaid', 'payment_record_id' => null, 'duplicate' => false];
                }

                $now = date('Y-m-d H:i:s');
                $paymentRecordId = null;
                if ($status === 'paid') {
                    $stored = $this->proofStorage->store($proofInspection ?? []);
                    $storedPath = (string) $stored['storage_path'];
                    $paymentRecordId = $this->store->createPaymentRecord([
                        'period_id' => $periodId,
                        'finalization_id' => (int) $slip->finalization_id,
                        'slip_id' => $slipId,
                        'employee_id' => $employeeId,
                        'revision_no' => (int) ($slip->revision_no ?? 0),
                        'amount' => (string) $amount,
                        'payment_date' => (string) $paymentDate,
                        'transaction_reference' => (string) $reference,
                        'storage_path' => (string) $stored['storage_path'],
                        'proof_mime_type' => (string) $stored['mime_type'],
                        'proof_extension' => (string) $stored['extension'],
                        'proof_file_size' => (int) $stored['file_size'],
                        'proof_sha256' => (string) $stored['sha256'],
                        'idempotency_key' => $idempotencyKey,
                        'request_hash' => $requestHash,
                        'actor_id' => $actorId,
                        'created_at' => $now,
                    ]);
                }

                $this->store->savePaymentStatus([
                    'period_id' => $periodId,
                    'employee_id' => $employeeId,
                    'slip_id' => $slipId,
                    'payment_status' => $status,
                    'payment_record_id' => $paymentRecordId,
                    'idempotency_key' => $idempotencyKey,
                    'request_hash' => $requestHash,
                    'actor_id' => $actorId,
                    'updated_at' => $now,
                ]);
                $eventName = $status === 'paid' ? 'hr.payroll.payment.recorded' : 'hr.payroll.payment.unpaid_recorded';
                $this->store->writeAudit([
                    'actor_id' => $actorId,
                    'event_name' => $eventName,
                    'aggregate_id' => $paymentRecordId ?? $slipId,
                    'created_at' => $now,
                    ...$this->auditContext->attributes(),
                    'correlation_id' => CorrelationId::generate(),
                    'before' => $knownStatus === null ? null : ['payment_status' => (string) $knownStatus->payment_status],
                    'after' => [
                        'period_id' => $periodId,
                        'slip_id' => $slipId,
                        'employee_id' => $employeeId,
                        'revision_no' => (int) ($slip->revision_no ?? 0),
                        'payment_status' => $status,
                        'payment_record_id' => $paymentRecordId,
                        'proof_sha256' => $status === 'paid' ? (string) ($stored['sha256'] ?? '') : null,
                    ],
                ]);

                return ['payment_status' => $status, 'payment_record_id' => $paymentRecordId, 'duplicate' => false];
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) $this->proofStorage->delete($storedPath);
            throw $exception;
        }
    }

    /** @return array{content:string,mime_type:string,filename:string} */
    public function proof(int $actorId, int $paymentRecordId): array
    {
        $this->permissions->assertAllowed($actorId, 'hrd.payroll.payment.view');
        $this->assertPaymentViewer($actorId);
        $proof = $this->store->paymentProof($paymentRecordId);
        if ($proof === null) throw new HrValidationException('Bukti pembayaran tidak ditemukan.');
        $download = $this->proofStorage->read(get_object_vars($proof));

        return [
            'content' => $download['content'],
            'mime_type' => $download['mime_type'],
            'filename' => 'payroll-payment-proof-' . $paymentRecordId . '.' . $download['extension'],
        ];
    }

    private function assertBendahara(int $actorId, string $permission, bool $sensitive = false): void
    {
        $this->permissions->assertAllowed($actorId, $permission);
        if ($sensitive) $this->permissions->assertAllowed($actorId, 'hrd.payroll.sensitive');
        if (!$this->hasBendaharaRole($actorId)) {
            throw new HrAuthorizationException('Tindakan pembayaran payroll hanya tersedia bagi Bendahara yang berwenang.');
        }
    }

    private function canRecord(int $actorId): bool
    {
        return $this->permissions->allows($actorId, 'hrd.payroll.payment.record')
            && $this->hasBendaharaRole($actorId);
    }

    private function canViewProof(int $actorId): bool
    {
        $roleCodes = $this->roles->roleCodesForActor($actorId);
        $readOnlyPayrollRole = in_array('ketua', $roleCodes, true) || in_array('auditor', $roleCodes, true);

        return $readOnlyPayrollRole || $this->permissions->allows($actorId, 'hrd.payroll.sensitive');
    }

    private function assertPaymentViewer(int $actorId): void
    {
        if (!$this->canViewProof($actorId)) {
            throw new HrAuthorizationException('Akses pembayaran payroll memerlukan izin sensitif atau peran Pimpinan/Auditor.');
        }
    }

    private function canExport(int $actorId): bool
    {
        return $this->permissions->allows($actorId, 'hrd.payroll.payment.export')
            && $this->permissions->allows($actorId, 'hrd.payroll.sensitive')
            && $this->hasBendaharaRole($actorId);
    }

    private function hasBendaharaRole(int $actorId): bool
    {
        return in_array('bendahara', $this->roles->roleCodesForActor($actorId), true);
    }

    private function validPaymentDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $today = ($this->today ?? new DateTimeImmutable('today'))->format('Y-m-d');

        return $date !== false && $date->format('Y-m-d') === $value && $value <= $today;
    }

    private function normalizeMoney(mixed $value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $value) !== 1) return null;
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;

        return $whole . '.' . str_pad($fraction, 2, '0');
    }

    private function requestHash(
        int $actorId,
        int $periodId,
        int $slipId,
        string $status,
        ?string $amount,
        ?string $paymentDate,
        ?string $reference,
        ?array $proof
    ): string {
        return hash('sha256', json_encode([
            'actor_id' => $actorId,
            'period_id' => $periodId,
            'slip_id' => $slipId,
            'status' => $status,
            'amount' => $amount,
            'payment_date' => $paymentDate,
            'transaction_reference' => $reference,
            'proof_sha256' => $proof['sha256'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }
}
