# Handoff 14D — Redesign HRIS Karyawan

- Status: vertical slice UI selesai pada 11 Agustus 2026.
- Skill: `redesign-existing-projects`, commit `e988add20dab0fa97d7a76781c48961c8184288e`.
- Perubahan: skip link shell, ESS, Absensi, Cuti, Lembur, dan Perjalanan Dinas.
- Kamera absensi tetap wajib, maksimum frame visual 360px, `getUserMedia`, GPS, endpoint,
  payload, dan validasi tidak diubah.
- ESS mendapat wrapper `kj-page` dan action/status hierarchy yang scoped.
- Tidak ada perubahan schema, route, permission, service, repository, atau kalkulasi.
- Browser visual check yang diminta pengguna harus dilanjutkan pada sesi berikutnya; anomaly
  skip link sudah diperbaiki dari bukti screenshot.
- Gap domain PDF tetap mengikuti `Rencana/PDF-CROSSCHECK-2026-08-11.md`.
- Rekomendasi berikutnya: `14E-REDESIGN-HRIS-ADMIN.md`, lalu berhenti setelah satu tahap.
