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

- Every new or resumed change follows the stages below in order. Use `/grill-with-docs` to
  clarify the request from the existing conversation and records; ask only about unresolved
  choices that would change scope or behavior. A raw incoming issue may be triaged first, and a
  difficult, demonstrably broken behavior may use `/diagnosing-bugs` during this stage.
- Write a lightweight or full spec after grilling. Use `/prototype` only when a runnable UI or
  behavior would answer an open design question; record the result in the spec and return to the
  sequence.
- Create or confirm a GitHub ticket after the spec. Even a bounded change needs a ticket; it may
  be a concise issue for a single-session task. An existing approved ticket can serve this stage.

## Spec and ticket gates

- `/to-spec` captures the agreed user problem, solution, stories, implementation decisions,
  seams, tests, and out-of-scope items. Keep the spec proportionate to the work. Publish it to
  GitHub with `ready-for-agent` only after its proposed test seams are approved by the user.
- `/to-tickets` proposes the implementation ticket or vertical slices in dependency order. The
  user approves scope, granularity, and blocking edges before publication. Publish one issue per
  ticket, create native GitHub dependency edges when needed, and apply `ready-for-agent` to fully
  specified tickets.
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

## Run instructions and implementation

- After the ticket is approved and actionable, prepare concise run instructions for the
  implementation: ticket and spec links, goal, owned and forbidden paths, acceptance criteria,
  required unit-test commands, and any database or browser scope. Resolve dependencies and
  prerequisites before editing. Use `/implement` for the approved ticket and `/tdd` for behavior
  changes. Use `/implement-spec` only when the user asks to orchestrate a complete ticket graph.
- Keep each ticket's owned paths and forbidden paths. Before source edits, inspect the dirty
  worktree and Graphify scope; preserve unrelated changes.
- Finish code changes and required unit tests, then report changed files, test commands/results,
  remaining limits, and the next stage. This is the **user-feedback gate**: stop and wait for the
  user's feedback before starting review. Give the user at least five minutes to respond when
  review or behavior feedback is required. If no response arrives, keep dependent work pending;
  elapsed time is not approval. If the user requests changes, make them, rerun affected unit
  tests, and return to this gate. A message to continue or proceed releases the gate.

## Review and optional E2E

- After the user-feedback gate is released, run `/code-review` against both project standards and
  the approved spec. Resolve findings and rerun affected unit tests. If review changes behavior or
  scope, report the updated result and wait at the user-feedback gate again before resuming.
- End-to-end testing is optional and happens after review. Run it when the approved ticket calls
  for it, review identifies a gap that requires it, or the user requests it; record a clear
  `NOT_RUN` reason when omitted. Manual tests remain subject to their separate ticket and explicit
  user permission requirements.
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

The current stage is complete only when its stage-specific acceptance criteria and evidence are
recorded. A code-and-unit-test handoff is not a completed review or ticket closure. At final
closure, acceptance criteria, required tests/review, tracker state, parent checklist, handoff
evidence, and Graphify update (when source changed) must agree. Record `PARTIAL` when a required
browser, database, role, or persistence path remains unverified, and name the first remaining
action. Re-read the published issue and latest handoff before closing to catch stale links,
missing native blockers, or contradictory status. Cross-check all task-linked specs, run
instructions, and handoffs for superseded decisions or test results; mark replaced behavior as
historical rather than current acceptance.
