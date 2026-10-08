# Handoff 14B - Design System dan Komponen Dasar

- Tanggal: 9 Agustus 2026.
- Branch/worktree: worktree aktif pengguna; tidak dibuat branch atau commit baru.
- Skill: `redesign-existing-projects` commit
  `e988add20dab0fa97d7a76781c48961c8184288e`, SHA-256
  `98AD3E5B051BFB71B2795F7E8A6AA0D32B51EE095606C098A4B2822AC07926C9`.
- Migration/schema/data: tidak ada perubahan.
- File aplikasi baru: `assets/mine/kjppt-design-system.css` dan
  `assets/mine/kjppt-ui.js`.
- Artefak test baru: `development/tests/HRD/DesignSystem/DesignSystemContractTest.php` dan
  `development/tests/HRD/DesignSystem/fixtures/preview.html`.
- Perubahan di luar owned paths: hanya status/handoff pada dokumen orkestrasi.

## Kontrak yang dihasilkan

- Semua komponen bersifat opt-in melalui `.kj-app` atau prefix `.kj-`; tidak ada override
  global terhadap Bootstrap, SB Admin, `body`, atau tabel lama.
- Palet, tipografi, spacing, radius, shadow, focus ring, z-index, motion, reduced motion, dan
  angka tabular menjadi sumber tunggal.
- Komponen tersedia untuk page header, action bar, panel, metric, tombol/loading, field/error,
  status, empty/error/loading state, skeleton, dan tabel responsif.
- `window.KJPPTUI` hanya menyediakan helper eksplisit untuk state tombol/form dan validasi.
  Tidak ada auto-init, request jaringan, akses endpoint, atau perubahan aturan bisnis.
- Plus Jakarta Sans menggunakan fallback sistem dan stylesheet tidak melakukan `@import`.

## Verifikasi

- Contract test: 6 test, 85 assertion, 0 gagal.
- PHPUnit penuh: 86 test, 518 assertion, 5 skipped fixture login eksternal, 0 gagal.
- PHP lint: valid.
- JavaScript `node --check`: valid.
- Kontras pasangan teks utama diuji minimal WCAG AA; focus-visible dan reduced-motion diuji
  sebagai kontrak statis.
- Preview internal mencakup desktop/mobile-responsive CSS, form invalid, loading, status,
  metric, tabel scroll, dan empty state tanpa dependency eksternal.
- Browser screenshot tidak dibuat karena kontrol browser in-app tidak tersedia pada sesi ini.
  Karena aset baru belum dihubungkan ke layout mana pun, halaman produksi tetap identik.

## Batas untuk tahap 14C

- Hubungkan stylesheet/script hanya pada shell HRIS, bukan layout koperasi secara global.
- Ambil screenshot sebelum pemasangan dan setelah pemasangan pada 1440x900, 1024x768,
  390x844, dan 360x800 saat browser automation tersedia.
- Gunakan kelas yang ada sebelum menambah komponen baru. Jangan memindahkan business logic,
  route, permission, kamera, GPS, atau kontrak API.
- Jangan menghapus CSS lama secara massal. Koreksi shell dilakukan bertahap sesuai ownership
  `14C`, lalu jalankan regresi HTML/JSON dan role Admin/karyawan.

## Rekomendasi

Jalankan `14C-SHELL-NAVIGASI-HRIS.md` saja, lalu berhenti.
