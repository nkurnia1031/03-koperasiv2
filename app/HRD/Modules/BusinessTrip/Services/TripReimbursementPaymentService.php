<?php

declare(strict_types=1);

namespace app\HRD\Modules\BusinessTrip\Services;

use app\HRD\Contracts\HrAuthorizationException;
use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;
use app\HRD\Contracts\PermissionGate;
use app\HRD\Modules\BusinessTrip\Contracts\TripReimbursementProofStorageInterface;
use app\HRD\Support\TransactionManager;

final class TripReimbursementPaymentService
{
    public function __construct(
        private readonly object $connection,
        private readonly TransactionManager $transactions,
        private readonly PermissionGate $gate,
        private readonly TripReimbursementProofStorageInterface $storage
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listForManagement(int $actorId, ?string $paymentStatus = null): array
    {
        $this->assertCanView($actorId);
        $paymentStatus = strtolower(trim((string) ($paymentStatus ?? '')));
        $params = [];
        $filter = '';
        if (in_array($paymentStatus, ['unpaid', 'paid'], true)) {
            $filter = " AND COALESCE(p.payment_status, 'unpaid') = ?";
            $params[] = $paymentStatus;
        }

        $rows = $this->connection->run(
            "SELECT t.id trip_id, t.trip_number, t.trip_name, t.destination, t.start_date, t.end_date,
                    t.employee_id, e.employee_number, a.nama employee_name,
                    s.id settlement_id, s.status settlement_status, s.total_expense, s.advance_amount,
                    s.payable_to_employee, s.verified_at,
                    COALESCE(p.payment_status, 'unpaid') payment_status,
                    COALESCE(p.paid_amount, 0) paid_amount,
                    p.paid_date, p.transaction_reference, p.note payment_note,
                    p.paid_by, p.paid_at, actor.nama paid_by_name,
                    p.proof_mime_type, p.proof_extension, p.proof_file_size
             FROM hr_business_trip_settlements s
             JOIN hr_business_trips t ON t.id = s.trip_id
             JOIN hr_employees e ON e.id = t.employee_id
             JOIN anggota a ON a.idAnggota = e.idAnggota
             LEFT JOIN hr_business_trip_reimbursement_payments p ON p.trip_id = t.id
             LEFT JOIN anggota actor ON actor.idAnggota = p.paid_by
             WHERE s.status = 'verified' AND s.payable_to_employee > 0{$filter}
             ORDER BY COALESCE(p.paid_at, s.verified_at) DESC, t.id DESC
             LIMIT 200",
            ...$params
        ) ?: [];

        return array_map(fn (object $row): array => $this->formatRow($row), $rows);
    }

    /** @return array<string, mixed> */
    public function summaryForTrip(int $actorId, int $tripId, bool $management): array
    {
        if ($tripId < 1) {
            throw new HrValidationException('Perjalanan dinas tidak valid.');
        }

        if ($management) {
            $this->assertCanView($actorId);
            $row = $this->first($this->connection->run(
                "SELECT t.id trip_id, t.trip_number, t.trip_name, t.destination, t.start_date, t.end_date,
                        t.employee_id, e.employee_number, a.nama employee_name,
                        s.id settlement_id, s.status settlement_status, s.total_expense, s.advance_amount,
                        s.payable_to_employee, s.verified_at,
                        COALESCE(p.payment_status, 'unpaid') payment_status,
                        COALESCE(p.paid_amount, 0) paid_amount,
                        p.paid_date, p.transaction_reference, p.note payment_note,
                        p.paid_by, p.paid_at, actor.nama paid_by_name,
                        p.proof_mime_type, p.proof_extension, p.proof_file_size
                 FROM hr_business_trips t
                 JOIN hr_employees e ON e.id = t.employee_id
                 JOIN anggota a ON a.idAnggota = e.idAnggota
                 LEFT JOIN hr_business_trip_settlements s ON s.trip_id = t.id
                 LEFT JOIN hr_business_trip_reimbursement_payments p ON p.trip_id = t.id
                 LEFT JOIN anggota actor ON actor.idAnggota = p.paid_by
                 WHERE t.id = ? LIMIT 1",
                $tripId
            ));
        } else {
            $this->gate->assertAllowed($actorId, 'hrd.trip.self');
            $row = $this->first($this->connection->run(
                "SELECT t.id trip_id, t.trip_number, t.trip_name, t.destination, t.start_date, t.end_date,
                        t.employee_id, e.employee_number, a.nama employee_name,
                        s.id settlement_id, s.status settlement_status, s.total_expense, s.advance_amount,
                        s.payable_to_employee, s.verified_at,
                        COALESCE(p.payment_status, 'unpaid') payment_status,
                        COALESCE(p.paid_amount, 0) paid_amount,
                        p.paid_date, p.transaction_reference, p.note payment_note,
                        p.paid_by, p.paid_at, actor.nama paid_by_name,
                        p.proof_mime_type, p.proof_extension, p.proof_file_size
                 FROM hr_business_trips t
                 JOIN hr_employees e ON e.id = t.employee_id
                 JOIN anggota a ON a.idAnggota = e.idAnggota
                 LEFT JOIN hr_business_trip_settlements s ON s.trip_id = t.id
                 LEFT JOIN hr_business_trip_reimbursement_payments p ON p.trip_id = t.id
                 LEFT JOIN anggota actor ON actor.idAnggota = p.paid_by
                 WHERE t.id = ? AND e.idAnggota = ? AND e.deleted_at IS NULL LIMIT 1",
                $tripId,
                $actorId
            ));
        }

        if ($row === null) {
            throw new HrValidationException('Perjalanan dinas tidak ditemukan.');
        }

        return $this->formatRow($row);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $proofUpload
     * @return array<string, mixed>
     */
    public function recordPayment(int $actorId, int $tripId, array $input, ?array $proofUpload): array
    {
        $this->gate->assertAllowed($actorId, 'hrd.trip.reimbursement.pay');
        if ($tripId < 1) {
            throw new HrValidationException('Perjalanan dinas tidak valid.');
        }

        $paidDate = $this->date((string) ($input['paid_date'] ?? ''));
        if ($paidDate === null) {
            throw new HrValidationException('Tanggal pembayaran aktual wajib valid (YYYY-MM-DD).', ['paid_date' => ['Isi tanggal pembayaran aktual.']]);
        }
        $reference = trim((string) ($input['transaction_reference'] ?? ''));
        if ($reference === '' || mb_strlen($reference) > 120) {
            throw new HrValidationException('Referensi transaksi wajib diisi (maksimal 120 karakter).', ['transaction_reference' => ['Isi nomor referensi transfer atau bukti bayar.']]);
        }
        $paidAmountRaw = $input['paid_amount'] ?? null;
        if ($paidAmountRaw === null || $paidAmountRaw === '' || !is_numeric($paidAmountRaw)) {
            throw new HrValidationException('Nominal pembayaran wajib berupa angka.', ['paid_amount' => ['Masukkan nominal pembayaran yang valid.']]);
        }
        $paidAmount = round((float) $paidAmountRaw, 2);
        if ($paidAmount <= 0) {
            throw new HrValidationException('Nominal pembayaran harus lebih dari nol.', ['paid_amount' => ['Nominal harus lebih dari 0.']]);
        }
        $note = trim((string) ($input['note'] ?? ''));
        if (mb_strlen($note) > 2000) {
            throw new HrValidationException('Catatan terlalu panjang (maksimal 2000 karakter).');
        }
        if (!is_array($proofUpload)) {
            throw new HrValidationException('Bukti pembayaran reimbursement wajib diunggah.', ['proof' => ['Unggah file bukti PDF, JPG, atau PNG.']]);
        }
        $inspection = $this->storage->inspect($proofUpload);

        $precheck = $this->first($this->connection->run(
            'SELECT s.id settlement_id, s.status, s.payable_to_employee, p.id payment_id, p.payment_status
             FROM hr_business_trip_settlements s
             LEFT JOIN hr_business_trip_reimbursement_payments p ON p.trip_id = s.trip_id
             WHERE s.trip_id = ? LIMIT 1',
            $tripId
        ));
        if ($precheck === null) {
            throw new HrConflictException('Settlement perjalanan dinas belum tersedia.');
        }
        if ((string) $precheck->status !== 'verified') {
            throw new HrConflictException('Hanya settlement berstatus verified yang dapat dicatat pembayaran reimbursement-nya.');
        }
        $payable = round((float) ($precheck->payable_to_employee ?? 0), 2);
        if ($payable <= 0) {
            throw new HrValidationException('Settlement ini tidak memiliki nominal reimbursement yang harus dibayarkan ke karyawan.');
        }
        if ((string) ($precheck->payment_status ?? 'unpaid') === 'paid') {
            throw new HrConflictException('Pembayaran reimbursement untuk perjalanan dinas ini sudah tercatat sebagai lunas.');
        }
        if (abs($paidAmount - $payable) > 0.01) {
            throw new HrValidationException(
                'Nominal pembayaran harus sesuai dengan nominal reimbursement settlement terverifikasi (Rp ' . number_format($payable, 0, ',', '.') . ').',
                ['paid_amount' => ['Nominal tidak sesuai nilai settlement terverifikasi.']]
            );
        }

        $stored = $this->storage->store($inspection);
        $now = date('Y-m-d H:i:s');

        try {
            $this->transactions->run(function () use ($actorId, $tripId, $paidAmount, $paidDate, $reference, $note, $stored, $now): void {
                $settlement = $this->first($this->connection->run(
                    'SELECT id, status, payable_to_employee FROM hr_business_trip_settlements WHERE trip_id = ? LIMIT 1 FOR UPDATE',
                    $tripId
                ));
                if ($settlement === null || (string) $settlement->status !== 'verified') {
                    throw new HrConflictException('Status settlement berubah; hanya settlement verified yang dapat dibayar.');
                }
                $payable = round((float) ($settlement->payable_to_employee ?? 0), 2);
                if ($payable <= 0 || abs($paidAmount - $payable) > 0.01) {
                    throw new HrConflictException('Nominal reimbursement settlement berubah; muat ulang sebelum mencatat pembayaran.');
                }

                $existing = $this->first($this->connection->run(
                    'SELECT * FROM hr_business_trip_reimbursement_payments WHERE trip_id = ? LIMIT 1 FOR UPDATE',
                    $tripId
                ));
                if ($existing !== null && (string) $existing->payment_status === 'paid') {
                    throw new HrConflictException('Pembayaran reimbursement untuk perjalanan dinas ini sudah tercatat.');
                }

                $data = [
                    'payment_status' => 'paid',
                    'paid_amount' => $paidAmount,
                    'paid_date' => $paidDate,
                    'transaction_reference' => $reference,
                    'proof_storage_path' => $stored['storage_path'],
                    'proof_sha256' => $stored['sha256'],
                    'proof_mime_type' => $stored['mime_type'],
                    'proof_extension' => $stored['extension'],
                    'proof_file_size' => $stored['file_size'],
                    'note' => $note !== '' ? $note : null,
                    'paid_by' => $actorId,
                    'paid_at' => $now,
                    'updated_at' => $now,
                ];
                if ($existing !== null) {
                    $this->connection->update('hr_business_trip_reimbursement_payments', $data, ['id' => (int) $existing->id]);
                } else {
                    $this->connection->insert('hr_business_trip_reimbursement_payments', array_merge([
                        'trip_id' => $tripId,
                        'settlement_id' => (int) $settlement->id,
                        'created_at' => $now,
                    ], $data));
                }

                $auditAfter = [
                    'trip_id' => $tripId,
                    'settlement_id' => (int) $settlement->id,
                    'payment_status' => 'paid',
                    'paid_amount' => $paidAmount,
                    'paid_date' => $paidDate,
                    'transaction_reference' => $reference,
                    'proof_sha256' => $stored['sha256'],
                    'proof_mime_type' => $stored['mime_type'],
                    'paid_by' => $actorId,
                    'paid_at' => $now,
                ];
                $this->connection->insert('hr_audit_logs', [
                    'actor_id' => $actorId,
                    'event_name' => 'hr.business_trip.reimbursement_paid',
                    'aggregate_type' => 'business_trip_reimbursement',
                    'aggregate_id' => $tripId,
                    'correlation_id' => null,
                    'before_payload' => json_encode(['payment_status' => 'unpaid'], JSON_UNESCAPED_UNICODE),
                    'after_payload' => json_encode($auditAfter, JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                ]);
                $commentBody = 'Pembayaran manual reimbursement dinas dicatat (Ref: ' . $reference . ', Tgl: ' . $paidDate . ', Nominal: Rp ' . number_format($paidAmount, 0, ',', '.') . ').';
                if ($note !== '') {
                    $commentBody .= ' Catatan: ' . $note;
                }
                $this->connection->insert('hr_business_trip_comments', [
                    'trip_id' => $tripId,
                    'settlement_id' => (int) $settlement->id,
                    'parent_comment_id' => null,
                    'actor_id' => $actorId,
                    'stage' => 'reimbursement',
                    'comment_type' => 'review_note',
                    'body' => $commentBody,
                    'created_at' => $now,
                ]);
            });
        } catch (\Throwable $exception) {
            try {
                $this->storage->delete($stored['storage_path']);
            } catch (\Throwable) {
                // Best-effort cleanup of orphan proof file.
            }
            throw $exception;
        }

        return $this->summaryForTrip($actorId, $tripId, true);
    }

    /** @return array{content:string,mime_type:string,filename:string} */
    public function readProof(int $actorId, int $tripId): array
    {
        $this->assertCanView($actorId);
        if ($tripId < 1) {
            throw new HrValidationException('Perjalanan dinas tidak valid.');
        }

        $row = $this->first($this->connection->run(
            'SELECT t.trip_number, p.proof_storage_path, p.proof_sha256, p.proof_mime_type, p.proof_extension, p.proof_file_size
             FROM hr_business_trip_reimbursement_payments p
             JOIN hr_business_trips t ON t.id = p.trip_id
             WHERE p.trip_id = ? AND p.payment_status = \'paid\' LIMIT 1',
            $tripId
        ));
        if ($row === null || empty($row->proof_storage_path)) {
            throw new HrValidationException('Bukti pembayaran reimbursement tidak ditemukan.');
        }

        $file = $this->storage->read([
            'storage_path' => (string) $row->proof_storage_path,
            'proof_sha256' => (string) ($row->proof_sha256 ?? ''),
            'proof_mime_type' => (string) ($row->proof_mime_type ?? ''),
            'proof_extension' => (string) ($row->proof_extension ?? ''),
            'proof_file_size' => (int) ($row->proof_file_size ?? 0),
        ]);

        $safeNumber = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($row->trip_number ?? ('TRIP-' . $tripId))) ?: ('TRIP-' . $tripId);
        return [
            'content' => $file['content'],
            'mime_type' => $file['mime_type'],
            'filename' => 'bukti-reimbursement-' . $safeNumber . '.' . $file['extension'],
        ];
    }

    public function canRecordPayment(int $actorId): bool
    {
        return $this->gate->allows($actorId, 'hrd.trip.reimbursement.pay');
    }

    private function assertCanView(int $actorId): void
    {
        if (!$this->gate->allows($actorId, 'hrd.trip.reimbursement.view')
            && !$this->gate->allows($actorId, 'hrd.trip.reimbursement.pay')) {
            throw new HrAuthorizationException('Anda tidak memiliki izin melihat pembayaran reimbursement perjalanan dinas.');
        }
    }

    /** @return array<string, mixed> */
    private function formatRow(object $row): array
    {
        $hasProof = !empty($row->proof_mime_type) && !empty($row->proof_extension) && (int) ($row->proof_file_size ?? 0) > 0;
        return [
            'trip_id' => (int) $row->trip_id,
            'trip_number' => (string) ($row->trip_number ?? ''),
            'trip_name' => (string) ($row->trip_name ?? ''),
            'destination' => (string) ($row->destination ?? ''),
            'start_date' => (string) ($row->start_date ?? ''),
            'end_date' => (string) ($row->end_date ?? ''),
            'employee_id' => (int) ($row->employee_id ?? 0),
            'employee_number' => (string) ($row->employee_number ?? ''),
            'employee_name' => (string) ($row->employee_name ?? ''),
            'settlement_id' => isset($row->settlement_id) ? (int) $row->settlement_id : null,
            'settlement_status' => (string) ($row->settlement_status ?? ''),
            'total_expense' => (float) ($row->total_expense ?? 0),
            'advance_amount' => (float) ($row->advance_amount ?? 0),
            'payable_to_employee' => (float) ($row->payable_to_employee ?? 0),
            'verified_at' => $row->verified_at ?? null,
            'payment_status' => (string) ($row->payment_status ?? 'unpaid'),
            'paid_amount' => (float) ($row->paid_amount ?? 0),
            'paid_date' => $row->paid_date ?? null,
            'transaction_reference' => $row->transaction_reference ?? null,
            'note' => $row->payment_note ?? null,
            'paid_by' => isset($row->paid_by) ? (int) $row->paid_by : null,
            'paid_by_name' => $row->paid_by_name ?? null,
            'paid_at' => $row->paid_at ?? null,
            'has_proof' => $hasProof,
            'proof_mime_type' => $hasProof ? (string) $row->proof_mime_type : null,
            'proof_file_size' => $hasProof ? (int) $row->proof_file_size : null,
        ];
    }

    private function date(string $value): ?string
    {
        $value = trim($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $value));
        return checkdate($month, $day, $year) ? $value : null;
    }

    private function first(mixed $rows): ?object
    {
        $row = is_array($rows) ? ($rows[0] ?? null) : null;
        return is_object($row) ? $row : (is_array($row) ? (object) $row : null);
    }
}
