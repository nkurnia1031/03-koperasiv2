@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page payroll-slip-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <span class="text-uppercase text-info small font-weight-bold">Payroll final</span>
            <h2 class="mb-1">Slip Payroll</h2>
            <p class="text-muted mb-0">Slip berasal dari snapshot immutable finalisasi; sumber payroll tidak diubah.</p>
        </div>
        <a class="btn btn-light mt-2" href="HRD-Payroll-Review?period_id={{ (int)($periodId ?? 0) }}"><i class="fas fa-arrow-left mr-1"></i>Kembali ke review</a>
    </div>
    @if(!$finalization)
        <div class="alert alert-warning">Belum ada finalisasi untuk periode ini.</div>
    @else
        <div class="alert alert-success small">
            <strong>Finalisasi #{{ (int)$finalization->id }}@if(!empty($finalization->revision_no)) · revisi #{{ (int) $finalization->revision_no }}@endif</strong> &middot; hash {{ substr((string)$finalization->final_hash, 0, 16) }}&hellip; &middot; {{ $finalization->finalized_at }}
            @if(!empty($masked))
                &middot; hanya slip Anda yang ditampilkan
            @endif
        </div>
        @forelse($slips as $slip)
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white d-flex justify-content-between"><strong>{{ $slip->employee_name ?? ('Employee #'.$slip->employee_id) }}</strong><span class="badge badge-success">Slip final{{ !empty($slip->final_revision) ? ' · revisi #' . (int) $slip->final_revision : '' }}</span></div>
                <div class="card-body">
                    <div class="small text-muted mb-3">{{ $slip->employee_number ?? '-' }} &middot; Finalized {{ $slip->finalized_at }}</div>
                    <p class="small"><strong>Status transfer:</strong> <span class="badge badge-warning">Belum dicatat</span></p>
                    <div class="row">
                        <div class="col-md-4 mb-2"><div class="small text-muted">Gross</div><strong>{{ number_format((float)$slip->gross, 2, ',', '.') }}</strong></div>
                        <div class="col-md-4 mb-2"><div class="small text-muted">Potongan</div><strong>{{ number_format((float)$slip->deductions, 2, ',', '.') }}</strong></div>
                        <div class="col-md-4 mb-2"><div class="small text-muted">Net diterima</div><strong class="text-success">{{ number_format((float)$slip->net, 2, ',', '.') }}</strong></div>
                    </div>
                    @include('Pages.HRD.Payroll.SlipDetails', ['slipPresentation' => $slip->presentation ?? [], 'slip' => $slip])
                    <div class="small text-muted mt-2">Slip hash: {{ substr((string)$slip->slip_hash, 0, 16) }}&hellip;</div>
                </div>
            </div>
        @empty
            <div class="card card-body text-center text-muted">Slip tidak tersedia untuk scope akses ini.</div>
        @endforelse
    @endif
</div>
@endsection
