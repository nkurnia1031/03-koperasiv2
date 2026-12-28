@extends('Layout.html')

@section('css')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    .Attendance-management .card{border:1px solid #e5eaf0!important}
    .Attendance-management .card-header{padding:1rem 1.25rem}
    .Attendance-management .section-kicker{font-size:.72rem;letter-spacing:.08em;text-transform:uppercase;color:#718096;font-weight:700}
    .Attendance-management .table-tools{background:#fbfcfd;padding:1rem 1.25rem}
    .Attendance-management .table-tools .form-group{margin-bottom:.5rem}
    .Attendance-management .table-tools label{font-size:.78rem;font-weight:700;color:#4a5568;margin-bottom:.35rem}
    .Attendance-management .table-tools .helper{font-size:.76rem;color:#718096}
    .Attendance-management .bulk-tools{border-top:1px solid #e9eef3;padding-top:.75rem;margin-top:.5rem}
    .Attendance-management .bulk-tools select{width:auto;min-width:220px}
    .Attendance-management .Attendance-proof{min-width:240px;max-width:300px}
    .Attendance-proof img{width:72px;height:72px;object-fit:cover;border-radius:8px;border:1px solid #dce4ea;background:#f4f7f9}
    .Attendance-proof .meta{font-size:.78rem;line-height:1.45}
    .Attendance-management .table td,.Attendance-management .table th{vertical-align:top;white-space:nowrap}
    .Attendance-management .table td.proof-cell{white-space:normal}
    .Attendance-management .Location-preview{font-size:.82rem}
    .Attendance-management .Location-layout{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(300px,.9fr);gap:1.25rem;align-items:start}
    .Attendance-management .location-map{height:350px;min-height:280px;border:1px solid #dce4ea;border-radius:10px;overflow:hidden;background:#eef3f5}
    .Attendance-management .location-map .leaflet-control-attribution{font-size:10px}
    .Attendance-management .map-help{font-size:.78rem;color:#718096;margin-top:.6rem}
    .Attendance-management .location-fields{display:grid;grid-template-columns:1fr 1fr;gap:.25rem .75rem}
    .Attendance-management .location-fields .location-field-wide{grid-column:1 / -1}
    .Attendance-management .location-fields label{font-size:.78rem;font-weight:700;color:#4a5568}
    .Attendance-management .location-fields input[readonly]{background:#f7fafc;color:#4a5568}
    .Attendance-management .Location-status{font-size:.78rem;min-height:1.2rem}
    .Attendance-management .table-responsive{border-radius:0 0 .35rem .35rem}
    @media (max-width:991.98px){.Attendance-management .Location-layout{grid-template-columns:1fr}.Attendance-management .location-map{height:310px}}
    @media (max-width:575.98px){.Attendance-management .card-header,.Attendance-management .table-tools{padding-left:1rem;padding-right:1rem}.Attendance-management .location-fields{grid-template-columns:1fr}.Attendance-management .location-fields .location-field-wide{grid-column:auto}.Attendance-management .location-map{height:280px}.Attendance-management .bulk-tools select{width:100%;min-width:0}.Attendance-management .bulk-tools button{width:100%}}
</style>
@endsection

@section('isi')
<div class="kj-page hrd-admin-page Attendance-management">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <span class="text-uppercase text-info small font-weight-bold">Attendance Management</span>
            <h2 class="mb-1">Manajemen Absensi</h2>
            <p class="text-muted mb-0">Absensi diterima secara default. Tinjau bukti foto dan lokasi sebelum laporan digunakan.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap:.5rem;">
            <a class="btn btn-light border btn-sm" href="HRD-Guide-Detail?key=hrd-attendance"><i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Absensi</a>
            <span class="badge badge-success px-3 py-2"><i class="fas fa-check-circle mr-1"></i>default: Diterima</span>
        </div>
    </div>

    <div id="managementMessage" class="alert d-none" role="alert"></div>

    <section class="card shadow-sm border-0 mb-4" aria-labelledby="geofenceSettingTitle">
        <div class="card-header bg-white"><span class="section-kicker d-block">Pengaturan global</span><h3 id="geofenceSettingTitle" class="h5 mb-0">Batas radius absensi</h3></div>
        <div class="card-body">
            @if ($canManageAttendance ?? false)
                <form id="geofenceSettingForm">
                    <input type="hidden" name="_hrd_csrf" value="{{ $csrf }}">
                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <div class="mr-3 mb-3 mb-md-0"><strong id="geofenceSettingState">{{ !empty($geofenceEnabled) ? 'Pemeriksaan radius aktif' : 'Pemeriksaan radius nonaktif' }}</strong><p class="small text-muted mb-0">GPS dan foto tetap wajib serta tetap dicatat. Switch ini hanya melewati pemeriksaan jarak dari titik lokasi.</p></div>
                        <div class="d-flex align-items-center">
                            <div class="custom-control custom-switch mr-3"><input class="custom-control-input" type="checkbox" id="geofenceEnabled" name="geofence_enabled" value="1" {{ !empty($geofenceEnabled) ? 'checked' : '' }}><label class="custom-control-label" for="geofenceEnabled">Aktifkan batas radius</label></div>
                            <button id="saveGeofenceSetting" class="btn btn-outline-info" type="submit">Simpan</button>
                        </div>
                    </div>
                </form>
            @else
                <span class="badge {{ !empty($geofenceEnabled) ? 'badge-success' : 'badge-secondary' }}">{{ !empty($geofenceEnabled) ? 'Radius aktif' : 'Radius nonaktif' }}</span>
                <span class="small text-muted ml-2">GPS tetap wajib dicatat untuk setiap absensi.</span>
            @endif
        </div>
    </section>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <div><span class="section-kicker d-block">Geofence Absensi</span><strong><i class="fas fa-map-marker-alt text-danger mr-2"></i>Titik tengah dan radius</strong></div>
            <span class="small text-muted mt-2 mt-md-0">Berlaku untuk absensi berikutnya pada karyawan yang memakai lokasi tersebut.</span>
        </div>
        <div class="card-body">
            @if (empty($locations))
                <div class="alert alert-warning mb-0">belum ada lokasi kerja aktif. Tambahkan lokasi melalui master organisasi sebelum mengatur geofence.</div>
            @else
                <div class="Location-layout">
                    <div>
                        <div id="attendanceLocationMap" class="location-map" role="application" aria-label="Peta untuk memilih titik tengah radius Absensi"></div>
                        <div id="locationMapStatus" class="map-help"><i class="fas fa-hand-pointer mr-1" aria-hidden="true"></i>Klik peta untuk memilih titik tengah atau geser pin yang sudah ada. Peta memakai OpenStreetMap melalui Leaflet.</div>
                    </div>
                    <div>
                        <form id="locationForm">
                            <div class="location-fields">
                                <div class="form-group location-field-wide"><label for="locationSelect">Lokasi kerja</label><select id="locationSelect" name="location_id" class="form-control" required>@foreach ($locations as $location)<option value="{{ (int)$location->id }}" data-lat="{{ $location->latitude ?? '' }}" data-lng="{{ $location->longitude ?? '' }}" data-radius="{{ $location->geofence_radius_meter ?? '' }}">{{ $location->name }} ({{ $location->code }})</option>@endforeach</select></div>
                                <div class="form-group"><label for="LocationLatitude">Latitude titik tengah</label><input id="LocationLatitude" class="form-control" type="number" step="0.0000001" min="-90" max="90" name="latitude" required aria-describedby="LocationCoordinatesHelp"></div>
                                <div class="form-group"><label for="LocationLongitude">Longitude titik tengah</label><input id="LocationLongitude" class="form-control" type="number" step="0.0000001" min="-180" max="180" name="longitude" required aria-describedby="LocationCoordinatesHelp"></div>
                                <div class="form-group location-field-wide"><label for="LocationRadius">Radius (meter)</label><input id="LocationRadius" class="form-control" type="number" min="1" max="100000" name="geofence_radius_meter" required aria-describedby="LocationRadiusHelp"><small id="LocationRadiusHelp" class="form-text text-muted">Lingkaran pada peta akan mengikuti radius ini.</small></div>
                            </div>
                            <div id="LocationCoordinatesHelp" class="Location-status text-muted mb-3"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Pilih titik di peta untuk mengisi koordinat.</div>
                            <button class="btn btn-danger btn-block" type="submit"><i class="fas fa-save mr-1"></i>Simpan titik & radius</button>
                        </form>
                        <div class="Location-preview text-muted mt-3"><i class="fas fa-history mr-1"></i>Pembaruan lokasi tidak mengubah jarak historis; setiap log baru menyimpan titik/radius acuannya sendiri.</div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm border-0 attendance-table-card">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <div><span class="section-kicker d-block">Review & tindakan</span><strong><i class="fas fa-clipboard-check text-info mr-2"></i>Bukti Absensi</strong></div>
            <div class="text-right mt-2 mt-md-0"><span class="badge badge-success mr-2"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Default: diterima</span><span class="small text-muted">{{ count($rows) }} data pada periode terpilih</span></div>
        </div>
        <div class="table-tools">
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-2">
                <div><strong><i class="fas fa-filter text-info mr-2" aria-hidden="true"></i>Filter pemeriksaan</strong><div class="helper">Periode maksimal 93 hari. Detail historis memakai snapshot titik/radius saat absensi dicatat bila tersedia.</div></div>
            </div>
            <form id="AttendanceFilter" class="form-row align-items-end" method="get" action="HRD-Absensi-Management">
                <div class="form-group col-sm-6 col-lg-3"><label for="AttendanceFrom">dari</label><input id="AttendanceFrom" class="form-control" type="date" name="from" value="{{ $filters['from'] }}"></div>
                <div class="form-group col-sm-6 col-lg-3"><label for="attendanceTo">sampai</label><input id="attendanceTo" class="form-control" type="date" name="to" value="{{ $filters['to'] }}"></div>
                <div class="form-group col-sm-6 col-lg-3"><label for="attendanceValidity">Keabsahan</label><select id="attendanceValidity" class="form-control" name="validity"><option value="all" {{ $filters['validity']==='all'?'selected':'' }}>semua</option><option value="accepted" {{ $filters['validity']==='accepted'?'selected':'' }}>Diterima</option><option value="invalid" {{ $filters['validity']==='invalid'?'selected':'' }}>Tidak valid</option></select></div>
                <div class="form-group col-sm-6 col-lg-3"><button class="btn btn-info btn-block" type="submit"><i class="fas fa-search mr-1"></i>Tampilkan</button></div>
            </form>
            @if (($canManageAttendance ?? false))
                <div class="bulk-tools d-flex flex-wrap align-items-center">
                    <div class="custom-control custom-checkbox mr-3 mb-2"><input class="custom-control-input" type="checkbox" id="selectAllAaaendance"><label class="custom-control-label" for="selectAllAaaendance">Pilih semua di halaman</label></div>
                    <select id="bulkAttendanceValidity" class="form-control form-control-sm mr-2 mb-2" aria-label="Aksi massal Keabsahan"><option value="invalid">Tandai tidak valid</option><option value="accepted">Pulihkan ke Diterima</option></select><button id="bulkAttendanceButton" class="btn btn-sm btn-info mb-2" type="button"><i class="fas fa-tasks mr-1" aria-hidden="true"></i>Proses Pilihan</button>
                </div>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 w-100 js-hrd-datatable" id="attendanceManagementTable">
                <thead class="thead-light"><tr><th></th><th>Tanggal</th><th>karyawan</th><th>Check-in</th><th>bukti masuk</th><th>check-out</th><th>bukti pulang</th><th>Keabsahan</th><th>Aksi</th></tr></thead>
                <tbody>
                @if (!empty($rows))
                @foreach ($rows as $row)
                    <tr>
                        <td>@if (($canManageAttendance ?? false))<input class="attendance-select" type="checkbox" data-id="{{ (int)$row->attendance_id }}" aria-label="Pilih Absensi {{ $row->employee_name }} {{ $row->work_date }}">@endif</td><td>{{ date('d M Y', strtotime($row->work_date)) }}</td>
                        <td><strong>{{ $row->employee_name }}</strong><br><small class="text-muted">{{ $row->employee_number }}</small></td>
                        <td>{{ $row->check_in_at ? date('H:i:s', strtotime($row->check_in_at)) : '-' }}<br><small class="text-muted">{{ $row->attendance_status }}</small></td>
                        <td class="proof-cell"><div class="Attendance-proof">
                            @if (!empty($row->check_in_log_id))
                                @if (!empty($row->check_in_photo_path))<a href="HRD-Absensi-Management-Photo?log_id={{ (int)$row->check_in_log_id }}" target="_blank" rel="noopener"><img src="HRD-Absensi-Management-Photo?log_id={{ (int)$row->check_in_log_id }}" alt="Foto Check-in"></a>@else<span class="badge badge-warning">Foto tidak tersedia</span>@endif
                                <div class="meta mt-1">Server: {{ $row->check_in_server_at }}<br>GPS: {{ $row->check_in_latitude ?? '-' }}, {{ $row->check_in_longitude ?? '-' }}<br>Akurasi: {{ $row->check_in_accuracy !== null ? $row->check_in_accuracy.' m' : '-' }}<br>Jarak: {{ $row->check_in_distance !== null ? $row->check_in_distance.' m' : 'tidak dihitung' }}<br>Target: {{ $row->check_in_target_latitude ?? '-' }}, {{ $row->check_in_target_longitude ?? '-' }} / {{ $row->check_in_target_radius !== null ? $row->check_in_target_radius.' m' : '-' }}<br><span class="badge badge-light border">{{ $row->check_in_geofence_status ?: 'belum diperiksa' }}</span></div>
                            @else - @endif
                        </div></td>
                        <td>{{ $row->check_out_at ? date('H:i:s', strtotime($row->check_out_at)) : '-' }}</td>
                        <td class="proof-cell"><div class="Attendance-proof">
                            @if (!empty($row->check_out_log_id))
                                @if (!empty($row->check_out_photo_path))<a href="HRD-Absensi-Management-Photo?log_id={{ (int)$row->check_out_log_id }}" target="_blank" rel="noopener"><img src="HRD-Absensi-Management-Photo?log_id={{ (int)$row->check_out_log_id }}" alt="Foto check-out"></a>@else<span class="badge badge-warning">Foto tidak tersedia</span>@endif
                                <div class="meta mt-1">Server: {{ $row->check_out_server_at }}<br>GPS: {{ $row->check_out_latitude ?? '-' }}, {{ $row->check_out_longitude ?? '-' }}<br>Akurasi: {{ $row->check_out_accuracy !== null ? $row->check_out_accuracy.' m' : '-' }}<br>Jarak: {{ $row->check_out_distance !== null ? $row->check_out_distance.' m' : 'tidak dihitung' }}<br>Target: {{ $row->check_out_target_latitude ?? '-' }}, {{ $row->check_out_target_longitude ?? '-' }} / {{ $row->check_out_target_radius !== null ? $row->check_out_target_radius.' m' : '-' }}<br><span class="badge badge-light border">{{ $row->check_out_geofence_status ?: 'belum diperiksa' }}</span></div>
                            @else - @endif
                        </div></td>
                        <td data-status-cell>@if (($row->validity_status ?? 'accepted') === 'invalid')<span class="badge badge-danger status-badge">Tidak valid</span><div class="small text-danger mt-1">{{ $row->invalid_reason }}</div>@else<span class="badge badge-success status-badge">Diterima</span>@endif @if (!empty($row->reviewer_name))<div class="small text-muted mt-1">{{ $row->reviewer_name }}<br>{{ $row->reviewed_at }}</div>@endif</td>
                        <td>@if (!empty($row->check_in_log_id) || !empty($row->check_out_log_id)) @if (($canManageAttendance ?? false)) @if (($row->validity_status ?? 'accepted') === 'invalid')<button type="button" class="btn btn-outline-success btn-sm js-restore" data-id="{{ (int)$row->attendance_id }}"><i class="fas fa-undo mr-1"></i>Pulihkan</button>@else<button type="button" class="btn btn-outline-danger btn-sm js-invalidate" data-id="{{ (int)$row->attendance_id }}"><i class="fas fa-ban mr-1"></i>Batalkan</button>@endif @else<span class="text-muted">hanya Lihat</span>@endif @else<span class="text-muted">Tidak ada bukti</span>@endif</td>
                    </tr>
                @endforeach
                @endif
                </tbody>
            </table>
        </div>
        @if (empty($rows))
            <div class="attendance-empty-state text-center text-muted py-4"><i class="fas fa-inbox fa-2x mb-2 d-block" aria-hidden="true"></i>belum ada data Absensi pada Periode Ini.</div>
        @endif
    </div>
</div>
@endsection

@section('js')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function(){
    const csrf=@json($csrf),message=document.getElementById('managementMessage');
    function show(type,text){message.className='alert alert-'+type;message.textContent=text;window.scrollTo({top:0,behavior:'smooth'});}
    async function post(route,data){
        const body=new URLSearchParams(Object.assign({_hrd_csrf:csrf},data));
        const response=await fetch(route,{method:'POST',body,headers:{Accept:'application/json'}});
        let payload={};try{payload=await response.json();}catch(Error){}
        if(!response.ok||!payload.status)throw new Error(payload.message||'perubahan belum dapat disimpan.');
        return payload;
    }
    const geofenceForm=document.getElementById('geofenceSettingForm');
    if(geofenceForm){const toggle=document.getElementById('geofenceEnabled');geofenceForm.dataset.saved=toggle.checked?'1':'0';geofenceForm.addEventListener('submit',async function(event){event.preventDefault();const button=document.getElementById('saveGeofenceSetting'),previous=geofenceForm.dataset.saved==='1';button.disabled=true;button.textContent='Menyimpan...';try{const payload=await post('HRD-Absensi-Management-Geofence',{geofence_enabled:toggle.checked?'1':'0'});geofenceForm.dataset.saved=toggle.checked?'1':'0';document.getElementById('geofenceSettingState').textContent=toggle.checked?'Pemeriksaan radius aktif':'Pemeriksaan radius nonaktif';show('success',payload.message||'Pengaturan batas radius absensi tersimpan.');}catch(error){toggle.checked=previous;show('danger',error.message);}finally{button.disabled=false;button.textContent='Simpan';}});}
    document.addEventListener('click',async function(event){
        const invalidateButton=event.target.closest('.js-invalidate');
        const restoreButton=event.target.closest('.js-restore');
        if(invalidateButton){
            const reason=window.prompt('Tuliskan alasan pembatalan keabsahan absensi (foto atau jarak):','');
            if(reason===null)return;
            try{invalidateButton.disabled=true;await post('HRD-Absensi-Management-Invalidate',{attendance_id:invalidateButton.dataset.id,reason});const row=invalidateButton.closest('tr');KjHrisUi.updateRowStatus(row,'invalid','Tidak valid','badge-danger');KjHrisUi.finishAction({button:invalidateButton,row,hideSiblingActions:true,messageElement:message,message:'Keabsahan absensi dibatalkan dan dicatat di audit.'});}catch(Error){invalidateButton.disabled=false;show('danger',Error.message);}
            return;
        }
        if(restoreButton){
            if(!window.confirm('Pulihkan keabsahan absensi ini?'))return;
            const reason=window.prompt('Catatan pemulihan (opsional):','');
            if(reason===null)return;
            try{restoreButton.disabled=true;await post('HRD-Absensi-Management-Restore',{attendance_id:restoreButton.dataset.id,reason});const row=restoreButton.closest('tr');KjHrisUi.updateRowStatus(row,'accepted','Diterima','badge-success');KjHrisUi.finishAction({button:restoreButton,row,hideSiblingActions:true,messageElement:message,message:'Keabsahan absensi dipulihkan dan dicatat di audit.'});}catch(Error){restoreButton.disabled=false;show('danger',Error.message);}
        }
    });
    const locationForm=document.getElementById('locationForm'),locationSelect=document.getElementById('locationSelect'),latitude=document.getElementById('LocationLatitude'),longitude=document.getElementById('LocationLongitude'),radius=document.getElementById('LocationRadius'),mapElement=document.getElementById('attendanceLocationMap'),mapStatus=document.getElementById('locationMapStatus');
    let attendanceMap=null,LocationMtrker=null,LocationCircle=null;
    const defaultMapCenter=[-6.2,106.8166];
    function coordinateValue(input){const value=Number.parseFloat(input&&input.value);return Number.isFinite(value)?value:null;}
    function hasCoordinates(lat,lng){return lat!==null&&lng!==null&&lat>=-90&&lat<=90&&lng>=-180&&lng<=180;}
    function announceMap(text,icon='fa-info-circle'){if(mapStatus)mapStatus.innerHTML='<i class="fas '+icon+' mr-1" aria-hidden="true"></i>'+text;}
    function removeMapLayers(){if(attendanceMap&&LocationMtrker){attendanceMap.removeLayer(LocationMtrker);LocationMtrker=null;}if(attendanceMap&&LocationCircle){attendanceMap.removeLayer(LocationCircle);LocationCircle=null;}}
    function updateMap(){
        if(!attendanceMap)return;
        const lat=coordinateValue(latitude),lng=coordinateValue(longitude),radiusValue=coordinateValue(radius);
        if(!hasCoordinates(lat,lng)){removeMapLayers();attendanceMap.setView(defaultMapCenter,5);announceMap('Klik peta untuk memilih titik tengah atau isi koordinat secara manual.','fa-hand-pointer');return;}
        const point=[lat,lng];
        if(!LocationMtrker){LocationMtrker=window.L.marker(point,{draggable:true}).addTo(attendanceMap);LocationMtrker.on('dragend',function(){const dragged=LocationMtrker.getLatLng();setCoordinates(dragged.lat,dragged.lng);});}else{LocationMtrker.setLatLng(point);}
        if(LocationCircle){if(radiusValue&&radiusValue>0){LocationCircle.setLatLng(point);LocationCircle.setRadius(radiusValue);}else{attendanceMap.removeLayer(LocationCircle);LocationCircle=null;}}else if(radiusValue&&radiusValue>0){LocationCircle=window.L.circle(point,{radius:radiusValue,color:'#e74a3b',fillColor:'#e74a3b',fillOpacity:.15,weight:2}).addTo(attendanceMap);}
        attendanceMap.setView(point,Math.max(attendanceMap.getZoom(),16));
        announceMap('Titik terpilih. Geser pin untuk menyesuaikan posisi; radius mengikuti angka di samping.','fa-check-circle');
    }
    function setCoordinates(lat,lng){latitude.value=Number(lat).toFixed(7);longitude.value=Number(lng).toFixed(7);updateMap();}
    function fillLocation(){const option=locationSelect&&locationSelect.options[locationSelect.selectedIndex];if(!option)return;latitude.value=option.dataset.lat||'';longitude.value=option.dataset.lng||'';radius.value=option.dataset.radius||'';updateMap();}
    if(mapElement&&window.L){attendanceMap=window.L.map(mapElement,{scrollWheelZoom:false}).setView(defaultMapCenter,5);window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap contributors'}).addTo(attendanceMap);attendanceMap.on('click',function(event){setCoordinates(event.latlng.lat,event.latlng.lng);});window.setTimeout(()=>attendanceMap.invalidateSize(),100);}
    else if(mapStatus){announceMap('Peta tidak dapat dimuat. Isi koordinat secara manual atau coba muat ulang halaman.','fa-exclamation-triangle');}
    if(locationSelect){locationSelect.addEventListener('change',fillLocation);fillLocation();}
    [latitude,longitude,radius].forEach(input=>input&&input.addEventListener('change',updateMap));
    if(locationForm)locationForm.addEventListener('submit',async function(event){event.preventDefault();if(!locationForm.checkValidity()){locationForm.classList.add('was-validated');locationForm.reportValidity();return;}const button=locationForm.querySelector('[type="submit"]');try{button.disabled=true;const data=Object.fromEntries(new FormData(locationForm).entries());await post('HRD-Absensi-Management-Location',data);updateMap();show('success','Titik dan radius berhasil disimpan.');}catch(Error){show('danger',Error.message);}finally{button.disabled=false;}});
    const selected=new Set();function syncSelection(){document.querySelectorAll('.attendance-select').forEach(e=>e.checked=selected.has(e.dataset.id));const all=[...document.querySelectorAll('.attendance-select')],checked=all.filter(e=>e.checked),master=document.getElementById('selectAllAaaendance');if(master){master.checked=all.length>0&&checked.length===all.length;master.indeterminate=checked.length>0&&checked.length<all.length;}}
    document.addEventListener('change',e=>{if(e.target.classList.contains('attendance-select')){e.target.checked?selected.add(e.target.dataset.id):selected.delete(e.target.dataset.id);syncSelection();}if(e.target.id==='selectAllAaaendance'){document.querySelectorAll('.attendance-select').forEach(input=>{input.checked=e.target.checked;e.target.checked?selected.add(input.dataset.id):selected.delete(input.dataset.id);});syncSelection();}});
    document.addEventListener('click',async function(event){
        const bulkButton=event.target.closest('#bulkAttendanceButton');
        if(!bulkButton)return;
        if(!selected.size){show('warning','Pilih minimal satu absensi.');return;}
        const validity=document.getElementById('bulkAttendanceValidity').value;
        const reason=validity==='invalid'?window.prompt('Alasan temuan foto atau jarak:',''):window.prompt('Catatan pemulihan (opsional):','');
        if(reason===null)return;
        const data={validity,reason};
        selected.forEach((id,index)=>data['attendance_ids['+index+']']=id);
        bulkButton.disabled=true;
        try{
            await post('HRD-Absensi-Management-Bulk-Validity',data);
            selected.clear();
            syncSelection();
            try{await KjHrisUi.refreshTable('#attendanceManagementTable');show('success','Keabsahan absensi terpilih berhasil diperbarui.');}
            catch(error){show('warning','Keabsahan tersimpan, tetapi tabel belum dapat diperbarui. '+error.message);}
        }catch(error){show('danger',error.message);}
        finally{bulkButton.disabled=false;}
    });syncSelection();
    if(window.jQuery&&typeof window.AktifDataTable2==='function'){window.jQuery(function(){const table=window.jQuery('#attendanceManagementTable');if(table.length&&!window.jQuery.fn.dataTable.isDataTable(table[0])){window.AktifDataTable2('#attendanceManagementTable');}const emptyState=document.querySelector('.attendance-empty-state');if(emptyState&&table.length)emptyState.classList.add('d-none');table.on('draw.dt',syncSelection);syncSelection();});}else{syncSelection();}
})();
</script>
@endsection
