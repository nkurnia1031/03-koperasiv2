@php
    $detail = $detail ?? [];
    $trip = $detail['trip'] ?? null;
    $employee = $detail['employee'] ?? null;
    $settlement = $detail['settlement'] ?? null;
    $reimbursementPayment = $detail['reimbursementPayment'] ?? null;
    $canViewReimbursementPayment = !empty($canViewReimbursementPayment);
    $canRecordReimbursementPayment = !empty($canRecordReimbursementPayment);
    $reimbursementStatus = (string) ($reimbursementPayment->payment_status ?? 'unpaid');
    $expenses = $detail['expenses'] ?? [];
    $defaults = $detail['defaults'] ?? [];
    $documents = $detail['documents'] ?? [];
    $comments = $detail['comments'] ?? [];
    $changes = $detail['changes'] ?? [];
    $settlementHistory = $detail['settlementHistory'] ?? [];
    $isManagement = (bool) ($isManagement ?? false);
    $detailError = $detailError ?? null;
    $tripId = (int) ($trip->id ?? 0);
    $tripStatus = (string) ($trip->status ?? '');
    $settlementStatus = (string) ($settlement->status ?? '');
    $statusLabels = ['submitted' => 'Menunggu pemeriksaan', 'verified' => 'Terverifikasi', 'returned' => 'Perlu perbaikan', 'settled' => 'Selesai', 'posted' => 'Diposting'];
    $settlementLabel = $statusLabels[$settlementStatus] ?? ($settlementStatus !== '' ? $settlementStatus : 'Belum diajukan');
    $statusTone = in_array($settlementStatus, ['verified', 'settled', 'posted'], true) ? 'success' : ($settlementStatus === 'returned' ? 'danger' : ($settlementStatus === 'submitted' ? 'warning' : 'neutral'));
    $moneyLabel = static fn (mixed $value): string => 'Rp ' . number_format((float) ($value ?? 0), 0, ',', '.');
    $dateLabel = static fn (mixed $value): string => $value ? date('d M Y', strtotime((string) $value)) : '-';
    $detailRoute = $isManagement ? 'HRD-BusinessTrip-Management-Detail' : 'HRD-BusinessTrip-Detail';
    $settlementRoute = $isManagement ? 'HRD-BusinessTrip-Management-Settlement' : 'HRD-BusinessTrip-Settlement-Detail';
    $backLabel = $isManagement ? 'Kembali ke management dinas' : 'Kembali ke detail dinas';
    $backRoute = $isManagement ? 'HRD-BusinessTrip-Management' : $detailRoute . '?id=' . $tripId;
    $documentRoute = $isManagement ? 'HRD-BusinessTrip-Management-Document-Download' : 'HRD-BusinessTrip-Document-Download';
    $canSubmit = !$isManagement && in_array($tripStatus, ['approved', 'ongoing', 'awaiting_settlement'], true) && in_array($settlementStatus, ['', 'returned'], true);
    $canEditExpenses = $isManagement && $settlement && in_array($settlementStatus, ['submitted', 'returned'], true);
    $canReview = $isManagement && $settlementStatus === 'submitted';
    $settlementTotal = (float) ($settlement->total_expense ?? 0);
    $advanceAmount = (float) ($settlement->advance_amount ?? $trip->advance_amount ?? 0);
    $payable = (float) ($settlement->payable_to_employee ?? max(0, $settlementTotal - $advanceAmount));
    $refundable = (float) ($settlement->refundable_by_employee ?? max(0, $advanceAmount - $settlementTotal));
    $canPayManualReimbursement = $isManagement && $canRecordReimbursementPayment && $settlementStatus === 'verified' && $payable > 0 && $reimbursementStatus !== 'paid';
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page bt-detail-page" data-page="business-trip-settlement" data-error="{{ $detailError ? '1' : '0' }}">
    @if($detailError)
        <div class="bt-page-header">
            <div><a class="bt-back-link" href="{{ $backRoute }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ $backLabel }}</a><h2>Settlement perjalanan dinas</h2><p class="text-muted mb-0">Data settlement yang diminta belum dapat ditampilkan.</p></div>
        </div>
        <div class="alert alert-warning" role="alert"><strong>{{ $detailError }}</strong><br><span>Periksa kembali tautan atau pilih perjalanan dari daftar.</span></div>
    @else
        <header class="bt-page-header">
            <div>
                <a class="bt-back-link" href="{{ $backRoute }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ $backLabel }}</a>
                <div class="bt-header-meta">Settlement perjalanan dinas · {{ $trip->trip_number ?? '-' }}</div>
                <h2>Expense summary</h2>
                <p class="bt-header-meta mb-0">{{ $trip->trip_name ?? $trip->purpose ?? 'Perjalanan dinas' }} · {{ $dateLabel($trip->start_date ?? null) }} sampai {{ $dateLabel($trip->end_date ?? null) }}</p>
            </div>
            <aside class="bt-next-action" id="settlementHeaderStatus" aria-label="Status settlement dan langkah berikutnya">
                <span class="bt-next-action-label">Status settlement</span>
                <strong><span class="bt-status bt-status-{{ $statusTone }}">{{ $settlementLabel }}</span></strong>
                <small>{{ $canReview ? 'Periksa total biaya dan catatan sebelum mencatat keputusan.' : ($canSubmit ? 'Isi biaya aktual, unggah bukti, lalu kirim untuk diperiksa.' : 'Riwayat settlement tetap tersedia untuk ditinjau.') }}</small>
                <div class="bt-actions">
                    <a class="btn btn-outline-info btn-sm" href="{{ $detailRoute }}?id={{ $tripId }}"><i class="fas fa-route mr-1" aria-hidden="true"></i>Lihat detail dinas</a>
                    @if($settlement)
                        <a class="btn btn-light btn-sm" href="{{ $isManagement ? 'HRD-BusinessTrip-Verification-PrintSettlement' : 'HRD-BusinessTrip-PrintSettlement' }}?id={{ $tripId }}" target="_blank" rel="noopener">Cetak</a>
                    @endif
                    <a class="btn btn-light border btn-sm" href="HRD-Guide-Detail?key=hrd-business-trip-reimburse"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan</a>
                </div>
            </aside>
        </header>

        <div id="businessTripSettlementMessage" class="alert d-none bt-message" role="status"></div>

        <section class="bt-panel mb-3" id="settlementMetrics">
            <div class="bt-panel-header"><div><h3>Ringkasan pembayaran</h3><p>Nominal dihitung dari expense yang tersimpan dan uang muka perjalanan. Reimbursement dinas dibayarkan terpisah dari slip payroll.</p></div><span class="bt-status bt-status-{{ $statusTone }}">{{ $settlementLabel }}</span></div>
            <div class="bt-panel-body"><div class="bt-metric-grid"><div class="bt-metric"><small>Total expense</small><strong>{{ $moneyLabel($settlementTotal) }}</strong></div><div class="bt-metric"><small>Uang muka</small><strong>{{ $moneyLabel($advanceAmount) }}</strong></div><div class="bt-metric"><small>{{ $payable > 0 ? 'Dibayar ke karyawan' : 'Dikembalikan ke kantor' }}</small><strong>{{ $moneyLabel($payable > 0 ? $payable : $refundable) }}</strong></div></div></div>
        </section>

        @if($settlementStatus === 'verified' && $payable > 0)
        <section class="bt-panel mb-3" id="tripReimbursementPaymentPanel">
            <div class="bt-panel-header">
                <div>
                    <h3>Pembayaran Manual Reimbursement Dinas</h3>
                    <p>Dicatat terpisah dari slip gaji (payroll) oleh Admin HRD atau Bendahara.</p>
                </div>
                <span class="bt-status {{ $reimbursementStatus === 'paid' ? 'bt-status-success' : 'bt-status-warning' }}">{{ $reimbursementStatus === 'paid' ? 'Sudah dibayar' : 'Belum dibayar' }}</span>
            </div>
            <div class="bt-panel-body">
                @if($reimbursementStatus === 'paid' && $reimbursementPayment)
                    <div class="bt-metric-grid mb-2">
                        <div class="bt-metric"><small>Nominal dibayar</small><strong>{{ $moneyLabel($reimbursementPayment->paid_amount) }}</strong></div>
                        <div class="bt-metric"><small>Tanggal bayar aktual</small><strong>{{ $dateLabel($reimbursementPayment->paid_date) }}</strong></div>
                        <div class="bt-metric"><small>Referensi transaksi</small><strong>{{ $reimbursementPayment->transaction_reference }}</strong></div>
                    </div>
                    <div class="small text-muted">
                        Dicatat oleh {{ $reimbursementPayment->paid_by_name ?? ('#' . (int) ($reimbursementPayment->paid_by ?? 0)) }} pada {{ $reimbursementPayment->paid_at ?? '-' }}.
                        @if(!empty($reimbursementPayment->note))
                            Catatan: {{ $reimbursementPayment->note }}
                        @endif
                    </div>
                    @if($isManagement && $canViewReimbursementPayment && !empty($reimbursementPayment->proof_mime_type))
                        <div class="mt-2">
                            <a class="btn btn-sm btn-outline-secondary" href="HRD-BusinessTrip-Reimbursement-Proof?trip_id={{ $tripId }}" target="_blank" rel="noopener">Lihat bukti pembayaran</a>
                        </div>
                    @endif
                @elseif($canPayManualReimbursement)
                    <form id="settlementReimbursementPayForm" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                        <input type="hidden" name="trip_id" value="{{ $tripId }}">
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="settlementPaidAmount">Nominal dibayar (Rp)</label>
                                <input type="number" class="form-control" id="settlementPaidAmount" name="paid_amount" step="0.01" value="{{ number_format($payable, 2, '.', '') }}" required readonly>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="settlementPaidDate">Tanggal pembayaran aktual</label>
                                <input type="date" class="form-control" id="settlementPaidDate" name="paid_date" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="settlementPaidRef">Referensi transaksi</label>
                                <input type="text" class="form-control" id="settlementPaidRef" name="transaction_reference" maxlength="120" required placeholder="No. transfer / kuitansi">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="settlementPaidProof">Bukti pembayaran (PDF / JPG / PNG)</label>
                                <input type="file" class="form-control-file" id="settlementPaidProof" name="proof" accept=".pdf,.jpg,.jpeg,.png" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="settlementPaidNote">Catatan (opsional)</label>
                                <input type="text" class="form-control" id="settlementPaidNote" name="note" maxlength="2000" placeholder="Keterangan tambahan">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-info btn-sm">Catat pembayaran reimbursement</button>
                    </form>
                @else
                    <div class="alert alert-light mb-0">Menunggu pencatatan pembayaran manual reimbursement dinas oleh Admin HRD atau Bendahara.</div>
                @endif
            </div>
        </section>
        @endif

        <div class="bt-content-grid" id="settlementWorkspace">
            <div>
                <section class="bt-panel mb-3" id="expense-summary">
                    <div class="bt-panel-header"><div><h3>Daftar biaya aktual</h3><p>Periksa jenis, tanggal, jumlah, dan total setiap biaya.</p></div><span class="text-muted small">{{ count($expenses) }} item</span></div>
                    <div class="bt-panel-body bt-table-wrap">
                        @if($expenses)
                            <table class="table table-hover table-sm w-100 bt-data-table" id="settlementExpenseTable"><thead class="thead-light"><tr><th>Biaya</th><th>Tanggal</th><th>Qty</th><th>Nominal/unit</th><th>Total</th><th>Status</th></tr></thead><tbody>
                            @foreach($expenses as $expense)
                                <tr>
                                    <td>
                                        <strong>{{ $expense->default_label ?? $expense->description ?? $expense->expense_type ?? 'Biaya lainnya' }}</strong>
                                        @if(!empty($expense->description) && ($expense->description !== ($expense->default_label ?? '')))
                                            <small class="d-block text-muted">{{ $expense->description }}</small>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">{{ $dateLabel($expense->occurred_on ?? null) }}</td>
                                    <td>{{ $expense->quantity ?? 0 }}</td>
                                    <td>{{ $moneyLabel($expense->unit_amount ?? 0) }}</td>
                                    <td class="text-nowrap">{{ $moneyLabel($expense->total_amount ?? ((float) ($expense->quantity ?? 0) * (float) ($expense->unit_amount ?? 0))) }}</td>
                                    <td>{{ $expense->approval_status ?? '-' }}</td>
                                </tr>
                            @endforeach
                            </tbody></table>
                        @else
                            <div class="alert alert-light mb-0">Belum ada biaya settlement. {{ $canSubmit ? 'Gunakan formulir di bawah untuk menambahkan biaya aktual.' : 'Biaya akan tampil setelah karyawan mengirim settlement.' }}</div>
                        @endif
                    </div>
                </section>

                @if($canSubmit)
                <section class="bt-panel mb-3" id="settlement-form">
                    <div class="bt-panel-header"><div><h3>{{ $settlementStatus === 'returned' ? 'Perbaiki settlement' : 'Kirim settlement' }}</h3><p>Masukkan biaya yang benar-benar terjadi. Pilih default expense untuk mengisi nominal acuan.</p></div></div>
                    <div class="bt-panel-body">
                        <form id="settlementForm" enctype="multipart/form-data">
                            <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="trip_id" value="{{ $tripId }}"><input type="hidden" name="expenses" id="settlementExpensesPayload">
                            <div id="settlementExpenseRows" class="bt-expense-list"></div>
                            <button class="btn btn-outline-info btn-sm mt-3" id="addExpense" type="button"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah biaya</button>
                            <div class="form-row mt-3"><div class="form-group col-md-6"><label for="settlementReason">Alasan pengajuan <span class="text-danger">*</span></label><textarea id="settlementReason" class="form-control" name="reason" rows="3" required>Pengajuan settlement perjalanan dinas</textarea></div><div class="form-group col-md-6"><label for="settlementDefense">Pembelaan atau catatan tambahan</label><textarea id="settlementDefense" class="form-control" name="defense" rows="3" placeholder="Opsional"></textarea></div></div>
                            <div class="form-group mb-3"><label for="settlementDocuments">Attachment bukti settlement</label><input id="settlementDocuments" class="form-control-file" type="file" name="settlement_documents[]" multiple accept=".pdf,.jpg,.jpeg,.png"><small class="form-text">PDF, JPG, atau PNG. Maksimal 5 MB per file.</small></div>
                            <button class="btn btn-info" type="submit"><i class="fas fa-paper-plane mr-1" aria-hidden="true"></i>Kirim settlement</button>
                        </form>
                    </div>
                </section>
                @endif

                @if($canEditExpenses)
                <section class="bt-panel mb-3" id="edit-expenses">
                    <div class="bt-panel-header"><div><h3>Koreksi expense</h3><p>Settlement submitted atau returned dapat dikoreksi. Koreksi wajib memiliki alasan.</p></div></div>
                    <div class="bt-panel-body"><form id="settlementEditForm"><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="trip_id" value="{{ $tripId }}"><div id="settlementEditRows" class="bt-expense-list"></div><div class="form-row mt-3"><div class="form-group col-md-6"><label for="expenseEditReason">Alasan perubahan <span class="text-danger">*</span></label><textarea id="expenseEditReason" class="form-control" name="reason" rows="3" required></textarea></div><div class="form-group col-md-6"><label for="expenseEditDefense">Pembelaan atau catatan tambahan</label><textarea id="expenseEditDefense" class="form-control" name="defense" rows="3"></textarea></div></div><button class="btn btn-info btn-sm" type="submit">Simpan koreksi expense</button></form></div>
                </section>
                @endif
            </div>

            <aside>
                <section class="bt-panel mb-3">
                    <div class="bt-panel-header"><div><h3>Acuan biaya</h3><p>Default expense aktif yang tersedia saat pengajuan.</p></div></div>
                    <div class="bt-panel-body">
                        @if($defaults)
                            <ul class="bt-policy-list">
                            @foreach($defaults as $default)
                                <li>
                                    <span>
                                        {{ $default->label ?? $default->code ?? 'Biaya' }}
                                        @if(!empty($default->role_code))
                                            <small class="d-block text-muted">{{ $default->role_code }}</small>
                                        @endif
                                    </span>
                                    <span>{{ $default->amount_idr === null ? 'Sesuai bukti' : $moneyLabel($default->amount_idr) }}<small class="d-block text-muted">{{ $default->booking_mode ?? 'Reimburse' }}</small></span>
                                </li>
                            @endforeach
                            </ul>
                        @else
                            <div class="alert alert-light mb-0">Belum ada default expense aktif.</div>
                        @endif
                    </div>
                </section>

                @if($canReview)
                <section class="bt-decision-box mb-3" id="settlement-decision">
                    <h3>Catat keputusan settlement</h3><p>Validasi setelah seluruh biaya, bukti, dan catatan diperiksa.</p>
                    <form id="settlementDecisionForm"><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="trip_id" value="{{ $tripId }}"><div class="form-group"><label for="settlementDecision">Hasil pemeriksaan</label><select id="settlementDecision" class="form-control" name="status" required><option value="approved">Validasi settlement</option><option value="returned">Kembalikan untuk perbaikan</option></select></div><div class="form-group"><label for="settlementDecisionReason">Alasan atau catatan review <span class="text-danger">*</span></label><textarea id="settlementDecisionReason" class="form-control" name="reason" rows="3" required placeholder="Jelaskan dasar keputusan."></textarea></div><div class="form-group"><label for="settlementDecisionDefense">Pembelaan atau catatan tambahan</label><textarea id="settlementDecisionDefense" class="form-control" name="defense" rows="2"></textarea></div><button class="btn btn-info btn-sm" type="submit">Simpan keputusan</button></form>
                </section>
                @endif

                <section class="bt-panel mb-3" id="settlement-documents">
                    <div class="bt-panel-header"><div><h3>Attachment</h3><p>Bukti yang tersimpan untuk perjalanan ini.</p></div></div>
                    <div class="bt-panel-body">
                        @if($documents)
                            <ul class="bt-attachment-list">
                            @foreach($documents as $document)
                                <li>
                                    <a href="{{ $documentRoute }}?id={{ (int) ($document->id ?? 0) }}" target="_blank" rel="noopener"><i class="fas fa-paperclip mr-1" aria-hidden="true"></i>{{ $document->original_name ?? $document->path ?? 'Dokumen' }}</a>
                                    <small class="d-block text-muted">{{ $document->kind ?? 'Lampiran' }}</small>
                                </li>
                            @endforeach
                            </ul>
                        @else
                            <div class="alert alert-light mb-0">Belum ada attachment.</div>
                        @endif
                    </div>
                </section>

                <section class="bt-panel mb-3" id="settlement-comments">
                    <div class="bt-panel-header"><div><h3>Comment history</h3><p>Alasan koreksi dan pembelaan tercatat sebagai histori.</p></div></div>
                    <div class="bt-panel-body">
                        <div id="settlementCommentEntries">
                        @if($comments)
                            <div class="bt-comment-list">
                            @foreach($comments as $comment)
                                <article class="bt-comment">
                                    <div class="bt-comment-head"><strong>{{ $comment->actor_name ?? 'Pengguna' }}</strong><small>{{ $comment->created_at ?? '-' }}</small></div>
                                    <p>{{ $comment->body ?? '-' }}</p>
                                </article>
                            @endforeach
                            </div>
                        @else
                            <div class="alert alert-light">Belum ada komentar.</div>
                        @endif
                        </div>
                        <form id="settlementCommentForm" class="mt-3">
                            <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="trip_id" value="{{ $tripId }}"><input type="hidden" name="type" value="{{ $isManagement ? 'review_note' : 'reply' }}">
                            <div class="form-group mb-2"><label for="settlementCommentBody">Tambah komentar</label><textarea id="settlementCommentBody" class="form-control" name="body" rows="3" required placeholder="Tulis klarifikasi atau pembelaan."></textarea></div>
                            <button class="btn btn-outline-info btn-sm" type="submit">Tambahkan komentar</button>
                        </form>
                    </div>
                </section>

                @if($settlementHistory)
                <section class="bt-panel mb-3">
                    <div class="bt-panel-header"><div><h3>Riwayat settlement</h3><p>Versi, status, dan pelaku perubahan.</p></div></div>
                    <div class="bt-panel-body">
                        <ul class="bt-timeline">
                        @foreach($settlementHistory as $history)
                            <li><strong>{{ $history->action ?? 'Perubahan settlement' }}</strong><small>{{ $history->actor_name ?? 'Pengguna' }} · {{ $history->created_at ?? '-' }}</small><p>{{ $history->status_after ?? '-' }} · {{ $moneyLabel($history->total_expense ?? 0) }}</p></li>
                        @endforeach
                        </ul>
                    </div>
                </section>
                @endif
                @if($changes)
                <section class="bt-panel mb-3">
                    <div class="bt-panel-header"><div><h3>Audit perubahan</h3><p>Perubahan perjalanan terkait settlement.</p></div></div>
                    <div class="bt-panel-body">
                        <ul class="bt-audit-list">
                        @foreach($changes as $change)
                            <li><strong>{{ $change->action ?? 'Perubahan' }}</strong><small class="d-block text-muted">{{ $change->actor_name ?? 'Pengguna' }} · {{ $change->created_at ?? '-' }}</small><span class="small">{{ $change->reason ?? '-' }}</span></li>
                        @endforeach
                        </ul>
                    </div>
                </section>
                @endif
            </aside>
        </div>
    @endif
