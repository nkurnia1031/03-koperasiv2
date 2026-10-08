@php use app\HRD\Support\CsrfGuard; @endphp
@extends('Layout.html')

@section('isi')
<div class="kj-page hrd-admin-page">
@php
    $csrf = (new CsrfGuard())->token();
    $masterDefinitions = [
        'department' => ['label' => 'Departemen', 'items' => $lookups['departments'] ?? [], 'icon' => 'fa-sitemap'],
        'position' => ['label' => 'Jabatan', 'items' => $lookups['positions'] ?? [], 'icon' => 'fa-id-badge'],
        'grade' => ['label' => 'Grade', 'items' => $lookups['grades'] ?? [], 'icon' => 'fa-layer-group'],
        'location' => ['label' => 'Lokasi Kerja', 'items' => $lookups['locations'] ?? [], 'icon' => 'fa-map-marker-alt'],
        'schedule' => ['label' => 'Jadwal Kerja', 'items' => $lookups['schedules'] ?? [], 'icon' => 'fa-clock'],
        'holiday' => ['label' => 'Hari Libur', 'items' => $lookups['holidays'] ?? [], 'icon' => 'fa-calendar-day'],
    ];
    $activeCount = 0;
    $archivedCount = 0;
    foreach ($masterDefinitions as $definition) {
        foreach ($definition['items'] as $item) {
            !empty($item->deleted_at) ? $archivedCount++ : $activeCount++;
        }
    }
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div><span class="text-uppercase text-info small font-weight-bold">Master HRD</span><h2 class="mb-1">Organisasi</h2><p class="text-muted mb-0">Kelola struktur, lokasi, jadwal, hari libur, dan penempatan karyawan.</p></div>
    @if ($canManageMaster ?? false)<button class="btn btn-info mt-3 mt-md-0" id="addMasterButton" type="button"><i class="fas fa-plus mr-1"></i>Tambah Master</button>@endif
</div>
<div id="masterPageMessage" class="alert d-none" role="alert"></div>

<div class="row mb-4">
    <div class="col-sm-6 col-lg-3 mb-3"><div class="card border-left-info shadow-sm h-100"><div class="card-body"><div class="text-muted small">Karyawan aktif</div><div class="h4 mb-0">{{ count($employees ?? []) }}</div></div></div></div>
    <div class="col-sm-6 col-lg-3 mb-3"><div class="card border-left-success shadow-sm h-100"><div class="card-body"><div class="text-muted small">Master aktif</div><div class="h4 mb-0">{{ $activeCount }}</div></div></div></div>
    <div class="col-sm-6 col-lg-3 mb-3"><div class="card border-left-warning shadow-sm h-100"><div class="card-body"><div class="text-muted small">Master diarsipkan</div><div class="h4 mb-0">{{ $archivedCount }}</div></div></div></div>
    <div class="col-sm-6 col-lg-3 mb-3"><div class="card border-left-primary shadow-sm h-100"><div class="card-body"><div class="text-muted small">Kebijakan</div><div class="small mt-2">Data lama diarsipkan, bukan dihapus.</div></div></div></div>
</div>

<div class="row">
@foreach ($masterDefinitions as $entity => $definition)
    <div class="col-xl-6 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong><i class="fas {{ $definition['icon'] }} text-info mr-2"></i>{{ $definition['label'] }}</strong><span class="badge badge-light border">{{ count($definition['items']) }}</span></div>
            <div class="table-responsive"><table id="master-{{ $entity }}-table" class="table table-sm table-hover mb-0 w-100 tb2">
                <thead class="thead-light"><tr><th>{{ $entity === 'holiday' ? 'Tanggal' : 'Kode' }}</th><th>Nama</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                @forelse ($definition['items'] as $item)
                    @php $recordJson = htmlspecialchars(json_encode($item), ENT_QUOTES, 'UTF-8'); @endphp
                    <tr>
                        <td>{{ $entity === 'holiday' ? ($item->holiday_date ?? '-') : ($item->code ?? '-') }}</td>
                        <td>{{ $item->name ?? '-' }}@if ($entity === 'location' && !empty($item->timezone))<div class="small text-muted">{{ $item->timezone }}</div>@endif</td>
                        <td><span class="badge {{ empty($item->deleted_at) && !empty($item->active) ? 'badge-success' : 'badge-secondary' }}">{{ empty($item->deleted_at) && !empty($item->active) ? 'Aktif' : 'Diarsipkan' }}</span></td>
                        <td class="text-right text-nowrap">
                            @if ($canManageMaster ?? false)<button type="button" class="btn btn-sm btn-outline-info edit-master" data-entity="{{ $entity }}" data-record="{{ $recordJson }}" title="Edit"><i class="fas fa-edit"></i></button>
                            @if (empty($item->deleted_at))<button type="button" class="btn btn-sm btn-outline-warning archive-master" data-entity="{{ $entity }}" data-id="{{ (int) $item->id }}" title="Arsipkan"><i class="fas fa-archive"></i></button>@else<button type="button" class="btn btn-sm btn-outline-success restore-master" data-entity="{{ $entity }}" data-id="{{ (int) $item->id }}" title="Pulihkan"><i class="fas fa-undo"></i></button>@endif @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
@endforeach
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong><i class="fas fa-users text-info mr-2"></i>Penempatan Karyawan</strong><span class="small text-muted">Berlaku berdasarkan tanggal efektif</span></div>
    <div class="card-body">
        @if ($canManageAssignment ?? false)
        <form id="assignmentForm" class="row align-items-end mb-4" novalidate>
            <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
            <div class="form-group col-lg-3"><label>Karyawan *</label><select name="employee_id" class="form-control" required><option value="">Pilih karyawan...</option>@foreach (($employees ?? []) as $employee)<option value="{{ (int) $employee->id }}">{{ $employee->nama }} · {{ $employee->employee_number }}</option>@endforeach</select></div>
            <div class="form-group col-lg-2"><label>Departemen</label><select name="department_id" class="form-control"><option value="">Belum ditetapkan</option>@foreach (($lookups['departments'] ?? []) as $item)@if (empty($item->deleted_at) && !empty($item->active))<option value="{{ (int) $item->id }}">{{ $item->name }}</option>@endif @endforeach</select></div>
            <div class="form-group col-lg-2"><label>Jabatan</label><select name="position_id" class="form-control"><option value="">Belum ditetapkan</option>@foreach (($lookups['positions'] ?? []) as $item)@if (empty($item->deleted_at) && !empty($item->active))<option value="{{ (int) $item->id }}">{{ $item->name }}</option>@endif @endforeach</select></div>
            <div class="form-group col-lg-2"><label>Jadwal</label><select name="schedule_id" class="form-control"><option value="">Belum ditetapkan</option>@foreach (($lookups['schedules'] ?? []) as $item)@if (empty($item->deleted_at) && !empty($item->active))<option value="{{ (int) $item->id }}">{{ $item->name }}</option>@endif @endforeach</select></div>
            <div class="form-group col-lg-2"><label>Berlaku mulai *</label><input type="date" name="effective_from" value="{{ date('Y-m-d') }}" class="form-control" required></div>
            <div class="form-group col-lg-1"><button class="btn btn-info btn-block" type="submit" title="Simpan assignment"><i class="fas fa-save"></i></button></div>
            <div class="form-group col-lg-3"><label>Grade</label><select name="grade_id" class="form-control"><option value="">Belum ditetapkan</option>@foreach (($lookups['grades'] ?? []) as $item)@if (empty($item->deleted_at) && !empty($item->active))<option value="{{ (int) $item->id }}">{{ $item->name }}</option>@endif @endforeach</select></div>
            <div class="form-group col-lg-3"><label>Lokasi kerja</label><select name="location_id" class="form-control"><option value="">Belum ditetapkan</option>@foreach (($lookups['locations'] ?? []) as $item)@if (empty($item->deleted_at) && !empty($item->active))<option value="{{ (int) $item->id }}">{{ $item->name }}</option>@endif @endforeach</select></div>
            <div class="form-group col-lg-3"><label>Berlaku sampai</label><input type="date" name="effective_until" class="form-control"></div>
            <div class="form-group col-lg-3"><label>Status</label><select name="status" class="form-control"><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select></div>
        </form>
        @endif
        <div class="table-responsive"><table id="employeeAssignmentsTable" class="table table-hover mb-0 w-100 tb2"><thead class="thead-light"><tr><th>Karyawan</th><th>Departemen/Jabatan</th><th>Lokasi/Jadwal</th><th>Berlaku mulai</th><th></th></tr></thead><tbody>@forelse (($employees ?? []) as $employee)<tr><td><strong>{{ $employee->nama }}</strong><div class="small text-muted">{{ $employee->employee_number }}</div></td><td>{{ $employee->department_name ?? '-' }}<div class="small text-muted">{{ $employee->position_name ?? '-' }}</div></td><td>{{ $employee->location_name ?? '-' }}<div class="small text-muted">{{ $employee->schedule_name ?? '-' }}</div></td><td>{{ $employee->effective_from ?? '-' }}</td><td class="text-right"><button type="button" class="btn btn-sm btn-outline-secondary view-assignment" data-id="{{ (int) $employee->id }}"><i class="fas fa-history mr-1"></i>Histori</button></td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-4">Belum ada karyawan.</td></tr>@endforelse</tbody></table></div>
    </div>
