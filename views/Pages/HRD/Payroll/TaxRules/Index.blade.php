@php
    use app\HRD\Support\CsrfGuard;
    use app\HRD\Modules\Payroll\Services\PtkpStatus;
    $csrf = (new CsrfGuard())->token();
    $ptkpCodes = PtkpStatus::CODES;
    $versions = $versions ?? [];
    $brackets = $brackets ?? [];
    $selectedVersion = $versions[0] ?? null;
    $selectedBrackets = array_values(array_filter($brackets, static fn ($bracket): bool => $selectedVersion !== null && (int) $bracket->tax_rule_version_id === (int) $selectedVersion->id));
@endphp
@extends('Layout.html')

@section('css')
<link rel="stylesheet" href="assets/mine/kjppt-payroll-components.css?v={{ is_file('assets/mine/kjppt-payroll-components.css') ? filemtime('assets/mine/kjppt-payroll-components.css') : '1' }}">
@endsection

@section('isi')
<div class="kj-page kj-payroll-components" data-tax-rules data-csrf="{{ $csrf }}" data-can-manage="{{ ($canManageTax ?? false) ? '1' : '0' }}" data-can-approve="{{ ($canApproveTax ?? false) ? '1' : '0' }}" data-api="HRD-Payroll-Tax-Rules-Api" data-version-save="HRD-Payroll-Tax-Version-Save" data-version-approve="HRD-Payroll-Tax-Version-Approve" data-bracket-save="HRD-Payroll-Tax-Bracket-Save" data-bracket-archive="HRD-Payroll-Tax-Bracket-Archive-Draft" data-employees-api="HRD-Payroll-Tax-Employees-Api" data-employee-ptkp-save="HRD-Payroll-Tax-Employee-PTKP-Save">
    <section class="kj-payroll-hero p-3 mb-3" aria-labelledby="taxRulesTitle">
        <div class="kj-payroll-hero-content d-flex flex-wrap justify-content-between align-items-start">
            <div class="pr-md-3">
                <span class="eyebrow">Payroll · Aturan Resmi</span>
                <h1 id="taxRulesTitle" class="h3 mt-1 mb-1">Aturan PPh21</h1>
                <p class="mb-0">Catat sumber, tanggal berlaku, dan tarif TER. Payroll hanya memakai versi yang sudah disetujui.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap:.5rem;">
                <a class="btn btn-sm btn-outline-light mb-1" href="HRD-Guide-Detail?key=hrd-payroll-workflow"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Alur Payroll</a>
                @if(!empty($canPreparePayroll))
                    <a class="btn btn-sm btn-light mb-1" href="HRD-Payroll"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Payroll</a>
                @endif
                @if(!empty($canViewComponents))
                    <a class="btn btn-sm btn-outline-light mb-1" href="HRD-Payroll-Components"><i class="fas fa-sliders-h mr-1" aria-hidden="true"></i>Komponen Gaji</a>
                @endif
            </div>
        </div>
    </section>

    <div id="taxRulesMessage" class="alert d-none" role="status" aria-live="polite"></div>

    <section class="kj-catalog-card mb-4" aria-labelledby="taxVersionTitle">
        <div class="kj-panel-header">
            <div>
                <div class="d-flex align-items-center">
                    <h2 id="taxVersionTitle" class="kj-panel-title">Versi sumber dan persetujuan</h2>
                    @include('Pages.HRD.Payroll.Partials.HelpTip', [
                        'label' => 'Effective Date Versioning aturan PPh21',
                        'text' => 'Versi aturan pajak bersifat immutable setelah disetujui. Perubahan regulasi dicatat sebagai draft versi baru dengan tanggal berlaku baru tanpa mengubah snapshot payroll periode sebelumnya.',
                    ])
                </div>
                <p class="kj-panel-help">Versi draft belum dipakai untuk menghitung payroll. Persetujuan mengunci metadata dan bracket.</p>
            </div>
            @if ($canManageTax ?? false)<button id="taxNewVersion" type="button" class="btn btn-sm btn-outline-info">Buat draft dari versi disetujui</button>@endif
        </div>
        <div class="kj-panel-body">
            <div class="form-group">
                <label for="taxVersionSelect">Versi aturan</label>
                <select id="taxVersionSelect" class="custom-select">
                    @forelse ($versions as $version)
                        <option value="{{ (int) $version->id }}" @if ($loop->first) selected @endif>{{ $version->source_version }} · {{ $version->effective_from }} · {{ strtoupper($version->status) }}</option>
                    @empty
                        <option value="">Belum ada versi aturan pajak</option>
                    @endforelse
                </select>
            </div>
            <form id="taxVersionForm" novalidate>
                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                <input type="hidden" name="id" value="{{ $selectedVersion ? (int) $selectedVersion->id : '' }}">
                <div class="form-row">
                    <div class="form-group col-md-6"><label for="taxSourceVersion">Identitas versi sumber *</label><input id="taxSourceVersion" class="form-control" name="source_version" maxlength="160" required aria-describedby="taxSourceVersionError" value="{{ $selectedVersion->source_version ?? '' }}"><small class="form-text text-muted">Contoh: nomor peraturan dan lampiran tabel TER.</small><div id="taxSourceVersionError" class="invalid-feedback" data-error-for="source_version"></div></div>
                    <div class="form-group col-md-6"><label for="taxEffectiveFrom">Berlaku mulai *</label><input id="taxEffectiveFrom" class="form-control" name="effective_from" type="date" required aria-describedby="taxEffectiveFromError" value="{{ $selectedVersion->effective_from ?? '' }}"><div id="taxEffectiveFromError" class="invalid-feedback" data-error-for="effective_from"></div></div>
                </div>
                <div class="form-group"><label for="taxSourceReference">Tautan sumber resmi HTTPS *</label><input id="taxSourceReference" class="form-control" name="source_reference" type="url" maxlength="512" required aria-describedby="taxSourceReferenceError" value="{{ $selectedVersion->source_reference ?? '' }}" placeholder="https://..."><small class="form-text text-muted">Tautan yang disimpan menjadi bagian dari jejak perhitungan.</small><div id="taxSourceReferenceError" class="invalid-feedback" data-error-for="source_reference"></div></div>
                <div class="d-flex flex-wrap align-items-center">
                    @if ($canManageTax ?? false)<button id="taxSaveVersion" class="btn btn-info mr-2 mb-2" type="submit">Simpan draft</button>@endif
                    @if ($canApproveTax ?? false)<button id="taxApproveVersion" class="btn btn-outline-success mr-2 mb-2" type="button">Setujui versi</button>@endif
                    <span id="taxVersionStatus" class="small text-muted mb-2" aria-live="polite"></span>
                </div>
                <p class="small text-muted mb-0">Persetujuan membuat versi ini berlaku untuk payroll mulai tanggal yang dipilih. Revisi payroll yang sudah tersimpan tetap memakai snapshot lamanya; perhitungan ulang memakai versi terbaru.</p>
            </form>
            <div class="table-responsive mt-4">
                <table class="table table-hover mb-0 w-100" id="taxVersionTable">
                    <caption class="sr-only">Riwayat versi aturan pajak PPh21</caption>
                    <thead class="thead-light"><tr><th>Versi sumber</th><th>Berlaku mulai</th><th>Status</th><th>Bracket</th><th>Disetujui oleh</th><th>Waktu persetujuan</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($versions as $version)
                        <tr><td>{{ $version->source_version }}</td><td>{{ $version->effective_from }}</td><td>{{ strtoupper($version->status) }}</td><td>{{ (int) $version->bracket_count }}</td><td>{{ $version->approved_by ?: '—' }}</td><td>{{ $version->approved_at ?: '—' }}</td><td><button class="btn btn-sm btn-outline-info select-tax-version" type="button" data-id="{{ (int) $version->id }}">Pilih</button></td></tr>
                    @empty
                        <tr><td colspan="7" class="kj-empty">Belum ada versi pajak. Pastikan migrasi aturan pajak sudah diterapkan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    @if ($canManageTax ?? false)
        <details class="kj-catalog-card mb-4">
            <summary class="kj-panel-header"><span><strong>Status PTKP karyawan</strong><small class="d-block kj-panel-help">Pastikan setiap status dipilih eksplisit sebelum perhitungan payroll. Nilai legacy “0” yang belum diverifikasi dikosongkan oleh migrasi.</small></span></summary>
            <div class="kj-table-wrap"><table class="table table-hover mb-0 w-100" id="taxEmployeeStatusTable"><caption class="sr-only">Status PTKP karyawan aktif</caption><thead class="thead-light"><tr><th>No. karyawan</th><th>Status PTKP</th><th>Aksi</th></tr></thead><tbody>@forelse ($taxEmployees as $employee)<tr><td>{{ $employee->employee_number }}</td><td>{{ $employee->ptkp_status ?: 'Belum diverifikasi' }}</td><td></td></tr>@empty<tr><td colspan="3" class="kj-empty">Tidak ada karyawan aktif.</td></tr>@endforelse</tbody></table></div>
        </details>
    @endif

    <section class="kj-catalog-card" aria-labelledby="taxBracketsTitle">
        <div class="kj-panel-header">
            <div>
                <div class="d-flex align-items-center">
                    <h2 id="taxBracketsTitle" class="kj-panel-title">Bracket TER versi terpilih</h2>
                    @include('Pages.HRD.Payroll.Partials.HelpTip', [
                        'label' => 'Tarif Efektif Rata-rata (TER) dan PTKP',
                        'text' => 'Setiap status PTKP (TK/0 s.d. K/3) harus memiliki rentang penghasilan bruto yang berurutan mulai dari Rp 0 sampai tanpa batas atas tanpa celah atau tumpang tindih sebelum versi dapat disetujui.',
                    ])
                </div>
                <p class="kj-panel-help">Rentang harus berurutan dari Rp0 sampai tanpa batas atas untuk kedelapan status PTKP sebelum versi dapat disetujui.</p>
            </div>
            @if ($canManageTax)<button id="taxAddBracket" type="button" class="btn btn-sm btn-outline-info">Tambah bracket</button>@endif
        </div>
        <div class="kj-table-wrap"><table class="table table-hover mb-0 w-100" id="taxBracketTable"><caption class="sr-only">Bracket tarif pajak TER untuk versi yang dipilih</caption><thead class="thead-light"><tr><th>PTKP</th><th>Bruto minimum</th><th>Bruto maksimum</th><th>Tarif</th><th>Berlaku mulai</th><th>Status</th><th>Aksi</th></tr></thead><tbody>@forelse ($selectedBrackets as $bracket)<tr><td>{{ $bracket->ptkp_status }}</td><td>Rp {{ number_format((float) $bracket->gross_min, 0, ',', '.') }}</td><td>{{ $bracket->gross_max === null ? 'Tanpa batas' : 'Rp '.number_format((float) $bracket->gross_max, 0, ',', '.') }}</td><td>{{ rtrim(rtrim(number_format((float) $bracket->rate_percent, 4, ',', '.'), '0'), ',') }}%</td><td>{{ $bracket->effective_from }}</td><td>{{ (int) $bracket->active === 1 ? 'Aktif' : 'Diarsipkan' }}</td><td></td></tr>@empty<tr><td colspan="7" class="kj-empty">Belum ada bracket untuk versi ini.</td></tr>@endforelse</tbody></table></div>

        @if ($canManageTax)
            <div class="kj-panel-body border-top">
                <h3 class="h6" id="taxBracketFormTitle">Tambah bracket pada draft</h3>
                <form id="taxBracketForm" class="form-row" novalidate>
                    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="id"><input type="hidden" name="tax_rule_version_id" value="{{ $selectedVersion ? (int) $selectedVersion->id : '' }}">
                    <div class="form-group col-md-2"><label for="taxPtkp">PTKP *</label><select id="taxPtkp" name="ptkp_status" class="custom-select" required aria-describedby="taxPtkpError">@foreach (array_slice($ptkpCodes, 1) as $status)<option value="{{ $status }}">{{ $status }}</option>@endforeach</select><div id="taxPtkpError" class="invalid-feedback" data-error-for="ptkp_status"></div></div>
                    <div class="form-group col-md-3"><label for="taxGrossMin">Bruto minimum *</label><input id="taxGrossMin" name="gross_min" type="number" min="0" step="0.01" class="form-control" required aria-describedby="taxGrossMinError"><div id="taxGrossMinError" class="invalid-feedback" data-error-for="gross_min"></div></div>
                    <div class="form-group col-md-3"><label for="taxGrossMax">Bruto maksimum</label><input id="taxGrossMax" name="gross_max" type="number" min="0" step="0.01" class="form-control" aria-describedby="taxGrossMaxHelp taxGrossMaxError"><small id="taxGrossMaxHelp" class="form-text text-muted">Kosongkan untuk batas terakhir.</small><div id="taxGrossMaxError" class="invalid-feedback" data-error-for="gross_max"></div></div>
                    <div class="form-group col-md-2"><label for="taxRate">Tarif (%) *</label><input id="taxRate" name="rate_percent" type="number" min="0" max="100" step="0.0001" class="form-control" required aria-describedby="taxRateError"><div id="taxRateError" class="invalid-feedback" data-error-for="rate_percent"></div></div>
                    <div class="form-group col-md-2 d-flex align-items-end"><button id="taxSaveBracket" class="btn btn-info mb-3" type="submit">Simpan bracket</button></div>
                </form>
            </div>
        @endif
    </section>
</div>
@php
    $taxRulesClientPayload = [
        'versions' => $versions,
        'brackets' => $brackets,
        'employees' => $taxEmployees ?? [],
        'ptkpCodes' => $ptkpCodes,
    ];
@endphp
<script>window.KJPPT_TAX_RULES = @json($taxRulesClientPayload);</script>
@endsection

@section('js')
<script src="assets/mine/kjppt-payroll-tax-rules.js?v={{ is_file('assets/mine/kjppt-payroll-tax-rules.js') ? filemtime('assets/mine/kjppt-payroll-tax-rules.js') : '1' }}"></script>
@endsection
