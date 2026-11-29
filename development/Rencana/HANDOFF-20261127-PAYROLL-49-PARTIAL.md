# Handoff — Payroll issue #49 — 2026-11-27

```text
task: GitHub issue #49 — effective-dated official PPh21 rule version
status: DONE — implementation and review passed; shared CI evidence completed under #48's 2026-11-27 test contract.
scope: approval and selection of official tax versions, PTKP status governance, calculation trace, and audit metadata; synthetic test scope only
files_changed:
  - app/HRD/Modules/Identity/Services/EmployeeIdentityService.php
  - app/HRD/Modules/Identity/Services/EmployeeInputValidator.php
  - app/HRD/Modules/Payroll/Components/Controllers/SalaryComponentController.php
  - app/HRD/Modules/Payroll/Services/PayrollCalculator.php
  - app/HRD/Modules/Payroll/Services/PayrollPresentationService.php
  - app/HRD/Modules/Payroll/Services/PayrollService.php
  - app/HRD/Modules/Payroll/Services/Pph21TerCalculator.php
  - app/HRD/Modules/Payroll/Tax/Contracts/TaxBracketProvider.php
  - app/HRD/Modules/Payroll/Tax/Repositories/TaxBracketRepository.php
  - app/HRD/Modules/Payroll/Tax/Services/TaxBracketService.php
  - app/HRD/Modules/Payroll/Tax/Services/TaxEmployeeStatusService.php
  - app/HRD/Modules/Payroll/Tax/Services/TaxRuleVersionPolicy.php
  - app/HRD/Modules/Payroll/Tax/Services/TaxRuleVersionService.php
  - app/HRD/Modules/Payroll/Tax/Controllers/TaxRuleController.php
  - app/HRD/Modules/Payroll/module.php
  - app/HRD/Support/AuditContext.php
  - app/HRD/Support/CorrelationId.php
  - assets/mine/kjppt-payroll-tax-rules.js
  - db/migrations/20261127010000_hr_payroll_tax_rule_versions.php
  - db/migrations/20261127020000_hr_audit_request_context.php
  - development/tests/Access/HrdRouteRegistryTest.php
  - development/tests/Access/fixtures/legacy-hrd-route-baseline.json
  - development/tests/HRD/Identity/EmployeeInputValidatorTest.php
  - development/tests/HRD/Identity/EmployeeLifecycleServiceTest.php
  - development/tests/HRD/Payroll/Components/SalaryComponentMasterContractTest.php
  - development/tests/HRD/Payroll/PayrollCalculatorTest.php
  - development/tests/HRD/Payroll/Pph21TerCalculatorTest.php
  - development/tests/HRD/Payroll/TaxBracketRepositoryTest.php
  - development/tests/HRD/Payroll/TaxEmployeeStatusServiceTest.php
  - development/tests/HRD/Payroll/TaxRuleVersionPolicyTest.php
  - development/tests/HRD/Payroll/TaxRuleVersionServiceTest.php
  - development/tests/Migration/PayrollTaxRuleVersionMigrationContractTest.php
  - development/Rencana/HANDOFF-20261127-PAYROLL-49-PARTIAL.md
  - router/hrd-routes.php
  - views/Pages/HRD/Identity/Index.blade.php
  - views/Pages/HRD/Payroll/Components/Index.blade.php
  - views/Pages/HRD/Payroll/Review.blade.php
  - views/Pages/HRD/Payroll/TaxRules/Index.blade.php
diff_stat: 22 tracked files, 639 insertions and 104 deletions, plus 16 new files including this handoff
tests: GitHub Actions push run 46255777601 and PR run 46255781667 passed payroll unit contracts and the #56 synthetic light smoke on commit `b3968b0`; PHP/JS syntax, JSON parse, and `git diff --check` also passed.
graphify: task queries run for PTKP mutation/audit and rollback semantics; `graphify update .` exit 0; optional SQL parser warning (`tree_sitter_sql` missing) and zero-symbol warnings recorded
browser: NOT_RUN — user deferred UAT; no browser session opened
review: spec PASS; standards PASS after resolving blank-PTKP rollback finding; no review tests or migrations run
risks: unverified legacy PTKP values become blank and block payroll tax calculation until HR/Finance sets a status through the permission-checked audited tax page; rollback refuses while any blank remains; production activation remains separately gated by #54
decision: only the tax page may set employee PTKP; identity edits preserve PTKP and new employee records start unverified; audit events retain source reference and shared request context
next: merge PR #57 after the ticket audit; keep production release evidence and activation in #54, and pilot UAT #11–#13 deferred.
agy: not used — temporary direct-execution policy
```

Review evidence:

- Spec review confirmed the PTKP bypass was closed and the version creation audit records its source reference.
- Standards review found that rollback must not convert blank PTKP into `0`. The migration now aborts before schema change while any blank PTKP remains; the contract test asserts this guard. Both spec and standards reviewers passed the fix.
- No unit, integration, UAT, browser, migration, or GitHub Actions command was run.
