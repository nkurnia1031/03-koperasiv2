# Handoff 20F — Regresi, UAT, dan handoff komponen gaji

```text
task: 20F
status: DONE
agy: not used — temporary direct-execution policy
```

## Hasil

- Regresi route menemukan katalog permission tertinggal dari manifest payroll.
  Artefak katalog diregenerasi dari runtime menjadi 286 route dan semua route
  komponen gaji kini tercatat.
- Validasi modal master diperbaiki agar field kosong menampilkan pesan inline
  dekat input dan memfokuskan field pertama yang perlu diperbaiki. Endpoint,
  permission, formula, dan workflow payroll tidak berubah.
- Browser `agent-browser` berhasil menjalankan alur nyata: membuka halaman HTML,
  membuat level, menolak kode/periode yang bertabrakan dengan HTTP 409, memilih
  level, menyimpan assignment dengan HTTP 200, menampilkan toast dan riwayat,
  kemudian mempertahankan data setelah reload.
- Screenshot desktop 1440×900 dan mobile 390×844 menunjukkan layout terbaca,
  tidak horizontal overflow, workspace mobile tetap menyempit, dan bottom
  navigation tidak menutup tombol kerja.
- Data lokal UAT memperoleh satu level bertanda `e2e20f091502` dan assignment
  pada `UAT Karyawan` sebagai bukti alur. Data ini bukan data production.

## File berubah pada tahap 20F

- `assets/mine/kjppt-payroll-components.js` — pesan validasi browser untuk modal master;
- `development/tests/browser/payroll-components-regression.spec.js` — kontrak HTML/API,
  validasi modal, workspace, dan overflow;
- `app/Access/route-permission-matrix.php` — artefak katalog route yang diregenerasi;
- `development/Rencana/ACCESS/ROUTE-PERMISSION-MATRIX.md` — dokumentasi katalog yang diregenerasi;
- `development/Rencana/UAT/DEFECT-LOG.md` — pencatatan dan penutupan blocker verifikasi lokal;
- `development/tests/HRD/Integration/PermissionManifestDatabaseTest.php` — target database
  integrasi dibuat eksplisit melalui environment, sehingga development dapat diuji
  tanpa menyentuh `testing_db`;
- `development/Rencana/20/HANDOFF-20F.md` — dokumen handoff ini.

## Kontrak yang diverifikasi

- `HRD-Payroll-Components` tetap HTML.
- `HRD-Payroll-Components-Api` tetap JSON dengan HTTP 200.
- `HRD-Payroll-Level-CRUD` berhasil HTTP 200 untuk data valid dan HTTP 409
  untuk rentang/kode yang bertabrakan.
- `HRD-Payroll-Employee-Compensation-CRUD` berhasil HTTP 200 untuk assignment valid.
- Permission master dan assignment tetap terpisah pada manifest dan katalog.
- Employer contribution tetap tidak masuk net pay; formula dan snapshot payroll
  tidak disentuh pada tahap ini.

## Verifikasi

- `php -l` seluruh PHP payroll dan migration terkait: lulus.
- `vendor/bin/phpunit development/tests/HRD/Payroll`: **22 test, 103 assertion, lulus**.
- `vendor/bin/phpunit development/tests/HRD/Payroll/ComponentPayrollIntegrationTest.php`:
  **5 test, 32 assertion, lulus**.
- `vendor/bin/phpunit development/tests/Access/AccessSecurityRegressionTest.php`:
  **6 test, 2.540 assertion, lulus**.
- `vendor/bin/phpunit development/tests/Migration`: **8 test, 35 assertion, lulus**.
- `vendor/bin/phpunit tests` dengan `KJPPT_TEST_DB_NAME=2023_03_koperasi_hartas`:
  **208 test, 4.770 assertion, 6 skipped, lulus**.
- `PermissionManifestDatabaseTest` dengan database development: **1 test, 1
  assertion, lulus**.
- `npm --prefix development exec -- playwright test development/tests/browser/payroll-components.spec.js` pada desktop,
  tablet, mobile: **6 lulus**.
- `npm --prefix development exec -- playwright test development/tests/browser/payroll-components-regression.spec.js`
  pada desktop, tablet, mobile: **9 lulus**.
- `agent-browser` session `kjppt-20f-payroll-components-20f`: interaksi master,
  validasi, conflict 409, assignment 200, refresh/persistensi, console, dan
  screenshot desktop/mobile diperiksa.
- `vendor/bin/phinx status -e development`: seluruh migration development berstatus
  **up**, termasuk 20B, 20C, dan backfill metadata 20E.
- `graphify query` tahap 20F dan `graphify path` runtime-katalog sudah dijalankan;
  `graphify update .` wajib dijalankan setelah dokumen ini selesai.

## Risiko dan batas verifikasi

- `testing_db` sengaja tidak diubah sesuai kebijakan kerja. Test integrasi yang
  memeriksa seed permission sekarang menerima target database melalui
  `KJPPT_TEST_DB_NAME`; gate lokal dijalankan terhadap database development yang
  sudah memiliki tiga permission payroll.
- Verifikasi pada `testing_db` atau database disposable tetap menjadi pekerjaan
  lingkungan CI/UAT terpisah, bukan alasan untuk mengubah data development.
- Console masih menampilkan warning Moment/Vue development lama; tidak ada page
  error atau exception JavaScript baru.
- Migration backfill metadata 20E sudah `up`; `down()` sengaja no-op karena
  metadata sebelum koreksi tidak dapat dipulihkan dengan aman.
- Konfirmasi bisnis Bendahara tentang policy BPJS/Jamsostek, pajak, pembulatan,
  prorata, dan mapping legacy tetap wajib sebelum payroll production/final.
- Nilai assignment dan level demo yang dibuat di development harus ditinjau atau
  diarsipkan sebelum demo resmi jika tidak ingin tampil sebagai contoh.

## Keputusan UAT

Fungsi komponen gaji layak untuk demo lokal development dan seluruh suite lokal
yang relevan lulus. Modul belum berstatus siap production karena keputusan policy
payroll belum ditandatangani. Tidak ada restore/migration production yang dijalankan.

## Next

1. Jalankan FIN-05C/FIN-06 pada UAT bisnis payroll sesuai
   `development/Rencana/99-UAT-ROLLOUT-DAN-HANDOFF.md`; konfirmasi policy BPJS/Jamsostek,
   pajak, pembulatan, prorata, dan mapping legacy.
2. Untuk pipeline terisolasi, set `KJPPT_TEST_DB_NAME` ke database disposable dan
   jalankan ulang suite tanpa memakai database production.
