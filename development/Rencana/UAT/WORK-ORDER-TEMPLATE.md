# UAT Work Order

Gunakan satu work order per checklist dan satu scope per sesi. Sumber status acceptance adalah
issue GitHub; handoff lokal merangkum bukti agar sesi berikutnya melanjutkan dari langkah pertama
yang belum terbukti.

## Identitas

- Task/checklist ID dan issue:
- Parent/dependency:
- Status issue saat mulai:
- Pelaksana dan sesi:
- Scope rencana / suite:
- Tanggal dan zona waktu:
- Baseline Git commit/revision:
- File/path relevan yang berubah sejak bukti terakhir:
- Status izin UAT/script authoring dari pengguna:

## Kelanjutan dan daftar langkah

- Langkah pending yang akan dijalankan:
- Langkah PASS terdahulu yang akan dipakai ulang:
- Link bukti lama dan tanggal:
- Mengapa bukti lama masih berlaku / apa yang dapat membatalkannya:
- Langkah yang dilarang untuk diulang tanpa alasan:

| ID | Status (`PASS`/`FAIL`/`BLOCKED`/`NOT_RUN`/`NOT_AVAILABLE`) | Expected result | Actual result / bukti | Retest reason |
| --- | --- | --- | --- | --- |
|  |  |  |  |  |

## Actor, fixture, dan scope

- Actor/role/permission:
- Prasyarat dan versi aplikasi:
- Data sintetis/marker yang digunakan:
- Database/schema dan backup/restore boundary:
- Browser/viewport/session name:
- Playwright config, target, dan output directory:
- Local app URL dan konfirmasi app Laragon sudah hidup:
- Command exact yang diizinkan:
- Expected HTTP/status/content type, feedback, state, persistence, dan negative path:
- Cleanup yang aman dan cara memverifikasinya:

Jangan menaruh password, cookie/session state, token, data personal, atau isi database pada work
order, log, artefak, screenshot, atau issue.

## Manual test: tiket dan izin terpisah

Isi bagian ini hanya jika ada gap yang memerlukan interaksi manual kontekstual. Setiap manual test
harus memiliki satu tiket GitHub tersendiri, termasuk saat beberapa test berasal dari checklist
yang sama.

- Manual test issue (satu issue per test):
- Alasan Playwright belum cukup / hasil yang terasa janggal:
- Skenario, actor, precondition, dan expected result:
- Browser/data scope, langkah, bukti, cleanup, dan stop condition:
- Status izin pengguna (`NOT_REQUESTED` / `PENDING` / `APPROVED` / `DENIED`):
- Referensi persetujuan eksplisit pengguna dan tanggal:
- Status eksekusi (`NOT_RUN` / `PASS` / `FAIL` / `BLOCKED`):

**Run gate:** tiket harus dibuat dan izin untuk tiket itu harus eksplisit serta tercatat sebelum
tes manual dimulai. `APPROVED` tanpa referensi izin yang jelas, persetujuan atas tiket lain, atau
sekadar keberadaan issue bukan izin. Tanpa izin, tetap `NOT_RUN` / `AWAITING_USER_APPROVAL` dan
jangan buka browser untuk menjalankan skenario itu.

## Executor dan model

Pilih satu executor untuk tiap sesi: `CLI lokal`, `AGY`, `subagent Codex`, atau `manusia`.

- Executor:
- Alasan pemilihan (untuk AGY, jelaskan penghematan kuota Codex/manfaat):
- Tugas executor (suite authoring, diagnosis, deterministic run, approved manual check):
- Provider/model jika agent dipakai; tulis `none` untuk CLI/manual:
- Timeout:
- Worktree dan owned paths jika ada:
- Supervisor yang memeriksa hasil:

Runner Playwright payroll: `npm --prefix development run uat:playwright`. App Laragon harus
sudah hidup. Gunakan route relatif tanpa slash awal agar path subfolder tetap terjaga. Perintah
ini hanya dijalankan setelah pengguna membuka kembali UAT dan suite scripts tersedia. Runner
deterministik tidak membutuhkan provider/model.

## Aturan aman dan paralelisme

- UAT payroll #11–#13 dijalankan serial menurut urutan dependency.
- Jangan paralelkan sesi yang berbagi DB/schema/fixture, browser/session, cache, atau output.
- Parallelisasi persiapan hanya dengan worktree dan seluruh resource test yang terisolasi.
- Jangan menyentuh production/final payroll, menghapus data finansial/audit, mematikan kontrol
  akses, atau mengubah aturan bisnis untuk membuat test hijau.
- Hentikan setelah defect berisiko atau blocker ditemukan; catat langkah berikut yang aman.

## Handoff

- Status sesi:
- Langkah selesai dan bukti:
- Langkah pending / blocker:
- Files changed dan diff stat:
- Command/hasil verifikasi (termasuk yang sengaja tidak dijalankan):
- Risiko dan keputusan:
- Issue diperbarui:
- Next checklist/syarat unblock:
- Executor/model/provider aktual:
