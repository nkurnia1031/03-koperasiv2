# Work Order TEMP-02B-OVERTIME-20260815

Kerjakan satu sub-scope capture guide saja: `hrd-overtime` pada HRIS ESS. Jangan mengerjakan route lain dan jangan berhenti hanya pada page health bila route dapat dirender.

Baca `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, `development/Rencana/18B-CAPTURE-DAN-ANOTASI-SVG.md`, `development/Rencana/temp/TEMP-02-CAPTURE-HRIS-ESS.md`, dan bagian `hrd-overtime` pada `development/Rencana/temp/18B-CAPTURE-MANIFEST.md`. Supervisor sudah menjalankan Graphify query scope; gunakan konteks node `OvertimeController`, `OvertimeService`, `HRD-Overtime`, `hrd-overtime`, dan browser contract. Jangan menjalankan Graphify kedua bila headless menolaknya; catat fallback.

Model: gemini-3.7-flash-high. Mode: accept-edits. Timeout: 8 menit. Gunakan satu proses AGY serial.

Owned paths:
- `assets/guides/hrd-overtime/`
- `development/test-results/temp/18b-hris-ess/overtime/`
- `development/Rencana/temp/state/TEMP-02B-OVERTIME-20260815.json`
- `development/Rencana/temp/handoff/TEMP-02B-OVERTIME-20260815.md`

Dilarang menyentuh source PHP/Blade/CSS/JS, `GuideCatalog.php`, `Link.php`, database, migration, `.env`, asset guide lain, annotation script canonical, dan session/output scope lain.

Prosedur wajib:
1. Pakai `agent-browser`, session `kjppt-temp-18b-hris-ess-overtime`, load state dari `development/tests/browser/.auth/admin.json`; jangan menulis credential. Buka `http://localhost/2024/panel.koperasi-ppt.com/HRD-Overtime`.
2. Jika ada banner mode uji coba karyawan, lanjutkan. Jika route error/redirect/JSON atau data demo tidak tersedia, tandai `BLOCKED` dengan bukti dan jangan membuat screenshot fiktif.
3. Capture state yang dibuktikan manifest: tabel perintah + Ajukan Lembur; modal pilihan order/tanggal/jam; isian proyek/alasan/catatan; tombol submit dan riwayat. Jangan submit data bisnis baru kecuali perlu untuk membuka modal; gunakan data existing dan batalkan modal.
4. Ambil raw screenshot desktop `1440x900` dan mobile `390x844` pada setiap state yang benar-benar tersedia ke raw folder. Jangan memakai screenshot fatal/error sebagai guide.
5. Jalankan smoke check `python development/scripts/guides/annotate_screenshots.py` tanpa menimpa `hrd-attendance`. Untuk screenshot baru gunakan helper task-local Python/Pillow di raw folder, dengan koordinat berdasarkan screenshot aktual, bukan asumsi. Bakar kotak/panah/label yang tepat ke PNG final di `assets/guides/hrd-overtime/`; setiap target minimal memiliki pasangan desktop/mobile bila state tersedia.
6. Inspeksi final dengan `view_image`, cek dimensi 1440x900 dan 390x844, sanitasi PII, dan buat `manifest.json` berisi checksum SHA-256, alt text, viewport, target, dan source state. Jangan menambahkan data palsu untuk state yang tidak terbukti.
7. Update state dan buat handoff ringkas. Jangan mengubah GuideCatalog; TEMP-06 yang mengintegrasikan katalog.

Acceptance:
- capture dan anotasi baked benar-benar menghasilkan PNG baru di owned paths;
- screenshot tidak menampilkan password, token, NPWP, rekening, atau PII sensitif;
- route HTML tetap HTML dan tidak ada SQL/path mentah;
- manifest checksum cocok dan dimensi benar;
- bila gagal, status `BLOCKED`/`PARTIAL` dengan blocker konkret.

Handoff maksimal 500 kata dengan format:
status: DONE|PARTIAL|BLOCKED|FAILED|TIMEOUT_WITH_CHANGES|TIMEOUT_NO_CHANGES
model/mode:
files_changed:
diff_stat:
tests_and_failures:
graphify_query_update:
browser_or_database_scope:
risk_notes:
out_of_scope_changes:
next_task:
