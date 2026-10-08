# Handoff 16B - Fondasi RBAC Lintas Workspace

## Status

Selesai pada 12 Agustus 2026.

## Perubahan

- `app/Access/**` menjadi kernel akses netral.
- `RbacPermissionGate` menjadi adapter ke kernel baru.
- Migration `20260812011000_access_dynamic_rbac_foundation` menambah metadata permission/role,
  assignment actor, role koperasi, scope global Super Admin, dan audit append-only.
- Katalog route 16A disinkronkan idempoten ke `hr_permissions`.
- Policy membership boundary dan self-escalation tersedia.

## Compatibility

`ACCESS_DYNAMIC_AUTHORIZATION` default tetap mati. Bila assignment aktif ditemukan, permission
yang tidak ada tetap ditolak; fallback legacy hanya digunakan jika akun belum memiliki assignment.
Dispatcher dan sidebar belum dialihkan massal ke permission dinamis—itu scope 16C-16E.

## Verifikasi

- `phinx migrate -e testing`: lulus.
- `phinx rollback -e testing -t 20260812010000` lalu migrate: lulus.
- PHPUnit: 100 test, 598 assertion, 5 skipped.
- Access/RBAC focused tests: 7 test, 14 assertion.
- Katalog testing: 103 permission aktif, 54 cooperative, 49 HRD.
- PHP lint dan diff check: lulus.

## Rekomendasi

Lanjutkan `16C-RUNTIME-ROUTE-DAN-NAVIGASI.md`, lalu 16D, 16E, dan 16F. Setelah seluruh 16
selesai, baru perbarui `15-BROWSER-TEST-PER-MODUL.md` berdasarkan permission yang benar-benar
aktif dan jalur denial yang tersedia.
