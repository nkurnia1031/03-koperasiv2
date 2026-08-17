# Repository Agent Policy

Graphify is mandatory for every task concerning this repository, for both the main agent and all delegated/subagents.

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
  `Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md` berlaku penuh.

## AGY orchestration

Jika diaktifkan kembali secara eksplisit, Google Antigravity CLI (`agy`) hanya boleh digunakan
menurut workflow pada `Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md`. Bagian ini bukan kewajiban selama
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
file under `Rencana/temp/state/<TASK-ID>.json`; do not use one shared state file. Maximum iteration
is one initial implementation plus two corrective passes. Unresolved ambiguity or scope drift is a
blocker for human review, not permission to continue automatically.

The AGY contract is operational guidance; it does not relax any security, browser, ownership, or
Graphify rule below.

## Redesign stages 14A-14H

Tasks from `Rencana/14A-AUDIT-UI-DAN-BASELINE.md` through
`Rencana/14H-AKSESIBILITAS-REGRESI-DAN-HANDOFF.md` must run Graphify first and then load the
installed skill `redesign-existing-projects`. The approved upstream commit and SHA-256 are
locked in `Rencana/REDESIGN/UPSTREAM-LOCK.md`.

If that skill is missing or its hash differs, stop before editing UI files. Install the pinned
revision with the built-in `skill-installer`, restart the agent session, and verify the hash.
Do not silently substitute another TasteSkill variant or an unpinned upstream `main`.

## Dynamic access UI stage 16D

`Rencana/16D-UI-ROLE-DAN-PERMISSION.md` must also run Graphify first and then load the same
pinned `redesign-existing-projects` skill from `Rencana/REDESIGN/UPSTREAM-LOCK.md`. If the skill
is missing or its hash differs, stop before editing access-management view/CSS files.

## Browser testing

Every task that requires browser, visual, UI, responsive, or end-to-end verification must use
the repository's `agent-browser` workflow. Do not declare browser verification unavailable
before checking the installed `agent-browser` command and the helper in
`scripts/browser/Use-AdminSession.ps1`.

1. Reuse the persistent Admin session in `tests/browser/.auth/admin.json` through
   `scripts/browser/Use-AdminSession.ps1`. Do not log in again while that session is valid.
2. If the state is missing or expired, bootstrap it with the demo login documented in
   `AkunDemo.md`, then save/reuse the refreshed state. Never copy credentials into test source,
   logs, screenshots, or handoff documents.
3. One browser session follows one explicitly named plan scope, such as
   `Rencana/14F-REDESIGN-KOPERASI-ANGGOTA.md`, following
   `Rencana/15-BROWSER-TEST-PER-MODUL.md`. A scope may cover related routes, but do not mix
   unrelated plan scopes in one session.
4. Playwright may provide repeatable assertions and artifacts, but it does not replace the
   mandatory `agent-browser` visual and interaction check.
5. Never commit `tests/browser/.auth/*.json`. If `agent-browser` cannot run, record the exact
   environment failure and leave browser acceptance pending; do not silently mark it passed or
   substitute another browser as the final visual evidence.

## Production hardening 17A–17F

For `Rencana/17-README-ORKESTRASI-PRODUCTION-UX.md` through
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
