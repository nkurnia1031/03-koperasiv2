# UAT Work Order

Gunakan satu work order per checklist dan satu scope per sesi. Sumber status adalah issue
GitHub; handoff lokal menjadi ringkasan bukti untuk sesi berikutnya.

## Identitas

- Task/checklist ID dan issue:
- Parent/dependency:
- Status issue saat mulai:
- Pelaksana dan sesi:
- Scope rencana / suite:
- Tanggal dan zona waktu:
- Baseline Git commit/revision:
- File/path relevan yang berubah sejak bukti terakhir:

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
- E2E config, target, dan output directory:
- Local app URL dan konfirmasi app Laragon sudah hidup:
- Command exact yang diizinkan:
- Expected HTTP/status/content type, feedback, state, persistence, dan negative path:
- Cleanup yang aman dan cara memverifikasinya:

Jangan menaruh password, cookie/session state, token, data personal, atau isi database pada work
order, log, artefak, screenshot, atau issue.

## Executor dan model

Pilih satu executor untuk tiap sesi: `CLI lokal`, `AGY`, `subagent Codex`, atau `manusia`.

- Executor:
- Alasan pemilihan (untuk AGY, jelaskan penghematan kuota Codex/manfaat):
- Tugas executor (suite authoring, diagnosis, deterministic run, visual/manual check):
- Provider/model jika agent dipakai; tulis `none` untuk CLI/manual:
- Timeout:
- Worktree dan owned paths jika ada:
- Supervisor yang memeriksa hasil:

Pada Windows, install dependency dan jalankan routine pass/fail dari root repository di WSL
(Node.js 24.8+ atau 22.22.3+): `npm --prefix development install`, lalu
`npm --prefix development run uat:e2e`. App Laragon lokal harus sudah hidup. Navigasi suite
memakai route relatif tanpa slash awal agar tetap di subfolder aplikasi. Test tidak boleh memakai
langkah `agent.*` atau memerlukan provider/model. `agent-browser` hanya untuk acceptance
visual/manual yang belum tercakup assertion. Jika prasyarat platform tidak tersedia, catat
`BLOCKED` dan jangan menjalankan runner pada Windows native.

## Aturan aman dan paralelisme

- UAT payroll #11–#13 dijalankan serial dalam urutan dependency.
- Jangan paralelkan sesi yang berbagi DB/schema/fixture, browser/session, cache, atau output.
- Parallelisasi persiapan hanya dengan worktree dan seluruh resource test yang terisolasi.
- Jangan menyentuh production/final payroll, menghapus data finansial/audit, mematikan kontrol
  akses, atau mengubah bisnis untuk membuat test hijau.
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
