# Work Order TEMP-04B-SURAT-KUASA-20260815

Kerjakan satu sub-scope capture guide anggota: `coop-surat-kuasa` pada route `SuratKuasaOnline`. Jangan mengerjakan Umrah, SHU, atau Admin.

Baca `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, `development/Rencana/18B-CAPTURE-DAN-ANOTASI-SVG.md`, `development/Rencana/temp/TEMP-04-CAPTURE-KOPERASI-ANGGOTA.md`, dan bagian `coop-surat-kuasa` pada `development/Rencana/temp/18B-CAPTURE-MANIFEST.md`. Supervisor sudah menjalankan Graphify query cooperative member; gunakan konteks supplied bila Graphify headless ditolak.

Model: gemini-3.7-flash-high. Mode: accept-edits. Timeout: 7 menit.

Owned paths:
- `assets/guides/coop-surat-kuasa/`
- `development/test-results/temp/18b-koperasi-anggota/surat-kuasa/`
- `development/Rencana/temp/state/TEMP-04B-SURAT-KUASA-20260815.json`
- `development/Rencana/temp/handoff/TEMP-04B-SURAT-KUASA-20260815.md`

Dilarang menyentuh source HRIS/koperasi, GuideCatalog, endpoint, database, `.env`, asset lain, dan output/session scope lain.

Wajib:
1. Gunakan `agent-browser` session `kjppt-temp-18b-koperasi-anggota-surat-kuasa`, load `development/tests/browser/.auth/member-756350.json`, buka `http://localhost/2024/panel.koperasi-ppt.com/SuratKuasaOnline`.
2. Capture form, field penerima/persetujuan, dan pratinjau surat bila benar-benar tersedia. Jangan submit surat kuasa; jangan mengubah anggota atau tanda tangan.
3. Ambil desktop 1440x900 dan mobile 390x844. NIK/tanda tangan/PII wajib disamarkan atau BLOCKED.
4. Anotasi dengan Pillow task-local/inline berbasis screenshot aktual, buat final PNG pairs dan manifest checksum/alt text, inspeksi satu desktop/mobile.
5. Update state/handoff maksimal 500 kata; jangan mengubah GuideCatalog.

Jika route tidak tersedia, status BLOCKED; jangan membuat screenshot fiktif.
