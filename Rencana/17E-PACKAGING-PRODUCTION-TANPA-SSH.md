# 17E — Packaging Production Tanpa SSH

Status: **manifest dan prosedur dokumentasi tersedia; deployment acceptance pending**.

## Hasil akhir

`Cara_Mulai.md` dan manifest release menjelaskan file wajib upload, file yang dilarang, backup,
upload manual, migration web, verifikasi, dan shutdown flag. `.env` production, upload, backup,
data user, permission hosting, kredensial, browser state, dump, tests, `ref/`, `Rencana/`, `.git`,
`.agents`, `.codex`, `graphify-out`, `node_modules`, cache, dan report tidak diupload.

## Depends, query, ownership

Depends on `17A`, `18F`, `17D`. Jalankan `graphify query "production deployment manifest env migration guide asset" --budget 3500`.
Owned paths: `Cara_Mulai.md`, `Rencana/OPERASIONAL/RUNBOOK-ROLLOUT-ROLLBACK.md`, manifest release.
Dilarang mengubah `.env`, vendor source, business schema, atau upload.

## Manifest wajib

Upload `deployment/` sekali sebagai updater stabil, lalu upload `app/`, `assets/`, `db/migrations/`, `views/`, `vendor/`, `Link.php`, `index.php`,
`phinx.php`, `composer.json`, `composer.lock` bila ada, `.htaccess` bila dipakai, dan asset panduan
lokal di `assets/guides/`. Asset Driver.js tidak lagi menjadi bagian release setelah `18E`.
Jangan menimpa konfigurasi production.

Untuk release berikutnya, gunakan `php scripts/build-release-zip.php`. ZIP wajib memiliki
`release-manifest.json`; folder `deployment/` tidak boleh masuk ZIP karena updater harus tetap
tersedia ketika aplikasi ditimpa. Setelah upload ZIP, migration database tetap dijalankan terpisah
dengan backup database terverifikasi.

## Prosedur

Backup dari Migration Web → simpan checksum → upload release → pastikan `mysqldump`/`mysql` dan
folder privat tersedia → aktifkan flag/secret sementara → Migrasi Pending → smoke login/HTML/API
→ matikan flag dan secret → simpan bukti di luar repository. Jika binary/backup tidak siap, STOP.

## Verifikasi

Checklist file, permissions, response, backup, migration status, restore drill, dan browser scope
deployment. Handoff tidak pernah memuat secret.

## Upload ZIP release

Upload ZIP dilakukan melalui updater stabil pada `deployment/release-updater.php`. Folder
`deployment/` wajib diunggah satu kali dan tidak boleh masuk ZIP. Updater memvalidasi manifest,
checksum, batas ukuran, path traversal, dan symbolic link; backup file terdampak dibuat di luar
web root dan kegagalan penerapan memicu pemulihan file otomatis. Upload ZIP tidak menjalankan
migration database; lakukan backup dan **Migrasi Pending** secara terpisah.
