# Handoff PAYROLL-COMP-28A — 2026-10-13

```text
task: PAYROLL-COMP-28A / GitHub issue #10
status: PARTIAL — implementation, migration, tests, and scoped UAT complete; two-axis code review and issue closure pending
scope: archive all non-default salary components and active assignments; expose archived/cancelled audit history to authorized HRIS viewers
database_scope: isolated migration test database and local development database only; no production database
files_changed:
  - app/Access/route-permission-matrix.php
  - app/HRD/Modules/Payroll/Components/Controllers/SalaryComponentController.php
  - app/HRD/Modules/Payroll/Components/Repositories/SalaryComponentRepository.php
  - app/HRD/Modules/Payroll/Components/Services/SalaryComponentService.php
  - app/HRD/Modules/Payroll/module.php
  - assets/mine/kjppt-payroll-components.css
  - assets/mine/kjppt-payroll-components.js
  - db/migrations/20261013010000_hr_payroll_component_archive_cleanup.php
  - development/Rencana/28-SPEC-REVISI-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/HANDOFF-20261013-PAYROLL-COMP-28A-IMPLEMENTATION.md
  - development/tests/HRD/Payroll/Components/SalaryComponentArchiveHistoryTest.php
  - development/tests/Migration/PayrollComponentArchiveCleanupDatabaseTest.php
  - views/Pages/HRD/Payroll/Components/Index.blade.php
diff_stat: see scoped commit; pre-existing workbook and graphify-out changes are excluded
tests: PASS — focused archive history 2 tests/8 assertions; migration DB 3 tests/28 assertions; HRD runtime 9 tests/26 assertions; component contract/history 7 tests/44 assertions; full PHPUnit 401 tests/6580 assertions/9 skipped. PHP lint and git diff --check pass.
graphify: task query `issue 28A payroll component archive migration and archive history UI; current implementation and next tracker stage` returned the component service and tracker context. `graphify update .` passed (exit 0); existing unrelated ESS syntax warning remains documented in the 27E handoff.
browser:
  precondition: local development HRIS, persisted Admin session via Use-AdminSession.ps1, route HRD-Payroll-Components.
  interaction: open archive-history view, load its API, refresh, operate tabs by keyboard, inspect desktop and mobile views.
  response: page GET 200 text/html; component API GET 200 application/json; unauthenticated API GET 401 application/json.
  feedback: archive table labels status transition, actor, timestamp, source, and states that payroll amounts are not shown.
  state result: 32 history rows were rendered; archive, cancellation, actor, status, and migration-source fields were present; no compensation amount appeared in the history view.
  persistence: the archive tab and all 32 rows remained after refresh. At 390px, document width matched viewport width and history cards had no horizontal overflow. Keyboard tab activation and visible focus were verified.
  negative path: anonymous request to the history API returned 401.
  role scope: Admin browser path was exercised. Development permission mapping confirms Bendahara has component-view access and lacks assignment access; a separate Bendahara browser session was not exercised.
  screenshots: `development/tests/browser/artifacts/28a-archive-history-admin-1440-redacted.png`; `development/tests/browser/artifacts/28a-archive-history-admin-390-redacted.png`.
risks: migration is intentionally non-reversible and applies to each target database. It was applied only to local development after isolated tests. Development preflight found 8 non-default definitions, 19 levels, 5 active non-default assignments, and no pending proposals/approvals. It archived those records without storing compensation amounts in cleanup audit events. Payroll, detail, input-snapshot, finalization, and slip row counts were unchanged; finalization remains disabled. Production migration and direct Bendahara browser UAT were not performed.
decision: all non-default definitions/levels and active assignments are soft-archived; protected defaults and historical payroll data are preserved. Archived history is read-only and amount-redacted.
next: complete Standards and Spec code review against fixed point `3c74c3cbc7de59712ab7d9744efe8522b1c4ee6a`; if clean, close #10, mark #11 ready-for-agent after #10 is closed, update this handoff to DONE, and leave parent #4 open.
agy: not used — temporary direct-execution policy.
```
