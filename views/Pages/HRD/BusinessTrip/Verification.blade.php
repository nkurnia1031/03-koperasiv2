@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $trips = $trips ?? [];
    $defaults = $defaults ?? [];
    $tripStatusLabel = static function (string $status): array {
        return match ($status) {
            'draft' => ['badge-secondary', 'Draf'],
            'submitted', 'in_approval', 'pending_approval' => ['badge-info', 'Menunggu Persetujuan'],
            'approved' => ['badge-success', 'Disetujui'],
            'ongoing' => ['badge-primary', 'Sedang Berlangsung'],
            'awaiting_settlement' => ['badge-warning', 'Menunggu Settlement'],
            'settled', 'completed' => ['badge-success', 'Selesai'],
            'returned' => ['badge-warning', 'Perlu Perbaikan'],
            'rejected' => ['badge-danger', 'Ditolak'],
            'cancelled' => ['badge-secondary', 'Dibatalkan'],
            default => ['badge-light', $status !== '' ? $status : '-'],
        };
    };
    $settlementStatusLabel = static function (?string $status): array {
        return match ((string) ($status ?? '')) {
            '' => ['badge-light text-muted', 'Belum ada'],
            'submitted' => ['badge-info', 'Menunggu Verifikasi'],
            'returned' => ['badge-warning', 'Perlu Perbaikan'],
            'verified', 'approved' => ['badge-success', 'Terverifikasi'],
            'settled', 'posted' => ['badge-success', 'Selesai'],
            'rejected' => ['badge-danger', 'Ditolak'],
            default => ['badge-light', (string) $status],
        };
    };
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-business-trip-management">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div><span class="text-uppercase text-info small font-weight-bold">HRD / Perjalanan Dinas</span><h2 class="mb-1">Management Dinas &amp; Settlement</h2><p class="text-muted mb-0">Pilih detail dinas untuk meninjau rute, approval, dokumen, komentar, dan settlement.</p></div>
        <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap:.5rem;">
            <a class="btn btn-light border btn-sm" href="HRD-Guide-Detail?key=hrd-business-trip-reimburse"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Dinas &amp; Reimburse</a>
            @if(!empty($canViewReimbursements))
                <a class="btn btn-info btn-sm" href="HRD-BusinessTrip-Reimbursements"><i class="fas fa-money-check-alt mr-1" aria-hidden="true"></i>Pembayaran Reimbursement</a>
            @endif
        </div>
    </div>
    <div id="tripManagementMessage" class="alert d-none" role="status"></div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center"><div><strong class="d-block">Daftar perjalanan dinas</strong><small class="text-muted">Filter, pencarian, dan aksi massal tetap berada dalam konteks tabel.</small></div><span class="badge badge-light">{{ count($trips) }} data</span></div>
        <div class="px-3 py-2 border-bottom bg-light"><form id="tripFilter" class="form-row align-items-end"><div class="form-group col-sm-4 col-lg-3 mb-2"><label class="small mb-1" for="tripStatusFilter">Status perjalanan</label><select class="form-control form-control-sm" id="tripStatusFilter"><option value="">Semua status</option><option value="in_approval">Menunggu approval</option><option value="approved">Disetujui</option><option value="awaiting_settlement">Menunggu settlement</option><option value="settled">Selesai</option><option value="returned">Dikembalikan</option></select></div><div class="form-group col-sm-4 col-lg-3 mb-2"><label class="small mb-1" for="settlementFilter">Status settlement</label><select class="form-control form-control-sm" id="settlementFilter"><option value="">Semua settlement</option><option value="submitted">Menunggu pemeriksaan</option><option value="verified">Terverifikasi</option><option value="returned">Perlu perbaikan</option></select></div><div class="col-sm-4 col-lg-3 mb-2"><button class="btn btn-sm btn-outline-info mr-1" type="button" id="refreshTrips"><i class="fas fa-sync-alt mr-1" aria-hidden="true"></i>Muat ulang</button><button class="btn btn-sm btn-outline-secondary" type="button" id="clearTripFilter">Reset filter</button></div></form></div>
        <div class="table-responsive" role="region" aria-label="Daftar management perjalanan dinas" tabindex="0"><table id="businessTripManagementTable" class="table table-hover table-sm mb-0 w-100"><thead class="thead-light"><tr><th class="text-center"><input type="checkbox" id="selectAllTrips" aria-label="Pilih semua perjalanan"></th><th>Karyawan</th><th>Perjalanan</th><th>Periode</th><th>Tujuan</th><th>Status</th><th>Settlement</th><th class="text-right">Total</th><th class="all text-nowrap">Aksi</th></tr></thead><tbody>
        @forelse($trips as $item)
            @php
                [$tripBadgeClass, $tripBadgeText] = $tripStatusLabel((string) ($item->status ?? ''));
                [$settleBadgeClass, $settleBadgeText] = $settlementStatusLabel($item->settlement_status ?? null);
            @endphp
            <tr>
                <td class="text-center"><input type="checkbox" class="trip-select" value="{{ (int) $item->id }}" aria-label="Pilih {{ $item->trip_number }}"></td>
                <td><strong>{{ $item->employee_name }}</strong><small class="d-block text-muted">{{ $item->trip_number }}</small></td>
                <td>{{ $item->trip_name ?? $item->purpose }}</td>
                <td class="text-nowrap">{{ date('d M Y', strtotime($item->start_date)) }}<br><small class="text-muted">sampai {{ date('d M Y', strtotime($item->end_date)) }}</small></td>
                <td>{{ $item->destination }}</td>
                <td data-search="{{ (string) ($item->status ?? '') }} {{ $tripBadgeText }}">
                    <span class="badge {{ $tripBadgeClass }}">{{ $tripBadgeText }}</span>
                    @if(!empty($item->approval_role))
                        <small class="d-block text-muted">{{ $item->approval_label ?? $item->approval_role }}</small>
                    @endif
                </td>
                <td data-search="{{ (string) ($item->settlement_status ?? '') }} {{ $settleBadgeText }}"><span class="badge {{ $settleBadgeClass }}">{{ $settleBadgeText }}</span></td>
                <td class="text-right text-nowrap">Rp {{ number_format((float) ($item->total_expense ?? $item->manual_claim_total ?? 0), 0, ',', '.') }}</td>
                <td class="all text-nowrap">
                    <a class="btn btn-sm btn-outline-info" href="HRD-BusinessTrip-Management-Detail?id={{ (int) $item->id }}">Detail dinas</a>
                    @if(!empty($item->settlement_status))
                        <a class="btn btn-sm btn-outline-info ml-1" href="HRD-BusinessTrip-Management-Settlement?id={{ (int) $item->id }}">Settlement</a>
                    @endif
                    @if(!empty($item->approval_request_id) && in_array($item->status, ['in_approval', 'submitted'], true))
                        <button type="button" class="btn btn-sm btn-success ml-1 decide-trip" data-id="{{ (int) $item->id }}" data-flow="approval" data-decision="approved">Setujui</button>
                        <button type="button" class="btn btn-sm btn-outline-danger ml-1 decide-trip" data-id="{{ (int) $item->id }}" data-flow="approval" data-decision="returned">Kembalikan</button>
                    @elseif(($item->settlement_status ?? '') === 'submitted')
                        <button type="button" class="btn btn-sm btn-success ml-1 decide-trip" data-id="{{ (int) $item->id }}" data-flow="settlement" data-decision="approved">Validasi</button>
                        <button type="button" class="btn btn-sm btn-outline-danger ml-1 decide-trip" data-id="{{ (int) $item->id }}" data-flow="settlement" data-decision="returned">Kembalikan</button>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada perjalanan dinas yang dapat dikelola.</td></tr>
        @endforelse
        </tbody></table></div>
        <div class="card-footer bg-white d-flex flex-wrap align-items-center"><strong class="small mr-2">Aksi massal:</strong><select class="form-control form-control-sm mr-2 mb-1" id="bulkDecision" style="max-width:180px"><option value="">Pilih aksi</option><option value="approved">Setujui terpilih</option><option value="returned">Kembalikan terpilih</option></select><button type="button" class="btn btn-sm btn-info mb-1" id="bulkTripAction">Proses pilihan</button><small class="text-muted ml-2">Setiap keputusan membutuhkan alasan dan tersimpan dalam histori.</small></div>
    </div>

    <div class="card shadow-sm border-0"><div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center"><div><strong class="d-block">Default Expense &amp; Batas Reimbursement</strong><small class="text-muted">Tarif bawaan tidak dapat diedit atau dihapus; admin hanya dapat mengaktifkan atau menonaktifkannya. Tarif kustom tetap dapat dikelola.</small></div><button type="button" class="btn btn-sm btn-info" id="newDefaultExpense"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah default kustom</button></div><div class="table-responsive"><table id="defaultExpensesTable" class="table table-hover table-sm mb-0 w-100"><thead class="thead-light"><tr><th>Kode</th><th>Kategori</th><th>Nominal</th><th>Satuan</th><th>Pemesanan</th><th>Periode</th><th>Status</th><th class="all text-nowrap">Aksi</th></tr></thead><tbody>
    @forelse($defaults as $item)
        <tr>
            <td><strong>{{ $item->code }}</strong><small class="d-block text-muted">{{ $item->label }}</small>@if(!empty($item->seed_key))<span class="badge badge-info mt-1">Bawaan sistem</span>@endif</td>
            <td>{{ $item->category }}</td>
            <td>{{ $item->amount_idr === null ? 'Sesuai bukti' : 'Rp '.number_format((float) $item->amount_idr, 0, ',', '.') }}</td>
            <td>{{ $item->unit }}</td>
            <td>{{ $item->booking_mode }}</td>
            <td class="text-nowrap">{{ $item->effective_from }}<br><small class="text-muted">sampai {{ $item->effective_until ?? 'selanjutnya' }}</small></td>
            <td>
                @if(!empty($item->seed_key))
                    @if((int) $item->active === 1 && empty($item->archived_at))
                        <span class="badge badge-success default-active-state">Aktif</span>
                    @else
                        <span class="badge badge-secondary default-active-state">Nonaktif</span>
                    @endif
                @elseif((int) $item->active === 1)
                    <span class="badge badge-success">Aktif</span>
                @else
                    <span class="badge badge-secondary">Arsip</span>
                @endif
                @if((int) $item->needs_business_review === 1)
                    <span class="badge badge-warning">Review HR</span>
                @endif
            </td>
            <td class="all text-nowrap">
                @if(!empty($item->seed_key))
                    <button type="button" class="btn btn-sm btn-outline-info toggle-system-default" data-id="{{ (int) $item->id }}" data-active="{{ (int) $item->active === 1 && empty($item->archived_at) ? '1' : '0' }}" aria-label="{{ (int) $item->active === 1 && empty($item->archived_at) ? 'Nonaktifkan' : 'Aktifkan' }} tarif bawaan {{ $item->code }}">{{ (int) $item->active === 1 && empty($item->archived_at) ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                @else
                    <button type="button" class="btn btn-sm btn-outline-info edit-default" data-default='@json($item)'>Edit versi</button>
                    @if((int) $item->active === 1)
                        <button type="button" class="btn btn-sm btn-outline-danger archive-default" data-id="{{ (int) $item->id }}">Arsip</button>
                    @endif
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada default expense.</td></tr>
    @endforelse
    </tbody></table></div></div>
</div>

<div class="modal fade" id="decisionModal" tabindex="-1" aria-labelledby="decisionTitle" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" id="decisionForm"><div class="modal-header"><h5 class="modal-title" id="decisionTitle">Keputusan</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><input type="hidden" id="decisionTripId"><input type="hidden" id="decisionFlow"><input type="hidden" id="decisionValue"><div class="form-group"><label for="decisionReason">Alasan <span class="text-danger">*</span></label><textarea class="form-control" id="decisionReason" rows="3" required placeholder="Jelaskan dasar keputusan atau data yang perlu diperbaiki."></textarea></div><div class="form-group mb-0"><label for="decisionDefense">Pembelaan atau catatan tambahan</label><textarea class="form-control" id="decisionDefense" rows="2" placeholder="Opsional, dapat diisi pihak yang melakukan keputusan."></textarea></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-info">Simpan keputusan</button></div></form></div></div>

<div class="modal fade" id="defaultExpenseModal" tabindex="-1" aria-labelledby="defaultExpenseTitle" aria-hidden="true"><div class="modal-dialog modal-lg"><form class="modal-content" id="defaultExpenseForm"><div class="modal-header"><h5 class="modal-title" id="defaultExpenseTitle">Default expense</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="id" id="defaultId"><div class="form-row"><div class="form-group col-md-4"><label for="defaultCode">Kode</label><input id="defaultCode" class="form-control" name="code" required pattern="[a-z0-9][a-z0-9_-]{1,79}"></div><div class="form-group col-md-8"><label for="defaultLabel">Label</label><input id="defaultLabel" class="form-control" name="label" required></div></div><div class="form-row"><div class="form-group col-md-4"><label for="defaultCategory">Kategori</label><select id="defaultCategory" class="form-control" name="category"><option>transport</option><option>allowance</option><option>hotel</option><option>airfare</option><option>rail</option><option>laundry</option><option>other</option></select></div><div class="form-group col-md-4"><label for="defaultUnit">Satuan</label><select id="defaultUnit" class="form-control" name="unit"><option>trip</option><option>claim</option><option>route</option><option>direction</option><option>day</option><option>night</option><option>ticket</option><option>receipt</option></select></div><div class="form-group col-md-4"><label for="defaultAmount">Nominal (Rp)</label><input id="defaultAmount" class="form-control" type="number" min="0" step="0.01" name="amount_idr"></div></div><div class="form-row"><div class="form-group col-md-4"><label for="defaultRole">Role (opsional)</label><input id="defaultRole" class="form-control" name="role_code" placeholder="manager atau employee"></div><div class="form-group col-md-4"><label for="defaultMode">Moda (opsional)</label><input id="defaultMode" class="form-control" name="transport_mode" placeholder="darat, udara, rail"></div><div class="form-group col-md-4"><label for="defaultClass">Kelas (opsional)</label><input id="defaultClass" class="form-control" name="transport_class" placeholder="economy atau executive"></div></div><div class="form-row"><div class="form-group col-md-4"><label for="defaultBooking">Mode pemesanan</label><select id="defaultBooking" class="form-control" name="booking_mode"><option value="self_reimburse">Reimburse pribadi</option><option value="office">Dipesan kantor</option><option value="on_the_spot">On the spot</option></select></div><div class="form-group col-md-4"><label for="defaultFrom">Berlaku mulai</label><input id="defaultFrom" class="form-control" type="date" name="effective_from" required></div><div class="form-group col-md-4"><label for="defaultUntil">Berlaku sampai</label><input id="defaultUntil" class="form-control" type="date" name="effective_until"></div></div><div class="form-check"><input class="form-check-input" type="checkbox" name="receipt_required" value="1" id="defaultReceipt"><label class="form-check-label" for="defaultReceipt">Wajib bukti</label></div><div class="form-check"><input class="form-check-input" type="checkbox" name="needs_business_review" value="1" id="defaultReview"><label class="form-check-label" for="defaultReview">Tandai perlu review kebijakan</label></div><div class="form-group mt-3"><label for="defaultReason">Alasan perubahan <span class="text-danger">*</span></label><textarea id="defaultReason" class="form-control" name="reason" required maxlength="2000" placeholder="Jelaskan alasan membuat, mengubah, atau menerbitkan versi baru."></textarea></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit">Simpan versi</button></div></form></div></div>
@endsection

@section('js')
<script>
(function () {
    const csrf = @json($csrf), message = document.getElementById('tripManagementMessage');
    function show(type, text) { message.className = 'alert alert-' + type; message.textContent = text; message.scrollIntoView({block: 'nearest'}); }
    async function send(url, options) { const response = await fetch(url, options); const payload = await response.json(); if (!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.'); return payload; }
    function formData(values) { const data = new FormData(); data.set('_hrd_csrf', csrf); Object.entries(values).forEach(([key, value]) => data.set(key, value ?? '')); return data; }
    let dt = null;
    if (window.jQuery && $.fn.dataTable) {
        dt = KjHrisUi.initDataTable('#businessTripManagementTable', {responsive: true, pageLength: 25, order: [], language: {search: 'Cari:', lengthMenu: 'Tampilkan _MENU_', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data', zeroRecords: 'Data tidak ditemukan', paginate: {previous: 'Sebelumnya', next: 'Berikutnya'}}});
        KjHrisUi.initDataTable('#defaultExpensesTable', {responsive: true, pageLength: 25, order: [], language: {search: 'Cari:', lengthMenu: 'Tampilkan _MENU_', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data', zeroRecords: 'Data tidak ditemukan', paginate: {previous: 'Sebelumnya', next: 'Berikutnya'}}});
    }
    function applyFilters() { if (!dt) return; dt.column(5).search(document.getElementById('tripStatusFilter').value).column(6).search(document.getElementById('settlementFilter').value).draw(); }
    document.getElementById('tripStatusFilter').addEventListener('change', applyFilters); document.getElementById('settlementFilter').addEventListener('change', applyFilters); document.getElementById('clearTripFilter').addEventListener('click', () => { document.getElementById('tripFilter').reset(); applyFilters(); }); document.getElementById('refreshTrips').addEventListener('click', async event => {const button=event.currentTarget;button.disabled=true;try{await KjHrisUi.refreshTable('#businessTripManagementTable');applyFilters();show('success','Daftar perjalanan diperbarui.');}catch(error){show('danger',error.message);}finally{button.disabled=false;}});
    const selectAll = document.getElementById('selectAllTrips');
    selectAll.addEventListener('change', event => { if (dt) dt.$('.trip-select').prop('checked', event.target.checked); else document.querySelectorAll('.trip-select').forEach(box => box.checked = event.target.checked); });
    function selectedIds() { return dt ? dt.$('.trip-select:checked').map(function () { return this.value; }).get() : Array.from(document.querySelectorAll('.trip-select:checked')).map(input => input.value); }
    document.getElementById('businessTripManagementTable').addEventListener('change', event => { if (!event.target.matches('.trip-select')) return; const boxes = dt ? dt.$('.trip-select') : $(document.querySelectorAll('.trip-select')); selectAll.checked = boxes.length > 0 && boxes.filter(':checked').length === boxes.length; });
    function openDecision(id, flow, decision) { document.getElementById('decisionTripId').value = id; document.getElementById('decisionFlow').value = flow; document.getElementById('decisionValue').value = decision; document.getElementById('decisionTitle').textContent = (decision === 'approved' ? 'Setujui ' : 'Kembalikan ') + (flow === 'approval' ? 'approval perjalanan' : 'settlement'); document.getElementById('decisionReason').value = ''; document.getElementById('decisionDefense').value = ''; $('#decisionModal').modal('show'); }
    document.getElementById('businessTripManagementTable').addEventListener('click', event => { const button = event.target.closest('.decide-trip'); if (button) openDecision(button.dataset.id, button.dataset.flow, button.dataset.decision); });
    document.getElementById('decisionForm').addEventListener('submit', async event => { event.preventDefault(); const flow = document.getElementById('decisionFlow').value; const data = formData({trip_id: document.getElementById('decisionTripId').value, status: document.getElementById('decisionValue').value, approval_request: flow === 'approval' ? '1' : '', reason: document.getElementById('decisionReason').value, defense: document.getElementById('decisionDefense').value}); try { await send('HRD-BusinessTrip-Verification-Verify', {method: 'POST', body: data, headers: {Accept: 'application/json'}}); $('#decisionModal').modal('hide'); show('success', 'Keputusan berhasil disimpan dan masuk comment history.'); await KjHrisUi.refreshTable('#businessTripManagementTable'); applyFilters(); } catch (error) { show('danger', error.message); } });
    document.getElementById('bulkTripAction').addEventListener('click', async () => { const ids = selectedIds(), decision = document.getElementById('bulkDecision').value; if (!ids.length || !decision) { show('warning', 'Pilih data dan aksi massal terlebih dahulu.'); return; } const reason = prompt('Alasan untuk seluruh keputusan terpilih:', 'Pemeriksaan management perjalanan dinas'); if (reason === null || !reason.trim()) return; const defense = prompt('Pembelaan atau catatan tambahan (opsional):', ''); try { await send('HRD-BusinessTrip-Bulk-Approval', {method: 'POST', body: formData({trip_ids: JSON.stringify(ids), decision, reason, defense: defense ?? ''}), headers: {Accept: 'application/json'}}); show('success', 'Aksi massal berhasil diproses.'); await KjHrisUi.refreshTable('#businessTripManagementTable'); applyFilters(); selectAll.checked = false; } catch (error) { show('danger', error.message); } });
    const defaultForm = document.getElementById('defaultExpenseForm');
    function fillDefault(item) { document.getElementById('defaultExpenseTitle').textContent = item ? 'Buat versi default expense' : 'Default expense baru'; defaultForm.reset(); document.getElementById('defaultId').value = item?.id || ''; document.getElementById('defaultCode').value = item?.code || ''; document.getElementById('defaultLabel').value = item?.label || ''; document.getElementById('defaultCategory').value = item?.category || 'transport'; document.getElementById('defaultUnit').value = item?.unit || 'claim'; document.getElementById('defaultAmount').value = item?.amount_idr ?? ''; document.getElementById('defaultRole').value = item?.role_code || ''; document.getElementById('defaultMode').value = item?.transport_mode || ''; document.getElementById('defaultClass').value = item?.transport_class || ''; document.getElementById('defaultBooking').value = item?.booking_mode || 'self_reimburse'; document.getElementById('defaultFrom').value = item?.effective_from || new Date().toISOString().slice(0, 10); document.getElementById('defaultUntil').value = item?.effective_until || ''; document.getElementById('defaultReceipt').checked = Number(item?.receipt_required) === 1; document.getElementById('defaultReview').checked = Number(item?.needs_business_review) === 1; $('#defaultExpenseModal').modal('show'); }
    document.getElementById('newDefaultExpense').addEventListener('click', () => fillDefault(null)); document.getElementById('defaultExpensesTable').addEventListener('click', event => { const button = event.target.closest('.edit-default'); if (button) fillDefault(JSON.parse(button.dataset.default)); });
    defaultForm.addEventListener('submit', async event => { event.preventDefault(); try { await send('HRD-BusinessTrip-Default-Expense-Save', {method: 'POST', body: new FormData(defaultForm), headers: {Accept: 'application/json'}}); $('#defaultExpenseModal').modal('hide'); show('success', 'Default expense berhasil disimpan sebagai versi baru.'); await KjHrisUi.refreshTable('#defaultExpensesTable'); } catch (error) { show('danger', error.message); } });
    document.getElementById('defaultExpensesTable').addEventListener('click', async event => { const button = event.target.closest('.archive-default'); if (!button || button.disabled || !confirm('Arsipkan default expense ini?')) return; const reason = prompt('Alasan pengarsipan default expense:', 'Kebijakan biaya perjalanan dinas diperbarui.'); if (reason === null || !reason.trim()) return; button.disabled = true; try { await send('HRD-BusinessTrip-Default-Expense-Archive', {method: 'POST', body: formData({id: button.dataset.id, reason}), headers: {Accept: 'application/json'}}); show('success', 'Default expense berhasil diarsipkan.'); await KjHrisUi.refreshTable('#defaultExpensesTable'); } catch (error) { show('danger', error.message); button.disabled = false; } });
    document.getElementById('defaultExpensesTable').addEventListener('click', async event => {
        const button = event.target.closest('.toggle-system-default');
        if (!button || button.disabled) return;
        const nextActive = button.dataset.active !== '1';
        const action = nextActive ? 'mengaktifkan' : 'menonaktifkan';
        if (!confirm('Anda akan ' + action + ' tarif bawaan ini. Tarif pada perjalanan yang sudah dibuat tidak berubah. Lanjutkan?')) return;
        const reason = prompt('Alasan ' + action + ' tarif bawaan:', 'Penyesuaian katalog tarif dinas.');
        if (reason === null || !reason.trim()) return;
        button.disabled = true;
        try {
            await send('HRD-BusinessTrip-Default-Expense-Toggle', {
                method: 'POST',
                body: formData({id: button.dataset.id, active: nextActive ? '1' : '0', reason}),
                headers: {Accept: 'application/json'}
            });
            button.dataset.active = nextActive ? '1' : '0';
            button.textContent = nextActive ? 'Nonaktifkan' : 'Aktifkan';
            button.setAttribute('aria-label', (nextActive ? 'Nonaktifkan' : 'Aktifkan') + ' tarif bawaan');
            const state = button.closest('tr')?.querySelector('.default-active-state');
            if (state) {
                state.className = 'badge ' + (nextActive ? 'badge-success' : 'badge-secondary') + ' default-active-state';
                state.textContent = nextActive ? 'Aktif' : 'Nonaktif';
            }
            show('success', nextActive ? 'Tarif bawaan diaktifkan.' : 'Tarif bawaan dinonaktifkan. Snapshot perjalanan yang sudah dibuat tetap berlaku.');
        } catch (error) {
            show('danger', error.message);
        } finally {
            button.disabled = false;
        }
    });
}());
</script>
@endsection
