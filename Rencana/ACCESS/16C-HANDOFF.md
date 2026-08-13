# Handoff 16C - Runtime Route dan Navigasi

## Status

Selesai pada 12 Agustus 2026.

## Perubahan

- Katalog route runtime membaca `Rencana/ACCESS/route-permission-matrix.php`.
- `AccessRouteGuard` menangani guest, blocked/unclassified, method, permission, CSRF, dan
  response error HTML/JSON.
- `index.php` memiliki compatibility hook yang aktif hanya saat
  `ACCESS_DYNAMIC_AUTHORIZATION=true`.
- `NavigationProvider` menjadi dasar provider manifest HRIS dan filter menu legacy.
- `NavigationRegistry` HRIS memakai provider baru.

## Compatibility

Feature flag masih default mati. `Link.php` belum di-rewrite dan sidebar koperasi belum
dikonversi massal; perilaku existing tetap berjalan sampai 16E memigrasikan domain.

## Verifikasi

- Focused runtime suite: 21 test, 58 assertion lulus.
- HRIS Admin browser smoke desktop: 1/1 lulus.
- PHP lint dan diff check lulus.

## Rekomendasi

Lanjutkan `16D-UI-ROLE-DAN-PERMISSION.md`. UI role/permission harus memakai permission
`access.role.manage`, `access.assignment.manage`, dan `access.audit.view` dari 16B.
