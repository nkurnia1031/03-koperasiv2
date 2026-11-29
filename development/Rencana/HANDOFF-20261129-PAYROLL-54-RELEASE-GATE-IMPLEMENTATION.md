# Handoff — Payroll #54 release gate implementation

task: 54
status: PARTIAL
scope: Menyiapkan release gate fail-closed, pencatatan bukti append-only, acceptance/activation terpisah, integrasi test disposable MySQL, dan Playwright UAT khusus GitHub Actions. UAT dan DB integration belum dijalankan.
branch: `codex/payroll-54-release-gate`; commit `2c7d3dcabd2eaa3d8fdd2434ba04eddaa6acefe5` is pushed. Current CI corrections are uncommitted.

files_changed:
- `.github/workflows/quality.yml`
- `app/HRD/Modules/Payroll/Contracts/PayrollReleaseGate.php`
- `app/HRD/Modules/Payroll/Controllers/PayrollController.php`
- `app/HRD/Modules/Payroll/Services/PayrollFinalizationService.php`
- `app/HRD/Modules/Payroll/Services/PayrollReleaseGateService.php`
- `db/migrations/20261129010000_hr_payroll_production_release_gate.php`
- `development/Rencana/RUN-PAYROLL-54.md`
- `development/Rencana/HANDOFF-20261129-PAYROLL-54-RELEASE-GATE-IMPLEMENTATION.md`
- `development/scripts/uat/Payroll28BProvisioningPolicy.php`
- `development/tests/Access/HrdRouteRegistryTest.php`
- `development/tests/Access/fixtures/legacy-hrd-route-baseline.json`
- `development/scripts/uat/PreparePayroll56LightSmokeFixture.php`
- `development/tests/Access/fixtures/hrd-route-role-policy.php`
- `development/tests/HRD/Integration/PayrollReleaseGateDatabaseIntegrationTest.php`
- `development/tests/HRD/Payroll/PayrollAdjustmentReviewContractTest.php`
- `development/tests/HRD/Payroll/Payroll56ReleaseGateFixtureTest.php`
- `development/tests/HRD/Payroll/PayrollFinalizationServiceTest.php`
- `development/tests/HRD/Payroll/PayrollPeriodListRenderTest.php`
- `development/tests/HRD/Payroll/PayrollReleaseGateMigrationTest.php`
- `development/tests/HRD/Payroll/PayrollReleaseGateServiceTest.php`
- `development/tests/HRD/UAT/Payroll28BProvisioningPolicyTest.php`
- `development/tests/bootstrap.payroll-release-ci.php`
- `development/tests/uat/payroll-production-release-gate.spec.js`
- `router/hrd-routes.php`
- `views/Pages/HRD/Payroll/Index.blade.php`
- `views/Pages/HRD/Payroll/ReleaseGate.blade.php`

diff_stat: Current uncommitted code correction: 3 files, 54 insertions and 2 deletions; the handoff is also updated. The pushed #54 implementation remains in commit `2c7d3dc`.

tests:
- GitHub Actions run [46267672706](https://github.com/nkurnia1031/03-koperasiv2/actions/runs/46267672706), commit `2c7d3dc`, failed before these corrections. Payroll unit tests passed (292 tests, 1,429 assertions, 2 skipped); the following cross-module step failed only at `HrdRouteRegistryTest`, expected 206 routes but found 210. Because the shell uses `set -e`, later cross-module suites did not run in that job.
- The same run's #56 disposable MySQL job stopped before provisioning: actual CI target schema fingerprint was `7ff027ee21c5d02ef433875629cc553d2b7adcf70e4337e13c99eafd82efb33f`, while the prior pin was stale. Fixture setup and browser smoke were skipped. The release UAT job was also skipped, as intended.
- Local unit diagnostic after the corrections, PHP 8.4.28: PASS. Payroll suite: 292 tests, 1,429 assertions, 2 skipped. All six workflow cross-module suites: 48 tests, 5,155 assertions. The run routes dependency deprecation output to stderr; PHP emits 29 Tightenco Collect/EasyDB deprecation diagnostics per suite, with no failing PHPUnit assertions. GitHub Actions uses PHP 8.2.
- The route correction raises the expected count to 210 and adds the four #54 release routes to the explicit baseline. The CI fingerprint pin now matches the actual value logged by the disposable MySQL job; this correction has not yet had a new Actions run.
- Added a transactional mutex row shared by evidence/acceptance/activation changes and finalization. Finalization uses locking current reads after acquiring the row so an older InnoDB consistent-read snapshot cannot authorize it.
- Review: Initial Standards review found a concurrent evidence/finalization race; the shared transactional mutex and current locking reads fix it, with a regression test. The correction review found no hard standards violation and no spec mismatch. One uncertainty remains: the non-CI target fingerprint was not verified and must not be guessed.
- PHP lint on changed PHP files, JSON fixture parse, and `git diff --check`: PASS.
- Workflow YAML syntax parse: PASS.
- No local service/database integration, migration execution, Playwright, manual browser test, production payroll, or payment action was run.
- No GitHub Actions run has yet tested the current uncommitted corrections. No service/database integration, migration execution, Playwright, manual browser test, production payroll, or payment action was run locally.

graphify: restored the official Graphify CLI 0.9.110 in an isolated `/tmp/graphify-venv` matching the graph's recorded epoch. The task query for route registry and provisioning policy ran after an incremental update; the refreshed graph reports 28,464 nodes. Warning: the optional SQL parser is not installed, so nine `.sql` files contributed no nodes. No semantic API key was used.

database/browser: local database scope NOT_USED. Prepared workflow input `run_payroll_release_uat` uses the isolated disposable MySQL fixture and dedicated job. Browser precondition/action/response/feedback/state/persistence/negative-path/screenshot are all NOT_RUN; no screenshots, video, or traces were captured.

risks:
- The #56 CI target hash is now pinned to the observed disposable Actions fingerprint, but needs a new Actions run for confirmation. The non-CI target fingerprint remains `218ba37eb3d5174bfb8743b32a07ae0d02941627011e7c6f77143d05a92b9169` and is unverified against the post-#54 schema; do not infer a replacement from the CI hash. Source baseline pins remain unchanged.
- The release gate remains fail-closed until a separately authorized operator records and accepts current evidence, then explicitly activates it. December payroll remains blocked pending a separate approved tax scope.
- Current corrections have not run in CI. Keep issue #54 open.

decision: Seven required evidence categories are recorded with HTTPS references, actor, and time. Evidence and decision rows are append-only. Later evidence changes invalidate prior acceptance/activation. Permissions have no default role grants. Production flags remain false in the synthetic fixture; no production activation was performed.

next: Commit and push the reviewed route baseline and verified CI fingerprint correction to run the normal unit contracts and #56 disposable MySQL light smoke. Keep `run_payroll_release_uat=false`; the user deferred full #54 UAT. Check the new run before claiming the corrections passed. Keep the non-CI fingerprint explicitly unverified and issue #54 open until its release evidence and CI/UAT acceptance exist.

agy: not used — temporary direct-execution policy.
