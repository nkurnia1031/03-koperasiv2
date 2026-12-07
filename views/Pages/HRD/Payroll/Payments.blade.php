@php
    use app\HRD\Support\CsrfGuard;
    $csrf = $csrf ?? (new CsrfGuard())->token();
    $periods = $periods ?? [];
    $rows = $rows ?? [];
    $selectedPeriod = $selectedPeriod ?? $period ?? null;
    $paidCount = (int) ($paidCount ?? 0);
    $unpaidCount = (int) ($unpaidCount ?? 0);
    $settlementDueCount = (int) ($settlementDueCount ?? 0);
    $slipCount = (int) ($selectedPeriod->slip_count ?? count($rows));
    $periodId = (int) ($periodId ?? ($selectedPeriod->id ?? 0));
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page payroll-payments-page">
    <header class="d-flex flex-wrap justify-content-between align-items-start mb-3">
        <div class="pr-md-3">
            <span class="text-uppercase text-info small font-weight-bold">Payroll · Pembayaran &amp; Settlement</span>
            <h2 class="mb-1">Pembayaran Payroll</h2>
            <p class="text-muted mb-0">Lihat slip final, catat pembayaran manual beserta bukti transfer, dan selesaikan selisih revisi pada periode yang sama.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-3 mt-md-0">
            @if(!empty($canPrepare))
                <a class="btn btn-light mr-2 mb-2" href="HRD-Payroll"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Payroll</a>
            @endif
            @if(!empty($canViewSlips) && $selectedPeriod)
                <a class="btn btn-outline-info mr-2 mb-2" href="HRD-Payroll-Slip?period_id={{ $periodId }}"><i class="fas fa-file-invoice-dollar mr-1" aria-hidden="true"></i>Lihat Slip</a>
            @endif
            @if(!empty($canExport) && $selectedPeriod)
                <div class="d-flex flex-wrap align-items-center" aria-label="Ekspor transfer belum dibayar">
                    <a class="btn btn-outline-primary mr-2 mb-2" href="HRD-Payroll-Transfer-Export?period_id={{ $periodId }}&amp;format=csv"><i class="fas fa-file-csv mr-1" aria-hidden="true"></i>Unduh CSV</a>
                    <a class="btn btn-primary mb-2" href="HRD-Payroll-Transfer-Export?period_id={{ $periodId }}&amp;format=xlsx"><i class="fas fa-file-excel mr-1" aria-hidden="true"></i>Unduh XLSX</a>
                </div>
            @endif
        </div>
    </header>

    @include('Pages.HRD.Payroll.Partials.WorkflowStepper', [
        'activeStep' => 5,
        'periodId' => $periodId > 0 ? $periodId : null,
        'guideKey' => 'hrd-payroll-workflow',
        'guideLabel' => 'Panduan Alur Payroll',
        'stepperPermissions' => $stepperPermissions ?? [],
        'hint' => 'Unduh daftar transfer untuk slip yang belum dibayar, lalu catat tanggal transfer, referensi bank, dan unggah bukti pembayaran per pegawai.',
    ])

    <div id="payrollPaymentMessage" class="alert d-none" role="alert" aria-live="polite" tabindex="-1"></div>

    @if(empty($canRecord))
        <div class="alert alert-info" role="status">Mode baca. Status dan bukti pembayaran dapat dilihat; pencatatan serta ekspor rekening hanya tersedia bagi Bendahara berizin.</div>
    @endif

    <section class="card shadow-sm border-0 mb-4" aria-labelledby="paymentPeriodTitle">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-end">
                <form method="get" action="HRD-Payroll-Payments" class="form-row align-items-end mb-0">
                    <div class="form-group col-12 col-md-auto mb-2">
                        <label for="paymentPeriod">Periode dengan slip final</label>
                        <select class="form-control" name="period_id" id="paymentPeriod" required>
                            @foreach($periods as $payrollPeriod)
                                <option value="{{ (int) $payrollPeriod->id }}" {{ (int) $payrollPeriod->id === $periodId ? 'selected' : '' }}>
                                    {{ $payrollPeriod->code }} · {{ $payrollPeriod->start_date }}–{{ $payrollPeriod->end_date }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-12 col-md-auto mb-2">
                        <button class="btn btn-outline-secondary" type="submit">Tampilkan</button>
                    </div>
                </form>
                @if($selectedPeriod)
                    <div class="d-flex flex-wrap align-items-center mb-2">
                        <strong id="paymentPeriodTitle" class="mr-2">{{ $selectedPeriod->code }}</strong>
                        <span class="badge badge-{{ (string) ($selectedPeriod->status ?? '') === 'finalized' ? 'success' : 'warning' }}">
                            {{ (string) ($selectedPeriod->status ?? '') === 'finalized' ? 'Revisi final aktif' : 'Revisi sedang diproses' }}
                        </span>
                    </div>
                @endif
            </div>

            @if($selectedPeriod)
                <div class="kj-payment-kpi-grid" aria-label="Ringkasan status pembayaran periode">
                    <div class="kj-payment-kpi">
                        <span class="kj-payment-kpi__label">Total Slip Final</span>
                        <span class="kj-payment-kpi__value">{{ $slipCount }} slip</span>
                    </div>
                    <div class="kj-payment-kpi kj-payment-kpi--success">
                        <span class="kj-payment-kpi__label">Sudah Dibayar</span>
                        <span class="kj-payment-kpi__value">{{ $paidCount }} dibayar</span>
                    </div>
                    <div class="kj-payment-kpi kj-payment-kpi--warning">
                        <span class="kj-payment-kpi__label">Belum Dibayar</span>
                        <span class="kj-payment-kpi__value">{{ $unpaidCount }} belum dibayar</span>
                    </div>
                    <div class="kj-payment-kpi kj-payment-kpi--info">
                        <span class="kj-payment-kpi__label">Selisih / Settlement</span>
                        <span class="kj-payment-kpi__value">{{ $settlementDueCount }} perlu diselesaikan</span>
                    </div>
                </div>
                <p class="small text-muted mt-3 mb-0">
                    Ekspor hanya berisi slip dengan status belum dibayar. Data rekening ditambahkan ke file hanya setelah pemeriksaan izin Bendahara.
                    @include('Pages.HRD.Payroll.Partials.HelpTip', [
                        'label' => 'Ekspor daftar transfer bank',
                        'text' => 'File CSV/XLSX hanya memuat pegawai berstatus Belum dibayar untuk mencegah transfer ganda. Nomor rekening hanya disertakan bagi Bendahara yang berizin.',
                    ])
                </p>
            @endif
        </div>
    </section>

    @if(!$selectedPeriod)
        <div class="card border-0 shadow-sm"><div class="card-body text-center py-5"><h3 class="h5">Belum ada payroll final</h3><p class="text-muted mb-0">Daftar pembayaran muncul setelah satu periode payroll difinalkan.</p></div></div>
    @elseif($rows === [])
        <div class="card border-0 shadow-sm"><div class="card-body text-center py-5"><h3 class="h5">Belum ada slip pada periode ini</h3><p class="text-muted mb-0">Periode final ini belum memiliki slip pembayaran.</p></div></div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <div class="d-flex align-items-center mb-1">
                        <h3 class="h5 mb-0">Pembayaran dan selisih per pegawai</h3>
                        @include('Pages.HRD.Payroll.Partials.HelpTip', [
                            'label' => 'Pembayaran manual dan settlement selisih',
                            'text' => 'Pencatatan pembayaran menyimpan bukti transfer secara terpisah dari slip final. Jika ada revisi di periode yang sama setelah dibayar, selisihnya diselesaikan lewat transaksi tambahan atau refund.',
                        ])
                    </div>
                    <p class="small text-muted mb-0">Revisi payroll dan settlement tersimpan sebagai riwayat terpisah.</p>
                </div>
                <span class="badge badge-light mt-2 mt-md-0">Revisi {{ (int) ($selectedPeriod->revision_no ?? 0) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 w-100 payroll-payment-table">
                    <caption class="sr-only">Status pembayaran slip payroll periode {{ $selectedPeriod->code }}</caption>
                    <thead class="thead-light">
                        <tr>
                            <th scope="col">Pegawai</th>
                            <th scope="col">Net Slip</th>
                            <th scope="col">Status</th>
                            <th scope="col">Settlement &amp; Riwayat</th>
                            <th scope="col">Tanggal Transfer</th>
                            <th scope="col">Referensi</th>
                            <th scope="col">Bukti</th>
                            @if(!empty($canRecord))<th scope="col">Catat Status</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $row)
                        @php
                            $status = (string) ($row->payment_status ?? 'unpaid');
                            $statusClass = $status === 'paid' ? 'success' : ($status === 'not_due' ? 'secondary' : 'warning');
                            $settlementStatus = (string) ($row->settlement_status ?? 'unpaid');
                            $settlementDue = (float) ($row->settlement_due_amount ?? 0);
                            $periodFinalized = (string) ($selectedPeriod->status ?? '') === 'finalized';
                            $canSettle = !empty($canRecord) && $periodFinalized
                                && (int) ($row->base_payment_count ?? 0) > 0
                                && in_array($settlementStatus, ['additional_due', 'refund_due'], true);
                            $settlementLabel = $settlementStatus === 'additional_due' ? 'Tambahan harus dibayar'
                                : ($settlementStatus === 'refund_due' ? 'Refund harus dikembalikan'
                                : ($settlementStatus === 'settled' ? 'Selisih lunas'
                                : ($settlementStatus === 'not_due' ? 'Tidak ada transfer' : 'Menunggu pembayaran dasar')));
                        @endphp
                        <tr data-payment-row data-slip-id="{{ (int) $row->slip_id }}">
                            <td><strong>{{ $row->employee_name ?: 'Pegawai' }}</strong><div class="small text-muted">{{ $row->employee_number ?: '—' }}</div></td>
                            <td class="text-nowrap font-weight-bold">Rp {{ number_format((float) $row->net, 2, ',', '.') }}</td>
                            <td data-payment-status><span class="badge badge-{{ $statusClass }}">{{ $status === 'paid' ? 'Sudah dibayar' : ($status === 'not_due' ? 'Tidak ada transfer' : 'Belum dibayar') }}</span>
                                @if($status === 'paid' && !empty($row->paid_revision) && (int) $row->paid_revision !== (int) $row->revision_no)<div class="small text-muted mt-1">Dibayar pada revisi {{ (int) $row->paid_revision }}</div>@endif
                            </td>
                            <td>
                                <strong>{{ $settlementLabel }}</strong>
                                @if($settlementStatus === 'additional_due' || $settlementStatus === 'refund_due')
                                    <div class="small">Rp {{ number_format(abs($settlementDue), 2, ',', '.') }} tersisa</div>
                                @else
                                    <div class="small text-muted">Aktual dibayar Rp {{ number_format((float) ($row->actual_net_paid ?? 0), 2, ',', '.') }}</div>
                                @endif
                                @if(!empty($row->settlement_movements))
                                    <details class="small mt-2">
                                        <summary>Riwayat {{ count($row->settlement_movements) }} transaksi</summary>
                                        <ul class="pl-3 mb-0 mt-1">
                                            @foreach($row->settlement_movements as $movement)
                                                <li>
                                                    {{ $movement->movement_type === 'refund' ? 'Refund' : 'Tambahan' }} Rp {{ number_format((float) $movement->amount, 2, ',', '.') }}
                                                    · {{ $movement->actual_date }} · {{ $movement->transaction_reference }}
                                                    @if(!empty($canViewProof))<a href="HRD-Payroll-Payment-Settlement-Proof?id={{ (int) $movement->id }}">Bukti</a>@endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $row->actual_payment_date ?: '—' }}</td>
                            <td class="text-break">{{ $row->transaction_reference ?: '—' }}</td>
                            <td data-payment-proof>
                                @if($status === 'paid' && !empty($row->payment_record_id) && !empty($canViewProof))
                                    <a class="btn btn-sm btn-outline-secondary" href="HRD-Payroll-Payment-Proof?id={{ (int) $row->payment_record_id }}">Unduh bukti</a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            @if(!empty($canRecord))
                                <td class="payroll-payment-action">
                                    @if(!$periodFinalized)
                                        <span class="small text-muted">Pencatatan ditahan sampai revisi terbaru difinalkan.</span>
                                    @elseif($status === 'paid')
                                        <span class="small text-muted d-block mb-2">Pembayaran dasar tersimpan.</span>
                                    @elseif($status === 'not_due')
                                        <span class="small text-muted">Tidak perlu transfer.</span>
                                    @else
                                        <form class="payroll-payment-form" data-payment-form enctype="multipart/form-data" novalidate>
                                            <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                                            <input type="hidden" name="period_id" value="{{ $periodId }}">
                                            <input type="hidden" name="slip_id" value="{{ (int) $row->slip_id }}">
                                            <input type="hidden" name="idempotency_key" value="{{ bin2hex(random_bytes(32)) }}">
                                            <div class="form-group mb-2">
                                                <label class="small font-weight-bold mb-1" for="paymentStatus{{ (int) $row->slip_id }}">Status pembayaran</label>
                                                <select class="form-control form-control-sm" id="paymentStatus{{ (int) $row->slip_id }}" name="status" data-payment-state aria-describedby="paymentStatusError{{ (int) $row->slip_id }}" required>
                                                    <option value="unpaid" selected>Belum dibayar</option>
                                                    <option value="paid">Sudah dibayar</option>
                                                </select>
                                                <div class="invalid-feedback" id="paymentStatusError{{ (int) $row->slip_id }}" data-error-for="status"></div>
                                            </div>
                                            <div class="paid-fields d-none" data-paid-fields>
                                                <div class="form-row">
                                                    <div class="form-group col-sm-6 mb-2">
                                                        <label class="small mb-1" for="paymentAmount{{ (int) $row->slip_id }}">Nominal dibayar</label>
                                                        <input class="form-control form-control-sm" id="paymentAmount{{ (int) $row->slip_id }}" type="number" name="amount" min="0.01" step="0.01" value="{{ number_format((float) $row->net, 2, '.', '') }}" aria-describedby="paymentAmountHelp{{ (int) $row->slip_id }} paymentAmountError{{ (int) $row->slip_id }}" data-paid-required>
                                                        <small class="form-text text-muted" id="paymentAmountHelp{{ (int) $row->slip_id }}">Harus sama dengan net slip final.</small>
                                                        <div class="invalid-feedback" id="paymentAmountError{{ (int) $row->slip_id }}" data-error-for="amount"></div>
                                                    </div>
                                                    <div class="form-group col-sm-6 mb-2">
                                                        <label class="small mb-1" for="paymentDate{{ (int) $row->slip_id }}">Tanggal transfer aktual</label>
                                                        <input class="form-control form-control-sm" id="paymentDate{{ (int) $row->slip_id }}" type="date" name="payment_date" max="{{ date('Y-m-d') }}" aria-describedby="paymentDateError{{ (int) $row->slip_id }}" data-paid-required>
                                                        <div class="invalid-feedback" id="paymentDateError{{ (int) $row->slip_id }}" data-error-for="payment_date"></div>
                                                    </div>
                                                </div>
                                                <div class="form-group mb-2">
                                                    <label class="small mb-1" for="paymentReference{{ (int) $row->slip_id }}">Referensi transaksi</label>
                                                    <input class="form-control form-control-sm" id="paymentReference{{ (int) $row->slip_id }}" type="text" name="transaction_reference" maxlength="120" aria-describedby="paymentReferenceHelp{{ (int) $row->slip_id }} paymentReferenceError{{ (int) $row->slip_id }}" data-paid-required>
                                                    <small class="form-text text-muted" id="paymentReferenceHelp{{ (int) $row->slip_id }}">Masukkan nomor referensi dari bukti bank.</small>
                                                    <div class="invalid-feedback" id="paymentReferenceError{{ (int) $row->slip_id }}" data-error-for="transaction_reference"></div>
                                                </div>
                                                <div class="form-group mb-2">
                                                    <label class="small mb-1" for="paymentProof{{ (int) $row->slip_id }}">Bukti transfer asli</label>
                                                    <input class="form-control-file" id="paymentProof{{ (int) $row->slip_id }}" type="file" name="proof" accept="application/pdf,image/jpeg,image/png" aria-describedby="paymentProofHelp{{ (int) $row->slip_id }} paymentProofError{{ (int) $row->slip_id }}" data-paid-required>
                                                    <small class="form-text text-muted" id="paymentProofHelp{{ (int) $row->slip_id }}">PDF, JPG, atau PNG; maksimal 10 MB.</small>
                                                    <div class="invalid-feedback" id="paymentProofError{{ (int) $row->slip_id }}" data-error-for="proof"></div>
                                                </div>
                                            </div>
                                            <button class="btn btn-sm btn-primary" type="submit">Simpan status</button>
                                        </form>
                                    @endif
                                    @if($canSettle)
                                        @php $movementType = $settlementDue > 0 ? 'additional_payment' : 'refund'; @endphp
                                        <form class="payroll-payment-form mt-3 pt-3 border-top" data-payment-form data-settlement-form enctype="multipart/form-data" novalidate>
                                            <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                                            <input type="hidden" name="period_id" value="{{ $periodId }}">
                                            <input type="hidden" name="slip_id" value="{{ (int) $row->slip_id }}">
                                            <input type="hidden" name="movement_type" value="{{ $movementType }}">
                                            <input type="hidden" name="idempotency_key" value="{{ bin2hex(random_bytes(32)) }}">
                                            <div class="small font-weight-bold mb-2">{{ $movementType === 'refund' ? 'Catat refund' : 'Catat pembayaran tambahan' }}</div>
                                            <div class="form-row">
                                                <div class="form-group col-sm-6 mb-2">
                                                    <label class="small mb-1" for="settlementAmount{{ (int) $row->slip_id }}">Nominal aktual</label>
                                                    <input class="form-control form-control-sm" id="settlementAmount{{ (int) $row->slip_id }}" type="number" name="amount" min="0.01" max="{{ number_format(abs($settlementDue), 2, '.', '') }}" step="0.01" value="{{ number_format(abs($settlementDue), 2, '.', '') }}" required aria-describedby="settlementAmountHelp{{ (int) $row->slip_id }} settlementAmountError{{ (int) $row->slip_id }}">
                                                    <small class="form-text text-muted" id="settlementAmountHelp{{ (int) $row->slip_id }}">Maksimal Rp {{ number_format(abs($settlementDue), 2, ',', '.') }}; transaksi parsial diperbolehkan.</small>
                                                    <div class="invalid-feedback" id="settlementAmountError{{ (int) $row->slip_id }}" data-error-for="amount"></div>
                                                </div>
                                                <div class="form-group col-sm-6 mb-2">
                                                    <label class="small mb-1" for="settlementDate{{ (int) $row->slip_id }}">Tanggal aktual</label>
                                                    <input class="form-control form-control-sm" id="settlementDate{{ (int) $row->slip_id }}" type="date" name="actual_date" max="{{ date('Y-m-d') }}" required aria-describedby="settlementDateError{{ (int) $row->slip_id }}">
                                                    <div class="invalid-feedback" id="settlementDateError{{ (int) $row->slip_id }}" data-error-for="actual_date"></div>
                                                </div>
                                            </div>
                                            <div class="form-group mb-2">
                                                <label class="small mb-1" for="settlementReference{{ (int) $row->slip_id }}">Referensi transaksi</label>
                                                <input class="form-control form-control-sm" id="settlementReference{{ (int) $row->slip_id }}" type="text" name="transaction_reference" maxlength="120" required aria-describedby="settlementReferenceError{{ (int) $row->slip_id }}">
                                                <div class="invalid-feedback" id="settlementReferenceError{{ (int) $row->slip_id }}" data-error-for="transaction_reference"></div>
                                            </div>
                                            <div class="form-group mb-2">
                                                <label class="small mb-1" for="settlementProof{{ (int) $row->slip_id }}">Bukti pembayaran/refund</label>
                                                <input class="form-control-file" id="settlementProof{{ (int) $row->slip_id }}" type="file" name="proof" accept="application/pdf,image/jpeg,image/png" required aria-describedby="settlementProofError{{ (int) $row->slip_id }}">
                                                <small class="form-text text-muted">PDF, JPG, atau PNG; maksimal 10 MB.</small>
                                                <div class="invalid-feedback" id="settlementProofError{{ (int) $row->slip_id }}" data-error-for="proof"></div>
                                            </div>
                                            <button class="btn btn-sm btn-outline-primary" type="submit">{{ $movementType === 'refund' ? 'Simpan refund' : 'Simpan pembayaran tambahan' }}</button>
                                        </form>
                                    @elseif(!$periodFinalized)
                                        <span class="small text-muted d-block mt-2">Slip final sebelumnya tetap dapat dibaca; settlement menunggu revisi baru.</span>
                                    @elseif($settlementStatus === 'unpaid')
                                        <span class="small text-muted d-block mt-2">Gunakan pembayaran dasar untuk nilai net revisi ini.</span>
                                    @elseif($settlementStatus === 'settled' || $settlementStatus === 'not_due')
                                        <span class="small text-muted d-block mt-2">Settlement periode ini sudah seimbang.</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@section('css')
