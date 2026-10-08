# Handoff 16E Fase 5 — Upload Data

## Scope dan status

Scope Upload Data selesai secara kode dan diverifikasi pada database lokal/development. Fase 5
(`correspondence`, `proxy`, `meetings`, `audit`, `upload`) selesai. Eksekusi berhenti sebelum 16F.

## File diubah

- `app/Access/AccessConfig.php` — menambahkan group rollout `upload`.
- `views/Layout/sidebar/Admin.blade.php` — menu Upload Data memakai gate yang sama dengan route.
- `views/Pages/Upload.blade.php` — token CSRF dan batas tipe `.xlsx` pada input.
- `app/Upload.php` — validasi file, temporary file acak, batas 10 MB, pembersihan file, dan pesan
  error yang ramah pengguna.
- `app/HRD/Http/HrdResponse.php` — mengirim status HTTP 419 secara eksplisit pada SAPI yang
  menurunkannya menjadi 500.
- `development/scripts/access/audit-route-catalog.php` — metadata `Upload-data` menjadi `GET/html`,
  `Proses-Upload` menjadi `POST/redirect`, keduanya memakai `coop.data_import.manage`.
- `app/Access/route-permission-matrix.php` dan `ROUTE-PERMISSION-MATRIX.md` — regenerated.
- `development/tests/Access/AccessRolloutConfigTest.php` — isolasi group upload dan kontrak response.
- `development/tests/Cooperative/UploadTest.php` — validasi extension, ukuran, dan file sementara.

## Compatibility flag dan rollback

Aktifkan hanya pada local/development saat smoke test:

```text
ACCESS_DYNAMIC_AUTHORIZATION=false
ACCESS_DYNAMIC_GROUPS=upload
```

Untuk rollback runtime, kosongkan `ACCESS_DYNAMIC_GROUPS`. Tidak ada migration atau assignment
database pada scope ini. Backup database sebelum perubahan:

- `D:\Laragon\backups\panel.koperasi-ppt.com\16E5-before-upload-20260812-183538.sql`
- SHA-256: `D63901E3BDD49961840665AB4B58220D8719E6C231A29615EE46015B6FF19DF5`

## Kontrak route

| Route | Method | Response | Permission | Perilaku |
|---|---|---|---|---|
| `Upload-data` | `GET` | `html` | `coop.data_import.manage` | Menampilkan form import |
| `Proses-Upload` | `POST` | `redirect` | `coop.data_import.manage` | Memvalidasi dan memproses `.xlsx` |

File yang diupload tidak disimpan sebagai nama/path dari user. Temporary file menggunakan nama acak,
dibaca oleh Spout, lalu dihapus pada blok `finally`. Password, token, dan isi file tidak ditambahkan
ke response.

## Verifikasi

- `vendor/bin/phpunit development/tests/Access/AccessRolloutConfigTest.php development/tests/Cooperative/UploadTest.php`.
- `php -l app/Upload.php` dan `php -l development/scripts/access/audit-route-catalog.php`.
- `php development/scripts/access/audit-route-catalog.php --write`.
- `agent-browser` dengan session Admin tersimpan: buka `Upload-data`, pastikan HTML 200, menu tampil
  ketika flag aktif, dan route lain tidak ikut terbuka. Jangan mengupload file bisnis nyata dalam
  smoke test tanpa fixture yang disetujui.
- POST tanpa CSRF ditolak dengan status HTTP 419; GET ke route POST ditolak dengan status 405.

Hasil smoke browser `agent-browser` pada session Admin tersimpan:

- Desktop `1440x900`: halaman HTML tampil, sidebar mempertahankan menu, Upload Data aktif, form tidak
  overflow, dan tombol switch HRIS tetap terlihat.
- Mobile `390x844`: bottom navigation tampil, form tetap terbaca, input file tidak keluar viewport,
  dan judul tetap dapat dibaca meskipun membungkus dua baris.
- POST tanpa CSRF menghasilkan `419` setelah perbaikan responder.
- Console hanya memunculkan warning dependency legacy Moment/Vue development build; tidak ada
  exception JavaScript yang menghentikan halaman. Warning tersebut bukan perubahan scope Upload dan
  dicatat untuk regresi 16F.
- `graphify update .` setelah integrasi.

## Risiko tersisa

- Proses import lama masih menjalankan tiga jenis update bisnis secara berurutan; rollback otomatis
  per baris bukan bagian scope ini. Gunakan backup sebelum import besar.
- Permission masih menggunakan nama katalog legacy `data_import` agar kompatibel dengan assignment
  yang sudah ada; normalisasi nama permission dapat dilakukan pada 16F dengan migration terpisah.
- `Link.php` tetap dipertahankan sebagai registry kompatibilitas sampai seluruh rollout selesai.

## Rekomendasi tahap berikutnya

Lanjutkan `16F-REGRESI-KEAMANAN-DAN-HANDOFF.md`: jalankan matriks role, uji isolasi seluruh group,
cek CSRF/method/response, dan regresi browser per scope. Jangan mengaktifkan global authorization
atau menghapus adapter legacy sebelum 16F menyatakan aman.
