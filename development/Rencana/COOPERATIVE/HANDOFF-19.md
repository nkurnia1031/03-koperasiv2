# Handoff 19I — Aksesibilitas, Regresi, UAT, dan Handoff Koperasi

`status: selesai-dengan-batasan-uat`
`tanggal: 2026-08-19`
`agy: not used — temporary direct-execution policy`

## Hasil

Defect Toast mobile sudah diperbaiki. Toast kini muncul di atas Bottom Navigation, memiliki jarak
aman dari area perangkat, lebar yang tetap terbaca, dan layering yang lebih tinggi daripada
navigation. Pesan audit tidak disembunyikan atau dipendekkan.

Perubahan hanya berada pada shell visual dan kontrak regresi. Tidak ada perubahan formula, endpoint,
permission, saldo, histori, atau aturan penghapusan Simpanan.

## File berubah pada tahap 19I

- `assets/mine/Toast.min.css`
- `views/Layout/head.blade.php`
- `development/tests/Cooperative/Regression/MobileToastContractTest.php`
- `development/Rencana/19I-AKSESIBILITAS-REGRESI-UAT-DAN-HANDOFF.md`
- `development/Rencana/19-README-ORKESTRASI-REDESIGN-KOPERASI.md`
- `development/Rencana/COOPERATIVE/HANDOFF-19.md`

## Kontrak visual yang ditutup

- Mobile Toast memakai `bottom: calc(4.25rem + env(safe-area-inset-bottom) + .75rem)`.
- Toast memakai `z-index: 1050`, di atas Bottom Navigation `z-index: 1040`.
- Lebar mobile dibatasi dengan margin horizontal `.75rem`.
- `prefers-reduced-motion: reduce` menonaktifkan transisi Toast.
- Pesan success, error, dan permission tetap menggunakan komponen Toast yang sama.
- Link stylesheet memakai `filemtime` query version agar browser production tidak memakai CSS lama
  setelah file release di-upload.

## Verifikasi

- Graphify query:
  `graphify query "19I toast mobile Bottom Navigation notification Toast shell z-index safe area accessibility regression cooperative" --budget 3500`
- Graphify path:
  `graphify path "Link.php" "AccessRouteGuard"`
- Test fokus Toast: 2 test, 7 assertion, lulus.
- Test navigasi visual: 3 test, 11 assertion, lulus.
- Full PHPUnit: 185 test, 4.214 assertion, 6 skipped.
- `git diff --check` lulus; warning yang ada hanya normalisasi line ending Windows pada file lama.
- Graphify update lulus: 4.186 nodes, 5.816 edges, 498 communities.

## Browser/UAT

Scope yang ditetapkan: `kjppt-preprod-19i-regression`, memakai `agent-browser` dan viewport
`390x844` serta `360x800`. Session Admin tersimpan kedaluwarsa dan login ulang demo lokal tertahan
oleh alur login, sehingga tidak boleh menyatakan visual interaktif atau mutation UAT lulus.

UAT yang tersisa:

1. Dengan session Admin valid, buka Simpanan pada dua viewport mobile.
2. Jalankan aksi aman/disposable yang menghasilkan Toast sukses, error, dan permission.
3. Pastikan Toast seluruhnya terlihat di atas Bottom Navigation saat halaman discroll.
4. Pastikan tidak ada horizontal overflow, error console, atau pesan SQL mentah.
5. Ulangi pada database disposable untuk aksi penghapusan Admin dan actor non-Admin.

## Rekomendasi

Lanjutkan ke `development/Rencana/99-UAT-ROLLOUT-DAN-HANDOFF.md` sebagai UAT terbatas, bukan production sign-off.
Production tetap NO-GO sampai session browser valid, UAT mutation Simpanan, dan backup/restore
production diverifikasi operator.
