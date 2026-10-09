# Absensi dan Jadwal Kerja

`depends_on: [04-MASTER-KARYAWAN-DAN-ORGANISASI, 05-APPROVAL-AUDIT-DAN-NOTIFIKASI]`

## Hasil akhir

Karyawan dapat check-in/check-out melalui web dengan QR lokasi, GPS, foto kamera, dan metadata perangkat. Sistem menghitung jam kerja, keterlambatan, pulang cepat, serta kandidat lembur secara konsisten dan dapat diaudit.

## Status aktual: vertical slice diperkuat (8 Agustus 2026), integrasi penuh belum selesai

`HRD-Absensi` sudah mendukung selfie wajib dari webcam melalui `getUserMedia`, permintaan lokasi otomatis, metadata GPS/perangkat beserta nilai akurasi yang tersedia, geofence bila lokasi kerja telah dikonfigurasi, jadwal normal 08.00–17.00, toleransi 10 menit, istirahat 60 menit, keterlambatan, pulang cepat, jam efektif, bukti menit lembur, shift lintas tengah malam, riwayat, dan ringkasan bulanan. Admin dapat mencetak QR statis masuk/pulang sesuai brief PDF. Waktu server Asia/Jakarta tetap menjadi sumber resmi.

Pada tahap ini kalkulasi dipisahkan ke `AttendanceCalculator` dan absensi pada hari non-kerja/hari libur ditolak. Revisi 9 Oktober 2026 menghapus ambang akurasi GPS: selama koordinat terbaca, nilai akurasi kasar tetap digunakan dan dicatat; absensi hanya terhalang bila koordinat tidak tersedia atau validasi radius HRD menolak lokasinya. `HRD_MAX_GPS_ACCURACY` tidak lagi digunakan. Yang belum selesai untuk acceptance criteria 07 penuh adalah token QR bertanda tangan/kedaluwarsa, koreksi dan approval, status dari modul Cuti/Izin/Dinas, admin monitor, endpoint bukti foto berizin, retention policy, serta event ke modul Lembur. QR statis saat ini hanya mempermudah membuka halaman; autentikasi dan CSRF tetap diwajibkan.

## Graphify dan konteks

```powershell
graphify query "upload foto Fungsi upload session anggota dashboard form javascript camera GPS pola endpoint" --budget 3500
graphify path "Fungsi" "Controller"
```

Baca upload helper, session/login, kontrak lokasi/shift, workflow event, layout JS, dan pola test endpoint. Jangan menggunakan waktu HP sebagai waktu resmi.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Attendance/**`
- `views/Pages/HRD/Attendance/**`
- `development/tests/HRD/Attendance/**`
- `upload/hrd/attendance/.gitignore` bila sesuai kebijakan upload
- migration `20260810050000`–`20260810069999`

`forbidden_paths`: upload anggota lama, helper global kecuali extension proposal, route/layout pusat, modul Overtime/Payroll.

## Schema

- `hr_attendance_qr_tokens`: location_id, direction (`in`,`out`), token_hash, valid_from/until, revoked_at.
- `hr_attendances`: employee_id, work_date, schedule_id snapshot, check_in_at/out_at, status, work_minutes, late_minutes, early_leave_minutes, overtime_candidate_minutes, calculation_version, locked_at, timestamps; unik employee/work_date kecuali shift lintas hari ditangani service.
- `hr_attendance_logs`: attendance_id, event (`check_in`,`check_out`,`correction`), server_at, device_at nullable, latitude/longitude/accuracy, location_id, distance_meter, device_fingerprint aman, photo_path, source, actor_id, metadata JSON aman; append-only.
- `hr_attendance_corrections`: attendance_id, requested values/reason, approval_request_id, status, applied_at.

Foto tidak disimpan sebagai blob. Retention/path harus dapat dikonfigurasi dan akses file melalui endpoint berizin, bukan URL publik langsung.

## Perhitungan

Buat `AttendanceCalculator` murni dengan input schedule snapshot, hari libur, check-in/out, tolerance, dan break. Output minutes, bukan float jam.

- Waktu resmi: `server_at` Asia/Jakarta.
- Jam efektif = rentang masuk/pulang dikurangi break yang berlaku, tidak negatif.
- Terlambat setelah toleransi; pulang cepat dibanding schedule.
- Kandidat lembur hanya informasi untuk modul `09`, tidak menjadi uang/gaji.
- Shift lintas tengah malam menentukan `work_date` dari awal shift, bukan tanggal checkout.
- Status: `present`, `permission`, `sick`, `leave`, `absent`, `business_trip`, `wfh`, `holiday`; sumber status non-presence melalui contract event/query modul terkait.

## Endpoint dan UI

- Buka halaman/QR → kamera dan GPS diminta otomatis → ambil foto webcam → submit sekali.
- Endpoint check-in/out, today status, history, correction request, admin monitor.
- Permission: `hrd.attendance.self`, `hrd.attendance.view`, `hrd.attendance.manage`, `hrd.attendance.correct`, `hrd.attendance.photo`.
- QR harus signed/acak, bertanggal kedaluwarsa, terikat lokasi dan arah. Jangan memakai QR statis berisi URL aksi tanpa token.
- Route memakai prefix `HRD-Attendance-*`. Event: `hr.attendance.checked_in`, `hr.attendance.checked_out`, `hr.attendance.recalculated`, dan `hr.attendance.correction.approved`; payload menyertakan attendance/employee ID, work date, dan menit hasil, bukan foto.

## Langkah implementasi

1. Implementasikan migration, fixed clock, schedule resolver, dan calculator murni.
2. Buat QR/geofence/photo service serta storage endpoint berizin.
3. Implementasikan transactional check-in/out dan append-only log.
4. Tambahkan correction request melalui Workflow contract dan status query untuk modul lain.
5. Buat manifest, halaman employee/admin, lalu uji browser mobile dan failure state.

## Kegagalan dan keamanan

- Tolak double check-in/out, token expired/revoked, lokasi tidak tersedia, lokasi di luar geofence, accuracy di atas batas konfigurasi, foto/MIME invalid, employee tidak aktif, atau tidak punya assignment.
- Kegagalan GPS/kamera menampilkan alasan dan jalur “Ajukan Koreksi”, bukan diam-diam menerima.
- Simpan IP/user agent seperlunya, hash fingerprint, dan jangan mengklaim face recognition.
- Lock record saat check-out/koreksi untuk mencegah race.

## Acceptance criteria

- Skenario normal, terlambat, pulang cepat, holiday, WFH, shift lintas hari, dan missing checkout dihitung benar.
- Client clock palsu tidak mengubah waktu resmi.
- QR/GPS/foto invalid ditolak dengan pesan ramah.
- Correction yang disetujui membuat audit/log baru; log awal tidak ditimpa.
- Candidate overtime tersedia lewat DTO/event untuk `09`, tidak masuk Payroll langsung.

## Verifikasi dan handoff

Jalankan migration `up/down/up`, unit test calculator dengan fixed clock, endpoint/security test, lint, dan `graphify update .`. Handoff menyertakan formula contoh 07.55–17.15 dengan break satu jam, contract kandidat lembur, serta kebutuhan konfigurasi geofence/retention.
