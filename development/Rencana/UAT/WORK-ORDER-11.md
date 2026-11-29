# Work Order UAT #11 — Payroll component management (28B)

```text
task: PAYROLL-COMP-28B / GitHub issue #11 / preparation issue #16
status: PREPARED — deterministic suite authored; UAT NOT_RUN
scope: role access, employee summary/details, protected defaults, invalid input, Bendahara assignment CRUD, effective-dated optional status, saved snapshot, and explicit draft calculation
suite: development/tests/uat/payroll-components-28b.spec.js
runner: development/playwright.uat.config.js
scope name: kjppt-payroll-component-28b
baseline at authoring: fcc9718
authorization: user message “lanjutkan” on 2026-10-17 reopened the Playwright UAT work; it did not authorize a manual test
```

## Resume contract

Issue #11 is the first pending payroll checklist. Reuse the valid October 14 evidence below and
start with the first `NOT_RUN` step. Do not rerun earlier Admin CRUD or migration checks unless
one of their inputs or source files changed. Keep execution serial and scoped to this checklist.

### GitHub Actions fixture update — 2026-11-26

The disposable Actions fixture creates fresh synthetic Admin, Bendahara, and employee identities
with random one-run passwords. The trusted fixture grant assigns the Bendahara role and payroll
component permissions. Ticket #33 currently provisions these identities; generating browser
session states and running this UAT remain #11 work. This supersedes the older requirement to reuse
the pre-existing local `UAT-BENDAHARA` credential for the CI path. The local path below remains
historical guidance and is not the payroll CI acceptance runner. Passwords and session state stay
in the ephemeral runner and are never stored in this work order.

The suite was prepared without opening the application, calculating payroll, or writing to a
database. A Playwright `--list` check found twenty-one listed entries: seven scenarios across the
desktop, tablet, and mobile projects. Loading/empty/error states, protected-default, invalid-form,
Bendahara CRUD, and payroll mutation scenarios run only in `desktop-chrome`; their other project
entries are skipped. The state test stubs only the overview response to verify deterministic UI
feedback. This is test discovery evidence, not UAT acceptance.

The `payroll-uat` job in `.github/workflows/quality.yml` provisions the fixture first, then starts
the guarded PHP app, creates separate Admin/Bendahara/employee-denied states, and invokes
`npm run uat:playwright -- --grep=@28b`. It uses the dedicated UAT config and bundled Chromium.
Screenshot, video, trace, and artifact uploads are disabled; the job removes the exact generated
session files and UAT reports even when a step fails. This setup has not been run yet; the final
Actions result is pending.

### Actions dependency gate — 2026-11-29

Issues #33 and #10 are CLOSED, so #11 is the active UAT stage. The `payroll-uat` dispatch now has
a `payroll_uat_stage` choice and runs only the selected suite. Dispatch with
`run_payroll_uat=true` and `payroll_uat_stage=28b`; the workflow skips all 28C preparation, auth,
Playwright, and verification steps. Stop after the #11 run for review. Do not select `28c` until
#11 is accepted and #12 is the active ticket. This preserves the serial #11 → #12 → #13 gate.

## Evidence still valid from the October 14 handoff

- Admin created, edited, and archived a marked dynamic component and recurring assignment; audit
  actor/time and before/after payload presence were verified.
- The marked assignment history persisted after refresh; blank forms showed validation without a
  POST; a duplicate-submit conflict returned 409 and was not retried.
- Desktop displayed 22 unique employee rows; the 390px viewport had no document overflow and
  keyboard focus was visible. No screenshot was retained because the page can expose payroll data.
- The guarded `hr_payroll_component_global_status` migration test passed: 4 tests, 16 assertions.
- The focused PHPUnit run and PHP lint recorded in the previous handoff passed. This new suite has
  not been executed against a browser or database.

These checks do not prove a role-valid Bendahara workflow, denied employee access, optional global
status behavior, or saved snapshot behavior. Those remain pending below.

## Required preconditions

1. Use a local Laragon app whose database connection is verified to point at a **disposable test
   schema containing synthetic data only**. A localhost URL or setting the confirmation variable
   is not proof that the database itself is disposable. Do not use the shared development database
   or any production/financial data.
2. The schema has only the test payroll cohort: one synthetic employee, one draft period with an
   existing saved snapshot containing `position_allowance`, and the optional `position_allowance`
   system default initially enabled. Its period must end before today in `Asia/Jakarta`, with the
   day after period end also before today; source data must otherwise permit a complete draft
   calculation.
3. Use separate local Playwright states under `development/tests/browser/.auth/`: Admin, a
   genuine Bendahara account, and an employee account without payroll-management permission.
   Reuse the existing synthetic `UAT-BENDAHARA` account and its credentials; the user explicitly
   selected this account, so do not create a duplicate. Credentials are stored outside the
   repository and must never be copied into this work order, source, logs, or issue comments. The
   account/role must be present and verified in the isolated test schema before creating its auth
   state; a state from the shared development app is not reusable for the isolated app.
   The existing Admin state may be reused only if it is verified to authenticate to this isolated
   test instance; do not inspect its contents. Otherwise create a separate Admin state for that
   instance. `Login as` may create the employee-denied state from a marked synthetic employee
   after the isolated fixture is verified; it cannot create or stand in for Bendahara and does
   not prove Admin/Bendahara role workflows. Session files stay local and are never committed.
