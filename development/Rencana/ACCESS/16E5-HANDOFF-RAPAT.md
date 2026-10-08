# Handoff 16E Fase 5 — Rapat

## Status

Scope Notulen Rapat selesai secara kode dan diverifikasi pada database lokal/development.
Fase 5 belum selesai penuh; audit/log dan upload belum dikerjakan. Berhenti sebelum scope
berikutnya.

## Perubahan

- `app/Access/AccessConfig.php` menambahkan group `meetings` untuk tiga Notulen Rapat.
- Sidebar Admin hanya menampilkan Notulen yang lolos permission saat group aktif.
- Route matrix yang sudah ada dipakai apa adanya:
  - view/API: `coop.governance.view`;
  - CRUD: `coop.governance.manage`;
  - cetak/XLSX: `coop.governance.export`.
- Tidak ada perubahan schema atau migration baru; permission dan assignment sudah tersedia dari
  migration RBAC sebelumnya.
- `development/tests/Access/AccessRolloutConfigTest.php` menambahkan kontrak isolasi group `meetings`.

## Feature flag dan rollback

```text
ACCESS_DYNAMIC_AUTHORIZATION=false
ACCESS_DYNAMIC_GROUPS=profile,session,members,governance,people,savings,shu,umroh,correspondence,proxy,meetings
```

Uji terisolasi dapat memakai `meetings` bersama group stabil lain. Untuk rollback runtime,
kosongkan `ACCESS_DYNAMIC_GROUPS`; tidak ada migration schema yang perlu di-rollback.

Backup sebelum scope dibuat di luar repository:

- Path: `D:\Laragon\backups\panel.koperasi-ppt.com\16E5-before-rapat-20260812-175202.sql`
- Ukuran: 12,020,236 bytes.
- SHA-256: `E4AD89FF0D626589854CEF68A1D03B65997F6B4281F42F5092DBD57205CCBBB6`.

## Verifikasi

- `php -l` PHP yang berubah: wajib lulus.
- Contract test: `vendor/bin/phpunit development/tests/Access/AccessRolloutConfigTest.php`.
- Browser scope wajib memakai `agent-browser` dengan session Admin tersimpan.
- Uji tiga halaman HTML, tiga API, dan export XLSX; jangan mencampur scope audit/log/upload.
- Jalankan `graphify update .` setelah perubahan.

## Rekomendasi berikutnya

Lanjutkan scope audit/log. Setelah itu baru scope upload, lalu evaluasi kesiapan 16F.
