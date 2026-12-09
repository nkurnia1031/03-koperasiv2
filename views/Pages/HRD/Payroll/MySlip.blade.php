@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-employee-page payroll-my-slip-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div class="pr-md-3">
            <span class="text-uppercase text-info small font-weight-bold">Snapshot final</span>
            <h2 class="mb-1">Slip Gaji {{ $slip->period_code }}</h2>
            <p class="text-muted mb-0">{{ $slip->start_date }} – {{ $slip->end_date }} · Tanggal bayar {{ $slip->payment_date }}</p>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-2" style="gap:.5rem;">
            <a class="btn btn-light border" href="HRD-Guide-Detail?key=hrd-payroll-workflow"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Alur Payroll</a>
            <a class="btn btn-light" href="HRD-Payroll-My-Slips"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Riwayat Slip</a>
        </div>
    </div>
    <div class="alert alert-light border small" role="status">
        <div><strong>Status slip:</strong> <span class="badge badge-success">Final{{ !empty($slip->final_revision) ? ' · revisi #' . (int) $slip->final_revision : '' }}</span> · difinalkan {{ $slip->finalized_at }}</div>
        <div class="mt-1">
            <strong>Status transfer:</strong> <span class="badge badge-warning">Belum dicatat</span> · slip final tidak berarti transfer bank sudah dilakukan.
            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                'label' => 'Perbedaan status slip dan transfer bank',
                'text' => 'Status Final berarti rincian gaji Anda sudah disetujui dan dikunci. Transfer dana ke rekening dilakukan secara terpisah oleh bagian keuangan.',
            ])
        </div>
        <div class="text-muted mt-1">Referensi {{ substr((string) $slip->slip_hash, 0, 16) }}…</div>
    </div>

    <section class="card shadow-sm border-0 mb-3" aria-labelledby="slipSummaryTitle">
        <div class="card-header bg-white">
            <div class="d-flex align-items-center">
                <h3 id="slipSummaryTitle" class="h5 mb-0">Ringkasan pembayaran</h3>
                @include('Pages.HRD.Payroll.Partials.HelpTip', [
                    'label' => 'Cara membaca ringkasan slip gaji',
                    'text' => 'Take-home pay adalah total pendapatan dikurangi potongan karyawan. Kontribusi perusahaan (misalnya BPJS bagian pemberi kerja) ditampilkan terpisah dan tidak memotong gaji bersih Anda.',
                ])
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3 mb-md-0">
                    <span class="small text-muted">Pendapatan</span>
                    <div class="h4 mb-0">Rp {{ number_format((float) $slip->gross, 2, ',', '.') }}</div>
                </div>
                <div class="col-md-4 mb-3 mb-md-0">
                    <span class="small text-muted">Potongan</span>
                    <div class="h4 mb-0">Rp {{ number_format((float) $slip->deductions, 2, ',', '.') }}</div>
                </div>
                <div class="col-md-4">
                    <span class="small text-muted">Take-home pay</span>
                    <div class="h4 text-success mb-0">Rp {{ number_format((float) $slip->net, 2, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </section>

    @include('Pages.HRD.Payroll.SlipDetails', ['slipPresentation' => $slipPresentation ?? [], 'slip' => $slip, 'collapseTechnicalTrace' => true])
</div>
@endsection
