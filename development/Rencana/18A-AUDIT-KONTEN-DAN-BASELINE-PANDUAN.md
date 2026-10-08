# 18A - Audit Konten dan Baseline Panduan

Status: **selesai untuk katalog alur awal; screenshot publik masih menunggu tahap 18B**.

## Hasil akhir dan acceptance criteria

Hasilkan katalog panduan yang memetakan tujuan pengguna, peran, route, prasyarat, langkah,
hasil yang diharapkan, kondisi gagal, dan screenshot yang dibutuhkan. Teks status demo juga
dipetakan dari istilah teknis menjadi bahasa pengguna.

Acceptance criteria:

- Panduan tidak menjelaskan detail internal kepada pengguna umum.
- Setiap alur penting memiliki satu tujuan yang jelas dan maksimal 3-7 langkah inti.
- Setiap langkah memiliki target visual yang dapat diberi anotasi.
- Alur Admin, karyawan HRIS, dan anggota koperasi dipisahkan.
- Tidak ada screenshot produksi atau data pribadi.
- Setiap alur memiliki bagian `Sebelum mulai`, langkah inti, `Hasil akhir`, dan `Jika mengalami
  masalah`.
- Setiap langkah mencatat hasil yang diharapkan, gejala kegagalan yang mungkin terlihat, tindakan
  pemulihan yang aman, batas percobaan ulang, dan jalur bantuan.
- Kondisi gagal dipisahkan menjadi masalah yang dapat diperbaiki pengguna dan masalah yang harus
  diteruskan kepada pengelola.

## Prerequisite dan Graphify

`depends_on: [17D, PDF-CROSSCHECK-2026-08-11.md]`.

Jalankan:

```text
graphify query "demo readiness routes views HRIS koperasi user guide screenshot" --budget 3000
```

Baca hanya katalog status, rencana 07-13, crosscheck PDF, route/view terkait, dan `development/AkunDemo.md`.
Maksimal 8-12 file source.

## Handoff aktual

Katalog awal sudah direalisasikan di `app/HRD/Modules/Guide/GuideCatalog.php` dan diuji melalui
`development/tests/HRD/Guide/GuideCatalogTest.php`. Daftar alur belum boleh dianggap lengkap untuk UAT
production sampai seluruh PDF crosscheck dan screenshot teranotasi selesai.

## Owned paths

Memiliki `development/Rencana/18/CONTENT-CATALOG.md`, `development/Rencana/18/COPY-GLOSSARY.md`, dan artefak audit
non-produksi di `development/Rencana/18/audit/`.

Dilarang mengubah controller, route, layout, asset produksi, `DemoReadinessCatalog.php`, atau
Driver.js.

## Kontrak katalog dan copy

Setiap entri memakai:

```text
guide_id, audience, title, purpose, prerequisites, route, before_start, steps[], expected_result,
failure_signals[], recovery_actions[], stop_conditions[], common_problems[], related_guides[],
screenshot_ids[], business_status
```

Struktur setiap `steps[]` minimal:

```text
number, action, what_user_sees, expected_result, failure_signal, recovery_action,
retry_rule, stop_condition, screenshot_ids[]
```

Gunakan status tampilan: `Siap dicoba`, `Sedang disempurnakan`, dan `Belum siap untuk penggunaan
resmi`. Detail teknis boleh tetap berada di handoff internal, tetapi tidak di teks panduan.

## Langkah implementasi

1. Cocokkan alur dengan PDF dan status aktual.
2. Tulis judul berbasis tindakan, misalnya `Cara melakukan absen masuk`.
3. Pisahkan alur normal dari masalah kamera, lokasi, validasi, dan approval.
4. Tandai data yang harus disamarkan sebelum capture.
5. Tentukan target screenshot dan anotasi untuk setiap langkah.
6. Untuk setiap langkah, tulis gejala jika hasil tidak sesuai dan tindakan pengguna yang aman.
7. Catat gap yang belum dapat ditunjukkan, tanpa mengklaim fitur production-ready.

## Kegagalan dan keamanan

Jika route atau fitur belum tersedia, tandai sebagai `Belum siap` dan jangan membuat screenshot
palsu. Jangan memakai akun atau data production. Jangan menyalin kredensial ke katalog.

## Verifikasi dan handoff

Periksa seluruh entri terhadap route aktual, tidak ada istilah teknis pada copy pengguna, dan
semua screenshot memiliki owner. Browser belum perlu dijalankan pada tahap ini.

