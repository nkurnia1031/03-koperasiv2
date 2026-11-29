# Run instructions — Payroll issue #53

**Status:** implementation and two-axis review complete; final feature CI pending
**Ticket:** [#53 — Revisi final pada periode sama dan selesaikan selisih](https://github.com/nkurnia1031/03-koperasiv2/issues/53)
**Parent contract:** #48, updated 2026-11-27. Its minimum feature scope and deferred-test decision supersede older ticket test bullets.

## Goal

Allow Bendahara to append a same-period payroll revision after finalization, require a new Pimpinan approval, publish a new immutable slip revision, and settle any difference through an append-only additional-payment/refund ledger.

## Design read and current-flow audit

- **Users:** Bendahara prepares the new revision and records actual settlement movements; Pimpinan approves the complete new calculation; employees continue reading their latest approved slip; Auditor/Pimpinan can read prior payment evidence.
- **Main work:** see which final revision is active, compare its net with actual paid/refunded movements, and record a supported same-period settlement action with proof.
- **Information density:** operational and table-oriented. Keep revision and settlement summaries beside their existing payroll/payment tables, with prior movements available as readable history.
- **Accessibility and brand:** preserve the existing Bootstrap/Blade patterns, tokens, field labels, inline errors, focus behavior, responsive tables, CSRF and permission conventions.
- **Existing flow:** #51 already binds approvals to calculation runs and snapshots final slips; #52 records the original payment and exports unpaid transfers. Both currently assume one finalization per period and one payment per employee. Keep old snapshots and payment records untouched.

## Implementation boundaries

**Owned paths**

- Payroll finalization, approval revision binding, adjustment/recalculation guard, and employee slip repositories under `app/HRD/Modules/Payroll/`
- Manual payment service/store/repository and proof access under `app/HRD/Modules/Payroll/`
- `app/HRD/Modules/Workflow/Services/WorkflowService.php` (new payroll request only after its prior approval was finalized)
- `app/HRD/Modules/Payroll/Controllers/PayrollController.php`
- `router/RouteRegistry.php` role-code syntax validation, `router/hrd-routes.php`, and `router/permissions.php` only for the settlement action
- `db/migrations/` additive revision-safe indexes and settlement ledger
- Existing payroll review, employee slip, and payment views under `views/Pages/HRD/Payroll/`
- Focused payroll unit and migration-contract tests under `development/tests/`
- This run instruction and a dated handoff under `development/Rencana/`

**Forbidden scope**

- Never update or delete a prior finalization, slip snapshot, approval request/decision, base payment, proof, attendance, leave, overtime, or other source record.
- Do not enable production finalization, alter `finalization_enabled`/`production_enabled`, or implement release gate #54.
- Do not change #11–#13 UAT, #4, Spec 28, source integration #55, or the #56 smoke contract.
- Do not run migrations, PHPUnit, browser/UAT, E2E, or GitHub Actions during implementation. Do not use a shared or production payroll database.

## Acceptance and unit-test seams

- A same-period correction creates a new calculation/approval/finalization revision; replaying its finalization does not create another revision.
- New approval is bound to the exact latest complete run. The prior approved request remains immutable and cannot approve a later run.
- Old finalized slips remain readable while the new revision is pending; after approval, the newest final slip is selected without deleting the old one.
- Settlement compares latest approved net against base payment plus additional payments less refunds, and displays a positive additional amount or refund due separately from slip status.
- Bendahara can append an actual additional payment or refund with a positive amount, actual date, reference, proof, actor and period. A stale slip, invalid movement, unauthorized actor, or replayed request is rejected/idempotent without duplicate financial movement.
- Earlier movements and evidence remain readable. No settlement movement is carried to another payroll period.
- Unit tests cover revision append/idempotency, latest-slip selection, pending-period visibility, net-difference calculation, movement validation/authorization/idempotency, and invalid/over-refund cases.
- The one synthetic light E2E remains owned by #56. Run unit tests and that smoke only through GitHub Actions after #55 and #49–#53 are implemented and reviewed and after the user's later instruction.

**Review result:** Standards PASS after fixing migration index detection and deduplicating
request-hash serialization. Spec PASS with no remaining findings. The correction preserves old
final records, binds new approval to the latest run, and records same-period additional payments
or refunds without carry-forward.

## Verification

During implementation: PHP lint, JavaScript syntax if edited, migration/test fixture syntax, `git diff --check`, and Graphify update. Do not execute application tests or migration.

**Database/browser scope:** no payroll DB, migration application, browser session, screenshots, traces, manual test, UAT, or Actions run.

**Execution:** direct implementation using Ask Matt `/implement`, `/tdd`, then `/code-review`; tests are authored but held for the final user-authorized Actions stage. AGY is not used under the repository's temporary direct-execution policy.
