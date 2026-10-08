# Handoff 19B — Fondasi UX dan Shell Koperasi

`status: selesai-dengan-batasan-uat`
`tanggal: 2026-08-16`

## Tujuan

Menyatukan shell Koperasi untuk Tamu, Anggota, dan Admin tanpa mengubah business logic.

## Perubahan

- `views/Layout/html.blade.php`: shell koperasi, backdrop drawer, main/footer class, dan asset
  enhancement JavaScript.
- `views/Layout/head.blade.php`: asset shell koperasi dimuat untuk Tamu dan memakai versi file.
- `views/Layout/sidebar/Admin.blade.php`: class shell konsisten, active state `Master-Anggota`,
  dan akses `$data['induk']` lebih aman.
- `views/Layout/sidebar/Anggota.blade.php` dan `tamu.blade.php`: class/sidebar logo konsisten.
- `views/Layout/sidebar/MobileCooperative.blade.php`: bottom navigation Tamu, icon alt state,
  filter permission tetap dipakai untuk akun login.
- `assets/mine/kjppt-cooperative-shell.css`: canvas, sidebar, drawer, backdrop, bottom navigation,
  responsive spacing, safe area, dan reduced motion.
- `assets/mine/kjppt-cooperative-navigation.css`: active/focus/submenu state dengan selector
  yang cocok terhadap wrapper `<nav>`.
- `assets/mine/kjppt-cooperative-shell.js`: drawer open/close, Escape, backdrop, resize, dan
  focus return tanpa mengubah navigasi dasar.
- `development/tests/Cooperative/NavigationVisualContractTest.php`: kontrak asset dan selector baru.

## Graphify dan skill

- Query: `Layout html sidebar Admin Anggota tamu cooperative shell design system mobile bottom navigation active state`
- `graphify update .`: berhasil setelah perubahan.
- Skill: `redesign-existing-projects`, commit terpin sesuai `development/Rencana/REDESIGN/UPSTREAM-LOCK.md`.
- `agy: not used — temporary direct-execution policy`.

## Verifikasi

- PHPUnit penuh: `162 tests`, `4112 assertions`, `6 skipped`, lulus.
- PHPUnit koperasi terfokus: `9 tests`, `22 assertions`, lulus.
- `node --check assets/mine/kjppt-cooperative-shell.js`: lulus.
- `php -l development/tests/Cooperative/NavigationVisualContractTest.php`: lulus.
- `git diff --check`: tidak menemukan whitespace error.
- Browser `agent-browser` Admin desktop `1440x900`: HTML, asset, dan overflow lulus.
- Browser `agent-browser` Admin mobile `390x844`: bottom bar, drawer, Escape, backdrop,
  focus, dan overflow lulus.
- Browser `agent-browser` Tamu mobile `390x844`: bottom bar `Daftar/Login/Menu` dan overflow lulus.
- Artefak: `development/Rencana/temp/19B-admin-desktop.png`, `19B-admin-mobile-closed.png`,
  `19B-admin-mobile-open.png`, `19B-guest-mobile.png`.

## Batasan dan risiko

- Akun Anggota demo `756350` dengan password demo tidak berpindah dari halaman Login pada sesi
  browser ini. Jangan menandai UAT Anggota selesai; ulangi setelah kredensial/session diperbaiki.
- Screenshot di `development/Rencana/temp/` hanya artefak lokal dan tidak untuk upload production.
- Tidak ada perubahan schema, endpoint, permission, formula, atau data.

## Rekomendasi berikutnya

Jalankan `development/Rencana/19C-DATA-QUALITY-DAN-SCHEMA-GATE-KOPERASI.md`. Sebelum domain redesign,
selesaikan keputusan bisnis P0 dari `development/Rencana/COOPERATIVE/AUDIT-UX-2026.md`, khususnya scope
Surat Kuasa, aturan koreksi Simpanan, dan kontrak respons API.
