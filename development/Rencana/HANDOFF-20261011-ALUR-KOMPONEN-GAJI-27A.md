# Handoff — PAYROLL-COMP-27A

```text
task: PAYROLL-COMP-27A
status: PARTIAL saat handoff dibuat — implementasi/test unit lulus; migration/database belum dijalankan
current_status: DONE untuk implementasi dan persistence development. Handoff 27C kemudian menutup gap migration/database; UAT lintas-role tetap milik 27E. Status terkini ada di `27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md`.
scope: katalog komponen, formula terkendali, assignment per karyawan, approval maker-checker, versi efektif, audit
files_changed:
  - app/HRD/Modules/Payroll/Components/Assignment/Controllers/SalaryAssignmentController.php
  - app/HRD/Modules/Payroll/Components/Assignment/Repositories/SalaryAssignmentRepository.php
  - app/HRD/Modules/Payroll/Components/Assignment/Services/SalaryAssignmentService.php
  - app/HRD/Modules/Payroll/Components/Controllers/SalaryComponentController.php
  - app/HRD/Modules/Payroll/Components/Repositories/SalaryComponentRepository.php
  - app/HRD/Modules/Payroll/Components/Repositories/SalaryComponentChangeRepository.php
  - app/HRD/Modules/Payroll/Components/Services/SalaryComponentService.php
  - app/HRD/Modules/Payroll/Components/Services/SalaryComponentChangeApprovalHandler.php
  - app/HRD/Modules/Payroll/Components/Services/SalaryComponentChangeWorkflow.php
  - app/HRD/Modules/Workflow/Services/WorkflowServiceFactory.php
  - db/migrations/20261011010000_hr_payroll_component_proposals.php
  - development/tests/HRD/Payroll/Components/Assignment/SalaryAssignmentServiceTest.php
  - development/tests/HRD/Payroll/Components/SalaryComponentServiceTest.php
  - development/tests/HRD/Payroll/Components/SalaryComponentChangeApprovalHandlerTest.php
  - development/tests/HRD/Payroll/Components/SalaryComponentWorkflowContractTest.php
  - development/Rencana/27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md
  - development/Rencana/HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27A.md
diff_stat: perubahan tracked 9 file, 970 insertions/317 deletions; 6 file PHP dan 2 dokumen baru
tests: payroll 115 tests, 491 assertions, 1 skipped; workflow 5 tests, 41 assertions; PHP lint 11 file lulus; git diff --check lulus
graphify: query 27A dan path SalaryAssignmentRepository -> PayrollService -> EffectiveCompensationResolver; update sukses, 10143 nodes/17810 edges/752 communities. Ada satu peringatan syntax file tidak terkait: EmployeeDocumentService.php baris 313.
database: migration tidak diterapkan; belum ada scope database test yang dikonfirmasi; tidak mengklaim migration persistence atau UAT lintas-role
browser: tidak relevan untuk perubahan backend/schema ini; UAT lintas-role tetap pending
risiko: resolver/kalkulator saat ini membaca amount sebagai nominal dan belum mengevaluasi formula tarif jam/hari/persentase. Jangan apply migration atau mengaktifkan alur komponen sebelum 27B siap.
keputusan: empat kode wajib dan formula terlindungi; perubahan katalog/assignment hanya aktif setelah maker-checker; tanggal efektif dan versi dicatat; snapshot payroll lama tetap di luar perubahan 27A
next: 27B — resolver kompensasi, quantity providers tervalidasi, evaluator formula, mandatory completeness, dan trace hitung
agy: not used — temporary direct-execution policy
```

## Implemented

- Perubahan katalog, level, assignment, dan arsip menjadi proposal. Hasil baru dipakai setelah workflow Bendahara lalu Pimpinan menyetujui; pembuat proposal tidak dapat memutuskan pengajuannya sendiri.
- Formula dinamis dibatasi ke nominal tetap bulanan, tarif jam, tarif hari, dan persentase komponen bernama. Sumber kuantitas mengikuti allowlist yang disepakati; gross-up hanya untuk potongan dan default nonaktif.
- Katalog menyimpan versi efektif. Assignment menyimpan versi, proposal, pembuat, penyetuju, dan waktu persetujuan. Audit mencatat pengajuan dan keputusan.
- Migration menyiapkan empat komponen wajib, versi awal, workflow, serta konversi data lama tunjangan jabatan. Migration belum dijalankan.

## Belum termasuk 27A acceptance

- Validasi schema dan migration rollback/reapply pada database test.
- UAT browser lintas-role dan persistence nyata pada database.
- Integrasi formula dengan resolver/kalkulator payroll. Resolver yang ada belum menafsirkan formula baru; lanjutkan 27B sebelum migration ini diterapkan atau dipakai untuk kalkulasi.
- 27C–27E, termasuk snapshot recalculate, alokasi lembur, UI rincian/slip, dan UAT end-to-end.
