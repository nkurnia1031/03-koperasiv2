# Handoff PAYROLL-COMP-27D

```text
task: PAYROLL-COMP-27D
status: DONE
scope: assignment component presentation, payroll review revisions/blockers, formula trace, employer-paid contributions outside THP, immutable slip snapshots, and scoped browser UAT
database_scope: local development target only; one marked assignment proposal remains submitted for Bendahara review. A registered synthetic slip fixture was written to a reserved 1980 period for the existing UAT employee solely to render the immutable-snapshot slip view. The application calculation and finalization services were not run; no real employee/payroll inputs, assignment, approval decision, policy, or active period were changed. Login As and Stop Impersonation were the only workflow UI POSTs.
files_changed:
  - app/HRD/Modules/Payroll/Services/PayrollPresentationService.php
  - app/HRD/Modules/Payroll/Controllers/PayrollController.php
  - app/HRD/Modules/Payroll/Repositories/PayrollRepository.php
  - assets/mine/kjppt-payroll-components.js
  - assets/mine/kjppt-hris-shell.css
  - views/Pages/HRD/Payroll/Components/Index.blade.php
  - views/Pages/HRD/Payroll/Review.blade.php
  - views/Pages/HRD/Payroll/MySlip.blade.php
  - views/Pages/HRD/Workflow/Inbox.blade.php
  - development/tests/browser/artifacts/kjppt-payroll-component-flow-assignment-empty-submit.png
  - development/tests/browser/artifacts/kjppt-payroll-component-flow-mobile-assignment-list.png
  - development/tests/browser/artifacts/kjppt-payroll-component-flow-payroll-review-desktop.png
  - development/tests/browser/artifacts/kjppt-payroll-component-flow-payroll-review-mobile.png
  - development/tests/browser/artifacts/kjppt-payroll-component-flow-bendahara-inbox-redacted.png
  - development/tests/browser/artifacts/kjppt-payroll-component-flow-bendahara-inbox-mobile-redacted.png
  - development/tests/browser/artifacts/kjppt-payroll-component-flow-payroll-review-mobile-header.png
  - development/tests/browser/artifacts/kjppt-payroll-component-flow-synthetic-slip.png (local ignored artifact)
  - development/scripts/uat/ProvisionSyntheticFinalSlipFixture.php
  - development/Rencana/HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27D.md
  - development/AkunDemo.md
diff_stat: Worktree intentionally combines 27B-27D changes; review baseline fixed at HEAD e70461b630f9ec3e9f53580f46a831fcaa484e6a. Task-only stats are not isolated. This continuation fixes catalog create validation/state refresh, shows pending component codes, and updates trace/form contract tests.
tests: PASS - `vendor/bin/phpunit development/tests/HRD/Payroll`: 152 tests, 734 assertions, 2 skipped. PHP lint passed for touched controllers/services/repositories/tests; `node --check assets/mine/kjppt-payroll-components.js` passed; final `git diff --check` passed after handoff updates.
graphify: task queries covered 27D catalog form and 27E regression/UAT requirements. `graphify update .` was run after source edits; no process remains. Existing unrelated syntax warning remains in `EmployeeDocumentService.php:313`.
browser: plan scope `kjppt-payroll-component-flow`; Admin state was loaded through `development/scripts/browser/Use-AdminSession.ps1` from `development/tests/browser/.auth/admin.json`, using a separate `kjppt-admin` browser session. Payroll review GET `/HRD-Payroll-Review?period_id=1` returned 200 `text/html`. Keyboard Tab reached the `Usul koreksi` button, period selector, and `Tampilkan` button with `:focus-visible` and a 2px solid outline; Enter on `Tampilkan` reloaded the period and returned GET 200 `text/html`. At 390x844, document/body width stayed 390 with no horizontal overflow. Desktop and mobile review screenshots are recorded above. Visual review found the page title and Admin account control crowded together in the mobile header; no UI code was changed.

  Invalid correction path: opened `Usul koreksi` and submitted with required evidence reference and reason empty. Native validation focused `evidence_reference`, exposed a browser validation message, and left the required fields invalid. The XHR/fetch log was empty; the modal was closed with `Batal` and no data changed.

  Bendahara positive path: the HRD Access page showed one active account for the system role `bendahara`, and its synthetic demo profile matched the marked UAT employee. No new account, role assignment, password, or payroll compensation was created. A new active employee would enter every payroll calculation and, without all four mandatory components, add a blocker. From Admin, the UAT profile's `Login as` action submitted POST `/HRD-Karyawan-Login-As`, redirected to `/HRD-Dashboard` (GET 200), and displayed the temporary test-mode banner. `HRD-Approval` returned 200 `text/html`; `HRD-Approval-Api` returned 200 `application/json`. The API returned the marked `payroll_component_change` proposal in `in_progress`, sequence 1, approver role `bendahara`, action `Pemeriksaan Bendahara`. After refresh, the same proposal persisted. The desktop inbox at 1440x900 displayed the three decisions; mobile at 390x844 displayed all three decisions in the request summary with no document overflow. Setujui opened the confirmation modal on desktop and mobile; mobile Tab moved from Setujui to Kembalikan with a visible 2px focus outline, and Enter opened the Kembalikan confirmation. The browser captured no POST to `/HRD-Approval-Decide`; no decision was submitted. The redacted desktop and mobile screenshots are listed above. The temporary session was ended using `Kembali ke Admin`, then the saved Admin state was reloaded through the repository helper.

  Mobile action visibility was incomplete in the first UAT pass. The workflow inbox now clones the same decision controls into each mobile request summary, keeps the existing confirmation form and server routes, and associates each button with its request. Reload retained the proposal and controls. `HRD-Payroll-Review` also returned 200 `text/html` as Bendahara; no calculation, recalculation, approval, or finalization was performed.

  Mobile payroll review header: Admin loaded `/HRD-Payroll-Review?period_id=1` with GET 200 `text/html`. At 390px and 320px, document width matched the viewport, the page title no longer overlapped the account/logout controls, and the full title remained in page content. The topbar title uses ellipsis in the narrow header; measured gap to account was 8px at both widths. Screenshot: `development/tests/browser/artifacts/kjppt-payroll-component-flow-payroll-review-mobile-header.png`.

  Earlier 27D evidence remains: documented Admin credentials authenticated successfully; the marked UAT assignment proposal was submitted through the UI and received the expected pending Bendahara/Pimpinan feedback; assignment GET returned 200; after refresh no active assignment appeared while the proposal was pending. Empty assignment submit showed `Pilih komponen.` and sent no CRUD request. Earlier assignment keyboard checks showed visible focus on search and amount controls. The proposal remains unapproved.
code_review: PASS on fixed baseline HEAD e70461b630f9ec3e9f53580f46a831fcaa484e6a. Standards: catalog metadata remains centralized, server validation is authoritative, rendered pending codes are escaped, and response PHPDoc matches the actual fields. Spec: formula/source/base/effective-date fields follow the approved catalog contract; dynamic sources remain allowlisted; proposal remains pending until maker-checker approval. No unresolved findings.
browser_catalog: scope `kjppt-payroll-component-flow`; required formula/date and conditional quantity/base fields were verified. Blank create stayed invalid, focused the first required field, showed field feedback, and sent no POST. Marked create returned POST 200; after reload the pending status and component code remained visible. At 390px, viewport/document width both remained 390. Proposal is synthetic and intentionally unapproved. Screenshot: `development/tests/browser/artifacts/kjppt-payroll-components-form-mobile-uat.png` (local ignored artifact).
risks: The fixture intentionally creates synthetic rows in final snapshot tables, so the UI labels the display “Final”; it is confined to localhost, the registry-marked UAT employee, and the reserved 1980 period. The policy still has finalization and production disabled, and the application finalization service was not invoked. Remove only this fixture with the guarded cleanup option after slip UAT. No claim is made for production payroll, final tax/BPJS, bank transfer, real finalization, or complete cross-role UAT.
decision: four protected components remain mandatory and formula-locked; assignment rates and effective dates stay per employee. Position allowance displays percentage x period Upah Tetap Awal = amount. Dynamic components show formula/source. Employer contribution remains outside THP. Gross-up stays an explicit employee-deduction marker using the approved post-TER draft offset. Bonus remains outside salary components. Recalculation remains explicit and creates an immutable revision. Finalization stays disabled.
next: 27D/#8 code review PASS; proceed to 27E/#9 regression and role-valid UAT. Do not approve or finalize payroll outside the marked UAT flow. Keep the registered synthetic slip fixture until 27E closes its slip UAT, then use only the guarded cleanup command.
agy: not used - temporary direct-execution policy.
```

