# Handoff 2026-10-15 - Ekspor Rekap Lembur Excel

```text
task: HRD-OVERTIME-EXCEL-EXPORT (#25)
status: DONE
commit: 974da90
scope: ekspor XLSX rekap manajemen lembur dari filter yang sama dengan tabel
database/browser: HRIS lokal; Playwright desktop-chrome; GET/read-only
```

## Hasil

- Manajemen Lembur memiliki tombol **Ekspor Excel** yang mengirim rentang, karyawan, dan
  justifikasi yang sedang dipilih.
- Route `HRD-Overtime-Management-XLSX` hanya menerima GET dan memerlukan
  `hrd.overtime.manage`; route guard dan service memakai permission gate bersama yang mengizinkan
  superadmin. Filter dan validasi periode maksimal 367 hari sama dengan halaman.
- Workbook memuat `Ringkasan Bulanan` dan `Rincian Pengajuan`. Ringkasan memperlihatkan total jam,
  jam disetujui, biaya disetujui, jam pending, estimasi pending, dan jam ditolak per karyawan dan
  bulan, disertai subtotal bulanan dan total periode.
- Bulan mengikuti `work_date`. Biaya disetujui hanya menjumlah `approved` dan `payroll_locked`;
  pending tampil sebagai estimasi terpisah dan rejected tidak menambah biaya disetujui.
- Rincian mencantumkan nomor pengajuan, nomor pekerja, nama, tanggal kerja, jam rekap, status,
  nilai kalkulasi tersimpan, interval, dan justifikasi. Nomor pekerja disimpan sebagai teks agar
  angka nol awal tidak hilang.
- Nominal diberi keterangan sebagai nilai kalkulasi bulan kerja, bukan bukti pembayaran aktual
  atau nominal payroll final.

## Verifikasi

- PHPUnit: `php vendor/bin/phpunit development/tests/HRD/Overtime` — **12 tests, 105 assertions**,
  lulus.
- Playwright: `npm run browser:hrd-overtime-export` dari `development/` — **5 tests passed**.
  - Admin memilih tanggal, karyawan, dan justifikasi; GET ekspor mengembalikan MIME XLSX; workbook
    dibuka kembali dengan PhpSpreadsheet; nomor pengajuan di rincian sama dengan respons tabel
    management untuk filter yang sama.
  - Profil karyawan UAT tanpa permission management menerima 403 tanpa file XLSX.
  - Guest menerima 401 tanpa file XLSX.
  - Periode lebih dari 367 hari menerima 422 dan pesan validasi tanpa file XLSX.
  - Tanggal kalender tidak valid (`2026-02-30`) menerima 422 dan pesan validasi tanpa file XLSX.
- Jalur denied mensyaratkan `.auth/overtime-export-denied.json`; suite sekarang gagal dengan pesan
  jelas bila fixture lokal itu tidak tersedia, dan tidak melewati assertion akses.
- Sintaks: PHP lint untuk builder, controller, manifest, serta tes PHPUnit; `node --check` pada
  spec Playwright — lulus.
- `git diff --check` — lulus.
- Graphify: query task-specific dijalankan sebelum inspeksi; `graphify update .` exit 0, graph
  menjadi 10.781 nodes / 19.180 edges / 800 communities. Graphify tetap memberi warning syntax
  pada file lama `app/HRD/Modules/ESS/Services/EmployeeDocumentService.php` baris 313; file itu
  tidak disentuh tiket ini.
- UAT manual: `NOT_RUN`; jalur wajib telah terjelaskan oleh Playwright, jadi tidak dibuat issue
  manual.

## Bukti browser

```text
precondition: Admin session valid; profil karyawan UAT dibuat melalui fitur Login sebagai karyawan.
interaction: GET route ekspor dengan from, to, employee_ids[], justification_codes[].
response: 200, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, attachment .xlsx.
feedback: tombol unduh menghasilkan file bernama rekap-lembur-<from>-<to>.xlsx.
state result: dua worksheet dan nomor pengajuan cocok dengan hasil management untuk filter sama.
persistence: semua interaksi hanya GET; tidak mengubah record HRIS.
negative path: karyawan tanpa permission 403; guest 401; rentang >367 hari 422; tanggal kalender invalid 422.
screenshot: tidak disimpan untuk test yang lulus; unduhan dan isi workbook menjadi bukti utama.
```

## File terkait

- `app/HRD/Modules/Overtime/Services/OvertimeExcelExportWorkbookBuilder.php`
- `app/HRD/Modules/Overtime/Controllers/OvertimeController.php`
- `app/HRD/Modules/Overtime/module.php`
- `app/Access/route-permission-matrix.php`
- `views/Pages/HRD/Overtime/Recap.blade.php`
- `development/tests/HRD/Overtime/OvertimeExcelExportWorkbookBuilderTest.php`
- `development/tests/HRD/Overtime/OvertimeContractTest.php`
- `development/tests/browser/overtime-excel-export.spec.js`
- `development/package.json`

## Risiko dan keputusan

- Semua nominal adalah hasil kalkulasi tersimpan menurut bulan kerja. Workbook tidak menyatakan
  pembayaran aktual, nilai payroll final, atau bulan pencairan.
- Exporter memakai baris manajemen yang telah difilter dan periode sama dengan rekap. Tidak ada
  migration, file arsip ekspor, atau perubahan aturan approval/payroll.
- Pembaruan katalog route dibatasi ke route XLSX baru; laporan audit historis tetap tidak berubah.
- `agy: not used — temporary direct-execution policy`.

## Next

- Issue #25 sudah ditutup dengan bukti implementasi dan verification. Parent spec #24 tetap
  terbuka sebagai umbrella untuk permintaan client.
