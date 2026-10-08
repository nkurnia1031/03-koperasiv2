# Laporan Audit Baseline dan Inventaris Konten Panduan (Tahap 18A)

Tanggal Audit: **14 Agustus 2026**  
Status: **Selesai (Baseline Terkunci untuk Tahap 18B)**  
Cakupan: **Super App KJPPT (Modul HRIS dan Koperasi)**

---

## 1. Ringkasan Eksekutif

Audit ini menetapkan inventaris lengkap alur kerja pengguna pada Super App KJPPT, mencakup modul HRD/HRIS dan Koperasi. Seluruh alur dipetakan ke dalam bahasa pengguna non-teknis, mengidentifikasi prasyarat, langkah normal, hasil yang diharapkan, gejala kegagalan, tindakan pemulihan aman, batasan retry, kondisi berhenti, dan target visual untuk tangkapan layar teranotasi (tahap 18B).

Alur **Absensi Selfie & GPS** (`hrd-attendance`) telah memiliki implementasi gambar teranotasi lengkap (8 pasangan desktop/mobile) dan menjadi tolok ukur (*benchmark*) kedalaman konten untuk 11 alur lainnya.

---

## 2. Matriks Pemetaan Modul, Route, dan Kesiapan Bisnis

| Modul | Route Aplikasi | Peran Pengguna (Audience) | Status Bisnis | Kesiapan Tangkapan Layar 18B | Target Fixtures / Data Demo |
|---|---|---|---|---|---|
| **HRIS Shell** | `HRD-Dashboard` | Semua Karyawan & Admin | Siap dicoba | Pending 18B (3 tangkapan layar) | Akun demo karyawan & admin aktif |
| **Master Karyawan** | `HRD-Karyawan` | Admin HRD & Pengurus | Siap dicoba | Pending 18B (4 tangkapan layar) | Data calon karyawan dummy (NIP/NIK tiruan) |
| **Mode Uji Coba** | `HRD-Karyawan` | Admin HRD & Pengurus | Siap dicoba | Pending 18B (3 tangkapan layar) | Akun karyawan aktif untuk pengujian Login as |
| **Absensi Harian** | `HRD-Absensi` | Karyawan | Siap dicoba | Selesai (8 PNG Desktop & Mobile) | Wajah sintetis demo & koordinat kantor |
| **Cuti & Izin** | `HRD-Leave` | Karyawan | Siap dicoba | Pending 18B (4 tangkapan layar) | Saldo cuti tahunan & contoh surat dokter tiruan |
| **Lembur** | `HRD-Overtime` | Karyawan | Siap dicoba | Pending 18B (4 tangkapan layar) | Jadwal shift selesai & contoh dokumentasi lembur |
| **Perjalanan Dinas** | `HRD-BusinessTrip` | Karyawan | Siap dicoba | Pending 18B (5 tangkapan layar) | Surat tugas dinas & contoh kwitansi hotel/tiket |
| **Slip Gaji (ESS)** | `HRD-My-Slip` | Karyawan | Siap dicoba | Pending 18B (3 tangkapan layar) | Periode gaji terhitung (gaji pokok, lembur, BPJS) |
| **Tabungan Umroh** | `TabunganUmroh` | Anggota Koperasi | Siap dicoba | Pending 18B (4 tangkapan layar) | Paket Umroh reguler/VIP & jadwal aktif |
| **Surat Kuasa** | `SuratKuasaOnline` | Anggota Koperasi | Siap dicoba | Pending 18B (3 tangkapan layar) | Data penerima kuasa (NIK 16 digit dummy) |
| **Sisa Hasil Usaha** | `SHU` | Anggota Koperasi | Siap dicoba | Pending 18B (3 tangkapan layar) | Laporan SHU tahun buku yang telah disahkan RAT |
| **Verifikasi Umroh** | `TabunganUmrohAdmin` | Pengurus / Admin Koperasi | Siap dicoba | Pending 18B (3 tangkapan layar) | Tiket setoran masuk & mutasi bank dummy |

---

## 3. Validasi terhadap PDF Brief dan Keputusan Bisnis

Berdasarkan pencocokan dengan `Super App Karywan KJPPT.pdf` dan `PDF-CROSSCHECK-2026-08-11.md`:

1. **Waktu Resmi Absensi**:
   - Sistem menetapkan waktu server (WIB) sebagai pencatatan resmi untuk mencegah manipulasi jam lokal perangkat. Panduan menjelaskan bahwa jam dihitung dari waktu server.
2. **Kamera Selfie sebagai Bukti**:
   - Sistem mencatat foto webcam sebagai bukti kehadiran (*selfie evidence*), bukan pemindai biometrik pengenalan wajah (*face recognition*). Salinan panduan menegaskan istilah *Foto bukti absensi*.
3. **Pemisahan Pengajuan Lembur dari Payroll Langsung**:
   - Lembur yang diajukan karyawan memerlukan persetujuan berjenjang (Manager -> Bendahara -> Admin Payroll). Panduan menjelaskan bahwa lembur yang belum disetujui penuh tidak akan muncul pada slip gaji bulan berjalan.
4. **Pertanggungjawaban Biaya Dinas (Settlement)**:
   - SPPD memfasilitasi pengajuan uang muka, namun pencairan akhir/reimbursement tetap mewajibkan unggah bukti kwitansi riil melalui alur *Settlement*.
5. **Kerahasiaan Slip Gaji & Rekonsiliasi**:
   - Slip gaji ESS hanya dapat diakses oleh pemilik akun setelah periode penggajian difinalisasi dan ditutup oleh HRD.

---

## 4. Gap Analysis dan Batasan Non-Produksi

Berikut adalah batasan dan gap yang sengaja dipertahankan pada tahap baseline panduan:

| Area / Fitur | Status Aktual | Perlakuan pada Panduan Pengguna |
|---|---|---|
| **Persetujuan Akhir Lembur/Dinas** | Dua variasi alur approval pada brief (dengan/tanpa Ketua) | Panduan menyajikan alur umum *Menunggu Persetujuan Atasan & Keuangan* tanpa menyebut nama personal. |
| **Slip Gaji Finalisasi Desember** | Rekonsiliasi tahunan belum difinalisasi | Panduan menggunakan contoh slip gaji bulanan reguler (Januari - November). |
| **Integrasi Vendor Eksternal** | Transfer bank otomatis & WhatsApp gateway berstatus extension point | Panduan tidak menjanjikan notifikasi WhatsApp atau transfer instan; proses verifikasi melalui rekening resmi koperasi. |
| **Driver.js Interactive Tour** | Ditinggalkan dan akan dihapus pada tahap 18E | Panduan berbasis visual ScribeHow statis menjadi jalur tunggal dokumentasi bantuan pengguna. |

---

## 5. Rekomendasi Kesiapan untuk Tahap 18B

1. **Persiapan Browser Session**:
   - Gunakan sesi demo terotentikasi melalui `development/scripts/browser/Use-AdminSession.ps1` dan kredensial demo `development/AkunDemo.md`.
2. **Sanitasi Total Data Visual**:
   - Pastikan tidak ada data produksi, NIK asli, nomor rekening nyata, atau foto personal yang tertangkap layar.
3. **Standar Anotasi Baked Python/Pillow**:
   - Setiap tangkapan layar diproses otomatis untuk menambahkan kotak sorot, nomor langkah, dan panah penunjuk dengan rasio ukuran tetap untuk pasangan desktop (1440x900) dan mobile (390x844) serta koordinat spesifik per source.