```markdown
## Handoff 18A

- **Katalog dan glossary**:
  - `development/Rencana/18/CONTENT-CATALOG.md`: Berisi katalog 12 alur lengkap yang disusun sedetail standar Absensi (Sebelum mulai, langkah normal ber-target visual, hasil yang diharapkan, tanda kegagalan, tindakan pemulihan aman, retry rule, stop condition, hasil akhir, dan jalur bantuan).
  - `development/Rencana/18/COPY-GLOSSARY.md`: Glosarium pemetaan istilah teknis ke bahasa pengguna ramah (status kesiapan, sistem data, keamanan/hak akses, kamera/GPS, alur kerja/approval, dan payroll/keuangan koperasi).
  - Artefak audit non-produksi: `development/Rencana/18/audit/BASELINE-AUDIT-REPORT.md`, `development/Rencana/18/audit/SCREENSHOT-INVENTORY.md`, dan `development/Rencana/18/audit/USER-ERROR-TAXONOMY.md`.
  - Runtime Data & Test: `app/HRD/Modules/Guide/GuideCatalog.php` diperkaya dengan seluruh metadata resilience & detail alur, tervalidasi via `development/tests/HRD/Guide/GuideCatalogTest.php`.

- **Alur yang dipetakan (12 Alur)**:
  1. `hrd-dashboard`: Mengenal halaman HRIS (Semua pengguna HRIS, `HRD-Dashboard`, Siap dicoba).
  2. `hrd-employee-create`: Cara menambahkan karyawan (Admin HRD & Pengurus, `HRD-Karyawan`, Siap dicoba).
  3. `hrd-login-as`: Cara mencoba sebagai karyawan (Admin HRD & Pengurus, `HRD-Karyawan`, Siap dicoba).
  4. `hrd-attendance`: Cara melakukan absensi (Karyawan HRIS, `HRD-Absensi`, 8 PNG baked desktop/mobile tersedia, Siap dicoba).
  5. `hrd-leave`: Cara mengajukan cuti atau izin (Karyawan HRIS, `HRD-Leave`, Siap dicoba).
  6. `hrd-overtime`: Cara mengajukan dan mencatat lembur (Karyawan HRIS, `HRD-Overtime`, Siap dicoba).
  7. `hrd-business-trip`: Cara mengajukan dinas dan laporan biaya (Karyawan HRIS, `HRD-BusinessTrip`, Siap dicoba).
  8. `hrd-my-slip`: Cara memeriksa dan mengunduh slip gaji (Karyawan HRIS, `HRD-My-Slip`, Siap dicoba).
  9. `coop-umrah-simulation`: Cara melihat paket dan simulasi Umroh (Anggota Koperasi, `TabunganUmroh`, Siap dicoba).
  10. `coop-surat-kuasa`: Cara mengajukan surat kuasa online (Anggota Koperasi, `SuratKuasaOnline`, Siap dicoba).
  11. `coop-shu`: Cara melihat pembagian Sisa Hasil Usaha (Anggota Koperasi, `SHU`, Siap dicoba).
  12. `coop-admin-umrah`: Cara memverifikasi setoran tabungan Umroh (Pengurus & Admin Koperasi, `TabunganUmrohAdmin`, Siap dicoba).

- **Gap atau alur yang belum dapat dicapture**:
  - Rekonsiliasi tahunan Desember (Payroll) dan integrasi gateway pihak ketiga (transfer bank otomatis / WhatsApp) berstatus *extension point* dan sengaja tidak dipetakan ke panduan rilis dasar.
  - Tangkapan layar untuk 11 alur non-absensi dijadwalkan untuk dieksekusi pada tahap 18B menggunakan `agent-browser` dan skrip anotasi Python/Pillow.

- **Graphify query**:
  - Telah dieksekusi peninjauan graph `graphify-out/` komunitas `GuideCatalog`, keterhubungan `GuideController`, `GuideCatalogTest`, dan crosscheck rute HRIS & Koperasi.

- **Test/validasi**:
  - `development/tests/HRD/Guide/GuideCatalogTest.php` memvalidasi kelengkapan kontrak `id`, `category`, `title`, `summary`, `route`, `audience`, `prerequisites`, `before_start`, `expected_result`, `failure_signals`, `recovery_actions`, `stop_conditions`, `steps` (beserta `failure_signal`, `recovery_action`, `retry_rule`, `stop_condition`), keunikan entri, pencarian multi-kategori, dan integritas asset gambar baked PNG.

- **Risiko dan rekomendasi 18B**:
  - Jalankan penangkapan layar 18B hanya pada sesi terotentikasi demo (`development/scripts/browser/Use-AdminSession.ps1`).
  - Pastikan seluruh foto wajah dan identitas dummy tersanitasi penuh sebelum proses pembakaran (*baking*) anotasi visual.

```
