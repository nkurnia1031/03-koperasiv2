@php
use app\HRD\Support\CsrfGuard;
$qrAction = in_array(($Request->action ?? ''), ['check_in','check_out'], true) ? $Request->action : null;
@endphp
@extends('Layout.html')

@section('css')
<style>
    .attendance-camera-frame {
        width: 100%;
        max-width: 360px;
        margin: 0 auto;
        aspect-ratio: 4 / 3;
        border-color: var(--kj-color-border, #d9e2e1) !important;
        box-shadow: var(--kj-shadow-sm, 0 1px 2px rgba(31, 41, 51, .06));
    }

    .attendance-camera-frame video,
    .attendance-camera-frame img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #111;
    }

    #checkInButton:disabled,
    #checkOutButton:disabled,
    #capturePhotoButton:disabled {
        cursor: not-allowed;
        filter: saturate(.65);
        opacity: .58;
    }
</style>
@endsection

@section('isi')
<div class="kj-page hrd-employee-page">
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div><span class="text-uppercase text-info small font-weight-bold">Employee Self Service</span><h2 class="mb-1">Absensi Saya</h2><p class="text-muted mb-0">Waktu server Asia/Jakarta adalah waktu resmi; waktu HP hanya metadata.</p></div>
    <div class="mt-2">@if ($canManageAttendance ?? false)<a href="HRD-Absensi-QR" target="_blank" class="btn btn-sm btn-outline-info mr-2"><i class="fas fa-qrcode mr-1"></i>Cetak QR</a>@endif<span class="badge badge-light border px-3 py-2"><i class="fas fa-server text-info mr-1"></i>{{ $attendance['server_now'] ?? date('Y-m-d H:i:s') }}</span></div>
</div>

