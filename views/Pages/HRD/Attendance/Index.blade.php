@php
use app\HRD\Support\CsrfGuard;
$viaQr = ($Request->via ?? '') === 'qr';
$csrf = (new CsrfGuard())->token();
@endphp
@extends('Layout.html')

@section('css')
<style>
    .attendance-camera-frame {
        width: 100%;
        max-width: 520px;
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

    #attendanceCaptureButton:disabled {
        cursor: not-allowed;
        filter: saturate(.65);
        opacity: .58;
    }

    @media (max-width: 767.98px) {
        .attendance-secondary { display: none !important; }
        .attendance-mobile-home { min-height: 44px; }
        .attendance-camera-frame { max-width: none; }
    }
</style>
@endsection

@section('isi')
<div class="kj-page hrd-employee-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <span class="text-uppercase text-info small font-weight-bold">Employee Self Service</span>
            <h2 class="mb-1">Absensi Saya</h2>
            <p class="text-muted mb-0">Waktu server Asia/Jakarta adalah waktu resmi.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-2" style="gap:.5rem;">
            <a href="HRD-Dashboard" class="btn btn-outline-secondary btn-sm d-md-none attendance-mobile-home">
                <i class="fas fa-home mr-1" aria-hidden="true"></i>Beranda
            </a>
            <a href="HRD-Guide-Detail?key=hrd-attendance" class="btn btn-sm btn-light border">
                <i class="fas fa-book-open mr-1" aria-hidden="true"></i>Panduan Absensi
            </a>
            @if ($canManageAttendance ?? false)
                <a href="HRD-Absensi-QR" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info">
                    <i class="fas fa-qrcode mr-1" aria-hidden="true"></i>Cetak QR
                </a>
            @endif
            <span class="badge badge-light border px-3 py-2">
                <i class="fas fa-server text-info mr-1" aria-hidden="true"></i>
                <span id="attendanceServerTime">{{ $attendance['server_now'] ?? date('Y-m-d H:i:s') }}</span>
            </span>
        </div>
    </div>

    @if (empty($attendance['Employee']) && empty($attendance['employee']))
        <div class="alert alert-warning" role="status">
            <strong>Profil karyawan aktif belum tersedia.</strong><br>
            Hubungi admin HRD untuk melengkapi status dan profil kerja.
        </div>
    @else
        @php
            $today = $attendance['today'] ?? null;
            $schedule = $attendance['schedule'] ?? null;
            $monthly = $attendance['monthly'] ?? null;
            $nextAction = $attendance['next_action'] ?? null;
            $actionLabel = $nextAction === 'check_in' ? 'Absen Masuk' : ($nextAction === 'check_out' ? 'Absen Pulang' : 'Selesai');
        @endphp

        <div id="attendanceMessage" class="alert d-none" role="alert" aria-live="polite"></div>
        <div class="row">
            <div class="col-lg-7 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <strong id="attendanceActionHeading">{{ $actionLabel }}</strong>
                        <span class="text-muted">{{ date('d M Y') }}</span>
                    </div>
                    <div class="card-body">
                        <div class="row text-center mb-4">
                            <div class="col-6 border-right">
                                <div class="text-muted small text-uppercase">Masuk</div>
                                <div id="attendanceTodayCheckIn" class="h4 mb-0">{{ !empty($today->check_in_at) ? date('H:i:s', strtotime($today->check_in_at)) : '--:--:--' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted small text-uppercase">Pulang</div>
                                <div id="attendanceTodayCheckOut" class="h4 mb-0">{{ !empty($today->check_out_at) ? date('H:i:s', strtotime($today->check_out_at)) : '--:--:--' }}</div>
                            </div>
                        </div>

                        @if ($nextAction === 'complete')
                            <div id="attendanceCompletedPanel" class="alert alert-success mb-0" role="status">
                                <i class="fas fa-check-circle mr-2" aria-hidden="true"></i>
                                Absensi untuk giliran kerja ini sudah lengkap.
                            </div>
                        @elseif (in_array($nextAction, ['check_in', 'check_out'], true))
                            <div id="attendanceCapturePanel">
                                <div class="form-group mb-3">
                                    <label for="attendanceCamera" class="font-weight-bold d-block">Foto webcam bukti absensi <span class="text-danger">*</span></label>
                                    <div class="attendance-camera-frame border rounded bg-dark text-center p-2 position-relative">
                                        <video id="attendanceCamera" class="rounded" autoplay playsinline muted aria-label="Pratinjau kamera untuk foto absensi"></video>
                                        <canvas id="attendanceCanvas" class="d-none"></canvas>
                                        <img id="attendancePreview" class="d-none rounded" alt="Foto bukti absensi yang sedang dikirim">
                                    </div>
                                    <div id="cameraStatus" class="small text-muted mt-2" aria-live="polite">
                                        <i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i>Menyiapkan kamera...
                                    </div>
                                    <div id="cameraError" class="small text-danger d-none mt-1" role="alert"></div>
                                    <button type="button" id="cameraRetryButton" class="btn btn-outline-secondary btn-sm mt-2 d-none">
                                        <i class="fas fa-redo mr-1" aria-hidden="true"></i>Coba lagi kamera
                                    </button>
                                    <small class="text-muted d-block mt-2">Foto diambil dari kamera dan disimpan sebagai bukti audit.</small>
                                </div>

                                <div class="border rounded p-3 mb-3" id="locationPanel">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong><i class="fas fa-map-marker-alt text-danger mr-1" aria-hidden="true"></i>Lokasi perangkat <span class="text-danger">*</span></strong>
                                        <span id="locationBadge" class="badge badge-warning">Meminta akses...</span>
                                    </div>
                                    <div id="locationStatus" class="small text-muted mt-2" aria-live="polite">GPS sedang diminta dan akan diperiksa server.</div>
                                    <button type="button" id="locationRetryButton" class="btn btn-outline-secondary btn-sm mt-2 d-none">
                                        <i class="fas fa-location-arrow mr-1" aria-hidden="true"></i>Coba lagi lokasi
                                    </button>
                                    <small class="text-muted d-block mt-2">
                                        GPS selalu dicatat; lokasi dengan akurasi kasar tetap digunakan. Pemeriksaan radius mengikuti pengaturan HRD.
                                        @if (!empty($schedule->geofence_radius_meter))
                                            Titik kerja: {{ $schedule->location_name ?? 'lokasi kerja' }} ({{ (int) $schedule->geofence_radius_meter }} meter).
                                        @endif
                                    </small>
                                </div>

                                <button type="button" id="attendanceCaptureButton" class="btn btn-success btn-lg btn-block" disabled>
                                    <i class="fas fa-camera-retro mr-2" aria-hidden="true"></i>Ambil Foto &amp; {{ $actionLabel }}
                                </button>
                                <button type="button" id="attendanceRetryButton" class="btn btn-outline-secondary btn-block mt-2 d-none">
                                    Coba lagi setelah memeriksa status
                                </button>
                                <small class="text-muted d-block text-center mt-2">Foto akan langsung dikirim setelah Anda mengambilnya.</small>
                            </div>
                            <div id="attendanceVisitResult" class="alert d-none mt-3" role="status" aria-live="polite"></div>
                        @else
                            <div class="alert alert-warning mb-0" role="status">
                                Status aksi absensi belum dapat ditentukan. Muat ulang halaman atau hubungi admin HRD.
                            </div>
                        @endif

                        <div class="attendance-secondary bg-light rounded p-3 mt-4">
                            <div class="d-flex justify-content-between"><span>Nama jadwal</span><strong>{{ $schedule->name ?? 'Jadwal belum ditetapkan' }}</strong></div>
                            <div class="d-flex justify-content-between mt-2"><span>Jam kerja</span><strong>{{ !empty($schedule) ? substr($schedule->start_time, 0, 5) . '–' . substr($schedule->end_time, 0, 5) : '-' }}</strong></div>
                            <div class="d-flex justify-content-between mt-2"><span>Toleransi / istirahat</span><strong>{{ (int) ($schedule->tolerance_minutes ?? 0) }} / {{ (int) ($schedule->break_minutes ?? 0) }} menit</strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 mb-4 attendance-secondary">
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-white"><strong>Ringkasan Hari Ini</strong></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2"><span>Jam efektif</span><strong>{{ floor(($today->effective_work_minutes ?? $today->work_minutes ?? 0) / 60) }}j {{ ($today->effective_work_minutes ?? $today->work_minutes ?? 0) % 60 }}m</strong></div>
                        <div class="d-flex justify-content-between mb-2"><span>Terlambat</span><strong class="{{ ($today->late_minutes ?? 0) > 0 ? 'text-danger' : '' }}">{{ (int) ($today->late_minutes ?? 0) }} menit</strong></div>
                        <div class="d-flex justify-content-between mb-2"><span>Pulang cepat</span><strong>{{ (int) ($today->early_leave_minutes ?? 0) }} menit</strong></div>
                        <div class="d-flex justify-content-between"><span>Bukti lembur</span><strong>{{ (int) ($today->overtime_evidence_minutes ?? 0) }} menit</strong></div>
                        <small class="text-muted d-block mt-3">Bukti lembur belum masuk payroll sebelum approval.</small>
                    </div>
                </div>
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white"><strong>Bulan Ini</strong></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2"><span>Hari hadir</span><strong data-attendance-monthly-days>{{ (int) ($monthly->attendance_days ?? 0) }}</strong></div>
                        <div class="d-flex justify-content-between mb-2"><span>Total jam efektif</span><strong data-attendance-monthly-hours>{{ floor(($monthly->work_minutes ?? 0) / 60) }}j {{ ($monthly->work_minutes ?? 0) % 60 }}m</strong></div>
                        <div class="d-flex justify-content-between"><span>Total terlambat</span><strong>{{ (int) ($monthly->late_minutes ?? 0) }} menit</strong></div>
                    </div>
                </div>
            </div>
        </div>

        <div id="attendanceHistoryPanel" class="card shadow-sm border-0 attendance-secondary">
            <div class="card-header bg-white"><strong>Riwayat Absensi</strong></div>
            <div class="table-responsive">
                <table id="attendanceHistoryTable" class="table table-hover mb-0 w-100 tb2 js-hrd-datatable">
                    <thead class="thead-light"><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Jam efektif</th><th>Terlambat</th><th>Pulang cepat</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse (($attendance['history'] ?? []) as $item)
                        <tr>
                            <td>{{ date('d M Y', strtotime($item->work_date)) }}</td>
                            <td>{{ $item->check_in_at ? date('H:i:s', strtotime($item->check_in_at)) : '-' }}</td>
                            <td>{{ $item->check_out_at ? date('H:i:s', strtotime($item->check_out_at)) : '-' }}</td>
                            <td>{{ floor(($item->effective_work_minutes ?? $item->work_minutes) / 60) }}j {{ ($item->effective_work_minutes ?? $item->work_minutes) % 60 }}m</td>
                            <td>{{ (int) ($item->late_minutes ?? 0) }}m</td>
                            <td>{{ (int) ($item->early_leave_minutes ?? 0) }}m</td>
                            <td><span class="badge badge-success text-capitalize">{{ str_replace('_', ' ', $item->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat absensi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@section('js')
@if (!empty($attendance['Employee']) || !empty($attendance['employee']))
<script>
(function () {
    const csrf = @json($csrf);
    const viaQr = @json($viaQr);
    const initialAction = @json($attendance['next_action'] ?? null);
    const message = document.getElementById('attendanceMessage');
    const flowPanel = document.getElementById('attendanceCapturePanel');
    const video = document.getElementById('attendanceCamera');
    const canvas = document.getElementById('attendanceCanvas');
    const preview = document.getElementById('attendancePreview');
    const cameraStatus = document.getElementById('cameraStatus');
    const cameraError = document.getElementById('cameraError');
    const cameraRetry = document.getElementById('cameraRetryButton');
    const captureButton = document.getElementById('attendanceCaptureButton');
    const retryButton = document.getElementById('attendanceRetryButton');
    const locationStatus = document.getElementById('locationStatus');
    const locationBadge = document.getElementById('locationBadge');
    const locationRetry = document.getElementById('locationRetryButton');
    const visitResult = document.getElementById('attendanceVisitResult');
    let nextAction = initialAction;
    let cameraStream = null;
    let cameraReady = false;
    let locationData = null;
    let locationVerified = false;
    let submitting = false;
    let submittedThisVisit = false;
    let capturedPhotoUrl = '';
    let actionThatFailed = null;

    function setMessage(type, text) {
        message.className = 'alert alert-' + type;
        message.textContent = text;
    }

    function stopCamera() {
        if (cameraStream) {
            cameraStream.getTracks().forEach(track => track.stop());
            cameraStream = null;
        }
        if (video) video.srcObject = null;
        cameraReady = false;
    }

    function deviceId() {
        let id = localStorage.getItem('hrd_device_id');
        if (!id) {
            id = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + '-' + Math.random();
            localStorage.setItem('hrd_device_id', id);
        }
        return id;
    }

    function updateCaptureState() {
        if (!captureButton || submitting || submittedThisVisit) return;
        captureButton.disabled = !(cameraReady && locationVerified && locationData && ['check_in', 'check_out'].includes(nextAction));
    }

    function applyNextAction(action) {
        nextAction = action;
        const heading = document.getElementById('attendanceActionHeading');
        const label = action === 'check_in' ? 'Absen Masuk' : (action === 'check_out' ? 'Absen Pulang' : 'Selesai');
        if (heading) heading.textContent = label;
        if (captureButton) captureButton.innerHTML = '<i class="fas fa-camera-retro mr-2" aria-hidden="true"></i>Ambil Foto &amp; ' + label;
        if (action === 'complete') {
            stopCamera();
            if (flowPanel) flowPanel.classList.add('d-none');
            const completedPanel = document.getElementById('attendanceCompletedPanel');
            if (completedPanel) {
                completedPanel.classList.remove('d-none');
            } else if (visitResult && !submittedThisVisit) {
                visitResult.className = 'alert alert-success mt-3';
                visitResult.textContent = 'Absensi untuk giliran kerja ini sudah lengkap.';
                visitResult.classList.remove('d-none');
            }
        }
        updateCaptureState();
    }

    async function startCamera() {
        if (!video || !captureButton || submittedThisVisit || !['check_in', 'check_out'].includes(nextAction)) return;
        cameraRetry.classList.add('d-none');
        cameraError.classList.add('d-none');
        cameraStatus.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i>Meminta akses kamera...';
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            cameraReady = false;
            cameraStatus.textContent = 'Kamera tidak didukung. Gunakan browser modern melalui HTTPS.';
            cameraError.classList.remove('d-none');
            cameraError.textContent = 'Kamera tidak dapat dibuka pada browser ini.';
            cameraRetry.classList.remove('d-none');
            updateCaptureState();
            return;
        }

        stopCamera();
        try {
            cameraStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'user' }, width: { ideal: 720 }, height: { ideal: 720 } },
                audio: false
            });
            video.srcObject = cameraStream;
            await new Promise(resolve => {
                if (video.readyState >= 2) return resolve();
                video.addEventListener('loadeddata', resolve, { once: true });
            });
            await video.play();
            cameraReady = video.videoWidth > 0 && video.videoHeight > 0;
            if (!cameraReady) throw new Error('Kamera belum mengirim gambar.');
            cameraStatus.innerHTML = '<i class="fas fa-check-circle text-success mr-1" aria-hidden="true"></i>Kamera siap.';
        } catch (error) {
            stopCamera();
            cameraStatus.textContent = 'Kamera belum siap.';
            cameraError.textContent = 'Izinkan akses kamera lalu coba lagi.';
            cameraError.classList.remove('d-none');
            cameraRetry.classList.remove('d-none');
        }
        updateCaptureState();
    }

    async function validateLocation(position) {
        const form = new FormData();
        form.append('_hrd_csrf', csrf);
        form.append('latitude', position.coords.latitude);
        form.append('longitude', position.coords.longitude);
        form.append('accuracy', Number.isFinite(position.coords.accuracy) ? position.coords.accuracy : '');

        const response = await fetch('HRD-Absensi-Location-Check', {
            method: 'POST',
            body: form,
            headers: { Accept: 'application/json' },
            cache: 'no-store'
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || !payload.status || !payload.data?.eligible) {
            const error = new Error(payload.message || 'Lokasi belum memenuhi syarat absensi.');
            error.httpStatus = response.status;
            throw error;
        }

        locationData = {
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
            accuracy: Number.isFinite(position.coords.accuracy) ? position.coords.accuracy : ''
        };
        locationVerified = true;
        applyNextAction(payload.data.next_action);
        locationBadge.className = 'badge badge-success';
        locationBadge.textContent = 'Valid';
        const accuracyText = locationData.accuracy !== ''
            ? ` Akurasi perkiraan ±${Math.round(locationData.accuracy)} meter tetap digunakan.`
            : ' Akurasi tidak tersedia; koordinat lokasi tetap digunakan.';
        const locationMessage = payload.data.location_status === 'distance_check_disabled'
            ? 'GPS terbaca. Pemeriksaan jarak nonaktif; koordinat tetap dicatat.'
            : 'Lokasi terbaca dan lolos pemeriksaan lokasi HRD.';
        locationStatus.textContent = locationMessage + accuracyText;
        locationRetry.classList.add('d-none');
    }

    function requestLocation() {
        locationData = null;
        locationVerified = false;
        locationRetry.classList.add('d-none');
        locationBadge.className = 'badge badge-warning';
        locationBadge.textContent = 'Meminta akses...';
        locationStatus.textContent = 'Meminta GPS dan memeriksa lokasi ke server...';
        updateCaptureState();

        if (!navigator.geolocation) {
            locationBadge.className = 'badge badge-danger';
            locationBadge.textContent = 'Tidak didukung';
            locationStatus.textContent = 'Perangkat atau browser ini tidak mendukung GPS/lokasi, sehingga lokasi tidak dapat terdeteksi. Absensi belum dapat dilanjutkan.';
            locationRetry.classList.remove('d-none');
            return;
        }

        navigator.geolocation.getCurrentPosition(async position => {
            try {
                await validateLocation(position);
                setMessage('info', 'Lokasi siap. Ambil foto untuk mengirim absensi.');
            } catch (error) {
                if (error.httpStatus === 409) {
                    try {
                        const status = await refreshStatus();
                        if (status.next_action === 'complete') {
                            setMessage('success', 'Absensi untuk giliran kerja ini sudah lengkap.');
                            return;
                        }
                    } catch (statusError) {
                        // Tampilkan pesan preflight jika status tidak dapat dibaca ulang.
                    }
                }
                locationBadge.className = 'badge badge-danger';
                locationBadge.textContent = 'Ditolak';
                locationStatus.textContent = error.message || 'Lokasi belum lolos pemeriksaan.';
                locationRetry.classList.remove('d-none');
                locationVerified = false;
                locationData = null;
                setMessage('danger', locationStatus.textContent);
            }
            updateCaptureState();
        }, error => {
            locationBadge.className = 'badge badge-danger';
            if (error?.code === 1) {
                locationBadge.textContent = 'Perlu izin';
                locationStatus.textContent = 'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan browser, lalu coba lagi.';
            } else if (error?.code === 2) {
                locationBadge.textContent = 'GPS tidak terdeteksi';
                locationStatus.textContent = 'Perangkat tidak mendukung atau tidak dapat mendeteksi GPS/lokasi. Aktifkan layanan lokasi lalu coba lagi.';
            } else {
                locationBadge.textContent = 'Lokasi belum terbaca';
                locationStatus.textContent = 'Lokasi belum terdeteksi. Pastikan layanan lokasi perangkat aktif, lalu coba lagi.';
            }
            locationRetry.classList.remove('d-none');
            updateCaptureState();
        }, { enableHighAccuracy: false, timeout: 20000, maximumAge: 0 });
    }

    function blobToDataUrl(blob) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsDataURL(blob);
        });
    }

    async function refreshStatus() {
        const response = await fetch('HRD-Absensi-Api', {
            headers: { Accept: 'application/json' },
            cache: 'no-store'
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || !payload.status) throw new Error(payload.message || 'Status absensi belum dapat diperbarui.');

        const data = payload.data || {};
        const today = data.today || {};
        const checkIn = document.getElementById('attendanceTodayCheckIn');
        const checkOut = document.getElementById('attendanceTodayCheckOut');
        if (checkIn) checkIn.textContent = today.check_in_at ? today.check_in_at.slice(11, 19) : '--:--:--';
        if (checkOut) checkOut.textContent = today.check_out_at ? today.check_out_at.slice(11, 19) : '--:--:--';
        const serverTime = document.getElementById('attendanceServerTime');
        if (serverTime && data.server_now) serverTime.textContent = data.server_now;
        applyNextAction(data.next_action);

        const monthly = data.monthly || {};
        const monthlyDays = document.querySelector('[data-attendance-monthly-days]');
        const monthlyHours = document.querySelector('[data-attendance-monthly-hours]');
        if (monthlyDays) monthlyDays.textContent = String(monthly.attendance_days || 0);
        if (monthlyHours) {
            const minutes = Number(monthly.work_minutes || 0);
            monthlyHours.textContent = Math.floor(minutes / 60) + 'j ' + (minutes % 60) + 'm';
        }
        return data;
    }

    function capturePhoto() {
        if (!cameraReady || !locationVerified || !locationData || submitting || submittedThisVisit) return;
        const scale = Math.min(1, 1280 / Math.max(video.videoWidth, video.videoHeight));
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(async blob => {
            if (!blob) {
                setMessage('danger', 'Foto tidak berhasil dibuat. Coba lagi.');
                return;
            }

            if (capturedPhotoUrl) URL.revokeObjectURL(capturedPhotoUrl);
            capturedPhotoUrl = URL.createObjectURL(blob);
            preview.src = capturedPhotoUrl;
            preview.classList.remove('d-none');
            video.classList.add('d-none');
            stopCamera();
            const photo = new File([blob], 'absensi-' + Date.now() + '.jpg', { type: 'image/jpeg' });
            await submitAttendance(photo);
        }, 'image/jpeg', 0.82);
    }

    async function submitAttendance(photo) {
        const action = nextAction;
        if (!['check_in', 'check_out'].includes(action)) return;
        submitting = true;
        captureButton.disabled = true;
        setMessage('info', 'Menyimpan foto dan absensi...');

        try {
            const form = new FormData();
            form.append('_hrd_csrf', csrf);
            form.append('photo_data', await blobToDataUrl(photo));
            form.append('latitude', locationData.latitude);
            form.append('longitude', locationData.longitude);
            form.append('accuracy', locationData.accuracy);
            form.append('device_at', new Date().toISOString());
            form.append('device_id', deviceId());
            if (viaQr) form.append('qr_source', 'qr');

            const route = action === 'check_in' ? 'HRD-Absensi-CheckIn' : 'HRD-Absensi-CheckOut';
            const response = await fetch(route, {
                method: 'POST',
                body: form,
                headers: { Accept: 'application/json' }
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.status) {
                const error = new Error(payload.message || 'Absensi belum dapat dicatat.');
                error.httpStatus = response.status;
                throw error;
            }

            submittedThisVisit = true;
            setMessage('success', payload.message || 'Absensi berhasil dicatat.');
            flowPanel.classList.add('d-none');
            visitResult.className = 'alert alert-success mt-3';
            visitResult.textContent = action === 'check_in'
                ? 'Absen masuk tersimpan. Buka kembali halaman ini saat akan absen pulang.'
                : 'Absen pulang tersimpan. Terima kasih.';
            visitResult.classList.remove('d-none');
            stopCamera();
            try {
                await refreshStatus();
            } catch (error) {
                visitResult.textContent += ' Status sudah tersimpan, tetapi ringkasan belum diperbarui.';
            }
        } catch (error) {
            submitting = false;
            actionThatFailed = action;
            setMessage('danger', error.message || 'Absensi belum dapat dicatat.');
            let currentStatus = null;
            try {
                currentStatus = await refreshStatus();
            } catch (statusError) {
                setMessage('warning', 'Pengiriman gagal atau belum terkonfirmasi. Muat ulang halaman untuk memeriksa status sebelum mencoba lagi.');
            }
            if (currentStatus && currentStatus.next_action !== action) {
                submittedThisVisit = true;
                flowPanel.classList.add('d-none');
                visitResult.className = 'alert alert-info mt-3';
                visitResult.textContent = 'Status absensi berubah di server. Periksa waktu masuk dan pulang sebelum melanjutkan.';
                visitResult.classList.remove('d-none');
            } else if (currentStatus) {
                retryButton.classList.remove('d-none');
            }
            updateCaptureState();
        }
    }

    async function retryFlow() {
        retryButton.classList.add('d-none');
        const previousAction = actionThatFailed;
        try {
            const status = await refreshStatus();
            if (previousAction && status.next_action !== previousAction) {
                submittedThisVisit = true;
                flowPanel.classList.add('d-none');
                visitResult.className = 'alert alert-info mt-3';
                visitResult.textContent = 'Status absensi berubah di server. Periksa waktu masuk dan pulang sebelum melanjutkan.';
                visitResult.classList.remove('d-none');
                setMessage('info', visitResult.textContent);
                return;
            }
            if (!['check_in', 'check_out'].includes(status.next_action)) {
                setMessage('info', 'Tidak ada aksi absensi yang perlu diulang.');
                return;
            }
        } catch (error) {
            setMessage('warning', 'Status absensi belum dapat diperiksa. Muat ulang halaman sebelum mencoba lagi.');
            return;
        }
        submittedThisVisit = false;
        actionThatFailed = null;
        locationData = null;
        locationVerified = false;
        if (capturedPhotoUrl) URL.revokeObjectURL(capturedPhotoUrl);
        capturedPhotoUrl = '';
        preview.removeAttribute('src');
        preview.classList.add('d-none');
        video.classList.remove('d-none');
        await startCamera();
        requestLocation();
    }

    if (captureButton && ['check_in', 'check_out'].includes(initialAction)) {
        captureButton.addEventListener('click', capturePhoto);
        cameraRetry.addEventListener('click', startCamera);
        locationRetry.addEventListener('click', requestLocation);
        retryButton.addEventListener('click', retryFlow);
        startCamera();
        requestLocation();
        updateCaptureState();
    }

    window.addEventListener('pagehide', () => {
        stopCamera();
        if (capturedPhotoUrl) URL.revokeObjectURL(capturedPhotoUrl);
    });
})();
</script>
@endif
@endsection
