# Handoff — Fixture Karyawan HRIS Lengkap

```text
task: UAT-COMPLETE-EMPLOYEE-20261009
status: PARTIAL
scope: Satu karyawan sintetis lintas modul pada deployment lokal; testing_db dan production tidak digunakan.
files_changed:
  - development/scripts/uat/ProvisionCompleteEmployeeFixture.php
  - development/Rencana/HANDOFF-20261009-UAT-COMPLETE-EMPLOYEE.md
database: Provisioning berhasil dalam satu transaksi. Backup lokal penuh dibuat dan diverifikasi di luar repository. Script memakai mode dry-run sebagai default, meminta confirm token untuk apply, menolak testing_db/production/host remote, dan tidak menimpa record yang sudah ada.
fixture: UAT-COMPLETE-EMPLOYEE; satu akun dan profil HRIS aktif non-anggota. Kredensial acak disimpan di file privat di luar repository; password tidak dicetak atau dicatat pada handoff.
data:
  - Profil personal sintetis, nomor pekerja terpisah dari employee_number, kontak darurat, data payroll/identitas dummy.
  - Master organisasi berlabel UAT, satu assignment, jadwal Senin-Jumat, lokasi GPS sintetis, dan satu hari libur khusus lokasi tersebut.
  - 7 assignment komponen gaji, termasuk BPJS/Jamsostek potongan karyawan yang ditandai gross-up.
  - 20 hari absensi September dengan 40 log GPS; keterlambatan dan pulang cepat tercatat. Tidak dibuat foto wajah sintetis.
  - 1 cuti disetujui dan 1 menunggu; 1 SPKL disetujui dan 1 menunggu; 1 perjalanan dinas dengan settlement terverifikasi dan 3 baris biaya.
  - 1 surat keterangan PDF sintetis tersimpan privat.
  - Payroll periode September berisi 8 detail dan 2 snapshot dalam status draft. Tidak ada finalisasi atau slip final.
verification: PASS — PHP lint, dry-run, provisioning apply, dan pemeriksaan integritas read-only untuk relasi, status, GPS, PDF privat, kredensial, serta guard payroll final. Tidak dijalankan PHPUnit suite. Browser visual berjalan parsial; rincian di bawah.
graphify: Query `development UAT fixture script generate one complete synthetic HRIS employee including personal profile compensation attendance overtime business travel organization holidays leave payroll and related workflows`; `graphify update .` PASS: 9780 nodes, 16962 edges, 732 communities. Peringatan yang tetap muncul: parser `EmployeeDocumentService.php` line 313; 22 symbols extracted. Community labels berubah; `graphify label` tidak dijalankan.
browser: PARTIAL — deployment lokal; login Karyawan, Admin, Bendahara, dan Ketua memakai akun sintetis / `Login as` UAT. Tidak ada absensi, approval, koreksi, unggah, atau perubahan payroll yang dikirim.
risiko: Payroll hanya projection/draft UAT; PPh21 tidak dihitung dalam fixture, payroll finalization tetap nonaktif, dan slip final tidak dibuat. Unduhan privat tampil pada daftar tetapi endpoint unduh mengembalikan HTTP 204 untuk Karyawan maupun Admin. Switch radius global ditemukan nonaktif; GPS/foto tetap diwajibkan. Filter tanggal Admin belum terverifikasi.
next: Investigasi respons unduh dokumen; ulangi filter absensi dengan input tanggal valid; lanjutkan jalur upload, IDOR terhadap dokumen pegawai lain bila tersedia, persistence negatif, dan UAT lintas-role lama. Pertahankan fixture serta audit/history; jangan menganggap handoff HRIS selesai.
agy: not used — temporary direct-execution policy.
```

## UAT visual lintas role — 2026-10-09

Scope: `UAT-COMPLETE-EMPLOYEE-20261009`, deployment `http://localhost/2024/panel.koperasi-ppt.com`; `testing_db` tidak digunakan. Sesi Admin tersimpan sudah kedaluwarsa dan diperbarui dari akun demo. Login karyawan memakai kredensial sintetis di luar repository. Bendahara dan Ketua diuji lewat `Login as` Admin; dialog OTP-bypass hanya digunakan pada akun UAT.

