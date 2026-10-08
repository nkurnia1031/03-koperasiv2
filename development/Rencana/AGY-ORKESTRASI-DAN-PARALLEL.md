# Kontrak Kerja AGY untuk Repository KJPPT

Status: **opsional; hanya dipakai jika agent utama menilai AGY lebih efektif/efisien untuk scope**.

Dokumen ini menetapkan cara memakai Google Antigravity CLI (`agy`) pada project KJPPT.
Tujuannya menjaga hasil tetap cepat, tetapi tidak mengorbankan ownership file, keamanan data,
atau kemampuan rollback.

## Kebijakan eksekusi saat ini

Per 15 Agustus 2026, AGY bukan default. Agent utama/Codex mengerjakan task secara langsung,
terutama untuk scope kecil, debugging, browser capture, anotasi screenshot, dan perbaikan
dokumentasi. AGY boleh dipilih tanpa permintaan tambahan dari user hanya setelah agent utama menilai
bahwa delegasi tersebut benar-benar lebih efektif/efisien, misalnya untuk implementasi besar yang
mandiri atau review terisolasi. Alasan pemilihan wajib dicatat pada work order/handoff.

Tidak digunakannya AGY tidak mengubah kewajiban Graphify, test, browser `agent-browser`, ownership,
review diff, atau verifikasi. Jika AGY dipilih, seluruh aturan operasional di bawah harus dipatuhi.

## Keputusan utama

- AGY boleh berjalan bersamaan, tetapi hanya untuk audit/review read-only atau worktree yang
  benar-benar terisolasi.
- Implementasi pada worktree yang sama selalu serial.
- Batas default adalah maksimal dua proses AGY bersamaan.
- Pola default yang paling efisien: satu AGY sebagai implementer. Reviewer kedua bersifat
  opsional dan hanya dipakai untuk scope berisiko, kompleks, atau sulit diverifikasi.
- Integrasi, migration, browser acceptance, dan verifikasi akhir dilakukan oleh satu agent secara
  serial pada worktree integrasi.

## Efisiensi token dan waktu

- Menjalankan dua AGY tidak menghemat token total. Keduanya membaca konteks dan melakukan analisis
  sendiri, sehingga konsumsi model biasanya meningkat.
- Paralel terutama menghemat waktu tunggu, bukan token.
- Karena token AGY dianggap gratis, reviewer kedua boleh dipakai bila potensi bug atau pengerjaan
  ulang lebih mahal daripada waktu tambahan. Ini bukan default untuk scope kecil.
- Untuk scope kecil dengan acceptance jelas, satu implementer lalu pemeriksaan oleh agent utama
  adalah pilihan paling hemat dan paling mudah dikendalikan.
- Ringkasan handoff harus singkat dan terstruktur. Jangan menyalin seluruh log AGY ke konteks
  agent utama.

## Model dan peran

- `gemini-3.7-flash-high`: default implementer untuk scope kecil/menengah yang ownership-nya jelas.
- `gemini-3.1-pro-high`: reviewer atau implementer untuk scope yang memiliki dependency dan
  keputusan arsitektur lebih kompleks.
- Model lain boleh dipakai bila tersedia, tetapi harus dicatat pada handoff. Jangan mengganti
  model di tengah pekerjaan tanpa alasan yang dicatat.
- Model tidak menentukan scope. File rencana, `owned_paths`, acceptance criteria, dan agent
  integrator tetap menjadi sumber kebenaran.

## Mode yang diizinkan

### 1. Paralel read-only

Boleh menjalankan maksimal dua AGY untuk:

- membandingkan rencana implementasi;
- mengaudit dependency atau risiko;
- mereview diff tanpa menulis file;
- melakukan benchmark model.

Gunakan `--mode plan`, conversation dan log yang berbeda, serta instruksi eksplisit:
`Jangan mengubah file, database, cache, browser state, atau graphify output.`

