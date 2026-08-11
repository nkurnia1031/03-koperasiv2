@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $employees = $employees ?? [];
    $orders = $orders ?? [];
    $maximumHours = (int)($maximum_hours ?? 60);
@endphp
@extends('Layout.html')
@section('isi')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <span class="text-uppercase text-info small font-weight-bold">HRD / Overtime</span>
        <h2 class="mb-1">{{ $title }}</h2>
        <p class="text-muted mb-0">Buat perintah lembur resmi, lalu pantau rekapan dan SPKL.</p>
    </div>
</div>

<div id="recapMessage" class="alert d-none"></div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
        <div><strong>Batas lembur bulanan</strong><div class="small text-muted">Batas ini dipakai saat karyawan mengirim pengajuan baru.</div></div>
        <form id="overtimeLimitForm" class="form-inline mt-3 mt-md-0">
            <label class="mr-2" for="maximumHours">Jam per bulan</label>
            <input id="maximumHours" class="form-control mr-2" type="number" name="maximum_hours" min="1" max="200" value="{{ $maximumHours }}" required>
            <button class="btn btn-outline-info" type="submit">Simpan batas</button>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white"><strong>Buat Perintah Lembur</strong></div>
    <div class="card-body">
        <form id="overtimeOrderForm" class="row">
            <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
            <div class="form-group col-md-4">
                <label>Karyawan</label>
                <select class="form-control" name="employee_id" required>
                    <option value="">Pilih karyawan</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->nama }} - {{ $employee->idAnggota }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-3">
                <label>Tanggal</label>
                <input class="form-control" type="date" name="work_date" required>
            </div>
            <div class="form-group col-md-5">
                <label>Deskripsi perintah</label>
                <input class="form-control" name="description" required placeholder="Contoh: Lembur input data closing akhir bulan">
            </div>
            <div class="form-group col-12 mb-0">
                <button class="btn btn-info" type="submit">Simpan Perintah</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>Perintah Lembur Aktif</strong>
        <span class="badge badge-light">{{ count($orders) }} data</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>Nomor</th>
                    <th>Karyawan</th>
                    <th>Tanggal</th>
                    <th>Deskripsi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ $order->nama }}</td>
                    <td>{{ date('d M Y', strtotime($order->work_date)) }}</td>
                    <td>{{ $order->description }}</td>
                    <td><span class="badge badge-success">{{ $order->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada perintah lembur aktif.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <form method="GET" action="" class="form-inline">
            <label class="mr-2">Bulan:</label>
            <input type="month" name="month" value="{{ $month }}" class="form-control mr-2" required>
            <button type="submit" class="btn btn-info">Tampilkan</button>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0 mt-4">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>NO</th>
                    <th>NOPEK</th>
                    <th>NAMA</th>
                    <th>DATE</th>
                    <th>TIME IN / OUT</th>
                    <th>TOTAL</th>
                    <th>STATUS</th>
                    <th>DOC</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->nopek }}</td>
                    <td>{{ $item->nama }}</td>
                    <td>{{ date('d M Y', strtotime($item->work_date)) }}</td>
                    <td>{{ date('H:i', strtotime($item->planned_start)) }} - {{ date('H:i', strtotime($item->planned_end)) }}</td>
                    <td>{{ round((float)($item->eligible_minutes ?? 0) / 60, 2) }} Jam</td>
                    <td><span class="badge badge-info">{{ $item->status }}</span></td>
                    <td>
                        <a href="?route=HRD-Overtime-Pdf&id={{ $item->id }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Cetak SPKL">
                            <i class="fas fa-file-pdf"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">Belum ada data rekapan lembur.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('js')
<script>
(function(){
    const csrf = @json($csrf);
    const message = document.getElementById('recapMessage');
    function show(type, text){message.className='alert alert-'+type;message.textContent=text;}
    async function send(url, options){
        const response = await fetch(url, options);
        const payload = await response.json();
        if(!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.');
        return payload;
    }

    document.getElementById('overtimeOrderForm').addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.target.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const data = new FormData(event.target);
            data.set('_hrd_csrf', csrf);
            await send('HRD-Overtime-Order', {method:'POST', body:data, headers:{Accept:'application/json'}});
            show('success', 'Perintah lembur berhasil dibuat.');
            setTimeout(() => location.reload(), 700);
        } catch(error) {
            show('danger', error.message);
            button.disabled = false;
        }
    });

    document.getElementById('overtimeLimitForm').addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.target.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const data = new FormData(event.target);
            data.set('_hrd_csrf', csrf);
            await send('HRD-Overtime-Limit', {method:'POST', body:data, headers:{Accept:'application/json'}});
            show('success', 'Batas lembur berhasil diperbarui.');
        } catch(error) {
            show('danger', error.message);
        } finally {
            button.disabled = false;
        }
    });
</script>
@endsection
