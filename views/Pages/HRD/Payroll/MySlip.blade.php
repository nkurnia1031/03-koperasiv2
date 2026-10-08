@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4"><div><span class="text-uppercase text-info small font-weight-bold">Snapshot final</span><h2 class="mb-1">Slip Gaji {{ $slip->period_code }}</h2><p class="text-muted mb-0">{{ $slip->start_date }} – {{ $slip->end_date }} · Tanggal bayar {{ $slip->payment_date }}</p></div><a class="btn btn-light mt-2" href="HRD-Payroll-My-Slips"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Riwayat slip</a></div>
    <div class="alert alert-success small"><strong>Final</strong> · difinalkan {{ $slip->finalized_at }} · referensi {{ substr((string) $slip->slip_hash, 0, 16) }}…</div>
    <section class="card shadow-sm border-0 mb-3" aria-labelledby="slipSummaryTitle"><div class="card-header bg-white"><h3 id="slipSummaryTitle" class="h5 mb-0">Ringkasan pembayaran</h3></div><div class="card-body"><div class="row"><div class="col-md-4 mb-3 mb-md-0"><span class="small text-muted">Pendapatan</span><div class="h4 mb-0">Rp {{ number_format((float) $slip->gross, 0, ',', '.') }}</div></div><div class="col-md-4 mb-3 mb-md-0"><span class="small text-muted">Potongan</span><div class="h4 mb-0">Rp {{ number_format((float) $slip->deductions, 0, ',', '.') }}</div></div><div class="col-md-4"><span class="small text-muted">Diterima</span><div class="h4 text-success mb-0">Rp {{ number_format((float) $slip->net, 0, ',', '.') }}</div></div></div></div></section>
    <section class="card shadow-sm border-0" aria-labelledby="slipDetailsTitle"><div class="card-header bg-white"><h3 id="slipDetailsTitle" class="h5 mb-0">Rincian snapshot</h3></div>
        @if (empty($slip->snapshot->details))<div class="card-body text-muted">Rincian komponen tidak tersedia pada snapshot ini.</div>
        @else<div class="table-responsive"><table class="table table-hover w-100 mb-0"><thead class="thead-light"><tr><th>Komponen</th><th>Jumlah</th><th>Nilai snapshot</th></tr></thead><tbody>@foreach ($slip->snapshot->details as $item)<tr><td>{{ $item->description ?? $item->component_name ?? $item->component_code ?? 'Komponen payroll' }}</td><td>{{ $item->quantity ?? '-' }}</td><td>Rp {{ number_format((float) ($item->amount ?? 0), 0, ',', '.') }}</td></tr>@endforeach</tbody></table></div>@endif
    </section>
</div>
@endsection
