@php
    $reimbursements = $reimbursements ?? [];
    $statusFilter = $statusFilter ?? '';
    $canRecordPayment = !empty($canRecordPayment);
    $csrf = $csrf ?? (new \app\HRD\Support\CsrfGuard())->token();
    $moneyLabel = static fn (mixed $value): string => 'Rp ' . number_format((float) ($value ?? 0), 0, ',', '.');
    $dateLabel = static fn (mixed $value): string => $value ? date('d M Y', strtotime((string) $value)) : '-';
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page" data-page="business-trip-reimbursements">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <span class="text-uppercase text-info small font-weight-bold">HRD / Perjalanan Dinas</span>
            <h2 class="mb-1">Pembayaran Reimbursement Dinas</h2>
            <p class="text-muted mb-0">
                Reimbursement perjalanan dinas dibayarkan terpisah dari slip payroll setelah settlement terverifikasi.
                @if(!$canRecordPayment)
                    <span class="badge badge-light border ml-1">Mode baca (read-only)</span>
                @endif
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap:.5rem;">
            <a class="btn btn-light border btn-sm" href="HRD-Guide-Detail?key=hrd-business-trip-reimburse"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Dinas &amp; Reimburse</a>
            <a class="btn btn-outline-info btn-sm" href="HRD-BusinessTrip-Management"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Management Dinas</a>
        </div>
    </div>

    <div id="tripReimbursementMessage" class="alert d-none" role="alert" aria-live="polite"></div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="HRD-BusinessTrip-Reimbursements" class="form-inline">
                <label class="mr-2" for="reimbursementStatusFilter">Status pembayaran:</label>
                <select id="reimbursementStatusFilter" name="payment_status" class="form-control form-control-sm mr-2">
                    <option value="" {{ $statusFilter === '' ? 'selected' : '' }}>Semua settlement verified</option>
                    <option value="unpaid" {{ $statusFilter === 'unpaid' ? 'selected' : '' }}>Belum dibayar</option>
                    <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>Sudah dibayar</option>
                </select>
                <button type="submit" class="btn btn-sm btn-info">Tampilkan</button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <strong>Daftar Reimbursement Terverifikasi</strong>
                <div class="small text-muted">Pembayaran dapat dicatat oleh Bendahara atau akun yang diberi hak catat pembayaran. Pimpinan dan Auditor melihat status serta bukti secara read-only sesuai hak akses.</div>
            </div>
            <span class="badge badge-light">{{ count($reimbursements) }} data</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 w-100" id="tripReimbursementsTable">
                <thead class="thead-light">
                    <tr>
                        <th>Perjalanan</th>
                        <th>Karyawan</th>
                        <th class="text-right">Reimbursement</th>
                        <th>Status Bayar</th>
                        <th>Tanggal &amp; Referensi</th>
                        <th>Dicatat Oleh</th>
                        <th>Bukti</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($reimbursements as $row)
                    @php $isPaid = ($row['payment_status'] ?? 'unpaid') === 'paid'; @endphp
                    <tr data-trip-id="{{ (int) $row['trip_id'] }}">
                        <td>
                            <strong>{{ $row['trip_number'] }}</strong>
                            <div class="small text-muted">{{ $row['trip_name'] ?: $row['destination'] }}</div>
                        </td>
                        <td>
                            <strong>{{ $row['employee_name'] }}</strong>
                            <div class="small text-muted">{{ $row['employee_number'] }}</div>
                        </td>
                        <td class="text-right text-nowrap"><strong>{{ $moneyLabel($row['payable_to_employee']) }}</strong></td>
                        <td>
                            <span class="badge {{ $isPaid ? 'badge-success' : 'badge-warning' }}">{{ $isPaid ? 'Sudah dibayar' : 'Belum dibayar' }}</span>
                        </td>
                        <td>
                            @if($isPaid)
                                <div class="text-nowrap">{{ $dateLabel($row['paid_date']) }}</div>
                                <div class="small text-muted">Ref: {{ $row['transaction_reference'] }}</div>
                            @else
                                <span class="text-muted">Menunggu pencatatan</span>
                            @endif
                        </td>
                        <td>
                            @if($isPaid)
                                <div>{{ $row['paid_by_name'] ?: ('#' . (int) $row['paid_by']) }}</div>
                                <div class="small text-muted">{{ $row['paid_at'] }}</div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($isPaid && !empty($row['has_proof']))
                                <a class="btn btn-sm btn-outline-secondary" href="HRD-BusinessTrip-Reimbursement-Proof?trip_id={{ (int) $row['trip_id'] }}" target="_blank" rel="noopener">Lihat bukti</a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @if(!$isPaid && $canRecordPayment)
                                <button type="button" class="btn btn-sm btn-info record-trip-reimbursement" data-trip-id="{{ (int) $row['trip_id'] }}" data-trip-number="{{ $row['trip_number'] }}" data-employee="{{ $row['employee_name'] }}" data-amount="{{ number_format((float) $row['payable_to_employee'], 2, '.', '') }}">Catat pembayaran</button>
                            @else
                                <span class="text-muted small">{{ $isPaid ? 'Lunas' : 'Read-only' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada settlement perjalanan dinas terverifikasi dengan nominal reimbursement.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('modal')
@if($canRecordPayment)
<div class="modal fade" id="recordReimbursementModal" tabindex="-1" role="dialog" aria-labelledby="recordReimbursementTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <form class="modal-content" id="recordReimbursementForm" enctype="multipart/form-data" novalidate>
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="recordReimbursementTitle">Catat Pembayaran Reimbursement Dinas</h5>
                    <div class="small text-muted" id="recordReimbursementContext"></div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                <input type="hidden" name="trip_id" id="reimbursementTripId" value="">
                <div id="recordReimbursementError" class="alert alert-danger d-none" role="alert"></div>
                <div class="form-group">
                    <label for="reimbursementPaidAmount">Nominal dibayar (Rp)</label>
                    <input type="number" class="form-control" id="reimbursementPaidAmount" name="paid_amount" step="0.01" min="0.01" required readonly>
                    <small class="form-text text-muted">Nominal mengikuti hasil settlement yang telah diverifikasi.</small>
                </div>
                <div class="form-group">
                    <label for="reimbursementPaidDate">Tanggal pembayaran aktual</label>
                    <input type="date" class="form-control" id="reimbursementPaidDate" name="paid_date" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="form-group">
                    <label for="reimbursementRef">Referensi transaksi</label>
                    <input type="text" class="form-control" id="reimbursementRef" name="transaction_reference" maxlength="120" required placeholder="misal: TRF-BCA-20260807-001">
                </div>
                <div class="form-group">
                    <label for="reimbursementProof">Bukti pembayaran (PDF / JPG / PNG)</label>
                    <input type="file" class="form-control-file" id="reimbursementProof" name="proof" accept=".pdf,.jpg,.jpeg,.png" required>
                    <small class="form-text text-muted">File disimpan di penyimpanan aplikasi terlindungi (maksimal 10 MB).</small>
                </div>
                <div class="form-group mb-0">
                    <label for="reimbursementNote">Catatan (opsional)</label>
                    <textarea class="form-control" id="reimbursementNote" name="note" rows="2" maxlength="2000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info" id="recordReimbursementSubmit">Simpan pembayaran</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@section('js')
<script>
(function(){
    const form = document.getElementById('recordReimbursementForm');
    const errorBox = document.getElementById('recordReimbursementError');
    const pageMessage = document.getElementById('tripReimbursementMessage');
    function show(type, text) {
        if (!pageMessage) return;
        pageMessage.className = 'alert alert-' + type;
        pageMessage.textContent = text;
        pageMessage.classList.remove('d-none');
    }
    document.addEventListener('click', function(event) {
        const button = event.target.closest('.record-trip-reimbursement');
        if (!button || !form) return;
        errorBox.classList.add('d-none');
        errorBox.textContent = '';
        form.reset();
        document.getElementById('reimbursementTripId').value = button.dataset.tripId || '';
        document.getElementById('reimbursementPaidAmount').value = button.dataset.amount || '';
        document.getElementById('reimbursementPaidDate').value = @json(date('Y-m-d'));
        document.getElementById('recordReimbursementContext').textContent = (button.dataset.tripNumber || '') + ' · ' + (button.dataset.employee || '');
        if (window.jQuery) $('#recordReimbursementModal').modal('show');
    });
    if (form) {
        form.addEventListener('submit', async function(event) {
            event.preventDefault();
            errorBox.classList.add('d-none');
            const submit = document.getElementById('recordReimbursementSubmit');
            submit.disabled = true;
            try {
                const response = await fetch('HRD-BusinessTrip-Reimbursement-Pay', {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' }
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || !payload.status) {
                    throw new Error(payload.message || 'Pembayaran reimbursement belum dapat disimpan.');
                }
                if (window.jQuery) $('#recordReimbursementModal').modal('hide');
                show('success', payload.message || 'Pembayaran manual reimbursement dinas berhasil dicatat.');
                window.setTimeout(() => window.location.reload(), 600);
            } catch (error) {
                errorBox.textContent = error.message;
                errorBox.classList.remove('d-none');
            } finally {
                submit.disabled = false;
            }
        });
    }
}());
</script>
@endsection
