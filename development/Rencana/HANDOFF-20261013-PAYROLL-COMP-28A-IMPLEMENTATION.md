# Handoff PAYROLL-COMP-28A — 2026-10-13

```text
task: PAYROLL-COMP-28A / GitHub issue #10
status: DONE — implementation, migration, tests, Admin/Bendahara scoped UAT, and two-axis code review complete; issue #10 closed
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
diff_stat: implementation commits `e15c76b`, `54e0327`, and `81d0c9b`; pre-existing workbook and graphify-out changes are excluded
tests: PASS — focused archive history 3 tests/12 assertions; migration DB 3 tests/30 assertions; HRD runtime 9 tests/26 assertions; full PHPUnit 402 tests/6586 assertions/9 skipped (migration test used an isolated schema). PHP lint, Node syntax check, and git diff --check pass.
graphify: task query `28A payroll component archive cleanup preflight approval count cancelled proposals migration fixture` returned the migration/test and handoff scope. `graphify update .` passed (exit 0), rebuilding 10490 nodes/18555 edges/793 communities. Existing unrelated ESS syntax warning remains at `EmployeeDocumentService.php:313` and is documented in the 27E handoff.
browser:
  precondition: local development HRIS, persisted Admin session via Use-AdminSession.ps1, existing synthetic UAT Bendahara account with role `bendahara`, route HRD-Payroll-Components.
  interaction: Admin entered the approved Login-as presentation path for UAT Bendahara; opened the read-only archive-history view; loaded the next page by button click and keyboard Enter; refreshed and reloaded history; then stopped impersonation and restored the Admin session.
  response: history page GET 200 text/html; next-page component API GET `?history_offset=25` returned 200 and parsed as application/json; anonymous request to the same API route returned 401 with a JSON error envelope.
  feedback: page heading identified the read-only history view. The load-more button displayed loading feedback, appended the remaining entries, updated the count to 32/32, and hid after all rows loaded. Payroll amounts are not shown.
  state result: Bendahara had no employee overview/editor pane; 25 entries loaded initially and the next 7 brought the table to 32; no amount appeared in the history table.
  persistence: after refresh, the initial page showed 25 of 32 and the load-more button; keyboard Enter loaded the remaining entries again. At 390px, document width and history wrapper scroll width matched their viewport/container widths.
  negative path: anonymous request to `HRD-Payroll-Components-Api?history_offset=25` returned 401.
  role scope: Admin `Login as` synthetic Bendahara verified the read-only history presentation and view permission for issue #10, using the user-approved UAT path. It does not claim to verify the Bendahara approval workflow. The Admin session was restored afterward.
  screenshots: `development/tests/browser/artifacts/28a-archive-history-bendahara-1440-redacted.png`; `development/tests/browser/artifacts/28a-archive-history-bendahara-390-redacted.png`.
risks: migration is intentionally non-reversible and applies to each target database. It was applied only to local development after isolated tests. Development preflight found 8 non-default definitions, 19 levels, 5 active non-default assignments, and no pending proposals/approvals. It archived those records without storing compensation amounts in cleanup audit events. Payroll, detail, input-snapshot, finalization, and slip row counts were unchanged; finalization remains disabled. Production migration was not performed. Review identified no hard breaches or implementation defects; non-blocking maintainability notes concern localized label formatting in the repository and similar audit SQL shapes in the migration.
decision: all non-default definitions/levels and active assignments are soft-archived; protected defaults and historical payroll data are preserved. Archived history is read-only, amount-redacted, and paginated with a 25-row page size.
next: start 28B from actionable GitHub issue #11 (`ready-for-agent`). Issue #12 remains blocked by #11; issue #13 remains blocked by #12. Parent #4 stays open as the Spec 28/progress ledger.
agy: not used — temporary direct-execution policy.
```
