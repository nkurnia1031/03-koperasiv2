# Run instructions — Payroll issue #56

**Status:** latest PR Actions run [46132451827](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46132451827), commit `d9843c9`, passed payroll unit contracts (277 tests, 1,331 assertions, 1 deprecation, 2 skipped) and six focused cross-module contracts (48 tests, 5,131 assertions). The smoke passed approvals, finalization, and employee-slip assertions, then got `access_denied` on the Payments page as Bendahara. Source review found that this page also requires `hrd.payroll.sensitive`; the synthetic schema lacks that historical grant. The current fixture adds and verifies it for Bendahara only. PHP/Node syntax, `git diff --check`, and Graphify update pass; Standards and Spec reviews pass. The patch is ready to commit/push. Payroll UAT #11–#13, broader browser/SQLite jobs, and full repository PHPUnit remain deferred.
**Ticket:** [#56 — Light E2E smoke untuk jalur minimum payroll sampai pembayaran](https://github.com/nkurnia1031/03-koperasiv2/issues/56)
**Parent contract:** #48, updated 2026-11-27

## Goal

Prepare one synthetic GitHub Actions journey that carries accepted attendance, approved overtime,
approved annual leave, sick permission, and unpaid permission into one payroll calculation; runs
the Bendahara and Pimpinan approval steps; finalizes one slip; and records one manual payment.

## Design read and scope

- **Users:** Admin payroll prepares/calculates and finalizes after approval; Bendahara reviews and
  records the bank payment; Ketua/Pimpinan gives the final payroll approval; the synthetic employee
  reads their own final slip.
- **Main work:** prove that the payroll source integrations contribute the expected source IDs and
  paid-minute categories to one calculation, then follow the approved finalization and payment path.
- **Information density:** one period and one employee; the smoke checks only the key status and
  source evidence needed to prove the journey.
- **Accessibility/brand:** no application UI change. Keep the existing Blade routes and controls,
  permission checks, CSRF behavior, and response contracts.
- **Existing flow:** issues #55 and #49–#53 are implemented and reviewed. The current CI workflow
  also contains broader repository Playwright/SQLite E2E suites, the deferred payroll #33 fixture
  integration, 28B/28C UAT, and the full repository PHPUnit suite; keep each broader suite opt-in
  so a push or pull request runs the payroll unit contracts and this light smoke.

## Implementation boundaries

**Owned paths**

- `.github/workflows/quality.yml` — add a dedicated isolated payroll smoke job and make the
  deferred payroll #33 fixture integration, 28B/28C UAT, and broader repository browser/SQLite
  E2E jobs manual/opt-in with false defaults. Normal push/PR verification is PHPUnit plus this
  single light smoke.
- `development/package.json` — named command for the one light smoke.
- `development/playwright.payroll-smoke.config.js` — local-host-only base URL and diagnostics off.
- `development/tests/payroll-smoke/` — one serial synthetic journey only.
- `development/scripts/uat/create-payroll-ci-auth-states.cjs` and
  `development/scripts/uat/create-payroll-ci-credentials.cjs` — ephemeral CI-only Pimpinan
  identity/state for the real approval workflow.
- `development/scripts/uat/PreparePayroll56LightSmokeFixture.php` — guarded preparation and
  post-run verification on the disposable Actions schema only.
- This run instruction and a dated handoff under `development/Rencana/`.

**Forbidden scope**

- Do not run PHPUnit, Playwright, E2E, UAT, migrations, or GitHub Actions during implementation.
- Do not run the payroll smoke locally or against a shared or production database.
- Do not invoke the deferred 28B/28C UAT job, manual browser testing, or the full role/viewport
  matrix.
- Do not enable finalization in application defaults, production configuration, or any schema
  except the unique disposable CI schema created for the smoke job.
- Do not activate production payroll or close #54.

## Acceptance and verification seams

- Exactly one employee and one disposable payroll period are used.
- The fixture proves accepted attendance, approved overtime, approved annual leave, a valid sick
  permission, and a valid unpaid permission, each with a stable source ID in the runner fixture.
- The Playwright journey asserts those source categories/IDs in the persisted calculation snapshot,
  completes both configured approval steps, finalizes one slip, opens that slip as the employee,
  records payment as Bendahara, refreshes the payment page, and confirms the payment remains paid.
- The payment proof is generated in memory. No credentials, payroll amounts, proof, screenshot,
  video, or trace are written to the repository or uploaded as an artifact.
- The fixture preparation and verification refuse to connect unless the current GitHub Actions run,
  disposable target schema, database name, and explicit smoke marker all match.
- The smoke does not authorize production activation; issue #54 remains fail-closed.

## Verification and execution gate

During implementation, use PHP lint, JavaScript syntax checks, workflow/package/config parsing,
`git diff --check`, and Graphify update only. Do not execute automated suites, migrations, browser
flows, UAT, or Actions.

The active user-approved scope authorizes the final verification through GitHub Actions: the full
payroll unit directory, the directly affected ESS, workflow, route, presentation, and provisioning
policy contracts, plus this one light smoke. The full repository PHPUnit suite is available through
the `run_full_unit_suite` dispatch input and is not part of this scoped run: run 46030713606 reported
7 errors and 14 failures, including unrelated pre-existing cooperative/Umrah/BusinessTrip failures.
Run 46034673748 reduced the scoped payroll unit failures to one source-blocker regression; the
schema job then stopped during migration `20261127010000` before the smoke. The dated handoff records
the recovery and migration diagnostics. Run 46036325879 passed all 271 payroll unit tests, but the
policy fixture's migration list was stale and the schema migration still stopped before the smoke.
Keep 28B/28C payroll UAT and the broader Playwright/SQLite E2E inputs disabled until separately
requested.

Run 46037164361 passed all 271 payroll unit tests. Its cross-module step hit the unrelated
cooperative legacy-route coverage baseline in `CooperativePublicRouteRegistryTest`, and isolated
schema setup reported an undefined helper at line 12 of migration `20261127010000`. The current
patch removes that unrelated contract from the focused job and defines the migration's prepared
table/column checks. Payroll UAT #11–#13 remains deferred; do not run it until the user gives the
next instruction.

Run 46038626840 passed the payroll unit and focused cross-module jobs. Disposable schema setup
advanced past migration `20261127010000` and stopped at `20261127020000` (`exception=Error`, line 11)
because that audit-context migration also lacked its table/column helpers. The smoke did not start;
UAT #11–#13 and broad suites remained skipped.

Run 46039937640 passed 271 payroll unit tests (1,290 assertions, 1 deprecation, 2 skipped) and
all six focused cross-module contracts (48 tests, 5,126 assertions). Schema provisioning reached
migration `20261127060000` and failed with MySQL `1064`; sanitized output did not include a source
line. The smoke did not start. UAT suites remained skipped.

Run 46042433664 passed 271 payroll unit tests (1,290 assertions, 1 deprecation, 2 skipped) and
all six focused cross-module contracts (48 tests, 5,131 assertions). Provisioning reported MySQL
`1064` at migration line 120. Phinx `fetchRow()` accepts only SQL text; the parameter array was
ignored, leaving `?` unbound. The migration now uses `query($sql, $params)` for the metadata checks.
The smoke did not start; UAT suites remained skipped.

Run 46043583083 used commit `3eba07dc76275a27ebf29483b388a59b0faf4662` and failed. The payroll
unit job ran 271 tests and found one stale source assertion in
`PayrollPaymentContractTest::testSamePeriodSettlementMigrationPreservesRevisionsAndEvidenceOnRollback`;
the assertion still expected the previous `fetchRow` helper expression. The isolated payroll job
completed migration catch-up, then stopped because its expected CI target fingerprint was stale;
the observed post-migration fingerprint was
`d9bea6dfa865957b7930635ac29bf5a38bd90c48e397b64b70edc6c053a84e18`. The smoke did not start.
The current follow-up updates the contract to assert the bound `query(..., $params)` lookups and
pins that observed CI fingerprint. UAT #11–#13 and broad suites remained skipped.

Run 46045210549 used commit `8345d37fa21a8bd5bd9984f7b42e772b660dd599` and failed after the
corrections. Payroll unit contracts passed: 271 tests, 1,292 assertions, 1 deprecation, and 2
skipped. All six focused cross-module contracts passed: 48 tests and 5,131 assertions. Isolated
schema provisioning and migration catch-up passed with the pinned fingerprint, but preparation of
the synthetic payroll journey stopped under the fixture's generic safe-error handler before the
smoke started. Payroll UAT #11–#13, broad browser/SQLite, full repository PHPUnit, and #33 fixture
integration remained skipped. The current follow-up reports only a bounded phase, exception type,
PHP line, and (for database errors) SQLSTATE/driver code; it excludes exception messages, SQL,
paths, and credentials. UAT remains deferred.

Run 46046851677 used commit `c29f8cd`, passed the payroll unit contracts (273 tests, 1,308
assertions, 1 deprecation, 2 skipped), and completed isolated schema provisioning. Fixture
preparation then stopped at `select_synthetic_dates_and_leave_type` (`RuntimeException`, PHP
line 151) because the structure-only schema baseline had no annual leave master row. The smoke
did not start; UAT #11–#13, broad browser/SQLite suites, and full repository PHPUnit remained
skipped. The current correction seeds `hr_leave_types.annual` only in the guarded disposable
schema transaction when absent, then validates its ID, category, active status, and deleted state.
PHP lint and `git diff --check` passed; `graphify update .` exited 0 and rebuilt 23,735 nodes and
49,690 edges. The optional SQL parser warning remains because `tree_sitter_sql` is unavailable.
Standards and Spec reviews passed after a small query-deduplication fix; no local database or
test suite was run.

Run 46049542344 used commit `4b708fd`. Payroll unit contracts passed (273 tests, 1,308
assertions, 1 deprecation, 2 skipped); all six directly affected cross-module contracts passed
(48 tests, 5,131 assertions). Schema provisioning, fixture preparation, and all four role session
creations passed. The smoke failed at `readReview()` because the `APIResponse` returned by
`context.request.get()` has no `request()` method; failure occurred before payroll calculation.
UAT #11–#13, #33 fixture integration, broad browser/SQLite suites, and full-repository PHPUnit
remained skipped. The current correction removes that unsupported method assertion while
retaining the explicit `.get()` call and status/content-type checks. `node --check` and
`git diff --check` passed; `graphify update .` exited 0 and rebuilt 23,735 nodes and 49,691 edges.
The optional SQL parser warning remains because `tree_sitter_sql` is unavailable. Standards and
Spec reviews passed with no findings; no local test or browser run was performed.

Run 46050429968 used commit `1f112b2`. Payroll unit contracts passed (273 tests, 1,308
assertions, 1 deprecation, 2 skipped); all six directly affected cross-module contracts passed
(48 tests, 5,131 assertions). Disposable schema provisioning, the synthetic source fixture, and
all four role sessions passed. After the calculation interaction, the review API returned HTTP
503. The report step could not classify the server log because it accepts only the basename
`payroll-uat-server.log` while the #56 job wrote `payroll-56-server.log`; #56 also did not enable
the existing sanitized request-stage instrumentation. UAT #11–#13, #33 integration, broad
browser/SQLite, and full repository PHPUnit remained skipped. The current workflow uses the
allowed log basename and enables `PAYROLL_UAT_PAGE_DEBUG` for #56, so the next Actions run can
report only safe request stages, failure categories, and repository-relative source locations.
YAML parsing and `git diff --check` passed. `graphify update .` exited 0 with no code-graph
topology change; the optional SQL parser warning remains because `tree_sitter_sql` is unavailable.
Standards and Spec reviews passed with no findings. No local test or browser was run.

Run 46051499252 used commit `3a14d49` and failed after the light smoke reached payroll
calculation. Payroll unit contracts passed (273 tests, 1,308 assertions, 1 deprecation, 2
skipped); all six directly affected cross-module contracts passed (48 tests, 5,131 assertions).
Schema provisioning, fixture preparation, and all four role sessions passed. The review API
returned HTTP 503. Sanitized diagnostics classified `php_error` during `other_constructor` for
`payroll_action`, but the reporter's slash-delimited regex emitted `Unknown modifier '-'` at line
65 and 124 and omitted the source location. The current patch switches both path-regex delimiters to `~`
and adds a CLI regression contract for both diagnostic paths. PHP lint, `git diff --check`, and
Graphify update passed; Standards/Spec review passed. The regression contract and another Actions
run are pending. UAT #11–#13, #33 fixture integration, broad browser/SQLite, and full
repository PHPUnit remained skipped; approvals, finalization, slip, and payment were not reached.

Run 46053273822 used commit `eccf7df`. Payroll unit contracts passed (274 tests, 1,320
assertions, 1 deprecation, 2 skipped), including the reporter's CLI regression contract. All six
directly affected cross-module contracts passed (48 tests, 5,131 assertions). Disposable schema
provisioning, fixture preparation, and all four role sessions passed; calculation succeeded, but
the review API returned HTTP 503. Its router diagnostics reached `autoload_complete` but not
`scope_check_complete`. Inference from this stage sequence and the current guard: the unique
period had moved from `draft` to `review` after calculation, while the request guard still
required `draft`; this rejected the next read request. The same run recorded malformed path-regex
warnings in `payroll-server-router.php:27` and `HrdRuntime.php:61`, plus a PHP fatal at
`app/Model/Anggota.php:40` on an `other` route. The patch allows `draft` for every UAT scope and
additionally permits `review`, `approved`, and `finalized` only when `PAYROLL_UAT_AUTH_SCOPE=56`
and `PAYROLL_UAT_LIGHT_SMOKE=1`; it fixes both instrumentation delimiters and adds allowed/denied
scope unit contracts. Static checks, Graphify update, and Standards/Spec review passed. The `other` route
error remains separately observed. UAT #11–#13, #33 integration, broad browser/SQLite, and full
repository PHPUnit were skipped; approval, finalization, slip, and payment were not reached.

Run 46048685247 used commit `7945efb`. Payroll unit contracts passed (273 tests, 1,308
assertions, 1 deprecation, 2 skipped); all six directly affected cross-module contracts passed
(48 tests, 5,131 assertions). Isolated schema provisioning and synthetic journey preparation
passed, including the annual leave seed, and all four role sessions were created. The light smoke
failed before journey interaction because the Playwright step did not receive the four fixed
`PAYROLL_UAT_*_AUTH_FILE` paths required by its session-path guard. UAT #11–#13, the #33
integration, full-repository PHPUnit, broad Playwright, and SQLite jobs remained skipped. The
current workflow correction adds those same fixed paths to the smoke step; YAML parse and
`git diff --check` passed, and `graphify update .` exited 0 with no code-graph topology change.
Standards and Spec reviews passed with no findings. Another Actions run is pending; no local test
or browser run was performed.

**Database/browser scope:** no local/shared/production database or browser execution during this
implementation turn. The scoped Actions verification uses one disposable MySQL schema and
ephemeral role-valid CI identities.

**Execution:** direct implementation using Ask Matt `/implement`, `/tdd`, then `/code-review`;
tests are authored but held for the user-authorized final Actions stage. AGY is not used under the
repository's temporary direct-execution policy.

Seventeenth Actions verification: [run 46070085581](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46070085581), commit `de6ac9c`, conclusion `failure`; concurrent push run [46070034130](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46070034130) was cancelled by the newer dispatch.

- Payroll unit contracts passed: 276 tests, 1,330 assertions, 1 deprecation, and 2 skipped. All six focused cross-module contracts passed: 48 tests and 5,131 assertions.
- Disposable schema provisioning, synthetic source fixture, four role sessions, calculation, and review API passed. The smoke failed reading `payrollRow.input.quantity_sources.paid_minutes`: `snapshottedInput()` restored paid-minute fields but omitted the persisted `quantity_sources` array. The current fix restores that array and adds a repository unit contract.
- Sanitized diagnostics separately recorded a PHP fatal at `app/Model/Anggota.php:40` on an `other` route. It did not block the payroll calculation/review request. Approval, finalization, employee slip, payment, and refresh persistence were not reached.
- UAT #11–#13, #33 integration, broad browser/SQLite suites, and full repository PHPUnit remained skipped. No local test, migration, or manual browser run occurred.

Eighteenth Actions verification: [run 46072536822](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46072536822), commit `2ede521`, conclusion `failure`.

- Payroll PHPUnit ran 277 tests and reported 1,319 assertions, 2 errors, 1 failure, 1 deprecation, and 2 skipped. `testFinalizedSlipUsesTheAdjustmentProjectionShownInReview` and `testMissingApprovedTaxTraceBlocksFinalizationBeforeAnyWrite` encountered the generic source blocker because the fake employee-compensation snapshot omitted `quantity_sources`. The tax-trace assertion consequently observed the earlier source blocker. The current fixture now carries a valid paid-minute source in both calculator input and persisted snapshot; production guards are unchanged.
- All six focused cross-module contracts were not run because the payroll PHPUnit step failed. The isolated schema, source fixture, and role sessions passed; calculation and review API succeeded, and the smoke verified attendance, leave, sick/unpaid permission, and overtime source metadata. The POST to `HRD-Payroll-Review-Submit` then returned non-200. The Actions assertion redacted the numeric status, so the current smoke reports a safe status category and review blocker codes on the next run.
- Approval completion, finalization, employee slip, payment, and refresh persistence were not reached. #11–#13 UAT, #33 integration, broad browser/SQLite, and full-repository PHPUnit remained skipped. No local test, migration, or manual browser run occurred.

Nineteenth Actions verification: [run 46074583861](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46074583861), commit `ddf3d5e`, conclusion `failure`.

- Payroll unit contracts passed: 277 tests, 1,331 assertions, 1 deprecation, and 2 skipped. Six directly affected cross-module contracts passed: 48 tests and 5,131 assertions.
- Disposable schema, synthetic source fixture, role sessions, payroll calculation, review API, and source assertions passed. The smoke failed before submitting approval because its diagnostic read `preview.blockers` and `preview.can_finalize`; the service exposes these under `preview.adjusted`. The current patch checks `preview.adjusted.blockers` and `preview.adjusted.can_finalize`.
- Approval, finalization, employee slip, payment, and refresh persistence were not reached. UAT #11–#13, #33 integration, broader browser/SQLite suites, and full-repository PHPUnit remained skipped. No local payroll test, migration, or manual browser run occurred.

Twentieth Actions verification: [run 46113647733](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46113647733), commit `04bd494`, conclusion `failure`.

- Payroll unit contracts passed: 277 tests, 1,331 assertions, 1 deprecation, and 2 skipped. Six directly affected cross-module contracts passed: 48 tests and 5,131 assertions.
- Disposable schema setup, source fixture, role sessions, calculation, review API, source assertions, and the nested preview readiness assertion passed. The approval submission returned `validation_rejected` (HTTP 422). The smoke logged only the status category; it did not capture the application error code, so the rejection reason is still unknown. The current patch adds fixed safe error codes for known workflow validation messages and handles malformed JSON without logging body text.
- Approval, finalization, employee slip, payment, and refresh persistence were not reached. Payroll UAT #11–#13 and all broad browser/SQLite, #33 integration, and full-repository PHPUnit jobs remained skipped. No local payroll tests or manual browser run occurred.

Twenty-first Actions verification: [run 46118599065](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46118599065), commit `7472ec8`, conclusion `failure`.

- Payroll unit contracts passed: 277 tests, 1,331 assertions, 1 deprecation, and 2 skipped. Six directly affected cross-module contracts passed: 48 tests and 5,131 assertions.
- Disposable schema setup, fixture sources, role sessions, calculation, review API, paid-source assertions, and the nested readiness assertion passed. Approval submission returned HTTP 422 with safe code `workflow_definition_missing`. The isolated schema copies table structures and Phinx history but not rows; since the historical workflow seed migration is marked applied, the target had no payroll approval definition. The current #56 fixture seeds and validates the active version-1 workflow with Bendahara then Ketua steps.
- Approval decisions, finalization, slip, payment, and refresh persistence were not reached. UAT #11–#13, #33 integration, broad browser/SQLite, and full-repository PHPUnit remained skipped. No local payroll test, migration, or manual browser run occurred.

Twenty-second Actions verification: [run 46119092067](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46119092067), commit `94bb437`, conclusion `failure`.

- Payroll unit contracts passed: 277 tests, 1,331 assertions, 1 deprecation, and 2 skipped. All six directly affected cross-module contracts passed: 48 tests and 5,131 assertions.
- Disposable schema setup, fixture sources, role sessions, calculation, review API, paid-source assertions, and readiness assertion passed. The smoke failed opening Review as Bendahara. The numeric HTTP status was masked; diagnostics recorded a `payroll_action` guard response without a classified authorization or controller failure. A separate HTTP 503/PHP fatal at `app/Model/Anggota.php` occurred on an `other` route.
- Approval decisions, finalization, employee slip, payment, and refresh persistence were not reached. UAT #11–#13, #33, broad browser/SQLite, and full repository PHPUnit remained skipped. No local payroll tests or manual browser run occurred.
- The current patch seeds and verifies only the synthetic role grants needed by the remaining journey, and reports a fixed safe status category for a non-200 page response. Both Standards and Spec reviews pass; PHP lint, Node syntax check, `git diff --check`, and Graphify update pass. Another scoped Actions run remains pending.

Twenty-third Actions verification: [run 46121278634](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46121278634), PR event on commit `f6b6903`, conclusion `failure`.

- Payroll unit contracts passed: 277 tests, 1,331 assertions, 1 deprecation, and 2 skipped. The six focused cross-module contracts passed: 48 tests and 5,131 assertions. The #11–#13 UAT, #33 integration, broad Playwright/SQLite, and full repository PHPUnit jobs remained skipped.
- Disposable schema provisioning, source setup, sessions, calculation, review, both approval decisions, and finalization passed. The employee slip page returned successfully; Playwright then rejected the broad heading locator because it matched both `Detail Slip Gaji` and the employee slip heading. The payment interaction and persisted-state assertions were not reached.
- The exact `Detail Slip Gaji` heading correction passed Actions, along with the final/unpaid slip assertions. The current failure is the Bendahara Payments page denying access because `hrd.payroll.sensitive` is missing from the synthetic role fixture; the fixture grant is pending review and Actions verification.

Twenty-fourth Actions verification: [run 46132451827](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46132451827), PR event on commit `d9843c9`, conclusion `failure`.

- Payroll unit contracts passed: 277 tests, 1,331 assertions, 1 deprecation, and 2 skipped. All six focused cross-module contracts passed: 48 tests and 5,131 assertions. #11–#13 UAT, #33 integration, broad Playwright/SQLite, and full repository PHPUnit remained skipped.
- The smoke passed source assertions, both approvals, finalization, and final/unpaid employee-slip assertions. Opening the Payments page as Bendahara returned `access_denied`; `PayrollPaymentService::page()` additionally requires `hrd.payroll.sensitive` after `payment.view`, and the structure-only fixture omitted that historical grant.
- Payment recording and persistence were not reached. The current patch grants and verifies `hrd.payroll.sensitive` for synthetic Bendahara only, without changing production permissions. PHP/Node syntax, `git diff --check`, and Graphify update pass; Standards and Spec reviews pass. The next scoped Actions run is pending.
