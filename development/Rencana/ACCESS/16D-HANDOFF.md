# Handoff 16D — UI Role dan Permission

## Status

Selesai pada 12 Agustus 2026. Tahap berikutnya `16E-MIGRASI-KOPERASI-DAN-HRIS.md`.

## Scope

Admin dapat membuka menu `Access-Role`, memilih workspace Koperasi/HRIS, melihat role dan
permission yang boleh didelegasikan, membuat/mengubah role custom, memberi atau mencabut assignment,
mengarsipkan/memulihkan role custom, serta melihat audit perubahan.

## File utama

- `db/migrations/20260812012000_access_ui_permissions.php`
- `app/Access/Repositories/AccessRepository.php`
- `app/Access/RoleService.php`
- `app/HRD/Modules/Access/Controllers/AccessController.php`
- `app/HRD/Modules/Access/module.php`
- `views/Pages/Access/Index.blade.php`
- `assets/mine/kjppt-access.css`
- `assets/mine/kjppt-access.js`
- `development/tests/browser/access-role.spec.js`
- `development/tests/HRD/Integration/PermissionManifestDatabaseTest.php`

## Contract

Permission administrasi: `access.role.view`, `access.role.manage`, `access.permission.view`,
`access.assignment.manage`, `access.audit.view`. Permission baru di-seed idempotent dan diberikan
awal kepada role sistem `super_admin`. Semua mutasi melewati CSRF, gate, transaksi service, dan audit.
Role sistem tidak bisa diedit/diarsipkan. Stale update role dan permission ditolak bila data berubah
di tab lain.

## Verifikasi

- `php -l` seluruh PHP 16D: lulus.
- `node --check assets/mine/kjppt-access.js`: lulus.
- Migration testing `down -t 20260812011000` lalu `migrate`: lulus; development migrate: lulus.
- PHPUnit: 105 tests, 633 assertions, 5 skipped.
- Playwright `browser:access-role`: desktop, tablet, mobile 6/6 lulus.
- `agent-browser --session kjppt-admin` memeriksa HTML/API, desktop 1440, tablet 1024, mobile 390;
  field form tablet sempat terjepit lalu diperbaiki dengan layout satu kolom bertahap.

## Compatibility dan batas

Feature flag `ACCESS_DYNAMIC_AUTHORIZATION` tetap default mati. `Link.php`, route koperasi legacy,
catalog permission, formula bisnis, sidebar hardcode global, dan schema transaksi tidak dimigrasikan
di tahap ini. Menu Role & Akses memakai manifest HRD dan provider navigasi yang sudah tersedia.

## Rekomendasi

Jalankan `16E-MIGRASI-KOPERASI-DAN-HRIS.md` satu tahap saja. Agent 16E harus membaca handoff ini,
`00/01/16-README`, menjalankan Graphify dahulu, memuat skill redesign pinned hanya bila mengubah UI,
dan tidak mengaktifkan flag global sebelum coverage route legacy serta rollback teruji.
