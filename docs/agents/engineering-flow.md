# Engineering flow

Use the Ask Matt skills installed for this workspace. `AGENTS.md` requires Graphify for every
repository task; this document defines the engineering stages after that repository entry gate.

## Start or resume

1. Read the task-specific latest handoff and the active plan's current status.
2. Run `git status --short`, then the task-specific Graphify query before planning, searching,
   or reading source. Follow repository ownership, security, and test instructions.
3. When the user says “lanjutkan”, continue at the first incomplete stage in the active plan's
   dependency order. Do not restart completed work or jump over a pending approval, spec, or ticket gate.
4. Before the first Ask Matt flow in a repo, run `/setup-matt-pocock-skills` once when the
   tracker, triage labels, or domain-doc layout are not configured. This repo already has those
   settings in `docs/agents/`; rerun setup only to switch or rebuild that configuration.

## Choose the path

- New work in a repository starts with `/grill-with-docs`. Use the existing conversation and
  decisions; ask only about unresolved choices that would change scope or behavior.
- A raw incoming issue goes through `/triage`. A difficult, demonstrably broken behavior goes
  through `/diagnosing-bugs` and its regression-test loop.
- Use `/prototype` only when a runnable UI or behavior would answer an open design question.
  Record the result and return to the main flow.
- After grilling, use `/to-spec` for work that spans sessions or modules, has material business
  or data risk, or needs multiple tickets. For a bounded task that fits one session, use
  `/implement` in the same context.

## Spec and ticket gates

- `/to-spec` captures the agreed user problem, solution, stories, implementation decisions,
  seams, tests, and out-of-scope items. Publish the spec to GitHub with `ready-for-agent` only
  after its proposed test seams are approved by the user.
- `/to-tickets` proposes vertical slices in dependency order. The user approves ticket scope,
  granularity, and blocking edges before publication. Publish one issue per ticket, create native
  GitHub dependency edges, and apply `ready-for-agent` to fully specified tickets.
- Keep the parent issue open as the umbrella and published spec. Its `ready-for-agent` label means
  the spec is ready; child blockers determine which implementation ticket is actionable. During
  ticket publication, do not rewrite or close the parent. Update its progress checklist only when
  the user asks to synchronize tracker status or the parent was explicitly created as a progress ledger.
- A ticket is actionable when its open blockers are closed. The label describes readiness of the
  ticket; native dependency edges describe whether it is on the current frontier.
- Keep the sources of truth distinct: business decisions live in the decision record/ADR, the
  implementation contract lives in the spec, ticket state and blockers live in GitHub, and test
  or UAT evidence lives in the dated handoff. A status summary points to those records rather than
  copying their full contents.

## Implement and close

- Work one approved ticket at a time from a fresh context using `/implement`. Follow `/tdd` for
  behavior changes, then `/code-review` against both project standards and the approved spec.
  Use `/implement-spec` only when the user wants orchestration across a complete ticket graph.
- Keep each ticket's owned paths and forbidden paths. Before source edits, inspect the dirty
  worktree and Graphify scope; preserve unrelated changes.
- Close a ticket only when its own acceptance criteria have evidence. Leave role-level or
  cross-ticket acceptance to the ticket that owns that UAT; do not imply it passed from unit tests.
- For role acceptance, verify with the role's valid session and permissions. `Login as` can verify
  a presentation or privacy path, but by itself does not prove a role's own approval workflow.
- At the end of a build, run `/retro` in the same session before clearing context. Convert a
  mechanical recurring mistake into a check and a judgment lesson into a written standard.
- Update the spec's status summary and the handoff after stage completion; update GitHub issue
  state and parent progress when the active task includes tracker synchronization. Do not mark a
  parent complete while any child remains open.

## Completion check

The current stage is complete only when its acceptance criteria, required tests/review, tracker
state, parent checklist, handoff evidence, and Graphify update (when source changed) agree. Record
`PARTIAL` when a required browser, database, role, or persistence path remains unverified, and
name the first remaining action. Re-read the published issue and latest handoff before closing to
catch stale links, missing native blockers, or contradictory status.
