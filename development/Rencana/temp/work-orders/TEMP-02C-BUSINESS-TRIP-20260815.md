# Work Order TEMP-02C-BUSINESS-TRIP-20260815

Kerjakan satu sub-scope capture guide saja: `hrd-business-trip` pada HRIS ESS. Jangan mengerjakan route lain.

Baca `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, `development/Rencana/18B-CAPTURE-DAN-ANOTASI-SVG.md`, `development/Rencana/temp/TEMP-02-CAPTURE-HRIS-ESS.md`, dan bagian `hrd-business-trip` pada `development/Rencana/temp/18B-CAPTURE-MANIFEST.md`. Supervisor sudah menjalankan Graphify query scope; gunakan node `BusinessTripController`, `BusinessTripService`, `HRD-BusinessTrip`, dan browser contract. Jangan menjalankan Graphify kedua bila headless menolaknya; catat fallback.

Model: gemini-3.7-flash-high. Mode: accept-edits. Timeout: 8 menit.

Owned paths:
- `assets/guides/hrd-business-trip/`
- `development/test-results/temp/18b-hris-ess/business-trip/`
- `development/Rencana/temp/state/TEMP-02C-BUSINESS-TRIP-20260815.json`
- `development/Rencana/temp/handoff/TEMP-02C-BUSINESS-TRIP-20260815.md`

Dilarang menyentuh source PHP/Blade/CSS/JS, GuideCatalog, Link.php, database, migration, `.env`, asset guide lain, annotation script canonical, dan session/output scope lain.

Prosedur:
1. Pakai `agent-browser`, session `kjppt-temp-18b-hris-ess-business-trip`, load state `development/tests/browser/.auth/admin.json`; jangan menulis credential. Buka `http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip`.
2. Jika banner mode uji coba karyawan ada, lanjutkan. Jika route error/JSON/redirect atau data demo tidak tersedia, tandai `BLOCKED` dan jangan membuat screenshot fiktif.
3. Capture state yang benar-benar tersedia: halaman+tombol Ajukan Dinas; field tugas/tanggal/tujuan/lokasi; transportasi/hotel/dokumen; riwayat+cetak SPPD; klaim settlement. Jangan submit data baru; buka/tutup modal bila perlu.
4. Ambil raw screenshot desktop `1440x900` dan mobile `390x844` untuk setiap state yang terbukti ke raw folder.
5. Jalankan smoke check canonical annotator tanpa menimpa absensi. Untuk guide ini gunakan Pillow task-local, sebaiknya inline Python agar tidak terkena batasan artifact writer AGY. Anotasi baked harus berbasis screenshot aktual dan menunjuk target nyata; jangan memakai koordinat absensi atau membuat contoh fiktif.
6. Buat final PNG pasangan desktop/mobile tanpa `.raw` di `assets/guides/hrd-business-trip/`, `manifest.json` dengan checksum SHA-256, alt text, viewport, target, dan source state. Inspeksi minimal satu desktop dan satu mobile dengan `view_image` bila tersedia.
7. Buat handoff ringkas dan update state. Jangan mengubah GuideCatalog; TEMP-06 yang mengintegrasikan katalog.

Acceptance:
- PNG final dan manifest hanya untuk state yang benar-benar dibuktikan;
- tidak ada password, token, rekening, NPWP, atau PII sensitif;
- route tetap HTML, tidak ada SQL/path mentah;
- jika timeout setelah raw capture, status harus `TIMEOUT_WITH_CHANGES` dan jangan mengklaim final.

Handoff maksimal 500 kata:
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
