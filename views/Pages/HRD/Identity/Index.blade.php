@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('css')
<style>
    .hrd-admin-page .employee-table-wrap { position: relative; }
    .hrd-admin-page .employee-table-wrap table { min-width: 0; }
    .hrd-admin-page .employee-identity { min-width: 12rem; }
    .hrd-admin-page .employee-worker-number { color: var(--kj-color-text-muted, #66737f); display: block; font-size: .75rem; font-variant-numeric: tabular-nums; }
    .hrd-admin-page .employee-name { display: block; overflow-wrap: anywhere; }
    .hrd-admin-page .employee-identity-meta { display: block; font-size: .7rem; overflow-wrap: anywhere; }
    .hrd-admin-page .employee-actions { min-width: 5.75rem; }
    .hrd-admin-page .employee-actions-toggle { min-height: 2.25rem; }
    .hrd-admin-page .employee-action-menu { max-height: min(65vh, 24rem); min-width: 12rem; overflow-y: auto; }
    .hrd-admin-page .employee-action-menu .dropdown-item { align-items: center; display: flex; min-height: 2.5rem; white-space: normal; }
    @media (max-width: 575.98px) {
        .hrd-admin-page .employee-identity { min-width: 8.5rem; }
        .hrd-admin-page .employee-actions { min-width: 5rem; }
        .hrd-admin-page .employee-actions-toggle { min-height: 2.5rem; }
    }
</style>
@endsection

@section('isi')
<div class="kj-page hrd-admin-page">
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div><span class="text-uppercase text-info small font-weight-bold">Master HRD</span><h2 class="mb-1">Data Karyawan</h2><p class="text-muted mb-0">Identitas bersama, data kerja, organisasi, BPJS, dan rekening dalam satu profil.</p></div>
    @if ($canManageEmployees ?? false)<button data-tour-action="create" class="btn btn-info mt-3 mt-md-0" id="addEmployeeButton" type="button"><i class="fas fa-user-plus mr-1"></i> Tambah Karyawan</button>@endif
</div>
@if (!empty($error))<div class="alert alert-danger">{{ $error }}</div>@endif
@if ($canManageEmployees ?? false)<div id="employeeActionMessage" class="alert d-none" role="status" aria-live="polite" tabindex="-1"></div>@endif
<div class="card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Daftar Karyawan</strong><span class="badge badge-info">{{ count($employees ?? []) }} data</span></div>
    @if ($canManageEmployees ?? false)<div class="card-body border-bottom py-2"><div class="form-inline"><div class="custom-control custom-checkbox mr-3"><input class="custom-control-input" type="checkbox" id="selectAllEmployees"><label class="custom-control-label" for="selectAllEmployees">Pilih semua</label></div><select id="bulkEmployeeStatus" class="form-control form-control-sm mr-2"><option value="active">Aktifkan</option><option value="inactive">Nonaktifkan</option></select><button id="bulkEmployeeButton" type="button" class="btn btn-sm btn-info">Terapkan status</button></div></div>@endif
    <div class="table-responsive employee-table-wrap"><table class="table table-sm table-hover mb-0 w-100 js-hrd-datatable" id="employeeTable">
        <thead class="thead-light"><tr><th class="all" data-priority="5"><span class="sr-only">Pilih</span></th><th class="all" data-priority="1">Identitas karyawan</th><th data-priority="7">Organisasi</th><th data-priority="8">Hubungan kerja</th><th data-priority="9">PTKP</th><th data-priority="2">Status</th><th data-priority="10">Jadwal</th><th class="all" data-action-column>Aksi</th></tr></thead>
        <tbody>
        @forelse (($employees ?? []) as $employee)
            <tr>
                <td class="text-center"><input class="employee-select" type="checkbox" data-id="{{ (int) $employee->id }}" aria-label="Pilih {{ $employee->nama ?? 'karyawan' }}"></td>
                <td class="employee-identity"><span class="employee-worker-number">No. Pekerja: {{ $employee->nomorPekerja ?? '-' }}</span><strong class="employee-name">{{ $employee->nama ?? '-' }}</strong><span class="employee-identity-meta text-muted">No. Karyawan: {{ $employee->employee_number ?? '-' }}@if (!empty($employee->email))<span aria-hidden="true"> · </span>{{ $employee->email }}@endif</span></td>
                <td>{{ $employee->position_name ?? 'Belum ada jabatan' }}<div class="small text-muted">{{ $employee->department_name ?? 'Belum ada departemen' }}{{ !empty($employee->grade_name) ? ' · '.$employee->grade_name : '' }}</div></td>
                <td class="text-capitalize">{{ ['permanent'=>'Tetap','contract'=>'Kontrak','intern'=>'Magang'][$employee->employment_type ?? 'permanent'] ?? ($employee->employment_type ?? '-') }}</td>
                <td><span class="badge badge-light">{{ $employee->ptkp_status ?? '0' }}</span></td>
                <td><span class="badge {{ ($employee->employment_status ?? '') === 'active' ? 'badge-success' : 'badge-secondary' }} text-capitalize">{{ str_replace('_', ' ', $employee->employment_status ?? '-') }}</span>@if (($employee->login_status ?? 'active') === 'pending')<div class="mt-1"><span class="badge badge-warning">Menunggu aktivasi</span></div>@endif</td>
                <td>{{ $employee->schedule_name ?? 'Jadwal belum ditetapkan' }}</td>
                <td class="employee-actions">
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle employee-actions-toggle" id="employeeActionsToggle-{{ (int) $employee->id }}" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-controls="employeeActionsMenu-{{ (int) $employee->id }}" aria-label="Aksi untuk {{ $employee->nama ?? 'karyawan' }}">Aksi</button>
                        <div class="dropdown-menu dropdown-menu-right employee-action-menu" id="employeeActionsMenu-{{ (int) $employee->id }}" aria-labelledby="employeeActionsToggle-{{ (int) $employee->id }}">
                            <a class="dropdown-item" target="_blank" rel="noopener" href="HRD-Karyawan-IDCard?key={{ (int) $employee->id }}"><i class="fas fa-id-card fa-fw mr-2" aria-hidden="true"></i>Cetak ID card</a>
                    @if ($canManageEmployees ?? false)
                        @if (!in_array(($employee->employment_status ?? ''), ['resigned', 'retired'], true))
                            <div class="dropdown-divider"></div>
                            <button type="button" class="dropdown-item edit-employee" data-id="{{ (int) $employee->id }}"><i class="fas fa-edit fa-fw mr-2" aria-hidden="true"></i>Edit profil</button>
                            <button type="button" class="dropdown-item salary-employee" data-id="{{ (int) $employee->id }}" data-name="{{ htmlspecialchars((string) ($employee->nama ?? ''), ENT_QUOTES, 'UTF-8') }}"><i class="fas fa-wallet fa-fw mr-2" aria-hidden="true"></i>Kelola gaji</button>
                            <button type="button" class="dropdown-item separate-employee" data-id="{{ (int) $employee->id }}" data-name="{{ htmlspecialchars((string) ($employee->nama ?? ''), ENT_QUOTES, 'UTF-8') }}" data-join-date="{{ $employee->join_date ?? '' }}"><i class="fas fa-user-minus fa-fw mr-2" aria-hidden="true"></i>Akhiri hubungan kerja</button>
                        @endif
                        @if (($employee->login_status ?? 'active') === 'pending')<button type="button" class="dropdown-item activate-pending-account" data-id="{{ (int) $employee->id }}" data-name="{{ htmlspecialchars((string) ($employee->nama ?? ''), ENT_QUOTES, 'UTF-8') }}"><i class="fas fa-user-check fa-fw mr-2" aria-hidden="true"></i>Lengkapi akun</button>@endif
                        <button type="button" class="dropdown-item archive-employee text-danger" data-id="{{ (int) $employee->id }}" data-name="{{ htmlspecialchars((string) ($employee->nama ?? ''), ENT_QUOTES, 'UTF-8') }}" aria-label="Arsipkan profil HRIS"><i class="fas fa-archive fa-fw mr-2" aria-hidden="true"></i>Arsipkan profil</button>
                    @endif
                    @if (($canLoginAsEmployee ?? false) && (($employee->employment_status ?? '') === 'active'))<div class="dropdown-divider"></div><form method="post" action="HRD-Karyawan-Login-As" class="d-inline" onsubmit="return confirm('Masuk sebagai karyawan untuk uji coba? OTP akan dilewati dan akun Admin disimpan sementara.');"><input type="hidden" name="employee_id" value="{{ (int) $employee->id }}"><input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}"><button type="submit" class="dropdown-item text-warning" title="Login sebagai karyawan untuk uji coba"><i class="fas fa-user-secret fa-fw mr-2" aria-hidden="true"></i>Login sebagai karyawan</button></form>@endif
                        </div>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center py-5 text-muted"><i class="fas fa-users fa-2x mb-3 d-block"></i>Belum ada karyawan.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
</div>
@endsection

@section('modal')
@if ($canManageEmployees ?? false)
<div class="modal fade" id="employeeModal" tabindex="-1" role="dialog" aria-labelledby="employeeModalTitle" aria-hidden="true">
<div class="modal-dialog modal-xl modal-dialog-scrollable" role="document"><form class="modal-content employee-modal-content" id="employeeForm" novalidate>
    <div class="modal-header"><div><h5 class="modal-title" id="employeeModalTitle">Tambah Karyawan</h5><small class="text-muted">Kolom bertanda * wajib diisi. Pengaturan gaji tersedia setelah karyawan tersimpan.</small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span>&times;</span></button></div>
    <div class="modal-body">
        <div id="employeeFormMessage" class="alert d-none" role="alert"></div>
        <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}"><input type="hidden" name="employee_id"><input type="hidden" name="profile_photo_data">
        <section id="accountSource" class="mb-3"><label class="font-weight-bold d-block">Sumber akun</label><div class="custom-control custom-radio custom-control-inline"><input class="custom-control-input" type="radio" id="modeNew" name="mode" value="new" checked><label class="custom-control-label" for="modeNew">Buat akun non-anggota</label></div><div class="custom-control custom-radio custom-control-inline"><input class="custom-control-input" type="radio" id="modeExisting" name="mode" value="existing"><label class="custom-control-label" for="modeExisting">Tautkan akun lama</label></div></section>
        <div id="existingAccountFields" class="form-group d-none employee-account-picker">
            <label for="employeeAccountSearch">Akun lama *</label>
            <input id="employeeAccountSearch" type="search" class="form-control" role="combobox" aria-autocomplete="list" aria-haspopup="listbox" aria-expanded="false" aria-controls="employeeAccountOptions" aria-describedby="employeeAccountHelp employeeAccountFeedback" placeholder="Cari nama, No. Pekerja, atau email" autocomplete="off" disabled>
            <input type="hidden" id="employeeAccount" name="idAnggota" value="">
            <div id="employeeAccountOptions" class="employee-account-options list-group d-none" role="listbox" aria-label="Hasil pencarian akun"></div>
            <div id="employeeAccountLookupStatus" class="small text-muted mt-1" role="status" aria-live="polite">Ketik untuk mencari akun lama.</div>
            <small id="employeeAccountHelp" class="form-text text-muted">Pilih akun dari hasil pencarian. Akun yang sama tidak dapat ditautkan ke lebih dari satu profil karyawan.</small>
            <div id="employeeAccountFeedback" class="invalid-feedback" data-error-for="idAnggota" aria-live="polite"></div>
        </div>

        <h6 class="text-info border-bottom pb-2 mt-3">Identitas dan akun</h6>
        <div id="identityFields" class="row">
            <div class="form-group col-md-4"><label for="employeeName">Nama *</label><input id="employeeName" name="name" class="form-control identity-input" required><div class="invalid-feedback" data-error-for="name"></div></div>
            <div class="form-group col-md-4"><label for="workerNumber">No. Pekerja *</label><input id="workerNumber" name="worker_number" class="form-control identity-input" required aria-describedby="workerNumberHelp"><small id="workerNumberHelp" class="form-text text-muted">Nomor akun pada data anggota, terpisah dari No. Karyawan HRIS.</small><div class="invalid-feedback" data-error-for="worker_number"></div></div>
            <div class="form-group col-md-4"><label for="employeeEmail">Email *</label><input type="email" id="employeeEmail" name="email" class="form-control identity-input" required><div class="invalid-feedback" data-error-for="email"></div></div>
            <div class="form-group col-md-4"><label for="employeePhone">No. HP</label><input id="employeePhone" name="phone" class="form-control identity-input" inputmode="tel"><div class="invalid-feedback" data-error-for="phone"></div></div>
            <div class="form-group col-md-4"><label for="birthPlace">Tempat lahir</label><input id="birthPlace" name="birth_place" class="form-control identity-input" maxlength="120"><div class="invalid-feedback" data-error-for="birth_place"></div></div>
            <div class="form-group col-md-4"><label for="birthDate">Tanggal lahir</label><input id="birthDate" type="date" name="birth_date" class="form-control identity-input"><div class="invalid-feedback" data-error-for="birth_date"></div></div>
            <div class="form-group col-md-4"><label for="nationalId">No. KTP</label><input id="nationalId" name="national_id" class="form-control identity-input"></div>
            <div class="form-group col-md-4"><label for="npwp">NPWP</label><input id="npwp" name="npwp" class="form-control identity-input"></div>
            <div class="form-group col-md-4 password-field"><label for="temporaryPassword">Password sementara *</label><input type="password" id="temporaryPassword" name="password" class="form-control identity-input" minlength="8" required autocomplete="new-password"><small class="form-text text-muted password-help">Wajib saat membuat akun baru.</small><div class="invalid-feedback" data-error-for="password"></div></div>
            <div class="form-group col-md-4 password-field"><label for="passwordConfirmation">Konfirmasi password *</label><input type="password" id="passwordConfirmation" name="password_confirmation" class="form-control identity-input" minlength="8" required autocomplete="new-password"><div class="invalid-feedback" data-error-for="password_confirmation"></div></div>
            <div class="form-group col-md-4"><label for="profilePhoto">Foto karyawan</label><input type="file" id="profilePhoto" class="form-control-file identity-input" accept="image/jpeg,image/png,image/webp"><small class="text-muted">JPG/PNG/WebP, maksimal 3 MB.</small><div class="invalid-feedback d-block" data-error-for="photo"></div></div>
        </div>

        <h6 class="text-info border-bottom pb-2 mt-3">Data ketenagakerjaan</h6>
        <div class="row">
            <div class="form-group col-md-3"><label for="employeeNumber">NIK / No. karyawan *</label><input id="employeeNumber" name="employee_number" class="form-control" required><div class="invalid-feedback" data-error-for="employee_number"></div></div>
            <div class="form-group col-md-3"><label for="employmentType">Hubungan kerja *</label><select id="employmentType" name="employment_type" class="form-control" required><option value="permanent">Tetap (PKWTT)</option><option value="contract">Kontrak (PKWT)</option><option value="intern">Magang</option></select></div>
            <div class="form-group col-md-3"><label for="employmentStatus">Status *</label><select id="employmentStatus" name="employment_status" class="form-control" required><option value="active">Aktif</option><option value="leave">Cuti</option><option value="business_trip">Dinas</option><option value="inactive">Nonaktif</option></select><small class="form-text text-muted">Gunakan tombol Akhiri untuk resign atau pensiun agar akses HRIS dicabut.</small></div>
            <div class="form-group col-md-3"><label for="joinDate">Tanggal masuk *</label><input type="date" id="joinDate" name="join_date" value="{{ date('Y-m-d') }}" class="form-control" required><div class="invalid-feedback" data-error-for="join_date"></div></div>
            <div class="form-group col-md-3"><label for="endDate">Tanggal selesai</label><input type="date" id="endDate" name="end_date" class="form-control"><div class="invalid-feedback" data-error-for="end_date"></div></div>
            <div class="form-group col-md-3"><label for="emergencyName">Kontak darurat</label><input id="emergencyName" name="emergency_name" class="form-control" placeholder="Nama"></div>
            <div class="form-group col-md-3"><label for="emergencyPhone">No. kontak darurat</label><input id="emergencyPhone" name="emergency_phone" class="form-control" inputmode="tel"></div>
            <div class="form-group col-md-3"><label for="ptkpStatus">Status PTKP</label><select id="ptkpStatus" name="ptkp_status" class="form-control"><option value="0">0 — Pajak tidak diterapkan</option>@foreach (['TK/0','TK/1','TK/2','TK/3','K/0','K/1','K/2','K/3'] as $status)<option value="{{ $status }}">{{ $status }}</option>@endforeach</select><div class="invalid-feedback" data-error-for="ptkp_status"></div></div>
        </div>

        <h6 class="text-info border-bottom pb-2 mt-3">Organisasi dan jadwal</h6>
        <div class="row">
            @foreach ([['department_id','Departemen','departments'],['position_id','Jabatan','positions'],['grade_id','Grade','grades'],['location_id','Lokasi kerja','locations'],['schedule_id','Jadwal kerja','schedules']] as $lookup)
            <div class="form-group col-md"><label>{{ $lookup[1] }}</label><select name="{{ $lookup[0] }}" class="form-control"><option value="">Belum ditetapkan</option>@foreach (($lookups[$lookup[2]] ?? []) as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
            @endforeach
        </div>

        <h6 class="text-info border-bottom pb-2 mt-3">BPJS dan rekening</h6>
        <div class="row">
            <div class="form-group col-md-3"><label>BPJS Kesehatan</label><input name="bpjs_health_number" class="form-control"></div><div class="form-group col-md-3"><label>BPJS Ketenagakerjaan</label><input name="bpjs_employment_number" class="form-control"></div><div class="form-group col-md-3"><label>Nama bank</label><input name="bank_name" class="form-control"></div><div class="form-group col-md-3"><label>No. rekening</label><input name="bank_account_number" class="form-control"></div><div class="form-group col-md-3"><label>Nama pemilik rekening</label><input name="bank_account_holder" class="form-control"></div>
        </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" id="employeeSubmit" class="btn btn-info"><i class="fas fa-save mr-1"></i>Simpan Karyawan</button></div>
</form></div></div>
<div class="modal fade" id="employeeSeparationModal" tabindex="-1" role="dialog" aria-labelledby="employeeSeparationTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="employeeSeparationForm" novalidate>
            <div class="modal-header"><div><h5 class="modal-title" id="employeeSeparationTitle">Akhiri hubungan kerja</h5><small id="employeeSeparationName" class="text-muted"></small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span>&times;</span></button></div>
            <div class="modal-body">
                <div id="employeeSeparationMessage" class="alert d-none" role="alert"></div>
                <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}"><input type="hidden" name="employee_id">
                <div class="form-group"><label for="employeeSeparationStatus">Status akhir *</label><select id="employeeSeparationStatus" name="status" class="form-control" required><option value="">Pilih status...</option><option value="resigned">Resign</option><option value="retired">Pensiun</option></select></div>
                <div class="form-group mb-0"><label for="employeeSeparationEndDate">Tanggal akhir kerja *</label><input id="employeeSeparationEndDate" type="date" name="end_date" class="form-control" max="{{ date('Y-m-d') }}" required><small class="form-text text-muted">Akses HRIS dicabut setelah disimpan. Akun Koperasi dan histori tetap ada.</small></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning" id="employeeSeparationSubmit">Simpan status keluar</button></div>
        </form>
    </div>
