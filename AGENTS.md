# Repository Agent Policy

Graphify is mandatory for every task concerning this repository, for both the main agent and all delegated/subagents.

## Session entry points — task scoped

Choose the handoff for the task the user asks to resume; one task's handoff does not replace
another's. For payroll component flow, start with
`development/Rencana/HANDOFF-20261013-PAYROLL-COMP-27E-UAT.md`; consult
`development/Rencana/HANDOFF-20261012-ASK-MATT-FLOW-AND-PAYROLL-STATUS.md` for the stage-gate
history. Stages 27A-27E and issue #9 are complete; the latest handoff records the development
UAT evidence and its synthetic-data limits.

For SPKL and overtime recap, use
`development/Rencana/HANDOFF-20260924-SPKL-REKAP-LEMBUR.md`. That work remains partial:
the PDF and management recap checks recorded there passed, while role-valid HRIS UAT is
pending. Its page-4 reference applies to the management recap; a new PDF page requires an
explicit product decision.

Whenever the user says “lanjutkan”, resume at the first incomplete stage in the active
plan's dependency order. Before planning, searching, or reading source, run `git status
--short` and a task-specific Graphify query. Follow
`docs/agents/engineering-flow.md` for the Ask Matt skill gates and tracker workflow.

## CLI fallback after a policy block

If a CLI command returns `blocked by policy`, inspect the rejection. When it names a shell or
command-form limitation, or gives only a generic block, and the action is authorized, within a
verified scope, and allowed by repository and platform rules, retry once with another installed
CLI such as `cmd`. Keep the target and effects unchanged, and perform path validation in the
CLI that acts.
If the rejection says the action itself is prohibited, or the alternate CLI is also blocked,
stop and report the action and stated reason. Do not switch tools to evade an action-level block.

## Folder boundary — 2026-09-07

- Baca `README.md` untuk batas file production, data server, dan kebutuhan lokal.
- Seluruh rencana, referensi, test, script bantu, dan bahan lokal berada di `development/`.
  Path lama `Rencana/`, `tests/`, `scripts/`, dan `ref/` kini memakai prefix `development/`.
  Jalankan perintah dokumentasi dari root repository, kecuali dinyatakan lain.
- Katalog permission runtime berada di `app/Access/route-permission-matrix.php`;
  aplikasi dan migration tidak boleh bergantung pada `development/`.
- `.git/`, `.agents/`, `.codex/`, `.vscode/`, `graphify-out/`, `AGENTS.md`, dan
  konfigurasi Git/Graphify tetap di root agar discovery tool berjalan. Semuanya hanya lokal.
- Jangan membuat paket production, updater, atau deployment otomatis untuk tugas perapian ini.
- Simpan pekerjaan baru khusus development/AI di `development/`, kecuali tool mewajibkan
  lokasi konvensional di root. Jangan menaruh dump, arsip ZIP, atau percobaan di root.

## Durable session handoff — 2026-09-07

Bagian ini adalah titik masuk untuk sesi baru. Baca sebelum memilih pekerjaan, lalu tetap
ikuti aturan Graphify, ownership, keamanan, dan pengujian di bawah ini.

### Kondisi proyek yang perlu diketahui

- Aplikasi adalah custom MVC PHP 8.2 dengan BladeOne, MySQL/EasyDB, dan Phinx. Jangan
  memigrasikan ke Laravel, SPA, React, Vue, Tailwind, bundler, atau framework baru.
- Aplikasi koperasi yang sudah berjalan tetap menjadi baseline. `Link.php`/`index.php`
  adalah dispatcher legacy terpusat; HTML, API, dan redirect tidak boleh tertukar.
- HRIS adalah modular monolith yang berbagi identitas dengan koperasi. Konflik kepentingan
  sudah diputuskan: anggota koperasi tidak menjadi karyawan HRIS/management koperasi.
- Worktree sengaja dirty dan berisi perubahan pengguna/pekerjaan sebelumnya. Jangan
  menjalankan `git reset`, `git checkout`, `git clean`, atau menghapus file yang tidak
  dimiliki task. Periksa `git status --short` sebelum bekerja.
- Jangan menyalin kredensial, secret, cookie, token, isi `.env`, dump database, atau data
  pribadi ke Markdown, source, log, screenshot, atau handoff. Kredensial demo hanya dibaca
  dari `development/AkunDemo.md` bila browser memang diperlukan.

### Historical baseline and planning context

The 2026-09-24 entry point above takes precedence for the current session. The plan-22
notes below remain useful historical payroll context, but they are not the immediate next
task unless the user explicitly asks to resume that payroll plan.

- Rencana 21 (payroll berbasis jam dan kalender kerja) sudah memiliki implementasi parsial
  yang relevan: kalender lokal `hr_holidays`, provider default
  `https://api-hari-libur.vercel.app/api?year={year}`, cache lokal, sinkronisasi/override
  Admin, paid-minutes resolver, payroll cycle, policy snapshot, dan panduan pengguna.
  API hanya mengisi cache; payroll tidak boleh bergantung langsung pada internet. Cuti
  Bersama tetap tidak otomatis dihitung sebagai libur berbayar pada policy saat ini.
