# Handoff 20C — Assignment Komponen per Karyawan

```text
task: 20C
status: DONE
agy: not used — temporary direct-execution policy
```

## Hasil

- Migration `20260905020000_hr_salary_compensation_assignment` menambah `level_id`,
  `treatment`, dan metadata idempotensi pada `hr_employee_compensations`.
- Relasi level memakai foreign key `RESTRICT`; assignment lama tetap tersimpan.
- Permission `hrd.payroll.component.assign` diberikan kepada `super_admin` dan
  `payroll_admin`; tidak diberikan kepada bendahara.
- Repository menyediakan employee options terpaginasikan, ringkasan assignment,
  overlap locking, pemeriksaan periode payroll, dan top-three nominal per komponen.
- Service mendukung assignment level, nominal employee-specific, perlakuan
  `employee_deduction`, `employer_contribution`, `employee_earning`, mode append/
  replace, archive assignment mendatang, audit, dan idempotency.
- Controller menyediakan route API JSON tanpa password atau data identitas yang
  tidak dibutuhkan.

## File berubah

- `db/migrations/20260905020000_hr_salary_compensation_assignment.php`
- `app/HRD/Modules/Payroll/Components/Assignment/Repositories/SalaryAssignmentRepository.php`
- `app/HRD/Modules/Payroll/Components/Assignment/Services/SalaryAssignmentService.php`
- `app/HRD/Modules/Payroll/Components/Assignment/Controllers/SalaryAssignmentController.php`
- `app/HRD/Modules/Payroll/module.php`
- `development/tests/HRD/Payroll/Components/Assignment/SalaryAssignmentServiceTest.php`
- `development/tests/HRD/Payroll/Components/Assignment/SalaryAssignmentContractTest.php`
- `development/Rencana/20C-API.md`

## Kontrak untuk 20D

- Baca assignment dari `hr_employee_compensations`, bukan langsung dari master.
- Untuk category `level`, gunakan `level_id` hanya sebagai referensi dan gunakan
  `amount` assignment sebagai nominal efektif/snapshot.
- Bedakan `employee_deduction` dari `employer_contribution`; kontribusi employer
  tidak boleh mengurangi net pay karyawan.
- Assignment yang sudah masuk periode payroll non-draft/non-cancelled dianggap
  terkunci oleh service.
- Gunakan `idempotency_key` untuk retry request; payload berbeda dengan key sama
  harus ditolak.
- Jangan mengubah fallback legacy `hr_employees.base_salary`,
  `fixed_allowance`, atau `other_allowance` sampai adapter 20D selesai.

## Verifikasi

- `php -l` seluruh PHP 20C dan manifest: lulus.
- Test komponen, assignment, dan payroll contract: **9 test, 41 assertion, lulus
  tanpa warning**.
- Smoke controller dengan database development: options dan detail assignment
  mengembalikan envelope sukses; 5 karyawan aktif terbaca.
- Query explain employee options dan top-three preset berhasil. Query preset
  memakai `idx_hr_comp_preset_lookup`; options masih filesort karena data dev kecil.
- Migration development `up → down → up`: lulus; status akhir migration 20C up.
- Browser belum dijalankan karena belum ada view; UX browser dilakukan pada 20E/20F.
- Full suite HRD masih memiliki satu kegagalan lama pada
  `testing_db` yang belum menjalankan migration 20B/20C; database testing tidak
  disentuh sesuai keputusan kerja.

```text
next: 20D-INTEGRASI-KOMPONEN-KE-PAYROLL.md
```
