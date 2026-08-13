# Repository Agent Policy

Graphify is mandatory for every task concerning this repository, for both the main agent and all delegated/subagents.

1. Before planning, searching, or reading source files, run `graphify query "<the user's request in repository terms>"` when `graphify-out/graph.json` exists.
2. Use `graphify path` for dependency/data-flow questions and `graphify explain` for a focused symbol or concept. Raw `rg`/file reads may follow only to verify the scoped files returned by Graphify or when the graph has no relevant result.
3. If the graph is missing, build it first with `graphify extract . --code-only`. If code changed, run `graphify update .` before completing the task.
4. Delegation prompts must explicitly require the delegated agent to consult Graphify first. Never assume an experienced or previously initialized agent remembers this policy.
5. Report briefly when Graphify is unavailable or stale; do not silently bypass it.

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