- Payroll masih aman dalam mode draft; `finalization_enabled=false`. Jangan menganggap
  finalisasi, slip produksi, transfer bank, pajak/BPJS final, atau UAT production sudah
  selesai hanya karena route/view tersedia.
- Rencana 22 baru dibuat dan belum diimplementasikan. Titik masuknya adalah
  `development/Rencana/22-README-ORKESTRASI-REVIEW-DAN-PENYESUAIAN-PAYROLL.md`; rangkaiannya berakhir
  di `development/Rencana/22G-REGRESI-UAT-DAN-HANDOFF-REVIEW-PAYROLL.md`. Jika sesi berikutnya diminta
  “lanjutkan”, mulai dari `development/Rencana/22A-AUDIT-KASUS-DAN-KEPUTUSAN-BISNIS-PAYROLL.md`, bukan
  langsung mengubah source atau migration. Tahap 22A adalah
  audit/keputusan bisnis; berhenti setelah satu tahap kecuali pengguna secara eksplisit
  meminta beberapa tahap sekaligus.
- Urutan Rencana 22: `22A → 22B → 22C → 22D → 22E → 22F → 22G`. Jangan melompati tahap
  hanya karena file rencana sudah ada.
- Keputusan payroll yang sudah dikunci: penyesuaian memakai ledger terpisah; absensi,
  lembur, cuti, dinas, transaksi sumber, audit, dan payroll final tidak diedit/dihapus.
  Alur maker-checker adalah Admin menyiapkan, Bendahara memeriksa/menyesuaikan, lalu
  Pimpinan menyetujui atau mengembalikan. Pembuat tidak boleh menyetujui adjustment-nya
  sendiri. Net negatif boleh terlihat pada draft, tetapi memblokir finalisasi.

### Protokol memulai sesi baru

1. Jalankan `git status --short`, lalu jalankan query Graphify yang spesifik terhadap task.
   Contoh untuk titik mulai saat ini:
   `graphify query "status implementasi payroll 21 dan rencana 22 adjustment sebelum finalisasi" --budget 1800`.
2. Baca `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`,
   `development/Rencana/21-README-ORKESTRASI-PENYESUAIAN-PAYROLL.md`, README Rencana 22, dan hanya
   file task yang sedang dikerjakan. Setelah Graphify memberi scope, baca maksimal 8–12
   file source yang relevan; jangan memuat seluruh repository.
3. Ikuti `depends_on`, `owned_paths`, dan forbidden paths pada file task. Perubahan
   migration, permission, payroll, backup, auth, atau production config wajib direview
   lebih dalam daripada perubahan dokumentasi/view biasa.
4. Kebijakan sementara adalah eksekusi langsung oleh agent utama: `agy` tidak dijalankan
   otomatis. Jika AGY sengaja dipilih karena benar-benar lebih efektif atau diminta user,
   ikuti kontrak AGY di bawah dan catat model, scope, timeout, serta alasannya.
