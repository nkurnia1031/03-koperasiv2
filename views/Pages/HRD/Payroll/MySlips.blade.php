@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-employee-page payroll-my-slips-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div class="pr-md-3">
            <span class="text-uppercase text-info small font-weight-bold">Layanan Mandiri Karyawan</span>
            <h2 class="mb-1">Slip Gaji Saya</h2>
            <p class="text-muted mb-0">Riwayat ini hanya menampilkan slip dari periode payroll yang sudah difinalkan.</p>
        </div>
        <a class="btn btn-light border mt-2" href="HRD-Guide-Detail?key=hrd-payroll-workflow"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Alur Payroll</a>
    </div>
    @if (count($slips ?? []) === 0)
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <i class="fas fa-file-invoice-dollar fa-2x text-muted mb-3" aria-hidden="true"></i>
                <h3 class="h5">Belum ada slip final</h3>
                <p class="text-muted mb-0">Slip akan muncul setelah payroll periode Anda difinalkan.</p>
            </div>
        </div>
    @else
        <div class="row">
            @foreach ($slips as $slip)
                <div class="col-md-6 col-xl-4 mb-3">
                    <article class="card shadow-sm border-0 h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="text-uppercase text-muted small">Periode</span>
                                    <h3 class="h5 mb-1">{{ $slip->period_code }}</h3>
                                </div>
                                <span class="badge badge-success">Slip final{{ !empty($slip->final_revision) ? ' · revisi #' . (int) $slip->final_revision : '' }}</span>
                            </div>
                            <p class="small text-muted mb-3">{{ $slip->start_date }} – {{ $slip->end_date }}<br>Tanggal bayar {{ $slip->payment_date }}</p>
                            <p class="small mb-3">
                                <strong>Status transfer:</strong> <span class="badge badge-warning">Belum dicatat</span>
                                @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                    'label' => 'Arti status transfer belum dicatat',
                                    'text' => 'Slip final menandakan perhitungan gaji telah disahkan. Proses transfer bank dicatat secara terpisah oleh bagian keuangan.',
                                ])
                            </p>
                            <div class="border-top pt-3 mb-3">
                                <span class="small text-muted">Take home pay</span>
                                <div class="h4 text-success mb-0">Rp {{ number_format((float) $slip->net, 2, ',', '.') }}</div>
                            </div>
                            <a class="btn btn-outline-info btn-sm mt-auto align-self-start" href="HRD-Payroll-My-Slip?period_id={{ (int) $slip->period_id }}"><i class="fas fa-eye mr-1" aria-hidden="true"></i>Lihat Slip</a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
