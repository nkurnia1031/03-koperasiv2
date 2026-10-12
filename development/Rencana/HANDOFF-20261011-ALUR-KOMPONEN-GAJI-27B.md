# Handoff — PAYROLL-COMP-27B

```text
task: PAYROLL-COMP-27B
status: PARTIAL saat handoff dibuat — implementasi/test payroll lulus; migration/database dan alur revisi 27C belum selesai
current_status: DONE untuk implementasi dan persistence development. Handoff 27C kemudian menutup gap migration/database; UAT lintas-role tetap milik 27E. Status terkini ada di `27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md`.
scope: resolve komponen untuk seluruh periode, quantity providers tervalidasi, kalkulator formula dan integrasi draft; database/browser scope tidak dijalankan
files_changed:
  - app/HRD/Modules/Payroll/Repositories/PayrollRepository.php
  - app/HRD/Modules/Payroll/Services/EffectiveCompensationResolver.php
  - app/HRD/Modules/Payroll/Services/PaidMinutesResolver.php
  - app/HRD/Modules/Payroll/Services/PayrollCalculator.php
  - app/HRD/Modules/Payroll/Services/PayrollService.php
  - app/HRD/Modules/Payroll/Services/PayrollQuantitySourceContext.php
  - app/HRD/Modules/Payroll/Services/PayrollQuantitySourceProvider.php
  - app/HRD/Modules/Payroll/Services/PayrollQuantitySourceResult.php
  - app/HRD/Modules/Payroll/Services/PayrollQuantitySourceRegistry.php
  - app/HRD/Modules/Payroll/Services/PaidMinutesQuantityProvider.php
  - app/HRD/Modules/Payroll/Services/ValidatedAttendanceDaysProvider.php
  - app/HRD/Modules/Payroll/Services/ApprovedOvertimeHoursPreviousMonthProvider.php
  - development/tests/HRD/Payroll/EffectiveCompensationResolverTest.php
  - development/tests/HRD/Payroll/PayrollQuantitySourceRegistryTest.php
  - development/tests/HRD/Payroll/PayrollQuantityProvidersTest.php
  - development/tests/HRD/Payroll/PayrollCalculatorTest.php
  - development/tests/HRD/Payroll/ComponentPayrollIntegrationTest.php
  - development/Rencana/27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27B.md
diff_stat: 7 tracked source/test files modified, 10 new source/test files, 1 spec updated and 1 handoff added
tests: payroll folder 126 tests, 563 assertions, 1 skipped; PHP lint 17 scoped files passed; scoped git diff --check passed
graphify: query "PAYROLL-COMP-27B effective compensation resolver payroll quantity providers formula trace mandatory blockers"; update exit 0; latest graph query reports 10208 nodes. One unrelated syntax warning: app/HRD/Modules/ESS/Services/EmployeeDocumentService.php line 313.
database: none; 27A migration remains unapplied; no migration/persistence claim
browser: not applicable to this backend stage; UI/browser acceptance remains for 27D/27E
risiko: PayrollRepository now depends on 27A version columns/table. PayrollService still uses the existing replace-in-place draft snapshot lifecycle; immutable revisions, explicit late-overtime allocation, and persisted zero-confirmation audit belong to 27C. No production payroll, final tax/BPJS, bank transfer, finalization, or role UAT claim.
keputusan: four protected components are mandatory; mid-period effective assignment/catalog version applies to whole period; attendance allowance needs explicit accepted status and positive minutes and excludes trip/leave/holiday; zero quantity blocks without a matching employee-bound confirmation; overtime source is previous calendar month at the payment-period rate; employer contributions stay outside THP; gross-up stays post-TER.
next: PAYROLL-COMP-27C — immutable calculation revisions, explicit recalculate intent, Bendahara zero confirmation audit, late-overtime target-period selection and unique source allocation.
agy: not used — temporary direct-execution policy
```

## Delivered

- The resolver selects one deterministic assignment per component from versions intersecting the payroll period. It reports all missing mandatory codes. The repository loads the latest approved catalog version effective by period end.
- The provider registry allowlists three sources: paid minutes, validated attendance days, and approved overtime hours in the previous calendar month. Results carry status, unit, quantity, source period, IDs, cutoff/validation/approval time, and a reproducible hash bound to the source code and employee.
- Attendance days require an explicit accepted review and positive actual minutes; one valid date earns one full daily rate. Business trips, approved leave dates, and national/collective holidays are excluded.
- The calculator evaluates monthly paid-minute proration, protected position percentage against the prorated base, daily/hourly rates, fixed recurring monthly amounts, and named-component percentages. It detects cycles, unavailable sources, unit mismatch, missing source metadata, and unconfirmed zero. Formula trace carries bases, rates, quantities, versions, source metadata, and amounts.
- Gross-up remains a post-TER offset. Employer-paid contributions remain outside THP. Calculation outputs retain two-decimal precision.

## TDD evidence

- Resolver tests were first run red for overlapping effective assignments and out-of-period versions; they pass after period selection and mandatory completeness were implemented.
- Provider contract tests were added before the provider classes. Calculator tests were first run red for rate/percentage evaluation, unit mismatch, zero confirmation, and dependency cycles; they now pass.
- The integration fixture confirms the period end is passed into the version query and that payroll snapshots include formula trace and quantity source hashes.

## Deferred gates

- Do not run migration 27A as part of this handoff; it was not applied in the prior stage. Validate schema/migration on the authorized test database in the designated later stage.
- 27C must replace the current overwrite behavior with immutable calculation revisions. It must also persist zero confirmation actor/time and source binding, select a target period for late-approved overtime, and enforce one-time overtime allocation.
- 27D owns review/slip presentation. 27E owns database regression and role-valid browser UAT.
