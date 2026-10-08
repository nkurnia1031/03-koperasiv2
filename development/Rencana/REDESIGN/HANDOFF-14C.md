# Handoff 14C — Shell dan Navigasi HRIS

- Status: shell sudah tersedia pada worktree aktif; tidak dilakukan rewrite ulang.
- Skill: `redesign-existing-projects`, commit `e988add20dab0fa97d7a76781c48961c8184288e`.
- Owned paths yang relevan: `views/Layout/head.blade.php`, `views/Layout/html.blade.php`,
  `views/Layout/sidebar/HRD.blade.php`, `assets/mine/kjppt-hris-shell.css`, dan
  `assets/mine/kjppt-hris-shell.js`.
- Kontrak dipertahankan: route HTML/API, CSRF, permission, workspace session, kamera, GPS,
  formula, dan business logic tidak diubah.
- Shell tersedia: topbar HRIS KJPPT, sidebar desktop, drawer mobile, bottom navigation,
  active state, workspace switch, logout, skip link, focus return, reduced motion, dan footer.
- Catatan PDF: kebutuhan domain PDF tidak diimplementasikan di shell; gap dicatat di
  `development/Rencana/PDF-CROSSCHECK-2026-08-11.md`.
- Browser test: ditunda sesuai instruksi pengguna. Hasil terakhir tetap tersedia di
  `development/Rencana/15-BROWSER-TEST-PER-MODUL.md`.
- Rekomendasi: lanjut ke `14D-REDESIGN-HRIS-KARYAWAN.md`, lalu berhenti setelah satu tahap.
