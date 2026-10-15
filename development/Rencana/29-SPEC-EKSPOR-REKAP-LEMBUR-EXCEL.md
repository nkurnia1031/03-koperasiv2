# 29 - Spec Ekspor Rekap Lembur ke Excel

```text
task: HRD-OVERTIME-EXCEL-EXPORT
status: DONE
scope: ekspor rekap management lembur per bulan, karyawan, dan total
tracker: parent issue #24; implementation issue #25
```

## Problem Statement

Pengurus yang membuka halaman Manajemen Lembur belum dapat mengunduh data untuk menghitung
jam lembur dan beban biaya bulanan per karyawan maupun total seluruh karyawan. Rekap saat ini
menyediakan filter dan rincian per pengajuan di halaman, tetapi belum menyediakan file Excel
yang siap dipakai untuk analisis dan pelaporan.

## Solution

Tambahkan aksi **Ekspor Excel** pada Manajemen Lembur. File mengikuti filter aktif dan memuat
ringkasan bulanan per karyawan, subtotal semua karyawan tiap bulan, total periode, serta rincian
pengajuan yang membentuk angka ringkasan.

Pengelompokan bulan mengikuti tanggal kerja lembur (`work_date`). Biaya yang masuk total biaya
disetujui hanya berasal dari status `approved` dan `payroll_locked`. Nilai pending ditampilkan
terpisah sebagai estimasi; nilai pengajuan yang ditolak tidak menambah biaya disetujui. Status
dan nilai tiap pengajuan tetap terlihat di lembar rincian.

## User Stories

1. Sebagai Admin atau pengurus dengan akses Manajemen Lembur, saya ingin mengunduh rekap dalam
   Excel agar bisa mengolah data tanpa menyalin tabel secara manual.
2. Sebagai pengurus, saya ingin melihat jam dan biaya lembur disetujui per karyawan per bulan
   agar beban lembur setiap orang mudah dibandingkan.
3. Sebagai pengurus, saya ingin melihat subtotal jam dan biaya disetujui seluruh karyawan per
   bulan agar beban bulanan koperasi mudah diketahui.
4. Sebagai pengurus, saya ingin melihat total untuk seluruh rentang yang dipilih agar angka
   pada file dapat dipakai sebagai ringkasan periode.
5. Sebagai pengurus, saya ingin jam dan estimasi nilai pengajuan yang masih pending dipisahkan
   dari biaya disetujui agar angka biaya tidak mencampur keputusan yang belum selesai.
6. Sebagai pengurus, saya ingin membuka rincian pengajuan sumber angka agar subtotal dapat
   ditelusuri ke tanggal kerja, karyawan, status, jam, dan nilai hasil kalkulasi.
7. Sebagai pengurus, saya ingin ekspor mengikuti filter tanggal, karyawan, dan justifikasi
   yang sedang dipakai agar file hanya berisi data yang saya minta.
8. Sebagai pemilik data HRIS, saya ingin hanya pengguna dengan permission manajemen lembur
   dapat mengunduh file agar data karyawan tidak tersedia untuk pengguna tanpa akses.

## Implementation Decisions

### Design read

Pengguna utama adalah Admin/pengurus yang merekonsiliasi pengajuan lembur dan beban biaya.
Pekerjaan utamanya adalah memilih periode atau karyawan, mengunduh angka ringkas, lalu
menelusuri nilai ke pengajuan sumber. Informasi perlu padat dan dapat dipindai di spreadsheet;
nomor pekerja, nama, bulan kerja, jam, status, dan nominal harus jelas. Pertahankan istilah,
filter, permission, dan pola tombol dari halaman Manajemen Lembur.

### Baseline dan kontrak bisnis

- Halaman Manajemen Lembur saat ini menerima filter rentang tanggal, karyawan, dan justifikasi,
  memiliki rincian per pengajuan, dan memakai batas rentang maksimal 367 hari.