@if (empty($attendance['employee']))
<div class="alert alert-warning"><strong>Profil karyawan aktif belum tersedia.</strong><br>Hubungi admin HRD untuk melengkapi status dan profil kerja.</div>
@else
@php $today=$attendance['today']??null; $schedule=$attendance['schedule']??null; $monthly=$attendance['monthly']??null; @endphp
@if ($qrAction)<div class="alert alert-info"><i class="fas fa-qrcode mr-2"></i>QR {{ $qrAction === 'check_in' ? 'masuk' : 'pulang' }} terbaca. Kamera dan lokasi wajib aktif sebelum konfirmasi.</div>@endif
<div id="attendanceMessage" class="alert d-none" role="alert"></div>
<div class="row">
    <div class="col-lg-7 mb-4"><div class="card shadow-sm border-0 h-100">
        <div class="card-header bg-white d-flex justify-content-between"><strong>Status Hari Ini</strong><span class="text-muted">{{ date('d M Y') }}</span></div>
        <div class="card-body">
            <div class="row text-center mb-4"><div class="col-6 border-right"><div class="text-muted small text-uppercase">Masuk</div><div class="h4 mb-0">{{ !empty($today->check_in_at)?date('H:i:s',strtotime($today->check_in_at)):'--:--:--' }}</div></div><div class="col-6"><div class="text-muted small text-uppercase">Pulang</div><div class="h4 mb-0">{{ !empty($today->check_out_at)?date('H:i:s',strtotime($today->check_out_at)):'--:--:--' }}</div></div></div>
            <div class="bg-light rounded p-3 mb-3"><div class="d-flex justify-content-between"><span>Nama jadwal</span><strong>{{ $schedule->name ?? 'Jadwal belum ditetapkan' }}</strong></div><div class="d-flex justify-content-between mt-2"><span>Jam kerja</span><strong>{{ !empty($schedule) ? substr($schedule->start_time,0,5).'–'.substr($schedule->end_time,0,5) : '-' }}</strong></div><div class="d-flex justify-content-between mt-2"><span>Toleransi / istirahat</span><strong>{{ (int)($schedule->tolerance_minutes??0) }} / {{ (int)($schedule->break_minutes??0) }} menit</strong></div></div>

            <div class="form-group mb-3">
                <label class="font-weight-bold d-block">Foto webcam bukti absensi <span class="text-danger">*</span></label>
                <div class="attendance-camera-frame border rounded bg-dark text-center p-2 position-relative">
                    <video id="attendanceCamera" class="rounded" autoplay playsinline muted></video>
                    <canvas id="attendanceCanvas" class="d-none"></canvas>
                    <img id="attendancePreview" class="d-none rounded" alt="Pratinjau foto absensi">
                </div>
                <div class="d-flex flex-wrap mt-2">
                    <button type="button" id="cameraButton" class="btn btn-outline-info btn-sm mr-2 mb-2"><i class="fas fa-camera mr-1"></i>Aktifkan Kamera</button>
                    <button type="button" id="capturePhotoButton" class="btn btn-info btn-sm mr-2 mb-2" disabled><i class="fas fa-camera-retro mr-1"></i>Ambil Foto</button>
                    <button type="button" id="retakePhotoButton" class="btn btn-outline-secondary btn-sm mb-2 d-none"><i class="fas fa-redo mr-1"></i>Ulang Foto</button>
                </div>
                <div id="cameraStatus" class="small text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Meminta akses kamera...</div>
                <div id="cameraError" class="small text-danger d-none mt-1"></div>
                <small class="text-muted d-block mt-1">Kamera dan foto langsung wajib digunakan. Foto maksimal 3 MB dan disimpan sebagai bukti audit.</small>
            </div>

            <div class="border rounded p-3 mb-3" id="locationPanel">
                <div class="d-flex justify-content-between align-items-center"><strong><i class="fas fa-map-marker-alt text-danger mr-1"></i>Lokasi perangkat <span class="text-danger">*</span></strong><span id="locationBadge" class="badge badge-warning">Meminta akses...</span></div>
                <div id="locationStatus" class="small text-muted mt-2">Lokasi sedang diminta otomatis saat halaman dibuka.</div>
                <button type="button" id="locationRetryButton" class="btn btn-outline-secondary btn-sm mt-2 d-none"><i class="fas fa-location-arrow mr-1"></i>Coba Lagi</button>
                <small class="text-muted d-block mt-2">GPS wajib untuk mencatat absensi. @if (!empty($schedule->geofence_radius_meter)) Anda harus berada dalam radius {{ (int)$schedule->geofence_radius_meter }} meter dari {{ $schedule->location_name ?? 'lokasi kerja' }}.@else HRD belum menetapkan batas radius; koordinat tetap dicatat untuk audit.@endif</small>
            </div>

            <div class="d-flex flex-column flex-sm-row"><button data-tour-action="checkin" id="checkInButton" class="btn {{ $qrAction==='check_in'?'btn-info':'btn-success' }} btn-lg flex-fill mr-sm-2 mb-2" {{ !empty($today->check_in_at)?'disabled':'' }}><i class="fas fa-sign-in-alt mr-1"></i>Absen Masuk</button><button data-tour-action="checkout" id="checkOutButton" class="btn {{ $qrAction==='check_out'?'btn-info':'btn-outline-danger' }} btn-lg flex-fill ml-sm-2 mb-2" {{ empty($today->check_in_at)||!empty($today->check_out_at)?'disabled':'' }}><i class="fas fa-sign-out-alt mr-1"></i>Absen Pulang</button></div>
            <small class="text-muted d-block text-center">Tombol aktif setelah kamera siap, foto berhasil diambil, dan lokasi berhasil diperoleh.</small>
        </div>
    </div></div>
    <div class="col-lg-5 mb-4">
        <div class="card shadow-sm border-0 mb-3"><div class="card-header bg-white"><strong>Ringkasan Hari Ini</strong></div><div class="card-body"><div class="d-flex justify-content-between mb-2"><span>Jam efektif</span><strong>{{ floor(($today->effective_work_minutes??$today->work_minutes??0)/60) }}j {{ ($today->effective_work_minutes??$today->work_minutes??0)%60 }}m</strong></div><div class="d-flex justify-content-between mb-2"><span>Terlambat</span><strong class="{{ ($today->late_minutes??0)>0?'text-danger':'' }}">{{ (int)($today->late_minutes??0) }} menit</strong></div><div class="d-flex justify-content-between mb-2"><span>Pulang cepat</span><strong>{{ (int)($today->early_leave_minutes??0) }} menit</strong></div><div class="d-flex justify-content-between"><span>Bukti lembur</span><strong>{{ (int)($today->overtime_evidence_minutes??0) }} menit</strong></div><small class="text-muted d-block mt-3">Bukti lembur belum masuk payroll sebelum approval.</small></div></div>
        <div class="card shadow-sm border-0"><div class="card-header bg-white"><strong>Bulan Ini</strong></div><div class="card-body"><div class="d-flex justify-content-between mb-2"><span>Hari hadir</span><strong>{{ (int)($monthly->attendance_days??0) }}</strong></div><div class="d-flex justify-content-between mb-2"><span>Total jam efektif</span><strong>{{ floor(($monthly->work_minutes??0)/60) }}j {{ ($monthly->work_minutes??0)%60 }}m</strong></div><div class="d-flex justify-content-between"><span>Total terlambat</span><strong>{{ (int)($monthly->late_minutes??0) }} menit</strong></div></div></div>
    </div>
