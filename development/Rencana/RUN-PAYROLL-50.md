# Run instructions — Payroll issue #50

**Status:** implementation and two-axis review complete; final Actions evidence pending
**Ticket:** [#50 — Catat koreksi menit kerja terjadwal berbukti](https://github.com/nkurnia1031/03-koperasiv2/issues/50)
**Parent contract:** #48, updated 2026-11-27. It supersedes any conflicting older payroll test plan.

## Goal

Allow Payroll Admin to record an evidenced signed-minute correction for a scheduled work date, then let Bendahara accept or reject it, including when Bendahara created it. Keep attendance and overtime source rows untouched. Apply an accepted correction only in an explicit new payroll revision, preserving previous snapshots.

## Current decisions and dependencies

- Issue #48 says deferred #11–#13 UAT does not block this implementation. #13 remains open; its native blocker edge was removed from #50 without closing #13.
- #50's test criteria now match #48: add unit coverage and reserve one integrated light smoke for #56. Run both through GitHub Actions after #55 and #49–#53 are implemented and reviewed. Do not run test suites locally, browser UAT, manual testing, or the broad service/database matrix.
- Payroll stays fail-closed. Do not enable production finalization, payment, or release gate #54.

## Design read

- **Users:** Payroll Admin records a correction; Bendahara reviews and decides it; both need a clear period and employee context.
- **Main work:** capture work date, signed minutes, reason, supervisor confirmation reference, and evidence reference, then show whether the correction is pending, accepted, or rejected.
- **Information density:** operational and table-oriented; put the period selector beside the correction queue and keep the entry form short.
- **Accessibility and brand:** reuse the existing Blade/Bootstrap payroll review patterns, field labels and inline errors; retain keyboard focus, mobile layout, and current brand tokens. Show the recalculation consequence before approval.

## Implementation boundaries

**Owned paths**

- `app/HRD/Modules/Payroll/Services/PayrollWorkTimeCorrectionService.php`
- `app/HRD/Modules/Payroll/Services/PayrollAdjustmentService.php`
- `app/HRD/Modules/Payroll/Services/PayrollAdjustmentPreviewService.php`
- `app/HRD/Modules/Payroll/Services/PayrollCalculator.php`
- `app/HRD/Modules/Payroll/Services/PaidMinutesResolver.php`
- `app/HRD/Modules/Payroll/Controllers/PayrollController.php`
- `app/HRD/Modules/Workflow/Services/WorkflowService.php` (payroll-period submission gate only)
- `router/hrd-routes.php`
- `router/permissions.php` (register the dedicated correction permission)
- `db/migrations/20261127030000_hr_payroll_scheduled_work_corrections.php`
- `views/Pages/HRD/Payroll/Review.blade.php`
- scoped route baseline/permission and payroll unit tests under `development/tests/`
- `development/tests/HRD/Workflow/WorkflowServiceAuthorizationTest.php`
- this run instruction and dated handoff under `development/Rencana/`

**Forbidden scope**

- Do not edit attendance, overtime, leave, permission, trip, or finalized payroll source records.
- Do not change the #11–#13 implementation/UAT, #4, Spec 28, or the separate #54 production release gate.
- Do not run migrations, local test suites, browser UAT, manual browser testing, or GitHub Actions during implementation.
- Do not read or copy credentials, secrets, production payroll, or personal data.

## Acceptance and review

- Create the correction only for a supported scheduled work date with a nonzero signed integer, reason, supervisor confirmation reference, evidence reference, assignment ID, and schedule ID.
- Permission checks apply at both route and service. Bendahara can decide a proposed correction even if they created it. Replaying a decision or using a stale version is rejected without a second payroll effect.
- The correction remains separate from attendance and approved overtime. Existing generic adjustment routes cannot bypass the work-date and supervisor/evidence requirements for paid-minute corrections.
- Payroll approval submission locks the same period row as correction create/decision, rejects proposed corrections, and requires each accepted correction to appear as applied in the active calculation revision.
- A submitted, in-progress, or approved payroll request blocks explicit recalculation until that request is resolved; the same period lock serializes recalculation against approval submission.
- Approval alone does not alter a payroll snapshot. Only explicit same-period recalculation creates a new immutable revision. Previous revisions stay unchanged, and the source trace identifies the correction and its evidence references.
- Add unit tests for validation, permissions, work-date support, self-decision, rejection, audit context, idempotent/stale decisions, source immutability, over-target scheduled minutes, revision-only application, and snapshot stability.
- Standards and Spec review are complete. The only advisory smell and its defense-in-depth rationale are recorded below; static checks were rerun after documenting the boundary.

**Review result:** Spec PASS. Standards PASS for documented standards. The reviewer noted an
optional overlap between preview validation and calculator snapshot validation; this is retained
as defense in depth because the calculator can be called without the preview service, and that
boundary is now documented beside `verifiedNetCorrectionMinutes()`.

## Verification and environment

- During implementation: PHP syntax checks, JS syntax if edited, route/fixture JSON parse, and `git diff --check`; no PHPUnit, database, migration, browser, UAT, or Actions execution.
- At the end, after all minimum feature tickets are implemented and reviewed and after the user's later instruction: run unit tests and the single #56 smoke through GitHub Actions with synthetic isolated data. Keep #50 and #56 open until CI evidence exists.
- Database scope: none during this ticket's implementation; no migration application.
- Browser scope: none during implementation; #11–#13 UAT remains deferred.
- Reviewer agents: existing `/root/review55_spec` and `/root/review55_standards`, each must run a fresh task-specific Graphify query before source inspection.
- Execution: Codex direct implementation using Ask Matt `/implement` and `/tdd`; AGY not used under the repository's temporary direct-execution policy.