</div>
@endsection

@section('js')
<script>
(function () {
    const page = document.querySelector('[data-page="business-trip-settlement"]');
    if (!page || page.dataset.error === '1') return;
    const csrf = @json($csrf);
    const defaults = @json($defaults);
    const existingExpenses = @json($expenses);
    const message = document.getElementById('businessTripSettlementMessage');
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    function show(type, text) { if (!message) return; message.className = 'alert alert-' + type + ' bt-message'; message.textContent = text; message.scrollIntoView({block: 'nearest'}); }
    async function send(url, options) { const response = await fetch(url, options); const payload = await response.json(); if (!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.'); return payload; }
    function formData(form) { const data = new FormData(form); if (!data.get('_hrd_csrf')) data.set('_hrd_csrf', csrf); return data; }
    function defaultOptions() { return '<option value="">Biaya lainnya</option>' + defaults.map(item => '<option value="' + Number(item.id) + '" data-code="' + escapeHtml(item.code) + '" data-amount="' + escapeHtml(item.amount_idr ?? '') + '" data-booking="' + escapeHtml(item.booking_mode || 'self_reimburse') + '">' + escapeHtml(item.label || item.code) + '</option>').join(''); }
    function expenseRow(target, item = {}, edit = false) {
        const row = document.createElement('div');
        row.className = 'bt-expense-row ' + (edit ? 'edit-expense-row' : 'entry-expense-row');
        const prefix = edit ? 'edit-' : '';
        const select = edit ? '<input type="hidden" class="edit-expense-default" value="' + Number(item.default_id || 0) + '"><input type="hidden" class="edit-expense-code" value="' + escapeHtml(item.default_code || item.expense_type || 'other') + '"><input class="form-control form-control-sm edit-expense-description" value="' + escapeHtml(item.description || item.expense_type || '') + '">' : '<select class="form-control form-control-sm expense-default">' + defaultOptions() + '</select><input class="form-control form-control-sm mt-2 expense-description" value="' + escapeHtml(item.description || '') + '" placeholder="Keterangan tambahan">';
        row.innerHTML = '<div class="bt-expense-row-grid"><div><label>' + (edit ? 'Keterangan' : 'Jenis biaya') + '</label>' + select + '</div><div><label>Tanggal</label><input class="form-control form-control-sm ' + prefix + 'expense-date" type="date" value="' + escapeHtml(item.occurred_on || '') + '" required></div><div><label>Qty</label><input class="form-control form-control-sm ' + prefix + 'expense-qty" type="number" min="0.01" step="0.01" value="' + escapeHtml(item.quantity || 1) + '" required></div><div><label>Nominal/unit</label><input class="form-control form-control-sm ' + prefix + 'expense-amount" type="number" min="0" step="0.01" value="' + escapeHtml(item.unit_amount || 0) + '" required></div><div><label>Mode</label><select class="form-control form-control-sm ' + prefix + 'expense-booking"><option value="self_reimburse">Reimburse</option><option value="office">Dipesan kantor</option><option value="on_the_spot">On the spot</option></select></div><div class="bt-expense-total">Total: <span>Rp 0</span></div><div class="bt-expense-remove"><button class="btn btn-sm btn-outline-danger remove-expense" type="button">Hapus</button></div></div>';
        row.querySelector('.' + prefix + 'expense-booking').value = item.booking_mode || 'self_reimburse';
        row.querySelector('.' + prefix + 'expense-qty').addEventListener('input', () => recalculate(row, prefix));
        row.querySelector('.' + prefix + 'expense-amount').addEventListener('input', () => recalculate(row, prefix));
        row.querySelector('.remove-expense').addEventListener('click', () => row.remove());
        if (!edit) {
            const selector = row.querySelector('.expense-default');
            selector.value = item.default_id || '';
            selector.addEventListener('change', event => { const option = event.target.selectedOptions[0]; row.querySelector('.expense-amount').value = option.dataset.amount || 0; row.querySelector('.expense-booking').value = option.dataset.booking || 'self_reimburse'; if (!row.querySelector('.expense-description').value) row.querySelector('.expense-description').value = option.textContent; recalculate(row, ''); });
        }
        target.appendChild(row); recalculate(row, prefix); return row;
    }
    function recalculate(row, prefix) { const total = Number(row.querySelector('.' + prefix + 'expense-qty').value || 0) * Number(row.querySelector('.' + prefix + 'expense-amount').value || 0); row.querySelector('.bt-expense-total span').textContent = 'Rp ' + total.toLocaleString('id-ID'); }
    function collectExpenses(selector, edit = false) { return Array.from(document.querySelectorAll(selector)).map(row => ({default_id: edit ? row.querySelector('.edit-expense-default')?.value || null : row.querySelector('.expense-default')?.value || null, default_code: edit ? row.querySelector('.edit-expense-code')?.value || null : row.querySelector('.expense-default')?.selectedOptions[0]?.dataset.code || null, expense_type: edit ? row.querySelector('.edit-expense-code')?.value || 'other' : row.querySelector('.expense-default')?.selectedOptions[0]?.dataset.code || 'other', description: edit ? row.querySelector('.edit-expense-description')?.value || '' : row.querySelector('.expense-description')?.value || '', occurred_on: row.querySelector('.' + (edit ? 'edit-' : '') + 'expense-date')?.value, quantity: row.querySelector('.' + (edit ? 'edit-' : '') + 'expense-qty')?.value, unit_amount: row.querySelector('.' + (edit ? 'edit-' : '') + 'expense-amount')?.value, booking_mode: row.querySelector('.' + (edit ? 'edit-' : '') + 'expense-booking')?.value || 'self_reimburse'})); }

    if (window.jQuery && $.fn.dataTable) {
        KjHrisUi.initDataTable('.bt-data-table', {responsive: true, pageLength: 10, order: [], language: {search: 'Cari:', lengthMenu: 'Tampilkan _MENU_', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data', zeroRecords: 'Data tidak ditemukan', paginate: {previous: 'Sebelumnya', next: 'Berikutnya'}}});
    }

    let currentExpenses = existingExpenses;
    function renderExpenseInputs() {
        const entryRows = document.getElementById('settlementExpenseRows');
        if (entryRows) (currentExpenses.length ? currentExpenses : [{}]).forEach(item => expenseRow(entryRows, item));
        const editRows = document.getElementById('settlementEditRows');
        if (editRows) currentExpenses.forEach(item => expenseRow(editRows, item, true));
    }
    renderExpenseInputs();
    document.addEventListener('click', event => {
        if (event.target.closest('#addExpense')) {
            const entryRows = document.getElementById('settlementExpenseRows');
            if (entryRows) expenseRow(entryRows);
        }
    });

    async function refreshSettlement(messageText, refreshCommentsOnly = false) {
        try {
            if (refreshCommentsOnly) {
                await KjHrisUi.refreshFragment('#settlementCommentEntries');
            } else {
                await KjHrisUi.refreshFragments(['#settlementHeaderStatus', '#settlementMetrics', '#settlementWorkspace']);
                renderExpenseInputs();
            }
            show('success', messageText);
        } catch (error) {
            show('warning', 'Perubahan tersimpan. ' + error.message);
        }
    }
    document.addEventListener('submit', async event => {
        const form = event.target.closest('#settlementForm, #settlementEditForm, #settlementDecisionForm, #settlementCommentForm, #settlementReimbursementPayForm');
        if (!form) return;
        event.preventDefault();
        if (!form.checkValidity()) { form.classList.add('was-validated'); return; }
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            let url;
            const values = formData(form);
            let successMessage;
            if (form.id === 'settlementForm') {
                currentExpenses = collectExpenses('#settlementExpenseRows .entry-expense-row');
                values.set('expenses', JSON.stringify(currentExpenses));
                url = 'HRD-BusinessTrip-Settlement';
                successMessage = 'Settlement berhasil dikirim untuk pemeriksaan.';
            } else if (form.id === 'settlementEditForm') {
                currentExpenses = collectExpenses('#settlementEditRows .edit-expense-row', true);
                values.set('expenses', JSON.stringify(currentExpenses));
                url = 'HRD-BusinessTrip-Expense-Edit';
                successMessage = 'Koreksi biaya tersimpan dan tercatat di audit.';
            } else if (form.id === 'settlementDecisionForm') {
                values.set('status', form.querySelector('[name="status"]').value);
                url = 'HRD-BusinessTrip-Verification-Verify';
                successMessage = 'Keputusan settlement tersimpan di comment history.';
            } else if (form.id === 'settlementReimbursementPayForm') {
                url = 'HRD-BusinessTrip-Reimbursement-Pay';
                successMessage = 'Pembayaran manual reimbursement dinas berhasil dicatat.';
            } else {
                url = @json($isManagement) ? 'HRD-BusinessTrip-Comment' : 'HRD-BusinessTrip-Self-Comment';
                successMessage = 'Komentar berhasil disimpan di comment history.';
            }
            const result = await send(url, {method: 'POST', body: values, headers: {Accept: 'application/json'}});
            if (form.id === 'settlementReimbursementPayForm') {
                show('success', result.message || successMessage);
                window.setTimeout(() => window.location.reload(), 600);
                return;
            }
            await refreshSettlement(result.message || successMessage, form.id === 'settlementCommentForm');
        } catch (error) {
            show('danger', error.message);
            button.disabled = false;
        }
    });
}());
</script>
@endsection
