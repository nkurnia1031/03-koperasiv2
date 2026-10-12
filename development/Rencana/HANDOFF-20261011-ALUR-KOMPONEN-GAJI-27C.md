# Handoff PAYROLL-COMP-27C

```text
task: PAYROLL-COMP-27C
status: DONE
scope: immutable payroll calculation revisions, explicit recalculate, zero-quantity audit, late overtime selection/allocation, and Bendahara permissions
database_scope: local development database; Phinx development target and application DB target matched on localhost
files_changed:
  - app/HRD/Modules/Payroll/Services/PayrollService.php
  - app/HRD/Modules/Payroll/Repositories/PayrollRepository.php
  - app/HRD/Modules/Payroll/Repositories/PayrollAdjustmentRepository.php
  - app/HRD/Modules/Payroll/Services/ApprovedOvertimeHoursPreviousMonthProvider.php
  - app/HRD/Modules/Payroll/Controllers/PayrollController.php
  - app/HRD/Modules/Payroll/module.php
  - app/Access/route-permission-matrix.php
  - development/scripts/access/audit-route-catalog.php
  - db/migrations/20261011020000_hr_payroll_calculation_revisions.php
  - development/tests/HRD/Payroll/ComponentPayrollIntegrationTest.php
  - development/tests/HRD/Payroll/PayrollContractTest.php
  - development/tests/HRD/Payroll/PayrollClaimDatabaseTest.php
  - development/Rencana/27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/27-TIKET-DRAFT-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/ACCESS/ROUTE-PERMISSION-MATRIX.md
  - development/Rencana/HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27C.md
diff_stat: see the task-scoped git diff; the repository worktree contains unrelated pre-existing dirty files and generated Graphify artifacts
tests: PASS — scoped payroll suite: 36 tests, 237 assertions. Database class: 2 tests, 45 assertions. PHP lint and git diff --check passed.
graphify: query "PAYROLL-COMP-27C legacy payroll revision 1 backfill migration review_required overtime allocation"; update exit 0; 10267 nodes, 18111 edges, 774 communities. Existing partial syntax warning remains at app/HRD/Modules/ESS/Services/EmployeeDocumentService.php:313.
database: migrations 20261011010000 and 20261011020000 are up; pending_count=0. A verified backup was created outside the web root before migration. Backfill: 1 legacy run, 7 employee snapshots, 4 detail snapshots, 0 review-required overtime allocations, 0 unlinked payroll snapshots, and 0 payroll rows without an active run. Marked test fixtures were cleaned; post-test counts are zero.
browser: not applicable to backend stage 27C. Stage 27D uses agent-browser scope kjppt-payroll-component-flow.
risks: development roster has 22 active employees, with 16 covered by all four mandatory assignments; other incomplete employees can keep a payroll period out of review. Database rollback/reapply was not run against development data. This evidence does not establish production payroll, final tax/BPJS, bank transfer, finalization, or cross-role UAT.
decision: initial calculate is one-time; recalculate needs actor and expected revision and appends a snapshot. Incomplete runs preserve the active projection. Bendahara selects late overtime sources and confirms valid zero. Unique source allocation is transaction-bound. Bonus remains outside salary components.
next: PAYROLL-COMP-27D — inspect and present assignment formula, review status/blockers/revision, calculation trace, employer contributions outside THP, and slip snapshot through the existing view model. Preserve finalization disabled.
agy: not used — temporary direct-execution policy.
```

## Implementation and verification

- Fake-connection coverage includes immutable revisions, stale expected revision, incomplete blockers, employee/component/source/hash/revision-bound zero confirmation, replay rejection, late-overtime selection, cross-period reuse rejection, and rollback on allocation conflict.
- `PayrollClaimDatabaseTest` now creates all four mandatory compensation assignments, accepted attendance reviews, and July overtime for its August payroll period. It checks revision snapshots and claim/source uniqueness without depending on unrelated employees in the development roster.
- The two-connection race worker uses ready/result files with bounded waits. An earlier Windows anonymous-pipe attempt hung; its worker was stopped, the exact marked race fixture was verified by ID/timestamp and cleaned, and the revised test passed.
- The final scoped suite ran against the development database and passed: 36 tests, 237 assertions. The race and persistence tests passed independently and together.
- Phinx status after migration reports both payroll migrations `up` and no pending migrations. Legacy backfill is present and reconciled to active payroll pointers.

## Acceptance limits

- The integration run's fixture employee is complete, but the period can remain `incomplete` because six other active development employees lack mandatory assignments. The test verifies each employee's revision snapshot; it does not claim that the overall development roster is review-ready.
- No migration rollback/reapply was run on development. The migration intentionally refuses rollback when revision/allocation/confirmation data exists; the verified pre-migration backup remains outside the repository.
- UI, slip presentation, keyboard/mobile behavior, role-valid browser action, and refresh persistence are owned by 27D/27E and remain pending.
- Payroll remains draft-only. No claim is made for production payroll, final tax/BPJS, bank transfer, finalization, or complete multi-role UAT.
