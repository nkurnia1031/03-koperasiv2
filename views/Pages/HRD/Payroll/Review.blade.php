@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $review = $review ?? ['period' => null, 'rows' => [], 'components' => []];
    $period = $review['period'] ?? null;
    $approval = $review['approval'] ?? null;
    $rows = $review['rows'] ?? [];
    $components = $review['components'] ?? [];
    $calculationRuns = $calculationRuns ?? [];
    $activeRun = $calculationRuns['active'] ?? null;
    $latestRun = $calculationRuns['latest'] ?? null;
    $approvalBinding = $approvalBinding ?? null;
    $activeEmployees = $calculationRuns['active_employees'] ?? [];
    $latestEmployees = $calculationRuns['latest_employees'] ?? [];
    $lateOvertimeCandidates = $lateOvertimeCandidates ?? [];
    $workTimeCorrections = $workTimeCorrections ?? [];
    $canCreateWorkTimeCorrection = !empty($canCreateWorkTimeCorrection);
    $canDecideWorkTimeCorrection = !empty($canDecideWorkTimeCorrection);
    $canConfirmZero = !empty($canConfirmZero);
    $employeeNames = [];
    foreach ($rows as $reviewRow) {
        $reviewPayroll = $reviewRow['payroll'] ?? null;
        if ($reviewPayroll) {
            $employeeNames[(int) ($reviewPayroll->employee_id ?? 0)] = $reviewPayroll->employee_name ?? ('Karyawan #' . (int) ($reviewPayroll->employee_id ?? 0));
        }
    }
    $periodStatus = strtolower(trim((string) ($period->status ?? '')));
    $approvalPending = $approval && in_array((string) ($approval->status ?? ''), ['submitted', 'in_progress'], true);
    $workTimePeriodEditable = $period && in_array($periodStatus, ['draft', 'calculating', 'review'], true) && !$approvalPending;
    $latestRunComplete = $latestRun && ($latestRun['status'] ?? '') === 'complete';
    $activeRunMatchesLatest = $activeRun && $latestRun && (int) ($activeRun['run_id'] ?? 0) === (int) ($latestRun['run_id'] ?? 0);
    $canSubmitReview = $period && $periodStatus === 'review' && !empty($canAdjust) && $latestRunComplete && $activeRunMatchesLatest && !$approvalPending;
    $canRecalculatePeriod = !empty($canRecalculate) && $period && $latestRun
        && in_array($periodStatus, ['draft', 'review'], true)
        && !$approvalPending;
    $lateOvertimeAllocationNeedsReview = false;
    foreach ($lateOvertimeCandidates as $candidate) {
        if ((int) ($candidate['allocated_period_id'] ?? 0) === (int) ($period->id ?? 0)
            && (int) ($candidate['allocated_review_required'] ?? 0) === 1
        ) {
            $lateOvertimeAllocationNeedsReview = true;
            break;
        }
    }
    $activeStep = $periodStatus === 'finalized'
        ? 4
        : (($approvalPending || $periodStatus === 'approved' || $periodStatus === 'pending_approval') ? 3 : 2);
@endphp
@extends('Layout.html')

@section('css')
<style>
    .payroll-review-page .review-metric { min-width: 7rem; }
    .payroll-review-page .adjustment-row td { vertical-align: top; }
    .payroll-review-page .run-meta { min-width: 10rem; }
    .payroll-review-page .formula-table td { vertical-align: top; }
    .payroll-review-page .trace-source { min-width: 15rem; }
    .payroll-review-page .correction-table td { vertical-align: top; }
    @media (max-width: 575.98px) {
        .payroll-review-page .review-actions { width: 100%; }
        .payroll-review-page .review-actions .btn { width: 100%; margin: .25rem 0 0 !important; }
        .payroll-review-page .table { min-width: 720px; }
        .payroll-review-page .run-meta { min-width: 0; }
    }
</style>
@endsection

