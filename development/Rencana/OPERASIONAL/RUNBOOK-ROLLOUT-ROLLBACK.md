# Runbook Rollout dan Rollback Production

## Preflight

1. Pastikan release sudah diuji dan production `.env` tidak akan ditimpa.
2. Pastikan `mysqldump`, `mysql`, folder backup privat, permission write, dan secret sementara tersedia.
3. Buka Migration Web sebagai Admin, buat backup manual, download, dan verifikasi SHA-256.
4. Jika preflight gagal, jangan upload/migrate.

## Rollout tanpa SSH

Upload hanya manifest pada `development/Cara_Mulai.md`. Aktifkan migration web sementara, jalankan **Migrasi
Pending**, catat before/after, uji login, workspace, halaman HTML, endpoint API, dan logout. Matikan
`MIGRATION_WEB_ENABLED` serta secret setelah selesai.

## Rollback

Untuk migration yang baru dijalankan melalui runner, pilih **Rollback Batch Terakhir** setelah
backup baru dibuat. Runner menolak bila status database berubah di luar manifest. Untuk kerusakan
data, pilih **Pulihkan Backup Terakhir Terverifikasi** setelah konfirmasi dua langkah dan koordinasi
operator. Jangan menghapus database atau mengganti `.env`.

## Bukti

Simpan release ID, waktu, actor, backup ID/SHA-256, status migration, smoke test, dan keputusan
GO/NO-GO di luar repository. Password, secret, dump, session browser, dan SQL mentah tidak boleh
masuk bukti.