4. Provide one active, non-system, employee-amount component that is not assigned to the synthetic
   employee. It must be safe to assign at a future date without overlapping a payroll-locked
   period. The desktop scenario creates, revises, and archives this assignment; reruns require a
   fresh disposable schema.
5. Confirm the period, employee, and component IDs refer only to the test cohort. Supply two
   different synthetic assignment amounts through environment variables. IDs and amounts belong
   only in local environment variables; do not place passwords, session contents, employee names,
   IDs, or compensation values in this file, shared logs, or issue comments. Redact any local test
   report before sharing it.
6. Before execution, verify from the trusted role assignment in the isolated fixture that the
   reused UAT-BENDAHARA account is a genuine Bendahara. Verify the Admin state separately. For the
   denied employee state, prefer a genuine employee account; if one is unavailable, `Login as`
   may be used from the Admin state against the marked synthetic employee in the isolated schema.
   Never copy or rename the Admin state to represent another role. Record only `verified: yes`
   and the verifier's role, never a name, account ID, or session content.
7. Keep Playwright screenshot, video, and trace capture disabled. The runner writes normal
   reports/results under ignored `development/` test output paths. Keep raw reports local; do not
   attach output that could contain a fixture identifier or compensation value.

The suite fails closed unless these values are set and all three role states exist:

```powershell
$env:PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA = 'KJPPT_28B_DISPOSABLE_ONLY'
$env:PAYROLL_UAT_PERIOD_ID = '<disposable draft period id>'
$env:PAYROLL_UAT_EMPLOYEE_ID = '<synthetic employee id>'
$env:PAYROLL_UAT_COMPONENT_ID = '<active non-system employee-amount component id>'
$env:PAYROLL_UAT_EMPLOYEE_QUERY = 'UAT-EMP-EMPLOYEE'
$env:PAYROLL_UAT_SYNTHETIC_AMOUNT = '<synthetic amount for create>'
$env:PAYROLL_UAT_SYNTHETIC_EDIT_AMOUNT = '<different synthetic amount for revision>'
$env:PAYROLL_UAT_BENDAHARA_AUTH_FILE = 'tests/browser/.auth/payroll-28b-bendahara.json'
$env:PAYROLL_UAT_DENIED_AUTH_FILE = 'tests/browser/.auth/payroll-28b-employee-denied.json'
```

The Admin state defaults to `tests/browser/.auth/admin.json`. Any configured state path must
resolve under `tests/browser/.auth/`.

## Steps and pass conditions

| ID | Status | Step | Pass condition |
| --- | --- | --- | --- |
| 11-01 | NOT_RUN | As the verified Bendahara role, search for the marked employee, open the details, and inspect an editable component row. | Overview HTML/JSON requests return 200; formula description matches catalog metadata; displayed amount contains a number; effective date and active/archive status are visible; edit action is present. Keyboard search works and focus-visible is true. |
| 11-02 | NOT_RUN | On desktop as Bendahara, inspect all four protected defaults and send negative API requests that attempt to change each formula and type; also try to archive or disable `base_salary`. | Protected edit/archive controls are absent; the other three defaults show date/global controls; each distinct formula/type mutation and both `base_salary` operations return a 4xx JSON rejection. Catalog type, formula, active/deleted state, and protected marker are unchanged afterward. |
| 11-03 | NOT_RUN | Submit the empty assignment form as Bendahara, then create, revise, archive, and refresh a marked assignment. | Invalid form is highlighted and sends no POST. Valid writes return 200 JSON and success feedback; the new revision is distinct; archived rows persist after refresh without edit/archive controls. The focused PHPUnit service test verifies audit actor, timestamp, before/after payload, and effective dates for replacement/save events. |
| 11-04 | NOT_RUN | Open the management route using the denied employee state. | Route GET is 403 HTML and displays “Permintaan belum dapat diproses”; no mutation is attempted. |
| 11-05 | NOT_RUN | Disable `position_allowance` effective at the middle date of the completed test period. | POST is 200 JSON with `is_enabled=false`; success feedback appears; refresh shows `Nonaktif global`; the existing snapshot fingerprint is unchanged before calculation. |
| 11-06 | NOT_RUN | As Admin, calculate the same draft while the global default remains disabled, then re-enable it for the day after the period end. | Calculation POST is 200 JSON and `data.status=complete`; the new snapshot excludes `position_allowance` entirely for the whole intersecting period. Re-enable POST is 200 JSON; refresh shows active, while the completed period snapshot fingerprint remains unchanged. Do not finalize. |
| 11-07 | NOT_RUN | Check keyboard focus and layouts at 1440×900, 1024×768, 390×844, and 360×800. | Search can be activated by keyboard, `:focus-visible` is present, and document width does not exceed each viewport. |
| 11-08 | NOT_RUN | On desktop, verify the overview's loading state, an empty successful response, and a server error response. | Loading text and disabled search button appear while the first request is held; a 200 JSON empty response shows the empty-state message and re-enables search; a 503 JSON response shows the error text and danger feedback. The overview API responses are stubbed for this UI-state check only. |

