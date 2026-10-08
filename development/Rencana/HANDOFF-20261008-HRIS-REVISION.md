# Handoff 2026-10-08 — Revisi HRIS dan UAT tertunda

## Status

PARTIAL

## Scope

Menerapkan revisi pengelolaan karyawan, profil mandiri, slip final, dokumen privat per karyawan, dan switch radius absensi. UAT lintas peran yang tercatat sebelumnya tetap berstatus PARTIAL. Untuk tindak lanjut sesi 2026-10-08, gunakan deployment lokal dan jangan jalankan kembali `testing_db`.

Design read: panel operasional HRD untuk mengelola data karyawan, persetujuan, dokumen, dan konfigurasi; portal karyawan untuk melihat ringkasan serta mengubah data personal sendiri. Pertahankan shell Bootstrap dan pola tabel/form KJPPT yang ada, kepadatan sesuai pekerjaan operasional, label dan feedback dekat aksi, keyboard/fokus, serta tampilan mobile tanpa overflow.

## Implementasi revisi

- Status karyawan mendukung resign/pensiun dengan tanggal akhir, arsip HRIS melalui aksi Hapus, audit, pelestarian akun bersama dan histori, serta pencabutan role workspace HRD saja. Runtime juga menolak permission HRD untuk profil resign/pensiun/arsip, termasuk saat masih ada role global; role dan akses Koperasi tetap dipertahankan. No. Pekerja terpisah dari employee_number.
- Profil mandiri membatasi edit pada data personal non-pekerjaan. Data pekerjaan, identitas sensitif, payroll, dan rekening tetap di HR.
- Slip menampilkan snapshot final milik akun sendiri. Payroll finalisasi produksi tetap nonaktif.
- Admin mengunggah PDF/Office modern per karyawan; dokumen disimpan privat, unduhan dibatasi ke pemilik, dan pengarsipan tercatat.
- Satu switch radius berlaku global dan bernilai aktif secara default. Saat nonaktif hanya pemeriksaan jarak yang dilewati; pencatatan GPS tetap wajib.
- Route, navigasi modul, dan katalog permission runtime diperbarui.
- ESS mengizinkan permission `hrd.ess.self` untuk profil HRIS non-anggota yang belum resign/pensiun/arsip meski role lama belum memiliki seed permission; akses tetap self-only. Profil dan dokumen sendiri tetap dapat dibuka pada status cuti, dinas, atau nonaktif. Permission lain tetap memakai RBAC normal.

## File terkait

- app/HRD/Modules/Identity/Controllers/IdentityController.php
- app/HRD/Modules/Identity/Services/EmployeeIdentityService.php
- app/HRD/Modules/Identity/Services/EmployeeInputValidator.php
- app/HRD/Modules/Attendance/Controllers/AttendanceController.php
- app/HRD/Modules/Attendance/Services/AttendanceService.php
- app/HRD/Modules/Attendance/Services/AttendanceManagementService.php
- app/HRD/Modules/ESS/Controllers/EssController.php
- app/HRD/Modules/ESS/Services/EmployeeDocumentService.php
- app/HRD/Modules/ESS/Services/EmployeeProfileService.php
- app/HRD/Modules/ESS/Repositories/EssRepository.php
- app/Access/AccessPermissionGate.php
- app/HRD/Modules/Payroll/Controllers/PayrollController.php
- app/Access/route-permission-matrix.php
- db/migrations/20261008010000_hr_employee_documents_and_attendance_geofence_setting.php
- db/migrations/20261008020000_hr_employee_profile_maternal_name.php
- views/Pages/HRD/MasterData/Index.blade.php
- views/Pages/HRD/Attendance/Management.blade.php
- views/Pages/HRD/ESS/Profile.blade.php
- views/Pages/HRD/ESS/DocumentsAdmin.blade.php
- views/Pages/HRD/ESS/Downloads.blade.php
- views/Pages/HRD/Payroll/MySlips.blade.php

Git stat tidak mewakili keseluruhan revisi karena worktree memuat perubahan lama yang tumpang tindih dan file baru yang belum dilacak. Jangan reset atau membersihkan worktree.

## Verifikasi otomatis

- PHPUnit development/tests sebelum guard role terakhir: 292 tests, 5,880 assertions, 8 skipped — lulus. Rerun sesudah guard: 293 tests, 5,821 assertions, 14 skipped, 1 error karena `MasterControllerTest::gagal_jika_otp_tidak_valid` tidak dapat membuat PDO saat MySQL lokal sudah dihentikan; error tidak berasal dari assertion HRIS.
- Setelah guard: `AccessFoundationTest` 10 tests/17 assertions dan `EmployeeLifecycleServiceTest` 4 tests/15 assertions — lulus. HRD suite 196 tests/2,468 assertions/7 skipped — lulus.
- PHP lint untuk route catalog, attendance, ESS, identity, payroll controller, migration, dan guard akses — lulus.
- git diff --check pada scope revisi — lulus; Git hanya melaporkan peringatan normal konversi CRLF/LF.
- Historis sebelum arahan terbaru: migration 20261008010000 dijalankan up/down/up pada database disposable testing_db. Phinx juga menerapkan dua migration yang waktu itu tertunda; akhir verifikasi menunjukkan 0 migration tertunda dari 47.
- Deployment lokal pada sesi tindak lanjut menggunakan Phinx environment `development`, setelah pemeriksaan metadata memastikan target bukan `testing_db`. Dua migration additive yang tertunda diterapkan: `20261008010000` (dokumen karyawan dan switch geofence) dan `20261008020000` (kolom nama ibu untuk profil mandiri). Tidak ada rollback atau penghapusan data.
- Test database mempertahankan request lembur, cuti, perjalanan dinas, keputusan approval, audit, dan dokumen UAT bertanda. Dokumen UAT diarsipkan, bukan dihapus.

## Browser evidence historis

Precondition: PHP test router di 127.0.0.1:8124 terhubung hanya ke testing_db. Session Admin lokal dipakai, lalu peran Employee, Manager, Bendahara, dan Ketua dibuka melalui fitur Login as. OTP dilewati dalam mode uji coba; ini bukan verifikasi login mandiri lintas akun.

Catatan: uraian browser di atas adalah bukti historis. Arahan terbaru adalah melanjutkan verifikasi pada deployment lokal, bukan memakai kembali test router.

Revisi HRIS:

- Form karyawan menampilkan No. Pekerja terpisah dari No. Karyawan. Dialog akhir kerja menampilkan resign/pensiun dan tanggal akhir, serta menjelaskan pencabutan akses HRIS. Aksi akhir/arsip tidak dijalankan pada fixture bersama; lifecycle dan arsip ditutup oleh tes layanan.
- Admin mengunggah PDF dan DOCX: POST 200. TXT ditolak: POST 422 dengan feedback format tidak didukung. Unduhan dokumen milik sendiri menghasilkan 200, MIME Office dan disposition lampiran yang benar. Dokumen asing dan dokumen yang sudah diarsip memberi 422 tanpa payload; akses Employee ke halaman upload Admin memberi 403.
- Profil sendiri berhasil menyimpan alamat bertanda UAT; setelah reload nilainya bertahan. Nilai uji kemudian dipulihkan kosong dan diverifikasi lagi setelah reload. Payload percobaan mengubah employee_number, No. Pekerja, KTP, dan rekening tidak mengubah field sensitif.
- Halaman slip hanya menampilkan snapshot final. Permintaan slip dengan periode/akun yang tidak dimiliki ditolak 422.
- Switch radius berhasil diubah OFF dan ON melalui UI, masing-masing POST 200, feedback GPS tetap wajib, dan pilihan bertahan setelah reload. Nilai akhir dipulihkan ON.

UAT lama yang dilanjutkan:

- Lembur bertanda UAT dikirim (POST 200); interval dengan waktu mulai=sampai ditolak (POST 422). Manager, Bendahara, dan Ketua menyetujui berurutan; tiap POST keputusan 200 dan inbox aktor kosong setelah keputusan. API timeline setelahnya menunjukkan status approved dan ketiga keputusan tercatat.
- Cuti satu hari bertanda UAT dikirim (POST 200), bertahan sebagai in_progress setelah reload, lalu divalidasi Admin dan disetujui Ketua. Akun pemohon melihat status approved dan saldo tersisa setelah reload. Rentang tanggal terbalik ditolak 422 tanpa baris baru.
- Perjalanan dinas bertanda UAT dikirim (POST 200), detail/rute bertahan setelah reload, lalu disetujui Admin, Bendahara, dan Ketua (semua POST 200). Setelah reload status Disetujui dan tiga keputusan tampil di riwayat.
- Attendance switch diperiksa pada desktop 1440 px dan mobile 390 px; halaman tidak overflow. Profil diperiksa pada desktop/mobile; lebar dokumen tetap sesuai viewport. Bukti visual utama: development/tests/browser/artifacts/hris-revision-profile-desktop.png, hris-revision-profile-mobile.png, hris-revision-attendance-desktop.png, hris-revision-attendance-mobile.png, hris-revision-documents-admin-desktop.png, hris-revision-downloads-desktop.png, hris-revision-trip-mobile.png, dan hris-revision-old-uat-employee-overtime-mobile.png.