</div>
<div class="card shadow-sm border-0"><div class="card-header bg-white"><strong>Riwayat Absensi</strong></div><div class="table-responsive"><table class="table table-hover mb-0"><thead class="thead-light"><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Jam efektif</th><th>Terlambat</th><th>Pulang cepat</th><th>Status</th></tr></thead><tbody>
@forelse (($attendance['history']??[]) as $item)<tr><td>{{ date('d M Y',strtotime($item->work_date)) }}</td><td>{{ $item->check_in_at?date('H:i:s',strtotime($item->check_in_at)):'-' }}</td><td>{{ $item->check_out_at?date('H:i:s',strtotime($item->check_out_at)):'-' }}</td><td>{{ floor(($item->effective_work_minutes??$item->work_minutes)/60) }}j {{ ($item->effective_work_minutes??$item->work_minutes)%60 }}m</td><td>{{ (int)($item->late_minutes??0) }}m</td><td>{{ (int)($item->early_leave_minutes??0) }}m</td><td><span class="badge badge-success text-capitalize">{{ str_replace('_',' ',$item->status) }}</span></td></tr>
@empty<tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat absensi.</td></tr>@endforelse
</tbody></table></div></div>
@endif
</div>
@endsection

@section('js')
@if (!empty($attendance['employee']))
<script>
(function(){
    const csrf=@json((new CsrfGuard())->token()),qrAction=@json($qrAction);
    const message=document.getElementById('attendanceMessage'),video=document.getElementById('attendanceCamera'),canvas=document.getElementById('attendanceCanvas'),preview=document.getElementById('attendancePreview');
    const cameraButton=document.getElementById('cameraButton'),captureButton=document.getElementById('capturePhotoButton'),retakeButton=document.getElementById('retakePhotoButton'),cameraStatus=document.getElementById('cameraStatus'),cameraError=document.getElementById('cameraError');
    const locationStatus=document.getElementById('locationStatus'),locationBadge=document.getElementById('locationBadge'),locationRetry=document.getElementById('locationRetryButton');
    let cameraStream=null,cameraReady=false,capturedPhotoFile=null,capturedPhotoUrl='',locationData=null;
    const checkIn=document.getElementById('checkInButton'),checkOut=document.getElementById('checkOutButton');

    function deviceId(){let id=localStorage.getItem('hrd_device_id');if(!id){id=(window.crypto&&crypto.randomUUID)?crypto.randomUUID():String(Date.now())+'-'+Math.random();localStorage.setItem('hrd_device_id',id);}return id;}
    function setMessage(type,text){message.className='alert alert-'+type;message.textContent=text;}
    function stopCamera(){if(cameraStream){cameraStream.getTracks().forEach(track=>track.stop());cameraStream=null;}if(video)video.srcObject=null;}
    function setCameraError(text){cameraReady=false;captureButton.disabled=true;cameraStatus.innerHTML='<i class="fas fa-camera-slash mr-1"></i>Kamera belum siap.';cameraError.textContent=text;cameraError.classList.remove('d-none');cameraButton.innerHTML='<i class="fas fa-redo mr-1"></i>Coba Lagi Kamera';}
    async function startCamera(){
        if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia){setCameraError('Browser ini tidak mendukung kamera. Gunakan browser modern melalui HTTPS.');return;}
        stopCamera();cameraReady=false;captureButton.disabled=true;cameraError.classList.add('d-none');cameraButton.disabled=true;cameraStatus.innerHTML='<i class="fas fa-spinner fa-spin mr-1"></i>Meminta akses kamera...';
        try{
            cameraStream=await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'user'},width:{ideal:720},height:{ideal:720}},audio:false});
            video.srcObject=cameraStream;
            await new Promise(resolve=>{if(video.readyState>=2)return resolve();video.addEventListener('loadeddata',resolve,{once:true});});
            await video.play();cameraReady=video.videoWidth>0&&video.videoHeight>0;
            if(!cameraReady)throw new Error('Kamera belum mengirim gambar.');
            cameraStatus.innerHTML='<i class="fas fa-check-circle text-success mr-1"></i>Kamera siap. Ambil foto saat wajah terlihat jelas.';cameraButton.innerHTML='<i class="fas fa-sync mr-1"></i>Muat Ulang Kamera';captureButton.disabled=false;
        }catch(error){stopCamera();setCameraError('Kamera tidak bisa dibuka. Izinkan akses kamera lalu coba lagi.');}
        finally{cameraButton.disabled=false;updateSubmitState();}
    }
    function capturePhoto(){
        if(!cameraReady)return;canvas.width=video.videoWidth;canvas.height=video.videoHeight;canvas.getContext('2d').drawImage(video,0,0,canvas.width,canvas.height);
        canvas.toBlob(function(blob){if(!blob){setMessage('danger','Foto tidak berhasil dibuat. Silakan ulangi.');return;}capturedPhotoFile=new File([blob],'absensi-'+Date.now()+'.jpg',{type:'image/jpeg'});if(capturedPhotoUrl)URL.revokeObjectURL(capturedPhotoUrl);capturedPhotoUrl=URL.createObjectURL(capturedPhotoFile);preview.src=capturedPhotoUrl;preview.classList.remove('d-none');video.classList.add('d-none');retakeButton.classList.remove('d-none');captureButton.disabled=true;stopCamera();cameraReady=true;cameraStatus.innerHTML='<i class="fas fa-check-circle text-success mr-1"></i>Foto siap digunakan.';updateSubmitState();},'image/jpeg',0.92);
    }
    function retakePhoto(){capturedPhotoFile=null;if(capturedPhotoUrl){URL.revokeObjectURL(capturedPhotoUrl);capturedPhotoUrl='';}preview.removeAttribute('src');preview.classList.add('d-none');video.classList.remove('d-none');retakeButton.classList.add('d-none');startCamera();}
    function requestLocation(){
        locationData=null;locationRetry.classList.add('d-none');locationBadge.className='badge badge-warning';locationBadge.textContent='Meminta akses...';locationStatus.innerHTML='<i class="fas fa-spinner fa-spin mr-1"></i>Meminta lokasi perangkat dengan akurasi tinggi...';
        if(!navigator.geolocation){locationBadge.className='badge badge-danger';locationBadge.textContent='Tidak didukung';locationStatus.textContent='Browser ini tidak mendukung lokasi. Absensi tidak dapat dilanjutkan.';locationRetry.classList.remove('d-none');updateSubmitState();return;}
        navigator.geolocation.getCurrentPosition(function(position){locationData={latitude:position.coords.latitude,longitude:position.coords.longitude,accuracy:position.coords.accuracy};locationBadge.className='badge badge-success';locationBadge.textContent='Siap';locationStatus.innerHTML='<i class="fas fa-check-circle text-success mr-1"></i>Lokasi berhasil diperoleh. Akurasi ±'+Math.round(position.coords.accuracy||0)+' meter.';updateSubmitState();},function(){locationBadge.className='badge badge-danger';locationBadge.textContent='Wajib diizinkan';locationStatus.textContent='Lokasi tidak tersedia. Izinkan akses lokasi pada browser lalu tekan Coba Lagi.';locationRetry.classList.remove('d-none');updateSubmitState();},{enableHighAccuracy:true,timeout:15000,maximumAge:0});
    }
    function updateSubmitState(){const ready=!!(capturedPhotoFile&&locationData);[checkIn,checkOut].forEach(button=>{if(button&&button.dataset.busy!=='1')button.disabled=button.dataset.businessDisabled==='1'||!ready;});}
    function blobToDataUrl(blob){return new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=reject;reader.readAsDataURL(blob);});}
    async function submitAttendance(route,eventName,button){
        if(!capturedPhotoFile){setMessage('danger','Ambil foto menggunakan webcam terlebih dahulu sebelum '+eventName+'.');return;}
        if(!locationData){setMessage('danger','Lokasi wajib diperoleh sebelum '+eventName+'. Izinkan akses lokasi lalu coba lagi.');return;}
        button.dataset.busy='1';button.disabled=true;const original=button.innerHTML;button.textContent='Mencatat...';setMessage('info','Memeriksa foto, lokasi, dan waktu server...');
        try{const form=new FormData();form.append('_hrd_csrf',csrf);if(qrAction)form.append('qr_action',qrAction);form.append('photo_data',await blobToDataUrl(capturedPhotoFile));form.append('latitude',locationData.latitude);form.append('longitude',locationData.longitude);form.append('accuracy',locationData.accuracy||'');form.append('device_at',new Date().toISOString());form.append('device_id',deviceId());const response=await fetch(route,{method:'POST',body:form,headers:{Accept:'application/json'}}),payload=await response.json();if(!response.ok||!payload.status)throw new Error(payload.message||'Absensi belum dapat dicatat.');setMessage('success',payload.message||'Absensi berhasil dicatat.');window.setTimeout(()=>window.location.href='HRD-Absensi',700);}catch(error){setMessage('danger',error.message||'Absensi belum dapat dicatat.');button.dataset.busy='0';button.innerHTML=original;updateSubmitState();}
    }
    if(cameraButton)cameraButton.addEventListener('click',startCamera);if(captureButton)captureButton.addEventListener('click',capturePhoto);if(retakeButton)retakeButton.addEventListener('click',retakePhoto);if(locationRetry)locationRetry.addEventListener('click',requestLocation);if(checkIn){checkIn.dataset.businessDisabled=checkIn.disabled?'1':'0';checkIn.addEventListener('click',()=>submitAttendance('HRD-Absensi-CheckIn','absen masuk',checkIn));}if(checkOut){checkOut.dataset.businessDisabled=checkOut.disabled?'1':'0';checkOut.addEventListener('click',()=>submitAttendance('HRD-Absensi-CheckOut','absen pulang',checkOut));}
    window.addEventListener('pagehide',()=>{stopCamera();if(capturedPhotoUrl)URL.revokeObjectURL(capturedPhotoUrl);});
    startCamera();requestLocation();updateSubmitState();
})();
</script>
@endif
@endsection
