# Handoff PAYROLL-COMP-27E — 2026-10-13

```text
task: PAYROLL-COMP-27E
status: DONE — issue #9 CLOSED
scope: payroll regression and development UAT for component setup, maker-checker, calculate/recalculate, zero confirmation, late-overtime allocation, formula trace, and employee slip privacy
database_scope: local development database only. A synthetic UAT employee was the sole active payroll profile during the complete allocation run; other active profiles were restored immediately afterward. No finalization or bank transfer was run.
files_changed:
  - development/scripts/uat/ProvisionPayroll27EAttendanceFixture.php
  - development/scripts/uat/PreparePayroll27ELateOvertime.php
  - development/Rencana/27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/HANDOFF-20261013-PAYROLL-COMP-27E-UAT.md
  - AGENTS.md (local entry-point only; intentionally not committed)
diff_stat: see the task-scoped commit; Graphify artifacts remain local and uncommitted.
tests: PASS - payroll suite 153 tests, 737 assertions, 2 skipped. Both UAT scripts pass PHP lint. `git diff --check` passes. A current standalone PayrollClaimDatabaseTest invocation skipped 2 tests because the disposable-database environment was not configured; prior clone result is recorded in the 2026-10-12 handoff (2 tests, 45 assertions).
graphify: task-specific UAT/recalculation and period-cutoff queries passed; `graphify update .` run after script/spec/handoff edits. Existing unrelated ESS syntax warning remains documented in prior handoff.
browser: scope `kjppt-payroll-component-flow`; saved Admin state loaded with the repository helper and session `kjppt-admin`.
  precondition: local dev HRIS, marked UAT employee, active draft `UAT-PAYROLL-COMP-27E-2026-10`, and Admin session; no production endpoint used.
  interaction: Admin submitted the four protected compensation assignments. Synthetic UAT Bendahara reviewed the proposal, then synthetic UAT Pimpinan approved it. A marked attendance fixture started invalid and was accepted through the HRD attendance UI. The overtime request `#2` was approved by Bendahara and Pimpinan in sequence. Bendahara selected that late source and confirmed a valid zero attendance-day quantity for revision 6 before explicitly recalculating.
  response: browser network log showed POST 200 for `HRD-Approval-Decide`, `HRD-Absensi-Management-Restore`, `HRD-Payroll-Zero-Confirm`, and `HRD-Payroll-Recalculate`. The final recalculate created revision 7.
  feedback: revision 7 displayed `Lengkap`; the selected overtime row showed it was allocated to this period and retained.
  state result: revision 7 is a complete immutable snapshot for the synthetic UAT employee. Its trace includes `base_salary`, `position_allowance`, `attendance_allowance`, and `overtime_rate`; overtime source period is September 2026. No salary amount is recorded here.
  persistence: after reload, revision 7 remained complete, the late-overtime source remained checked and disabled as allocated, zero confirmation was no longer replayable, and formula/source trace remained available.
  negative path: an unselected-source recalculate prompt was dismissed without submitting a request. The prior 27D handoff records invalid form validation, employee denial (403), and nonexistent slip (422).
  screenshot: none captured for this UAT run to avoid exposing the broader development payroll table. Prior redacted/mobile and synthetic-slip captures are listed in the 27D handoff.
  role_mode: approval actions used the explicitly authorized Admin `Login as` flow with synthetic UAT roles, not independent credential sessions.
risks: period cutoff was set to 2026-10-12 so the approved September overtime was late relative to cutoff. Attendance acceptance occurred after that cutoff, so Bendahara manually confirmed zero for that source on revision 6. Non-UAT active profiles were temporarily excluded only for revision 7, then restored; the complete snapshot is not evidence that the full development roster is complete. Period and synthetic records remain in the local dev database for review. Finalization remains disabled.
decision: the 27E UAT is accepted for its synthetic scope. Four mandatory components, locked formulas, approval separation, explicit recalc, audit, immutable revisions, unique overtime allocation, source trace, and zero confirmation behavior remain as specified. No production payroll or final tax/BPJS rule is accepted.
next: no remaining 27E acceptance action. Parent issue #4 remains open as the spec/progress ledger; any further payroll behavior starts with a new decision/spec/ticket.
agy: not used — temporary direct-execution policy.
```

## Development database changes

- `ProvisionPayroll27EAttendanceFixture.php` created one marked attendance row as invalid. It was reviewed and accepted through the HRD UI; the fixture script refuses to overwrite existing attendance.
- The late-overtime setup script temporarily changed other active development profiles to inactive and set the marked UAT period cutoff to 2026-10-12. Its guarded temporary backup stored the period/target IDs and prior employee statuses. The test cutoff is intentionally retained; after revision 7 was created, the script restored every captured employee status and removed the backup.
- `UAT-PAYROLL-COMP-27E-2026-10` remains a review UAT period with synthetic calculation history. It must not be finalized or treated as a full-roster payroll result.

## Tracker and code review

- Issue #9 was closed only after the browser paths and payroll suite passed; parent #4 remains open as the published spec and progress ledger.
- Fixed-point review used the task-start `HEAD` as requested. Standards and spec findings are recorded in the issue comment and commit review.
- Earlier migrations/database evidence and the temporary clone cleanup limitation remain documented in `HANDOFF-20261012-ASK-MATT-FLOW-AND-PAYROLL-STATUS.md`.
