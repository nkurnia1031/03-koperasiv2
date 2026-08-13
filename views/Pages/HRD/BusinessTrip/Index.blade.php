@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $trip = $trip ?? [];
@endphp
@extends('Layout.html')
@section('isi')
<div class="kj-page hrd-employee-page">
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <span class="text-uppercase text-info small font-weight-bold">Employee Self Service</span>
        <h2 class="mb-1">Perjalanan Dinas</h2>
        <p class="text-muted mb-0">Ajukan dinas reimbursement manual. Booking hotel, tiket, dan transport dilakukan di luar sistem.</p>
    </div>
    <button data-tour-action="create" class="btn btn-info mt-2" data-toggle="modal" data-target="#tripModal">
        <i class="fas fa-plus mr-1"></i>Ajukan Dinas
    </button>
</div>

<div id="tripMessage" class="alert d-none"></div>

@if(empty($trip['employee']))
    <div class="alert alert-warning">Profil karyawan aktif belum tersedia.</div>
@else
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <div>
                <strong class="d-block">Riwayat Dinas</strong>
                <span class="small text-muted d-md-none">Geser tabel ke samping untuk melihat kolom lengkap.</span>
            </div>
            <span class="badge badge-light">Reimburse manual</span>
        </div>
        <div class="table-responsive" role="region" aria-label="Riwayat perjalanan dinas" tabindex="0">
            <table class="table table-hover table-sm mb-0 text-nowrap">
                <thead class="thead-light">
                    <tr>
                        <th scope="col">Nomor</th>
                        <th scope="col">Nama Dinas</th>
                        <th scope="col">Periode</th>
                        <th scope="col">Tujuan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Klaim</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse(($trip['trips'] ?? []) as $item)
                    <tr>
                        <td>{{ $item->trip_number }}</td>
                        <td>{{ $item->trip_name ?? '-' }}</td>
                        <td>{{ date('d M Y', strtotime($item->start_date)) }} - {{ date('d M Y', strtotime($item->end_date)) }}</td>
                        <td>{{ $item->destination }}</td>
                        <td><span class="badge badge-info">{{ $item->status }}</span></td>
                        <td>{{ $item->claim_status ?? ($item->settlement_status ?? '-') }}</td>
                        <td>
                            @if(in_array($item->status, ['draft', 'submitted', 'in_approval'], true))
                                <button class="btn btn-sm btn-outline-danger cancel-trip" data-id="{{ $item->id }}">Batalkan</button>
                            @elseif(in_array($item->status, ['approved', 'ongoing', 'awaiting_settlement'], true) && in_array((string)($item->settlement_status ?? ''), ['', 'returned'], true))
                                <button class="btn btn-sm btn-outline-info settlement-trip" data-id="{{ $item->id }}">{{ ($item->settlement_status ?? '') === 'returned' ? 'Perbaiki Settlement' : 'Klaim Biaya' }}</button>
                                <a href="HRD-BusinessTrip-PrintSppd?id={{ (int) $item->id }}" class="btn btn-sm btn-outline-secondary ml-1" target="_blank">SPPD</a>
                            @else
                                @if(!empty($item->settlement_status))
                                    <a href="HRD-BusinessTrip-PrintSettlement?id={{ (int) $item->id }}" class="btn btn-sm btn-outline-secondary" target="_blank">Cetak Klaim</a>
                                @endif
                                <a href="HRD-BusinessTrip-PrintSppd?id={{ (int) $item->id }}" class="btn btn-sm btn-outline-secondary ml-1" target="_blank">SPPD</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada perjalanan dinas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="modal fade" id="tripModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="tripForm" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title">Ajukan Dinas</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                <div class="alert alert-info small">
                    Sistem ini hanya mencatat pengajuan, approval, dokumen perintah, dan klaim reimbursement. Tidak ada booking hotel atau tiket otomatis.
                </div>
                <div class="form-group">
                    <label>Nama dinas <span class="text-danger">*</span></label>
                    <input class="form-control" name="trip_name" required placeholder="Contoh: Kunjungan koordinasi proyek Dumai">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Tanggal mulai <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" name="start_date" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Tanggal selesai <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" name="end_date" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Tujuan dinas <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="purpose" rows="3" required placeholder="Tuliskan tujuan atau tugas dinas secara singkat."></textarea>
                </div>
                <div class="form-group">
                    <label>Lokasi tujuan <span class="text-danger">*</span></label>
                    <input class="form-control" name="destination" required placeholder="Contoh: Jakarta">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Kendaraan darat</label>
                        <input class="form-control" name="transport_land" placeholder="Mobil, travel, taksi">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Kendaraan laut</label>
                        <input class="form-control" name="transport_sea" placeholder="Kapal, ferry">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Kendaraan udara</label>
                        <input class="form-control" name="transport_air" placeholder="Pesawat">
                    </div>
                </div>
                <div class="form-group">
                    <label>Hotel</label>
                    <input class="form-control" name="hotel_plan" placeholder="Nama hotel atau rencana penginapan">
                </div>
                <div class="form-group mb-0">
                    <label>Upload dokumen perintah dinas</label>
                    <input class="form-control-file" type="file" name="assignment_documents[]" multiple accept=".pdf,.jpg,.jpeg,.png">
                    <small class="form-text text-muted">Bisa lebih dari satu file. Format PDF/JPG/PNG, maksimal 5 MB per file.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button class="btn btn-info" type="submit">Kirim Approval</button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection

