# Handoff 20B — Master Komponen dan Level Gaji

```text
task: 20B
status: DONE
agy: not used — temporary direct-execution policy
```

## Hasil

- Migration `20260905010000_hr_salary_component_master` menambah metadata kategori,
  mode assignment, nominal default, dan tabel versioned `hr_salary_component_levels`.
- Komponen lama dinormalisasi tanpa memetakan diam-diam tunjangan lama menjadi
  tunjangan jabatan/transport.
- Seed idempotent menambahkan `position_allowance`, `transport_allowance`, `bpjs`,
  dan `jamsostek`.
- Permission `hrd.payroll.component.view` dan `.manage` tersedia untuk role yang
  sesuai. Bendahara hanya mendapat akses lihat.
- Service/repository/controller master tersedia dengan validasi, transaksi, audit,
  archive/restore, pencegahan overlap level, dan perlindungan histori payroll.
- Route HTML/JSON/mutasi terdaftar pada manifest payroll. Menu belum ditampilkan
  sampai view management dibuat pada tahap 20E agar tidak ada tautan mati.

## File berubah

- `db/migrations/20260905010000_hr_salary_component_master.php`
- `app/HRD/Modules/Payroll/Components/Repositories/SalaryComponentRepository.php`
- `app/HRD/Modules/Payroll/Components/Services/SalaryComponentService.php`
- `app/HRD/Modules/Payroll/Components/Controllers/SalaryComponentController.php`
- `app/HRD/Modules/Payroll/module.php`
- `development/tests/HRD/Payroll/Components/SalaryComponentServiceTest.php`
- `development/tests/HRD/Payroll/Components/SalaryComponentMasterContractTest.php`
- `development/Rencana/20B-MASTER-KOMPONEN-DAN-LEVEL-GAJI.md`

## Verifikasi

- `php -l` seluruh PHP 20B: lulus.
- Test 20B + payroll contract: **5 test, 19 assertion, lulus tanpa warning**.
- Kernel/integration contract terkait: **15 test, 286 assertion, lulus**.
- Migration development `up → down → up`: lulus.
- Status akhir development: migration `20260905010000` **up**.
- Full suite HRD: **104 lulus, 1 gagal** pada
  `PermissionManifestDatabaseTest` karena `testing_db` belum menjalankan migration
  20B. Database testing sengaja tidak disentuh sesuai keputusan kerja saat ini.
- Browser tidak dijalankan karena 20B tidak mengubah view; acceptance browser ada
  pada 20E/20F.

## Kontrak untuk tahap berikutnya

20C dapat memakai `hr_salary_components` dan `hr_salary_component_levels` untuk
assignment level maupun nominal per karyawan. Gunakan `assignment_mode`, jangan
menebak kategori dari nama komponen. Payroll lama tetap membaca legacy sampai
20D membuat adapter/snapshot eksplisit.

```text
next: 20C-ASSIGNMENT-KOMPONEN-PER-KARYAWAN.md
```