The suite sends negative default mutations only to the verified disposable schema. The service
audit contract for effective assignment replacement/save/archive is covered by
`testEditingAnAssignmentCreatesAnAuditedEffectiveVersion()` in
`development/tests/HRD/Payroll/Components/Assignment/SalaryAssignmentServiceTest.php` and
`testArchivingAssignmentAuditsActorAndEffectiveDate()` in the same file. The existing
service-level protected-default guards are covered by
`testSystemDefaultComponentCannotBeEditedOrArchived()` and
`testBaseSalaryCannotBeDisabledGlobally()` in
`development/tests/HRD/Payroll/Components/SalaryComponentServiceTest.php`. No deliberately
successful protected-default mutation is allowed.

## Latest Playwright attempt — 2026-10-17

Status: `BLOCKED` at the suite's fail-closed fixture precondition. The exact command was run;
Playwright started three viewport projects, but the first test in each stopped before creating a
browser context. Eighteen dependent cases did not run. Missing prerequisites were the isolated
schema confirmation, period/employee/component fixture values, distinct synthetic amounts, and
the Bendahara and denied-role session states. A read-only check found no fresh schema matching the
dedicated 28B UAT naming pattern. The existing Admin state was preserved and not inspected.

No application page was opened, no database request or mutation was made, and no payroll data was
read or changed. Do not interpret this setup block as a product failure or a passing UAT. The
denied employee state may be created with `Login as` only after the marked employee is present in
the verified isolated schema; the Bendahara state must come from a genuine Bendahara account.
Manual fallback remains `NOT_NEEDED` / `NOT_RUN`.

## Isolated fixture bootstrap probe — 2026-10-18

Status: `BLOCKED` before Playwright. A metadata-only check found two existing schemas with the
related migration-test prefix; each contains only the five-table protected-default migration
fixture and neither has the payroll UAT data model or a 28B fixture marker. They were not used.

An empty task-prefixed schema was created, but the normal migration chain stopped at
`HrIdentityRbac` because the legacy `anggota` table is not created by the initial migration. A
separate schema-only clone of the current local schema contained 108 table definitions and copied
zero rows. Running the historical migration chain against that current schema stopped at
`HrMasterData` with a duplicate-key error because the migration tries to add an index already
present in the cloned schema. The clone is therefore not a ready fixture. No application rows,
payroll data, or credentials were copied; no browser or auth state was opened or created.

The isolated setup still needs a supported bootstrap for a synthetic-only 28B schema, including
the selected `UAT-BENDAHARA` identity/role, one payroll employee and draft snapshot, and role-valid
local states. Keep #11 open and all unverified acceptance steps pending until that setup is ready.
Manual fallback remains `NOT_NEEDED` / `NOT_RUN`.

## Exact command

Run from the repository root after confirming Laragon is already serving the disposable schema:

```powershell
npm.cmd run --prefix development uat:playwright -- --grep=@28b
```

This command was verified only in list mode during preparation:

```powershell
npm.cmd run --prefix development uat:playwright -- --list --grep=@28b
```

Do not interpret a precondition/setup failure as a product failure or a pass. Record it as
`BLOCKED`. If a Playwright assertion exposes an unexplained result or a visual/user-journey gap,
stop and record that result first. Create one GitHub issue for the specific manual scenario, then
wait for explicit user permission for that exact issue. Until then manual status is
`AWAITING_USER_APPROVAL` / `NOT_RUN` and do not use `agent-browser`.

## Cleanup and stop conditions

- The desktop write cases create, revise, and archive marked synthetic assignment history. The
  payroll case disables an optional global default, recalculates the draft while it is disabled,
  then re-enables it for a date after the payroll period. These operations are allowed only in the
  isolated schema described above.
- The suite does not finalize payroll or delete records. After it runs, the period may no longer be
  an untouched draft; recreate/reset only the dedicated disposable schema through its guarded local
  setup before a rerun. Never clean or reset the shared app database.
- Stop if the period contains another employee, the snapshot is missing, a status does not match
  the expected baseline, a role is wrong, a response is unexpected, or a data-integrity issue appears.
- No manual test issue exists yet. Create one only when Playwright output shows a specific need.

## Handoff fields for the execution session

- Date and executor:
- Commit/revision under test:
- Disposable schema verified by:
- Role session states available (paths only):
- Bendahara role verified from trusted role assignment: yes/no; verifier's role only:
- Fixture identifiers validated locally (do not record identifier values): yes/no:
- Exact command and exit code:
- Steps 11-01 through 11-08 and evidence:
- Focused service audit assertions: pass/fail + test name, without IDs or compensation values:
- Existing evidence retained / retest reason:
- Manual fallback issue and permission reference, or `NOT_NEEDED`:
- Cleanup completed and verification:
- First next action:
