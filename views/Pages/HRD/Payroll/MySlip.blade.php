@php
    $slipPresentation = $slipPresentation ?? ['employee_details' => [], 'employer_contributions' => []];
    $employeeDetails = $slipPresentation['employee_details'] ?? [];
    $employerContributions = $slipPresentation['employer_contributions'] ?? [];
@endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div>
            <span class="text-uppercase text-info small font-weight-bold">Snapshot final</span>
            <h2 class="mb-1">Slip Gaji {{ $slip->period_code }}</h2>
            <p class="text-muted mb-0">{{ $slip->start_date }} – {{ $slip->end_date }} · Tanggal bayar {{ $slip->payment_date }}</p>
        </div>
        <a class="btn btn-light mt-2" href="HRD-Payroll-My-Slips"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Riwayat slip</a>
    </div>
    <div class="alert alert-success small"><strong>Final</strong> · difinalkan {{ $slip->finalized_at }} · referensi {{ substr((string) $slip->slip_hash, 0, 16) }}…</div>

    <section class="card shadow-sm border-0 mb-3" aria-labelledby="slipSummaryTitle">
        <div class="card-header bg-white"><h3 id="slipSummaryTitle" class="h5 mb-0">Ringkasan pembayaran</h3></div>
        <div class="card-body"><div class="row">
            <div class="col-md-4 mb-3 mb-md-0"><span class="small text-muted">Pendapatan</span><div class="h4 mb-0">Rp {{ number_format((float) $slip->gross, 2, ',', '.') }}</div></div>
            <div class="col-md-4 mb-3 mb-md-0"><span class="small text-muted">Potongan</span><div class="h4 mb-0">Rp {{ number_format((float) $slip->deductions, 2, ',', '.') }}</div></div>
            <div class="col-md-4"><span class="small text-muted">Take-home pay</span><div class="h4 text-success mb-0">Rp {{ number_format((float) $slip->net, 2, ',', '.') }}</div></div>
        </div></div>
    </section>

    <section class="card shadow-sm border-0 mb-3" aria-labelledby="slipDetailsTitle">
        <div class="card-header bg-white"><h3 id="slipDetailsTitle" class="h5 mb-0">Rincian snapshot final</h3></div>
        @if ($employeeDetails === [])
            <div class="card-body text-muted">Rincian komponen tidak tersedia pada snapshot ini.</div>
        @else
            <div class="table-responsive"><table class="table table-hover w-100 mb-0">
                <thead class="thead-light"><tr><th>Komponen</th><th>Formula dan sumber</th><th class="text-right">Nilai snapshot</th></tr></thead>
                <tbody>
                @foreach ($employeeDetails as $item)
                    @php
                        $source = $item['source_summary'] ?? [];
                        $metadata = $item['metadata'] ?? [];
                        $sourcePeriod = $source['period'] ?? null;
                        $sourcePeriodLabel = is_array($sourcePeriod) ? implode(' – ', array_map('strval', $sourcePeriod)) : (string) ($sourcePeriod ?? '');
                    @endphp
                    <tr>
                        <td><strong>{{ $item['description'] ?? 'Komponen payroll' }}</strong>@if(!empty($metadata['adjustment_reason']))<small class="d-block text-muted">Alasan: {{ $metadata['adjustment_reason'] }}</small>@endif @if(!empty($metadata['adjustment_description']))<small class="d-block">Keterangan: {{ $metadata['adjustment_description'] }}</small>@endif</td>
                        <td>
                            <div>{{ $item['formula_expression'] ?? 'Nilai tersimpan pada snapshot final' }}</div>
                            @if(!empty($metadata['component_version_no']) || !empty($metadata['component_effective_from']))<small class="d-block text-muted">Versi katalog{{ !empty($metadata['component_version_no']) ? ' v' . $metadata['component_version_no'] : '' }}{{ !empty($metadata['component_effective_from']) ? ' · efektif ' . $metadata['component_effective_from'] : '' }}</small>@endif
                            @if(!empty($metadata['effective_from']))<small class="d-block text-muted">Assignment efektif {{ $metadata['effective_from'] }}{{ !empty($metadata['effective_until']) ? ' s.d. ' . $metadata['effective_until'] : ' dan seterusnya' }}</small>@endif
                            @if(!empty($source['code']))<small class="d-block text-muted">Sumber: {{ $source['code'] }}</small>@endif
                            @if(!empty($source['status']))<small class="d-block text-muted">Status sumber: {{ $source['status'] }}</small>@endif
                            @if($sourcePeriodLabel !== '')<small class="d-block text-muted">Periode sumber: {{ $sourcePeriodLabel }}</small>@endif
                            @if(!empty($source['cutoff']))<small class="d-block text-muted">Cutoff: {{ $source['cutoff'] }}</small>@endif
                            @if(($source['source_ids'] ?? []) !== [])<small class="d-block text-muted">ID sumber: {{ implode(', ', array_map('strval', $source['source_ids'])) }}</small>@endif
                            @if(!empty($source['source_hash']))<small class="d-block text-monospace text-muted">Hash sumber: {{ substr($source['source_hash'], 0, 16) }}…</small>@endif
                        </td>
                        <td class="text-right text-nowrap">Rp {{ number_format((float) ($item['amount'] ?? 0), 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>

    <section class="card shadow-sm border-0" aria-labelledby="employerContributionsTitle">
        <div class="card-header bg-white"><h3 id="employerContributionsTitle" class="h5 mb-0">Kontribusi perusahaan · di luar take-home pay</h3></div>
        @if ($employerContributions === [])
            <div class="card-body text-muted">Tidak ada kontribusi perusahaan pada snapshot ini.</div>
        @else
            <div class="table-responsive"><table class="table table-hover w-100 mb-0">
                <thead class="thead-light"><tr><th>Kontribusi</th><th>Formula dan sumber</th><th class="text-right">Nilai snapshot</th></tr></thead>
                <tbody>
                @foreach ($employerContributions as $item)
                    @php
                        $source = $item['source_summary'] ?? [];
                        $metadata = $item['metadata'] ?? [];
                        $sourcePeriod = $source['period'] ?? null;
                        $sourcePeriodLabel = is_array($sourcePeriod) ? implode(' – ', array_map('strval', $sourcePeriod)) : (string) ($sourcePeriod ?? '');
                    @endphp
                    <tr>
                        <td><strong>{{ $item['description'] ?? 'Kontribusi perusahaan' }}</strong>@if(!empty($metadata['adjustment_reason']))<small class="d-block text-muted">Alasan: {{ $metadata['adjustment_reason'] }}</small>@endif @if(!empty($metadata['adjustment_description']))<small class="d-block">Keterangan: {{ $metadata['adjustment_description'] }}</small>@endif</td>
                        <td>
                            <div>{{ $item['formula_expression'] ?? 'Nilai tersimpan pada snapshot final' }}</div>
                            @if(!empty($metadata['component_version_no']) || !empty($metadata['component_effective_from']))<small class="d-block text-muted">Versi katalog{{ !empty($metadata['component_version_no']) ? ' v' . $metadata['component_version_no'] : '' }}{{ !empty($metadata['component_effective_from']) ? ' · efektif ' . $metadata['component_effective_from'] : '' }}</small>@endif
                            @if(!empty($metadata['effective_from']))<small class="d-block text-muted">Assignment efektif {{ $metadata['effective_from'] }}{{ !empty($metadata['effective_until']) ? ' s.d. ' . $metadata['effective_until'] : ' dan seterusnya' }}</small>@endif
                            @if(!empty($source['code']))<small class="d-block text-muted">Sumber: {{ $source['code'] }}</small>@endif
                            @if(!empty($source['status']))<small class="d-block text-muted">Status sumber: {{ $source['status'] }}</small>@endif
                            @if($sourcePeriodLabel !== '')<small class="d-block text-muted">Periode sumber: {{ $sourcePeriodLabel }}</small>@endif
                            @if(!empty($source['cutoff']))<small class="d-block text-muted">Cutoff: {{ $source['cutoff'] }}</small>@endif
                            @if(($source['source_ids'] ?? []) !== [])<small class="d-block text-muted">ID sumber: {{ implode(', ', array_map('strval', $source['source_ids'])) }}</small>@endif
                            @if(!empty($source['source_hash']))<small class="d-block text-monospace text-muted">Hash sumber: {{ substr($source['source_hash'], 0, 16) }}…</small>@endif
                        </td>
                        <td class="text-right text-nowrap">Rp {{ number_format((float) ($item['amount'] ?? 0), 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
</div>
@endsection
