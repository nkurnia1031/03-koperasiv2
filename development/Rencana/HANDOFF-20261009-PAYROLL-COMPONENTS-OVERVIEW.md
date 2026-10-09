# Handoff — Ringkasan Komponen Gaji

```text
task: PAYROLL-COMPONENTS-OVERVIEW-20261009
status: PARTIAL
scope: Halaman Komponen Gaji, read model ringkasan karyawan, permission route, dan verifikasi lokal. Database deployment lokal dipakai hanya melalui aplikasi; testing_db dan production tidak digunakan.
files_changed:
  - app/Access/route-permission-matrix.php
  - app/HRD/Modules/Payroll/Components/Assignment/Controllers/SalaryAssignmentController.php
  - app/HRD/Modules/Payroll/Components/Assignment/Repositories/SalaryAssignmentRepository.php
  - app/HRD/Modules/Payroll/Components/Assignment/Services/SalaryAssignmentService.php
  - app/HRD/Modules/Payroll/Components/Controllers/SalaryComponentController.php
  - app/HRD/Modules/Payroll/module.php
  - assets/mine/kjppt-payroll-components.css
  - assets/mine/kjppt-payroll-components.js
  - development/Rencana/ACCESS/ROUTE-PERMISSION-MATRIX.md
  - development/tests/HRD/Payroll/Components/Assignment/SalaryAssignmentContractTest.php
  - development/tests/HRD/Payroll/Components/Assignment/SalaryAssignmentServiceTest.php
  - views/Pages/HRD/Payroll/Components/Index.blade.php
  - development/Rencana/HANDOFF-20261009-PAYROLL-COMPONENTS-OVERVIEW.md
diff_stat: Scoped code diff before this handoff: 12 files changed, 1284 insertions, 266 deletions. Route catalog regeneration reindexed later entries after adding two routes.
tests: PASS — PHPUnit assignment service/contract 10 tests, 75 assertions; PHP lint on 8 scoped PHP files; node --check on payroll component JS; git diff --check. Windows printed LF-to-CRLF notices only.
graphify: Query `HRIS payroll component assignment overview API access permissions employee compensation save archive effective assignments pagination`; update PASS: 9777 nodes, 16942 edges, 742 communities. Existing parser warning: EmployeeDocumentService.php line 313; labels changed and were not regenerated.
browser: Scope `kjppt-payroll-components-overview`; local deployment `http://localhost/2024/panel.koperasi-ppt.com`; admin session reused via Use-AdminSession.ps1 and unauthenticated check used a separate session. Laragon was stopped initially and started for verification.
  precondition: Admin can open HRD-Karyawan-Komponen-Gaji. No-login browser context has no session.
  interaction: Open overview, inspect both API aliases, query search/offset/invalid limit, save a marked future assignment on synthetic employee fixture, refresh, reopen editor, archive through the official endpoint, refresh again.
  response: Both overview aliases return GET 200 JSON for Admin and 401 with `data: null` without login. UAT search returns total 7; offset 25 returns an empty page because local data has only 8 active employees; no-match returns total 0; limit 26 returns 422. Mocked service tests cover a 26-employee result split at offset 25.
  feedback: A save on 2026-10-10 was rejected with 409 because that date overlaps a payroll period that is processed or locked; API read confirmed no assignment was created. The isolated retry on 2099-01-01 returned POST 200 and the UI showed the save success message.
  state result: The future test assignment did not appear in today's employee overview. The editor displayed the saved assignment after refresh. Official archive returned POST 200.
  persistence: After the final refresh, assignment detail showed the test row as `cancelled`; today's overview still excluded it. No payroll calculation, snapshot update, or finalization was run.
  negative path: Unauthenticated requests, an over-limit page size, no-match search, and the locked-period date were verified.
  keyboard: Tab reached the skip link with `:focus-visible` true and a 2px solid outline.
  screenshot: Previously captured `development/tests/browser/artifacts/payroll-components-overview-desktop.png` and `development/tests/browser/artifacts/payroll-components-overview-390.png`; both files exist. Prior browser checks verified desktop 1440x1000 and mobile 390x844 without horizontal overflow.
risk: The local test assignment remains as a cancelled history/audit record by design; it was not deleted. Browser automation's `fill` did not retain a date input value, so the date was set through DOM in the browser before the regular Save button action. No final payroll data was touched.
decision: Assignment overview shows only active items effective today. Catalog and TER remain secondary tabs. Overall HRIS/UAT status remains PARTIAL.
next: Continue outstanding role-valid HRIS UAT from HANDOFF-20261009-UAT-COMPLETE-EMPLOYEE.md; do not treat this page verification as completion of cross-role UAT.
agy: not used — temporary direct-execution policy.
```

## Ringkasan hasil

Daftar per karyawan memuat empat kelompok komponen, pencarian, dan pagination; halaman Katalog dan TER tetap terpisah. Kedua alias API terjaga permission-nya, editor memuat ulang daftar setelah simpan, dan test assignment sudah diarsipkan tanpa menghapus histori.

Verifikasi ini hanya membuktikan halaman Komponen Gaji pada deployment lokal. UAT lintas-role lain tetap tertunda sesuai handoff fixture karyawan.
