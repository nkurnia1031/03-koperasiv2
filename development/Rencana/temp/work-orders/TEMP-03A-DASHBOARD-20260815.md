# Work Order TEMP-03A-DASHBOARD-20260815

Kerjakan satu sub-scope capture guide saja: `hrd-dashboard` pada HRIS Admin. Jangan mengerjakan Karyawan, Login-as, atau modul lain.

Baca `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, `development/Rencana/18B-CAPTURE-DAN-ANOTASI-SVG.md`, `development/Rencana/temp/TEMP-03-CAPTURE-HRIS-ADMIN.md`, dan bagian `hrd-dashboard` pada `development/Rencana/temp/18B-CAPTURE-MANIFEST.md`. Supervisor sudah menjalankan Graphify query scope; gunakan node `WorkspaceController`, `HRD-Dashboard`, `GuideCatalog`, dan browser contract. Jika Graphify command ditolak headless, gunakan konteks supplied dan catat fallback.

Model: gemini-3.7-flash-high. Mode: accept-edits. Timeout: 7 menit.

Owned paths:
- `assets/guides/hrd-dashboard/`
- `development/test-results/temp/18b-hris-admin/dashboard/`
- `development/Rencana/temp/state/TEMP-03A-DASHBOARD-20260815.json`
- `development/Rencana/temp/handoff/TEMP-03A-DASHBOARD-20260815.md`

Dilarang menyentuh source PHP/Blade/CSS/JS, GuideCatalog, Link.php, database, migration, `.env`, asset guide lain, dan browser session/output scope lain.

Wajib:
1. Gunakan `agent-browser`, session `kjppt-temp-18b-hris-admin-dashboard`, load `development/tests/browser/.auth/admin.json`, dan buka `http://localhost/2024/panel.koperasi-ppt.com/HRD-Dashboard`. Jika banner UAT tampil, klik Kembali ke Admin sebelum capture.
2. Capture state yang benar-benar tersedia: header/status workspace; tombol switch Kelola Koperasi; kartu modul HRIS. Desktop 1440x900 dan mobile 390x844.
3. Gunakan Pillow task-local/inline untuk membakar anotasi berbasis screenshot aktual. Jangan memakai koordinat Absensi atau membuat target fiktif. Final pair PNG dan manifest checksum/alt text di owned path.
4. Inspeksi satu desktop dan satu mobile dengan view_image, jangan tampilkan PII/secrets. Route harus HTML.
5. Update state dan handoff maksimal 500 kata. Jangan mengubah GuideCatalog; TEMP-06 yang mengintegrasikan.

Jika browser/route gagal, status `BLOCKED` dengan bukti; jangan membuat screenshot error sebagai guide.
