@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
    <div class="mb-4"><span class="text-uppercase text-info small font-weight-bold">Employee self service</span><h2 class="mb-1">Profil Saya</h2><p class="text-muted mb-0">Lihat identitas dan pekerjaan Anda, lalu perbarui data personal, identitas, atau rekening sendiri.</p></div>
    @if (!$employee)
        <div class="alert alert-warning" role="status">Profil karyawan aktif belum tersedia. Hubungi HRD untuk memeriksa akses Anda.</div>
    @else
        <div class="row">
            <div class="col-lg-4 mb-3">
                <section class="card shadow-sm border-0 h-100" aria-labelledby="profileSummaryTitle">
                    <div class="card-body">
                        <span class="text-uppercase text-muted small font-weight-bold">Ringkasan pekerjaan</span><h3 id="profileSummaryTitle" class="h5 mt-2">{{ $employee->nama }}</h3>
                        <div class="d-flex align-items-center mb-3">
                            <img id="profilePhotoPreview" src="{{ !empty($employee->foto) ? $employee->foto : 'assets/img/undraw_profile.svg' }}" alt="Foto {{ $employee->nama }}" class="rounded-circle border mr-3" width="76" height="76" style="object-fit:cover">
                            <div class="small">
                                <div class="text-uppercase text-muted font-weight-bold">ID Card karyawan HRIS</div>
                                <div>No. karyawan: <strong>{{ $employee->employee_number ?? '-' }}</strong></div>
                                <div>No. pekerja: <strong>{{ $employee->nomorPekerja ?? '-' }}</strong></div>
                            </div>
                        </div>
                        <dl class="row small mb-0">
                            <dt class="col-5">Status</dt><dd class="col-7 text-capitalize">{{ str_replace('_', ' ', $employee->employment_status ?? '-') }}</dd>
                            <dt class="col-5">Mulai kerja</dt><dd class="col-7">{{ $employee->join_date ?? '-' }}</dd>
                            <dt class="col-5">Departemen</dt><dd class="col-7">{{ $employee->department_name ?? '-' }}</dd>
                            <dt class="col-5">Jabatan</dt><dd class="col-7">{{ $employee->position_name ?? '-' }}</dd>
                            <dt class="col-5">Grade</dt><dd class="col-7">{{ $employee->grade_name ?? '-' }}</dd>
                        </dl>
                    </div>
                </section>
            </div>
            <div class="col-lg-8 mb-3">
                <section class="card shadow-sm border-0" aria-labelledby="profileFormTitle">
                    <div class="card-header bg-white"><h3 id="profileFormTitle" class="h5 mb-0">Data personal</h3></div>
                    <div class="card-body">
                        <div id="profileMessage" class="alert d-none" role="status" aria-live="polite"></div>
                        <form id="profileForm" novalidate>
                            <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="profile_photo_data">
                            <div class="form-row">
                                <div class="form-group col-md-6"><label for="profileName">Nama lengkap *</label><input class="form-control" id="profileName" name="name" value="{{ $employee->nama ?? '' }}" maxlength="160" required><div class="invalid-feedback" data-error="name">Nama lengkap wajib diisi.</div></div>
                                <div class="form-group col-md-6"><label for="profileEmail">Email *</label><input class="form-control" id="profileEmail" name="email" type="email" value="{{ $employee->email ?? '' }}" maxlength="190" required><div class="invalid-feedback" data-error="email">Masukkan alamat email yang valid.</div></div>
                                <div class="form-group col-md-6"><label for="profilePhone">Nomor HP</label><input class="form-control" id="profilePhone" name="phone" type="tel" inputmode="tel" value="{{ $employee->noTelepon ?? '' }}" aria-describedby="profilePhoneHelp"><small id="profilePhoneHelp" class="form-text text-muted">Gunakan angka dan awalan + bila diperlukan.</small><div class="invalid-feedback" data-error="phone"></div></div>
                                <div class="form-group col-md-6"><label for="profileBirthPlace">Tempat lahir</label><input class="form-control" id="profileBirthPlace" name="birth_place" value="{{ $employee->birth_place ?? '' }}" maxlength="120"><div class="invalid-feedback" data-error="birth_place"></div></div>
                                <div class="form-group col-md-6"><label for="profileBirthDate">Tanggal lahir</label><input class="form-control" id="profileBirthDate" name="birth_date" type="date" value="{{ $employee->birth_date ?? '' }}" max="{{ date('Y-m-d') }}"><div class="invalid-feedback" data-error="birth_date"></div></div>
                                <div class="form-group col-md-6"><label for="profilePhoto">Foto profil</label><input class="form-control-file" id="profilePhoto" type="file" accept="image/jpeg,image/png,image/webp"><small class="form-text text-muted">JPG, PNG, atau WebP; maksimal 3 MB. Pratinjau tampil pada ringkasan identitas.</small></div>
                                <div class="col-12"><hr class="mt-0"><h4 class="h6 mb-3">Alamat</h4></div>
                                <div class="form-group col-12"><label for="profileAddress">Alamat tempat tinggal</label><textarea class="form-control" id="profileAddress" name="address" rows="2" maxlength="4000">{{ $employee->alamat ?? '' }}</textarea><div class="invalid-feedback" data-error="address"></div></div>
                                <div class="form-group col-md-6"><label for="profileVillage">Kelurahan/desa</label><input class="form-control" id="profileVillage" name="village" value="{{ $employee->kelurahan ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="village"></div></div>
                                <div class="form-group col-md-6"><label for="profileDistrict">Kecamatan</label><input class="form-control" id="profileDistrict" name="district" value="{{ $employee->kecamatan ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="district"></div></div>
                                <div class="form-group col-md-6"><label for="profileCity">Kota/kabupaten</label><input class="form-control" id="profileCity" name="city" value="{{ $employee->kota ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="city"></div></div>
                                <div class="form-group col-md-6"><label for="profilePostalCode">Kode pos</label><input class="form-control" id="profilePostalCode" name="postal_code" inputmode="text" value="{{ $employee->kodePos ?? '' }}" maxlength="32"><div class="invalid-feedback" data-error="postal_code"></div></div>
                                <div class="col-12"><hr class="mt-0"><h4 class="h6 mb-3">Informasi pribadi lainnya</h4></div>
                                <div class="form-group col-md-6"><label for="profileMotherName">Nama ibu kandung</label><input class="form-control" id="profileMotherName" name="mother_name" value="{{ $employee->namaIbuKandung ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="mother_name"></div></div>
                                <div class="form-group col-md-6"><label for="profileHeirName">Nama ahli waris</label><input class="form-control" id="profileHeirName" name="heir_name" value="{{ $employee->namaAhliWaris ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="heir_name"></div></div>
                                <div class="form-group col-md-6"><label for="profileMaritalStatus">Status perkawinan</label><input class="form-control" id="profileMaritalStatus" name="marital_status" value="{{ $employee->statusPerkawinan ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="marital_status"></div></div>
                                <div class="form-group col-md-6"><label for="profileResidenceStatus">Status tempat tinggal</label><input class="form-control" id="profileResidenceStatus" name="residence_status" value="{{ $employee->statusTempatTinggal ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="residence_status"></div></div>
                                <div class="form-group col-md-6"><label for="profileGender">Jenis kelamin</label><input class="form-control" id="profileGender" name="gender" value="{{ $employee->jk ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="gender"></div></div>
                                <div class="form-group col-md-6"><label for="profileReligion">Agama</label><input class="form-control" id="profileReligion" name="religion" value="{{ $employee->agama ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="religion"></div></div>
                                <div class="form-group col-md-6"><label for="profileEducation">Pendidikan</label><input class="form-control" id="profileEducation" name="education" value="{{ $employee->pendidikan ?? '' }}" maxlength="255"><div class="invalid-feedback" data-error="education"></div></div>
                                <div class="form-group col-md-6"><label for="emergencyName">Nama kontak darurat</label><input class="form-control" id="emergencyName" name="emergency_name" value="{{ $employee->emergency_name ?? '' }}" maxlength="160"><div class="invalid-feedback" data-error="emergency_name"></div></div>
                                <div class="form-group col-md-6"><label for="emergencyPhone">Nomor kontak darurat</label><input class="form-control" id="emergencyPhone" name="emergency_phone" type="tel" inputmode="tel" value="{{ $employee->emergency_phone ?? '' }}"><div class="invalid-feedback" data-error="emergency_phone"></div></div>
                                <div class="col-12"><hr class="mt-0"><h4 class="h6 mb-3">Identitas dan rekening</h4></div>
                                <div class="form-group col-md-6"><label for="profileNationalId">No. KTP</label><input class="form-control" id="profileNationalId" name="national_id" value="{{ $employee->noKTP ?? '' }}" maxlength="32" autocomplete="off"><div class="invalid-feedback" data-error="national_id"></div></div>
                                <div class="form-group col-md-6"><label for="profileNpwp">NPWP</label><input class="form-control" id="profileNpwp" name="npwp" value="{{ $employee->npwp ?? '' }}" maxlength="32" autocomplete="off"><div class="invalid-feedback" data-error="npwp"></div></div>
                                <div class="form-group col-md-4"><label for="profileBankName">Nama bank</label><input class="form-control" id="profileBankName" name="bank_name" value="{{ $employee->bank_name ?? '' }}" maxlength="255" autocomplete="organization-title"><div class="invalid-feedback" data-error="bank_name"></div></div>
                                <div class="form-group col-md-4"><label for="profileBankAccountNumber">Nomor rekening</label><input class="form-control" id="profileBankAccountNumber" name="bank_account_number" value="{{ $employee->bank_account_number ?? '' }}" maxlength="255" inputmode="numeric" autocomplete="off"><div class="invalid-feedback" data-error="bank_account_number"></div></div>
                                <div class="form-group col-md-4"><label for="profileBankAccountHolder">Nama pemilik rekening</label><input class="form-control" id="profileBankAccountHolder" name="bank_account_holder" value="{{ $employee->bank_account_holder ?? '' }}" maxlength="255" autocomplete="name"><div class="invalid-feedback" data-error="bank_account_holder"></div></div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between border-top pt-3"><small class="text-muted mb-2 mb-md-0">No. karyawan, No. pekerja, status, organisasi, dan data payroll hanya dapat diubah HR. No. KTP, NPWP, dan rekening diperbarui langsung pada profil Anda.</small><button type="submit" id="profileSave" class="btn btn-info"><i class="fas fa-save mr-1"></i>Simpan profil</button></div>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    @endif
