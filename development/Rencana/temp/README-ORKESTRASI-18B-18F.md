# Temp Plan - Penyelesaian Guide

Status: **dijalankan 15 Agustus 2026; rangkaian berhenti pada audit akhir dengan beberapa guide blocked**.

## Status eksekusi aktual

| Task | Status | Bukti utama |
|---|---|---|
| TEMP-00 | DONE | Inventaris capture dan manifest |
| TEMP-01 | DONE | Katalog 11 guide |
| TEMP-02 / ESS | DONE | Leave, overtime, and business trip final assets |
| TEMP-03 / Admin | DONE | Dashboard, employee-create, dan login-as final asset; siap diintegrasikan TEMP-06 |
| TEMP-04 / Anggota | BLOCKED/PARTIAL | SHU evidence blocked karena data kosong; Umrah/Surat Kuasa blocked |
| TEMP-05 / Admin Koperasi | BLOCKED | Tabungan Umroh Admin belum berhasil capture |
| TEMP-06 | DONE PARTIAL | Catalog mappings attendance + dashboard tervalidasi |
| TEMP-07 | PARTIAL | 12 regression screenshots; structured assertion report belum kembali |

Guide yang boleh dianggap memiliki asset publik hasil rangkaian ini adalah `hrd-attendance`,
`hrd-dashboard`, dan `hrd-overtime`. Guide lain tetap memerlukan recovery capture atau fixture/data
demo yang sesuai. Jangan membuat screenshot fiktif untuk menutup status blocked.

Tujuan rangkaian kecil ini adalah memastikan agent menghasilkan perubahan atau asset baru. Verifikasi
saja tidak boleh dianggap selesai. Direct execution oleh agent utama adalah default. AGY hanya
dipakai bila agent utama menilai delegasi lebih efektif/efisien atau user memintanya.

## Aturan wajib

- Baca `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, dokumen
  ini, dan hanya file task yang sedang dikerjakan.
- Jalankan Graphify query yang tercantum pada task sebelum membaca source.
- Satu task dikerjakan langsung oleh agent utama secara serial.
- AGY hanya dipakai jika agent utama menilai delegasi lebih efektif/efisien atau user memintanya;
  jika dipilih, satu AGY implementer serial memakai `gemini-3.7-flash-high` sebagai default.
- Reviewer `gemini-3.1-pro-high` hanya dipakai bila task berisiko; tidak diperlukan untuk task
  capture kecil yang acceptance-nya objektif.
- Gunakan `agent-browser` untuk task browser. Session dan folder raw/test harus unik per task.
- Jangan login ulang bila session scope masih valid. Credential tidak masuk screenshot, log, atau
  handoff.
- Jika task tidak menghasilkan output yang diwajibkan, statusnya `BLOCKED` atau `PARTIAL`, bukan
  `DONE`.
- Setelah setiap task: periksa `git status`, diff ownership, test task, dan `graphify update .`.
- Work order harus memuat task ID, tujuan, owned/forbidden paths, acceptance, command verifikasi,
  browser/database scope, model, dan timeout.
- Jika AGY digunakan, laporannya maksimal 500 kata dan hanya berisi status, model/mode, file, diff
  stat, test gagal, Graphify, scope browser/database, risk notes, perubahan di luar scope, dan next
  task. Jika tidak digunakan, handoff cukup mencatat `agy: not used — temporary direct-execution policy`.
- State disimpan per task di `development/Rencana/temp/state/<TASK-ID>.json`; status yang diizinkan adalah
  `PLANNED`, `RUNNING`, `DONE`, `PARTIAL`, `BLOCKED`, `FAILED`, `TIMEOUT_WITH_CHANGES`, atau
  `TIMEOUT_NO_CHANGES`.
- Jika AGY timeout, jangan langsung mengulang. Validasi perubahan terlebih dahulu dan lakukan
  maksimal satu corrective pass; batas total adalah satu implementasi awal plus dua corrective
  pass.
- AGY tidak boleh mengklaim `DONE` hanya karena proses selesai; Codex wajib memeriksa acceptance,
  exit code test, artifact, ownership, dan Graphify secara independen.

## Urutan eksekusi

```text
TEMP-00 Inventaris capture dan kontrak output
        -> TEMP-01 Publikasikan katalog guide yang benar-benar memiliki route
        -> TEMP-02 Capture HRIS ESS
        -> TEMP-03 Capture HRIS Admin
        -> TEMP-04 Capture Koperasi Anggota
        -> TEMP-05 Capture Koperasi Admin
        -> TEMP-06 Integrasi asset, katalog, dan manifest 18B
        -> TEMP-07 Regresi visual 18F untuk guide yang dipublikasikan
```

Task `TEMP-02` sampai `TEMP-05` boleh dikerjakan paralel hanya setelah `TEMP-01` selesai,
masing-masing memakai worktree/session/output sendiri. Untuk worktree utama, jalankan serial.

## Prompt AGY bersama (hanya bila user mengaktifkan AGY)

```text
Kerjakan hanya development/Rencana/temp/<file-task>.
Baca AGENTS.md, development/Rencana/00-README-ORKESTRASI.md, development/Rencana/01-KONTRAK-BERSAMA.md,
dan development/Rencana/temp/README-ORKESTRASI-18B-18F.md. Jalankan Graphify query task sebelum membaca source.
Gunakan owned_paths saja dan pertahankan dirty worktree.
Task ini wajib menghasilkan output yang disebutkan pada acceptance criteria.
Jika route/state/permission tidak tersedia, berhenti BLOCKED dengan bukti; jangan mengklaim selesai.
Gunakan agent-browser untuk visual, jangan mengganti dengan test otomatis saja.
Jalankan lint/test/graphify update, lalu berikan handoff ringkas dan berhenti.
```

## Gate rangkaian

18B hanya dapat diteruskan ke 18F bila setiap guide yang dinyatakan publik memiliki route nyata,
minimal satu pasangan PNG desktop/mobile, manifest checksum, alt text, dan bukti render visual.
Guide tanpa route/state harus ditandai belum tersedia, bukan dibuatkan screenshot fiktif.
