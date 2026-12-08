# Repository Agent Policy

Graphify is mandatory for every task concerning this repository, for both the main agent and all delegated/subagents.

## Session entry points — task scoped and precedence

The newest user-approved decision and its active GitHub spec/issues are authoritative. They
override older plans and handoffs when they conflict. Treat handoffs as dated evidence, verify
their claims against current issue/dependency state, and do not restart completed stages.

For the production payroll scope approved on 2026-11-26, start with GitHub issue #48 and its
implementation/release issues #49–#54. This is the current business and test contract for
production finalization, same-period revisions, slips, and manual payment. It supersedes
conflicting decisions in Rencana 22 and Spec 28 for this scope; #48 explicitly keeps #4 and
Spec 28 out of scope. Respect #48's dependency gate: implementation waits for #13 and its
28B/28C prerequisites (#11–#12). At the last tracker check on 2026-11-26, #11–#13 were OPEN
and #11 was blocked by #33 (`needs-info`). Recheck GitHub dependencies before resuming.
For the latest #11 setup/blocker evidence, read
`development/Rencana/HANDOFF-20261018-PAYROLL-UAT-11-SETUP.md`; for #11–#13 implementation
and UAT evidence, read `development/Rencana/HANDOFF-20261014-PAYROLL-COMP-28B-28D-PARTIAL.md`.
Keep the production release gate in #54 separate; implementation or a passing test alone does
not authorize production activation.

For payroll component stages 27A–27E / issue #9, read
`development/Rencana/HANDOFF-20261013-PAYROLL-COMP-27E-UAT.md`. That milestone is DONE for
synthetic development UAT only; it does not mean production payroll is ready. The
`HANDOFF-20261012-ASK-MATT-FLOW-AND-PAYROLL-STATUS.md` is historical stage-gate evidence.

For SPKL and overtime recap, use `development/Rencana/24F-HANDOFF-UAT.md` for the latest
cross-module UAT status, `development/Rencana/HANDOFF-20261015-OVERTIME-EXCEL-EXPORT.md` for
the completed Excel export (#25), and
`development/Rencana/HANDOFF-20260924-SPKL-REKAP-LEMBUR.md` for the original PDF/management
recap implementation evidence. The cross-module UAT remains PARTIAL: the latest handoff could
not prove a successful new overtime submission because no new attendance source was available,
and its role switching does not by itself prove independent role acceptance. Export issue #25
is DONE while parent spec #24 remains OPEN. This work is separate from payroll issue #48 and is
not a payroll blocker unless a current issue declares that dependency. The page-4 reference
applies to the management recap; adding a PDF page still requires an explicit product decision.

Whenever the user says “lanjutkan”, resume at the first incomplete stage in the active
user-approved scope's dependency order. Before planning, searching, or reading source, run
`git status --short` and a task-specific Graphify query. Follow
`docs/agents/engineering-flow.md` for the Ask Matt skill gates and tracker workflow, subject
to the current-scope precedence above.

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
- Registry route runtime berada di `router/routes.php`; permission service tambahan di
  `router/permissions.php`. Aplikasi dan migration tidak boleh bergantung pada `development/`.
- `.git/`, `.agents/`, `.codex/`, `.vscode/`, `graphify-out/`, dan konfigurasi Git/Graphify
  per-mesin tetap lokal di root agar discovery tool berjalan. `AGENTS.md` adalah kebijakan
  agen bersama yang dilacak di root repository; jangan menyimpan data autentikasi atau pribadi di dalamnya.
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

Use the newest task entry point above for active work. The older plans below provide technical
history and shared safety constraints; they do not override the 2026-11-26 payroll contract in
issue #48.

- Rencana 21 (payroll berbasis jam dan kalender kerja) sudah memiliki implementasi parsial
  yang relevan: kalender lokal `hr_holidays`, provider default
  `https://api-hari-libur.vercel.app/api?year={year}`, cache lokal, sinkronisasi/override
  Admin, paid-minutes resolver, payroll cycle, policy snapshot, dan panduan pengguna.
  API hanya mengisi cache; payroll tidak boleh bergantung langsung pada internet. Cuti
  Bersama tetap tidak otomatis dihitung sebagai libur berbayar pada policy saat ini.
- Payroll production remains fail-closed; `finalization_enabled=false` unless the explicit
  release gate is accepted. Do not infer production readiness from routes, views, older UAT,
  or a merged implementation ticket. Issue #48 and release issue #54 define the current gate.
- Rencana 22 was implemented partially, not “new and unimplemented”: its 2026-09-09 handoff
  `development/Rencana/22G-HANDOFF-20260909.md` records PARTIAL / NO-GO for production, with
  formal sign-off, negative-net/reversal/masking acceptance, backup/restore, and production
  UAT still pending at that time. Use it as implementation history only; do not restart at
  22A for current issue #48 work.
- Keep the shared invariants confirmed by the current issue: source attendance/overtime/leave/
  trip data and finalized revisions remain auditable; adjustments are separate; net negative
  blocks finalization. For who decides a correction, final approval, tax, BPJS, revisions, and
  payment, follow issue #48 rather than the older Rencana 22 maker-checker wording.
- The 2026-11-26 issue #48 contract is also the approved test contract for its scope: service/
  database integration and payroll Playwright UAT must run in GitHub Actions on synthetic,
  isolated data. Do not execute those payroll suites against production or the shared local
  development payroll database.

### Protokol memulai sesi baru

1. Jalankan `git status --short`, lalu jalankan query Graphify yang spesifik terhadap task.
   Untuk scope payroll produksi aktif, contoh:
   `graphify query "issue 48 payroll production, current dependencies 11 12 13, and GitHub Actions UAT" --budget 1800`.
2. Baca `development/Rencana/00-README-ORKESTRASI.md`, `development/Rencana/01-KONTRAK-BERSAMA.md`,
   dan spec/handoff terbaru yang ditunjuk oleh task aktif. Baca Rencana 21/22 atau handoff lama
   hanya jika dependency aktif atau riwayat implementasi memerlukannya. Setelah Graphify memberi
   scope, baca maksimal 8–12 file source yang relevan; jangan memuat seluruh repository.
3. Ikuti `depends_on`, `owned_paths`, dan forbidden paths pada file task. Perubahan
   migration, permission, payroll, backup, auth, atau production config wajib direview
   lebih dalam daripada perubahan dokumentasi/view biasa.
4. Kebijakan sementara adalah eksekusi langsung oleh agent utama: `agy` tidak dijalankan
   otomatis. Jika AGY sengaja dipilih karena benar-benar lebih efektif atau diminta user,
   ikuti kontrak AGY di bawah dan catat model, scope, timeout, serta alasannya.
5. Untuk pemeriksaan browser manual/visual/UX, gunakan `agent-browser`, session yang tersimpan di
   `development/tests/browser/.auth/admin.json`, dan scope session yang sesuai. Screenshot bukan bukti
   tunggal: jalankan action nyata, cek method/status/content-type, feedback, perubahan DOM
   atau data, persistence setelah refresh, dan minimal satu jalur invalid/denied. Untuk
   handoff Rencana 22 lama, scope yang dipakai adalah `kjppt-22-payroll-adjustment`; scope payroll
   produksi #48–#54 harus mengikuti run instruction dan Playwright GitHub Actions-nya sendiri.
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

For production payroll issues #48–#54, issue #48's required service/database integration and
Playwright UAT in GitHub Actions overrides the generic optional-E2E rule. Use synthetic fixtures
and an isolated disposable database; never run these suites locally or against shared/production
payroll data. At the workflow check on 2026-11-26, `.github/workflows/quality.yml` ran PHPUnit,
`ci:playwright`, and `e2e:sqlite`, but did not invoke the dedicated `uat:playwright` config. Add
and verify the payroll Actions job under the approved ticket before claiming that payroll UAT
ran in CI.

For pilot issues #11–#13, Playwright remains the deterministic pass/fail runner and the dedicated
config is `development/playwright.uat.config.js`; specs belong in `development/tests/uat/` and the
package script is `npm --prefix development run uat:playwright`. The latest handoffs still record
this pilot as incomplete, with #11 blocked by #33 and #12–#13 behind dependency order. Check current
issue/work-order status before execution. Do not mark these issues complete from tests for #48–#54.
Existing modular browser suites keep their current commands and scope. For other browser scopes,
retain the workflow below. Check the installed `agent-browser` command and
`development/scripts/browser/Use-AdminSession.ps1` before reporting that manual browser verification
is unavailable.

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
4. For pilot #11–#13, only run the deterministic suite after the active ticket and its dependency
   gates permit it and the dedicated GitHub Actions job for `uat:playwright` has been added and
   verified; this is the primary pass/fail result for covered assertions. Do not substitute a local
   test run. Use `agent-browser`
   only for a separately ticketed and explicitly approved manual fallback. For scopes outside the
   pilot, keep the existing `agent-browser` workflow.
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


## Waktu tunggu input pengguna

Setelah meminta jawaban melalui `request_user_input_async`, beri pengguna waktu **5 menit penuh**
untuk merespons sebelum mengulang pertanyaan atau menganggap tidak ada preferensi. Berhenti
menunggu lebih awal jika jawaban sudah masuk.

- Sebelum lima menit berlalu, jangan mengulang pertanyaan, mengambil keputusan dari keheningan,
  atau melanjutkan pekerjaan yang bergantung pada jawabannya. Pekerjaan independen boleh berjalan.
- Untuk approval atau gate wajib, timeout bukan persetujuan. Jika belum ada jawaban setelah lima
  menit, tetap berhenti pada gate dan tunggu respons; jangan melakukan aksi yang memerlukan izin.
- Untuk klarifikasi opsional, setelah lima menit boleh lanjut dengan asumsi aman yang dinyatakan
  jelas, hanya jika jawabannya tidak diwajibkan oleh policy atau mengubah scope/risiko secara
  material.
- Pantau dalam interval paling lama 60 detik dan beri update singkat jika penantian berlanjut.

## Agent skills

### Engineering flow

All repository engineering work follows `docs/agents/engineering-flow.md`. Read it when
starting or resuming feature, bug, or maintenance work; its stage gates determine whether
the next action follows this order: grilling, spec, ticket, implementation run instructions,
  code and static checks, user-feedback wait, review, commit/push, then GitHub Actions verification
  when requested by the user. Stop at the feedback gate until the user responds or asks to proceed.

#### User review response before code review and Playwright

After presenting an implementation and its static-check results, wait for the user's own review
response before starting code review. Approval of a spec, ticket, or test seams does not count as
review of the implementation. If the user requests adjustments, complete them, rerun relevant
static checks, present the updated result, and wait for the user's review response again. Silence
and timeout are not a review response or permission to proceed.

#### GitHub test and release sequence

- Run PHPUnit/unit tests and Playwright/E2E through the repository's GitHub Actions workflows.
  Do not run these suites locally unless the user explicitly asks. Before commit, report static
  checks and leave automated test status pending.
- After the user accepts the implementation, run the required code review. If review requires a
  code change, make it, rerun relevant static checks, and return to the user-feedback gate.
- Once the accepted change passes review, commit and push the scoped ticket changes. The push
  triggers GitHub Actions; do not poll or inspect the workflow result until the user says the run
  has finished and asks for a check.
- When asked, inspect the relevant GitHub Actions run and report the exact unit-test and E2E
  results. If a check fails, fix the cause, present the updated implementation for user review,
  then repeat the review, commit/push, and user-requested CI check sequence.
- Keep the ticket open while required GitHub checks are pending or failing. Close it only after
  the acceptance criteria and relevant CI evidence are confirmed.

Manual browser testing still requires its own issue and explicit user permission.

### Issue tracker

Issues and specs live in GitHub Issues; use the `gh` CLI. See `docs/agents/issue-tracker.md`.

### Triage labels

Use the five default labels: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, and `wontfix`. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: read the root `GLOSSARY.md` and relevant ADRs in `docs/adr/`. See `docs/agents/domain.md`.

### Readiness catalog synchronization

Status kesiapan modul (`app/DemoReadinessCatalog.php` + `views/Komponen/DemoReadiness.blade.php`)
hanya ditampilkan di halaman `Migration-Web` (bukan di Dashboard HRIS atau Dashboard Koperasi).
Setiap kali sebuah revisi menyelesaikan fitur, menutup blocker, atau mengubah kesiapan produksi
suatu modul, wajib memperbarui entri modul terkait dan `LAST_REVISION_DATE` di
`app/DemoReadinessCatalog.php` agar catatan kesiapan di `Migration-Web` selalu akurat.