@section('js')
<script>
(function(){
    const csrf = @json($csrf);
    const message = document.getElementById('tripMessage');
    function show(type, text){ message.className = 'alert alert-' + type; message.textContent = text; }
    async function send(url, options){
        const response = await fetch(url, options);
        const payload = await response.json();
        if(!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.');
        return payload;
    }

    document.getElementById('tripForm').addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.target.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const data = new FormData(event.target);
            data.set('_hrd_csrf', csrf);
            await send('HRD-BusinessTrip-Submit', {method: 'POST', body: data, headers: {Accept: 'application/json'}});
            show('success', 'Pengajuan dinas dikirim untuk approval.');
            setTimeout(() => location.reload(), 700);
        } catch(error) {
            show('danger', error.message);
            button.disabled = false;
        }
    });

    document.querySelectorAll('.cancel-trip').forEach(button => button.addEventListener('click', async () => {
        if(!confirm('Batalkan perjalanan dinas ini?')) return;
        const data = new FormData();
        data.set('_hrd_csrf', csrf);
        data.set('id', button.dataset.id);
        try {
            await send('HRD-BusinessTrip-Cancel', {method: 'POST', body: data, headers: {Accept: 'application/json'}});
            location.reload();
        } catch(error) {
            show('danger', error.message);
        }
    }));

    document.querySelectorAll('.settlement-trip').forEach(button => button.addEventListener('click', async () => {
        const type = prompt('Jenis biaya (contoh: transportasi):', 'transportasi');
        if(!type) return;
        const amount = prompt('Total biaya dalam Rupiah:', '0');
        const occurred = prompt('Tanggal biaya (YYYY-MM-DD):', new Date().toISOString().slice(0, 10));
        if(!amount || !occurred) return;
        const data = new FormData();
        data.set('_hrd_csrf', csrf);
        data.set('trip_id', button.dataset.id);
        data.set('expenses', JSON.stringify([{expense_type: type, description: type, quantity: 1, unit_amount: Number(amount), occurred_on: occurred}]));
        try {
            await send('HRD-BusinessTrip-Settlement', {method: 'POST', body: data, headers: {Accept: 'application/json'}});
            location.reload();
        } catch(error) {
            show('danger', error.message);
        }
    }));
})();
</script>
@endsection