</div>
<div class="modal fade" id="pendingAccountActivationModal" tabindex="-1" role="dialog" aria-labelledby="pendingAccountActivationTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="pendingAccountActivationForm" novalidate>
            <div class="modal-header"><div><h5 class="modal-title" id="pendingAccountActivationTitle">Lengkapi dan aktifkan akun</h5><small id="pendingAccountActivationName" class="text-muted"></small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span>&times;</span></button></div>
            <div class="modal-body">
                <div id="pendingAccountActivationMessage" class="alert d-none" role="alert" aria-live="polite"></div>
                <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}"><input type="hidden" name="employee_id">
                <div class="form-group"><label for="pendingAccountEmail">Email kerja *</label><input id="pendingAccountEmail" name="email" type="email" class="form-control" maxlength="190" autocomplete="email" required><div class="invalid-feedback">Masukkan email yang valid dan belum dipakai akun lain.</div></div>
                <div class="form-group mb-0"><label for="pendingAccountPhone">Nomor kontak *</label><input id="pendingAccountPhone" name="phone" type="tel" class="form-control" inputmode="tel" minlength="7" maxlength="30" autocomplete="tel" required><div class="invalid-feedback">Masukkan nomor kontak yang valid.</div></div>
                <p class="small text-muted mt-3 mb-0">Akun baru aktif setelah kontak disimpan. Password acak tetap tidak diketahui Admin; karyawan membuat password sendiri melalui menu Lupa Password.</p>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="pendingAccountActivationSubmit"><i class="fas fa-user-check mr-1"></i>Aktifkan akun</button></div>
        </form>
    </div>