Settlement belum diajukan karena perjalanan UAT dijadwalkan 12 Oktober 2026, sesudah tanggal sesi 8 Oktober. Check-in/out GPS dan foto aktual juga belum dijalankan. Pengunduhan berkas diuji dengan fetch HTTP yang memeriksa status, MIME, disposition, dan byte; perintah agent-browser download sempat dibatalkan browser.

## Graphify

- Query UAT: UAT regression after HRIS revision: attendance, leave request, business trip settlement, role-based approvals and payroll read-only.
- Path: BusinessTripVerificationController Verify → BusinessTripService.
- graphify update . terakhir exit 0; 9,696 nodes, 16,722 edges, 739 communities.
- Parser Graphify memberi peringatan pada EmployeeDocumentService.php baris 313 di ekspresi PHP match. PHP lint dan PHPUnit lulus; ini perbedaan dukungan parser Graphify, sehingga node file itu mungkin diekstrak sebagian.

## Risiko dan keputusan

- UAT browser memakai Login as dengan OTP bypass. Role dan urutan approval diuji melalui actor yang sesuai, tetapi kredensial login mandiri Employee/Bendahara/Ketua tidak tersedia dalam AkunDemo.md; UAT autentikasi mandiri tetap pending.
- Tidak ada perubahan production, finalisasi payroll, transfer bank, atau pajak/BPJS final.
- Aksi resign, pensiun, dan Hapus tidak dijalankan pada fixture bersama. Uji layanan mencakup pelestarian histori dan pencabutan akses.
- Role workspace Koperasi dan global tidak diputus pada lifecycle karyawan. Permission workspace HRD tetap tertolak untuk akun dengan profil resign/pensiun/arsip, termasuk akun yang masih memiliki role global.
- Switch radius sudah dikembalikan ON. GPS wajib tetap berlaku di kedua mode.
- Sesi browser yang dipakai untuk verifikasi lokal sudah ditutup; server Laragon tidak dihentikan. State Admin lokal tersimpan di `development/tests/browser/.auth/admin.json`; jangan commit file sesi apa pun.
- Handoff lembur 2026-09-24 tetap PARTIAL; SPKL/rekap yang sudah diverifikasi tidak diulang.

## Follow-up akses Profil/Unduhan (2026-10-08, percobaan awal)

- Perbaikan: `AccessPermissionGate` memberi `hrd.ess.self` hanya kepada akun non-anggota yang tertaut ke profil HRIS dan belum resign/pensiun/arsip. Repository profil dan unduhan tidak lagi mengunci status cuti, dinas, atau nonaktif. Akses keluar/arsip tetap ditolak oleh guard lifecycle.
- Tes sesudah perbaikan: HRD + `AccessFoundationTest` 208 tests, 2,553 assertions, 2 skipped — lulus; PHP lint dan `git diff --check` untuk file terkait — lulus.
- Upaya browser awal memakai sesi Admin yang tidak sesuai dan tidak dijadikan bukti acceptance. Hasil final deployment lokal tercatat pada pembaruan di bawah ini.

## Pembaruan deployment lokal 2026-10-08

Bagian ini menggantikan status browser Profil/Unduhan yang tertulis di follow-up sebelumnya. Jangan gunakan `testing_db` untuk verifikasi berikutnya.

- Akar masalah deployment lokal: query profil ESS memilih `anggota.namaIbuKandung`, tetapi kolom itu belum ada. Phinx juga menunjukkan migration dokumen/geofence masih pending. Sebelum migration, GET Profil dan Unduhan sama-sama 500; log lokal mengonfirmasi `Unknown column 'a.namaIbuKandung'`.
- Perbaikan deployment: tambahkan migration idempotent `20261008020000` untuk kolom nullable `anggota.namaIbuKandung`, lalu terapkan kedua migration tertunda pada environment Phinx `development`. Database target diverifikasi bukan `testing_db`; tidak ada data profil yang diedit dan tidak ada dokumen yang diunggah.
- Browser scope `kjppt-20261008-ess-admin-local-fresh`: memakai Admin demo lokal dan Login as pada akun bertanda UAT Karyawan. Dari menu karyawan, Profil Saya dan Unduhan Saya berhasil dibuka; GET halaman masing-masing 200 dengan `text/html; charset=utf-8`. Refresh tetap 200. Unduhan menampilkan empty state yang benar.
- Mobile 390×844: profil dan unduhan tidak overflow horizontal (`documentWidth=390`). Jalur invalid `HRD-ESS-Document-Download?id=0` memberi 422 tanpa file. Tidak ada perubahan profil, upload, arsip, atau data HR lain. Sesi Login as dikembalikan ke Admin.
- Screenshot visual dimasking dan disimpan di `development/tests/browser/artifacts/ess-profile-download-local/`: `profile-desktop-masked.png`, `profile-mobile-masked.png`, `downloads-mobile-empty.png`.
- Verifikasi sesi Admin tersimpan: `Use-AdminSession.ps1` kembali membuka Data Karyawan pada deployment lokal. Auth bootstrap Playwright pertama sempat timeout saat menunggu field Nomor Pekerja; login demo manual melalui agent-browser berhasil dan state Admin lokal diperbarui.
- PHP lint migration baru dan `graphify update .` lulus. Graphify memperingatkan parser pada `EmployeeDocumentService.php` baris 313; PHPUnit tidak dijalankan pada tindak lanjut ini.