- Data pengajuan draft dan cancelled tidak termasuk dalam rekap management saat ini; ekspor
  mengikuti kontrak data dan filter yang sama.
- Ringkasan per bulan menggunakan `work_date`, bukan tanggal persetujuan atau bulan payroll.
- Jam ditampilkan terpisah berdasarkan status: disetujui (`approved`/`payroll_locked`), pending,
  dan ditolak. Jam pengajuan total tidak boleh diberi label sebagai jam disetujui.
- Total biaya disetujui menjumlahkan nilai kalkulasi tersimpan untuk `approved` dan
  `payroll_locked`. Nilai pending boleh ditampilkan sebagai estimasi terpisah dan tidak masuk
  total biaya disetujui. Nilai status rejected tidak masuk biaya disetujui.
- Nilai biaya pada laporan ini adalah nilai lembur yang dikelompokkan berdasarkan bulan kerja;
  laporan ini tidak menyatakan bahwa nilainya sudah dibayarkan atau merupakan nilai periode
  payroll. ADR-0001 menetapkan sumber lembur payroll dari bulan kalender sebelumnya dan
  perlakuan tarif pada periode payroll.

### Bentuk workbook dan interaksi

- Aksi ekspor berada pada halaman Manajemen Lembur dan mengirim filter aktif yang sama dengan
  rekap halaman.
- Workbook memiliki lembar **Ringkasan Bulanan** dan **Rincian Pengajuan**.
- Ringkasan memuat satu baris per bulan dan karyawan, jam/status, estimasi pending terpisah,
  biaya disetujui, subtotal semua karyawan per bulan, dan total keseluruhan periode.
- Lembar rincian memuat satu baris per pengajuan yang masuk rekap, termasuk nomor pengajuan,
  nomor pekerja, nama, tanggal kerja, jam, status, dan nilai kalkulasi tersimpan.
- Metadata workbook mencantumkan rentang dan filter yang digunakan serta penjelasan bahwa bulan
  mengikuti tanggal kerja dan pending adalah estimasi.
- Gunakan format tanggal, jam, dan Rupiah yang sesuai; header beku, autofilter, dan lebar kolom
  yang dapat dibaca. Nilai teks dari pengguna harus tetap terlindung dari formula injection.
- File dikirim sebagai respons unduhan XLSX. Tidak ada file ekspor permanen atau migration.

### Permission dan keamanan

- Endpoint ekspor hanya menerima GET dan memakai permission `hrd.overtime.manage` yang sama
  dengan halaman management.
- Filter tanggal divalidasi memakai aturan rentang yang sudah ada, termasuk batas maksimal
  367 hari. Filter karyawan dan justifikasi memakai allowlist/domain filter yang sama dengan
  rekap.
- Ekspor memuat hanya kolom yang diperlukan untuk rekap. Jangan menambah data payroll,
  identitas sensitif, atau kolom di luar kebutuhan client.
- Data teks yang diawali `=`, `+`, `-`, atau `@` tidak boleh dieksekusi sebagai formula Excel.

## Testing Decisions

### Seam test yang disetujui

1. **PHPUnit pada kontrak workbook/exporter**: bangun file dari fixture sintetis, buka kembali
   dengan PhpSpreadsheet, lalu verifikasi nama lembar, filter, grouping berdasarkan `work_date`,
   subtotal per karyawan/bulan, total keseluruhan, pemisahan status biaya, dan perlindungan
   formula injection. Prior art: `XlsxReportBuilderTest` dan `OvertimeContractTest`.
2. **Playwright pada alur management**: sebagai pengguna dengan permission management, pilih
   filter lalu unduh file; verifikasi request/response unduhan, MIME XLSX, nama file, filter yang
   terkirim, serta hasil yang dapat dibuka dan cocok dengan fixture. Jalur tanpa permission
   harus ditolak tanpa mengirim file. Playwright menjadi hasil pass/fail browser utama.