5. Untuk task browser/visual/UX, gunakan `agent-browser`, session yang tersimpan di
   `development/tests/browser/.auth/admin.json`, dan scope session yang sesuai. Screenshot bukan bukti
   tunggal: jalankan action nyata, cek method/status/content-type, feedback, perubahan DOM
   atau data, persistence setelah refresh, dan minimal satu jalur invalid/denied. Untuk
   Rencana 22 gunakan scope `kjppt-22-payroll-adjustment`.
6. Sebelum handoff, verifikasi sesuai task. Jika source berubah, jalankan `graphify update .`.
   Bila hanya Markdown yang berubah, tetap lakukan `git diff --check` dan sebutkan bahwa
   tidak ada test aplikasi yang relevan.

### Bukti historis, bukan klaim penerimaan otomatis

- Verifikasi terakhir yang diketahui: full PHPUnit `216 tests, 4849 assertions, 8 skipped`;
  ini adalah bukti historis dan harus diulang bila perubahan menyentuh area terkait.
- `graphify update .` terakhir berhasil dengan peringatan bahwa sejumlah file dokumentasi/
  setting menghasilkan zero graph nodes. Peringatan tersebut normal, tetapi jangan
  menganggap update berhasil bila perintah benar-benar exit non-zero.
- Jangan mengklaim browser, migration, restore, production, atau UAT “lulus” tanpa bukti
  scoped yang sesuai.

### Format handoff minimum

Gunakan ringkasan berikut agar sesi berikutnya tidak perlu membaca transkrip lama:

```text
task: 22X atau ID task aktual
status: DONE|PARTIAL|BLOCKED
scope: tujuan singkat dan database/browser scope
files_changed: [path saja]
diff_stat: hasil ringkas
tests: pass/fail + nama gagal
graphify: query + update/status
browser: precondition, action, response, feedback, state, persistence, negative path, screenshot
risiko: nominal/pajak/BPJS, permission, data, production, atau visual
keputusan: hal yang dikunci atau masih perlu UAT
next: tahap berikutnya dan prerequisite
agy: not used — temporary direct-execution policy
```

1. Before planning, searching, or reading source files, run `graphify query "<the user's request in repository terms>"` when `graphify-out/graph.json` exists.
2. Use `graphify path` for dependency/data-flow questions and `graphify explain` for a focused symbol or concept. Raw `rg`/file reads may follow only to verify the scoped files returned by Graphify or when the graph has no relevant result.
3. If the graph is missing, build it first with `graphify extract . --code-only`. If code changed, run `graphify update .` before completing the task.
4. Delegation prompts must explicitly require the delegated agent to consult Graphify first. Never assume an experienced or previously initialized agent remembers this policy.
5. Report briefly when Graphify is unavailable or stale; do not silently bypass it.

## AGY status sementara

Untuk periode uji coba dan pemulihan pekerjaan saat ini, Google Antigravity CLI (`agy`) **tidak perlu
dan tidak boleh dijalankan otomatis**. Agent utama/Codex menjadi pelaksana langsung agar scope kecil,
browser capture, anotasi, dan debugging dapat diselesaikan tanpa overhead handoff.

- Default semua task adalah dikerjakan langsung oleh agent utama.
- AGY hanya boleh dijalankan jika agent utama menilai delegasi tersebut lebih efektif dan efisien
  untuk scope yang sedang dikerjakan, atau user memintanya secara eksplisit. Penilaian itu harus
  dicatat singkat pada work order/handoff.
- Tidak menjalankan AGY bukan alasan untuk menunda, menandai task blocked, atau meminta agent lain
  mengulang eksplorasi. Catat pada handoff: `agy: not used — temporary direct-execution policy`.
- Aturan Graphify, ownership, keamanan, test, dan `agent-browser` tetap berlaku penuh.
- Jika AGY dipilih, seluruh aturan pada bagian `AGY orchestration` dan
  `development/Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md` berlaku penuh.

## AGY orchestration

