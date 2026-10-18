# Handoff — Payroll UAT #11 isolated setup probe — 2026-10-18

```text
task: PAYROLL-COMP-28B / GitHub issue #11
status: PARTIAL — BLOCKED before Playwright at isolated fixture bootstrap
scope: verify or prepare a safe local synthetic-only schema for checklist #11
database:
  - Two pre-existing schemas with the related 28B migration-test prefix each contained only five protected-default migration tables; neither was used as an application UAT database.
  - Created `kjppt_payroll_component_global_status_28b_test_20261018_uat`; an empty-schema Phinx migration stopped at `HrIdentityRbac` because the legacy `anggota` table is not created by the initial migration.
  - Created `kjppt_payroll_component_global_status_28b_test_20261018` by structure-only cloning the local non-production schema. It contains 108 table definitions and zero copied rows; it has no fixture accounts or payroll data.
  - Created `kjppt_payroll_component_global_status_28b_test_20261018_full` by the same structure-only method. Phinx applied earlier migrations but stopped at `HrMasterData` because a duplicate index already exists in the cloned current schema. It is not ready for the app.
credentials: existing synthetic `UAT-BENDAHARA` credentials remain outside the repository; password was not read or printed, account was not copied/created in any schema, and no auth state was generated.
tests: Playwright NOT_RUN; no application page opened. Phinx setup attempts failed as described; no product acceptance assertion ran.
graphify: task-specific queries for #11 fixture setup, schema provisioning, runner configuration, and the migration errors completed; source unchanged, no update needed.
browser: NOT_OPENED; no request, payroll calculation, or payroll mutation occurred.
tracker: #11 remains OPEN; acceptance criteria remain unchecked. UAT execution blocker will be recorded on #11.
manual: NOT_NEEDED / NOT_RUN; Playwright has not produced a behavior or journey question.
risks: do not use the shared development database or either migration-only schema for UAT. Do not run Phinx against a current schema clone; the historical chain is not a fresh-schema bootstrap.
next: obtain a supported full synthetic 28B fixture bootstrap (or a ready isolated synthetic-only schema), verify the existing Bendahara identity and role there, create local role states, then run #11 serially. Keep #12–#13 blocked by dependency order.
agy: not used — temporary direct-execution policy.
```

The schema-only copy contained no table rows. It was used to determine whether the repository's
historical migrations could initialize an isolated app schema; they cannot do so from either a
blank database or a copy of the current table structure. No user, payroll, or credential data was
read from the source schema. The local schemas created during this probe are isolated, task-prefixed
setup artifacts and were not connected to a browser.

The user selected reuse of the existing synthetic Bendahara account. Its credentials stay outside
the repository, and no duplicate account or session was created. Before that identity can be used
for #11, the isolated fixture must contain the matching synthetic account and verified Bendahara
role. See [`UAT/WORK-ORDER-11.md`](UAT/WORK-ORDER-11.md) for the exact acceptance checklist.

## GitHub provisioner ticket — 2026-10-18

- Created issue #33: https://github.com/nkurnia1031/03-koperasiv2/issues/33
- #33 is a sub-issue of #14 and is a native blocker for #11. #10 is already closed; #12 and #13 remain serially gated behind #11 and #12.
- The ticket is scoped to a new disposable schema with synthetic fixture rows only. It requires dry-run default, fail-closed local-target checks, no source-row/auth-row copying, no automatic database deletion, and role-valid Admin/Bendahara/employee fixtures. The external Bendahara credential remains outside the repository.
- No provisioner implementation, Playwright UAT, browser interaction, payroll calculation, or manual test was run while creating this issue. Issue #11 acceptance remains pending.
- Next: implement and verify #33. After the schema and role assignments are validated, resume the first pending step in #11's Playwright work order. Manual fallback still needs a separate scenario issue and explicit user permission.
- agy: not used — temporary direct-execution policy.

## Issue #33 implementation checkpoint — 2026-10-18