</div>
@endsection

@section('js')
<script>
(function(){
    const form=document.getElementById('profileForm');if(!form)return;
    const message=document.getElementById('profileMessage'),save=document.getElementById('profileSave'),photo=document.getElementById('profilePhoto'),photoPreview=document.getElementById('profilePhotoPreview');
    photo.addEventListener('change',function(){const file=this.files[0];if(!file)return;if(file.size>3145728){this.value='';message.className='alert alert-danger';message.textContent='Ukuran foto maksimal 3 MB.';return;}const reader=new FileReader();reader.onload=()=>{form.elements.profile_photo_data.value=reader.result;photoPreview.src=reader.result;};reader.readAsDataURL(file);});
    form.addEventListener('submit',async function(event){
        event.preventDefault();message.className='alert d-none';form.querySelectorAll('.is-invalid').forEach(field=>field.classList.remove('is-invalid'));
        if(!form.checkValidity()){form.classList.add('was-validated');return;}
        save.disabled=true;save.textContent='Menyimpan...';
        try{
            const response=await fetch('HRD-ESS-Profile-Update',{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}}),payload=await response.json();
            if(!response.ok||!payload.status){
                Object.keys(payload.errors||{}).forEach(name=>{const field=form.elements[name],error=form.querySelector('[data-error="'+name+'"]');if(field)field.classList.add('is-invalid');if(error)error.textContent=(payload.errors[name]||[]).join(' ');});
                throw new Error(payload.message||'Profil belum dapat disimpan.');
            }
            message.className='alert alert-success';message.textContent=payload.message||'Profil pribadi berhasil diperbarui.';
            if(payload.data){
                const fields={name:'nama',email:'email',phone:'noTelepon',national_id:'noKTP',npwp:'npwp',birth_place:'birth_place',birth_date:'birth_date',address:'alamat',village:'kelurahan',district:'kecamatan',city:'kota',postal_code:'kodePos',mother_name:'namaIbuKandung',heir_name:'namaAhliWaris',marital_status:'statusPerkawinan',residence_status:'statusTempatTinggal',gender:'jk',religion:'agama',education:'pendidikan',emergency_name:'emergency_name',emergency_phone:'emergency_phone',bank_name:'bank_name',bank_account_number:'bank_account_number',bank_account_holder:'bank_account_holder'};
                Object.entries(fields).forEach(([field,key])=>{if(form.elements[field]&&Object.prototype.hasOwnProperty.call(payload.data,key))form.elements[field].value=payload.data[key]||'';});
            }
        }catch(error){if(message.classList.contains('d-none'))message.className='alert alert-danger';message.textContent=error.message;}
        finally{save.disabled=false;save.innerHTML='<i class="fas fa-save mr-1"></i>Simpan profil';}
    });
})();
</script>
@endsection
