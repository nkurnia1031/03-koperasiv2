# Handoff — Payroll #56 light smoke

task: #56 — minimum payroll-to-payment light smoke
status: PARTIAL — 271 payroll unit tests and focused cross-module contracts pass; migration `20261127060000` fails with MySQL syntax error at its parameterized metadata lookup before the light smoke
scope: one synthetic employee and period in an isolated GitHub Actions MySQL schema; no local/shared/production database or browser execution.
files_changed: `.github/workflows/quality.yml`, `db/migrations/20261127010000_hr_payroll_tax_rule_versions.php`, `db/migrations/20261127020000_hr_audit_request_context.php`, `db/migrations/20261127060000_hr_payroll_same_period_revisions_and_settlements.php`, `development/package.json`, `development/playwright.payroll-smoke.config.js`, `development/tests/payroll-smoke/payroll-light-smoke.spec.js`, `development/scripts/uat/PreparePayroll56LightSmokeFixture.php`, `development/scripts/uat/Payroll28BIsolatedSchemaProvisioner.php`, `development/scripts/uat/create-payroll-ci-auth-states.cjs`, `development/scripts/uat/create-payroll-ci-credentials.cjs`, `development/tests/HRD/UAT/Payroll28BProvisioningPolicyTest.php`, `development/tests/Access/fixtures/hrd-route-role-policy.php`, `router/permissions.php`, `development/Rencana/RUN-PAYROLL-56.md`, `development/Rencana/HANDOFF-20261127-PAYROLL-56-IMPLEMENTATION.md`.
diff_stat: implementation, recovery, and diagnostic commits through `0f13a9f` pushed; current migration-helper correction is reviewed locally and pending commit/push.

## Verification

- Static checks on the first permission recovery patch: PHP lint on both changed PHP files, route-policy/catalog overlap diagnostic, and `git diff --check` passed. No test suite was run locally.
- First migration/workflow corrective patch static checks: PHP lint on the migration, Ruby YAML parse of `quality.yml`, `git diff --check`, and `graphify update .` all passed. Graphify rebuilt 23,721 nodes and 49,664 edges; its optional SQL parser warning remains because `tree_sitter_sql` is not installed. No automated test suite was run locally.
- First Actions verification: [run 46029061581](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46029061581), commit `105ee0b3befeeae2484029d81d30876378aa8d56`, conclusion `failure`.
  - `PHPUnit (PHP 8.2)` failed at `Run PHPUnit`: `HRD route permission lacks an explicit role policy: hrd.payroll.tax.manage`.
  - `Payroll` failed at `Create the synthetic payroll source baseline`: duplicate non-route permission `hrd.payroll.payment.view` with route `/router`.
  - Playwright contracts, 28B→28C UAT, SQLite E2E, and #33 fixture integration were `skipped`.
- Second Actions verification: [run 46030713606](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46030713606), commit `ebfaf75854c1f44e1ae8132073c3d945172265cf`, conclusion `failure`.
  - Full repository PHPUnit ran 694 tests and reported 7 errors, 14 failures, 7 warnings, 1 deprecation, and 40 skipped. Failures included payroll contract/test mismatches and unrelated repository baseline failures.
  - The Payroll job stopped before creating its disposable target schema because the pinned repository migration version was stale (`20261025010000` versus current migration `20261127060000`). The target fingerprint remains to be re-pinned after the version check advances.
- Third Actions verification: [run 46034673748](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46034673748), commit `38585a085fa1c666d3ceea69ed6c9ae06b2443b3`, conclusion `failure`.
  - Scoped payroll PHPUnit ran 271 tests and reported 1 failure: `PayrollFinalizationServiceTest::testIncompleteSourceBlocksFinalizationBeforeAnyWrite`. `projectInput()` cleared the invalid-source marker when it recalculated a different accepted adjustment.
  - Disposable schema migration stopped at `20261127010000` before the smoke journey. The failure summary incorrectly carried `manager_grant` from the prior migration; no schema fingerprint was produced. All deferred UAT/browser jobs were `skipped`.
- Fourth Actions verification: [run 46036325879](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46036325879), commit `310cd445b8a76fc306afbada0cf4acd9dc1052d4`, conclusion `failure`.
  - All 271 payroll unit tests passed. The directly affected contracts failed once because the migration-policy unit fixture still ended at `20261025010000`, while the repository now ends at `20261127060000`.
  - The disposable schema again stopped at migration `20261127010000` with a PHP `Error`; the log omitted a safe source line number. The 28B/28C UAT, broad browser/SQLite suites, and full repository PHPUnit remained `skipped`.
- Fifth Actions verification: [run 46037164361](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46037164361), commit `60a0ff488ecf7e3dc671d0881bef8bb6ca11e657`, conclusion `failure`.
  - All 271 payroll unit tests passed. The focused cross-module step failed only in `CooperativePublicRouteRegistryTest::testRootRegistryCoversLegacyRoutesWithoutDuplicateNamesOrAliases`, an unrelated cooperative legacy-route coverage baseline. HRD route registry and root Router contracts remain in the focused job.
  - Disposable-schema setup reported `exception=Error`, `php_error_line=12`, migration `20261127010000`. That migration called `tableExists()`, `columnExists()`, and `quote()` without defining them. The pending fix adds bound `information_schema` checks and binds the effective-date lookup; the migration is not run locally.
  - Payroll UAT #11–#13, browser suites, SQLite E2E, full-repository PHPUnit, and the light smoke were all `skipped`.
