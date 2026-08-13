# 17A — Migration Web, Backup, Rollback, dan Restore

Status: **implementasi kode selesai; smoke test lokal 13 Agustus 2026 lulus untuk backup dan status**.

Catatan kompatibilitas: server lokal memakai MySQL 5.7 sementara `mysqldump` yang tersedia lebih
baru. Driver menggunakan `--column-statistics=0` agar dump tidak meminta tabel metadata yang tidak
ada pada MySQL 5.7.

## Hasil akhir dan acceptance criteria

Migration Web menyediakan migrasi pending, rollback batch terakhir, backup manual, download, dan
restore backup terakhir terverifikasi. Migration/rollback selalu membuat backup penuh lebih dahulu;
backup gagal berarti operasi diblokir. Backup mencakup schema, data, view, routines, triggers,
events, foreign key, dan binary melalui `mysqldump` dengan argumen terpisah.

Lulus bila Admin dapat menjalankan pending, rollback hanya batch yang dicatat runner, restore
terakhir dengan konfirmasi dua langkah, non-Admin ditolak, file berada di luar web root, checksum
rusak ditolak, dan error tidak membocorkan SQL/path/secret.

## Prerequisite dan Graphify

`MigrationWebRunner`, `MigrationWebController`, `Web.blade.php`, `Link.php`, `phinx.php`, dan
database aktif harus tersedia. Jalankan:

```powershell
graphify query "MigrationWebRunner backup penuh rollback batch restore route" --budget 4000
```

Baca maksimal file tersebut dan `Rencana/OPERASIONAL/BACKUP-RESTORE-DRILL.md`.

## Owned paths

Boleh: `app/MigrationWeb*.php`, `app/MigrationDatabaseBackup.php`, `views/Pages/Migration/**`,
entry migration web di `Link.php`, `tests/Migration/**`, dan drill backup. Jangan menyentuh
business migration, `vendor/`, `.env`, upload, dashboard, atau Driver.js.

## Kontrak

Route lama dipertahankan: `GET Migration-Web`, `POST Migration-Web-Run`. Tambahan:
`POST Migration-Web-Backup`, `POST Migration-Web-Rollback`, `GET Migration-Web-Backup-Download`,
`POST Migration-Web-Restore`. Semua mutasi Admin + CSRF + secret + lock. Rollback memakai manifest
operasi runner dan menolak bila status database berubah di luar manifest; Phinx `rollback(null)`
tidak boleh dipakai karena hanya menurunkan satu migration.

Metadata backup: ID, operasi, waktu, database masked, batch, ukuran, SHA-256, status, actor, dan
correlation ID. Simpan di `MIGRATION_WEB_BACKUP_DIR` di luar web root; development boleh fallback
ke folder sibling. Retensi lima backup hanya dipangkas setelah backup baru berhasil.

## Implementasi dan keamanan

Gunakan `proc_open` array + `bypass_shell`, `MYSQL_PWD` hanya pada child process, `.part` lalu
rename atomik, checksum ulang sebelum download/restore, allow-list backup ID, dan jangan `DROP
DATABASE`. Restore hanya latest verified buatan aplikasi. UI menampilkan migration sebelum/sesudah,
target rollback, dan status backup tanpa output SQL mentah.

## Verifikasi

```powershell
php -l app\MigrationWebException.php
php -l app\MigrationDatabaseBackup.php
php -l app\MigrationWebRunner.php
php -l app\MigrationWebController.php
vendor\bin\phpunit tests\Migration --testdox
vendor\bin\phinx status -e development
```

Uji disposable: backup → import → pending → rollback batch → restore → checksum. Browser scope:
`kjppt-preprod-17a-migration` menggunakan `agent-browser`.

## Handoff

Laporkan binary/versi, folder privat, checksum, status MySQL, hasil test, dan apakah gate restore
terpenuhi. Jangan menulis secret atau dump ke handoff.

## Hasil smoke test lokal 13 Agustus 2026

- MySQL `localhost:3306` dan Apache aktif; status web membaca 31 migration, pending `0`.
- Backup manual berhasil; metadata berstatus `verified`, ukuran `12068481` byte, checksum SHA-256
  diverifikasi cocok, dan folder berada di luar web root.
- Endpoint download mengembalikan HTTP `200`, `application/sql`, `Content-Disposition: attachment`,
  dan ukuran `12068481` byte. CLI download dibatalkan oleh event browser, tetapi header endpoint
  dan checksum sudah diverifikasi melalui request same-origin.
- Tombol pending dengan pending `0` tidak membuat backup/operasi kosong dan tidak mengubah database.
- Restore terhadap database aktif tidak dijalankan karena bersifat overwrite; wajib diuji pada
  database disposable sebelum production GO.

## Hasil disposable drill lengkap 13 Agustus 2026

Database `kjppt_migration_tmp_20260813` dibuat dari snapshot development, berisi 82 tabel dan
31 migration `up`. Urutan yang diuji:

1. Rollback CLI satu migration: menjadi 30 `up`, pending 1, latest `20260812100000`.
2. Backup manual melalui Migration Web: `verified`, checksum cocok.
3. Migrasi pending melalui web: menjadi 31 `up`, pending 0; backup operasi `migrate` tercatat.
4. Restore backup pre-migration melalui web: kembali menjadi pending 1.
5. Migrasi web kedua: kembali 31 `up`, pending 0.
6. Rollback batch terakhir melalui web: kembali 30 `up`, pending 1; `HrDemoFixtures` turun.

Empat operasi web tercatat berurutan (`migrate`, `restore`, `migrate`, `rollback`), seluruh
backup terverifikasi dan checksum cocok. `hr_employees` tetap 7; tabel fixture kembali tidak ada
setelah rollback. Database, dump, dan backup temporary sudah dibersihkan setelah verifikasi.

Drill juga menemukan dan memperbaiki closure request yang sebelumnya membuat `Restore`/`Rollback`
HTTP 422 karena `$request` tidak ditangkap oleh closure controller.