Hasil setiap proses wajib dikumpulkan satu per satu. Orchestrator tidak boleh berhenti pada
proses pertama yang gagal; gunakan pendekatan setara `Promise.allSettled` bila menjalankan dari
script, lalu catat proses yang timeout atau gagal.

### 2. Paralel implementasi terisolasi

Hanya boleh jika semua syarat berikut terpenuhi:

- setiap AGY memakai branch dan Git worktree/directory terpisah;
- `owned_paths` antar pekerjaan tidak tumpang tindih;
- database, folder hasil test, screenshot, browser session, log, dan cache juga terpisah;
- setiap worktree menjalankan Graphify terhadap worktree-nya sendiri;
- tidak ada migration, deployment, atau perubahan file pusat yang dijalankan bersamaan;
- integrator memeriksa diff dan menggabungkan hasil secara serial.

Jika salah satu syarat tidak terpenuhi, ubah menjadi serial. Jangan memilih paralel hanya untuk
mengejar waktu bila pekerjaan masih menyentuh resource bersama.

## Yang dilarang

- Dua AGY menulis pada worktree yang sama.
- Dua AGY menjalankan migration, rollback, seed, restore, atau deployment terhadap database yang
  sama.
- Berbagi `development/tests/browser/.auth`, session `agent-browser`, `test-results`, screenshot output,
  cache Blade, atau log.
- Mengizinkan dua agent mengubah file pusat seperti `Link.php`, `index.php`, layout global,
  manifest final, atau `graphify-out` pada worktree bersama.
- Menggunakan `--dangerously-skip-permissions` sebagai kebiasaan atau untuk production.
  Jika lingkungan headless tidak menyediakan allow-rule scoped, flag ini boleh dipakai hanya
  untuk satu implementasi lokal yang owned_paths-nya sudah jelas, tanpa migration/deployment,
  dengan sandbox bila tersedia, dan wajib dicatat di handoff.
- Menyatakan lulus hanya karena AGY selesai tanpa memeriksa diff, lint, test, dan acceptance.

## Prosedur standar

1. Baca `AGENTS.md`, `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`, dan
   satu file rencana yang ditugaskan.
2. Jalankan Graphify query khusus scope sebelum membaca source.
3. Tentukan mode. Default adalah serial implementasi; paralel read-only atau worktree terisolasi
   hanya dipilih jika ada manfaat yang jelas.
4. Tetapkan model, branch/worktree, `owned_paths`, database/test scope, dan browser session.
5. Jalankan AGY dengan prompt yang menyebutkan scope, larangan, acceptance criteria, dan format
   handoff. Jangan menyerahkan keputusan scope kepada AGY.
6. Setelah AGY selesai, periksa `git status`, `git diff --stat`, daftar file berubah, dan file di
   luar ownership.
7. Jalankan `php -l`, test terfokus, test terkait, dan pemeriksaan browser bila diwajibkan.
8. Jalankan `graphify update .` setelah perubahan pada worktree integrasi.
9. Integrasikan satu hasil saja, selesaikan konflik, lalu ulangi verifikasi.
10. Hentikan pekerjaan bila ada perubahan di luar scope, data bersama berubah tanpa izin, atau
    acceptance tidak dapat dibuktikan. Tulis defect/kontradiksi ke Markdown, jangan menutupinya.

## Kontrak Supervisor Codex

Codex tidak mengerjakan implementasi normal secara langsung. Codex bertindak sebagai supervisor
dan gatekeeper: menetapkan scope, menjalankan Graphify, memeriksa ownership, memvalidasi hasil,
dan menghentikan pekerjaan yang berisiko. Eksplorasi kode, penulisan file, testing, capture
browser, dan iterasi implementasi didelegasikan kepada AGY.

### Work order wajib

Setiap penugasan AGY harus berupa satu instruksi final yang menyebutkan:

- task ID dan tujuan akhir;
- `owned_paths` dan `forbidden_paths`;
- acceptance criteria yang dapat dibuktikan;
- perintah lint/test/build dan output wajib;
- scope database/browser, session, model, mode, dan timeout;
- batas risiko: auth, permission, migration, backup, deployment, production config, secret,
  dan data user tidak boleh disentuh tanpa persetujuan eksplisit.