Jika diaktifkan kembali secara eksplisit, Google Antigravity CLI (`agy`) hanya boleh digunakan
menurut workflow pada `development/Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md`. Bagian ini bukan kewajiban selama
kebijakan sementara di atas masih aktif.

- Parallel AGY is allowed for read-only planning/review, or for implementation in separate
  worktrees with non-overlapping `owned_paths`.
- The default maximum is two concurrent processes, but the default execution is one implementer
  at a time. Add a read-only reviewer only for risky or complex scopes.
- Never let two AGY processes edit the same worktree, shared database, browser session, test
  output, screenshot manifest, cache, or `graphify-out`.
- If headless AGY has no scoped allow-rule, `--dangerously-skip-permissions` is allowed only for
  one explicitly scoped local implementation, never for migration/deployment/production; record
  the exception in the handoff and use sandbox when available.
- Migration, rollback, restore, deployment, integration, and final verification are serial.
- Default implementation model is `gemini-3.7-flash-high`; use `gemini-3.1-pro-high` for an
  optional review or complex decisions. Parallelism saves waiting time, not total model tokens;
  prefer serial execution for small scopes. Record the actual model in the handoff.
- Inspect `git status`, `git diff`, ownership, lint, tests, and Graphify update after every AGY
  implementation. If unsure, run serially.

### Supervisor contract

Codex acts as supervisor and gatekeeper; AGY performs normal implementation, exploration, test
iteration, and browser capture. Every AGY assignment must use a compact work order containing the
task ID, goal, `owned_paths`, forbidden paths, acceptance criteria, verification commands, scope
database/browser, model, and timeout. AGY must return a short structured report, not raw logs:

- status: `DONE`, `PARTIAL`, `BLOCKED`, `FAILED`, `TIMEOUT_WITH_CHANGES`, or `TIMEOUT_NO_CHANGES`;
- model/mode, files changed, `git diff --stat`, tests and failed test names;
- Graphify query/update, browser/database scope, risk notes, out-of-scope changes, and next task.

Codex must still independently check status, ownership, diff stat, test exit codes, required
artifacts, and Graphify update. A passing AGY report alone never proves acceptance. Full diff review
is mandatory for auth, permission, migration, backup, deployment, database, and production config.

If AGY times out, do not immediately rerun it. Classify the result after checking process state and
files, validate any persisted changes, and allow at most one corrective pass. Use a per-task state
file under `development/Rencana/temp/state/<TASK-ID>.json`; do not use one shared state file. Maximum iteration
is one initial implementation plus two corrective passes. Unresolved ambiguity or scope drift is a
blocker for human review, not permission to continue automatically.

The AGY contract is operational guidance; it does not relax any security, browser, ownership, or
Graphify rule below.

## Redesign stages 14A-14H

Tasks from `development/Rencana/14A-AUDIT-UI-DAN-BASELINE.md` through
`development/Rencana/14H-AKSESIBILITAS-REGRESI-DAN-HANDOFF.md` must run Graphify first and then load the
installed skill `redesign-existing-projects`. The approved upstream commit and SHA-256 are
locked in `development/Rencana/REDESIGN/UPSTREAM-LOCK.md`.

If that skill is missing or its hash differs, stop before editing UI files. Install the pinned
revision with the built-in `skill-installer`, restart the agent session, and verify the hash.
Do not silently substitute another TasteSkill variant or an unpinned upstream `main`.

## Dynamic access UI stage 16D

`development/Rencana/16D-UI-ROLE-DAN-PERMISSION.md` must also run Graphify first and then load the same
pinned `redesign-existing-projects` skill from `development/Rencana/REDESIGN/UPSTREAM-LOCK.md`. If the skill
is missing or its hash differs, stop before editing access-management view/CSS files.

## Browser testing

