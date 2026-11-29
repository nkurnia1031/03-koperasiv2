# Run instruction — issue #54 Payroll production release gate

## Task and contract

- Ticket: [#54 — Gate kesiapan payroll produksi](https://github.com/nkurnia1031/03-koperasiv2/issues/54)
- Parent contract: [#48 — Finalisasi produksi, revisi, dan pembayaran manual](https://github.com/nkurnia1031/03-koperasiv2/issues/48)
- Status at start: actionable; blockers #53 and #56 are closed.
- Goal: keep payroll finalization fail-closed until required evidence is complete, separately accepted, and explicitly activated. Record evidence references, the accepting actor, and timestamps. Keep December payroll blocked pending its separate tax scope.

## Design read and existing-flow audit

- Users: payroll release owner, HR/Keuangan, and authorized reviewers. Their main task is to submit evidence references, see exactly what is missing, accept a complete gate, and activate it as a separate action.
- Information density: high; seven release criteria need a compact status and evidence history. Use the existing Bootstrap card, form, alert, and table patterns. Keep a clear primary action for evidence and separate controls for acceptance and activation.
- Access and accessibility: use explicit permissions with no default role grants; label every field; keep keyboard focus visible; use responsive evidence cards/table; explain consequences before activation; show denied and incomplete states.
- Existing flow: Payroll already shows a fail-closed banner and policy form, but has no evidence ledger or release page. The current banner reads policy flags only. The new page will expose the current gate state and link from the Payroll page; the existing MVC, Bootstrap, and CSRF patterns remain the design system. No new UI dependency.

## Owned paths

- `app/HRD/Modules/Payroll/Services/PayrollReleaseGateService.php`
- `app/HRD/Modules/Payroll/Controllers/PayrollController.php`
- `router/hrd-routes.php`, `router/permissions.php`
- `db/migrations/20261129010000_hr_payroll_production_release_gate.php`
- `views/Pages/HRD/Payroll/ReleaseGate.blade.php`, `views/Pages/HRD/Payroll/Index.blade.php`
- `development/tests/HRD/Payroll/PayrollReleaseGateServiceTest.php`
- Relevant access-policy and payroll unit contract tests
- `.github/workflows/quality.yml` and any dedicated release-UAT config/spec/fixture added for #54
- `development/Rencana/RUN-PAYROLL-54.md` and the dated #54 handoff

## Acceptance and verification

1. Missing or failed evidence blocks readiness; evidence history is append-only and stores safe references, actor, and time.
2. Acceptance records the current complete evidence snapshot, actor, and time. Any later evidence change invalidates acceptance/activation.
3. Activation is a separate permission-gated action after acceptance; no migration, deploy, fixture, or test activates production implicitly.
4. Finalization checks the active release gate. December remains blocked until the separate annual-tax scope exists.
5. A dedicated isolated GitHub Actions path is prepared for payroll service/database integration and Playwright release UAT. It is not run during this stage because the user explicitly deferred UAT to the end.
6. Local verification is limited to PHP unit tests, as newly authorized. Do not run local payroll DB integration, Playwright, manual browser tests, production payroll, or bank actions.

On the local PHP 8.4.28 runtime, `display_errors=1` writes dependency `E_DEPRECATED` notices to stdout before PHPUnit starts. Render tests then report a secondary `session_start(): Session cannot be started after headers have already been sent` warning. Keep full error reporting and route displayed errors to stderr for local unit diagnosis:

```sh
php -d error_reporting=32767 -d display_errors=stderr -d log_errors=0 vendor/bin/phpunit --bootstrap development/tests/bootstrap.php --fail-on-warning --fail-on-deprecation development/tests/HRD/Payroll
```

This keeps the dependency notices visible without contaminating stdout; GitHub Actions remains on PHP 8.2 and retains its strict warning/deprecation checks. Also run the scoped PHP lint and `git diff --check`. Run the dedicated release UAT only through GitHub Actions at the user's later instruction. Keep #54 open until its full evidence and CI/UAT acceptance are verified.

agy: not used — temporary direct-execution policy.
