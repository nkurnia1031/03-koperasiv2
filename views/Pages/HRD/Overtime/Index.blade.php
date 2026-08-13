@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $overtime = $overtime ?? [];
    $orders = $overtime['orders'] ?? [];
@endphp
@extends('Layout.html')
@section('isi')
<div class="kj-page hrd-employee-page">
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <span class="text-uppercase text-info small font-weight-bold">Employee Self Service</span>
        <h2 class="mb-1">Lembur</h2>
        <p class="text-muted mb-0">Lembur hanya bisa diajukan jika ada perintah resmi dari manajemen untuk tanggal tersebut.</p>
    </div>
    <button data-tour-action="create" class="btn btn-info mt-2" data-toggle="modal" data-target="#overtimeModal">
        <i class="fas fa-plus mr-1"></i>Ajukan Lembur
    </button>
</div>

<div id="overtimeMessage" class="alert d-none"></div>

@if(empty($overtime['employee']))
    <div class="alert alert-warning">Profil karyawan aktif belum tersedia.</div>
@else
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Perintah Lembur Aktif</strong>
            <span class="badge badge-light">{{ count($orders) }} perintah</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Nomor</th>
                        <th>Tanggal</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>{{ $order->order_number }}</td>
                        <td>{{ date('d M Y', strtotime($order->work_date)) }}</td>
                        <td>{{ $order->description }}</td>
                        <td><span class="badge badge-success">{{ $order->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada perintah lembur aktif untuk Anda.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white"><strong>Riwayat Pengajuan</strong></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Nomor</th>
                        <th>Tanggal</th>
                        <th>Bukti</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse(($overtime['requests'] ?? []) as $item)
                    <tr>
                        <td>{{ $item->request_number }}</td>
                        <td>{{ date('d M Y', strtotime($item->work_date)) }}</td>
                        <td>{{ (int)($item->actual_minutes ?? 0) }} menit</td>
                        <td><span class="badge badge-info">{{ $item->status }}</span></td>
                        <td>
                            @if(in_array($item->status, ['draft', 'submitted', 'in_approval'], true))
                                <button class="btn btn-sm btn-outline-danger cancel-overtime" data-id="{{ $item->id }}">Batalkan</button>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pengajuan lembur.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="modal fade" id="overtimeModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="overtimeForm">
            <div class="modal-header">
                <h5 class="modal-title">Ajukan Lembur</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                <div class="alert alert-info small">
                    Pilih perintah lembur resmi terlebih dahulu. Jika tidak ada perintah aktif, hubungi manajemen.
                </div>
                <div class="form-group">
                    <label>Perintah lembur resmi <span class="text-danger">*</span></label>
                    <select class="form-control" name="order_id" required>
                        <option value="">Pilih perintah</option>
                        @foreach($orders as $order)
                            <option value="{{ $order->id }}">{{ $order->order_number }} - {{ date('d M Y', strtotime($order->work_date)) }} - {{ $order->description }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Tanggal kerja <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" name="work_date" required>
                    <small class="text-muted">Harus memiliki bukti check-in dan check-out pada tanggal yang sama.</small>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Rencana mulai <span class="text-danger">*</span></label>
                        <input class="form-control" type="datetime-local" name="planned_start" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Rencana selesai <span class="text-danger">*</span></label>
                        <input class="form-control" type="datetime-local" name="planned_end" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Jenis pekerjaan</label>
                    <input class="form-control" name="project" maxlength="160" placeholder="Contoh: Penginputan payroll akhir bulan">
                </div>
                <div class="form-group">
                    <label>Justifikasi / alasan <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="reason" rows="3" required></textarea>
                </div>
                <div class="form-group mb-0">
                    <label>Catatan bukti / pengawas</label>
                    <input class="form-control" name="evidence_notes" maxlength="255" placeholder="Opsional">
                </div>
                <small class="text-muted d-block mt-2">Actual minutes diverifikasi dari absensi. Rekap lembur menjadi SPKL setelah approval selesai.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button class="btn btn-info" type="submit">Kirim Pengajuan</button>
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
    const message = document.getElementById('overtimeMessage');
    function show(type, text){message.className='alert alert-'+type;message.textContent=text;}
    async function send(url, options){
        const response = await fetch(url, options);
        const payload = await response.json();
        if(!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.');
        return payload;
    }

    document.getElementById('overtimeForm').addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.target.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const data = new FormData(event.target);
            data.set('_hrd_csrf', csrf);
            await send('HRD-Overtime-Submit', {method:'POST', body:data, headers:{Accept:'application/json'}});
            show('success', 'Pengajuan lembur dikirim.');
            setTimeout(() => location.reload(), 700);
        } catch(error) {
            show('danger', error.message);
            button.disabled = false;
        }
    });

    document.querySelectorAll('.cancel-overtime').forEach(button => button.addEventListener('click', async () => {
        if(!confirm('Batalkan pengajuan lembur ini?')) return;
        const data = new FormData();
        data.set('_hrd_csrf', csrf);
        data.set('id', button.dataset.id);
        try {
            await send('HRD-Overtime-Cancel', {method:'POST', body:data, headers:{Accept:'application/json'}});
            location.reload();
        } catch(error) {
            show('danger', error.message);
        }
    }));
})();
</script>
@endsection
