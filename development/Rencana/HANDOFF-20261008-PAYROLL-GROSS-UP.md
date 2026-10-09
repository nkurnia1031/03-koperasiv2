# Handoff — Payroll Gross-up Komponen

```text
task: PAYROLL-GROSS-UP-20261008
status: PARTIAL
scope: Implementasi gross-up pada deployment lokal development; database testing_db tidak digunakan.
browser_scope: kjppt-payroll-gross-up-component-local
files_changed:
  - app/HRD/Modules/Payroll/Components/Assignment/Repositories/SalaryAssignmentRepository.php
  - app/HRD/Modules/Payroll/Components/Repositories/SalaryComponentRepository.php
  - app/HRD/Modules/Payroll/Components/Services/SalaryComponentService.php
  - app/HRD/Modules/Payroll/Repositories/PayrollRepository.php
  - app/HRD/Modules/Payroll/Services/EffectiveCompensationResolver.php
  - app/HRD/Modules/Payroll/Services/PayrollCalculator.php
  - app/HRD/Modules/Payroll/Services/PayrollService.php
  - assets/mine/kjppt-payroll-components.js
  - db/migrations/20261008030000_hr_salary_component_gross_up.php
  - views/Pages/HRD/Payroll/Components/Index.blade.php
  - development/tests/HRD/Payroll/ComponentPayrollIntegrationTest.php
  - development/tests/HRD/Payroll/Components/SalaryComponentServiceTest.php
  - development/tests/HRD/Payroll/PayrollCalculatorTest.php
  - development/test-results/payroll-gross-up/desktop.png
  - development/test-results/payroll-gross-up/mobile-390x844.png
diff_stat: 12 tracked code/test/view files, +301/-29; plus 1 migration and this handoff. Graphify generated files are separate.
tests: PASS — 18 tests, 78 assertions; PHP lint, Node syntax, and git diff --check pass.
database: Full backup verified outside web root; migration 20261008030000 applied to local development. Migration up/down/up was not run against a shared database.
graphify: Query `include_in_gross_up salary component master assignment snapshot payroll calculator PPh21 BPJS final payslip`; update succeeded at 9729 nodes, 16813 edges, 749 communities. Update reported a pre-existing parse warning in app/HRD/Modules/ESS/Services/EmployeeDocumentService.php:313.
browser:
  precondition: Admin session loaded from the saved browser state; local HRD Komponen Gaji route opened.
  interaction: Created marked E2E deduction, saved and edited the Gross-up flag from on to off and back on, refreshed, then archived the marked component.
  response: Master create/update/archive requests were POST 200; component CRUD response Content-Type was application/json; page route returned successfully.
  feedback: Empty required fields showed “Bagian ini wajib diisi” and did not send a request. Successful saves closed the modal and updated the catalog row.
  state_result: Gross-up column showed Ya/Tidak as toggled; the archived E2E component disappeared from the active catalog.
  persistence: Gross-up=Ya remained after route refresh before the component was archived.
  negative_path: Empty required fields blocked submission; no payroll or employee data was changed.
  responsive_keyboard: 390×844 had no document horizontal overflow; modal focus moved from its close button to Kode with Tab; Escape closed the modal.
  screenshot: development/test-results/payroll-gross-up/desktop.png; development/test-results/payroll-gross-up/mobile-390x844.png.
risks: Gross-up is an offset added after the existing TER calculation to preserve take-home; it is not an iterative statutory tax-allowance calculation. Final payroll remains disabled. The old cross-role HRIS UAT remains pending.
decisions: Gross-up sums master-marked employee deductions, policy-generated employee BPJS/Jamsostek deductions, and PPh21 TER automatically. Employer contributions are excluded because they do not reduce employee take-home. Unmarked employee deductions still reduce net.
next: Continue the deferred cross-role HRIS UAT and any payroll tax/business review before treating the wider handoff as complete.
agy: not used — temporary direct-execution policy.
```