### Safe calculation scope gate (2026-10-12)

`PayrollService::calculateRevision()` enumerates every active employee returned by
`PayrollRepository::employees()` for a period; the public calculate/recalculate action has no
employee filter. `ProvisionCompleteEmployeeFixture.php` was run in dry-run mode only and would
create one marked employee plus a draft period, but that alone does not isolate the calculation.
Running it against a shared application database could write payroll revisions for other active
employees, so no fixture was applied and no calculate/recalculate, zero-confirmation, or
late-overtime browser action was submitted.

Before resuming these 27E actions, provide an isolated application target with only marked UAT
employees and the required role accounts/schema. Do not point the app at the shared local database
or the existing disposable migration clone. Keep issue #9 open until the three browser paths are
verified there.

## Changes made

- Assignment summaries and forms show formula, selected quantity source, rate unit, and effective dates. Position allowance shows its percentage against period Upah Tetap Awal and explains when the actual amount becomes available. Rate displays preserve two decimal places.
- Assignment treatment options include employer contribution for eligible dynamic components, while protected components and gross-up-marked deductions keep their required treatment. Employer-paid assignments have a separate summary outside employee take-home pay.
- Payroll review presents active and latest calculation revisions, incomplete blockers, source/cutoff trace, gross-up offset, and employer contributions separately. A period without a calculation run is explicitly blocked from review. Recalculation remains an explicit, revision-checked action.
- The employee slip presenter reads only the immutable final snapshot, formats values separately from calculation precision, and separates employer contributions from employee earnings and deductions.
- Finalization remains disabled.