@section('isi')
<div class="kj-page hrd-admin-page payroll-review-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div class="pr-md-3">
            <div class="d-flex align-items-center">
                <span class="text-uppercase text-info small font-weight-bold">Payroll · Maker-Checker</span>
                @include('Pages.HRD.Payroll.Partials.HelpTip', [
                    'label' => 'Alur persetujuan maker-checker',
                    'text' => 'Maker (Admin/Bendahara) menyusun draft dan koreksi, lalu mengirim revisi lengkap ke alur persetujuan (Bendahara lalu Pimpinan). Persetujuan mengunci revisi kalkulasi tertentu agar angka tidak berubah sebelum finalisasi.',
                ])
            </div>
            <h2 class="mb-1">Review dan Penyesuaian</h2>
            <p class="text-muted mb-0">Absensi asli tidak diubah; koreksi ini hanya berlaku pada payroll periode ini.</p>
        </div>
        <div class="review-actions mt-2" id="payrollReviewActions">
            @if(!isset($stepperPermissions) || !empty($stepperPermissions['prepare']))
                <a class="btn btn-light mr-1" href="HRD-Payroll"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Payroll</a>
            @endif
            @if($canSubmitReview)
                <button class="btn btn-info" id="SubmitApproval" type="button" data-period-id="{{ (int) $period->id }}"><i class="fas fa-paper-plane mr-1" aria-hidden="true"></i>Kirim ke Approval</button>
            @endif
            @if($approval && !empty($canApprove) && in_array((string) ($approval->status ?? ''), ['submitted', 'in_progress'], true))
                @if($approvalBinding)
                    <button class="btn btn-success ml-1 approval-decision" type="button" data-request-id="{{ (int) $approval->id }}" data-decision="approved" aria-describedby="payrollApprovalSummary">Setujui</button>
                @endif
                <button class="btn btn-outline-warning ml-1 approval-decision" type="button" data-request-id="{{ (int) $approval->id }}" data-decision="returned" aria-describedby="payrollApprovalSummary">Kembalikan</button>
                <button class="btn btn-outline-danger ml-1 approval-decision" type="button" data-request-id="{{ (int) $approval->id }}" data-decision="rejected" aria-describedby="payrollApprovalSummary">Tolak</button>
            @endif
            @if(!empty($canAdjust))
                <button class="btn btn-outline-info ml-1" type="button" data-toggle="modal" data-target="#adjustmentModal"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Adjustment Satu Periode</button>
            @endif
        </div>
    </div>

    @include('Pages.HRD.Payroll.Partials.WorkflowStepper', [
        'activeStep' => $activeStep,
        'periodId' => $period ? (int) $period->id : null,
        'guideKey' => 'hrd-payroll-workflow',
        'guideLabel' => 'Panduan Alur Payroll',
        'stepperPermissions' => $stepperPermissions ?? [],
        'hint' => 'Periksa snapshot kalkulasi, selesaikan blocker, dan tinjau angka per karyawan terlebih dahulu; form koreksi menit kerja tersedia di bagian bawah halaman.',
    ])

    <div id="payrollApprovalSummary">
        @if($approval)
            <div class="alert alert-secondary small" role="status">
                Approval: <strong>{{ $approval->status }}</strong>@if(!empty($approval->action_label)) · {{ $approval->action_label }}@endif
                @include('Pages.HRD.Payroll.Partials.HelpTip', [
                    'label' => 'Alur persetujuan maker-checker dan revisi terikat',
                    'text' => 'Persetujuan mengunci revisi kalkulasi dan fingerprint tertentu. Jika ada perubahan baru setelah pengajuan, hitung ulang draft dan ajukan ulang agar angka yang disetujui selalu persis sama.',
                ])
                @if($approvalBinding)
                    <span class="d-block mt-1">Revisi terikat: run <strong>#{{ (int) $approvalBinding->calculation_run_id }}</strong> · revisi <strong>#{{ (int) $approvalBinding->revision_no }}</strong> · {{ (int) $approvalBinding->employee_count }} karyawan · {{ (int) $approvalBinding->adjustment_count }} adjustment · fingerprint <code>{{ substr((string) $approvalBinding->binding_fingerprint, 0, 16) }}…</code></span>
                @elseif(in_array((string) ($approval->status ?? ''), ['submitted', 'in_progress', 'approved'], true))
                    <span class="d-block mt-1 text-danger">Pengajuan lama belum mengunci snapshot revisi. Kembalikan pengajuan lalu ajukan ulang dari revisi lengkap yang aktif.</span>
                @endif
            </div>
        @elseif($activeRun && !$activeRunMatchesLatest)
            <div class="alert alert-warning small" role="status">Pengajuan approval diblokir sampai revisi aktif sama dengan percobaan kalkulasi terbaru.</div>
        @endif
    </div>

    <div id="reviewMessage" class="alert d-none" role="alert" aria-live="polite"></div>

    <form class="card card-body shadow-sm border-0 mb-3" method="get" action="HRD-Payroll-Review">
        <div class="form-row align-items-end">
            <div class="col-md-6">
                <label for="reviewPeriod">Periode Payroll</label>
                <select id="reviewPeriod" name="period_id" class="form-control">
                    @foreach(($periods ?? []) as $item)
                        <option value="{{ (int) $item->id }}" @if($period && (int) $period->id === (int) $item->id) selected @endif>{{ $item->code }} · {{ $item->status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mt-2 mt-md-0"><button class="btn btn-outline-secondary btn-block" type="submit">Tampilkan</button></div>
        </div>
    </form>

    <div id="payrollPeriodStatus" class="alert alert-info small">
        <strong>Status:</strong> {{ $period->status ?? 'Belum ada periode' }}.
        Adjustment komponen yang tersimpan tidak mengubah snapshot; hitung ulang secara eksplisit untuk membuat revisi baru. Net negatif terlihat di draft tetapi memblokir finalisasi.
        @include('Pages.HRD.Payroll.Partials.HelpTip', [
            'label' => 'Hitung ulang eksplisit dan net negatif',
            'text' => 'Setiap koreksi atau adjustment baru hanya masuk ke angka payroll setelah tombol Hitung ulang dijalankan agar tercipta revisi baru. Karyawan dengan gaji bersih (net) negatif tidak dapat difinalisasi.',
        ])
    </div>

    <section id="payrollCalculationRun" class="card shadow-sm border-0 mb-3" aria-labelledby="payrollCalculationRunTitle">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <h3 id="payrollCalculationRunTitle" class="h5 mb-0">Snapshot kalkulasi komponen</h3>
                    @include('Pages.HRD.Payroll.Partials.HelpTip', [
                        'label' => 'Snapshot kalkulasi dan revisi aktif',
                        'text' => 'Review dan approval selalu menggunakan revisi lengkap (active run). Jika percobaan kalkulasi terbaru masih incomplete karena blocker, snapshot aktif sebelumnya tetap terjaga.',
                    ])
                </div>
                <p class="small text-muted mb-0">Review memakai revisi aktif. Percobaan incomplete tetap tersimpan sebagai riwayat dan tidak mengganti snapshot aktif.</p>
            </div>
        </div>
        <div class="card-body">
            @if($activeRun)
                <div class="row">
                    <div class="col-6 col-md-3 run-meta mb-3"><span class="small text-muted d-block">Revisi aktif</span><strong>#{{ (int) $activeRun['revision'] }}</strong> <span class="badge badge-success">{{ $activeRun['status'] === 'complete' ? 'Lengkap' : 'Belum lengkap' }}</span></div>
                    <div class="col-6 col-md-3 run-meta mb-3"><span class="small text-muted d-block">Sumber snapshot</span><span class="text-monospace small">{{ substr($activeRun['source_hash'], 0, 16) }}…</span></div>
                    <div class="col-6 col-md-3 run-meta mb-3"><span class="small text-muted d-block">Mulai dihitung</span><strong>{{ $activeRun['requested_at'] ?: '—' }}</strong></div>
                    <div class="col-6 col-md-3 run-meta mb-3"><span class="small text-muted d-block">Snapshot ditangkap</span><strong>{{ $activeRun['completed_at'] ?: '—' }}</strong></div>
                </div>
            @else
                <div class="alert alert-light border mb-3" role="status">Belum ada snapshot kalkulasi aktif untuk periode ini.</div>
            @endif

            @if($latestRun)
                <div class="small border rounded p-2 mb-3" role="status">
                    <strong>Percobaan terbaru #{{ (int) $latestRun['revision'] }}</strong>
                    <span class="badge badge-{{ $latestRun['status'] === 'complete' ? 'success' : 'warning' }} ml-1">{{ $latestRun['status'] === 'complete' ? 'Lengkap' : 'Belum lengkap' }}</span>
                    <span class="text-muted ml-1">{{ $latestRun['requested_at'] ?: '' }}</span>
                    @if($activeRun && (int) $latestRun['run_id'] !== (int) $activeRun['run_id'])
                        <span class="d-block mt-1">Percobaan terbaru berbeda dari revisi aktif; rincian di bawah tetap memakai snapshot aktif #{{ (int) $activeRun['revision'] }}.</span>
                    @endif
                </div>
                @if($latestRun['status'] === 'incomplete')
                    <div class="alert alert-warning small mb-0" role="alert">
                        <strong>Review diblokir oleh blocker kalkulasi:</strong>
                        @include('Pages.HRD.Payroll.Partials.HelpTip', [
                            'label' => 'Konfirmasi kuantitas nol',
                            'text' => 'Jika sumber komponen bernilai nol pada periode ini memang benar (bukan data belum masuk), konfirmasi kuantitas nol lalu jalankan Hitung ulang untuk membuka blocker.',
                        ])
                        @php $hasRunBlocker = false; @endphp
                        @foreach($latestEmployees as $employeeId => $runEmployee)
                            @if(($runEmployee['blockers'] ?? []) !== [])
                                @php $hasRunBlocker = true; @endphp
                                <div class="mt-2"><strong>{{ $employeeNames[(int) $employeeId] ?? ('Karyawan #' . (int) $employeeId) }}</strong>
                                    <ul class="mb-0">@foreach($runEmployee['blockers'] as $blocker)<li>{{ $blocker }}</li>@endforeach</ul>
                                    @foreach(($runEmployee['zero_confirmation_actions'] ?? []) as $zeroAction)
                                        <div class="border rounded bg-white p-2 mt-2">
                                            <div><strong>{{ $zeroAction['component_name'] }}</strong>: sumber <code>{{ $zeroAction['source_code'] }}</code> bernilai nol untuk revisi #{{ (int) $zeroAction['revision'] }}.</div>
                                            @if($zeroAction['confirmed'])
                                                <div class="text-success mt-1" role="status">Nol dikonfirmasi oleh aktor #{{ (int) $zeroAction['confirmed_by'] }} pada {{ $zeroAction['confirmed_at'] }}. Hitung ulang untuk menerapkan konfirmasi.</div>
                                            @elseif($canConfirmZero)
                                                <button class="btn btn-sm btn-outline-warning confirm-zero-quantity mt-2" type="button"
                                                    data-period-id="{{ (int) $period->id }}"
                                                    data-expected-revision="{{ (int) $zeroAction['revision'] }}"
                                                    data-employee-id="{{ (int) $zeroAction['employee_id'] }}"
                                                    data-component-code="{{ $zeroAction['component_code'] }}"
                                                    data-source-code="{{ $zeroAction['source_code'] }}"
                                                    data-source-hash="{{ $zeroAction['source_hash'] }}">Konfirmasi kuantitas nol</button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @endforeach
                        @if(!$hasRunBlocker)<div class="mt-2">Run belum lengkap. Muat ulang sumber dan periksa konfigurasi komponen karyawan.</div>@endif
                    </div>
                @endif
            @else
                <div class="alert alert-warning small mb-0" role="alert">Review diblokir karena belum ada snapshot kalkulasi. Hitung payroll untuk memeriksa kelengkapan komponen wajib.</div>
            @endif
            @if($canRecalculatePeriod && ($lateOvertimeCandidates ?? []) !== [])
                <fieldset class="border rounded p-3 mt-3">
                    <legend class="h6 px-1">Lembur bulan sebelumnya yang disetujui setelah cutoff</legend>
                    <p class="small text-muted">
                        Pilih sumber yang akan dialokasikan ke periode payroll ini. Sumber yang tidak dipilih tetap menunggu periode berikutnya; setiap sumber hanya dapat dipakai sekali.
                        @include('Pages.HRD.Payroll.Partials.HelpTip', [
                            'label' => 'Alokasi lembur terlambat',
                            'text' => 'Lembur yang disetujui melewati tanggal cutoff bulan lalu muncul di sini agar tidak hilang atau terbayar ganda. Centang lalu jalankan Hitung ulang untuk memasukkannya ke periode ini.',
                        ])
                    </p>
                    @foreach($lateOvertimeCandidates as $candidate)
                        @php
                            $alreadyAllocatedHere = (int) ($candidate['allocated_period_id'] ?? 0) === (int) ($period->id ?? 0);
                            $allocationNeedsReview = $alreadyAllocatedHere && (int) ($candidate['allocated_review_required'] ?? 0) === 1;
                        @endphp
                        <div class="custom-control custom-checkbox mb-2">
                            <input class="custom-control-input late-overtime-source" type="checkbox" id="lateOvertime{{ (int) $candidate['id'] }}" name="late_overtime_source_ids[]" value="{{ (int) $candidate['id'] }}" @if($alreadyAllocatedHere) checked disabled @endif>
                            <label class="custom-control-label" for="lateOvertime{{ (int) $candidate['id'] }}">
                                {{ $candidate['employee_number'] ?: ('Karyawan #' . (int) $candidate['employee_id']) }} · {{ $candidate['work_date'] }} · {{ number_format((int) $candidate['eligible_minutes'] / 60, 2, ',', '.') }} jam · disetujui {{ $candidate['approved_at'] }}
                                @if($alreadyAllocatedHere)<small class="d-block text-muted">Sudah dialokasikan ke periode ini dan dipertahankan.</small>@endif
                                @if($allocationNeedsReview)<small class="d-block text-danger">Alokasi ini memerlukan review sebelum payroll dihitung ulang.</small>@endif
                            </label>
                        </div>
                    @endforeach
                </fieldset>
            @endif
            @if($canRecalculatePeriod)
                @if($lateOvertimeAllocationNeedsReview)
                    <div class="alert alert-danger mt-3" id="lateOvertimeReviewBlocker" role="alert">Hitung ulang diblokir sampai riwayat alokasi lembur ditinjau.</div>
                @endif
                <div class="text-right mt-3">
                    <button id="recalculatePayroll" class="btn btn-info" type="button" data-period-id="{{ (int) $period->id }}" data-expected-revision="{{ (int) $latestRun['revision'] }}" @if($lateOvertimeAllocationNeedsReview) disabled aria-describedby="lateOvertimeReviewBlocker" @endif><i class="fas fa-sync-alt mr-1" aria-hidden="true"></i>Hitung ulang · buat revisi baru</button>
                </div>
            @endif
        </div>
    </section>

    <div id="payrollReviewRows">
    @forelse($rows as $row)
        @php
            $payroll = $row['payroll'];
            $preview = $row['preview'];
            $after = $preview['adjusted'];
            $activeCalculation = $activeEmployees[(int) ($payroll->employee_id ?? 0)] ?? null;
            $statutoryDetails = array_values(array_filter($after['details'] ?? [], static function ($detail): bool {
                $source = (string) ($detail['source'] ?? '');
                return $source === 'payroll_adjustment' || str_starts_with($source, 'bpjs_') || $source === 'pph21_ter';
            }));
        @endphp
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
                <div><strong>{{ $payroll->employee_name ?? ('Employee #' . ($payroll->employee_id ?? '-')) }}</strong><div class="small text-muted">{{ $payroll->employee_number ?? '-' }}</div></div>
                <span class="badge badge-{{ $after['can_finalize'] ? 'success' : 'warning' }}">{{ $after['can_finalize'] ? 'Siap ditinjau' : 'Perlu koreksi' }}</span>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap mb-3">
                    <div class="review-metric mr-4 mb-2"><div class="small text-muted">Gross</div><strong>Rp {{ number_format((float) $preview['before_after']['gross']['after'], 2, ',', '.') }}</strong><div class="small text-{{ $preview['before_after']['gross']['delta'] >= 0 ? 'success' : 'danger' }}">{{ $preview['before_after']['gross']['delta'] >= 0 ? '+' : '' }}{{ number_format((float) $preview['before_after']['gross']['delta'], 2, ',', '.') }}</div></div>
                    <div class="review-metric mr-4 mb-2"><div class="small text-muted">Potongan</div><strong>Rp {{ number_format((float) $preview['before_after']['deductions']['after'], 2, ',', '.') }}</strong><div class="small text-warning">delta {{ number_format((float) $preview['before_after']['deductions']['delta'], 2, ',', '.') }}</div></div>
                    <div class="review-metric mr-4 mb-2"><div class="small text-muted">Net (THP)</div><strong>Rp {{ number_format((float) $preview['before_after']['net']['after'], 2, ',', '.') }}</strong><div class="small text-{{ $after['net'] < 0 ? 'danger' : 'success' }}">sebelum {{ number_format((float) $preview['before_after']['net']['before'], 2, ',', '.') }}</div></div>
                    <div class="review-metric mb-2"><div class="small text-muted">Menit Dibayar</div><strong>{{ number_format((int) $preview['adjusted_paid_minutes'], 0, ',', '.') }}</strong><div class="small text-muted">delta {{ $preview['before_after']['paid_minutes']['delta'] >= 0 ? '+' : '' }}{{ (int) $preview['before_after']['paid_minutes']['delta'] }}</div></div>
                </div>
                @if(($after['warnings'] ?? []) !== [])
                    <div class="alert alert-warning small">@foreach($after['warnings'] as $warning)<div><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>{{ $warning }}</div>@endforeach</div>
                @endif
                @if($statutoryDetails !== [])
                    <div class="small border rounded p-2 mb-3"><strong>Rincian Taxable / BPJS</strong>
                        @foreach($statutoryDetails as $detail)
                            <div class="d-flex flex-wrap justify-content-between"><span>{{ $detail['description'] ?? '-' }}@if(isset($detail['metadata']['taxable'])) · {{ (int) $detail['metadata']['taxable'] === 1 ? 'Taxable' : 'Non-taxable' }}@endif</span><span>Rp {{ number_format(abs((float) ($detail['amount'] ?? 0)), 2, ',', '.') }}@if(!empty($detail['metadata']['classification'])) · {{ $detail['metadata']['classification'] }}@endif</span></div>
                        @endforeach
                    </div>
                @endif
                @if($activeCalculation)
                    <details class="border rounded p-3 mb-3">
                        <summary class="font-weight-bold">Komponen, formula, dan sumber pada revisi aktif</summary>
                        <p class="small text-muted mt-2 mb-3">Ditangkap {{ $activeCalculation['captured_at'] ?: 'waktu tidak tersedia' }} · hash sumber {{ substr($activeCalculation['source_hash'], 0, 16) }}…</p>
                        @if(($activeCalculation['formula_trace'] ?? []) !== [])
                            <div class="table-responsive">
                                <table class="table table-sm table-hover formula-table mb-0 w-100">
                                    <thead class="thead-light"><tr><th>Komponen</th><th>Formula dan hasil</th><th>Kuantitas</th><th>Tarif</th><th>Sumber dan cutoff</th></tr></thead>
                                    <tbody>
                                    @foreach($activeCalculation['formula_trace'] as $trace)
                                        @php
                                            $traceSource = $trace['source_summary'] ?? [];
                                            $tracePeriod = $traceSource['period'] ?? null;
                                            $tracePeriodLabel = is_array($tracePeriod) ? implode(' – ', array_map('strval', $tracePeriod)) : (string) ($tracePeriod ?? '');
                                            $traceIds = $traceSource['source_ids'] ?? [];
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $trace['component_name'] ?? $trace['component_code'] ?? 'Komponen' }}</strong><small class="d-block text-muted">{{ $trace['component_code'] ?? '' }}</small></td>
                                            <td>{{ $trace['formula_expression'] ?? $trace['formula'] ?? 'Formula snapshot' }}
                                                @if(!empty($trace['component_version_no']) || !empty($trace['component_effective_from']))<small class="d-block text-muted">Versi katalog{{ !empty($trace['component_version_no']) ? ' v' . $trace['component_version_no'] : '' }}{{ !empty($trace['component_effective_from']) ? ' · efektif ' . $trace['component_effective_from'] : '' }}</small>@endif
                                                @if(!empty($trace['assignment_effective_from']))<small class="d-block text-muted">Assignment efektif {{ $trace['assignment_effective_from'] }}{{ !empty($trace['assignment_effective_until']) ? ' s.d. ' . $trace['assignment_effective_until'] : ' dan seterusnya' }}</small>@endif
                                            </td>
                                            <td>{{ ($trace['quantity'] ?? null) === null ? '—' : number_format((float) $trace['quantity'], 2, ',', '.') }} {{ $trace['unit'] ?? '' }}@if(isset($trace['base_amount']))<small class="d-block text-muted">Dasar {{ $trace['base_component_code'] ?? '' }}: Rp {{ number_format((float) $trace['base_amount'], 2, ',', '.') }}</small>@endif</td>
                                            <td>{{ isset($trace['rate']) ? number_format((float) $trace['rate'], 2, ',', '.') : '—' }}{{ ($trace['rate_suffix'] ?? '') !== '' ? $trace['rate_suffix'] : (($trace['rate_label'] ?? '') !== '' ? ' · ' . $trace['rate_label'] : '') }}</td>
                                            <td class="trace-source"><span>{{ $traceSource['code'] ?? 'Nominal atau komponen dasar' }}</span>@if(!empty($traceSource['status']))<small class="d-block text-muted">Status sumber: {{ $traceSource['status'] }}</small>@endif @if(!empty($traceSource['tax_source_version']))<small class="d-block text-muted">Versi aturan: {{ $traceSource['tax_source_version'] }} · efektif {{ $traceSource['tax_version_effective_from'] ?: $traceSource['effective_from'] }}</small>@endif @if(!empty($traceSource['tax_source_reference']))<small class="d-block"><a href="{{ $traceSource['tax_source_reference'] }}" target="_blank" rel="noopener noreferrer">Lihat sumber resmi</a></small>@endif @if(!empty($traceSource['tax_approved_by']))<small class="d-block text-muted">Disetujui aktor {{ $traceSource['tax_approved_by'] }} pada {{ $traceSource['tax_approved_at'] }}</small>@endif @if($tracePeriodLabel !== '')<small class="d-block text-muted">Periode sumber: {{ $tracePeriodLabel }}</small>@endif @if(!empty($traceSource['cutoff']))<small class="d-block text-muted">Cutoff: {{ $traceSource['cutoff'] }}</small>@endif @if($traceIds !== [])<small class="d-block text-muted">ID sumber: {{ implode(', ', array_map('strval', $traceIds)) }}</small>@endif @if(!empty($traceSource['source_hash']))<small class="d-block text-monospace text-muted">Hash: {{ substr($traceSource['source_hash'], 0, 16) }}…</small>@endif</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-light border small mb-0">Trace formula tidak tersedia pada revisi aktif ini.</div>
                        @endif
                        <section class="border-top mt-3 pt-3" aria-label="Kontribusi perusahaan di luar take-home pay">
                            <strong>Kontribusi perusahaan · di luar THP</strong>
                            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                'label' => 'Kontribusi perusahaan di luar THP',
                                'text' => 'Iuran atau tunjangan yang ditanggung perusahaan (misalnya BPJS bagian pemberi kerja). Nilai ini tidak mengurangi gaji bersih (take-home pay) karyawan.',
                            ])
                            <span class="ml-2">Rp {{ number_format((float) $activeCalculation['employer_contributions'], 2, ',', '.') }}</span>
                            @if(($activeCalculation['employer_contribution_details'] ?? []) !== [])
                                <ul class="small mb-0 mt-2">@foreach($activeCalculation['employer_contribution_details'] as $companyDetail)<li>{{ $companyDetail['description'] ?? 'Kontribusi perusahaan' }} · Rp {{ number_format((float) ($companyDetail['amount'] ?? 0), 2, ',', '.') }}</li>@endforeach</ul>
                            @endif
                        </section>
                    </details>
                @endif
                @if(!empty($row['adjustments']))
                <div class="table-responsive">
                    <table class="table table-sm w-100 table-hover mb-0 tb2 js-hrd-datatable"><thead class="thead-light"><tr><th>Adjustment</th><th>Status</th><th>Nilai</th><th>Bukti / Sumber</th><th>Aksi</th></tr></thead><tbody>
                    @foreach($row['adjustments'] as $adjustment)
                        <tr class="adjustment-row"><td><strong>{{ $adjustment->component_name ?? $adjustment->component_code ?? $adjustment->adjustment_type ?? '-' }}</strong><div class="small text-muted">{{ $adjustment->adjustment_type ?? '-' }} · {{ $adjustment->reason ?? '-' }}</div>@if(!empty($adjustment->description))<div class="small">{{ $adjustment->description }}</div>@endif</td><td><span class="badge badge-light">{{ $adjustment->status ?? '-' }}</span></td><td>{{ $adjustment->minutes_delta !== null ? ((int) $adjustment->minutes_delta) . ' menit' : 'Rp ' . number_format((float) $adjustment->amount, 2, ',', '.') }}</td><td><span class="small">{{ $adjustment->evidence_reference ?? '-' }}</span><div class="small text-muted">{{ $adjustment->source_reference ?? 'Tanpa referensi sumber' }}</div></td><td>@if(!empty($canReviewAdjustment) && (string) ($adjustment->status ?? '') === 'proposed')<button type="button" class="btn btn-sm btn-outline-success adjustment-decision" data-id="{{ (int) $adjustment->id }}" data-version="{{ (int) ($adjustment->version ?? 1) }}" data-decision="accepted">Terima</button><button type="button" class="btn btn-sm btn-outline-danger adjustment-decision ml-1" data-id="{{ (int) $adjustment->id }}" data-version="{{ (int) ($adjustment->version ?? 1) }}" data-decision="rejected">Tolak</button>@else<span class="text-muted small">Tidak ada aksi</span>@endif</td></tr>
                    @endforeach
                    </tbody></table>
                </div>
                @else
                    <div class="alert alert-light border text-muted small mb-0" role="status"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Belum ada penyesuaian payroll untuk karyawan ini.</div>
                @endif
            </div>
        </div>
    @empty
        <div class="card card-body shadow-sm border-0 text-center text-muted py-5"><i class="fas fa-file-invoice-dollar fa-2x mb-3" aria-hidden="true"></i>Belum ada payroll hasil kalkulasi pada periode ini.</div>
    @endforelse
    </div>

    @if($period)
    <section id="payrollWorkTimeCorrections" class="card shadow-sm border-0 mt-4 mb-3" aria-labelledby="workTimeCorrectionsTitle">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between">
                <div class="d-flex align-items-center mb-1">
                    <h3 id="workTimeCorrectionsTitle" class="h5 mb-0">Koreksi menit kerja terjadwal</h3>
                    @include('Pages.HRD.Payroll.Partials.HelpTip', [
                        'label' => 'Koreksi menit kerja terjadwal',
                        'text' => 'Gunakan panel ini jika ada selisih menit kerja yang telah dikonfirmasi supervisor. Absensi asli tetap utuh, dan koreksi yang diterima baru diterapkan saat Hitung ulang dijalankan.',
                    ])
                </div>
                <span class="badge badge-light">{{ count($workTimeCorrections) }} koreksi</span>
            </div>
            <p class="small text-muted mb-0">Koreksi perlu referensi konfirmasi supervisor dan bukti. Absensi serta lembur yang disetujui tetap utuh. Keputusan diterapkan hanya pada recalculation eksplisit yang membuat revisi baru.</p>
            <p class="small text-muted mt-1 mb-0">Admin Payroll atau Bendahara dapat mencatat usulan. Bendahara menerima atau menolaknya, termasuk usulan yang dibuat Bendahara sendiri.</p>
        </div>
        <div class="card-body">
            @if($workTimeCorrections !== [])
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-hover mb-0 w-100 correction-table">
                        <thead class="thead-light"><tr><th>Tanggal / Karyawan</th><th>Koreksi</th><th>Jadwal Tersimpan</th><th>Konfirmasi / Bukti</th><th>Status / Aktor</th><th>Aksi</th></tr></thead>
                        <tbody>
                        @foreach($workTimeCorrections as $correction)
                            <tr>
                                <td><strong>{{ $correction->work_date ?? '—' }}</strong><div class="small text-muted">{{ $employeeNames[(int) $correction->employee_id] ?? ('Karyawan #' . (int) $correction->employee_id) }}</div></td>
                                <td>{{ (int) ($correction->minutes_delta ?? 0) }} menit</td>
                                <td><span class="small">Assignment #{{ (int) ($correction->schedule_assignment_id ?? 0) }}</span><div class="small text-muted">{{ (int) ($correction->scheduled_minutes ?? 0) }} menit terjadwal</div></td>
                                <td><span class="small d-block">Supervisor: {{ $correction->supervisor_confirmation_reference ?? '—' }}</span><span class="small text-muted">Bukti: {{ $correction->evidence_reference ?? '—' }}</span></td>
                                <td><span class="badge badge-light">{{ $correction->status ?? '—' }}</span><div class="small text-muted">Dibuat aktor #{{ (int) ($correction->created_by ?? 0) }} · {{ $correction->created_at ?? '—' }}</div>@if(!empty($correction->reviewed_by))<div class="small text-muted">Diputus aktor #{{ (int) $correction->reviewed_by }} · {{ $correction->reviewed_at ?? '—' }}</div>@endif</td>
                                <td>
                                    @if($canDecideWorkTimeCorrection && $workTimePeriodEditable && (string) ($correction->status ?? '') === 'proposed')
                                        <button type="button" class="btn btn-sm btn-outline-success work-time-correction-decision" data-id="{{ (int) $correction->id }}" data-version="{{ (int) ($correction->version ?? 1) }}" data-decision="accepted">Terima</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger ml-1 work-time-correction-decision" data-id="{{ (int) $correction->id }}" data-version="{{ (int) ($correction->version ?? 1) }}" data-decision="rejected">Tolak</button>
                                    @else
                                        <span class="text-muted small">Tidak ada aksi</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="alert alert-light border text-muted small mb-3" role="status">Belum ada koreksi menit kerja untuk periode ini.</div>
            @endif

            @if($canCreateWorkTimeCorrection && $workTimePeriodEditable)
                @if($rows !== [])
                <details class="kj-payroll-disclosure" id="workTimeCorrectionDisclosure">
                    <summary class="kj-payroll-disclosure__summary">
                        <span><i class="fas fa-clock mr-2 text-info" aria-hidden="true"></i>Tambah Usulan Koreksi Menit Kerja</span>
                        <span class="small font-weight-normal text-muted">Klik untuk membuka formulir</span>
                    </summary>
                    <div class="kj-payroll-disclosure__body">
                        <form id="workTimeCorrectionForm" novalidate>
                            <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                            <input type="hidden" name="period_id" value="{{ (int) $period->id }}">
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="correctionEmployee">Karyawan</label>
                                    <select class="form-control" id="correctionEmployee" name="employee_id" required>
                                        <option value="">Pilih karyawan</option>
                                        @foreach($rows as $row)
                                            <option value="{{ (int) $row['payroll']->employee_id }}">{{ $row['payroll']->employee_name ?? ('Karyawan #' . $row['payroll']->employee_id) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-field-error="employee_id"></div>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="correctionWorkDate">Tanggal kerja</label>
                                    <input class="form-control" type="date" id="correctionWorkDate" name="work_date" min="{{ $period->start_date }}" max="{{ $period->end_date }}" required>
                                    <small class="form-text text-muted">Harus memiliki assignment jadwal kerja aktif.</small>
                                    <div class="invalid-feedback" data-field-error="work_date"></div>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="correctionMinutes">Menit bertanda</label>
                                    <input class="form-control" type="number" step="1" id="correctionMinutes" name="minutes_delta" required>
                                    <small class="form-text text-muted">Gunakan nilai positif atau negatif, bukan nol.</small>
                                    <div class="invalid-feedback" data-field-error="minutes_delta"></div>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="correctionSupervisorReference">Referensi konfirmasi supervisor</label>
                                    <input class="form-control" type="text" id="correctionSupervisorReference" name="supervisor_confirmation_reference" maxlength="255" required>
                                    <small class="form-text text-muted">Catat nomor persetujuan atau dokumen konfirmasi.</small>
                                    <div class="invalid-feedback" data-field-error="supervisor_confirmation_reference"></div>
                                </div>
                                <div class="form-group col-md-6">
                                    <label for="correctionEvidenceReference">Referensi bukti</label>
                                    <input class="form-control" type="text" id="correctionEvidenceReference" name="evidence_reference" maxlength="255" required>
                                    <small class="form-text text-muted">Gunakan identitas dokumen yang dapat diperiksa oleh reviewer.</small>
                                    <div class="invalid-feedback" data-field-error="evidence_reference"></div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="correctionReason">Alasan koreksi</label>
                                <textarea class="form-control" id="correctionReason" name="reason" rows="2" maxlength="4000" required></textarea>
                                <div class="invalid-feedback" data-field-error="reason"></div>
                            </div>
                            <button class="btn btn-info" type="submit">Catat koreksi</button>
                        </form>
                    </div>
                </details>
                @else
                    <div class="alert alert-light border mb-0" role="status">Hitung draft periode ini terlebih dahulu agar karyawan yang menerima payroll dapat dipilih.</div>
                @endif
            @elseif($canCreateWorkTimeCorrection && !$workTimePeriodEditable)
                <div class="alert alert-warning small mb-0" role="status">Periode sedang diproses atau sudah dikunci; koreksi baru tidak dapat dicatat.</div>
            @endif
        </div>
    </section>
    @endif
</div>
@endsection

@section('modal')
@if(!empty($canAdjust))
<div class="modal fade" id="adjustmentModal" tabindex="-1" role="dialog" aria-labelledby="adjustmentModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form class="modal-content" id="adjustmentForm">
            <div class="modal-header">
                <h5 class="modal-title" id="adjustmentModalTitle">Adjustment Payroll Satu Periode</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                <input type="hidden" name="period_id" id="adjustmentPeriod" value="{{ (int) ($period->id ?? 0) }}">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="adjustmentEmployee">Karyawan</label>
                        <select class="form-control" id="adjustmentEmployee" name="employee_id" required>
                            @foreach($rows as $row)
                                <option value="{{ (int) $row['payroll']->employee_id }}">{{ $row['payroll']->employee_name ?? ('Employee #' . $row['payroll']->employee_id) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <div class="d-flex align-items-center mb-2">
                            <label class="mb-0" for="adjustmentType">Jenis</label>
                            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                'label' => 'Adjustment satu periode dan koreksi revisi final',
                                'text' => 'Adjustment satu periode hanya berlaku pada periode ini tanpa mengubah komponen gaji berulang karyawan. Koreksi revisi final membuka draft revisi baru pada periode yang sudah difinalisasi.',
                            ])
                        </div>
                        <select class="form-control" name="adjustment_type" id="adjustmentType" required>
                            @if((string) ($period->status ?? '') === 'finalized')
                                <option value="post_final_correction" selected>Koreksi revisi final periode ini</option>
                            @else
                                <option value="bonus">Bonus one-off</option>
                                <option value="allowance_one_off">Tunjangan one-off</option>
                                <option value="deduction">Potongan</option>
                                <option value="overtime_correction">Koreksi lembur</option>
                                <option value="claim_correction">Koreksi klaim</option>
                                <option value="statutory_recalculation">Hitung ulang statutory</option>
                                <option value="post_final_correction">Koreksi revisi final periode ini</option>
                            @endif
                        </select>
                    </div>
                </div>
                <div id="postFinalFields" class="border rounded p-2 mb-3 d-none">
                    <div class="small text-info mb-2"><strong>Koreksi revisi final</strong> membuka draft revisi pada periode ini. Slip final lama tetap tersimpan dan terlihat sampai revisi baru disetujui.</div>
                    <div class="form-row">
                        <div class="form-group col-md-6 mb-2">
                            <label for="referencePayroll">Slip final yang dirujuk</label>
                            <select class="form-control" name="reference_payroll_id" id="referencePayroll" disabled>
                                @foreach($rows as $row)
                                    <option value="{{ (int) $row['payroll']->id }}" data-employee-id="{{ (int) $row['payroll']->employee_id }}">{{ $row['payroll']->employee_name ?? ('Employee #' . $row['payroll']->employee_id) }} · #{{ (int) $row['payroll']->id }} · {{ $row['payroll']->status }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group" id="adjustmentComponentField">
                    <label for="adjustmentComponent">Komponen katalog</label>
                    <select class="form-control" name="component_id" id="adjustmentComponent">
                        <option value="">Pilih komponen untuk adjustment satu periode</option>
                        @foreach($components as $component)
                            <option value="{{ (int) $component->id }}">{{ $component->name }} - {{ $component->code }} - {{ (int) $component->taxable === 1 ? 'Taxable' : 'Non-taxable' }}</option>
                        @endforeach
                    </select>
                    <small class="form-text text-muted">Jenis, taxable, dan gross-up mengikuti snapshot komponen saat adjustment disimpan.</small>
                </div>
                <div class="form-group d-none" id="adjustmentTreatmentField">
                    <label for="adjustmentTreatment">Perlakuan komponen</label>
                    <select class="form-control" name="treatment" id="adjustmentTreatment" disabled>
                        <option value="employee_earning">Pendapatan karyawan</option>
                        <option value="employee_deduction">Potongan karyawan</option>
                        <option value="employer_contribution">Kontribusi perusahaan di luar THP</option>
                    </select>
                    <small class="form-text text-muted">Pilih perlakuan sesuai jenis komponen. Kontribusi perusahaan tidak mengurangi THP.</small>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="adjustmentAmount">Nominal tetap</label>
                        <input id="adjustmentAmount" class="form-control" type="number" step="0.01" name="amount" value="0.00">
                        <small class="form-text text-muted">Potongan karyawan memakai nominal negatif; pendapatan dan kontribusi perusahaan positif.</small>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="adjustmentDirection">Arah</label>
                        <select class="form-control" name="direction" id="adjustmentDirection">
                            <option value="earning">Pendapatan</option>
                            <option value="deduction">Potongan</option>
                            <option value="neutral">Netral</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="adjustmentDescription">Keterangan adjustment</label>
                    <textarea class="form-control" name="description" id="adjustmentDescription" rows="2" maxlength="1000"></textarea>
                    <small class="form-text text-muted">Keterangan ini tampil bersama nama komponen pada slip.</small>
                </div>
                <div class="form-group">
                    <label for="adjustmentEvidence">Referensi bukti</label>
                    <input id="adjustmentEvidence" class="form-control" name="evidence_reference" maxlength="255" required placeholder="Nomor dokumen / referensi berizin">
                </div>
                <div class="form-group">
                    <label for="adjustmentSource">Referensi sumber</label>
                    <input id="adjustmentSource" class="form-control" name="source_reference" maxlength="255" placeholder="Attendance / lembur / settlement / payroll">
                    <small class="form-text text-muted">Wajib untuk koreksi revisi final agar selisih dapat ditelusuri.</small>
                </div>
                <div class="form-group">
                    <label for="adjustmentReason">Alasan</label>
                    <textarea class="form-control" name="reason" id="adjustmentReason" rows="3" maxlength="4000" required></textarea>
                </div>
                <p class="small text-muted mb-0">Adjustment satu periode masuk ledger audit tanpa mengubah assignment berulang. Snapshot baru dibuat hanya setelah hitung ulang eksplisit.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-light" type="button" data-dismiss="modal">Batal</button>
                <button class="btn btn-info" type="submit">Simpan adjustment</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@section('js')
<script>
(function () {
    const csrf = @json($csrf);
    const message = document.getElementById('reviewMessage');

    function show(type, text) {
        KjHrisUi.setMessage(message, type, text);
    }

    async function send(url, options) {
        const response = await fetch(url, options);
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload || !payload.status) {
            const error = new Error(payload && payload.message ? payload.message : 'Permintaan belum dapat diproses.');
            error.fields = payload && payload.errors ? payload.errors : {};
            throw error;
        }
        return payload;
    }

    function clearFieldErrors(form) {
        form.querySelectorAll('.is-invalid').forEach(function (field) { field.classList.remove('is-invalid'); });
        form.querySelectorAll('[data-field-error]').forEach(function (feedback) { feedback.textContent = ''; });
    }

    function showFieldErrors(form, fields) {
        clearFieldErrors(form);
        Object.keys(fields || {}).forEach(function (name) {
            const field = Array.from(form.elements).find(function (element) { return element.name === name; });
            const feedback = form.querySelector('[data-field-error="' + name + '"]');
            const messages = Array.isArray(fields[name]) ? fields[name] : [fields[name]];
            if (field) field.classList.add('is-invalid');
            if (feedback) feedback.textContent = messages.filter(Boolean).join(' ');
        });
    }

    function busy(button, state) {
        if (!button) return;
        button.disabled = state;
        button.setAttribute('aria-busy', state ? 'true' : 'false');
    }

    async function refreshReview(withApproval, includeCalculationRun) {
        const selectors = ['#payrollReviewRows'];
        if (document.querySelector('#payrollWorkTimeCorrections')) selectors.push('#payrollWorkTimeCorrections');
        if (includeCalculationRun) selectors.push('#payrollCalculationRun');
        if (withApproval) selectors.push('#payrollReviewActions', '#payrollPeriodStatus', '#payrollApprovalSummary');
        try {
            await KjHrisUi.refreshFragments(selectors);
            return true;
        } catch (error) {
            show('warning', 'Perubahan tersimpan. ' + error.message);
            return false;
        }
    }

    document.addEventListener('input', function (event) {
        const form = event.target && event.target.closest ? event.target.closest('#workTimeCorrectionForm') : null;
        if (!form || !event.target.name) return;
        event.target.classList.remove('is-invalid');
        const feedback = form.querySelector('[data-field-error="' + event.target.name + '"]');
        if (feedback) feedback.textContent = '';
    });

    document.addEventListener('submit', async function (event) {
        const workTimeCorrectionForm = event.target && event.target.matches && event.target.matches('#workTimeCorrectionForm') ? event.target : null;
        if (!workTimeCorrectionForm) return;
        event.preventDefault();
        const minutes = workTimeCorrectionForm.querySelector('[name="minutes_delta"]');
        if (minutes) minutes.setCustomValidity(Number(minutes.value) === 0 ? 'Masukkan koreksi menit positif atau negatif.' : '');
        if (!workTimeCorrectionForm.checkValidity()) {
            workTimeCorrectionForm.classList.add('was-validated');
            return;
        }

        const button = workTimeCorrectionForm.querySelector('[type="submit"]');
        busy(button, true);
        const body = new FormData(workTimeCorrectionForm);
        body.set('_hrd_csrf', csrf);
        try {
            const result = await send('HRD-Payroll-Work-Time-Correction-Create', { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (await refreshReview(false, false)) show('success', result.message || 'Usulan koreksi tercatat.');
            else busy(button, false);
        } catch (error) {
            showFieldErrors(workTimeCorrectionForm, error.fields || {});
            show('danger', error.message);
            busy(button, false);
        }
    });

    const adjustmentForm = document.getElementById('adjustmentForm');
    if (adjustmentForm) adjustmentForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!adjustmentForm.checkValidity()) {
            adjustmentForm.classList.add('was-validated');
            return;
        }

        const button = adjustmentForm.querySelector('[type="submit"]');
        busy(button, true);
        const body = new FormData(adjustmentForm);
        body.set('_hrd_csrf', csrf);
        try {
            const result = await send('HRD-Payroll-Adjustment-Create', { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (window.jQuery) $('#adjustmentModal').modal('hide');
            adjustmentForm.reset();
            adjustmentForm.classList.remove('was-validated');
            if (await refreshReview(false, false)) show('success', result.message || 'Usulan penyesuaian tersimpan.');
            busy(button, false);
        } catch (error) {
            show('danger', error.message);
            busy(button, false);
        }
    });

    document.addEventListener('click', async function (event) {
        const workTimeCorrection = event.target.closest('.work-time-correction-decision');
        if (workTimeCorrection) {
            const decision = workTimeCorrection.dataset.decision;
            let reason = '';
            if (decision === 'accepted') {
                if (!window.confirm('Terima koreksi ini? Attendance tidak berubah; menit baru hanya masuk setelah recalculation eksplisit membuat revisi payroll.')) return;
            } else {
                reason = window.prompt('Tuliskan alasan penolakan koreksi:') || '';
                if (reason.trim() === '') return;
            }

            busy(workTimeCorrection, true);
            const body = new FormData();
            body.set('_hrd_csrf', csrf);
            body.set('id', workTimeCorrection.dataset.id);
            body.set('version', workTimeCorrection.dataset.version);
            body.set('decision', decision);
            body.set('reason', reason);
            try {
                const result = await send('HRD-Payroll-Work-Time-Correction-Decide', { method: 'POST', body, headers: { Accept: 'application/json' } });
                if (await refreshReview(false, false)) show('success', result.message || 'Keputusan koreksi tersimpan.');
                else busy(workTimeCorrection, false);
            } catch (error) {
                show('danger', error.message);
                busy(workTimeCorrection, false);
            }
            return;
        }

        const zeroConfirmation = event.target.closest('.confirm-zero-quantity');
        if (zeroConfirmation) {
            if (!window.confirm('Catat konfirmasi kuantitas nol untuk komponen, sumber, dan revisi ini? Konfirmasi akan diaudit dan baru dipakai setelah hitung ulang.')) return;
            busy(zeroConfirmation, true);
            const body = new FormData();
            body.set('_hrd_csrf', csrf);
            body.set('period_id', zeroConfirmation.dataset.periodId);
            body.set('expected_revision', zeroConfirmation.dataset.expectedRevision);
            body.set('employee_id', zeroConfirmation.dataset.employeeId);
            body.set('component_code', zeroConfirmation.dataset.componentCode);
            body.set('source_code', zeroConfirmation.dataset.sourceCode);
            body.set('source_hash', zeroConfirmation.dataset.sourceHash);
            try {
                const result = await send('HRD-Payroll-Zero-Confirm', { method: 'POST', body, headers: { Accept: 'application/json' } });
                try {
                    await KjHrisUi.refreshFragments(['#payrollCalculationRun']);
                    show('success', result.message || 'Konfirmasi nol tercatat. Hitung ulang untuk menerapkannya.');
                } catch (error) {
                    show('warning', 'Konfirmasi nol tercatat. Segarkan halaman untuk memuat status auditnya.');
                    busy(zeroConfirmation, false);
                }
            } catch (error) {
                show('danger', error.message);
                busy(zeroConfirmation, false);
            }
            return;
        }

        const recalculate = event.target.closest('#recalculatePayroll');
        if (recalculate) {
            const selectedOvertime = Array.from(document.querySelectorAll('.late-overtime-source:checked'));
            const overtimeWarning = selectedOvertime.length
                ? ' ' + selectedOvertime.length + ' sumber lembur terlambat pilihan Anda akan dialokasikan ke periode ini.'
                : ' Tidak ada lembur terlambat yang dipilih.';
            if (!window.confirm('Hitung ulang periode payroll ini dan buat revisi snapshot baru? Revisi lama tetap tersimpan.' + overtimeWarning)) return;
            busy(recalculate, true);
            const body = new FormData();
            body.set('_hrd_csrf', csrf);
            body.set('period_id', recalculate.dataset.periodId);
            body.set('expected_revision', recalculate.dataset.expectedRevision);
            selectedOvertime.forEach(function (source) { body.append('late_overtime_source_ids[]', source.value); });
            try {
                const result = await send('HRD-Payroll-Recalculate', { method: 'POST', body, headers: { Accept: 'application/json' } });
                if (await refreshReview(true, true)) show('success', result.message || 'Revisi payroll baru tersimpan.');
                else busy(recalculate, false);
            } catch (error) {
                show('danger', error.message);
                busy(recalculate, false);
            }
            return;
        }

        const adjustment = event.target.closest('.adjustment-decision');
        const submitApproval = event.target.closest('#SubmitApproval');
        const button = adjustment || submitApproval;
        if (!button) return;

        let url;
        let body;
        const withApproval = !!submitApproval;
        if (adjustment) {
            if (!window.confirm('Simpan keputusan ' + button.dataset.decision + ' untuk penyesuaian ini?')) return;
            url = 'HRD-Payroll-Adjustment-Review';
            body = new FormData();
            body.set('_hrd_csrf', csrf);
            body.set('id', button.dataset.id);
            body.set('version', button.dataset.version);
            body.set('decision', button.dataset.decision);
        } else {
            if (!window.confirm('Kirim periode ini ke alur Bendahara lalu Pimpinan?')) return;
            url = 'HRD-Payroll-Review-Submit';
            body = new FormData();
            body.set('_hrd_csrf', csrf);
            body.set('period_id', button.dataset.periodId);
        }

        busy(button, true);
        try {
            const result = await send(url, { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (await refreshReview(withApproval, false)) show('success', result.message || 'Perubahan payroll tersimpan.');
        } catch (error) {
            show('danger', error.message);
            busy(button, false);
        }
    });
})();
</script>
<script>
(function () {
    const type = document.getElementById('adjustmentType');
    const fields = document.getElementById('postFinalFields');
    const componentField = document.getElementById('adjustmentComponentField');
    const component = document.getElementById('adjustmentComponent');
    const treatmentField = document.getElementById('adjustmentTreatmentField');
    const treatment = document.getElementById('adjustmentTreatment');
    const description = document.getElementById('adjustmentDescription');
    const period = document.getElementById('adjustmentPeriod');
    const reference = document.getElementById('referencePayroll');
    const employee = document.querySelector('#adjustmentForm [name="employee_id"]');
    const sourceReference = document.getElementById('adjustmentSource');
    if (!type) return;
    const basePeriod = period ? period.value : '';
    const componentTypes = ['bonus', 'allowance_one_off', 'other_earning', 'deduction'];
    const sync = function () {
        const postFinal = type.value === 'post_final_correction';
        const onePeriod = componentTypes.includes(type.value);
        if (fields) fields.classList.toggle('d-none', !postFinal);
        if (componentField) componentField.classList.toggle('d-none', !onePeriod);
        if (component) {
            component.disabled = !onePeriod;
            component.required = onePeriod;
        }
        if (treatmentField) treatmentField.classList.toggle('d-none', !onePeriod);
        if (treatment) {
            treatment.disabled = !onePeriod;
            treatment.required = onePeriod;
        }
        if (description) description.required = onePeriod;
        if (period) period.value = basePeriod;
        if (reference) {
            reference.disabled = !postFinal;
            reference.required = postFinal;
        }
        if (sourceReference) sourceReference.required = postFinal;
        if (postFinal && reference && employee) {
            const matchingOption = Array.from(reference.options).find(function (option) {
                return option.dataset.employeeId === employee.value;
            });
            if (matchingOption) reference.value = matchingOption.value;
        }
    };
    if (reference && employee) {
        reference.addEventListener('change', function () {
            const option = reference.options[reference.selectedIndex];
            if (option && option.dataset.employeeId) employee.value = option.dataset.employeeId;
        });
        employee.addEventListener('change', function () {
            const matchingOption = Array.from(reference.options).find(function (option) {
                return option.dataset.employeeId === employee.value;
            });
            if (matchingOption) reference.value = matchingOption.value;
        });
    }
    type.addEventListener('change', sync);
    if (reference) reference.addEventListener('change', sync);
    sync();
})();
</script>
<script>
(function(){const csrf=@json($csrf),message=document.getElementById('reviewMessage');function show(type,text){KjHrisUi.setMessage(message,type,text);}document.addEventListener('click',async function(event){const button=event.target.closest('.approval-decision');if(!button)return;const decision=button.dataset.decision;let note='';if(decision!=='approved'){note=window.prompt('Catatan wajib untuk keputusan ini:')||'';if(!note.trim()){show('warning','Catatan wajib diisi.');return;}}if(!window.confirm('Simpan keputusan approval '+decision+'?'))return;button.disabled=true;button.setAttribute('aria-busy','true');const data=new FormData();data.set('_hrd_csrf',csrf);data.set('request_id',button.dataset.requestId);data.set('decision',decision);data.set('note',note);try{const response=await fetch('HRD-Payroll-Approval-Decision',{method:'POST',body:data,headers:{Accept:'application/json'}});const payload=await response.json().catch(()=>null);if(!response.ok||!payload||!payload.status)throw new Error(payload&&payload.message?payload.message:'Keputusan approval belum dapat diproses.');try{await KjHrisUi.refreshFragments(['#payrollReviewRows','#payrollReviewActions','#payrollPeriodStatus','#payrollApprovalSummary']);show('success',payload.message||'Keputusan approval tersimpan.');}catch(error){show('warning','Keputusan tersimpan. '+error.message);}}catch(error){show('danger',error.message);button.disabled=false;button.setAttribute('aria-busy','false');}});})();
</script>
@endsection
