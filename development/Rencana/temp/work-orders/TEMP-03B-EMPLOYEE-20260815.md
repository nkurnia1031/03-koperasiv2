# Work Order TEMP-03B-EMPLOYEE-20260815

Kerjakan satu sub-scope capture guide saja: `hrd-employee-create` pada HRIS Admin. Jangan mengerjakan Login-as atau modul lain.

Baca `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, `development/Rencana/18B-CAPTURE-DAN-ANOTASI-SVG.md`, `development/Rencana/temp/TEMP-03-CAPTURE-HRIS-ADMIN.md`, dan bagian `hrd-employee-create` pada `development/Rencana/temp/18B-CAPTURE-MANIFEST.md`. Supervisor sudah menjalankan Graphify query; gunakan node `IdentityController`, `HRD-Karyawan`, employee form, dan browser contract. Bila Graphify headless ditolak, gunakan konteks supplied dan catat.

Model: gemini-3.7-flash-high. Mode: accept-edits. Timeout: 7 menit.

Owned paths:
- `assets/guides/hrd-employee-create/`
- `development/test-results/temp/18b-hris-admin/employee/`
- `development/Rencana/temp/state/TEMP-03B-EMPLOYEE-20260815.json`
- `development/Rencana/temp/handoff/TEMP-03B-EMPLOYEE-20260815.md`

Dilarang menyentuh source, GuideCatalog, Link.php, database, migration, `.env`, asset lain, dan browser session/output scope lain.

Wajib:
1. Gunakan `agent-browser`, session `kjppt-temp-18b-hris-admin-employee`, load `development/tests/browser/.auth/admin.json`, buka `http://localhost/2024/panel.koperasi-ppt.com/HRD-Karyawan`. Jika banner UAT tampil, kembali ke Admin.
2. Capture state yang tersedia: tabel karyawan+tombol tambah; mode/form tambah karyawan; validasi atau ringkasan simpan bila aman. Jangan membuat akun, mengubah data, atau submit mutasi.
3. Ambil desktop 1440x900 dan mobile 390x844. Anotasi dengan Pillow task-local/inline berbasis screenshot aktual; final PNG dan manifest checksum/alt text di owned path.
4. Jangan tampilkan password, email/nomor pekerja sensitif, token, rekening, NPWP, atau PII nyata. Inspeksi satu desktop dan mobile.
5. Update state/handoff maksimal 500 kata. Jangan mengubah GuideCatalog.

Jika form atau route tidak tersedia, status BLOCKED dengan bukti; jangan membuat screenshot fiktif.
