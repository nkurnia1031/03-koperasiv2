# Handoff — Payroll #54 release gate implementation

task: 54
status: PARTIAL
scope: Menyiapkan release gate fail-closed, pencatatan bukti append-only, acceptance/activation terpisah, integrasi test disposable MySQL, dan Playwright UAT khusus GitHub Actions. UAT dan DB integration belum dijalankan.
branch: `codex/payroll-54-release-gate` (belum commit/push)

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

diff_stat: 12 tracked files, 573 insertions and 24 deletions, plus 12 new files.

tests:
- Local PHPUnit payroll unit suite, PHP 8.4.28: PASS, 292 tests, 1,429 assertions, 2 skipped. Command preserves full error reporting and routes deprecation output to stderr; strict PHPUnit warning/deprecation flags remain enabled.
- Local provisioning policy unit: PASS, 10 tests, 78 assertions, with the same strict command settings.
- The minimized raw render test reproduces one warning when `display_errors=1`: vendor `E_DEPRECATED` notices print to stdout before PHPUnit, then `CsrfGuard.php:50` warns that the session cannot start after headers were sent. Routing displayed errors to stderr fixes that runner warning without suppressing the dependency notices. No assertion failure remains.
- Added a transactional mutex row shared by evidence/acceptance/activation changes and finalization. Finalization uses locking current reads after acquiring the row so an older InnoDB consistent-read snapshot cannot authorize it.
- Review: Initial Standards review found a concurrent evidence/finalization race; the shared transactional mutex and current locking reads fix it, with a regression test. Post-fix Standards review found one remaining CI blocker: target schema fingerprint pins are stale for the new release-gate tables. Spec review found no implementation mismatch.
- PHP lint on changed PHP files: PASS.
- Workflow YAML syntax parse: PASS.
- `git diff --check`: PASS.
- No local service/database integration, migration execution, Playwright, manual browser test, production payroll, or payment action was run.
- Latest pre-change GitHub Actions evidence is the already-merged #56 run recorded on issue #56; no Actions run has been started for this branch.

graphify: restored the official Graphify CLI 0.9.110 in an isolated `/tmp/graphify-venv` matching the graph's recorded epoch. The scoped issue #54 queries and `graphify path "PayrollFinalizationService" "PayrollReleaseGateService"` ran. `graphify update .` exited 0 and rebuilt 28,464 nodes / 52,685 edges. Warning: the optional SQL parser is not installed, so nine `.sql` files contributed no nodes; four no-symbol files are listed by Graphify. No semantic API key was used.

database/browser: local database scope NOT_USED. Prepared workflow input `run_payroll_release_uat` uses the isolated disposable MySQL fixture and dedicated job. Browser precondition/action/response/feedback/state/persistence/negative-path/screenshot are all NOT_RUN; no screenshots, video, or traces were captured.

risks:
- The migration changes the disposable target schema used by the existing #56/28B provisioner. The last known passing #56 CI target hash (`d9bea6dfa865957b7930635ac29bf5a38bd90c48e397b64b70edc6c053a84e18`) predates the #54 migration and cannot be reused. The isolated Actions job prints the observed target hash on mismatch; refresh both target pins from that disposable run. Source baseline pins remain tied to the older source schema.
- The release gate remains fail-closed until a separately authorized operator records and accepts current evidence, then explicitly activates it. December payroll remains blocked pending a separate approved tax scope.
- CI has not run for this branch. Keep issue #54 open.

decision: Seven required evidence categories are recorded with HTTPS references, actor, and time. Evidence and decision rows are append-only. Later evidence changes invalidate prior acceptance/activation. Permissions have no default role grants. Production flags remain false in the synthetic fixture; no production activation was performed.

next: Push the scoped branch to run the existing #56 disposable MySQL light-smoke prerequisite with `run_payroll_release_uat=false`; use its logged actual target hash to refresh the pins, then rerun review. Do not run local database integration or the #54 full Playwright UAT; the user deferred UAT. Keep issue #54 open until full evidence and CI/UAT acceptance exist.

agy: not used — temporary direct-execution policy.
