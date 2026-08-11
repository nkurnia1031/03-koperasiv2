@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $pending = $pending ?? [];
    $trips = $trips ?? [];
@endphp
@extends('Layout.html')
@section('isi')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <span class="text-uppercase text-info small font-weight-bold">Finance / Admin</span>
        <h2 class="mb-1">Klaim Dinas</h2>
        <p class="text-muted mb-0">Input biaya reimbursement manual dan verifikasi klaim perjalanan dinas.</p>
    </div>
</div>

<div id="verifyMessage" class="alert d-none"></div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white"><strong>Input Komponen Klaim Manual</strong></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>Karyawan</th>
                    <th>Nomor</th>
                    <th>Nama Dinas</th>
                    <th>Periode</th>
                    <th>Status</th>
                    <th>Total Manual</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($trips as $item)
                <tr>
                    <td>{{ $item->employee_name }}</td>
                    <td>{{ $item->trip_number }}</td>
                    <td>{{ $item->trip_name ?? $item->purpose }}</td>
                    <td>{{ date('d M Y', strtotime($item->start_date)) }} - {{ date('d M Y', strtotime($item->end_date)) }}</td>
                    <td><span class="badge badge-info">{{ $item->status }}</span></td>
                    <td>Rp {{ number_format((float)$item->manual_claim_total, 0, ',', '.') }}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-info claim-cost-btn" data-id="{{ $item->id }}">Input Klaim</button>
                        <a href="{{ route('HRD-BusinessTrip-Verification-PrintSppd', ['id' => $item->id]) }}" class="btn btn-sm btn-outline-secondary" target="_blank">SPPD</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan dinas yang dapat dikelola.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white"><strong>Settlement Menunggu Verifikasi</strong></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>Karyawan</th>
                    <th>Trip Number</th>
                    <th>Tujuan</th>
                    <th>Total Expense</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pending as $item)
                <tr>
                    <td>{{ $item->employee_name }}</td>
                    <td>{{ $item->trip_number }}</td>
                    <td>{{ $item->purpose }}</td>
                    <td>Rp {{ number_format($item->total_expense, 0, ',', '.') }}</td>
                    <td>
                        <a href="{{ route('HRD-BusinessTrip-Verification-PrintSettlement', ['id' => $item->id]) }}" class="btn btn-sm btn-outline-secondary" target="_blank">Lihat Detail</a>
                        <button class="btn btn-sm btn-success verify-btn" data-id="{{ $item->id }}" data-status="verified">Approve</button>
                        <button class="btn btn-sm btn-danger verify-btn" data-id="{{ $item->id }}" data-status="returned">Return</button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada settlement yang menunggu verifikasi.</td></tr>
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
    const message = document.getElementById('verifyMessage');
    function show(type, text){ message.className = 'alert alert-' + type; message.textContent = text; }
    async function send(url, options){
        const response = await fetch(url, options);
        const payload = await response.json();
        if(!response.ok || !payload.status) throw new Error(payload.message || 'Permintaan belum dapat diproses.');
        return payload;
    }

    document.querySelectorAll('.claim-cost-btn').forEach(button => button.addEventListener('click', async () => {
        const fields = [
            ['transport_darat', 'Transport darat'],
            ['uang_makan_harian', 'Uang makan harian'],
            ['klaim_pesawat', 'Klaim pesawat'],
            ['klaim_transport', 'Klaim transport'],
            ['uang_saku_harian', 'Uang saku harian']
        ];
        const data = new FormData();
        data.set('_hrd_csrf', csrf);
        data.set('trip_id', button.dataset.id);
        for (const [key, label] of fields) {
            const value = prompt(label + ' (Rp):', '0');
            if (value === null) return;
            data.set(key, value || '0');
        }
        try {
            await send('HRD-BusinessTrip-ClaimCosts', {method: 'POST', body: data, headers: {Accept: 'application/json'}});
            show('success', 'Komponen klaim dinas berhasil disimpan.');
            setTimeout(() => location.reload(), 700);
        } catch(error) {
            show('danger', error.message);
        }
    }));

    document.querySelectorAll('.verify-btn').forEach(button => button.addEventListener('click', async () => {
        const status = button.dataset.status;
        const note = prompt('Catatan (opsional):', '');
        if (note === null) return;
        const data = new FormData();
        data.set('_hrd_csrf', csrf);
        data.set('trip_id', button.dataset.id);
        data.set('status', status);
        data.set('note', note);
        try {
            await send('HRD-BusinessTrip-Verification-Verify', {method: 'POST', body: data, headers: {Accept: 'application/json'}});
            show('success', 'Verifikasi berhasil disimpan.');
            setTimeout(() => location.reload(), 700);
        } catch(error) {
            show('danger', error.message);
        }
    }));
})();
</script>
@endsection