```text
task: GitHub issue #33 — isolated synthetic schema provisioner for payroll #11
status: PARTIAL — provisioner implemented; disposable-schema write/integration not run
scope: local-only schema bootstrap and synthetic fixture; no browser or payroll calculation
files_changed:
  - development/scripts/uat/Payroll28BProvisioningPolicy.php
  - development/scripts/uat/Payroll28BIsolatedSchemaProvisioner.php
  - development/scripts/uat/ProvisionPayroll28BSchema.php
  - development/scripts/uat/LoadPayroll28BLocalFixture.ps1
  - development/tests/HRD/UAT/Payroll28BProvisioningPolicyTest.php
  - development/Rencana/UAT/PROVISION-PAYROLL-28B.md
  - development/Rencana/HANDOFF-20261018-PAYROLL-UAT-11-SETUP.md
tests: focused policy PHPUnit 8 tests / 42 assertions PASS; PHP syntax PASS; latest dry-run PASS
database: read-only dry-run against configured local Laragon MySQL verified endpoint, Phinx history, full SHOW CREATE TABLE fingerprint, and five pending migrations; local MySQL was started for this check and shut down cleanly afterward; no schema or row was written; source application rows were not read
fixture: synthetic approved attendance/review and approved previous-month overtime/calculation are seeded and verified for positive payroll quantity sources; the draft period is fixed at 2026-08 to keep setup independent of today's date
credentials: required local Bendahara password is unavailable; no source account rows or old session logs were inspected; no target schema was created
graphify: task-specific queries for issue #33, source-schema/app connection, and pending migration effects; `graphify update .` completed after the final code edits
browser: NOT_OPENED; Playwright #11 NOT_RUN
manual: NOT_NEEDED / NOT_RUN
risks: guarded write, Phinx catch-up, fixture inserts, and app connection are not integration-verified; existing local Bendahara password is unavailable in process environment
next: make the existing UAT-BENDAHARA password available through local process environment/approved secret store (never in chat/repo), then run guarded provision + isolated-schema integration; only afterward resume #11 Playwright
agy: not used — temporary direct-execution policy
```

The issue #33 review finding about physical DDL drift is addressed with a pinned SHA-256 fingerprint
over schema defaults, tables, columns, indexes, foreign keys, and normalized SHOW CREATE TABLE
definitions. This includes CHECK and other table constraints; only the server-dependent
AUTO_INCREMENT counter is removed from the definition before hashing because source rows are not
copied. Focused tests confirm constraint changes remain visible and an auto-increment counter
difference does not create false drift. Dry-run confirmed the local source matches the new
fingerprint; target creation rechecks the source and cloned schema before migration, then verifies
the full migration history and schema fingerprint again. The five pending migrations were inspected
and are data-only. Write/integration remains pending because the local Bendahara password is
unavailable.
The fixture loader clears any inherited disposable-schema opt-in instead of setting it. A future #11
runner must set that opt-in only after independently confirming its active application connection.

See [`UAT/PROVISION-PAYROLL-28B.md`](UAT/PROVISION-PAYROLL-28B.md) for the safe dry-run and guarded-write workflow. Issue #33 remains open and #11 remains blocked until its isolated schema and role fixture pass integration verification.

## Issue #33 fixed-point review — 2026-10-19

- Spec review: no scope creep or implementation concern found in the two follow-up commits. The ticket remains `PARTIAL` because the required disposable-schema integration must still prove application connectivity and fixture completeness.
- Standards review: no documented-standard violation or domain conflict. The shared foreign-key metadata reader is used by both clone and fingerprint paths. A repeated `SCHEMATA` defaults query remains in `sourceMetadata()` and `physicalSchemaFingerprint()`; reviewer classifies extracting it as an optional cleanup, so no further code change was made.
- Next: make the existing `UAT-BENDAHARA` password available to the local process through the documented local-only environment or approved secret store, then run the guarded disposable-schema provisioning and integration verification. Never send or persist the password in chat, Git, issue comments, or handoff.
- Until integration passes, keep #33 open and #11 blocked. Do not run Playwright or manual testing as part of #33.
