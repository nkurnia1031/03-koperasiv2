@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $trip = $trip ?? [];
    $employee = $trip['employee'] ?? null;
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-employee-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div><span class="text-uppercase text-info small font-weight-bold">Employee Self Service</span><h2 class="mb-1">Perjalanan Dinas</h2><p class="text-muted mb-0">Ajukan perjalanan, susun itinerary, dan kelola settlement dari halaman khususnya.</p></div>
        @if($employee)
            <button class="btn btn-info mt-2" data-toggle="modal" data-target="#tripModal"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Ajukan perjalanan</button>
        @endif
    </div>
    <div id="tripMessage" class="alert d-none" role="status"></div>
    @if(!$employee)
        <div class="alert alert-warning"><strong>Profil karyawan aktif belum tersedia.</strong><br><span>Hubungi admin HRD untuk melengkapi status dan profil kerja sebelum mengajukan perjalanan dinas.</span></div>
    @else
        <div class="card shadow-sm border-0"><div class="card-header bg-white d-flex justify-content-between align-items-center"><div><strong class="d-block">Riwayat perjalanan dinas</strong><small class="text-muted">Buka detail dinas atau settlement tanpa meninggalkan konteks pekerjaan.</small></div><span class="badge badge-light">{{ count($trip['trips'] ?? []) }} pengajuan</span></div><div class="table-responsive" role="region" aria-label="Riwayat perjalanan dinas" tabindex="0"><table id="employeeBusinessTripTable" class="table table-hover table-sm mb-0 w-100"><thead class="thead-light"><tr><th>Nomor</th><th>Nama perjalanan</th><th>Periode</th><th>Tujuan</th><th>Status</th><th>Settlement</th><th>Aksi</th></tr></thead><tbody>
        @forelse(($trip['trips'] ?? []) as $item)
            <tr>
                <td>{{ $item->trip_number }}</td>
                <td>{{ $item->trip_name ?? '-' }}</td>
                <td class="text-nowrap">{{ date('d M Y', strtotime($item->start_date)) }}<br><small class="text-muted">sampai {{ date('d M Y', strtotime($item->end_date)) }}</small></td>
                <td>{{ $item->destination }}</td>
                <td><span class="badge badge-info">{{ $item->status }}</span></td>
                <td>
                    {{ $item->settlement_status ?? 'Belum ada' }}
                    @if($item->total_expense !== null)
                        <small class="d-block text-muted">Rp {{ number_format((float)$item->total_expense,0,',','.') }}</small>
                    @endif
                </td>
                <td class="text-nowrap">
                    <a href="HRD-BusinessTrip-Detail?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-info">Detail dinas</a>
                    @if(in_array($item->status, ['approved','ongoing','awaiting_settlement'], true) && in_array((string)($item->settlement_status ?? ''), ['','returned'], true))
                        <a href="HRD-BusinessTrip-Settlement-Detail?id={{ (int)$item->id }}" class="btn btn-sm btn-info ml-1">{{ ($item->settlement_status ?? '') === 'returned' ? 'Perbaiki settlement' : 'Isi settlement' }}</a>
                    @elseif(!empty($item->settlement_status))
                        <a href="HRD-BusinessTrip-Settlement-Detail?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-info ml-1">Lihat settlement</a>
                    @endif
                    @if(in_array($item->status, ['draft','submitted','in_approval'], true))
                        <button type="button" class="btn btn-sm btn-outline-danger ml-1 cancel-trip" data-id="{{ (int)$item->id }}">Batalkan</button>
                    @endif
                    @if(!empty($item->settlement_status))
                        <a href="HRD-BusinessTrip-PrintSettlement?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-secondary ml-1" target="_blank" rel="noopener">Cetak</a>
                    @endif
                    <a href="HRD-BusinessTrip-PrintSppd?id={{ (int)$item->id }}" class="btn btn-sm btn-outline-secondary ml-1" target="_blank" rel="noopener">SPPD</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada perjalanan dinas.</td></tr>
        @endforelse
        </tbody></table></div></div>
    @endif
</div>