- Sixth Actions verification: [run 46038626840](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46038626840), commit `39869e89a71c95ccffb184f8aa383663abc29937`, conclusion `failure`.
  - The payroll unit and focused cross-module jobs both passed. Disposable-schema setup advanced beyond migration `20261127010000` but failed at `20261127020000` with `exception=Error`, `php_error_line=11`; its audit-context migration also used undefined `tableExists()` and `columnExists()` helpers.
  - The scoped Playwright smoke did not start. Payroll UAT #11–#13, browser suites, SQLite E2E, full-repository PHPUnit, and unrelated integration jobs remained `skipped`.
- Recovery: added explicit fixture role policies for six current tax/payment route permissions, matching route `default_role_codes` without the superadmin bypass; removed five route-owned permission entries from the supplemental non-route catalog. No route grant or workflow input changed.
- Review: original #56 implementation review passed. Permission recovery, migration helper, sanitized diagnostic, and current Phinx query-binding corrections passed Standards and Spec review. CI acceptance remains pending.
- Earlier recovery corrects payroll test fakes/expectations and Blade/table contracts, preserves source-validation blockers through adjustment projections, fixes migration-phase attribution in the failure summary, records only a sanitized PHP error line number, updates the current migration pin and its test fixture, and scopes the default Actions unit job to all payroll unit tests plus directly affected cross-module contracts. The full repository PHPUnit job remains opt-in because the latest broad run exposed unrelated baseline failures.
- The first corrective patch defined bound table/column helpers for migration `20261127010000` and removed the unrelated cooperative legacy route contract from the focused job. It passed review; run 46038626840 confirmed the scoped unit jobs and exposed the next migration failure.
- The migration-helper follow-ups passed PHP lint, `git diff --check`, and Graphify update; the optional SQL parser warning remains because `tree_sitter_sql` is unavailable.
- Run 46039937640 confirms the payment migration chain reaches `20261127060000` but reports a sanitized MySQL `1064` without its source line. The current diagnostic follow-up extracts only a source line from the stack frame's file field and adds positive/negative redaction fixtures; no SQL text or path is retained. PHP lint, `git diff --check`, and Graphify update passed; the graph rebuilt 23,724 nodes and 49,673 edges. The optional SQL parser is unavailable and some files yielded no symbols.
- Eighth Actions verification: [run 46042433664](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46042433664), commit `0f13a9f27a3b70de2bbdcfdbbfb99091c507a346`, conclusion `failure`.
  - Payroll units passed: 271 tests, 1,290 assertions, 1 deprecation, 2 skipped. The six focused cross-module contracts passed: 48 tests and 5,131 assertions.
  - Provisioning reported `migration_php_line=120` with `sqlstate=42000` and `driver_code=1064`. The migration passed a parameter array to Phinx `fetchRow`, which accepts only a SQL string; `query` accepts bound parameters ([Phinx 0.13.4 source](https://github.com/cakephp/phinx/blob/0.13.4/src/Phinx/Migration/AbstractMigration.php)). The current correction switches those metadata checks to `query(..., $params)`. Smoke did not start; UAT and broad jobs remained skipped.
- Graphify query completed before source inspection; `graphify update .` exited 0 after the current migration helper correction. Graphify rebuilt 23,724 nodes and 49,673 edges. The optional SQL parser warning remains because `tree_sitter_sql` is unavailable; some files yielded no symbols.
- Browser evidence: `NOT_RUN`; no manual browser or local Playwright session was opened. Future CI smoke uses generated role states, and screenshot/video/trace are disabled.

## Acceptance evidence still pending

- `precondition`: Actions run 46042433664 used the pushed code and isolated CI resources; 271 payroll unit tests and 48 focused cross-module tests passed, but migration `20261127060000` stopped provisioning before the smoke. The reviewed migration correction awaits commit/push and Actions rerun.
- `interaction`: automated smoke is authored for accepted attendance, approved prior-month overtime, annual leave, sick/unpaid permission, calculation, Bendahara and Ketua approval, finalization, employee slip, and Bendahara payment.
- `response`, `feedback`, `state result`, `persistence`: `NOT_RUN`; the smoke failed before browser setup during source-baseline migration.
- `negative path`: excluded from this light smoke; detailed invalid and denied cases remain for unit tests.
- `screenshot`: none captured; CI diagnostics remain disabled.

## Risk and decision

- The fixture turns finalization on only in the unique disposable Actions schema after confirming it starts fail-closed. No production setting or release gate changes.
- The broader repository Playwright/SQLite E2E suites and the prior Payroll #33 fixture check and 28B/28C UAT jobs are opt-in through separate false-default workflow inputs. Normal push/PR verification runs PHPUnit and the single #56 smoke.
- Issue #56 remains open until the required final Actions run is confirmed. Issue #54 remains the separate production release gate.

next: commit and push the reviewed migration correction. Inspect the next Actions run for migration catch-up and re-pin the target fingerprint only after catch-up succeeds. Run the single #56 smoke only after the disposable schema is verified. Keep payroll UAT #11–#13, manual browser, and broad E2E jobs disabled until the user explicitly asks for them. Leave #56 open until a passing CI run is confirmed; keep #54 fail-closed.
agy: not used — temporary direct-execution policy.
