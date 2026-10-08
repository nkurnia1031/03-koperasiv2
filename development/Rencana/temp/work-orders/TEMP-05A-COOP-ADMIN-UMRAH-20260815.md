# Work Order TEMP-05A-COOP-ADMIN-UMRAH-20260815

Kerjakan satu sub-scope capture guide Admin Koperasi: `coop-admin-umrah` pada route `TabunganUmrohAdmin`. Jangan mengerjakan guide anggota atau modul lain.

Baca `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, `development/Rencana/18B-CAPTURE-DAN-ANOTASI-SVG.md`, `development/Rencana/temp/TEMP-05-CAPTURE-KOPERASI-ADMIN.md`, dan bagian `coop-admin-umrah` pada `development/Rencana/temp/18B-CAPTURE-MANIFEST.md`. Supervisor sudah menjalankan Graphify query cooperative admin; gunakan supplied context bila Graphify headless ditolak.

Model: gemini-3.7-flash-high. Mode: accept-edits. Timeout: 7 menit.

Owned paths:
- `assets/guides/coop-admin-umrah/`
- `development/test-results/temp/18b-koperasi-admin/admin-umrah/`
- `development/Rencana/temp/state/TEMP-05A-COOP-ADMIN-UMRAH-20260815.json`
- `development/Rencana/temp/handoff/TEMP-05A-COOP-ADMIN-UMRAH-20260815.md`

Dilarang menyentuh `Link.php`, controller, GuideCatalog, migration, database, `.env`, asset lain, dan output/session scope lain.

Wajib:
1. Gunakan `agent-browser` session `kjppt-temp-18b-koperasi-admin-umrah`, load `development/tests/browser/.auth/admin.json`, buka `http://localhost/2024/panel.koperasi-ppt.com/TabunganUmrohAdmin`.
2. Capture dashboard/statistik; tabel/filter; tiket dan modal mutasi/verifikasi bila tersedia. Jangan submit mutasi, verifikasi, delete, refund, atau perubahan keuangan.
3. Ambil desktop 1440x900 dan mobile 390x844. Sanitasi rekening/anggota/nominal sensitif; jika tidak bisa disanitasi, BLOCKED.
4. Anotasi Pillow task-local/inline dengan koordinat screenshot aktual, buat final PNG pairs dan manifest checksum/alt text, inspeksi visual.
5. Update state/handoff maksimal 500 kata; jangan mengubah GuideCatalog.

Jika route atau data tidak tersedia, BLOCKED tanpa screenshot fiktif.