@if($employee)
<div class="modal fade" id="tripModal" tabindex="-1" aria-labelledby="tripModalTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><form class="modal-content" id="tripForm" enctype="multipart/form-data"><div class="modal-header"><h5 class="modal-title" id="tripModalTitle">Ajukan perjalanan dinas</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body">
    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
    <div class="alert alert-info small"><strong>Catatan:</strong> sistem mencatat pengajuan, itinerary, approval, dokumen, dan settlement. Pemesanan tiket atau hotel tetap mengikuti kebijakan kantor.</div>
    <div class="form-row"><div class="form-group col-md-6"><label for="tripName">Nama perjalanan <span class="text-danger">*</span></label><input id="tripName" class="form-control" name="trip_name" required placeholder="Contoh: Kunjungan koordinasi proyek Dumai"></div><div class="form-group col-md-3"><label for="tripStart">Tanggal mulai <span class="text-danger">*</span></label><input id="tripStart" class="form-control" type="date" name="start_date" required></div><div class="form-group col-md-3"><label for="tripEnd">Tanggal selesai <span class="text-danger">*</span></label><input id="tripEnd" class="form-control" type="date" name="end_date" required></div></div>
    <div class="form-group"><label for="tripPurpose">Tujuan dinas <span class="text-danger">*</span></label><textarea id="tripPurpose" class="form-control" name="purpose" rows="2" required placeholder="Tuliskan tugas atau tujuan perjalanan secara singkat."></textarea></div>
    <div class="form-row"><div class="form-group col-md-6"><label for="tripOrigin">Asal utama</label><input id="tripOrigin" class="form-control" name="origin" value="KJPPT" placeholder="Kota atau kantor asal"></div><div class="form-group col-md-6"><label for="tripDestination">Lokasi tujuan utama <span class="text-danger">*</span></label><input id="tripDestination" class="form-control" name="destination" required placeholder="Contoh: Jakarta"></div></div>
    <div class="form-row"><div class="form-group col-md-4"><label for="transportLand">Transportasi darat</label><input id="transportLand" class="form-control" name="transport_land" placeholder="Mobil, travel, taksi"></div><div class="form-group col-md-4"><label for="transportSea">Transportasi laut</label><input id="transportSea" class="form-control" name="transport_sea" placeholder="Kapal, ferry"></div><div class="form-group col-md-4"><label for="transportAir">Transportasi udara</label><input id="transportAir" class="form-control" name="transport_air" placeholder="Pesawat"></div></div>
    <div class="form-group"><label for="hotelPlan">Rencana hotel</label><input id="hotelPlan" class="form-control" name="hotel_plan" placeholder="Nama hotel atau rencana penginapan"></div>
    <div class="d-flex justify-content-between align-items-center mb-2"><div><h6 class="mb-0">Itinerary</h6><small class="text-muted">Tanggal itinerary harus berada di dalam periode dinas.</small></div><button type="button" class="btn btn-sm btn-outline-info" id="addItinerary"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah rute</button></div>
    <div class="table-responsive border rounded"><table id="itineraryTable" class="table table-sm mb-0 w-100"><thead class="thead-light"><tr><th>Tanggal</th><th>Asal</th><th>Tujuan</th><th>Moda</th><th>Kelas</th><th>Pemesanan</th><th></th></tr></thead><tbody id="itineraryRows"></tbody></table></div>
    <div class="form-group mt-3 mb-0"><label for="assignmentDocuments">Dokumen perintah dinas</label><input id="assignmentDocuments" class="form-control-file" type="file" name="assignment_documents[]" multiple accept=".pdf,.jpg,.jpeg,.png"><small class="form-text text-muted">PDF, JPG, atau PNG. Maksimal 5 MB per file.</small></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit">Kirim untuk approval</button></div></form></div></div>
@endif
@endsection