</div>
</div>
@endsection

@section('modal')
@if ($canManageMaster ?? false)
<div class="modal fade" id="masterModal" tabindex="-1" role="dialog"><div class="modal-dialog modal-lg" role="document"><form class="modal-content" id="masterForm" novalidate><div class="modal-header"><h5 class="modal-title" id="masterModalTitle">Tambah Master</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body"><div id="masterFormMessage" class="alert d-none"></div><input type="hidden" name="_hrd_csrf" value="{{ $csrf }}"><input type="hidden" name="entity"><input type="hidden" name="id"><div class="form-group"><label>Jenis master *</label><select name="entity_selector" id="masterEntity" class="form-control" required><option value="">Pilih jenis...</option>@foreach ($masterDefinitions as $entity => $definition)<option value="{{ $entity }}">{{ $definition['label'] }}</option>@endforeach</select></div><div class="row"><div class="form-group col-md-6 catalog-field catalog-code"><label>Kode *</label><input name="code" class="form-control"></div><div class="form-group col-md-6 catalog-field catalog-name"><label>Nama *</label><input name="name" class="form-control"></div><div class="form-group col-md-6 field-department"><label>Parent departemen</label><select name="parent_id" class="form-control"><option value="">Tanpa parent</option>@foreach (($lookups['departments'] ?? []) as $item)@if (empty($item->deleted_at) && !empty($item->active))<option value="{{ (int) $item->id }}">{{ $item->name }}</option>@endif @endforeach</select></div><div class="form-group col-md-6 field-position"><label>Departemen</label><select name="department_id" class="form-control"><option value="">Tanpa departemen</option>@foreach (($lookups['departments'] ?? []) as $item)@if (empty($item->deleted_at) && !empty($item->active))<option value="{{ (int) $item->id }}">{{ $item->name }}</option>@endif @endforeach</select></div><div class="form-group col-md-6 field-grade"><label>Urutan</label><input name="sort_order" type="number" min="0" value="0" class="form-control"></div><div class="form-group col-md-6 field-position"><label>Peringkat</label><input name="level_rank" type="number" min="0" value="0" class="form-control"></div><div class="form-group col-md-6 field-location"><label>Alamat</label><input name="address" class="form-control"></div><div class="form-group col-md-3 field-location"><label>Latitude</label><input name="latitude" type="number" step="0.0000001" class="form-control"></div><div class="form-group col-md-3 field-location"><label>Longitude</label><input name="longitude" type="number" step="0.0000001" class="form-control"></div><div class="form-group col-md-3 field-location"><label>Radius (meter)</label><input name="geofence_radius_meter" type="number" min="0" class="form-control"></div><div class="form-group col-md-3 field-location"><label>Timezone</label><input name="timezone" value="Asia/Jakarta" class="form-control"></div><div class="form-group col-md-3 field-schedule"><label>Mulai</label><input name="start_time" type="time" class="form-control"></div><div class="form-group col-md-3 field-schedule"><label>Selesai</label><input name="end_time" type="time" class="form-control"></div><div class="form-group col-md-3 field-schedule"><label>Istirahat (menit)</label><input name="break_minutes" type="number" min="0" value="0" class="form-control"></div><div class="form-group col-md-3 field-schedule"><label>Toleransi (menit)</label><input name="tolerance_minutes" type="number" min="0" value="0" class="form-control"></div><div class="form-group col-md-6 field-holiday"><label>Tanggal</label><input name="holiday_date" type="date" class="form-control"></div><div class="form-group col-md-6 field-holiday"><label>Lokasi</label><select name="location_id" class="form-control"><option value="">Semua lokasi</option>@foreach (($lookups['locations'] ?? []) as $item)@if (empty($item->deleted_at) && !empty($item->active))<option value="{{ (int) $item->id }}">{{ $item->name }}</option>@endif @endforeach</select></div><div class="form-group col-md-6 field-holiday"><div class="custom-control custom-checkbox mt-4"><input type="checkbox" class="custom-control-input" name="is_collective_leave" id="collectiveHoliday"><label class="custom-control-label" for="collectiveHoliday">Libur bersama</label></div></div><div class="form-group col-md-6 field-schedule"><div class="custom-control custom-checkbox mt-4"><input type="checkbox" class="custom-control-input" name="crosses_midnight" id="crossesMidnight"><label class="custom-control-label" for="crossesMidnight">Melewati tengah malam</label></div></div></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-info" id="masterSubmit">Simpan</button></div></form></div></div>
@endif
<div class="modal fade" id="assignmentHistoryModal" tabindex="-1" role="dialog"><div class="modal-dialog modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Histori Assignment</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body" id="assignmentHistoryBody"><div class="text-center text-muted">Memuat...</div></div></div></div></div>
@endsection