<style>
    .payroll-payment-action { min-width: 280px; }
    .payroll-payment-form { max-width: 360px; }
    .payroll-payment-table td, .payroll-payment-table th { vertical-align: top; }
    @media (max-width: 767.98px) { .payroll-payment-action { min-width: 250px; } }
</style>
@endsection

@section('js')
<script>
(function () {
    const csrf = @json($csrf);
    const message = document.getElementById('payrollPaymentMessage');
    function show(type, text) {
        if (!message) return;
        message.className = 'alert alert-' + type;
        message.textContent = text;
        message.focus();
    }
    function clearFieldError(form, name) {
        const field = Array.from(form.elements).find(function (item) { return item.name === name; });
        const error = Array.from(form.querySelectorAll('[data-error-for]')).find(function (item) { return item.dataset.errorFor === name; });
        if (field) {
            field.classList.remove('is-invalid');
            field.removeAttribute('aria-invalid');
        }
        if (error) {
            error.textContent = '';
            error.classList.remove('d-block');
        }
    }
    function clearFieldErrors(form) {
        form.querySelectorAll('[data-error-for]').forEach(function (target) {
            clearFieldError(form, target.dataset.errorFor);
        });
    }
    function showFieldErrors(form, errors) {
        Object.keys(errors || {}).forEach(function (name) {
            const field = Array.from(form.elements).find(function (item) { return item.name === name; });
            const target = Array.from(form.querySelectorAll('[data-error-for]')).find(function (item) { return item.dataset.errorFor === name; });
            if (!field || !target) return;
            const messages = Array.isArray(errors[name]) ? errors[name] : [errors[name]];
            const text = messages.filter(function (item) { return typeof item === 'string' && item !== ''; }).join(' ');
            if (text === '') return;
            field.classList.add('is-invalid');
            field.setAttribute('aria-invalid', 'true');
            target.textContent = text;
            target.classList.add('d-block');
        });
    }
    function updateFields(form) {
        const state = form.querySelector('[data-payment-state]');
        if (!state) return;
        const paid = state.value === 'paid';
        const fields = form.querySelector('[data-paid-fields]');
        fields.classList.toggle('d-none', !paid);
        fields.querySelectorAll('[data-paid-required]').forEach(function (field) { field.required = paid; });
    }
    document.querySelectorAll('[data-payment-form]').forEach(function (form) {
        const state = form.querySelector('[data-payment-state]');
        if (state) state.addEventListener('change', function () { updateFields(form); });
        form.querySelectorAll('[name]').forEach(function (field) {
            field.addEventListener('input', function () { clearFieldError(form, field.name); });
            field.addEventListener('change', function () { clearFieldError(form, field.name); });
        });
        updateFields(form);
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            clearFieldErrors(form);
            updateFields(form);
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }
            const button = form.querySelector('[type="submit"]');
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            const body = new FormData(form);
            body.set('_hrd_csrf', csrf);
            try {
                const endpoint = form.hasAttribute('data-settlement-form')
                    ? 'HRD-Payroll-Payment-Settlement-Record'
                    : 'HRD-Payroll-Payment-Record';
                const response = await fetch(endpoint, { method: 'POST', body: body, headers: { Accept: 'application/json' } });
                const payload = await response.json().catch(function () { return null; });
                if (!response.ok || !payload || payload.status !== true) {
                    if (payload && payload.errors) showFieldErrors(form, payload.errors);
                    throw new Error(payload && payload.message ? payload.message : 'Status pembayaran belum dapat disimpan.');
                }
                try {
                    sessionStorage.setItem('payrollPaymentMessage', payload.message || 'Status pembayaran berhasil disimpan.');
                } catch (_) {
                    // The refreshed payment status still confirms the server-side result.
                }
                const url = new URL(window.location.href);
                url.searchParams.set('period_id', body.get('period_id'));
                window.location.assign(url.toString());
            } catch (error) {
                show('danger', error.message);
                button.disabled = false;
                button.removeAttribute('aria-busy');
            }
        });
    });
    try {
        const saved = sessionStorage.getItem('payrollPaymentMessage');
        if (saved) {
            sessionStorage.removeItem('payrollPaymentMessage');
            show('success', saved);
        }
    } catch (_) {
        // The payment state remains server-backed when browser storage is unavailable.
    }
})();
</script>
@endsection
