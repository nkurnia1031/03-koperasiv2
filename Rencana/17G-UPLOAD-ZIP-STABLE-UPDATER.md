# 17G — Upload ZIP dan Stable Updater

Status: **implementasi awal selesai; acceptance production tetap wajib dilakukan pada host nyata**.

## Hasil akhir

Admin dapat mengunggah ZIP release dari halaman `Migration-Web`. ZIP divalidasi melalui
`release-manifest.json`, checksum SHA-256, batas ukuran, path yang diizinkan, entry duplikat,
path traversal, dan symbolic link. File yang sedang dipakai aplikasi dapat diganti karena
proses upload berjalan pada `deployment/release-updater.php`, bukan pada controller aplikasi
yang ikut diperbarui.

Updater stabil tidak bergantung pada Composer, database, controller, atau view aplikasi.
Folder `deployment/` wajib diunggah sekali ke production dan wajib dilarang masuk ke semua ZIP
release berikutnya. Migration database tidak dijalankan otomatis oleh upload ZIP.

## Dependensi

Depends on: `17A-MIGRATION-WEB-BACKUP-ROLLBACK.md`, `17E-PACKAGING-PRODUCTION-TANPA-SSH.md`.

Sebelum membaca source, jalankan:

```text
graphify query "ZIP release stable updater migration web backup manifest deployment" --budget 4000
```

Browser/visual wajib memakai `agent-browser` dengan session scope `kjppt-preprod-17g-release`.

## Owned paths

Boleh disentuh oleh tahap ini:

- `deployment/release-updater.php`;
- `deployment/ReleaseUpdaterPolicy.php`;
- `deployment/.htaccess`;
- `app/MigrationWebRunner.php`;
- `app/MigrationWebController.php`;
- `views/Pages/Migration/Web.blade.php`;
- `scripts/build-release-zip.php`;
- `scripts/verify-release-zip.php`;
- `Cara_Mulai.md`;
- dokumen operasional dan test release.

Jangan disentuh:

- `.env` production;
- `upload/`, cache, backup database, dan data user;
- migration bisnis atau schema tanpa rencana terpisah;
- `vendor/` sebagai hasil edit manual;
- updater stabil saat membangun ZIP release.

## Kontrak paket

Root ZIP wajib memiliki `release-manifest.json` dengan bentuk minimal:

```json
{
  "schema": 1,
  "release_id": "20260813-120000",
  "files": [
    {"path": "app/Example.php", "sha256": "64-karakter-hex"}
  ],
  "delete": [],
  "notes": "optional"
}
```

Path yang dapat dikirim hanya `app/`, `assets/`, `db/migrations/`, `views/`, `vendor/`, serta
file root `Link.php`, `index.php`, `phinx.php`, `composer.json`, `composer.lock`, dan `.htaccess`.
`.env`, `deployment/`, data upload, backup, cache, test, `Rencana/`, dan kredensial selalu ditolak.

## Alur operator

1. Jalankan `scripts/build-release-zip.php` dari development.
2. Validasi paket dengan `php scripts/verify-release-zip.php <release.zip>` dan simpan SHA-256 ZIP di luar repository.
3. Upload `deployment/` dan `.htaccess` stabil sekali ke production jika belum tersedia.
4. Konfigurasikan `MIGRATION_WEB_ENABLED=true`, `MIGRATION_WEB_SECRET` minimal 32 karakter,
   dan `MIGRATION_WEB_RELEASE_DIR` di luar web root.
5. Login Admin, buka `Migration-Web`, pilih ZIP, masukkan secret, lalu pilih **Validasi & Terapkan**.
6. Verifikasi login, halaman HTML, API, log, dan status release.
7. Jika release membawa migration, buat backup database dari Migration Web lalu jalankan **Migrasi Pending**.
8. Matikan flag dan secret sementara setelah operasi selesai.

Updater membuat backup file terdampak dan journal di folder privat sebelum mengganti file. Jika
verifikasi setelah penerapan gagal, file yang telah diganti dipulihkan otomatis. Restore database
tetap menggunakan mekanisme `17A`; rollback ZIP tidak membatalkan migration database.

## Keamanan dan kegagalan

- CSRF session `_migration_web_csrf`, token HMAC berumur 10 menit, secret Admin, dan lock proses wajib.
- ZIP terlalu besar, manifest hilang, checksum salah, path traversal, symbolic link, atau path terlarang ditolak.
- Folder release tidak boleh berada di web root; production tanpa folder privat harus berhenti.
- Updater tidak menampilkan stack trace, path server, SQL, secret, atau nama file sensitif kepada pengguna.
- Upload ulang dengan `release_id` berbeda aman; operator harus menghindari duplikasi release tanpa verifikasi.
- Jika updater atau ekstensi ZIP tidak tersedia, tidak ada file aplikasi yang boleh diubah.

## Verifikasi

```powershell
php -l deployment\release-updater.php
php -l deployment\ReleaseUpdaterPolicy.php
php -l app\MigrationWebRunner.php
php -l app\MigrationWebController.php
php scripts\build-release-zip.php --release-id=smoke-local
php scripts\verify-release-zip.php ..\kjppt-release-smoke-local.zip
vendor\bin\phpunit tests\Migration --testdox
graphify update .
```

Acceptance: ZIP valid mengubah file pada disposable root; ZIP tanpa manifest, checksum salah,
path `deployment/`, `.env`, traversal, symbolic link, dan oversize ditolak; error saat penerapan
mengembalikan file awal; updater tetap dapat dibuka setelah `index.php` dan `app/` diganti; migration
database tidak berjalan otomatis; release backup/journal berada di luar web root.

## Handoff

```text
Tahap: 17G Upload ZIP Stable Updater
Status: <Selesai|Tertahan>
Release smoke: <hasil>
Security checks: <hasil>
Browser session: kjppt-preprod-17g-release
Files changed: <daftar singkat>
Risiko tersisa: <daftar>
Rekomendasi: jalankan 17F/UAT production-like setelah release directory diverifikasi.
```
