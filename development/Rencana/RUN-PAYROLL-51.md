# Run instructions — Payroll issue #51

**Status:** approved, unblocked for implementation; tests deferred to the shared final CI run
**Ticket:** [#51 — Setujui dan finalisasi revisi payroll beserta slip](https://github.com/nkurnia1031/03-koperasiv2/issues/51)
**Parent contract:** #48, updated 2026-11-27; it supersedes the earlier role-based Playwright matrix in #51.

## Goal

Bind Pimpinan approval to the exact complete active calculation run, finalize only that approved run as an immutable result, and let each employee view only their own final slip with transfer status shown separately.

## Design read and current-flow audit

- **Users:** Pimpinan reviews and approves or returns one payroll revision; an employee reads their own final slip.
- **Main work:** make the reviewed revision and its consequences clear, then finalize only that revision. Employees need a plain distinction between a final slip and an actual bank transfer.
- **Information density:** operational and table-oriented; keep the approval/revision summary near the primary action and details in the existing review/slip sections.
- **Accessibility and brand:** preserve the BladeOne/Bootstrap patterns, teal tokens, visible labels, keyboard focus, responsive table behavior, inline errors, and existing route/permission names.
- **Existing flow:** review, approval decision, finalization, and employee slip routes already exist. The workflow request currently references only the period, while the finalizer selects the latest approved request; neither persists the exact run/revision reviewed. The finalizer already blocks negative net, snapshots slips, and keeps finalization disabled unless policy explicitly allows it. Employee slip queries already scope records to the signed-in account; payment recording belongs to #52.

## Implementation boundaries

**Owned paths**

- `app/HRD/Modules/Workflow/Services/WorkflowService.php` (payroll approval submission/decision lock and revision binding only)
- `app/HRD/Modules/Payroll/Services/PayrollApprovalDecisionHandler.php`
- `app/HRD/Modules/Payroll/Services/PayrollFinalizationService.php`
- `app/HRD/Modules/Payroll/Services/PayrollAdjustmentPreviewService.php` (share the reviewed final projection and prevent an already-applied scheduled correction from being applied twice)
- `app/HRD/Modules/Payroll/Services/PayrollReviewService.php`
- `app/HRD/Modules/Payroll/Services/PayrollPresentationService.php`
- `app/HRD/Modules/Payroll/Controllers/PayrollController.php`
- `app/HRD/Modules/Payroll/Repositories/PayrollAdjustmentRepository.php`
- `app/HRD/Modules/Payroll/Repositories/PayrollRepository.php`
- `app/HRD/Modules/Payroll/Repositories/PayrollApprovalRevisionRepository.php`
- `db/migrations/20261127040000_hr_payroll_approval_revision_binding.php`
- `views/Pages/HRD/Payroll/Review.blade.php`
- `views/Pages/HRD/Workflow/Inbox.blade.php` (payroll decisions link to revision review instead of offering context-free inbox actions)
- `views/Pages/HRD/Payroll/Slip.blade.php`
- `views/Pages/HRD/Payroll/MySlips.blade.php`
- `views/Pages/HRD/Payroll/MySlip.blade.php`
- scoped payroll/workflow unit and route contract tests under `development/tests/`
- this run instruction and a dated handoff under `development/Rencana/`

**Forbidden scope**

- Do not set `finalization_enabled` or `production_enabled` to true; release readiness and activation remain in #54.
- Do not implement transfer export/payment records (#52) or same-period post-final revisions/settlement (#53).
- Do not change #11–#13 UAT, #4, Spec 28, or the separately deferred production release work.
- Do not run PHPUnit, E2E/UAT, browser checks, migrations, or GitHub Actions during implementation. Do not use production/shared payroll data or credentials.

## Acceptance and review

- Payroll approval captures the active complete run ID, revision number, aggregate input/source hashes, employee count, the adjustment ledger snapshot/hash, and a deterministic fingerprint in an immutable binding for that approval request.
- Approval cannot be submitted against an incomplete, empty, stale, or non-latest active run. Approval decisions and finalization reject missing or mismatched bindings.
- Pimpinan sees the bound run ID, revision, and fingerprint adjacent to payroll decision controls. The general workflow inbox links payroll requests to that review and does not offer context-free direct decisions.
- Payroll submission, approval decision, and recalculation serialize on the period row. A changed revision cannot inherit approval from a previous run.
- Finalization snapshots the exact binding and only its approved active run; the slip totals and details use the same accepted-adjustment projection shown in review. Negative net, incomplete inputs, or missing tax trace block before writes. Existing idempotency and production fail-closed behavior remain intact.
- Final slips remain immutable and idempotent. Employee slip list/detail remain account-scoped; show slip status separately from transfer status, which is “Belum dicatat” until #52 supplies payment records.
- Unit tests cover exact-run/adjustment binding, stale/missing binding rejection, applied-correction de-duplication, adjustment projection in final slips, negative-net and incomplete-source rejection, missing approved tax-trace rejection, idempotency, employee ownership, revision context in approval views, and status separation. The single light end-to-end smoke remains owned by #56.
- After #51 is implemented and reviewed, keep it open until the shared unit tests and #56 smoke pass in GitHub Actions on synthetic isolated data. Deferred payroll UAT and role-based browser matrices remain not run.

## Verification

During implementation only: `php -l` changed PHP, static JavaScript syntax if edited, route/fixture JSON parse, and `git diff --check`. No test suites or migration execution.

**Database/browser scope:** no live database, no migration run, no browser session, no UAT, and no screenshot/trace capture during implementation.

**Execution:** Codex direct implementation with the Ask Matt `/implement` and `/tdd` workflow; AGY not used under the repository's temporary direct-execution policy.
