# Work Order TEMP-02-AGY-RETRY-20260815

Kamu menjalankan diagnosis browser satu scope saja, bukan implementasi.

Tujuan: ulangi smoke test visual `HRD-Leave` melalui `agent-browser` tanpa AGY lain. Pastikan apakah halaman normal atau masih gagal karena database.

Wajib dibaca dan dipatuhi: `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, dan `development/Rencana/temp/TEMP-02-CAPTURE-HRIS-ESS.md`. Supervisor sudah menjalankan Graphify query khusus scope sebelum penugasan. Hasil yang wajib kamu gunakan: node terkait `TEMP-02`, `HrdController`, `LeaveController`, `LeaveRepository`, `LeaveService`, browser README, dan kontrak AGY. Jangan menjalankan query Graphify kedua dari headless AGY karena command tersebut ditolak oleh permission environment; catat fallback ini di handoff.

Model: gemini-3.7-flash-high. Mode: accept-edits. Timeout: 8 menit.

Owned paths:
- `development/test-results/temp/18b-hris-ess/agy-retry-20260815/`

Dilarang menyentuh:
- source PHP/Blade/CSS/JS;
- `assets/guides/`;
- `development/Rencana/` selain membaca;
- `.env`, database, migration, cache, `graphify-out/`, dan session Admin asli;
- login ulang atau menulis kredensial.

Prosedur:
1. Pastikan command `agent-browser` tersedia dan gunakan session baru `kjppt-agy-temp02-retry` dengan state dari `development/tests/browser/.auth/admin.json`; jangan login ulang.
2. Buka `http://localhost/2024/panel.koperasi-ppt.com/HRD-Leave`.
3. Jika halaman menampilkan error koneksi/database, jangan mengubah konfigurasi dan jangan membuat screenshot panduan; catat error ringkas.
4. Jika halaman normal, ambil screenshot pada viewport `1440x900` dan `390x844` ke owned path, lalu cek bahwa menu, konten utama, dan tidak ada overflow fatal.
5. Jangan menjalankan migration, seed, restore, atau memperbaiki kode.

Acceptance:
- command browser dan session state terverifikasi;
- hasil route jelas: `PASS_UI`, `BLOCKED_DATABASE`, atau `FAILED_BROWSER`;
- bila UI normal, dua screenshot tersimpan;
- tidak ada file di luar owned path yang berubah.

Handoff maksimal 500 kata dan wajib tepat memakai format:

status: DONE|PARTIAL|BLOCKED|FAILED|TIMEOUT_WITH_CHANGES|TIMEOUT_NO_CHANGES
model/mode:
files_changed:
diff_stat:
tests_and_failures:
graphify_query_update: supervisor query supplied; AGY graphify command blocked by headless permission
browser_or_database_scope:
risk_notes:
out_of_scope_changes:
next_task:
