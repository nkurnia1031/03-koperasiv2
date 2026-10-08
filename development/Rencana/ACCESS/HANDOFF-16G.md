# Handoff 16G - Route Catalog dan Adapter Link.php

## Status

Fondasi route catalog selesai pada local/development, 19 Agustus 2026. Ini bukan izin untuk
mengaktifkan seluruh feature flag pada production.

## Perubahan

- `development/scripts/access/audit-route-catalog.php` menulis metadata `rollout_group` untuk route legacy.
- `app/Access/Kernel/AccessRouteCatalog.php` menyediakan daftar group dari matrix catalog.
- `app/Access/AccessConfig.php` memakai group dari catalog dan hanya memakai constant legacy sebagai
  fallback artifact.
- Rollout pertama `profile` diaktifkan hanya pada `.env` local/development untuk validasi; flag
  rollback adalah mengosongkan `ACCESS_DYNAMIC_GROUPS`.
- `development/tests/Access/AccessSecurityRegressionTest.php` memastikan group berasal dari catalog, tidak
  overlap, dan route penting tetap tercatat.
- Matrix dan dokumentasi route diregenerasi memakai `php development/scripts/access/audit-route-catalog.php --write`.

## Compatibility

- `Link.php` tetap dipakai untuk `route -> class/method` dan fallback ketika `ACCESS_DYNAMIC_GROUPS`
  kosong.
- Tidak ada perubahan URL, controller bisnis, payload, schema transaksi, formula, atau data.
- Jangan mengaktifkan `ACCESS_DYNAMIC_AUTHORIZATION=true` di production.
- Rollout tetap memakai group satu per satu. Jika gagal, kosongkan `ACCESS_DYNAMIC_GROUPS`; assignment
  database tidak dihapus.

## Verifikasi

- `php -l` untuk AccessConfig, AccessRouteCatalog, dan audit script: lulus.
- Access suite: 33 test, 2.575 assertion, 1 skip existing: lulus.
- Full suite: 188 test, 4.551 assertion, 6 skip existing: lulus.
- Browser session `kjppt-16g-route-catalog`: Profil HTML, Simpanan API JSON, HRD Dashboard HTML,
  1440x900, dan 390x844: lulus.
- Browser session `kjppt-16g-profile-rollout`: Profil dan Beranda HTML pada 1440x900 serta Profil
  390x844: lulus; tidak ada horizontal overflow.
- Artefak browser:
  - `development/test-results/uat-16g-profile-1440.png`
  - `development/test-results/uat-16g-hrd-1440.png`
  - `development/test-results/uat-16g-profile-390.png`
  - `development/test-results/uat-16g-profile-rollout-1440.png`
  - `development/test-results/uat-16g-beranda-rollout-1440.png`
  - `development/test-results/uat-16g-profile-rollout-390.png`

## Risiko tersisa

- Array `akses` masih berada di `Link.php` untuk kompatibilitas dan rollback.
- Group baru seperti `guestbook`, `feedback`, `content`, `inventory`, `settings`, dan `system`
  sudah tercatat, tetapi belum boleh diaktifkan tanpa review assignment role dan browser scope.
- Migrasi otorisasi penuh belum selesai hanya karena metadata catalog sudah tersedia.
- Production belum mengaktifkan `ACCESS_DYNAMIC_GROUPS`; jangan menyalin konfigurasi local secara
  otomatis.

## Rekomendasi

Rollout `profile` sudah menjadi scope pertama. Setelah browser smoke dan regression gate tercatat,
lanjutkan ke `session` dengan session browser terpisah. Jangan menghapus `akses` dari `Link.php`
sebelum seluruh group dan UAT final lulus.

## Catatan eksekusi

- `agy: not used — temporary direct-execution policy`.
