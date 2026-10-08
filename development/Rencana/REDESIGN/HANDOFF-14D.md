# Handoff 14D — Redesign HRIS Karyawan

- Status: visual regression ESS selesai pada 12 Agustus 2026; acceptance kamera/GPS perangkat
  nyata masih pending karena browser uji tidak memberi izin perangkat.
- Skill: `redesign-existing-projects`, commit `e988add20dab0fa97d7a76781c48961c8184288e`.
- Perubahan: skip link shell, ESS, Absensi, Cuti, Lembur, dan Perjalanan Dinas.
- Kamera absensi tetap wajib, maksimum frame visual 360px, `getUserMedia`, GPS, endpoint,
  payload, dan validasi tidak diubah.
- ESS mendapat wrapper `kj-page` dan action/status hierarchy yang scoped.
- Business Trip mobile memakai region tabel focusable, petunjuk horizontal scroll, dan `text-nowrap`
  agar tabel tetap terbaca tanpa memperlebar halaman.
- Bug ditemukan dan diperbaiki: script Cuti kurang satu `)` pada callback `forEach`, menyebabkan
  `SyntaxError: missing ) after argument list`.
- Bukti manual `agent-browser`: ESS, Absensi, Cuti, Lembur, dan Perjalanan Dinas pada employee
  impersonation; desktop dan mobile tidak overflow. Kamera/GPS menampilkan state wajib yang benar,
  tetapi permission perangkat tidak tersedia di lingkungan uji.
- Bukti otomatis: `npm --prefix development run browser:employee-ess -- --workers=1` lulus 6/6 pada desktop, tablet,
  dan mobile; PHPUnit HRD ESS/Attendance/Leave/Overtime/BusinessTrip lulus 21 test dan 73 assertion.
- Bukti lint: `php -l` pada view Cuti dan Perjalanan Dinas lulus; `node --check` untuk test/helper
  browser lulus.
- Tidak ada perubahan schema, route, permission, service, repository, atau kalkulasi.
- Anomali skip link sudah diperbaiki dari bukti screenshot.
- Gap domain PDF tetap mengikuti `development/Rencana/PDF-CROSSCHECK-2026-08-11.md`.
- Rekomendasi berikutnya: `14E-REDESIGN-HRIS-ADMIN.md`, lalu berhenti setelah satu tahap.
