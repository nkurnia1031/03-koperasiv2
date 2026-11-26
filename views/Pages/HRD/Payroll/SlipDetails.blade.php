@php
    $slipPresentation = $slipPresentation ?? [];
    $employeeDetails = $slipPresentation['employee_details'] ?? [];
    $employeeEarnings = $slipPresentation['employee_earnings'] ?? array_values(array_filter($employeeDetails, static fn ($item) => (float) ($item['amount'] ?? 0) >= 0));
    $employeeDeductions = $slipPresentation['employee_deductions'] ?? array_values(array_filter($employeeDetails, static fn ($item) => (float) ($item['amount'] ?? 0) < 0));
    $employerContributions = $slipPresentation['employer_contributions'] ?? [];
    $formulaTrace = $slipPresentation['formula_trace'] ?? [];
    $slipSuffix = (int) ($slip->id ?? 0);
    $detailGroups = [
        ['title' => 'Pendapatan karyawan', 'items' => $employeeEarnings],
        ['title' => 'Potongan karyawan', 'items' => $employeeDeductions],
        ['title' => 'Kontribusi perusahaan · di luar take-home pay', 'items' => $employerContributions],
    ];
@endphp

<div class="payroll-slip-details">
    @foreach ($detailGroups as $groupIndex => $group)
        <section class="card shadow-sm border-0 mb-3" aria-labelledby="slipDetailGroup{{ $slipSuffix }}{{ $groupIndex }}">
            <div class="card-header bg-white"><h3 id="slipDetailGroup{{ $slipSuffix }}{{ $groupIndex }}" class="h5 mb-0">{{ $group['title'] }}</h3></div>
            @if ($group['items'] === [])
                <div class="card-body text-muted">Rincian snapshot untuk bagian ini tidak tersedia.</div>
            @else
                <div class="table-responsive"><table class="table table-hover w-100 mb-0">
                    <thead class="thead-light"><tr><th>Komponen</th><th>Formula dan sumber</th><th class="text-right">Nilai snapshot</th></tr></thead>
                    <tbody>
                    @foreach ($group['items'] as $item)
                        @php
                            $itemSource = $item['source_summary'] ?? [];
                            $itemMetadata = $item['metadata'] ?? [];
                            $itemSourcePeriod = $itemSource['period'] ?? null;
                            $itemSourcePeriodLabel = is_array($itemSourcePeriod) ? implode(' – ', array_map('strval', $itemSourcePeriod)) : (string) ($itemSourcePeriod ?? '');
                        @endphp
                        <tr>
                            <td><strong>{{ $item['description'] ?? 'Komponen payroll' }}</strong>@if(!empty($itemMetadata['adjustment_reason']))<small class="d-block text-muted">Alasan: {{ $itemMetadata['adjustment_reason'] }}</small>@endif @if(!empty($itemMetadata['adjustment_description']))<small class="d-block">Keterangan: {{ $itemMetadata['adjustment_description'] }}</small>@endif</td>
                            <td>
                                <div>{{ $item['formula_expression'] ?? 'Nilai tersimpan pada snapshot final' }}</div>
                                @if(!empty($itemMetadata['component_version_no']) || !empty($itemMetadata['component_effective_from']))<small class="d-block text-muted">Versi katalog{{ !empty($itemMetadata['component_version_no']) ? ' v' . $itemMetadata['component_version_no'] : '' }}{{ !empty($itemMetadata['component_effective_from']) ? ' · efektif ' . $itemMetadata['component_effective_from'] : '' }}</small>@endif
                                @if(!empty($itemMetadata['effective_from']))<small class="d-block text-muted">Assignment efektif {{ $itemMetadata['effective_from'] }}{{ !empty($itemMetadata['effective_until']) ? ' s.d. ' . $itemMetadata['effective_until'] : ' dan seterusnya' }}</small>@endif
                                @if(!empty($itemSource['code']))<small class="d-block text-muted">Sumber: {{ $itemSource['code'] }}</small>@endif
                                @if(!empty($itemSource['status']))<small class="d-block text-muted">Status sumber: {{ $itemSource['status'] }}</small>@endif
                                @if($itemSourcePeriodLabel !== '')<small class="d-block text-muted">Periode sumber: {{ $itemSourcePeriodLabel }}</small>@endif
                                @if(!empty($itemSource['cutoff']))<small class="d-block text-muted">Cutoff: {{ $itemSource['cutoff'] }}</small>@endif
                                @if(($itemSource['source_ids'] ?? []) !== [])<small class="d-block text-muted">ID sumber: {{ implode(', ', array_map('strval', $itemSource['source_ids'])) }}</small>@endif
                                @if(!empty($itemSource['source_hash']))<small class="d-block text-monospace text-muted">Hash sumber: {{ substr($itemSource['source_hash'], 0, 16) }}…</small>@endif
                            </td>
                            <td class="text-right text-nowrap">Rp {{ number_format((float) ($item['amount'] ?? 0), 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
    @endforeach

    <section class="card shadow-sm border-0 mb-3" aria-labelledby="slipFormulaTrace{{ $slipSuffix }}">
        <div class="card-header bg-white"><h3 id="slipFormulaTrace{{ $slipSuffix }}" class="h5 mb-0">Jejak formula snapshot</h3></div>
        @if ($formulaTrace === [])
            <div class="card-body text-muted">Jejak formula tidak tersedia pada snapshot ini.</div>
        @else
            <div class="table-responsive"><table class="table table-hover w-100 mb-0">
                <thead class="thead-light"><tr><th>Komponen</th><th>Formula dan sumber</th><th class="text-right">Hasil</th></tr></thead>
                <tbody>
                @foreach ($formulaTrace as $trace)
                    @php
                        $traceSource = $trace['source_summary'] ?? [];
                        $tracePeriod = $traceSource['period'] ?? null;
                        $tracePeriodLabel = is_array($tracePeriod) ? implode(' – ', array_map('strval', $tracePeriod)) : (string) ($tracePeriod ?? '');
                    @endphp
                    <tr>
                        <td><strong>{{ $trace['component_name'] ?? $trace['component_code'] ?? 'Komponen payroll' }}</strong><small class="d-block text-muted">{{ $trace['component_code'] ?? '' }}</small></td>
                        <td>
                            <div>{{ $trace['formula_expression'] ?? $trace['formula'] ?? 'Formula tersimpan pada snapshot final' }}</div>
                            @if(!empty($traceSource['code']))<small class="d-block text-muted">Sumber: {{ $traceSource['code'] }}</small>@endif
                            @if(!empty($traceSource['status']))<small class="d-block text-muted">Status sumber: {{ $traceSource['status'] }}</small>@endif
                            @if($tracePeriodLabel !== '')<small class="d-block text-muted">Periode sumber: {{ $tracePeriodLabel }}</small>@endif
                            @if(!empty($traceSource['cutoff']))<small class="d-block text-muted">Cutoff: {{ $traceSource['cutoff'] }}</small>@endif
                            @if(!empty($traceSource['source_hash']))<small class="d-block text-monospace text-muted">Hash sumber: {{ substr($traceSource['source_hash'], 0, 16) }}…</small>@endif
                        </td>
                        <td class="text-right text-nowrap">Rp {{ number_format((float) ($trace['amount'] ?? 0), 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
</div>
