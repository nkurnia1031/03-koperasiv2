# Work Order TEMP-03C-LOGIN-AS-20260815

Kerjakan satu sub-scope capture guide saja: `hrd-login-as` pada HRIS Admin. Jangan mengerjakan employee-create atau modul lain.

Baca `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, `development/Rencana/18B-CAPTURE-DAN-ANOTASI-SVG.md`, `development/Rencana/temp/TEMP-03-CAPTURE-HRIS-ADMIN.md`, dan bagian `hrd-login-as` pada `development/Rencana/temp/18B-CAPTURE-MANIFEST.md`. Supervisor sudah menjalankan Graphify query scope; gunakan node IdentityController, HRD-Karyawan, impersonation banner, dan browser contract. Catat bila Graphify headless ditolak.

Model: gemini-3.7-flash-high. Mode: accept-edits. Timeout: 6 menit.

Owned paths:
- `assets/guides/hrd-login-as/`
- `development/test-results/temp/18b-hris-admin/login-as/`
- `development/Rencana/temp/state/TEMP-03C-LOGIN-AS-20260815.json`
- `development/Rencana/temp/handoff/TEMP-03C-LOGIN-AS-20260815.md`

Dilarang menyentuh source, GuideCatalog, Link.php, database, migration, `.env`, asset lain, dan browser output scope lain.

Wajib:
1. Pakai `agent-browser`, session `kjppt-temp-18b-hris-admin-login-as`, load `development/tests/browser/.auth/admin.json`, buka `HRD-Karyawan`. Jika sudah impersonated, kembali ke Admin. Capture tombol Login as desktop/mobile.
2. Klik satu tombol Login as hanya jika state demo aman dan tidak melakukan mutasi; capture banner mode uji coba desktop/mobile. Setelah itu klik Kembali ke Admin dan capture state kembali bila tersedia. Jangan mengubah password atau akun.
3. Gunakan Pillow task-local/inline untuk anotasi target aktual. Final PNG pairs and `manifest.json` with checksum/alt text.
4. Inspect one desktop/mobile, no PII/session ID/secrets. Update state/handoff maksimal 500 kata.

Jika tombol atau route tidak tersedia, BLOCKED dengan bukti; jangan membuat gambar fiktif.