AGY tidak perlu mengirim percakapan eksplorasi atau log mentah. Simpan log pada file lokal yang
tidak masuk repository dan kirim hanya laporan terstruktur maksimal 500 kata.

### Laporan dan state

Laporan AGY wajib berisi:

```text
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
```

State progres disimpan per task pada `development/Rencana/temp/state/<TASK-ID>.json`, bukan pada satu file
global. State minimal memuat `task`, `status`, `attempt`, `model`, `files_changed`, `tests`,
`blockers`, dan `next_task`.

Codex tetap wajib memeriksa `git status`, `git diff --stat`, ownership, exit code lint/test,
artifact wajib, dan `graphify update .`. Laporan AGY yang menyatakan selesai tidak cukup sebagai
bukti acceptance. Full diff wajib dibaca untuk auth, permission, migration, backup, deployment,
database, dan konfigurasi production.

### Timeout dan batas iterasi

Jika AGY timeout, jangan langsung menjalankan ulang. Periksa proses dan file yang mungkin sudah
berubah, klasifikasikan sebagai `TIMEOUT_WITH_CHANGES` atau `TIMEOUT_NO_CHANGES`, lalu lakukan
validasi independen. Maksimal satu corrective pass setelah timeout. Batas umum adalah satu
implementasi awal dan dua corrective pass. Setelah itu task menjadi `BLOCKED` dan perlu eskalasi
manusia.

## Prompt minimum untuk AGY

```text
Kamu mengerjakan satu scope saja: <path file rencana>.
Baca AGENTS.md, development/Rencana/00-README-ORKESTRASI.md, development/Rencana/01-KONTRAK-BERSAMA.md,
lalu jalankan Graphify query khusus scope sebelum membaca source.
Model: <model>. Mode: <plan|accept-edits>.
Owned paths: <daftar>. Dilarang menyentuh: <daftar>.
Jangan mengubah scope lain, database bersama, browser session, atau credential.
Pertahankan perubahan dirty yang sudah ada. Jalankan acceptance dan verifikasi yang diminta.
Handoff wajib mencantumkan status, model/mode, worktree, file berubah, diff --stat, test,
Graphify, browser/database scope, risk notes, defect, dan rekomendasi.
Berhenti setelah scope ini selesai.
```

## Browser, database, dan production

- Browser/visual selalu memakai `agent-browser`, session sesuai scope, dan session tersimpan yang
  sudah ditetapkan repository. Satu session tidak dipakai lintas scope yang tidak terkait.
- Database lokal boleh dipakai untuk implementasi serial dengan backup/rollback yang jelas.
  Database production, migration web, backup, restore, dan deployment selalu satu proses pada
  satu waktu.
- Screenshot guide memakai asset/output terpisah per worker. Capture dan anotasi yang menulis
  manifest publik sebaiknya serial karena file manifest adalah shared resource.

## Format handoff tambahan

```markdown
## Handoff AGY
- Scope rencana:
- Model dan mode:
- Branch/worktree:
- Parallel group: tidak ada / read-only / isolated-implementation
- Owned paths:
- File berubah:
- Graphify query/update:
- Test dan hasil:
- Browser session/database scope:
- Timeout atau kegagalan:
- Perubahan di luar ownership:
- Rekomendasi tahap berikutnya:
```

## Ringkasan keputusan untuk agent berikutnya

Kerjakan langsung secara serial sebagai default. Gunakan AGY hanya bila agent utama menilai
delegasi lebih efektif/efisien dan alasan tersebut dicatat. Jika AGY dipilih, gunakan serial terlebih
dahulu, satu AGY implementer dengan `gemini-3.7-flash-high` sebagai default, dan tambahkan reviewer
`gemini-3.1-pro-high` hanya bila scope berisiko atau kompleks.
Jangan menjalankan dua implementer pada worktree utama.