For the payroll UAT pilot issues #11–#13, Playwright is the primary deterministic pass/fail
runner. Its dedicated config is `development/playwright.uat.config.js`; future UAT specs belong in
`development/tests/uat/` and run with `npm --prefix development run uat:playwright`. Script
authoring and UAT execution remain deferred until the user reopens them. Existing modular browser
suites keep their current commands and scope. For other browser scopes, retain the workflow below.
Do not declare browser verification unavailable before checking the installed `agent-browser`
command and the helper in `development/scripts/browser/Use-AdminSession.ps1`.

Manual testing is a fallback for an unexplained Playwright result, a user-journey gap, or a
visual/interaction question requiring human judgment. Every manual test requires its own GitHub
issue and explicit user permission for that issue before execution. Record the permission in the
issue. Creating the ticket or permission for another test is not sufficient. Without permission,
leave the manual step `NOT_RUN` / `AWAITING_USER_APPROVAL`; do not perform the test. When approved,
use `agent-browser` for browser interaction and follow the evidence requirements below.

1. Reuse the persistent Admin session in `development/tests/browser/.auth/admin.json` through
   `development/scripts/browser/Use-AdminSession.ps1`. Do not log in again while that session is valid.
2. If the state is missing or expired, bootstrap it with the demo login documented in
   `development/AkunDemo.md`, then save/reuse the refreshed state. Never copy credentials into test source,
   logs, screenshots, or handoff documents.
3. One browser session follows one explicitly named plan scope, such as
   `development/Rencana/14F-REDESIGN-KOPERASI-ANGGOTA.md`, following
   `development/Rencana/15-BROWSER-TEST-PER-MODUL.md`. A scope may cover related routes, but do not mix
   unrelated plan scopes in one session.
4. For pilot #11–#13, after the user reopens UAT and the scripts exist, run the deterministic suite
   via `npm --prefix development run uat:playwright`; this is the primary pass/fail result for
   covered assertions. Use `agent-browser` only for a separately ticketed and explicitly approved
   manual fallback. For scopes outside the pilot, keep the existing `agent-browser` workflow.
5. Screenshot is only visual evidence, not proof that a feature works. For `agent-browser` steps,
   execute the real user action, then verify request method/status/content type, feedback, resulting
   DOM/data state, persistence after refresh, and at least one invalid/denied path. A visible button
   with no completed state change is not a pass.
6. Record `precondition`, `interaction`, `response`, `feedback`, `state result`, `persistence`,
   `negative path`, and screenshot separately. For CRUD use marked test data and cleanup; never
   delete production, financial, audit, or final payroll data just to obtain a green screenshot.
7. Never commit `development/tests/browser/.auth/*.json`. If `agent-browser` cannot run, record the exact
   environment failure and leave browser acceptance pending; do not silently mark it passed or
   substitute another browser as the final visual evidence.

## Prinsip UI/UX wajib untuk perubahan baru

Setiap fitur UI/UX baru wajib dimulai dengan membaca konteks pengguna, bukan langsung menambah
komponen. Gunakan skill lokal `design-taste-frontend` sebagai checklist desain dan interaksi,
terutama untuk redesign atau halaman baru. Skill ini dipasang dari Taste Skill resmi:
https://www.tasteskill.dev/ dan https://github.com/Leonxlnx/taste-skill.

Sebelum mengubah UI:

1. Nyatakan design read singkat: siapa penggunanya, pekerjaan utama yang ingin diselesaikan,
   tingkat kepadatan informasi, dan batasan aksesibilitas/brand yang harus dipertahankan.
2. Audit alur yang ada: informasi arsitektur, token brand, pola yang membantu, dead link,
   duplikasi, serta titik pengguna dapat bingung atau kehilangan pekerjaan.
3. Pertahankan design system dan pola visual proyek. Jangan menambah framework atau library
   visual baru tanpa verifikasi dependency dan alasan yang jelas.

Saat membangun UI:

1. Satu halaman harus punya tujuan utama dan satu aksi utama yang jelas. Letakkan filter dekat
   tabelnya, bedakan aksi baca dan aksi yang mengubah data, dan pakai progressive disclosure
   untuk detail atau form lanjutan.
