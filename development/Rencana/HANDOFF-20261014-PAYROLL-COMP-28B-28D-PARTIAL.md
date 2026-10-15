task: PAYROLL-COMP-28B–28D / GitHub issues #11–#13
status: PARTIAL — implementation and automated payroll verification complete; #11 direct UAT started and partially verified; #12–#13 UAT not started
scope: continue from the existing 28B checkpoint without repeating 28A/28B implementation; complete 28C calculation behavior and 28D one-period adjustments/revision projection. Payroll remains draft.
files_changed:
  - app/Access/route-permission-matrix.php
  - app/HRD/Modules/Payroll/Components/SalaryComponentFormulaCatalog.php
  - app/HRD/Modules/Payroll/Controllers/PayrollController.php
  - app/HRD/Modules/Payroll/Repositories/PayrollAdjustmentRepository.php
  - app/HRD/Modules/Payroll/Services/PayrollAdjustmentPreviewService.php
  - app/HRD/Modules/Payroll/Services/PayrollAdjustmentService.php
  - app/HRD/Modules/Payroll/Services/PayrollCalculator.php
  - app/HRD/Modules/Payroll/Services/PayrollService.php
  - app/HRD/Modules/Payroll/module.php
  - db/migrations/20261014020000_hr_payroll_component_adjustment_snapshot.php
  - views/Pages/HRD/Payroll/Index.blade.php
  - views/Pages/HRD/Payroll/Review.blade.php
  - views/Pages/HRD/Payroll/MySlip.blade.php
  - development/tests/HRD/Payroll/ComponentPayrollIntegrationTest.php
  - development/tests/HRD/Payroll/Components/SalaryComponentFormulaCatalogTest.php
  - development/tests/HRD/Payroll/PayrollAdjustmentPreviewServiceTest.php
  - development/tests/HRD/Payroll/PayrollAdjustmentReviewContractTest.php
  - development/tests/HRD/Payroll/PayrollAdjustmentServiceTest.php
  - development/tests/HRD/Payroll/PayrollCalculatorTest.php
diff_stat: see scoped `git diff --stat`; the adjustment migration is new/untracked. Do not include unrelated workbook or `graphify-out/` changes in the feature diff.
tests: PASS — `php vendor/bin/phpunit development/tests/HRD/Payroll` (172 tests, 854 assertions, 2 skipped); PHP lint on changed PHP files. Guarded 28B migration DB UAT PASS (4 tests, 16 assertions). No application tests were run during this documentation-only UAT update.
graphify: task query run for issues #11–#13 and focused PayrollAdjustmentService/recalculation/component path queries; `graphify update .` completed successfully after source changes. Existing unrelated parse warning remains at `app/HRD/Modules/ESS/Services/EmployeeDocumentService.php:313`; Graphify artifacts stay local/uncommitted.
browser: #11 scope `kjppt-payroll-component-28b`; local app only. Existing `admin.json` state was reused without another login after the repository helper timed out at `networkidle`. Document response was GET 200 `text/html`. A marked dynamic component was created with a future effective date, edited, archived, then absent from the active catalog after refresh; POST responses were 200 `application/json`. A second marked component was discovered after a 409 retry had already left one persisted version; it was unassigned at that point and then archived. A synthetic employee with zero initial assignments received a future-effective assignment; editing created a second effective-dated version. Both versions were archived through the confirmation UI, and after refresh their history remained visible without active edit/archive actions. Local read-only DB checks confirmed actor/timestamp and before/after audit payload presence. Blank catalog and assignment forms showed validation with no POST. Desktop showed 22 summary rows with 22 unique employee IDs; at 390px, cards were visible and document width remained 390px with keyboard focus visible. No screenshot was retained because the page could expose payroll amounts. No payroll period was calculated or snapshot recalculated. Role-valid Bendahara/unauthorized paths, protected-default service rejection, global optional-default toggles/readiness, mid-period snapshot behavior, and complete loading/error/denied coverage remain pending.
  #11 scope: `kjppt-payroll-component-28b`; test management, protection, audit, global defaults, snapshot, persistence, permissions, mobile/keyboard and migration behavior.
  #12 scope: `kjppt-payroll-component-28c`; test no automatic BPJS rates/caps, manual employee/employer BPJS, taxable TER base, eligible post-TER gross-up, traces, immutability and draft state.
  #13 scope: `kjppt-payroll-component-revision-28`; test Bendahara-only named-component adjustment, no assignment/snapshot mutation before explicit recalc, expected revision/stale rejection, immutable history, unique overtime allocation, slip and persistence.
risiko: changes affect draft calculation and one-period ledger only. New snapshots no longer generate BPJS from policy rates/caps; manual BPJS assignments are required. PPh21 stays automatic; TER uses taxable earnings and gross-up applies only to catalog-flagged eligible deductions after TER. Migration is additive and rollback refuses when adjustment details exist. Direct calculation/snapshot behavior and Bendahara/denied role acceptance remain unverified. The UAT components and assignment versions were archived/cancelled; no payroll recalculation was run.
keputusan: one-period component adjustment is accepted directly by the ledger with Bendahara-only permission and audit; it changes payroll only during explicit recalculation. Prior snapshot/slip revisions remain immutable. No finalization or production payment is enabled. GitHub #11–#13 remain OPEN; #11's main acceptance criteria remain unchecked, and #12–#13 were not modified.
next: finish #11 in dependency order with a role-valid Bendahara session and unauthorized-role denial, protected-default rejection, future-dated optional global disable/re-enable, a safe isolated period/snapshot check for full-period rules, and remaining loading/error/denied/detail checks. Then run #12 and #13 in their own browser scopes. Do not calculate or recalculate payroll in the shared local app DB.
agy: not used — temporary direct-execution policy.

## Direct UAT continuation — 2026-10-14

```text
task: PAYROLL-COMP-28B / issue #11 UAT
status: PARTIAL
scope: local development app; browser scope kjppt-payroll-component-28b; synthetic employee UAT-EMP-EMPLOYEE; guarded disposable migration schema kjppt_payroll_component_global_status_28b_test_20261014_uat
files_changed: [development/Rencana/HANDOFF-20261014-PAYROLL-COMP-28B-28D-PARTIAL.md]
diff_stat: handoff update only; prior source diff remains unchanged
tests: PASS migration DB test (4 tests, 16 assertions); blank-form UI validation produced no POST; no payroll calculation/recalculation
graphify: task query run; source unchanged during UAT, graph update not required
browser: Admin state reused without login. Component create/edit/archive and assignment create/edit/archive used UI; POST 200 application/json for successful writes; refresh confirmed active components absent and archived assignment history persisted. Local read-only queries confirmed actor/timestamp and before/after fields. Desktop 22/22 unique visible employees; mobile 390px had no document overflow; keyboard focus visible. No screenshot retained to avoid payroll values.
risiko: a second marked component was created with today's effective date during native date-picker interaction, not a future date; it had no assignment until the later synthetic future-effective assignment check, then was archived. Both assignment versions are cancelled; both test components are inactive. No payroll snapshot was recalculated.
keputusan: do not close #11; only evidenced UAT sub-checklist items may be checked. Bendahara, unauthorized role, optional global status/calculation readiness, protected-default API rejection, mid-period snapshot behavior, and full state coverage remain pending.
next: complete remaining #11 role/default/snapshot and state checks; then #12, then #13.
agy: not used — temporary direct-execution policy
```