Hasil per role:

- **Karyawan:** Login biasa merespons `POST ProsesLogin 200` dan menuju `HRD-Dashboard`. Profil menampilkan data personal sendiri dan ringkasan pekerjaan; formulir profil tidak memuat payroll atau identitas sensitif. Beranda menampilkan ringkasan absensi, cuti, lembur, dinas, dan notifikasi. Riwayat cuti memuat satu disetujui dan satu menunggu; lembur memuat satu disetujui dan satu menunggu; perjalanan dinas menampilkan settlement terverifikasi beserta tiga biaya. Slip Saya menampilkan “Belum ada slip final”, sesuai status payroll draft.
- **Alur QR Karyawan:** Sesi baru membuka `HRD-Absensi`, diarahkan ke Login, lalu setelah login `POST ProsesLogin 200` kembali ke `HRD-Absensi` (GET `200`). Refresh tetap pada route absensi. Riwayat absensi September menampilkan 20 data. Tidak ada POST absensi/foto; kamera tidak siap pada browser uji dan tombol absen tetap disabled.
- **Admin:** Daftar memuat profil fixture. Halaman Dokumen Karyawan menampilkan satu dokumen aktif yang ditujukan untuk karyawan fixture. Payroll tetap berlabel draft/review dan finalisasi/transfer nonaktif. Di Manajemen Absensi, switch radius global tampak unchecked; penjelasan UI menyatakan GPS/foto tetap wajib dan hanya pemeriksaan jarak yang dilewati.
- **Bendahara:** Payroll Review merespons `200` dan menampilkan periode draft UAT serta ringkasan satu karyawan. Tombol “Kirim ke approval” dan “Usul koreksi” tidak digunakan. Akses langsung ke halaman administrasi dokumen ditolak `403`.
- **Ketua:** Inbox Approval merespons `200` dan menampilkan dua pengajuan lain yang menunggu tindakan; draft payroll UAT belum diajukan, sehingga tidak muncul di inbox. Akses langsung ke `HRD-Payroll` ditolak `403` dengan pesan izin, tanpa isi payroll.

Jalur negatif dan keterbatasan:

- Unduh dokumen dipilih dari tautan UI oleh Karyawan dan Admin; kedua request GET endpoint unduh tercatat `204`. Perintah browser untuk menyimpan file juga timeout. File privat **belum terbukti dapat diunduh**; akses lintas-karyawan belum dapat diuji karena hanya ada satu dokumen.
- Filter tanggal absensi Admin tidak disimpulkan lulus: pengisian `input[type=date]` melalui CLI browser mengosongkan nilai dan menghasilkan route dengan `from`/`to` kosong serta halaman gagal. Route awal dibuka kembali; tidak ada perubahan data.
- Form profil tidak disimpan. Tidak ada upload, approval, perubahan status, pembuatan payroll, finalisasi, ataupun pencatatan absensi. Kamera dan GPS tidak diberi izin, sehingga pengiriman foto absensi belum diuji.
- Pada profil mobile `390×844`, lebar dokumen/body tetap 390 px tanpa horizontal overflow. Screenshot absensi mobile memperlihatkan kartu webcam; kontrol GPS/submit berada lebih bawah dan perlu scroll. Tidak ada page errors; console hanya menampilkan warning Moment/Vue development.

Request/state/persistence ringkas: GET profil, unduhan, slip, cuti, lembur, perjalanan dinas, payroll review, dan inbox berhasil dimuat sesuai role; route Admin dokumen ditolak untuk Karyawan/Bendahara, dan route Payroll ditolak untuk Ketua. Refresh sesudah alur QR tetap pada `HRD-Absensi`. Tidak ada data bisnis yang diubah selama pemeriksaan.

Screenshot lokal (development only):

- `development/tests/browser/artifacts/uat-complete-worker-profile-desktop.png`
- `development/tests/browser/artifacts/uat-complete-worker-profile-390.png`
- `development/tests/browser/artifacts/uat-complete-worker-dashboard-390.png`
- `development/tests/browser/artifacts/uat-complete-worker-attendance-390.png`
- `development/tests/browser/artifacts/uat-complete-worker-slips-390.png`
- `development/tests/browser/artifacts/uat-complete-worker-leave-390.png`
- `development/tests/browser/artifacts/uat-complete-admin-employees-desktop.png`
- `development/tests/browser/artifacts/uat-complete-admin-attendance-desktop.png`
- `development/tests/browser/artifacts/uat-complete-bendahara-payroll-review-desktop.png`
- `development/tests/browser/artifacts/uat-complete-qr-attendance-390.png`