## Pembaruan alur QR, login, dan absensi (2026-10-08)

```text
task: QR-login-attendance
status: PARTIAL
scope: deployment lokal; tanpa database test atau migration; browser scope kjppt-qr-attendance-local
files_changed: [app/Master.php, app/HRD/Http/HrdRuntime.php, app/HRD/Kernel/RouteRegistry.php, app/HRD/Modules/Attendance/Controllers/AttendanceController.php, app/HRD/Modules/Attendance/Services/AttendanceService.php, app/HRD/Modules/Attendance/module.php, app/HRD/Modules/Identity/Services/LoginRedirectIntent.php, app/Access/route-permission-matrix.php, views/Pages/HRD/Attendance/Index.blade.php, views/Pages/HRD/Attendance/Qr.blade.php, development/tests/HRD/Attendance/AttendanceServiceTest.php, development/tests/HRD/Identity/LoginRedirectIntentTest.php, development/tests/HRD/Kernel/KernelTest.php, development/tests/HRD/Runtime/HrdRuntimeTest.php]
diff_stat: 8 tracked files, 877 insertions and 122 deletions; new helper, route catalog, and four test files are outside tracked diff stat. Existing dirty worktree contains overlapping HRIS edits.
tests: targeted PHPUnit 33 tests/97 assertions pass; PHP lint pass; scoped git diff --check pass with normal CRLF/LF warnings. No testing_db or database writes.
graphify: query "HRD-Absensi authentication login OTP redirect next route self attendance location check attendance service"; update . exit 0, 9717 nodes/16780 edges/744 communities. Parser warning remains for EmployeeDocumentService.php line 313.
browser: precondition saved Admin session on local deployment; interaction opened HRD-Absensi-QR at 1440x900 and opened HRD-Absensi?via=qr in a guest session; response QR page GET 200 text/html, guest flow ended at Login and Login GET 200; feedback showed login form; state no attendance/profile writes; persistence/OTP after real login pending; negative path unauthenticated QR route; screenshot development/tests/browser/artifacts/qr-attendance-local/qr-desktop.png. Employee camera/GPS, submit, refresh, denied GPS/camera, duplicate, mobile 390x844, and keyboard/focus checks remain pending.
risiko: no standalone employee UAT credentials are available, so no real attendance or photo was submitted. Direct login/OTP return flow and employee responsive attendance journey still need role-valid UAT.
keputusan: single QR points to HRD-Absensi?via=qr; LoginRedirectIntent permits only that local route, consumes it once, and requires hrd.attendance.self. Login without QR keeps the default workspace route. Server selects check-in/check-out/complete and revalidates location before saving; GPS remains required when radius is disabled.
next: use a dedicated employee UAT login to verify direct login and OTP return, camera/GPS preflight and automatic submit on desktop/mobile, persistence after refresh, and denied/duplicate paths; retain audit evidence and keep this handoff PARTIAL.
agy: not used — temporary direct-execution policy
```

## Next

1. Jangan gunakan `testing_db` untuk sesi berikutnya. Profil dan Unduhan sudah lulus pemeriksaan akses/persistensi pada deployment lokal; lanjutkan hanya skenario ESS lain yang memang belum diverifikasi, dengan data bertanda UAT dan tanpa mengubah data personal nyata.
2. Lanjutkan role-valid browser UAT setelah kredensial mandiri tersedia; jangan menyamakan Login as dengan login independen.
3. Setelah 12 Oktober atau setelah perjalanan uji selesai, lanjutkan pengajuan dan pemeriksaan settlement bertanda UAT, termasuk persistence dan jalur invalid/returned.
4. Lengkapi check-in/out aktual dengan izin geolokasi, GPS, dan foto; uji switch radius ON/OFF tanpa menghilangkan pencatatan GPS.
5. Lanjutkan regresi UAT payroll secara read-only. Jangan mengaktifkan finalisasi produksi atau mengklaim payroll final.
6. Pertahankan status PARTIAL sampai sisa UAT lintas peran dan persistence selesai.

agy: not used — temporary direct-execution policy
