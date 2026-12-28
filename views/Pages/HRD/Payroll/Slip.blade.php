@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page payroll-slip-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div class="pr-md-3">
            <span class="text-uppercase text-info small font-weight-bold">Payroll · Slip Final</span>
            <h2 class="mb-1">Slip Payroll</h2>
            <p class="text-muted mb-0">Slip berasal dari snapshot immutable finalisasi; sumber payroll tidak diubah.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-2">
            <a class="btn btn-light mr-2 mb-2" href="HRD-Payroll-Review?period_id={{ (int) ($periodId ?? 0) }}"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Review</a>
            @if(!empty($canViewPayments) && !empty($periodId))
                <a class="btn btn-outline-primary mb-2" href="HRD-Payroll-Payments?period_id={{ (int) $periodId }}"><i class="fas fa-receipt mr-1" aria-hidden="true"></i>Pembayaran</a>
            @endif
        </div>
    </div>

    @include('Pages.HRD.Payroll.Partials.WorkflowStepper', [
        'activeStep' => 5,
        'periodId' => !empty($periodId) ? (int) $periodId : null,
        'guideKey' => 'hrd-payroll-workflow',
        'guideLabel' => 'Panduan Alur Payroll',
        'stepperPermissions' => $stepperPermissions ?? [],
        'hint' => 'Slip final bersifat permanen (immutable). Untuk mencatat bukti transfer atau menyelesaikan selisih revisi, buka halaman Pembayaran.',
    ])

    @if(!$finalization)
        <div class="alert alert-warning">Belum ada finalisasi untuk periode ini.</div>
    @else
        <div class="alert alert-success small">
            <strong>Finalisasi #{{ (int) $finalization->id }}@if(!empty($finalization->revision_no)) · revisi #{{ (int) $finalization->revision_no }}@endif</strong> &middot; hash {{ substr((string) $finalization->final_hash, 0, 16) }}&hellip; &middot; {{ $finalization->finalized_at }}
            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                'label' => 'Snapshot finalisasi immutable',
                'text' => 'Hash finalisasi menandai bahwa angka slip sudah dikunci secara permanen. Perubahan di kemudian hari hanya dapat dilakukan melalui revisi baru di periode yang sama.',
            ])
            @if(!empty($masked))
                &middot; hanya slip Anda yang ditampilkan
            @endif
        </div>
        @forelse($slips as $slip)
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
                    <strong>{{ $slip->employee_name ?? ('Employee #' . $slip->employee_id) }}</strong>
                    <span class="badge badge-success">Slip final{{ !empty($slip->final_revision) ? ' · revisi #' . (int) $slip->final_revision : '' }}</span>
                </div>
                <div class="card-body">
                    <div class="small text-muted mb-3">{{ $slip->employee_number ?? '-' }} &middot; Finalized {{ $slip->finalized_at }}</div>
                    <p class="small">
                        <strong>Status transfer:</strong> <span class="badge badge-warning">Belum dicatat</span>
                        @include('Pages.HRD.Payroll.Partials.HelpTip', [
                            'label' => 'Status transfer manual',
                            'text' => 'Finalisasi hanya mengunci angka slip. Pencatatan transfer bank aktual dan bukti pembayaran dilakukan secara terpisah pada menu Pembayaran.',
                        ])
                    </p>
                    <div class="row mb-2">
                        <div class="col-md-4 mb-2"><div class="small text-muted">Gross</div><strong>Rp {{ number_format((float) $slip->gross, 2, ',', '.') }}</strong></div>
                        <div class="col-md-4 mb-2"><div class="small text-muted">Potongan</div><strong>Rp {{ number_format((float) $slip->deductions, 2, ',', '.') }}</strong></div>
                        <div class="col-md-4 mb-2"><div class="small text-muted">Net diterima</div><strong class="text-success">Rp {{ number_format((float) $slip->net, 2, ',', '.') }}</strong></div>
                    </div>
                    @include('Pages.HRD.Payroll.SlipDetails', ['slipPresentation' => $slip->presentation ?? [], 'slip' => $slip, 'collapseTechnicalTrace' => false])
                    <div class="small text-muted mt-2">Slip hash: {{ substr((string) $slip->slip_hash, 0, 16) }}&hellip;</div>
                </div>
            </div>
        @empty
            <div class="card card-body text-center text-muted">Slip tidak tersedia untuk scope akses ini.</div>
        @endforelse
    @endif
</div>
@endsection
