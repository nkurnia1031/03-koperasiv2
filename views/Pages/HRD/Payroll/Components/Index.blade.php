@php
    use app\HRD\Support\CsrfGuard;
    $csrf = (new CsrfGuard())->token();
    $components = $components ?? [];
    $levels = $levels ?? [];
@endphp
@extends('Layout.html')

@section('css')
<link rel="stylesheet" href="assets/mine/kjppt-payroll-components.css?v={{ is_file('assets/mine/kjppt-payroll-components.css') ? filemtime('assets/mine/kjppt-payroll-components.css') : '1' }}">
@endsection

@section('isi')
<div class="kj-page kj-payroll-components" data-payroll-components data-csrf="{{ $csrf }}" data-can-manage-components="{{ ($canManageComponents ?? false) ? '1' : '0' }}" data-can-manage-tax="{{ ($canManageTax ?? false) ? '1' : '0' }}" data-employee-options-api="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Salary-Options-Api' : 'HRD-Payroll-Employee-Options-Api' }}" data-assignment-api="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Salary-Api' : 'HRD-Payroll-Employee-Compensation-Api' }}" data-assignment-crud="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Salary-CRUD' : 'HRD-Payroll-Employee-Compensation-CRUD' }}" data-assignment-archive="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Salary-Archive' : 'HRD-Payroll-Employee-Compensation-Archive' }}">
    <section class="kj-payroll-hero p-4 p-lg-5 mb-4" aria-labelledby="payrollComponentsTitle">
        <div class="kj-payroll-hero-content">
            <span class="eyebrow">Payroll · pengaturan karyawan</span>
            <h1 id="payrollComponentsTitle" class="h2 mt-2 mb-2">Atur komponen gaji karyawan</h1>
            <p class="mb-0 text-white-50">Pilih karyawan, siapkan perubahan, lalu simpan dengan tanggal mulai yang jelas. Perubahan ini berlaku untuk payroll pada periode baru.</p>
        </div>
    </section>

    <div id="payrollComponentsMessage" class="alert" role="alert" hidden></div>

    <section class="kj-panel mb-4" aria-labelledby="employeePickerTitle">
        <div class="kj-panel-header">
            <div>
                <h2 id="employeePickerTitle" class="kj-panel-title">1. Pilih karyawan</h2>
                <p class="kj-panel-help">Cari berdasarkan nama, nomor karyawan, atau nomor login. Nominal gaji tidak ditampilkan dalam hasil pencarian.</p>
            </div>
            <span class="badge badge-light border px-3 py-2"><i class="fas fa-user-check text-info mr-1" aria-hidden="true"></i>Karyawan aktif</span>
        </div>
        <div class="kj-panel-body">
            <div class="kj-picker">
                <div>
                    <label for="payrollEmployeeSearch">Cari karyawan</label>
                    <input id="payrollEmployeeSearch" class="form-control" type="search" placeholder="Nama atau nomor pekerja" autocomplete="off">
                </div>
                <div>
                    <label for="payrollEmployeeSelect">Karyawan terpilih <span class="text-danger">*</span></label>
                    <select id="payrollEmployeeSelect" class="custom-select" required disabled>
                        <option value="">Memuat karyawan...</option>
                    </select>
                </div>
                <button class="btn btn-outline-info" id="payrollEmployeeSearchButton" type="button"><i class="fas fa-search mr-1" aria-hidden="true"></i>Cari</button>
            </div>
            <div id="payrollEmployeeResults" class="small text-muted mt-2" role="status">Memuat karyawan aktif...</div>
        </div>
    </section>

    <div id="payrollLoadingState" class="kj-panel mb-4" hidden>
        <div class="kj-panel-body text-center text-muted py-5"><i class="fas fa-circle-notch fa-spin text-info mb-2" aria-hidden="true"></i><div>Memuat komponen karyawan...</div></div>
    </div>

    <div id="payrollEmployeeWorkspace" hidden>
        <section class="kj-employee-chip mb-4" aria-live="polite">
            <span class="kj-employee-avatar" aria-hidden="true"><i class="fas fa-user"></i></span>
            <div><strong id="payrollEmployeeName">Karyawan terpilih</strong><span id="payrollEmployeeMeta" class="d-block small text-muted"></span></div>
        </section>

        <div class="row">
            <div class="col-xl-5 mb-4">
                <section class="kj-summary-grid" aria-label="Ringkasan komponen karyawan">
                    <article class="kj-summary-card"><h3><i class="fas fa-wallet mr-2" aria-hidden="true"></i>Pendapatan tetap</h3><ul id="payrollFixedSummary" class="kj-summary-list"></ul></article>
                    <article class="kj-summary-card"><h3><i class="fas fa-shield-alt mr-2" aria-hidden="true"></i>BPJS &amp; Jamsostek</h3><ul id="payrollContributionSummary" class="kj-summary-list"></ul></article>
                    <article class="kj-summary-card"><h3><i class="fas fa-calculator mr-2" aria-hidden="true"></i>Persiapan gross up</h3><ul id="payrollPreparationSummary" class="kj-summary-list"></ul><p class="small text-muted mt-2 mb-0">Belum ikut perhitungan payroll.</p></article>
                    <article class="kj-summary-card"><h3><i class="fas fa-plus-circle mr-2" aria-hidden="true"></i>Komponen lainnya</h3><ul id="payrollOtherSummary" class="kj-summary-list"></ul></article>
                    <article class="kj-summary-card"><h3><i class="fas fa-history mr-2" aria-hidden="true"></i>Riwayat perubahan</h3><ul id="payrollHistorySummary" class="kj-history-list"></ul><p class="small text-muted mt-2 mb-0">Aktor dan waktu pencatatan tersimpan di log audit.</p></article>
                </section>
            </div>

            <div class="col-xl-7 mb-4">
                <section class="kj-panel" aria-labelledby="assignmentEditorTitle">
                    <div class="kj-panel-header">
                        <div><h2 id="assignmentEditorTitle" class="kj-panel-title">2. Siapkan perubahan</h2><p class="kj-panel-help">Untuk membuat versi baru, gunakan tanggal mulai yang belum masuk payroll terkunci.</p></div>
                        <span class="badge badge-light border px-3 py-2">Satu kali simpan</span>
                    </div>
                    <div class="kj-panel-body">
                        <form id="payrollAssignmentForm" novalidate>
                            <div id="payrollAssignmentRows"></div>
                            <button id="addAssignmentButton" class="btn btn-sm btn-outline-info mt-2" type="button"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah komponen lain</button>
                            <div id="payrollChangePreview" class="kj-preview mt-4" aria-live="polite">
                                <div><span class="kj-preview-label">Nilai saat ini</span><span class="kj-preview-value" data-preview="before">Rp 0</span></div>
                                <div><span class="kj-preview-label">Setelah perubahan</span><span class="kj-preview-value" data-preview="after">Rp 0</span></div>
                                <div><span class="kj-preview-label">Mulai berlaku</span><span class="kj-preview-value" data-preview="date">Belum diisi</span></div>
                                <div class="small text-muted" data-preview="impact">Pilih komponen untuk melihat perubahan yang disiapkan.</div>
                            </div>
                            <div class="kj-action-bar">
                                <span class="small text-muted"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Nominal final mengikuti aturan payroll dan tanggal efektif.</span>
                                <button id="saveAssignmentButton" class="btn btn-info" type="submit"><i class="fas fa-save mr-1" aria-hidden="true"></i><span data-save-label>Simpan perubahan</span></button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <section class="kj-catalog-card mb-4" aria-labelledby="catalogTitle">
        <div class="kj-panel-header">
            <div><h2 id="catalogTitle" class="kj-panel-title">Katalog komponen dan level</h2><p class="kj-panel-help">Kelola pilihan yang dapat dipakai pada pengaturan karyawan. Data assignment dan histori tidak dihapus saat komponen diarsipkan.</p></div>
            @if ($canManageComponents ?? false)<button id="addSalaryComponentButton" type="button" class="btn btn-sm btn-outline-info"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah komponen</button>@endif
        </div>
        <div class="kj-table-wrap">
            <table id="salaryCatalogTable" class="table table-hover mb-0 w-100 kj-catalog-table">
                <thead class="thead-light"><tr><th>Komponen</th><th>Kategori</th><th>Pengaturan</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($components as $component)
                    <tr>
                        <td><strong>{{ $component->name }}</strong><small class="d-block text-muted">{{ $component->code }}</small></td>
                        <td>{{ ['base_salary'=>'Gaji pokok','position_allowance'=>'Tunjangan jabatan','transport_allowance'=>'Tunjangan transport','bpjs'=>'BPJS','jamsostek'=>'Jamsostek','regular_income_gross_up'=>'Regular income gross up','other'=>'Tunjangan lainnya'][$component->category] ?? $component->category }}</td>
                        <td>{{ $component->assignment_mode === 'level' ? ($component->level_count . ' level') : 'Per karyawan' }}</td>
                        <td><span class="kj-status {{ (int) $component->active === 1 ? 'kj-status-active' : 'kj-status-archived' }}">{{ (int) $component->active === 1 ? 'Aktif' : 'Diarsipkan' }}</span></td>
                        <td class="text-nowrap">{{ $component->assignment_mode === 'level' ? 'Gunakan tombol tambah level setelah data dimuat.' : 'Nominal diatur pada karyawan.' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="kj-empty">Belum ada komponen gaji. Tambahkan komponen pertama untuk memulai.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="kj-catalog-card mb-4" aria-labelledby="taxBracketTitle">
        <div class="kj-panel-header">
            <div><h2 id="taxBracketTitle" class="kj-panel-title">Acuan pajak TER bulanan</h2><p class="kj-panel-help">Acuan berdasarkan status PTKP dan rentang penghasilan bruto. PTKP 0 tidak dikenakan pajak.</p></div>
            @if ($canManageTax ?? false)<button id="addTaxBracketButton" type="button" class="btn btn-sm btn-outline-info"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah acuan</button>@endif
        </div>
        <div class="kj-table-wrap"><table id="taxBracketTable" class="table table-hover mb-0 w-100"><thead class="thead-light"><tr><th>PTKP</th><th>Bruto minimum</th><th>Bruto maksimum</th><th>Tarif</th><th>Berlaku</th><th>Status</th>@if ($canManageTax ?? false)<th>Aksi</th>@endif</tr></thead><tbody>@forelse (($tax_brackets ?? []) as $bracket)<tr><td>{{ $bracket->ptkp_status }}</td><td>Rp {{ number_format((float) $bracket->gross_min, 0, ',', '.') }}</td><td>{{ $bracket->gross_max === null ? 'Tanpa batas' : 'Rp '.number_format((float) $bracket->gross_max, 0, ',', '.') }}</td><td>{{ rtrim(rtrim(number_format((float) $bracket->rate_percent, 4, ',', '.'), '0'), ',') }}%</td><td>{{ $bracket->effective_from }} s/d {{ $bracket->effective_until ?: 'selanjutnya' }}</td><td><span class="kj-status {{ (int) $bracket->active === 1 ? 'kj-status-active' : 'kj-status-archived' }}">{{ (int) $bracket->active === 1 ? 'Aktif' : 'Diarsipkan' }}</span></td>@if ($canManageTax ?? false)<td><button type="button" class="btn btn-sm btn-outline-info edit-tax-bracket" data-id="{{ (int) $bracket->id }}">Edit</button> <button type="button" class="btn btn-sm btn-outline-danger archive-tax-bracket" data-id="{{ (int) $bracket->id }}">Arsipkan</button></td>@endif</tr>@empty<tr><td colspan="7" class="kj-empty">Belum ada acuan pajak.</td></tr>@endforelse</tbody></table></div>
    </section>
</div>
@endsection

@section('modal')
@if ($canManageComponents ?? false)
<div class="modal fade" id="salaryComponentModal" tabindex="-1" role="dialog" aria-labelledby="salaryComponentModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document"><form class="modal-content" id="salaryComponentForm" novalidate>
        <div class="modal-header"><div><h2 class="modal-title h5" id="salaryComponentModalTitle">Tambah komponen gaji</h2><small class="text-muted">Gunakan nama yang mudah dipahami oleh pengelola payroll.</small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body"><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="id">
            <div class="form-row"><div class="form-group col-md-4"><label for="salaryComponentCode">Kode *</label><input id="salaryComponentCode" class="form-control" name="code" required pattern="[a-z][a-z0-9_]{2,59}"><div class="invalid-feedback" data-field-error>Gunakan huruf kecil, angka, dan garis bawah.</div></div><div class="form-group col-md-8"><label for="salaryComponentName">Nama komponen *</label><input id="salaryComponentName" class="form-control" name="name" required maxlength="120"><div class="invalid-feedback" data-field-error>Isi nama komponen.</div></div></div>
            <div class="form-row"><div class="form-group col-md-6"><label for="salaryComponentCategory">Kategori *</label><select id="salaryComponentCategory" class="custom-select" name="category" required><option value="other">Tunjangan lainnya</option><option value="base_salary">Gaji pokok</option><option value="position_allowance">Tunjangan jabatan</option><option value="transport_allowance">Tunjangan transport</option><option value="bpjs">BPJS</option><option value="jamsostek">Jamsostek</option><option value="regular_income_gross_up">Regular income gross up (persiapan)</option></select></div><div class="form-group col-md-6"><label for="salaryComponentType">Jenis</label><select id="salaryComponentType" class="custom-select" name="type"><option value="earning">Tambahan penghasilan</option><option value="deduction">Potongan</option></select></div></div>
            <div class="form-row"><div class="form-group col-md-6"><label for="salaryComponentDefaultAmount">Nominal default</label><input id="salaryComponentDefaultAmount" class="form-control" type="number" min="0" step="0.01" name="default_amount" value="0"><small class="form-text text-muted">Dipakai sebagai saran awal untuk komponen nominal per karyawan.</small></div><div class="form-group col-md-6 d-flex align-items-center pt-3"><div class="custom-control custom-checkbox"><input id="salaryComponentTaxable" class="custom-control-input" type="checkbox" name="taxable" value="1"><label class="custom-control-label" for="salaryComponentTaxable">Masuk dasar pajak</label></div><input type="hidden" name="is_fixed" value="1"></div></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit">Simpan komponen</button></div>
    </form></div>
</div>

<div class="modal fade" id="salaryLevelModal" tabindex="-1" role="dialog" aria-labelledby="salaryLevelModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document"><form class="modal-content" id="salaryLevelForm" novalidate>
        <div class="modal-header"><div><h2 class="modal-title h5" id="salaryLevelModalTitle">Tambah level gaji</h2><small class="text-muted">Satu kode level tidak boleh memiliki periode yang bertumpang tindih.</small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body"><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="id">
            <div class="form-group"><label for="salaryLevelComponent">Komponen level *</label><select id="salaryLevelComponent" class="custom-select" name="component_id" required><option value="">Pilih komponen...</option>@foreach ($components as $component) @if ($component->assignment_mode === 'level')<option value="{{ $component->id }}">{{ $component->name }}</option>@endif @endforeach</select><div class="invalid-feedback" data-field-error>Pilih komponen level.</div></div>
            <div class="form-row"><div class="form-group col-md-4"><label for="salaryLevelCode">Kode level *</label><input id="salaryLevelCode" class="form-control" name="level_code" required pattern="[a-z0-9][a-z0-9_-]{0,59}"><div class="invalid-feedback" data-field-error>Isi kode level.</div></div><div class="form-group col-md-8"><label for="salaryLevelName">Nama level *</label><input id="salaryLevelName" class="form-control" name="level_name" required maxlength="120"><div class="invalid-feedback" data-field-error>Isi nama level.</div></div></div>
            <div class="form-row"><div class="form-group col-md-4"><label for="salaryLevelAmount">Nominal *</label><input id="salaryLevelAmount" class="form-control" type="number" min="0" step="0.01" name="amount" required><div class="invalid-feedback" data-field-error>Isi nominal nol atau lebih.</div></div><div class="form-group col-md-4"><label for="salaryLevelFrom">Berlaku mulai *</label><input id="salaryLevelFrom" class="form-control" type="date" name="effective_from" required><div class="invalid-feedback" data-field-error>Isi tanggal mulai.</div></div><div class="form-group col-md-4"><label for="salaryLevelUntil">Berlaku sampai</label><input id="salaryLevelUntil" class="form-control" type="date" name="effective_until"><div class="invalid-feedback" data-field-error>Periksa rentang tanggal.</div></div></div>
            <div class="form-group"><label for="salaryLevelSort">Urutan tampilan</label><input id="salaryLevelSort" class="form-control" type="number" min="0" max="32767" name="sort_order" value="0"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit">Simpan level</button></div>
    </form></div>
</div>
@endif
@if ($canManageTax ?? false)
<div class="modal fade" id="taxBracketModal" tabindex="-1" role="dialog" aria-labelledby="taxBracketModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable" role="document"><form class="modal-content" id="taxBracketForm" novalidate><div class="modal-header"><div><h2 class="modal-title h5" id="taxBracketModalTitle">Tambah acuan pajak</h2><small class="text-muted">Range bruto dan periode tidak boleh bertumpang tindih.</small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div id="taxBracketMessage" class="alert d-none" role="alert"></div><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="id"><div class="form-row"><div class="form-group col-md-4"><label>PTKP *</label><select name="ptkp_status" class="form-control" required><option value="TK/0">TK/0</option><option value="TK/1">TK/1</option><option value="TK/2">TK/2</option><option value="TK/3">TK/3</option><option value="K/0">K/0</option><option value="K/1">K/1</option><option value="K/2">K/2</option><option value="K/3">K/3</option></select></div><div class="form-group col-md-4"><label>Bruto minimum *</label><input name="gross_min" type="number" min="0" step="0.01" class="form-control" required></div><div class="form-group col-md-4"><label>Bruto maksimum</label><input name="gross_max" type="number" min="0" step="0.01" class="form-control"><small class="form-text text-muted">Kosongkan untuk batas terakhir.</small></div></div><div class="form-row"><div class="form-group col-md-4"><label>Tarif (%) *</label><input name="rate_percent" type="number" min="0" max="100" step="0.0001" class="form-control" required></div><div class="form-group col-md-4"><label>Berlaku mulai *</label><input name="effective_from" type="date" class="form-control" required></div><div class="form-group col-md-4"><label>Berlaku sampai</label><input name="effective_until" type="date" class="form-control"></div></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-info">Simpan acuan</button></div></form></div></div>
@endif
@endsection

@section('js')
<script>
    window.KJPPT_SALARY_CATALOG = @json(['components' => $components, 'levels' => $levels, 'tax_brackets' => $tax_brackets ?? []]);
</script>
<script src="assets/mine/kjppt-payroll-components.js?v={{ is_file('assets/mine/kjppt-payroll-components.js') ? filemtime('assets/mine/kjppt-payroll-components.js') : '1' }}"></script>
@endsection