## Browser notes and remaining limitation

An earlier 403 came from an unidentified saved session. Loading the documented Admin state through the repository helper resolved that mismatch. In the continuation above, Admin used the existing synthetic HRIS `bendahara` profile through `Login as`; the proposal then appeared in that role's inbox and persisted after refresh. The Admin/superadmin inbox filters by role and is not evidence of Bendahara visibility. No cooperative-member credential was used for HRIS, and the proposal was not approved or deleted.

The payroll review page was checked at desktop and mobile widths. Its mobile topbar now keeps the page title, account control, and logout control separate without horizontal overflow at 390px or 320px. The Bendahara mobile inbox exposes all three decision controls in each request summary; keyboard focus and Enter reached the confirmation modal, and no decision request was sent. The invalid correction form was blocked by required-field validation and sent no XHR/fetch request. The assignment-list screenshot contains only the marked UAT overview and no salary values.

## Synthetic final-slip fixture UAT (2026-10-12)

precondition: saved Admin session loaded with `development/scripts/browser/Use-AdminSession.ps1` at the user-provided `/Login` base path; local policy kept finalization/production disabled; existing registry-marked UAT Karyawan and reserved-period synthetic fixture were present.
interaction: Admin used the `Login as` UI action on UAT Karyawan. As that employee, opened `Slip Gaji Saya` and clicked `Lihat slip` for `UAT-SLIP-FIXTURE-1980-01`.
response: `/HRD-Payroll-My-Slip?period_id=3` returned GET 200 `text/html; charset=utf-8`.
feedback: Synthetic snapshot displayed the period, status, and expected formula traces; no financial values are recorded in this handoff.
state result: the rendered slip used only the registered synthetic snapshot for the UAT employee and reserved 1980 period.
persistence: Reload preserved the same synthetic period and formula details (GET 200).
negative path: nonexistent period returned HTTP 422 `text/html` with `Slip final tidak ditemukan untuk akun Anda.` As the employee, `HRD-Payroll-Review` returned HTTP 403 `text/html` with the permission-denied message. No calculation, approval, or finalization action was submitted.
screenshot: full-page view at `development/tests/browser/artifacts/kjppt-payroll-component-flow-synthetic-slip.png` (local ignored artifact).
cleanup: fixture remains available for slip review. `development/scripts/uat/ProvisionSyntheticFinalSlipFixture.php --cleanup --confirm=UAT-SLIP-FIXTURE-LOCAL-ONLY` checks registry ownership before deleting only these synthetic rows.

The user then used `Kembali ke Admin`; the browser returned to the Admin Karyawan page. The fixture can be provisioned/reused with the dry-run-first script `development/scripts/uat/ProvisionSyntheticFinalSlipFixture.php`.

## 27E progress update (2026-10-12)

```text
task: PAYROLL-COMP-27E
status: PARTIAL
scope: full regression and scoped browser role UAT for the payroll component flow
tracker: #8 CLOSED after fixed-point review; #9 remains OPEN/ready-for-agent
tests: PASS - full PHPUnit 395 tests, 6541 assertions, 9 skipped; payroll suite 152 tests, 734 assertions, 2 skipped; PayrollClaimDatabaseTest 2 tests, 45 assertions on a disposable clone. PHP lint 77 files, Node syntax check, and git diff --check passed.
database: only migrations 20261011010000 and 20261011020000 were applied to clone kjppt_payroll_27e_20261012_01. The full pending migration chain was not run: the existing clone path is gated by the absent staged salary workbook at migration 20261010020000, and the fresh-schema path previously stopped because the baseline has no anggota table. The disposable clone and temporary Phinx files remain because execution policy rejected cleanup commands; testing_db was not changed.
browser: scope kjppt-payroll-component-flow. The marked synthetic catalog proposal uat_27d_trace_20261012_01 completed Bendahara review then Pimpinan approval. It is now active and unassigned. Approval APIs returned 200 JSON and persisted the final approved state after reload. The prior slip UAT verified employee access, refresh persistence, nonexistent-period 422, and employee denial to payroll review 403. No payroll calculation or finalization was run.
remaining_uat: browser-level recalculation/revision immutability, manual zero-quantity confirmation, and late-overtime source selection/allocation were not exercised in this continuation. Keep #9 open until the remaining acceptance paths are verified.
automated_coverage: ComponentPayrollIntegrationTest covers explicit immutable recalculation, stale revisions, zero confirmation replay prevention, selected late-overtime periods, and allocation conflicts. PayrollReviewRenderTest covers the incomplete-run zero-confirmation and late-overtime controls. PayrollClaimDatabaseTest covers the concurrent unique-allocation winner. These automated checks do not replace the outstanding browser actions.
risks: the local disposable database is a clone of testing_db and remains present; do not use it as an application target. No real employee payroll data was changed by the browser UAT. Finalization remains disabled.
next: continue #9 with the remaining marked-data browser UAT where a safe payroll draft fixture exists; otherwise record the precise prerequisite and keep #9 open. Do not finalize payroll.
agy: not used - temporary direct-execution policy.
```