</div>
<div class="modal fade" id="employeeSalaryModal" tabindex="-1" role="dialog" aria-labelledby="employeeSalaryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title" id="employeeSalaryModalTitle">Pengaturan Gaji</h5><small id="employeeSalaryEmployeeName" class="text-muted"></small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span>&times;</span></button></div>
            <div class="modal-body">
                <div id="employeeSalaryMessage" class="alert d-none" role="alert"></div>
                <form id="employeeSalaryForm" novalidate>
                    <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}"><input type="hidden" name="employee_id"><input type="hidden" name="id">
                    <div class="form-row">
                        <div class="form-group col-md-4"><label for="salaryComponentSelect">Komponen *</label><select id="salaryComponentSelect" name="component_id" class="form-control" required><option value="">Pilih komponen...</option></select><div class="invalid-feedback" data-salary-error="component_id"></div></div>
                        <div class="form-group col-md-4 d-none" id="salaryLevelGroup"><label for="salaryLevelSelect">Level *</label><select id="salaryLevelSelect" name="level_id" class="form-control"><option value="">Pilih level...</option></select><div class="invalid-feedback" data-salary-error="level_id"></div></div>
                        <div class="form-group col-md-4" id="salaryAmountGroup"><label for="salaryAmount">Nominal *</label><input id="salaryAmount" name="amount" type="number" min="0" step="0.01" class="form-control"><div class="invalid-feedback" data-salary-error="amount"></div></div>
                        <div class="form-group col-md-4"><label for="salaryTreatment">Perlakuan</label><select id="salaryTreatment" name="treatment" class="form-control"><option value="employee_earning">Pendapatan</option><option value="employee_deduction">Potongan</option><option value="employer_contribution">Kontribusi pemberi kerja</option></select></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4"><label for="salaryEffectiveFrom">Berlaku mulai *</label><input id="salaryEffectiveFrom" name="effective_from" type="date" value="{{ date('Y-m-d') }}" class="form-control" required><div class="invalid-feedback" data-salary-error="effective_from"></div></div>
                        <div class="form-group col-md-4"><label for="salaryEffectiveUntil">Berlaku sampai</label><input id="salaryEffectiveUntil" name="effective_until" type="date" class="form-control"><div class="invalid-feedback" data-salary-error="effective_until"></div></div>
                        <div class="form-group col-md-4 d-flex align-items-end"><button id="employeeSalarySubmit" type="submit" class="btn btn-success btn-block"><i class="fas fa-plus mr-1"></i>Tambah assignment</button></div>
                    </div>
                </form>
                <div class="table-responsive mt-4"><table class="table table-sm table-hover w-100" id="employeeSalaryTable"><thead class="thead-light"><tr><th>Komponen</th><th>Nominal</th><th>Perlakuan</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead><tbody><tr><td colspan="6" class="text-center text-muted">Memuat assignment...</td></tr></tbody></table></div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@section('js')
