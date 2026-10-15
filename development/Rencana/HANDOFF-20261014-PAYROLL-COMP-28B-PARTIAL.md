# Handoff Payroll Component 28B — 2026-10-14

```text
task: 28B / GitHub issue #11
status: PARTIAL
scope: Katalog komponen gaji dan penetapan massal, status global komponen bawaan, validasi periode payroll, permission, UI, dan bukti UAT.
```

## Pemulihan sesi

Rencana 28A sudah selesai pada handoff sebelumnya dan tidak diulang. Pekerjaan ini dilanjutkan dari perubahan lokal 28B yang sudah ada di worktree; tidak ada `reset`, `checkout`, atau `clean`. Perubahan workbook lokal dan seluruh berkas `graphify-out/` tetap di luar scope perubahan fitur.

## Perubahan 28B yang dipertahankan

- Pengelolaan katalog komponen/level dan status global komponen bawaan beserta migration dan permission terkait.
- Penyegaran panel setelah aksi AJAX, termasuk pencegahan pengiriman ulang saat penyegaran baca gagal.
- Penggantian penetapan batch menutup setiap assignment lama satu kali pada tanggal pengganti paling awal, tanpa bergantung urutan item.
- Simpan katalog memakai idempotency key. Hash mengikat mode create/edit, ID yang diminta, tanggal efektif, kode, dan payload; replay yang cocok mengembalikan ID lama dan replay lintas operasi/payload ditolak.
- Regresi create-key yang dipakai sebagai edit gagal sebelum perbaikan dan lulus sesudahnya.

## Handoff minimum

```text
task: 28B / issue #11
status: PARTIAL
scope: Katalog dan assignment komponen payroll 28B; integrasi browser serta migration database belum terverifikasi.
files_changed:
  - app/Access/route-permission-matrix.php
  - app/HRD/Modules/Payroll/Components/Assignment/Controllers/SalaryAssignmentController.php
  - app/HRD/Modules/Payroll/Components/Assignment/Services/SalaryAssignmentService.php
  - app/HRD/Modules/Payroll/Components/Controllers/SalaryComponentController.php
  - app/HRD/Modules/Payroll/Components/Repositories/SalaryComponentRepository.php
  - app/HRD/Modules/Payroll/Components/Services/SalaryComponentService.php
  - app/HRD/Modules/Payroll/Repositories/PayrollRepository.php
  - app/HRD/Modules/Payroll/Services/EffectiveCompensationResolver.php
  - app/HRD/Modules/Payroll/Services/PayrollService.php
  - app/HRD/Modules/Payroll/module.php
  - assets/mine/kjppt-payroll-components.css
  - assets/mine/kjppt-payroll-components.js
  - views/Pages/HRD/Payroll/Components/Index.blade.php
  - development/Rencana/ACCESS/ROUTE-PERMISSION-MATRIX.md
  - development/tests/HRD/Payroll/Components/Assignment/SalaryAssignmentContractTest.php
  - development/tests/HRD/Payroll/Components/Assignment/SalaryAssignmentServiceTest.php
  - development/tests/HRD/Payroll/Components/SalaryComponentControllerValidationTest.php
  - development/tests/HRD/Payroll/Components/SalaryComponentMasterContractTest.php
  - development/tests/HRD/Payroll/Components/SalaryComponentServiceTest.php
  - development/tests/HRD/Payroll/EffectiveCompensationResolverTest.php
  - db/migrations/20261014010000_hr_payroll_component_global_status.php
  - development/scripts/migration/PreparePayrollComponent28BMigrationTestDatabase.php
  - development/tests/Migration/PayrollComponentGlobalStatusMigrationDatabaseTest.php
  - development/Rencana/HANDOFF-20261014-PAYROLL-COMP-28B-PARTIAL.md
tests: PASS — focused PHPUnit 45 tests / 227 assertions; PHP lint on changed PHP files; `node --check assets/mine/kjppt-payroll-components.js`; `git diff --check`. The guarded migration database test was not run because no local MySQL listener was available. No schema was created.
graphify: task query and focused create/edit idempotency query run; `graphify update .` completed. Update warned that `app/HRD/Modules/ESS/Services/EmployeeDocumentService.php` has a pre-existing parse issue at line 313 and may be partially extracted; the command completed successfully.
browser:
  precondition: persistent Admin state existed and was loaded through `development/scripts/browser/Use-AdminSession.ps1`; scope `kjppt-payroll-component-28b`.
  interaction: navigation to `HRD-Payroll-Components` attempted once.
  response: `net::ERR_CONNECTION_REFUSED`.
  feedback: site unavailable; no app form or mutation response was produced.
  state result: none; no business data was changed.
  persistence: not checked.
  negative path: not reached because the app could not be opened.
  screenshot: none.
risiko: Browser UAT and migration database integration are pending. Concurrent identical saves are protected from duplicate persistence by the unique key/transaction, but the losing simultaneous request may surface a database duplicate-key error instead of returning the saved ID.
keputusan: 28A remains complete; 28B remains open/partial. Do not mark issue #11 complete or proceed to 28C / issue #12 until the pending scoped evidence is collected.
next: start/verify local web and MySQL services; run the migration DB test only against its guarded disposable schema; then use the existing Admin browser state for the 28B scope and record real valid, invalid/denied, feedback, persistence, and state evidence. Re-check Git diff/ownership and update this handoff after UAT.
agy: not used — temporary direct-execution policy.
```
## Pointer kelanjutan — 2026-10-14

Catatan ini mempertahankan riwayat implementasi dan percobaan UAT 28B. Arahan `next` di atas sudah disupersede oleh permintaan pengguna untuk meneruskan semua tiket Spec 28 sebelum sesi UAT langsung. Gunakan `HANDOFF-20261014-PAYROLL-COMP-28B-28D-PARTIAL.md` sebagai titik lanjut terkini; #11–#13 tetap OPEN sampai checklist UAT masing-masing selesai.
