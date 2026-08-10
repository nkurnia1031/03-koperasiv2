@php use app\HRD\Support\CsrfGuard; $csrf=(new CsrfGuard())->token(); $pending=$pending??[]; @endphp
@extends('Layout.html')
@section('isi')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <span class="text-uppercase text-info small font-weight-bold">Finance / Admin</span>
        <h2 class="mb-1">Verifikasi Settlement</h2>
        <p class="text-muted mb-0">Verifikasi pengajuan settlement perjalanan dinas karyawan.</p>
    </div>
</div>
<div id="verifyMessage" class="alert d-none"></div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white"><strong>Menunggu Verifikasi</strong></div>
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
                        <a href="{{ route('HRD-BusinessTrip-PrintSettlement', ['id' => $item->id]) }}" class="btn btn-sm btn-outline-secondary" target="_blank">Lihat Detail</a>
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
    const csrf=@json($csrf), message=document.getElementById('verifyMessage');
    function show(type,text){message.className='alert alert-'+type;message.textContent=text;}
    async function send(url,o){
        const r=await fetch(url,o), p=await r.json();
        if(!r.ok||!p.status)throw new Error(p.message||'Permintaan belum dapat diproses.');
        return p;
    }

    document.querySelectorAll('.verify-btn').forEach(b => b.addEventListener('click', async () => {
        const status = b.dataset.status;
        const note = prompt('Catatan (opsional):', '');
        if (note === null) return;

        const d = new FormData();
        d.set('_hrd_csrf', csrf);
        d.set('trip_id', b.dataset.id);
        d.set('status', status);
        d.set('note', note);

        try {
            await send('HRD-BusinessTrip-Verification-Verify', {method: 'POST', body: d, headers: {Accept: 'application/json'}});
            show('success', 'Verifikasi berhasil disimpan.');
            setTimeout(() => location.reload(), 700);
        } catch(error) {
            show('danger', error.message);
        }
    }));
})();
</script>
@endsection