@if ($canManageEmployees ?? false)
<style>
    .employee-modal-content {
        max-height: calc(100vh - 2rem);
        overflow: hidden;
    }

    .employee-modal-content .modal-body {
        overflow-y: auto;
    }

    .employee-account-picker { min-width: 0; }
    .employee-account-options {
        border: 1px solid #d9e2e1;
        border-radius: .35rem;
        margin-top: .35rem;
        max-height: 16rem;
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    .employee-account-option {
        min-height: 2.75rem;
        text-align: left;
        white-space: normal;
    }
    .employee-account-option:focus-visible,
    .employee-account-option[aria-selected="true"] {
        background: #e7f4f6;
        color: #135058;
        outline: 2px solid #135058;
        outline-offset: -2px;
    }

    @media (max-width: 575.98px) {
        .employee-modal-content {
            max-height: calc(100vh - 1rem);
        }
    }
</style>
<script>
(function () {
    const form=document.getElementById('employeeForm'), modal=$('#employeeModal'), source=document.getElementById('accountSource'), existingFields=document.getElementById('existingAccountFields'), identityFields=document.getElementById('identityFields'), account=document.getElementById('employeeAccount'), accountSearch=document.getElementById('employeeAccountSearch'), accountOptions=document.getElementById('employeeAccountOptions'), accountLookupStatus=document.getElementById('employeeAccountLookupStatus'), accountFeedback=document.getElementById('employeeAccountFeedback'), message=document.getElementById('employeeFormMessage'), submit=document.getElementById('employeeSubmit'), actionMessage=document.getElementById('employeeActionMessage');
    let editing=false;
    let accountItems=[], accountActiveIndex=-1, accountSearchTimer=null, accountSearchSequence=0;
    const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    function clearErrors(){form.classList.remove('was-validated');form.querySelectorAll('.is-invalid').forEach(e=>e.classList.remove('is-invalid'));form.querySelectorAll('[data-error-for]').forEach(e=>e.textContent='');message.className='alert d-none';message.textContent='';}
    function showAccountOptions(show){accountOptions.classList.toggle('d-none',!show);accountSearch.setAttribute('aria-expanded',show?'true':'false');if(!show){accountActiveIndex=-1;accountSearch.removeAttribute('aria-activedescendant');}}
    function accountLabel(item){return [item.nama,item.nomorPekerja,item.noAnggota||'bukan anggota'].filter(Boolean).join(' — ');}
    function renderAccountOptions(items){
        accountItems=items;accountActiveIndex=-1;accountOptions.replaceChildren();
        items.forEach((item,index)=>{
            const option=document.createElement('button');option.type='button';option.className='list-group-item list-group-item-action employee-account-option';option.id='employeeAccountOption-'+index;option.setAttribute('role','option');option.setAttribute('aria-selected','false');option.tabIndex=-1;option.dataset.index=String(index);
            const name=document.createElement('span');name.className='d-block font-weight-bold';name.textContent=item.nama||'Tanpa nama';
            const details=document.createElement('small');details.className='d-block text-muted';details.textContent=[item.nomorPekerja,item.noAnggota||'bukan anggota',item.email].filter(Boolean).join(' · ');
            option.append(name,details);accountOptions.append(option);
        });
        showAccountOptions(items.length>0&&document.activeElement===accountSearch);
    }
    async function loadAccounts(query=''){
        const sequence=++accountSearchSequence;
        accountLookupStatus.textContent='Memuat akun...';
        try{
            const response=await fetch('HRD-Karyawan-Options-Api?q='+encodeURIComponent(query),{headers:{Accept:'application/json'}}),payload=await response.json();
            if(sequence!==accountSearchSequence)return;
            if(!response.ok||!payload.status)throw new Error(payload.message||'Akun belum dapat dimuat.');
            const items=Array.isArray(payload.data)?payload.data:[];renderAccountOptions(items);
            accountLookupStatus.textContent=items.length?items.length+' akun ditemukan. Gunakan panah dan Enter untuk memilih.':'Akun tidak ditemukan. Coba nama, No. Pekerja, atau email lain.';
        }catch(error){
            if(sequence!==accountSearchSequence)return;
            accountItems=[];accountOptions.replaceChildren();showAccountOptions(false);accountLookupStatus.textContent='Akun belum dapat dimuat. Periksa akses lalu coba lagi.';
        }
    }
    function selectAccount(item){account.value=String(item.idAnggota);accountSearch.value=accountLabel(item);accountSearch.classList.remove('is-invalid');accountSearch.setCustomValidity('');accountFeedback.textContent='';showAccountOptions(false);accountLookupStatus.textContent='Akun dipilih. Ubah pencarian untuk memilih akun lain.';}
    function setActiveAccountOption(index){
        if(!accountItems.length)return;
        accountActiveIndex=(index+accountItems.length)%accountItems.length;
        accountOptions.querySelectorAll('[role="option"]').forEach((option,optionIndex)=>option.setAttribute('aria-selected',optionIndex===accountActiveIndex?'true':'false'));
        const active=accountOptions.querySelector('#employeeAccountOption-'+accountActiveIndex);
        accountSearch.setAttribute('aria-activedescendant',active.id);active.scrollIntoView({block:'nearest'});
    }
    function modeChanged(){
        const existing=!editing&&form.elements.mode.value==='existing';
        existingFields.classList.toggle('d-none',!existing);identityFields.classList.toggle('d-none',existing);identityFields.querySelectorAll('.identity-input').forEach(e=>e.disabled=existing);
        accountSearch.disabled=!existing;accountSearch.required=existing;
        if(existing&&!accountSearch.value)loadAccounts('');
        if(!existing)showAccountOptions(false);
    }
    function setValue(name,value){const field=form.elements[name];if(field)field.value=value??'';}
    function showErrors(errors){Object.keys(errors||{}).forEach(name=>{const field=name==='idAnggota'?accountSearch:form.elements[name],feedback=form.querySelector('[data-error-for="'+name+'"]');if(field)field.classList.add('is-invalid');if(feedback)feedback.textContent=(errors[name]||[]).join(' ');});}
    function resetNew(){editing=false;form.reset();account.value='';accountSearch.value='';accountSearch.classList.remove('is-invalid');accountFeedback.textContent='';accountLookupStatus.textContent='Ketik untuk mencari akun lama.';showAccountOptions(false);setValue('_hrd_csrf',@json((new CsrfGuard())->token()));setValue('join_date',@json(date('Y-m-d')));setValue('ptkp_status','0');source.classList.remove('d-none');form.querySelectorAll('.new-only').forEach(e=>e.classList.remove('d-none'));form.querySelectorAll('.new-only input').forEach(e=>{e.disabled=false;e.required=true;});form.querySelector('#temporaryPassword').required=true;form.querySelector('#passwordConfirmation').required=true;form.querySelectorAll('.password-field label').forEach((e,i)=>e.textContent=i===0?'Password sementara *':'Konfirmasi password *');form.querySelector('.password-help').textContent='Wajib saat membuat akun baru.';document.getElementById('employeeModalTitle').textContent='Tambah Karyawan';clearErrors();modeChanged();}
    document.getElementById('addEmployeeButton').addEventListener('click',()=>{resetNew();modal.modal('show');});
    form.querySelectorAll('[name="mode"]').forEach(e=>e.addEventListener('change',modeChanged));
    accountSearch.addEventListener('focus',()=>{if(!accountSearch.disabled&&account.value===''){showAccountOptions(accountItems.length>0);if(!accountItems.length)loadAccounts(accountSearch.value);}});
    accountSearch.addEventListener('input',()=>{account.value='';accountSearch.setCustomValidity('');accountSearch.classList.remove('is-invalid');accountFeedback.textContent='';showAccountOptions(false);clearTimeout(accountSearchTimer);const query=accountSearch.value.trim();if(query.length>0&&query.length<2){accountItems=[];accountOptions.replaceChildren();accountLookupStatus.textContent='Ketik minimal 2 karakter untuk mencari akun.';return;}accountSearchTimer=setTimeout(()=>loadAccounts(query),250);});
    accountSearch.addEventListener('keydown',event=>{
        if(event.key==='ArrowDown'){event.preventDefault();if(accountOptions.classList.contains('d-none'))showAccountOptions(accountItems.length>0);setActiveAccountOption(accountActiveIndex+1);}
        else if(event.key==='ArrowUp'){event.preventDefault();setActiveAccountOption(accountActiveIndex<0?accountItems.length-1:accountActiveIndex-1);}
        else if(event.key==='Enter'&&!accountOptions.classList.contains('d-none')){event.preventDefault();if(accountActiveIndex>=0)selectAccount(accountItems[accountActiveIndex]);}
        else if(event.key==='Escape'){showAccountOptions(false);}
    });
    accountOptions.addEventListener('mousedown',event=>{if(event.target.closest('[role="option"]'))event.preventDefault();});
    accountOptions.addEventListener('click',event=>{const option=event.target.closest('[role="option"]');if(option){const item=accountItems[Number(option.dataset.index)];if(item)selectAccount(item);}});
    document.getElementById('profilePhoto').addEventListener('change',function(){const file=this.files[0];if(!file){setValue('profile_photo_data','');return;}if(file.size>3145728){this.value='';message.className='alert alert-danger';message.textContent='Ukuran foto maksimal 3 MB.';return;}const reader=new FileReader();reader.onload=()=>setValue('profile_photo_data',reader.result);reader.readAsDataURL(file);});
    document.querySelectorAll('.edit-employee').forEach(button=>button.addEventListener('click',async()=>{editing=true;form.reset();clearErrors();source.classList.add('d-none');existingFields.classList.add('d-none');identityFields.classList.remove('d-none');identityFields.querySelectorAll('.identity-input').forEach(e=>e.disabled=false);form.querySelectorAll('.new-only').forEach(e=>e.classList.add('d-none'));document.querySelectorAll('.new-only input').forEach(e=>{e.disabled=true;e.required=false;});form.querySelector('#temporaryPassword').required=false;form.querySelector('#passwordConfirmation').required=false;form.querySelectorAll('.password-field label').forEach((e,i)=>e.textContent=i===0?'Password baru (opsional)':'Konfirmasi password');form.querySelector('.password-help').textContent='Jika diisi, karyawan akan menerima notifikasi email.';document.getElementById('employeeModalTitle').textContent='Edit Data Karyawan';message.className='alert alert-info';message.textContent='Memuat data karyawan...';modal.modal('show');try{const response=await fetch('HRD-Karyawan-Detail-Api?key='+encodeURIComponent(button.dataset.id),{headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Detail tidak dapat dimuat.');const d=payload.data;setValue('employee_id',d.id);setValue('name',d.nama);setValue('worker_number',d.nomorPekerja);setValue('email',d.email);setValue('phone',d.noTelepon);setValue('national_id',d.noKTP);setValue('npwp',d.npwp);setValue('birth_place',d.birth_place);setValue('birth_date',d.birth_date);['employee_number','employment_type','employment_status','join_date','end_date','emergency_name','emergency_phone','ptkp_status','bpjs_health_number','bpjs_employment_number','bank_name','bank_account_number','bank_account_holder','department_id','position_id','grade_id','location_id','schedule_id'].forEach(name=>setValue(name,d[name]));message.className='alert d-none';}catch(error){message.className='alert alert-danger';message.textContent=error.message;}}));
    const salaryModal=$('#employeeSalaryModal'),salaryForm=document.getElementById('employeeSalaryForm'),salaryMessage=document.getElementById('employeeSalaryMessage'),salaryComponent=document.getElementById('salaryComponentSelect'),salaryLevel=document.getElementById('salaryLevelSelect'),salaryLevelGroup=document.getElementById('salaryLevelGroup'),salaryAmount=document.getElementById('salaryAmount'),salaryAmountGroup=document.getElementById('salaryAmountGroup'),salaryTreatment=document.getElementById('salaryTreatment'),salaryTable=document.getElementById('employeeSalaryTable'),salarySubmit=document.getElementById('employeeSalarySubmit');let salarySummary=null;
    function salaryErrorClear(){salaryForm.classList.remove('was-validated');salaryForm.querySelectorAll('.is-invalid').forEach(e=>e.classList.remove('is-invalid'));salaryForm.querySelectorAll('[data-salary-error]').forEach(e=>e.textContent='');salaryMessage.className='alert d-none';salaryMessage.textContent='';}
    function salaryComponents(){return (salarySummary&&salarySummary.components||[]).filter(e=>Number(e.active)===1&&!e.deleted_at);}
    function salaryComponentById(id){return salaryComponents().find(e=>Number(e.id)===Number(id));}
    function salaryLevels(id){return (salarySummary&&salarySummary.levels||[]).filter(e=>Number(e.component_id)===Number(id)&&Number(e.active)===1&&!e.deleted_at);}
    function updateSalaryFields(){const item=salaryComponentById(salaryComponent.value),levels=salaryLevels(salaryComponent.value),levelMode=item&&item.assignment_mode==='level';salaryLevelGroup.classList.toggle('d-none',!levelMode);salaryAmountGroup.classList.toggle('d-none',levelMode);salaryLevel.required=!!levelMode;salaryAmount.required=!levelMode;salaryLevel.innerHTML='<option value="">Pilih level...</option>'+levels.map(e=>'<option value="'+Number(e.id)+'">'+escapeHtml(e.level_name)+' — Rp '+Number(e.amount||0).toLocaleString('id-ID')+'</option>').join('');if(levelMode){salaryTreatment.value='employee_earning';}else if(item&&(item.type==='deduction'||item.category==='bpjs'||item.category==='jamsostek')){salaryTreatment.value='employee_deduction';}else{salaryTreatment.value='employee_earning';}salaryTreatment.disabled=!!levelMode;}
    function renderSalaryAssignments(){const rows=(salarySummary&&salarySummary.assignments)||[];salaryTable.querySelector('tbody').innerHTML=rows.length?rows.map(a=>'<tr><td><strong>'+escapeHtml(a.component_name||a.component_code)+'</strong><small class="d-block text-muted">'+escapeHtml(a.level_name||a.component_code||'')+'</small></td><td>Rp '+Number(a.amount||0).toLocaleString('id-ID')+'</td><td>'+escapeHtml(a.treatment==='employee_deduction'?'Potongan':a.treatment==='employer_contribution'?'Kontribusi pemberi kerja':'Pendapatan')+'</td><td>'+escapeHtml(a.effective_from||'-')+' s/d '+escapeHtml(a.effective_until||'selanjutnya')+'</td><td><span class="badge '+(a.status==='active'?'badge-success':'badge-secondary')+'">'+escapeHtml(a.status||'-')+'</span></td><td class="text-nowrap">'+(a.status==='active'?'<button type="button" class="btn btn-sm btn-outline-info edit-salary-assignment" data-id="'+Number(a.id)+'">Edit</button> <button type="button" class="btn btn-sm btn-outline-danger archive-salary-assignment" data-id="'+Number(a.id)+'">Arsipkan</button>':'-')+'</td></tr>').join(''):'';if(window.jQuery&&$.fn.DataTable){if($.fn.DataTable.isDataTable('#employeeSalaryTable'))$('#employeeSalaryTable').DataTable().destroy();KjHrisUi.initDataTable(salaryTable,{responsive:true,pageLength:10,order:[[3,'desc']],language:{search:'Cari:',lengthMenu:'Tampilkan _MENU_',info:'Menampilkan _START_–_END_ dari _TOTAL_ data',emptyTable:'Belum ada assignment gaji.',zeroRecords:'Data tidak ditemukan',paginate:{previous:'‹',next:'›'}}});}}
    async function loadSalary(employeeId,employeeName){salaryErrorClear();salaryForm.reset();salaryForm.elements.employee_id.value=employeeId;salaryForm.elements.effective_from.value=new Date().toISOString().slice(0,10);document.getElementById('employeeSalaryEmployeeName').textContent=employeeName||'Karyawan terpilih';salaryMessage.className='alert alert-info';salaryMessage.textContent='Memuat assignment gaji...';salaryModal.modal('show');try{const response=await fetch('HRD-Karyawan-Salary-Api?employee_id='+encodeURIComponent(employeeId),{headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Assignment gaji belum dapat dimuat.');salarySummary=payload.data||{};salaryComponent.innerHTML='<option value="">Pilih komponen...</option>'+salaryComponents().map(e=>'<option value="'+Number(e.id)+'">'+escapeHtml(e.name)+'</option>').join('');updateSalaryFields();renderSalaryAssignments();salaryMessage.className='alert d-none';}catch(error){salaryMessage.className='alert alert-danger';salaryMessage.textContent=error.message;}}
    const employeeTable=document.getElementById('employeeTable');
    if(employeeTable)employeeTable.addEventListener('click',event=>{const action=event.target.closest('.salary-employee,.edit-employee');if(!action||!employeeTable.contains(action))return;if(action.classList.contains('salary-employee')){loadSalary(action.dataset.id,action.dataset.name);return;}const original=employeeTable.querySelector('tbody > tr:not(.child) .edit-employee[data-id="'+action.dataset.id+'"]');if(original&&original!==action)original.click();});
    function showEmployeeAction(type,text){if(!actionMessage)return;actionMessage.className='alert alert-'+type;actionMessage.textContent=text;actionMessage.focus?.();}
    const separationForm=document.getElementById('employeeSeparationForm'),separationModal=$('#employeeSeparationModal'),separationMessage=document.getElementById('employeeSeparationMessage'),separationSubmit=document.getElementById('employeeSeparationSubmit');
    if(employeeTable)employeeTable.addEventListener('click',event=>{const action=event.target.closest('.separate-employee,.archive-employee');if(!action||!employeeTable.contains(action))return;if(action.classList.contains('separate-employee')){separationForm.reset();separationForm.elements._hrd_csrf.value=@json((new CsrfGuard())->token());separationForm.elements.employee_id.value=action.dataset.id;separationForm.elements.end_date.min=action.dataset.joinDate||'';document.getElementById('employeeSeparationName').textContent=action.dataset.name||'Karyawan terpilih';separationMessage.className='alert d-none';separationModal.modal('show');return;}if(!confirm('Arsipkan profil HRIS '+(action.dataset.name||'karyawan')+'? Akses HRIS dicabut, sedangkan akun Koperasi, payroll, absensi, workflow, dokumen, dan audit tetap disimpan.'))return;const data=new FormData();data.set('_hrd_csrf',@json((new CsrfGuard())->token()));data.set('employee_id',action.dataset.id);action.disabled=true;fetch('HRD-Karyawan-Archive',{method:'POST',body:data,headers:{Accept:'application/json'}}).then(async response=>{const payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Profil belum dapat diarsipkan.');await KjHrisUi.refreshTable('#employeeTable');showEmployeeAction('success',payload.message||'Profil HRIS diarsipkan.');}).catch(error=>showEmployeeAction('danger',error.message)).finally(()=>{action.disabled=false;});});
    separationForm?.addEventListener('submit',async event=>{event.preventDefault();separationMessage.className='alert d-none';if(!separationForm.checkValidity()){separationForm.classList.add('was-validated');return;}separationSubmit.disabled=true;separationSubmit.textContent='Menyimpan...';try{const response=await fetch('HRD-Karyawan-Separate',{method:'POST',body:new FormData(separationForm),headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Status akhir kerja belum dapat disimpan.');separationModal.modal('hide');await KjHrisUi.refreshTable('#employeeTable');showEmployeeAction('success',payload.message||'Status akhir kerja tersimpan.');}catch(error){separationMessage.className='alert alert-danger';separationMessage.textContent=error.message;}finally{separationSubmit.disabled=false;separationSubmit.textContent='Simpan status keluar';}});
    salaryComponent.addEventListener('change',updateSalaryFields);
    salaryForm.addEventListener('submit',async event=>{event.preventDefault();salaryErrorClear();if(!salaryForm.checkValidity()){salaryForm.classList.add('was-validated');return;}salarySubmit.disabled=true;const data=new FormData();data.set('_hrd_csrf',salaryForm.elements._hrd_csrf.value);data.set('employee_id',salaryForm.elements.employee_id.value);data.set('operation','replace');data.set('idempotency_key','employee-salary-'+Date.now());const prefix='assignments[0]';data.set(prefix+'[id]',salaryForm.elements.id.value);data.set(prefix+'[component_id]',salaryComponent.value);data.set(prefix+'[level_id]',salaryLevel.value);data.set(prefix+'[amount]',salaryAmount.value);data.set(prefix+'[treatment]',salaryTreatment.value);data.set(prefix+'[effective_from]',salaryForm.elements.effective_from.value);data.set(prefix+'[effective_until]',salaryForm.elements.effective_until.value);try{const response=await fetch('HRD-Karyawan-Salary-CRUD',{method:'POST',body:data,headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw Object.assign(new Error(payload.message||'Assignment belum dapat disimpan.'),{errors:payload.errors||{}});salarySummary.assignments=payload.data.assignments||[];salaryForm.reset();salaryForm.elements.employee_id.value=salarySummary.employee.id;salaryForm.elements.effective_from.value=new Date().toISOString().slice(0,10);updateSalaryFields();renderSalaryAssignments();salaryMessage.className='alert alert-success';salaryMessage.textContent=payload.message||'Assignment gaji berhasil disimpan.';}catch(error){salaryMessage.className='alert alert-danger';salaryMessage.textContent=error.message;Object.keys(error.errors||{}).forEach(name=>{const field=salaryForm.elements[name];if(field)field.classList.add('is-invalid');});}finally{salarySubmit.disabled=false;}});
    salaryTable.addEventListener('click',async event=>{const edit=event.target.closest('.edit-salary-assignment'),archive=event.target.closest('.archive-salary-assignment');if(edit){const a=(salarySummary.assignments||[]).find(e=>Number(e.id)===Number(edit.dataset.id));if(!a)return;salaryForm.elements.id.value=a.id;salaryComponent.value=a.component_id;updateSalaryFields();salaryLevel.value=a.level_id||'';salaryAmount.value=a.amount||'';salaryTreatment.value=a.treatment||'employee_earning';salaryTreatment.disabled=salaryLevel.value!=='';salaryForm.elements.effective_from.value=a.effective_from||'';salaryForm.elements.effective_until.value=a.effective_until||'';salarySubmit.innerHTML='<i class="fas fa-save mr-1"></i>Simpan perubahan';salaryForm.scrollIntoView({behavior:'smooth',block:'nearest'});}if(archive){if(!confirm('Arsipkan assignment gaji mendatang ini?'))return;const data=new FormData();data.set('_hrd_csrf',salaryForm.elements._hrd_csrf.value);data.set('employee_id',salarySummary.employee.id);data.set('id',archive.dataset.id);try{const response=await fetch('HRD-Karyawan-Salary-Archive',{method:'POST',body:data,headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Assignment belum dapat diarsipkan.');salarySummary.assignments=(await (await fetch('HRD-Karyawan-Salary-Api?employee_id='+salarySummary.employee.id,{headers:{Accept:'application/json'}})).json()).data.assignments||[];renderSalaryAssignments();salaryMessage.className='alert alert-success';salaryMessage.textContent=payload.message;}catch(error){salaryMessage.className='alert alert-danger';salaryMessage.textContent=error.message;}}});
    form.addEventListener('submit',async event=>{event.preventDefault();clearErrors();if(!editing&&form.elements.mode.value==='existing'&&account.value===''){accountSearch.classList.add('is-invalid');accountFeedback.textContent='Pilih akun dari hasil pencarian.';accountLookupStatus.textContent='Belum ada akun terpilih.';accountSearch.focus();return;}if(!form.checkValidity()){form.classList.add('was-validated');return;}submit.disabled=true;submit.textContent='Menyimpan...';try{const route=editing?'HRD-Karyawan-Update':'HRD-Karyawan-CRUD',response=await fetch(route,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status){message.className='alert alert-danger';message.textContent=payload.message||'Data belum dapat disimpan.';showErrors(payload.errors);return;}await KjHrisUi.refreshTable('#employeeTable');modal.modal('hide');message.className='alert alert-success';message.textContent=payload.message;KjHrisUi.setMessage(message,'success',payload.message||'Data karyawan berhasil disimpan dan tabel diperbarui.');form.reset();}catch(error){message.className='alert alert-danger';message.textContent='Koneksi bermasalah. Silakan coba lagi.';}finally{submit.disabled=false;submit.innerHTML='<i class="fas fa-save mr-1"></i>Simpan Karyawan';}});
    const selectedEmployees=new Set();
    function syncEmployees(){document.querySelectorAll('.employee-select').forEach(e=>e.checked=selectedEmployees.has(e.dataset.id));const all=[...document.querySelectorAll('.employee-select')],checked=all.filter(e=>e.checked),master=document.getElementById('selectAllEmployees');if(master){master.checked=all.length>0&&checked.length===all.length;master.indeterminate=checked.length>0&&checked.length<all.length;}}
    document.addEventListener('change',e=>{if(e.target.classList.contains('employee-select')){e.target.checked?selectedEmployees.add(e.target.dataset.id):selectedEmployees.delete(e.target.dataset.id);syncEmployees();}if(e.target.id==='selectAllEmployees'){document.querySelectorAll('.employee-select').forEach(input=>{input.checked=e.target.checked;e.target.checked?selectedEmployees.add(input.dataset.id):selectedEmployees.delete(input.dataset.id);});syncEmployees();}});
    document.getElementById('bulkEmployeeButton')?.addEventListener('click',async()=>{const actionButton=document.getElementById('bulkEmployeeButton');if(!selectedEmployees.size){alert('Pilih minimal satu karyawan.');return;}if(!confirm('Terapkan status pada karyawan yang dipilih?'))return;const data=new FormData();data.set('_hrd_csrf',@json((new CsrfGuard())->token()));data.set('status',document.getElementById('bulkEmployeeStatus').value);selectedEmployees.forEach(id=>data.append('employee_ids[]',id));actionButton.disabled=true;try{const response=await fetch('HRD-Karyawan-Bulk-Status',{method:'POST',body:data,headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Status belum dapat diperbarui.');selectedEmployees.clear();await KjHrisUi.refreshTable('#employeeTable');syncEmployees();KjHrisUi.setMessage(message,'success','Status karyawan terpilih diperbarui.');actionButton.disabled=false;}catch(error){actionButton.disabled=false;alert(error.message);}});
    const pendingActivationModal=$('#pendingAccountActivationModal'),pendingActivationForm=document.getElementById('pendingAccountActivationForm'),pendingActivationMessage=document.getElementById('pendingAccountActivationMessage'),pendingActivationSubmit=document.getElementById('pendingAccountActivationSubmit');
    document.addEventListener('click',event=>{const button=event.target.closest('.activate-pending-account');if(!button)return;pendingActivationForm.reset();pendingActivationForm.elements.employee_id.value=button.dataset.id;document.getElementById('pendingAccountActivationName').textContent=button.dataset.name||'';pendingActivationMessage.className='alert d-none';pendingActivationModal.modal('show');});
    pendingActivationForm?.addEventListener('submit',async event=>{event.preventDefault();pendingActivationForm.classList.add('was-validated');if(!pendingActivationForm.checkValidity())return;pendingActivationSubmit.disabled=true;pendingActivationSubmit.textContent='Menyimpan...';try{const response=await fetch('HRD-Karyawan-Activate-Pending',{method:'POST',body:new FormData(pendingActivationForm),headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Akun belum dapat diaktifkan.');pendingActivationModal.modal('hide');await KjHrisUi.refreshTable('#employeeTable');KjHrisUi.setMessage(document.getElementById('employeeActionMessage'),'success',payload.message||'Kontak disimpan dan akun aktif.');}catch(error){pendingActivationMessage.className='alert alert-danger';pendingActivationMessage.textContent=error.message;pendingActivationMessage.focus();}finally{pendingActivationSubmit.disabled=false;pendingActivationSubmit.innerHTML='<i class="fas fa-user-check mr-1"></i>Aktifkan akun';}});
    if(window.jQuery&&$.fn.DataTable){const table=KjHrisUi.initDataTable('#employeeTable',{responsive:true,pageLength:25,order:[],language:{search:'Cari:',lengthMenu:'Tampilkan _MENU_',info:'Menampilkan _START_–_END_ dari _TOTAL_ data',zeroRecords:'Data tidak ditemukan',paginate:{previous:'‹',next:'›'}}});$('#employeeTable').on('draw.dt',syncEmployees);}
    syncEmployees();
})();
</script>
@endif
@endsection
