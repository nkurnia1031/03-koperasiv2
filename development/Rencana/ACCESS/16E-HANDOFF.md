# Handoff 16E Fase 4

## Status

Fase `auth/public/profile/session`, fase 2 (`anggota/pengurus/pengawas/pegawai`), fase 3
(`simpanan/SHU/export`), dan fase 4 (`Tabungan Umroh/paket/jadwal/tiket`) selesai pada 12
Agustus 2026. Tahap 16E belum selesai penuh; agent berikutnya melanjutkan surat, rapat, audit/log,
dan upload, bukan langsung 16F.

## File diubah

- `app/Access/AccessConfig.php`
- `app/Access/AccessPermissionGate.php`
- `app/Access/Kernel/NavigationProvider.php`
- `app/SHUController.php`
- `app/PaketUmrohController.php`
- `app/JadwalUmrohController.php`
- `index.php`
- `db/migrations/20260812014000_access_umroh_permission_scopes.php`
- `db/migrations/20260812013000_access_cooperative_role_mapping.php`
- `development/tests/Access/AccessRolloutConfigTest.php`
- `development/tests/Cooperative/SHUControllerTest.php`
- `development/tests/Access/UmrohPermissionDatabaseTest.php`
- `development/Rencana/16E-MIGRASI-KOPERASI-DAN-HRIS.md`
- `development/Rencana/ACCESS/16E-MIGRATION-FLAGS.md`
- `views/Layout/sidebar/Admin.blade.php`
- `views/Layout/sidebar/Anggota.blade.php`
- `views/Layout/sidebar/MobileCooperative.blade.php`
- `views/Pages/SHU/Index.blade.php`
- `app/Access/route-permission-matrix.php`

## Migration dan bootstrap

Migration sudah berhasil `migrate` pada environment `testing` dan `development`. Role Koperasi
system dibuat idempotent dari level legacy, permission route matrix dipasangkan ke role, dan
assignment aktif dibuat untuk akun existing. Rollback tidak menghapus assignment akun.

Role yang dibuat/diaktifkan: Admin, Ketua, Wakil Ketua, Sekretaris, Bendahara I/II, Bendahara,
Pengawas, Manajemen, dan Anggota Koperasi.

## Feature flag

Default tetap legacy. Untuk uji terisolasi:

```text
ACCESS_DYNAMIC_AUTHORIZATION=false
ACCESS_DYNAMIC_GROUPS=profile,session,members,governance,people,savings,shu,umroh
```

Rollback cukup kosongkan `ACCESS_DYNAMIC_GROUPS`. Jangan mengaktifkan global switch di production.

## Route yang dimigrasikan pada fase 2

- `members`: `Anggota`, `Anggota-Api`, `Anggota-CRUD`, `Anggota-Cetak`, `Anggota-XLSX`.
- `governance`: Pengurus dan Pengawas beserta API, CRUD, cetak, dan XLSX.
- `people`: Pegawai beserta API, CRUD, cetak, dan XLSX.

`CatatanPengawas`, notulen, feedback, Umroh, dan domain export lain belum termasuk pada fase 2.

## Route yang dimigrasikan pada fase 3

- `savings`: `Simpanan`, `Simpanan-Api`, `Simpanan-CRUD`, `Simpanan-Cetak`,
  `Simpanan-XLSX`, `Simpanan-MassAdd`, `Simpanan-MassDelete`, dan `Simpanan-HapusTahun`.
- `shu`: `SHU`, `SHU-Api`, `SHU-CRUD`, `SHU-Cetak`, dan `SHU-XLSX`.

`savings` dan `shu` memakai permission berbeda untuk view, manage, delete, dan export. Anggota
tidak mendapat permission export/mutasi berdasarkan mapping route matrix.

## Route yang dimigrasikan pada fase 4

- `umroh`: Tabungan Umroh anggota dan admin, paket, jadwal, tiket, brosur, dan export.
- Permission self-service anggota: `coop.umroh.member.view`, `coop.umroh.member.manage`,
  `coop.umroh.member.approve`, dan `coop.umroh.brochure.view`.
- Permission admin tetap terpisah: `coop.umroh.manage`, `coop.umroh.approve`,
  `coop.umroh.export`, serta hard delete paket/jadwal.
- Metadata route diperbaiki berdasarkan pemanggilan aktual: detail/list tiket memakai `GET`,
  setoran/status memakai `POST`, API memakai JSON, dan URL API tanpa query tetap aman.

Migration `20260812014000_access_umroh_permission_scopes` sudah berhasil `up`, `down`, `up` pada
testing dan `up` pada development. Role `cooperative_member` tidak lagi menerima permission
Umroh admin yang luas.

## Verifikasi

- `php -l` seluruh file PHP fase 1: lulus.
- PHPUnit Access rollout terfokus: 6 tests, 28 assertions, lulus; scope SHU anggota: 1 test,
  3 assertions, lulus. (Catatan historis fase 3.)
- PHPUnit seluruh suite fase 4: 115 tests, 687 assertions, 6 skipped, lulus.
- PHPUnit fase 4: rollout 7 development/tests/43 assertions dan database permission 2 development/tests/8 assertions,
  1 skipped karena database `testing` belum memiliki assignment aktif `cooperative_member`,
  lulus.
- Migration testing/development: lulus.
- Query development memastikan role mapping dan assignment bootstrap tersedia.
- Unit test rollout group fase 2 memverifikasi anggota, governance, dan people dapat diaktifkan
  independen tanpa membuka domain lain.
- Unit test rollout group fase 3 memverifikasi `savings` dan `shu` terpisah, serta scope SHU anggota.
- Browser smoke memakai `agent-browser` session Admin untuk empat halaman Umroh, API anggota/admin,
  API paket/jadwal tanpa query, dan XLSX paket/jadwal. Semua route yang diuji HTTP 200; API memakai
  `application/json`, export memakai MIME XLSX dan Content-Disposition attachment.

## Risiko tersisa

- Surat, rapat, audit/log, upload, dan domain lain masih memakai adapter `Link.php`.
- Sidebar Koperasi untuk domain yang belum diaktifkan masih legacy.
- Method/response pada matrix yang diinferensikan harus diverifikasi sebelum setiap group rollout.
- Migration mapping belum merupakan pengganti audit membership per route.

## Rekomendasi berikutnya

Lanjutkan 16E fase 5 (`surat, rapat, audit/log, dan upload`) satu domain per test scope. Setelah
coverage seluruh domain, baru kerjakan `16F-REGRESI-KEAMANAN-DAN-HANDOFF.md`.
