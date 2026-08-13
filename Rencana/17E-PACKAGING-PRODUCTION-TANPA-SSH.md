# 17E — Packaging Production Tanpa SSH

Status: **manifest dan prosedur dokumentasi tersedia; deployment acceptance pending**.

## Hasil akhir

`Cara_Mulai.md` dan manifest release menjelaskan file wajib upload, file yang dilarang, backup,
upload manual, migration web, verifikasi, dan shutdown flag. `.env` production, upload, backup,
data user, permission hosting, kredensial, browser state, dump, tests, `ref/`, `Rencana/`, `.git`,
`.agents`, `.codex`, `graphify-out`, `node_modules`, cache, dan report tidak diupload.

## Depends, query, ownership

Depends on `17A`, `17B`, `17D`. Jalankan `graphify query "production deployment manifest env migration asset" --budget 3500`.
Owned paths: `Cara_Mulai.md`, `Rencana/OPERASIONAL/RUNBOOK-ROLLOUT-ROLLBACK.md`, manifest release.
Dilarang mengubah `.env`, vendor source, business schema, atau upload.

## Manifest wajib

Upload `app/`, `assets/`, `db/migrations/`, `views/`, `vendor/`, `Link.php`, `index.php`,
`phinx.php`, `composer.json`, `composer.lock` bila ada, `.htaccess` bila dipakai, dan asset Driver.js
lokal. Jangan menimpa konfigurasi production.

## Prosedur

Backup dari Migration Web → simpan checksum → upload release → pastikan `mysqldump`/`mysql` dan
folder privat tersedia → aktifkan flag/secret sementara → Migrasi Pending → smoke login/HTML/API
→ matikan flag dan secret → simpan bukti di luar repository. Jika binary/backup tidak siap, STOP.

## Verifikasi

Checklist file, permissions, response, backup, migration status, restore drill, dan browser scope
deployment. Handoff tidak pernah memuat secret.
