@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('css')
<style>
    .hrd-admin-page .employee-table-wrap { position: relative; }
    .hrd-admin-page .employee-table-wrap table { min-width: 900px; }
    .hrd-admin-page .employee-table-hint { display: none; }
    @media (max-width: 767.98px) {
        .hrd-admin-page .employee-table-hint { color: var(--kj-color-text-muted, #66737f); display: block; font-size: .75rem; padding: .55rem 1rem; }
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
<div class="card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Daftar Karyawan</strong><span class="badge badge-info">{{ count($employees ?? []) }} data</span></div>
    <div class="employee-table-hint"><i class="fas fa-arrows-alt-h mr-1" aria-hidden="true"></i>Geser tabel ke samping untuk melihat kolom lainnya.</div>
    <div class="table-responsive employee-table-wrap"><table class="table table-hover mb-0">
        <thead class="thead-light"><tr><th>No. Pekerja / Login</th><th>No. Karyawan</th><th>Nama</th><th>Organisasi</th><th>Hubungan Kerja</th><th>Status</th><th>Jadwal</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse (($employees ?? []) as $employee)
            <tr>
                <td class="font-weight-bold">{{ $employee->nomorPekerja ?? '-' }}</td>
                <td>{{ $employee->employee_number ?? '-' }}</td>
                <td>{{ $employee->nama ?? '-' }}<div class="small text-muted">{{ $employee->email ?? '-' }}</div></td>
                <td>{{ $employee->position_name ?? 'Belum ada jabatan' }}<div class="small text-muted">{{ $employee->department_name ?? 'Belum ada departemen' }}{{ !empty($employee->grade_name) ? ' · '.$employee->grade_name : '' }}</div></td>
                <td class="text-capitalize">{{ ['permanent'=>'Tetap','contract'=>'Kontrak','intern'=>'Magang'][$employee->employment_type ?? 'permanent'] ?? ($employee->employment_type ?? '-') }}</td>
                <td><span class="badge {{ ($employee->employment_status ?? '') === 'active' ? 'badge-success' : 'badge-secondary' }} text-capitalize">{{ str_replace('_', ' ', $employee->employment_status ?? '-') }}</span></td>
                <td>{{ $employee->schedule_name ?? 'Jadwal belum ditetapkan' }}</td>
                <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" target="_blank" href="HRD-Karyawan-IDCard?key={{ (int) $employee->id }}" title="Cetak ID card"><i class="fas fa-id-card"></i></a>@if ($canManageEmployees ?? false)<button type="button" class="btn btn-sm btn-outline-info edit-employee ml-1" data-id="{{ (int) $employee->id }}"><i class="fas fa-edit mr-1"></i>Edit</button>@endif @if (($canLoginAsEmployee ?? false) && (($employee->employment_status ?? '') === 'active'))<form method="post" action="HRD-Karyawan-Login-As" class="d-inline ml-1" onsubmit="return confirm('Masuk sebagai karyawan untuk uji coba? OTP akan dilewati dan akun Admin disimpan sementara.');"><input type="hidden" name="employee_id" value="{{ (int) $employee->id }}"><input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}"><button type="submit" class="btn btn-sm btn-outline-warning" title="Login sebagai karyawan untuk uji coba"><i class="fas fa-user-secret mr-1"></i>Login as</button></form>@endif</td>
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
    <div class="modal-header"><div><h5 class="modal-title" id="employeeModalTitle">Tambah Karyawan</h5><small class="text-muted">Kolom bertanda * wajib diisi. Data gaji hanya terlihat oleh pengelola berizin.</small></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span>&times;</span></button></div>
    <div class="modal-body">
        <div id="employeeFormMessage" class="alert d-none" role="alert"></div>
        <input type="hidden" name="_hrd_csrf" value="{{ (new CsrfGuard())->token() }}"><input type="hidden" name="employee_id"><input type="hidden" name="profile_photo_data">
        <section id="accountSource" class="mb-3"><label class="font-weight-bold d-block">Sumber akun</label><div class="custom-control custom-radio custom-control-inline"><input class="custom-control-input" type="radio" id="modeNew" name="mode" value="new" checked><label class="custom-control-label" for="modeNew">Buat akun non-anggota</label></div><div class="custom-control custom-radio custom-control-inline"><input class="custom-control-input" type="radio" id="modeExisting" name="mode" value="existing"><label class="custom-control-label" for="modeExisting">Tautkan akun lama</label></div></section>
        <div id="existingAccountFields" class="form-group d-none"><label for="employeeAccount">Akun lama *</label><select id="employeeAccount" name="idAnggota" class="form-control"><option value="">Pilih akun...</option></select><div class="invalid-feedback" data-error-for="idAnggota"></div></div>

        <h6 class="text-info border-bottom pb-2 mt-3">Identitas dan akun</h6>
        <div id="identityFields" class="row">
            <div class="form-group col-md-4"><label for="employeeName">Nama *</label><input id="employeeName" name="name" class="form-control identity-input" required><div class="invalid-feedback" data-error-for="name"></div></div>
            <div class="form-group col-md-4 new-only"><label for="workerNumber">Nomor pekerja/login *</label><input id="workerNumber" name="worker_number" class="form-control identity-input" required><div class="invalid-feedback" data-error-for="worker_number"></div></div>
            <div class="form-group col-md-4"><label for="employeeEmail">Email *</label><input type="email" id="employeeEmail" name="email" class="form-control identity-input" required><div class="invalid-feedback" data-error-for="email"></div></div>
            <div class="form-group col-md-4"><label for="employeePhone">No. HP</label><input id="employeePhone" name="phone" class="form-control identity-input" inputmode="tel"><div class="invalid-feedback" data-error-for="phone"></div></div>
            <div class="form-group col-md-4"><label for="nationalId">No. KTP</label><input id="nationalId" name="national_id" class="form-control identity-input"></div>
            <div class="form-group col-md-4"><label for="npwp">NPWP</label><input id="npwp" name="npwp" class="form-control identity-input"></div>
            <div class="form-group col-md-4 new-only"><label for="temporaryPassword">Password sementara *</label><input type="password" id="temporaryPassword" name="password" class="form-control identity-input" minlength="8" required autocomplete="new-password"><div class="invalid-feedback" data-error-for="password"></div></div>
            <div class="form-group col-md-4 new-only"><label for="passwordConfirmation">Konfirmasi password *</label><input type="password" id="passwordConfirmation" name="password_confirmation" class="form-control identity-input" minlength="8" required autocomplete="new-password"><div class="invalid-feedback" data-error-for="password_confirmation"></div></div>
            <div class="form-group col-md-4"><label for="profilePhoto">Foto karyawan</label><input type="file" id="profilePhoto" class="form-control-file identity-input" accept="image/jpeg,image/png,image/webp"><small class="text-muted">JPG/PNG/WebP, maksimal 3 MB.</small><div class="invalid-feedback d-block" data-error-for="photo"></div></div>
        </div>

        <h6 class="text-info border-bottom pb-2 mt-3">Data ketenagakerjaan</h6>
        <div class="row">
            <div class="form-group col-md-3"><label for="employeeNumber">NIK / No. karyawan *</label><input id="employeeNumber" name="employee_number" class="form-control" required><div class="invalid-feedback" data-error-for="employee_number"></div></div>
            <div class="form-group col-md-3"><label for="employmentType">Hubungan kerja *</label><select id="employmentType" name="employment_type" class="form-control" required><option value="permanent">Tetap (PKWTT)</option><option value="contract">Kontrak (PKWT)</option><option value="intern">Magang</option></select></div>
            <div class="form-group col-md-3"><label for="employmentStatus">Status *</label><select id="employmentStatus" name="employment_status" class="form-control" required><option value="active">Aktif</option><option value="leave">Cuti</option><option value="business_trip">Dinas</option><option value="retired">Pensiun</option><option value="inactive">Nonaktif</option></select></div>
            <div class="form-group col-md-3"><label for="joinDate">Tanggal masuk *</label><input type="date" id="joinDate" name="join_date" value="{{ date('Y-m-d') }}" class="form-control" required><div class="invalid-feedback" data-error-for="join_date"></div></div>
            <div class="form-group col-md-3"><label for="endDate">Tanggal selesai</label><input type="date" id="endDate" name="end_date" class="form-control"><div class="invalid-feedback" data-error-for="end_date"></div></div>
            <div class="form-group col-md-3"><label for="emergencyName">Kontak darurat</label><input id="emergencyName" name="emergency_name" class="form-control" placeholder="Nama"></div>
            <div class="form-group col-md-3"><label for="emergencyPhone">No. kontak darurat</label><input id="emergencyPhone" name="emergency_phone" class="form-control" inputmode="tel"></div>
            <div class="form-group col-md-3"><label for="taxStatus">Status pajak</label><input id="taxStatus" name="tax_status" class="form-control" placeholder="TK/0, K/1"></div>
        </div>

        <h6 class="text-info border-bottom pb-2 mt-3">Organisasi dan jadwal</h6>
        <div class="row">
            @foreach ([['department_id','Departemen','departments'],['position_id','Jabatan','positions'],['grade_id','Grade','grades'],['location_id','Lokasi kerja','locations'],['schedule_id','Jadwal kerja','schedules']] as $lookup)
            <div class="form-group col-md"><label>{{ $lookup[1] }}</label><select name="{{ $lookup[0] }}" class="form-control"><option value="">Belum ditetapkan</option>@foreach (($lookups[$lookup[2]] ?? []) as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
            @endforeach
        </div>

        <h6 class="text-info border-bottom pb-2 mt-3">BPJS, rekening, dan komponen dasar</h6>
        <div class="row">
            <div class="form-group col-md-3"><label>BPJS Kesehatan</label><input name="bpjs_health_number" class="form-control"></div><div class="form-group col-md-3"><label>BPJS Ketenagakerjaan</label><input name="bpjs_employment_number" class="form-control"></div><div class="form-group col-md-3"><label>Nama bank</label><input name="bank_name" class="form-control"></div><div class="form-group col-md-3"><label>No. rekening</label><input name="bank_account_number" class="form-control"></div><div class="form-group col-md-3"><label>Nama pemilik rekening</label><input name="bank_account_holder" class="form-control"></div><div class="form-group col-md-3"><label>Gaji pokok</label><input type="number" min="0" step="1" name="base_salary" value="0" class="form-control"></div><div class="form-group col-md-3"><label>Tunjangan tetap</label><input type="number" min="0" step="1" name="fixed_allowance" value="0" class="form-control"></div><div class="form-group col-md-3"><label>Tunjangan lainnya</label><input type="number" min="0" step="1" name="other_allowance" value="0" class="form-control"></div>
        </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" id="employeeSubmit" class="btn btn-info"><i class="fas fa-save mr-1"></i>Simpan Karyawan</button></div>
</form></div></div>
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

    @media (max-width: 575.98px) {
        .employee-modal-content {
            max-height: calc(100vh - 1rem);
        }
    }
</style>
<script>
(function () {
    const form=document.getElementById('employeeForm'), modal=$('#employeeModal'), source=document.getElementById('accountSource'), existingFields=document.getElementById('existingAccountFields'), identityFields=document.getElementById('identityFields'), account=document.getElementById('employeeAccount'), message=document.getElementById('employeeFormMessage'), submit=document.getElementById('employeeSubmit');
    let editing=false;
    const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    function clearErrors(){form.classList.remove('was-validated');form.querySelectorAll('.is-invalid').forEach(e=>e.classList.remove('is-invalid'));form.querySelectorAll('[data-error-for]').forEach(e=>e.textContent='');message.className='alert d-none';message.textContent='';}
    function modeChanged(){const existing=!editing&&form.elements.mode.value==='existing';existingFields.classList.toggle('d-none',!existing);identityFields.classList.toggle('d-none',existing);identityFields.querySelectorAll('.identity-input').forEach(e=>e.disabled=existing);account.disabled=!existing;account.required=existing;}
    function setValue(name,value){const field=form.elements[name];if(field)field.value=value??'';}
    function showErrors(errors){Object.keys(errors||{}).forEach(name=>{const field=form.elements[name],feedback=form.querySelector('[data-error-for="'+name+'"]');if(field)field.classList.add('is-invalid');if(feedback)feedback.textContent=(errors[name]||[]).join(' ');});}
    async function loadAccounts(){try{const response=await fetch('HRD-Karyawan-Options-Api',{headers:{Accept:'application/json'}}),payload=await response.json();account.innerHTML='<option value="">Pilih akun...</option>'+(payload.data||[]).map(item=>'<option value="'+Number(item.idAnggota)+'">'+escapeHtml([item.nama,item.nomorPekerja,item.noAnggota||'bukan anggota'].filter(Boolean).join(' — '))+'</option>').join('');}catch(error){account.innerHTML='<option value="">Akun belum dapat dimuat</option>';}}
    function resetNew(){editing=false;form.reset();setValue('_hrd_csrf',@json((new CsrfGuard())->token()));setValue('join_date',@json(date('Y-m-d')));setValue('base_salary',0);setValue('fixed_allowance',0);setValue('other_allowance',0);source.classList.remove('d-none');form.querySelectorAll('.new-only').forEach(e=>e.classList.remove('d-none'));form.querySelectorAll('.new-only input').forEach(e=>{e.disabled=false;e.required=true;});document.getElementById('employeeModalTitle').textContent='Tambah Karyawan';clearErrors();modeChanged();}
    document.getElementById('addEmployeeButton').addEventListener('click',()=>{resetNew();loadAccounts();modal.modal('show');});
    form.querySelectorAll('[name="mode"]').forEach(e=>e.addEventListener('change',modeChanged));
    document.getElementById('profilePhoto').addEventListener('change',function(){const file=this.files[0];if(!file){setValue('profile_photo_data','');return;}if(file.size>3145728){this.value='';message.className='alert alert-danger';message.textContent='Ukuran foto maksimal 3 MB.';return;}const reader=new FileReader();reader.onload=()=>setValue('profile_photo_data',reader.result);reader.readAsDataURL(file);});
    document.querySelectorAll('.edit-employee').forEach(button=>button.addEventListener('click',async()=>{editing=true;form.reset();clearErrors();source.classList.add('d-none');existingFields.classList.add('d-none');identityFields.classList.remove('d-none');identityFields.querySelectorAll('.identity-input').forEach(e=>e.disabled=false);form.querySelectorAll('.new-only').forEach(e=>e.classList.add('d-none'));document.querySelectorAll('.new-only input').forEach(e=>{e.disabled=true;e.required=false;});document.getElementById('employeeModalTitle').textContent='Edit Data Karyawan';message.className='alert alert-info';message.textContent='Memuat data karyawan...';modal.modal('show');try{const response=await fetch('HRD-Karyawan-Detail-Api?key='+encodeURIComponent(button.dataset.id),{headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Detail tidak dapat dimuat.');const d=payload.data;setValue('employee_id',d.id);setValue('name',d.nama);setValue('email',d.email);setValue('phone',d.noTelepon);setValue('national_id',d.noKTP);setValue('npwp',d.npwp);['employee_number','employment_type','employment_status','join_date','end_date','emergency_name','emergency_phone','tax_status','bpjs_health_number','bpjs_employment_number','bank_name','bank_account_number','bank_account_holder','base_salary','fixed_allowance','other_allowance','department_id','position_id','grade_id','location_id','schedule_id'].forEach(name=>setValue(name,d[name]));message.className='alert d-none';}catch(error){message.className='alert alert-danger';message.textContent=error.message;}}));
    form.addEventListener('submit',async event=>{event.preventDefault();clearErrors();if(!form.checkValidity()){form.classList.add('was-validated');return;}submit.disabled=true;submit.textContent='Menyimpan...';try{const route=editing?'HRD-Karyawan-Update':'HRD-Karyawan-CRUD',response=await fetch(route,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status){message.className='alert alert-danger';message.textContent=payload.message||'Data belum dapat disimpan.';showErrors(payload.errors);return;}message.className='alert alert-success';message.textContent=payload.message;window.setTimeout(()=>window.location.reload(),600);}catch(error){message.className='alert alert-danger';message.textContent='Koneksi bermasalah. Silakan coba lagi.';}finally{submit.disabled=false;submit.innerHTML='<i class="fas fa-save mr-1"></i>Simpan Karyawan';}});
})();
</script>
@endif
@endsection