2. Label selalu berada di atas input. Helper text menjelaskan format atau konsekuensi. Error
   tampil dekat field dan feedback sukses/error menyebut hasil yang benar-benar terjadi.
3. Selalu sediakan state loading, empty, error, success, disabled, dan denied yang relevan.
   Tampilkan status, siapa yang dapat bertindak, langkah berikutnya, dan konsekuensi sebelum
   aksi sensitif seperti approval, penolakan, pengarsipan, atau perubahan payroll.
4. Desain responsif dimulai dari mobile: tidak ada overflow horizontal yang tidak disengaja,
   target sentuh nyaman, fokus keyboard terlihat, kontras memenuhi WCAG AA, dan urutan tab
   mengikuti urutan kerja pengguna.
5. Motion harus singkat, punya alasan interaksi, dan menghormati `prefers-reduced-motion`.
   Hindari dekorasi yang bersaing dengan informasi, gradient/glow generik, ikon tanpa label
   untuk aksi penting, dan modal untuk alur yang lebih mudah dipahami sebagai halaman.
6. Jangan mengubah nama field, route, label navigasi, atau kontrak bisnis yang sudah dipakai
   tanpa keputusan eksplisit. Jangan menduplikasi aturan bisnis di JavaScript dan service.

Sebelum handoff, lakukan pre-flight copy dan visual, uji viewport desktop/mobile, keyboard/fokus,
jalur valid dan invalid/denied, request method/status/content-type, feedback, perubahan DOM/data,
dan persistence setelah refresh. Untuk halaman operasional, Taste Skill bersifat kontekstual:
gunakan prinsip audit, hierarchy, accessibility, interaction state, dan responsive saja; gunakan
komponen tabel/form yang sudah menjadi design system aplikasi, bukan meniru pola landing page.

## Production hardening 17A–17F

For `development/Rencana/17-README-ORKESTRASI-PRODUCTION-UX.md` through
`17F-INTEGRASI-SECURITY-UAT-HANDOFF.md`, run Graphify first and respect the ownership in the
selected file. Migration Web must fail closed without a verified full backup outside the web root.
Never expose SQL, paths, secrets, passwords, or dump files. Driver.js is local/optional and must
not change business logic. Dashboard readiness is a catalog, not duplicated view logic. Production
packaging preserves `.env`, uploads, and server data. Apply Clean Code, KISS, YAGNI, DRY only for
meaningful duplication, SOLID pragmatically, low coupling/high cohesion, and separation of concerns.

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.

Rules:
- For codebase questions, first run `graphify query "<question>"` when graphify-out/graph.json exists. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- Dirty graphify-out/ files are expected after hooks or incremental updates; dirty graph files are not a reason to skip graphify. Only skip graphify if the task is about stale or incorrect graph output, or the user explicitly says not to use it.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).

## Post-task workstation sleep

If the user explicitly says the laptop will be left unattended and asks for sleep after
the work is complete, treat that as an opt-in finalization step for the current task:

- Finish implementation, verification, handoff, and `graphify update .` first.
- Confirm there is no running task, pending confirmation, or unresolved safety blocker.
- Use the Windows suspend command as the final shell action; do not use `Start-Sleep`,
  which only delays the shell and does not put Windows to sleep.
- This is not a default behavior for every task. It applies only when the user has
  explicitly requested it for the unattended session.
- Warn in the final response that the machine may become unavailable immediately after
  the suspend command. If the user only says “later”, record the preference but do not
  suspend during the documentation turn unless they clearly ask to sleep now.


## Agent skills

### Engineering flow

All repository engineering work follows `docs/agents/engineering-flow.md`. Read it when
starting or resuming feature, bug, or maintenance work; its stage gates determine whether
the next action is grilling, spec, tickets, implementation, review, or retro.

### Issue tracker

Issues and specs live in GitHub Issues; use the `gh` CLI. See `docs/agents/issue-tracker.md`.

### Triage labels

Use the five default labels: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, and `wontfix`. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: read the root `GLOSSARY.md` and relevant ADRs in `docs/adr/`. See `docs/agents/domain.md`.