Status keseluruhan tetap `PARTIAL`: unduhan gagal, jalur absensi kamera/GPS tidak dijalankan, IDOR antar-dokumen belum dapat dibuktikan, dan UAT negatif/persistence lintas-role lama masih tertunda.

## Update — GPS kasar pada absensi (2026-10-09)

```text
task: ATTENDANCE-COARSE-GPS-20261009
status: PARTIAL
scope: Deployment lokal http://localhost/2024/panel.koperasi-ppt.com, browser scope UAT-COARSE-GPS-20261009, session agent-browser kjppt-admin; testing_db dan production tidak digunakan.
files_changed: [app/HRD/Modules/Attendance/Services/AttendanceService.php, views/Pages/HRD/Attendance/Index.blade.php, development/Rencana/07-ABSENSI-DAN-JADWAL-KERJA.md, development/Rencana/HANDOFF-20261009-UAT-COMPLETE-EMPLOYEE.md]
tests: PHP lint AttendanceService PASS; git diff --check pada file scoped PASS (hanya peringatan line ending CRLF/LF). PHPUnit tidak dijalankan; browser memverifikasi jalur lokasi.
graphify: Query menemukan AttendanceService.validateAccuracy, validateGeofence, dan AttendanceServiceTest. `graphify update .` PASS: 9766 nodes, 16916 edges, 737 communities; warning parser yang sudah ada pada EmployeeDocumentService.php line 313. Community labels berubah; `graphify label` tidak dijalankan.
browser: Precondition state Admin tersimpan membuka HRD-Absensi dalam konteks karyawan UAT (navigasi menampilkan tombol Kembali ke Admin). Action: tombol Coba lagi lokasi dengan mock Geolocation API mengirim koordinat (0,0), accuracy 2500 m. Response POST HRD-Absensi-Location-Check 200, content-type application/json; charset=utf-8. Switch radius global saat ini nonaktif, status distance_check_disabled. Feedback: lokasi Valid, akurasi perkiraan ±2500 meter tetap digunakan. State: lokasi terverifikasi, tombol foto tetap disabled karena kamera browser uji belum siap. Tidak ada request CheckIn/CheckOut, foto, atau data absensi baru. Negative: POSITION_UNAVAILABLE menampilkan GPS tidak terdeteksi; Geolocation API undefined menampilkan Tidak didukung; keduanya tidak mengirim request preflight. Izin ditolak menampilkan instruksi izin terpisah. Refresh tetap membuka HRD-Absensi dan riwayat sebelumnya masih tampil; tidak ada perubahan bisnis. Lebar dokumen mobile 390 px sama dengan viewport; Tab mempertahankan fokus keyboard yang terlihat. Screenshot: development/tests/browser/artifacts/attendance-coarse-gps-valid-2500m-desktop.png, development/tests/browser/artifacts/attendance-coarse-gps-valid-2500m-mobile.png, development/tests/browser/artifacts/attendance-no-gps-mobile.png, development/tests/browser/artifacts/attendance-gps-unsupported-mobile.png.
risiko: Pemeriksaan radius tetap aktif sesuai switch global dan dapat menolak koordinat kasar yang jatuh di luar radius. Kamera tidak tersedia pada browser uji, maka pengiriman absensi otomatis setelah foto tidak diuji; tidak ada catatan/foto baru dibuat.
keputusan: GPS diminta dengan enableHighAccuracy=false; nilai accuracy tidak menjadi syarat, tetapi tetap dikirim/disimpan bila tersedia. GPS/koordinat tetap wajib dan validasi geofence tidak berubah. Handoff HRIS tetap PARTIAL.
next: Setelah kamera tersedia, lakukan alur foto dan check-in pada akun karyawan UAT khusus tanpa akun nyata; lanjutkan UAT lintas-role sebelumnya.
agy: not used — temporary direct-execution policy.
```
