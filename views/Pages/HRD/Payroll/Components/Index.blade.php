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
<div class="kj-page kj-payroll-components" data-payroll-components data-csrf="{{ $csrf }}" data-can-manage-components="{{ ($canManageComponents ?? false) ? '1' : '0' }}" data-can-manage-tax="{{ ($canManageTax ?? false) ? '1' : '0' }}" data-can-manage-assignments="{{ ($canManageAssignments ?? false) ? '1' : '0' }}" data-catalog-api="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Komponen-Gaji-Api' : 'HRD-Payroll-Components-Api' }}" data-tax-api="HRD-Payroll-Tax-Brackets-Api" data-overview-api="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Salary-Overview-Api' : 'HRD-Payroll-Employee-Overview-Api' }}" data-employee-options-api="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Salary-Options-Api' : 'HRD-Payroll-Employee-Options-Api' }}" data-assignment-api="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Salary-Api' : 'HRD-Payroll-Employee-Compensation-Api' }}" data-assignment-crud="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Salary-CRUD' : 'HRD-Payroll-Employee-Compensation-CRUD' }}" data-assignment-archive="{{ (($data['link'] ?? '') === 'HRD-Karyawan-Komponen-Gaji') ? 'HRD-Karyawan-Salary-Archive' : 'HRD-Payroll-Employee-Compensation-Archive' }}">
    <section class="kj-payroll-hero p-3 mb-3" aria-labelledby="payrollComponentsTitle">
        <div class="kj-payroll-hero-content d-flex flex-wrap justify-content-between align-items-start">
            <div class="pr-md-3">
                <span class="eyebrow">Payroll · Pengaturan Karyawan</span>
                <h1 id="payrollComponentsTitle" class="h3 mt-1 mb-1">{{ ($canManageAssignments ?? false) ? 'Komponen gaji karyawan' : 'Riwayat komponen gaji' }}</h1>
                <p class="mb-0 text-white-50">{{ ($canManageAssignments ?? false) ? 'Lihat komponen efektif per karyawan. Pilih Atur komponen untuk memperbarui assignment.' : 'Lihat katalog serta catatan arsip dan pembatalan komponen.' }}</p>
            </div>
            <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap:.5rem;">
                <a class="btn btn-sm btn-outline-light" href="HRD-Guide-Detail?key=hrd-payroll-workflow"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Alur Payroll</a>
                @if(!empty($canPreparePayroll))
                    <a class="btn btn-sm btn-light" href="HRD-Payroll"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Payroll</a>
                @endif
            </div>
        </div>
    </section>

    <div id="payrollComponentsMessage" class="alert" role="alert" hidden></div>

    <ul class="nav nav-tabs kj-payroll-tabs mb-4" id="payrollComponentsTabs" role="tablist" aria-label="Bagian komponen gaji">
        @if ($canManageAssignments ?? false)<li class="nav-item" role="presentation"><a class="nav-link active" id="payrollOverviewTabLink" href="#payrollOverviewPane" role="tab" aria-label="Komponen per karyawan" aria-controls="payrollOverviewPane" aria-selected="true" data-toggle="tab"><span class="kj-tab-label-long">Komponen per karyawan</span><span class="kj-tab-label-short" aria-hidden="true">Komponen</span></a></li>@endif
        <li class="nav-item" role="presentation"><a class="nav-link {{ ($canManageAssignments ?? false) ? '' : 'active' }}" id="salaryCatalogTabLink" href="#salaryCatalogPane" role="tab" aria-label="Katalog komponen" aria-controls="salaryCatalogPane" aria-selected="{{ ($canManageAssignments ?? false) ? 'false' : 'true' }}" data-toggle="tab"><span class="kj-tab-label-long">Katalog komponen</span><span class="kj-tab-label-short" aria-hidden="true">Katalog</span></a></li>
        <li class="nav-item" role="presentation"><a class="nav-link" id="salaryTaxTabLink" href="#salaryTaxPane" role="tab" aria-label="Tabel TER" aria-controls="salaryTaxPane" aria-selected="false" data-toggle="tab"><span class="kj-tab-label-long">Tabel TER</span><span class="kj-tab-label-short" aria-hidden="true">TER</span></a></li>
    </ul>

    <div class="tab-content">
    @if ($canManageAssignments ?? false)
    <section class="tab-pane fade show active" id="payrollOverviewPane" role="tabpanel" aria-labelledby="payrollOverviewTabLink" tabindex="0">
        <div id="payrollOverviewContent">
        <section class="kj-panel mb-4" aria-labelledby="payrollOverviewTitle">
            <div class="kj-panel-header kj-overview-panel-header">
                <div>
                    <h2 id="payrollOverviewTitle" class="kj-panel-title" tabindex="-1">Ringkasan komponen efektif</h2>
                    <p class="kj-panel-help">Ringkasan memakai nominal tetap dan jumlah tarif. Buka rincian untuk rumus, nilai assignment, tanggal efektif, status, serta aksi.</p>
                </div>
                <span class="badge badge-light border px-3 py-2"><i class="fas fa-users text-info mr-1" aria-hidden="true"></i>Karyawan aktif</span>
            </div>
            <div class="kj-panel-body">
                <div class="kj-overview-filter">
                    <div><label for="payrollOverviewSearch">Cari karyawan</label><input id="payrollOverviewSearch" class="form-control" type="search" placeholder="Nama, No. Karyawan, atau No. Pekerja" autocomplete="off"></div>
                    <button id="payrollOverviewSearchButton" class="btn btn-outline-info" type="button"><i class="fas fa-search mr-1" aria-hidden="true"></i>Cari</button>
                </div>
                <div id="payrollOverviewStatus" class="small text-muted mt-3" role="status" aria-live="polite">Memuat ringkasan karyawan...</div>
                <div class="kj-overview-table-wrap mt-3">
                    <table class="table table-hover mb-0 w-100 kj-overview-table">
                        <thead class="thead-light"><tr><th>Karyawan</th><th>Pendapatan</th><th>Potongan</th><th>Gross-up</th><th>Kontribusi</th><th>Aksi</th></tr></thead>
                        <tbody id="payrollOverviewTableBody"><tr><td colspan="6" class="kj-empty">Memuat data...</td></tr></tbody>
                    </table>
                </div>
                <div id="payrollOverviewCards" class="kj-overview-cards mt-3" aria-label="Ringkasan komponen per karyawan"></div>
                <nav class="kj-overview-pagination mt-3" aria-label="Halaman daftar karyawan">
                    <button id="payrollOverviewPrevious" class="btn btn-sm btn-outline-secondary" type="button" disabled><i class="fas fa-chevron-left mr-1" aria-hidden="true"></i>Sebelumnya</button>
                    <span id="payrollOverviewPage" class="small text-muted" aria-live="polite">Halaman 1</span>
                    <button id="payrollOverviewNext" class="btn btn-sm btn-outline-secondary" type="button" disabled>Berikutnya<i class="fas fa-chevron-right ml-1" aria-hidden="true"></i></button>
                </nav>
            </div>
        </section>
        </div>

    <div id="payrollEmployeeEditor" hidden>
        <button id="payrollBackToOverview" class="btn btn-sm btn-outline-secondary mb-3" type="button"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke daftar</button>

    <section class="kj-panel mb-4" aria-labelledby="employeePickerTitle">
        <div class="kj-panel-header">
            <div>
                <h2 id="employeePickerTitle" class="kj-panel-title">Ganti karyawan untuk diedit</h2>
                <p class="kj-panel-help">Cari berdasarkan nama, No. Karyawan, atau No. Pekerja.</p>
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
                        <option value="">Cari karyawan...</option>
                    </select>
                </div>
                <button class="btn btn-outline-info" id="payrollEmployeeSearchButton" type="button"><i class="fas fa-search mr-1" aria-hidden="true"></i>Cari</button>
            </div>
            <div id="payrollEmployeeResults" class="small text-muted mt-2" role="status">Cari karyawan untuk mengganti pilihan.</div>
        </div>
    </section>

    <div id="payrollLoadingState" class="kj-panel mb-4" hidden>
        <div class="kj-panel-body text-center text-muted py-5"><i class="fas fa-circle-notch fa-spin text-info mb-2" aria-hidden="true"></i><div>Memuat komponen karyawan...</div></div>
    </div>

    <div id="payrollEmployeeWorkspace" hidden>
        <section class="kj-employee-chip mb-4" aria-live="polite">
            <span class="kj-employee-avatar" aria-hidden="true"><i class="fas fa-user"></i></span>
            <div><strong id="payrollEmployeeName" tabindex="-1">Karyawan terpilih</strong><span id="payrollEmployeeMeta" class="d-block small text-muted"></span></div>
        </section>

        <div class="row">
            <div class="col-xl-5 mb-4">
                <section class="kj-summary-grid" aria-label="Ringkasan komponen karyawan">
                    <article class="kj-summary-card"><h3><i class="fas fa-wallet mr-2" aria-hidden="true"></i>Komponen wajib</h3><ul id="payrollFixedSummary" class="kj-summary-list"></ul></article>
                    <article class="kj-summary-card"><h3><i class="fas fa-shield-alt mr-2" aria-hidden="true"></i>BPJS &amp; Jamsostek</h3><ul id="payrollContributionSummary" class="kj-summary-list"></ul></article>
                    <article class="kj-summary-card">
                        <div class="d-flex align-items-center mb-1">
                            <h3 class="mb-0"><i class="fas fa-building mr-2" aria-hidden="true"></i>Kontribusi perusahaan · di luar THP</h3>
                            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                'label' => 'Kontribusi perusahaan di luar THP',
                                'text' => 'Iuran yang dibayar perusahaan (mis. BPJS bagian pemberi kerja). Tidak mengurangi gaji bersih (take-home pay) karyawan.',
                            ])
                        </div>
                        <ul id="payrollEmployerContributionSummary" class="kj-summary-list"></ul>
                    </article>
                    <article class="kj-summary-card">
                        <div class="d-flex align-items-center mb-1">
                            <h3 class="mb-0"><i class="fas fa-calculator mr-2" aria-hidden="true"></i>Potongan gross-up</h3>
                            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                'label' => 'Potongan gross-up pada draft',
                                'text' => 'Potongan karyawan yang ditandai gross-up diganti kembali sebagai satu baris penghasilan tambahan pada draft payroll, tanpa menghitung ulang tarif TER atas gross-up.',
                            ])
                        </div>
                        <ul id="payrollGrossUpSummary" class="kj-summary-list"></ul>
                        <p class="small text-muted mt-2 mb-0">Hanya potongan karyawan yang ditandai. Draft memakai offset setelah TER dan tidak menghitung ulang TER atas gross-up.</p>
                    </article>
                    <article class="kj-summary-card"><h3><i class="fas fa-plus-circle mr-2" aria-hidden="true"></i>Komponen lainnya</h3><ul id="payrollOtherSummary" class="kj-summary-list"></ul></article>
                    <article class="kj-summary-card"><h3><i class="fas fa-history mr-2" aria-hidden="true"></i>Riwayat perubahan</h3><ul id="payrollHistorySummary" class="kj-history-list"></ul><p class="small text-muted mt-2 mb-0">Aktor dan waktu pencatatan tersimpan di log audit.</p></article>
                </section>
            </div>

            <div class="col-xl-7 mb-4">
                <section class="kj-panel" aria-labelledby="assignmentEditorTitle">
                    <div class="kj-panel-header">
                    <div>
                        <div class="d-flex align-items-center">
                            <h2 id="assignmentEditorTitle" class="kj-panel-title" tabindex="-1">Siapkan perubahan</h2>
                            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                'label' => 'Effective Date Versioning',
                                'text' => 'Setiap perubahan memakai tanggal mulai berlaku (effective date) sehingga membuat versi baru tanpa mengubah histori payroll periode sebelumnya yang sudah terkunci.',
                            ])
                        </div>
                        <p class="kj-panel-help">Untuk membuat versi baru, gunakan tanggal mulai yang belum masuk payroll terkunci.</p>
                    </div>
                        <span class="badge badge-light border px-3 py-2">Satu kali simpan</span>
                    </div>
                    <div class="kj-panel-body">
                        <form id="payrollAssignmentForm" novalidate>
                            <div id="payrollAssignmentRows"></div>
                            <button id="addAssignmentButton" class="btn btn-sm btn-outline-info mt-2" type="button"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah komponen lain</button>
                            <div id="payrollChangePreview" class="kj-preview mt-4" aria-live="polite">
                                <div><span class="kj-preview-label">Assignment aktif</span><span class="kj-preview-value" data-preview="before">0 assignment aktif</span></div>
                                <div><span class="kj-preview-label">Perubahan disiapkan</span><span class="kj-preview-value" data-preview="after">0 perubahan disiapkan</span></div>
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
    </div>
    </section>
    @endif

    <section class="tab-pane fade {{ ($canManageAssignments ?? false) ? '' : 'show active' }}" id="salaryCatalogPane" role="tabpanel" aria-labelledby="salaryCatalogTabLink" tabindex="0">
    <section class="kj-catalog-card mb-4" aria-labelledby="catalogTitle">
        <div class="kj-panel-header">
            <div>
                <div class="d-flex align-items-center">
                    <h2 id="catalogTitle" class="kj-panel-title">Katalog komponen dan level</h2>
                    @include('Pages.HRD.Payroll.Partials.HelpTip', [
                        'label' => 'Versi tanggal efektif dan pengarsipan katalog',
                        'text' => 'Setiap perubahan tarif atau status global memakai tanggal efektif agar membentuk versi baru. Mengarsipkan komponen tidak menghapus riwayat assignment atau payroll yang sudah tercatat.',
                    ])
                </div>
                <p class="kj-panel-help">Kelola pilihan yang dapat dipakai pada pengaturan karyawan. Data assignment dan histori tidak dihapus saat komponen diarsipkan.</p>
            </div>
            @if ($canManageComponents ?? false)<button id="addSalaryComponentButton" type="button" class="btn btn-sm btn-outline-info"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah komponen</button>@endif
        </div>
        <div class="kj-table-wrap">
            <table id="salaryCatalogTable" class="table table-hover mb-0 w-100 kj-catalog-table">
                <thead class="thead-light">
                    <tr>
                        <th>Komponen</th>
                        <th>Kategori</th>
                        <th>Pengaturan</th>
                        <th>
                            Gross-up
                            @include('Pages.HRD.Payroll.Partials.HelpTip', [
                                'label' => 'Gross-up pada katalog komponen',
                                'text' => 'Jika Ya, potongan karyawan pada komponen ini ditambahkan kembali sebagai satu baris penghasilan gross-up pada draft payroll. Kontribusi perusahaan di luar THP tidak masuk gross-up.',
                            ])
                        </th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($components as $component)
                    @php($isSystemDefault = (int) ($component->is_system_default ?? 0) === 1)
                    @php($globalStatus = $global_statuses[$component->code] ?? ['is_enabled' => true])
                    @php($globallyEnabled = !$isSystemDefault || $component->code === 'base_salary' || ($globalStatus['is_enabled'] ?? true))
                    <tr>
                        <td><strong>{{ $component->name }}</strong><small class="d-block text-muted">{{ $component->code }}</small>@if((int) ($component->is_system_default ?? 0) === 1)<span class="badge badge-info mt-1">Bawaan sistem · terkunci</span>@endif</td>
                        <td>{{ ['base_salary'=>'Gaji pokok','position_allowance'=>'Tunjangan jabatan','attendance_allowance'=>'Tunjangan kehadiran','overtime'=>'Lembur','overtime_rate'=>'Tarif lembur','transport_allowance'=>'Tunjangan transport','bpjs'=>'BPJS','jamsostek'=>'Jamsostek','regular_income_gross_up'=>'Penghasilan gross-up','other'=>'Tunjangan lainnya'][$component->category] ?? $component->category }}</td>
                        <td>{{ $component->assignment_mode === 'level' ? ($component->level_count . ' level') : 'Per karyawan' }}</td>
                        <td>{{ (int) ($component->include_in_gross_up ?? 0) === 1 ? 'Ya' : 'Tidak' }}</td>
                        <td><span class="kj-status {{ $globallyEnabled ? 'kj-status-active' : 'kj-status-archived' }}">{{ $isSystemDefault ? ($globallyEnabled ? 'Aktif global' : 'Nonaktif global') : ((int) $component->active === 1 ? 'Aktif' : 'Diarsipkan') }}</span></td>
                        <td>
                            @if(($canManageComponents ?? false) && !$isSystemDefault)
                                <label class="kj-effective-date-label">Efektif mulai<input class="form-control form-control-sm component-effective-date" type="date" value="{{ date('Y-m-d') }}"></label>
                                @if((int) $component->active === 1)<button type="button" class="btn btn-sm btn-outline-secondary edit-component" data-id="{{ (int) $component->id }}">Ubah</button><button type="button" class="btn btn-sm btn-link text-danger archive-component" data-id="{{ (int) $component->id }}">Arsipkan</button>@else<button type="button" class="btn btn-sm btn-link text-success restore-component" data-id="{{ (int) $component->id }}">Pulihkan</button>@endif
                            @elseif($isSystemDefault && $component->code === 'base_salary')
                                <span class="small text-muted">Selalu aktif · tidak dapat dinonaktifkan</span>
                            @elseif($isSystemDefault && ($canManageComponents ?? false))
                                <label class="kj-effective-date-label">Efektif mulai<input class="form-control form-control-sm global-status-date" type="date" value="{{ date('Y-m-d') }}"></label>
                                <button type="button" class="btn btn-sm btn-outline-{{ $globallyEnabled ? 'danger' : 'success' }} toggle-system-component" data-id="{{ (int) $component->id }}" data-enabled="{{ $globallyEnabled ? '0' : '1' }}">{{ $globallyEnabled ? 'Nonaktifkan global' : 'Aktifkan global' }}</button>
                            @elseif($isSystemDefault)
                                <span class="small text-muted">Status global {{ $globallyEnabled ? 'aktif' : 'nonaktif' }}</span>
                            @else
                                {{ $component->assignment_mode === 'level' ? 'Level terkunci atau dikelola oleh Admin/Bendahara.' : 'Nominal diatur pada karyawan.' }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kj-empty">Belum ada komponen gaji. Tambahkan komponen pertama untuk memulai.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div id="pendingCatalogChangesPanel" hidden></div>
    </section>
    <section class="kj-catalog-card mb-4" aria-labelledby="salaryArchiveHistoryTitle">
        <div class="kj-panel-header">
            <div>
                <h2 id="salaryArchiveHistoryTitle" class="kj-panel-title">Riwayat arsip dan pembatalan</h2>
                <p class="kj-panel-help">Riwayat dimuat bertahap dari yang terbaru, beserta status sebelum/sesudah, aktor, waktu, dan sumber audit. Nominal payroll tidak ditampilkan.</p>
            </div>
        </div>
        <p id="salaryArchiveHistoryStatus" class="small text-muted px-3 mb-2" role="status" aria-live="polite">Menampilkan {{ count($archive_history ?? []) }} dari {{ (int) ($archive_history_total ?? 0) }} peristiwa.</p>
        <div class="kj-table-wrap kj-archive-history-wrap">
            <table class="table table-hover mb-0 w-100 kj-archive-history-table" aria-describedby="salaryArchiveHistoryHelp">
                <caption id="salaryArchiveHistoryHelp" class="sr-only">Riwayat definisi, level, penugasan, proposal, dan approval komponen gaji yang diarsipkan atau dibatalkan.</caption>
                <thead class="thead-light"><tr><th scope="col">Jenis dan referensi</th><th scope="col">Perubahan status</th><th scope="col">Aktor</th><th scope="col">Waktu dan sumber</th></tr></thead>
                <tbody id="salaryArchiveHistoryTableBody">
                @forelse (($archive_history ?? []) as $history)
                    <tr data-archive-history-row="1">
                        <td data-label="Jenis dan referensi"><strong>{{ $history['event_type'] }}</strong><span class="d-block small text-muted">{{ $history['reference'] }}</span></td>
                        <td data-label="Perubahan status">{{ $history['before_status'] }} <span aria-label="menjadi">&rarr;</span> {{ $history['after_status'] }}</td>
                        <td data-label="Aktor">{{ $history['actor'] }}</td>
                        <td data-label="Waktu dan sumber"><time datetime="{{ $history['recorded_at'] }}">{{ $history['recorded_at'] }}</time><span class="d-block small text-muted">{{ $history['source'] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="kj-empty">Belum ada riwayat arsip atau pembatalan komponen gaji.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ((int) ($archive_history_total ?? 0) > count($archive_history ?? []))
            <div class="px-3 pb-3">
                <button id="salaryArchiveHistoryLoadMore" type="button" class="btn btn-sm btn-outline-info" data-next-offset="{{ count($archive_history ?? []) }}" data-total="{{ (int) ($archive_history_total ?? 0) }}" data-page-size="{{ (int) ($archive_history_page_size ?? 25) }}" aria-controls="salaryArchiveHistoryTableBody">Muat {{ min((int) ($archive_history_page_size ?? 25), (int) $archive_history_total - count($archive_history ?? [])) }} riwayat berikutnya</button>
            </div>
        @endif
    </section>
    </section>

    <section class="tab-pane fade" id="salaryTaxPane" role="tabpanel" aria-labelledby="salaryTaxTabLink" tabindex="0">
    <section class="kj-catalog-card mb-4" aria-labelledby="taxBracketTitle">
        <div class="kj-panel-header">
            <div><h2 id="taxBracketTitle" class="kj-panel-title">Acuan pajak TER bulanan</h2><p class="kj-panel-help">Bruto, tarif, dan tanggal efektif ditampilkan dari aturan yang sudah tersedia. Pengelolaan sumber dan persetujuan versi ada di halaman Aturan PPh21.</p></div>
            @if ($canAccessTaxRules ?? false)<a class="btn btn-sm btn-outline-info" href="index.php?link=HRD-Payroll-Tax-Rules">Kelola aturan PPh21</a>@endif
        </div>
        <div class="kj-table-wrap"><table id="taxBracketTable" class="table table-hover mb-0 w-100"><thead class="thead-light"><tr><th>PTKP</th><th>Bruto minimum</th><th>Bruto maksimum</th><th>Tarif</th><th>Berlaku</th><th>Status</th></tr></thead><tbody>@forelse (($tax_brackets ?? []) as $bracket)<tr><td>{{ $bracket->ptkp_status }}</td><td>Rp {{ number_format((float) $bracket->gross_min, 0, ',', '.') }}</td><td>{{ $bracket->gross_max === null ? 'Tanpa batas' : 'Rp '.number_format((float) $bracket->gross_max, 0, ',', '.') }}</td><td>{{ rtrim(rtrim(number_format((float) $bracket->rate_percent, 4, ',', '.'), '0'), ',') }}%</td><td>{{ $bracket->effective_from }} s/d {{ $bracket->effective_until ?: 'selanjutnya' }}</td><td><span class="kj-status {{ (int) $bracket->active === 1 ? 'kj-status-active' : 'kj-status-archived' }}">{{ (int) $bracket->active === 1 ? 'Aktif' : 'Diarsipkan' }}</span></td></tr>@empty<tr><td colspan="6" class="kj-empty">Belum ada acuan pajak.</td></tr>@endforelse</tbody></table></div>
    </section>
    </section>
    </div>
</div>
@endsection

@section('modal')
@if ($canManageComponents ?? false)
<div class="modal fade" id="salaryComponentModal" tabindex="-1" role="dialog" aria-labelledby="salaryComponentModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document"><form class="modal-content" id="salaryComponentForm" novalidate>
        <div class="modal-header"><div><h2 class="modal-title h5" id="salaryComponentModalTitle">Tambah komponen gaji</h2><small class="text-muted">Tentukan apakah potongan karyawan akan diganti melalui gross-up.</small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body"><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="id">
            <div class="form-row"><div class="form-group col-md-4"><label for="salaryComponentCode">Kode *</label><input id="salaryComponentCode" class="form-control" name="code" required pattern="[a-z][a-z0-9_]{2,59}"><div class="invalid-feedback" data-field-error>Gunakan huruf kecil, angka, dan garis bawah.</div></div><div class="form-group col-md-8"><label for="salaryComponentName">Nama komponen *</label><input id="salaryComponentName" class="form-control" name="name" required maxlength="120"><div class="invalid-feedback" data-field-error>Isi nama komponen.</div></div></div>
            <div class="form-row"><div class="form-group col-md-6"><label for="salaryComponentCategory">Kategori *</label><select id="salaryComponentCategory" class="custom-select" name="category" required><option value="other">Tunjangan lainnya</option><option value="base_salary">Gaji pokok</option><option value="position_allowance">Tunjangan jabatan</option><option value="transport_allowance">Tunjangan transport</option><option value="bpjs">BPJS</option><option value="jamsostek">Jamsostek</option></select></div><div class="form-group col-md-6"><label for="salaryComponentType">Jenis</label><select id="salaryComponentType" class="custom-select" name="type"><option value="earning">Tambahan penghasilan</option><option value="deduction">Potongan</option></select></div></div>
            <div class="form-row">
                <div class="form-group col-md-6"><label for="salaryComponentFormulaType">Rumus komponen *</label><select id="salaryComponentFormulaType" class="custom-select" name="formula_type" required><option value="">Pilih rumus komponen...</option>@foreach(($formula_definitions ?? []) as $formulaType => $formulaDefinition) @if(!empty($formulaDefinition['dynamic_assignable']))<option value="{{ $formulaType }}">{{ $formulaDefinition['description'] ?? $formulaType }}</option>@endif @endforeach</select><small class="form-text text-muted">Rumus menentukan apakah tarif bulanan, per jam, per hari, atau persentase dipakai.</small><div class="invalid-feedback" data-field-error>Pilih rumus komponen.</div></div>
                <div class="form-group col-md-6"><label for="salaryComponentEffectiveFrom">Tanggal efektif *</label><input id="salaryComponentEffectiveFrom" class="form-control" type="date" name="effective_from" required><small class="form-text text-muted">Tarif baru berlaku untuk seluruh periode payroll terkait setelah disetujui.</small><div class="invalid-feedback" data-field-error>Pilih tanggal efektif.</div></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6 d-none" id="salaryComponentQuantitySourceGroup"><label for="salaryComponentQuantitySource">Sumber kuantitas tervalidasi *</label><select id="salaryComponentQuantitySource" class="custom-select" name="quantity_source_code"><option value="">Pilih sumber kuantitas...</option>@foreach(($quantity_source_labels ?? []) as $sourceCode => $sourceLabel)<option value="{{ $sourceCode }}">{{ $sourceLabel }}</option>@endforeach</select><small class="form-text text-muted">Pilihan dibatasi ke sumber HRIS yang tersedia untuk rumus ini.</small><div class="invalid-feedback" data-field-error>Pilih sumber kuantitas yang tersedia.</div></div>
                <div class="form-group col-md-6 d-none" id="salaryComponentBaseComponentGroup"><label for="salaryComponentBaseComponent">Komponen dasar *</label><select id="salaryComponentBaseComponent" class="custom-select" name="base_component_code"><option value="">Pilih komponen dasar...</option>@foreach(($components ?? []) as $baseComponent) @if((int) ($baseComponent->active ?? 0) === 1 && empty($baseComponent->deleted_at))<option value="{{ $baseComponent->code }}" data-component-code="{{ $baseComponent->code }}">{{ $baseComponent->name }} ({{ $baseComponent->code }})</option>@endif @endforeach</select><small class="form-text text-muted">Persentase dihitung atas nilai komponen dasar pada periode ini.</small><div class="invalid-feedback" data-field-error>Pilih komponen dasar yang tersedia.</div></div>
            </div>
            <div class="form-row"><div class="form-group col-md-6"><label for="salaryComponentDefaultAmount">Nominal default</label><input id="salaryComponentDefaultAmount" class="form-control" type="number" min="0" step="0.01" name="default_amount" value="0"><small class="form-text text-muted">Dipakai sebagai saran awal untuk komponen nominal per karyawan.</small></div><div class="form-group col-md-6 d-flex align-items-center pt-3"><div class="custom-control custom-checkbox"><input id="salaryComponentTaxable" class="custom-control-input" type="checkbox" name="taxable" value="1"><label class="custom-control-label" for="salaryComponentTaxable">Masuk dasar pajak</label></div></div></div>
            <div class="form-group mb-0"><input type="hidden" name="include_in_gross_up" value="0"><div class="custom-control custom-checkbox"><input id="salaryComponentGrossUp" class="custom-control-input" type="checkbox" name="include_in_gross_up" value="1"><label class="custom-control-label" for="salaryComponentGrossUp">Masukkan potongan ini ke gross-up</label></div><small class="form-text text-muted">Nilai potongan karyawan ditambahkan kembali sebagai satu baris penghasilan gross-up. Kontribusi perusahaan tidak menambah gross-up.</small></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit">Simpan komponen</button></div>
    </form></div>
</div>

<div class="modal fade" id="salaryLevelModal" tabindex="-1" role="dialog" aria-labelledby="salaryLevelModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document"><form class="modal-content" id="salaryLevelForm" novalidate>
        <div class="modal-header"><div><h2 class="modal-title h5" id="salaryLevelModalTitle">Tambah level gaji</h2><small class="text-muted">Satu kode level tidak boleh memiliki periode yang bertumpang tindih.</small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body"><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="id">
            <div class="form-group"><label for="salaryLevelComponent">Komponen level *</label><select id="salaryLevelComponent" class="custom-select" name="component_id" required><option value="">Pilih komponen...</option>@foreach ($components as $component) @if ($component->assignment_mode === 'level' && (int) ($component->is_system_default ?? 0) !== 1)<option value="{{ $component->id }}">{{ $component->name }}</option>@endif @endforeach</select><div class="invalid-feedback" data-field-error>Pilih komponen level kustom yang dapat diedit.</div></div>
            <div class="form-row"><div class="form-group col-md-4"><label for="salaryLevelCode">Kode level *</label><input id="salaryLevelCode" class="form-control" name="level_code" required pattern="[a-z0-9][a-z0-9_-]{0,59}"><div class="invalid-feedback" data-field-error>Isi kode level.</div></div><div class="form-group col-md-8"><label for="salaryLevelName">Nama level *</label><input id="salaryLevelName" class="form-control" name="level_name" required maxlength="120"><div class="invalid-feedback" data-field-error>Isi nama level.</div></div></div>
            <div class="form-row"><div class="form-group col-md-4"><label for="salaryLevelAmount">Nominal *</label><input id="salaryLevelAmount" class="form-control" type="number" min="0" step="0.01" name="amount" required><div class="invalid-feedback" data-field-error>Isi nominal nol atau lebih.</div></div><div class="form-group col-md-4"><label for="salaryLevelFrom">Berlaku mulai *</label><input id="salaryLevelFrom" class="form-control" type="date" name="effective_from" required><div class="invalid-feedback" data-field-error>Isi tanggal mulai.</div></div><div class="form-group col-md-4"><label for="salaryLevelUntil">Berlaku sampai</label><input id="salaryLevelUntil" class="form-control" type="date" name="effective_until"><div class="invalid-feedback" data-field-error>Periksa rentang tanggal.</div></div></div>
            <div class="form-group"><label for="salaryLevelSort">Urutan tampilan</label><input id="salaryLevelSort" class="form-control" type="number" min="0" max="32767" name="sort_order" value="0"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-info" type="submit">Simpan level</button></div>
    </form></div>
</div>
@endif
@if ($canManageTax ?? false)
<div class="modal fade" id="taxBracketModal" tabindex="-1" role="dialog" aria-labelledby="taxBracketModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <form class="modal-content" id="taxBracketForm" novalidate>
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5" id="taxBracketModalTitle">Tambah acuan pajak</h2>
                    <small class="text-muted">Range bruto dan periode tidak boleh bertumpang tindih.</small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="taxBracketMessage" class="alert d-none" role="alert"></div>
                <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                <input type="hidden" name="id">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="taxModalPtkp">PTKP *</label>
                        <select id="taxModalPtkp" name="ptkp_status" class="form-control" required>
                            <option value="TK/0">TK/0</option>
                            <option value="TK/1">TK/1</option>
                            <option value="TK/2">TK/2</option>
                            <option value="TK/3">TK/3</option>
                            <option value="K/0">K/0</option>
                            <option value="K/1">K/1</option>
                            <option value="K/2">K/2</option>
                            <option value="K/3">K/3</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="taxModalGrossMin">Bruto minimum *</label>
                        <input id="taxModalGrossMin" name="gross_min" type="number" min="0" step="0.01" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="taxModalGrossMax">Bruto maksimum</label>
                        <input id="taxModalGrossMax" name="gross_max" type="number" min="0" step="0.01" class="form-control">
                        <small class="form-text text-muted">Kosongkan untuk batas terakhir.</small>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="taxModalRate">Tarif (%) *</label>
                        <input id="taxModalRate" name="rate_percent" type="number" min="0" max="100" step="0.0001" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="taxModalEffectiveFrom">Berlaku mulai *</label>
                        <input id="taxModalEffectiveFrom" name="effective_from" type="date" class="form-control" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="taxModalEffectiveUntil">Berlaku sampai</label>
                        <input id="taxModalEffectiveUntil" name="effective_until" type="date" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info">Simpan acuan</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@section('js')
<script>
    window.KJPPT_SALARY_CATALOG = @json($client_catalog);
</script>
<script src="assets/mine/kjppt-payroll-components.js?v={{ is_file('assets/mine/kjppt-payroll-components.js') ? filemtime('assets/mine/kjppt-payroll-components.js') : '1' }}"></script>
@endsection