@section('js')
<script>
(function () {
    const csrf = @json($csrf);
    const message = document.getElementById('tripMessage');
    function show(type, text) { if (!message) return; message.className = 'alert alert-' + type; message.textContent = text; message.scrollIntoView({block: 'nearest'}); }
    async function send(url, options) { const response = await fetch(url, options); const payload = await response.json(); if (!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.'); return payload; }
    function formData(values) { const data = new FormData(); data.set('_hrd_csrf', csrf); Object.entries(values).forEach(([key, value]) => data.set(key, value ?? '')); return data; }
    if (window.jQuery && $.fn.dataTable) KjHrisUi.initDataTable('#employeeBusinessTripTable', {responsive: true, pageLength: 25, order: [], language: {search: 'Cari:', lengthMenu: 'Tampilkan _MENU_', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data', zeroRecords: 'Data tidak ditemukan', paginate: {previous: 'Sebelumnya', next: 'Berikutnya'}}});

    const itineraryRows = document.getElementById('itineraryRows');
    function routeRow(route = {}) { const row = document.createElement('tr'); row.innerHTML = '<td><input class="form-control form-control-sm itinerary-date" type="date" value="' + String(route.departure_date || '') + '" required></td><td><input class="form-control form-control-sm itinerary-origin" value="' + String(route.origin || '') + '" required></td><td><input class="form-control form-control-sm itinerary-destination" value="' + String(route.destination || '') + '" required></td><td><select class="form-control form-control-sm itinerary-mode"><option value="darat">Darat</option><option value="laut">Laut</option><option value="udara">Udara</option><option value="kereta_api">Kereta api</option></select></td><td><input class="form-control form-control-sm itinerary-class" placeholder="Ekonomi"></td><td><select class="form-control form-control-sm itinerary-booking"><option value="self_reimburse">Reimburse</option><option value="office">Dipesan kantor</option><option value="on_the_spot">On the spot</option></select></td><td><button type="button" class="btn btn-sm btn-outline-danger remove-route">Hapus</button></td>'; row.querySelector('.itinerary-mode').value = route.transport_mode || 'darat'; row.querySelector('.itinerary-booking').value = route.booking_mode || 'self_reimburse'; row.querySelector('.itinerary-class').value = route.transport_class || ''; row.querySelector('.remove-route').addEventListener('click', () => { row.remove(); if (!itineraryRows.children.length) routeRow(); }); itineraryRows.appendChild(row); }
    if (itineraryRows) { routeRow(); document.getElementById('addItinerary')?.addEventListener('click', () => routeRow()); }
    document.getElementById('tripForm')?.addEventListener('submit', async event => { event.preventDefault(); const form = event.target; const button = form.querySelector('[type="submit"]'); button.disabled = true; try { const values = new FormData(form); const routes = Array.from(itineraryRows.querySelectorAll('tr')).map(row => ({departure_date: row.querySelector('.itinerary-date').value, origin: row.querySelector('.itinerary-origin').value, destination: row.querySelector('.itinerary-destination').value, transport_mode: row.querySelector('.itinerary-mode').value, transport_class: row.querySelector('.itinerary-class').value, booking_mode: row.querySelector('.itinerary-booking').value, is_trip_destination: 1})); values.set('itineraries', JSON.stringify(routes)); await send('HRD-BusinessTrip-Submit', {method: 'POST', body: values, headers: {Accept: 'application/json'}}); $('#tripModal').modal('hide'); form.reset(); itineraryRows.replaceChildren(); routeRow(); show('success', 'Perjalanan dinas berhasil dikirim untuk approval.'); await KjHrisUi.refreshTable('#employeeBusinessTripTable'); } catch (error) { show('danger', error.message); } finally { button.disabled = false; } });
    document.getElementById('employeeBusinessTripTable')?.addEventListener('click', async event => {
        const button = event.target.closest('.cancel-trip');
        if (!button || button.disabled || !confirm('Batalkan perjalanan dinas ini?')) return;
        button.disabled = true;
        try {
            await send('HRD-BusinessTrip-Cancel', {method: 'POST', body: formData({id: button.dataset.id}), headers: {Accept: 'application/json'}});
            show('success', 'Perjalanan dinas dibatalkan.');
            await KjHrisUi.refreshTable('#employeeBusinessTripTable');
        } catch (error) { show('danger', error.message); }
        finally { button.disabled = false; }
    });
}());
</script>
@endsection