3. Pemeriksaan manual kontekstual hanya diajukan jika Playwright menghasilkan kasus yang belum
   terjelaskan atau tidak dapat menilai kebutuhan visual/alur pengguna. Setiap skenario manual
   membutuhkan issue terpisah dan izin eksplisit pengguna sebelum dijalankan.

Tes bersifat eksternal dan merekonsiliasi hasil unduhan, bukan mengunci detail implementasi
internal. Tidak ada test yang dijalankan pada tahap penyusunan spec ini.

## Acceptance Criteria

- Admin/pengurus dengan `hrd.overtime.manage` dapat mengunduh XLSX dari Manajemen Lembur.
- Pengguna tanpa permission tersebut tidak menerima file dan memperoleh respons denied yang
  sesuai kontrak akses aplikasi.
- Filter tanggal, karyawan, dan justifikasi pada ekspor sama dengan filter rekap; periode di luar
  batas ditolak dengan feedback yang dapat ditindaklanjuti.
- Bulan laporan memakai tanggal kerja lembur, termasuk pengajuan yang tanggal kerjanya berada di
  bulan berbeda dari tanggal persetujuan.
- Ringkasan memberi angka per karyawan/per bulan, subtotal semua karyawan tiap bulan, dan total
  periode; angka dapat direkonsiliasi ke lembar rincian.
- Jam dan biaya approved/payroll_locked, jam dan estimasi pending, serta jam rejected terpisah
  dengan label yang tidak menyesatkan.
- Pending tidak masuk biaya disetujui; rejected tidak menambah biaya disetujui; draft/cancelled
  tidak diekspor, mengikuti rekap management.
- Nilai biaya diberi keterangan sebagai nilai kalkulasi berdasarkan bulan kerja, bukan bukti
  pembayaran aktual atau nominal payroll final.
- Workbook memiliki format tanggal, jam, dan Rupiah yang terbaca, header beku, autofilter, serta
  perlindungan formula injection.
- Verifikasi PHPUnit dan Playwright lulus. UAT manual tidak dijalankan tanpa issue skenario
  tersendiri dan izin eksplisit pengguna.

## Out of Scope

- Perubahan approval lembur, rumus kalkulasi nominal, kebijakan payroll, atau periode payroll.
- Laporan nilai pembayaran aktual, rekonsiliasi bank, atau pemetaan pengajuan ke periode payroll.
- Rentang ekspor lebih dari batas 367 hari yang sudah berlaku pada rekap management.
- PDF/CSV, pengiriman email, penyimpanan arsip ekspor, atau laporan terjadwal.
- Menjalankan UAT manual sebagai bagian dari implementasi rutin.

## Further Notes

- Feedback client: “bisa kita buatkan ekstrak data lembur (excell)? outputnya kita tau brp total
  lembur total beban lembur (biaya) per bulannya, tiap orang maupun total semua lembur”.
- Keputusan pengguna yang sudah disetujui: bulan mengikuti tanggal kerja; biaya disetujui hanya
  menghitung `approved` dan `payroll_locked`; nilai pending terpisah sebagai estimasi.
- Referensi domain: ADR-0001 tentang sumber lembur terhadap periode payroll. Batas pelaporan
  berdasarkan `work_date` perlu tetap jelas agar tidak disalahartikan sebagai periode pembayaran.
- Seam test dan granularity satu tiket implementasi telah disetujui pengguna.
- Spec diterbitkan pada [GitHub issue #24](https://github.com/nkurnia1031/03-koperasiv2/issues/24);
  implementasi diterbitkan sebagai child [GitHub issue #25](https://github.com/nkurnia1031/03-koperasiv2/issues/25).
- Implementasi dan acceptance issue #25 selesai pada 2026-10-15; bukti terperinci ada di
  `development/Rencana/HANDOFF-20261015-OVERTIME-EXCEL-EXPORT.md`.