@section('js')
<script>
(function(){
 const csrf=@json($csrf), canManage={{ ($canManageMaster ?? false) ? 'true' : 'false' }}, form=document.getElementById('masterForm'), assignment=document.getElementById('assignmentForm'), message=document.getElementById('masterPageMessage');
 const fields=['.catalog-field','.field-department','.field-position','.field-grade','.field-location','.field-schedule','.field-holiday'];
 const labels={department:'Departemen',position:'Jabatan',grade:'Grade',location:'Lokasi Kerja',schedule:'Jadwal Kerja',holiday:'Hari Libur'};
 const notify=(type,text)=>{message.className='alert alert-'+type;message.textContent=text;window.scrollTo({top:0,behavior:'smooth'});};
 const showFields=entity=>{fields.forEach(selector=>document.querySelectorAll(selector).forEach(el=>el.classList.add('d-none')));if(!entity)return;document.querySelectorAll('.catalog-field').forEach(el=>el.classList.remove('d-none'));document.querySelectorAll('.field-'+entity).forEach(el=>el.classList.remove('d-none'));if(entity==='holiday')document.querySelectorAll('.catalog-code').forEach(el=>el.classList.add('d-none'));};
 const clearForm=()=>{form.reset();form.elements._hrd_csrf.value=csrf;form.elements.entity.value='';form.elements.id.value='';form.elements.entity_selector.value='';document.getElementById('masterModalTitle').textContent='Tambah Master';showFields('');};
 document.getElementById('addMasterButton')?.addEventListener('click',()=>{clearForm();$('#masterModal').modal('show');});
 document.getElementById('masterEntity')?.addEventListener('change',e=>{form.elements.entity.value=e.target.value;showFields(e.target.value);});
 document.addEventListener('click',event=>{const button=event.target.closest('.edit-master');if(!button)return;const record=JSON.parse(button.dataset.record||'{}'),entity=button.dataset.entity;clearForm();form.elements.entity.value=entity;form.elements.entity_selector.value=entity;form.elements.id.value=record.id||'';document.getElementById('masterModalTitle').textContent='Edit '+(labels[entity]||'Master');showFields(entity);Object.keys(record).forEach(key=>{const field=form.elements[key];if(!field)return;if(field.type==='checkbox')field.checked=!!Number(record[key]);else field.value=record[key]??'';});$('#masterModal').modal('show');});
 async function post(url,data){data.set('_hrd_csrf',csrf);const response=await fetch(url,{method:'POST',body:data,headers:{Accept:'application/json'}});const payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Permintaan belum dapat diproses.');return payload;}
 form?.addEventListener('submit',async e=>{e.preventDefault();if(!form.checkValidity()){form.classList.add('was-validated');return;}const button=form.querySelector('[type="submit"]');button.disabled=true;try{await post('HRD-Organisasi-Save',new FormData(form));const entity=form.elements.entity.value;$('#masterModal').modal('hide');await KjHrisUi.refreshTable('#master-'+entity+'-table');KjHrisUi.setMessage(message,'success','Master organisasi berhasil disimpan dan tabel diperbarui.');}catch(error){notify('danger',error.message);}finally{button.disabled=false;}});
 document.addEventListener('click',async event=>{const button=event.target.closest('.archive-master,.restore-master');if(!button||button.disabled)return;const action=button.classList.contains('archive-master')?'arsipkan':'pulihkan';if(!confirm('Yakin ingin '+action+' master ini?'))return;const entity=button.dataset.entity,data=new FormData();data.append('entity',entity);data.append('id',button.dataset.id);button.disabled=true;try{await post(button.classList.contains('archive-master')?'HRD-Organisasi-Archive':'HRD-Organisasi-Restore',data);await KjHrisUi.refreshTable('#master-'+entity+'-table');KjHrisUi.setMessage(message,'success','Master berhasil diperbarui.');}catch(error){button.disabled=false;notify('danger',error.message);}});
 assignment?.addEventListener('submit',async e=>{e.preventDefault();if(!assignment.checkValidity()){assignment.classList.add('was-validated');return;}const button=assignment.querySelector('[type="submit"]');button.disabled=true;try{await post('HRD-Organisasi-Assignment',new FormData(assignment));assignment.reset();await KjHrisUi.refreshTable('#employeeAssignmentsTable');KjHrisUi.setMessage(message,'success','Penempatan karyawan tersimpan dan tabel diperbarui.');}catch(error){notify('danger',error.message);}finally{button.disabled=false;}});
 document.addEventListener('click',async event=>{const button=event.target.closest('.view-assignment');if(!button)return;const body=document.getElementById('assignmentHistoryBody');body.innerHTML='<div class="text-center text-muted">Memuat...</div>';$('#assignmentHistoryModal').modal('show');try{const response=await fetch('HRD-Organisasi-Employee-Api?employee_id='+encodeURIComponent(button.dataset.id),{headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Histori belum dapat dimuat.');const rows=(payload.data.assignments||[]).map(row=>'<tr><td>'+escapeHtml(row.effective_from||'-')+' s/d '+escapeHtml(row.effective_until||'sekarang')+'</td><td>'+escapeHtml(row.department_name||'-')+' / '+escapeHtml(row.position_name||'-')+'</td><td>'+escapeHtml(row.location_name||'-')+' / '+escapeHtml(row.schedule_name||'-')+'</td><td>'+escapeHtml(row.status||'-')+'</td></tr>').join('');body.innerHTML='<h6>'+escapeHtml(payload.data.employee.nama||'Karyawan')+'</h6><div class="table-responsive"><table class="table table-sm w-100"><thead><tr><th>Periode</th><th>Organisasi</th><th>Lokasi/Jadwal</th><th>Status</th></tr></thead><tbody>'+(rows||'<tr><td colspan="4" class="text-muted text-center">Belum ada histori.</td></tr>')+'</tbody></table></div>';}catch(error){body.innerHTML='<div class="alert alert-danger">'+escapeHtml(error.message)+'</div>';}});
 function escapeHtml(value){return String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));}
 showFields('');
})();
</script>
@endsection
