# Handoff 20D — Integrasi komponen ke payroll

## Status

`DONE` untuk tahap kalkulasi draft dan snapshot. Tahap berikutnya adalah `20E`.
AGY: not used — temporary direct-execution policy; scope kecil dan menyentuh
perhitungan payroll sehingga lebih efisien dikerjakan serta direview langsung.

## Perubahan

- `PayrollRepository::effectiveCompensations()` mengambil assignment aktif yang
  efektif pada awal periode, bersama metadata komponen dan level.
- `EffectiveCompensationResolver` mengubah assignment menjadi item payroll,
  menjaga fallback legacy per field, menentukan basis kekurangan jam, dan membuat
  payload snapshot yang deterministik.
- `PayrollCalculator` kini memisahkan earning, employee deduction, dan employer
  contribution. Employer contribution tidak masuk `gross`, `deductions`, atau
  `net`; detailnya diberi metadata `affects_net=false`.
- `PayrollService` menggunakan resolver, menyimpan `component_id`/`source_id`,
  metadata treatment, assignment snapshot, attendance, dan hash input.
- Recalculate draft tetap menghapus detail/snapshot draft lalu menulis ulang secara
  idempotent; payroll yang sudah terkunci tetap ditolak oleh guard yang ada.

## Formula trace

```text
gross = sum(employee_earning)
deductions = sum(employee_deduction)
         + BPJS Kesehatan policy jika tidak ada assignment kategori bpjs
         + JHT/JP policy jika tidak ada assignment kategori jamsostek
         + PPh21 policy jika aktif
         + shortage policy jika aktif
         + manual deductions
net = gross - deductions
employer_contributions = sum(employer_contribution)
```

Detail assignment menyimpan nominal efektif dan sumber. Snapshot memakai `start_date`
periode sebagai `as_of_date`, menyimpan `policy_id`, dan memiliki hash sumber sendiri;
`hr_payrolls.input_hash` tetap mencakup seluruh input payroll, policy, dan claim.
Perubahan master/assignment setelah payroll draft tidak mengubah input yang sudah dihitung.

## Verifikasi

- `php -l` untuk empat file PHP payroll dan test integrasi: lulus.
- Calculator lama dan baru, bucket employee/employer, fallback legacy, snapshot,
  dan recalculate idempotent: `9 tests, 48 assertions` pada test payroll fokus;
  lulus.
- Payroll claim database test: `1 test, 8 assertions`; lulus. Database `testing_db`
  lama otomatis memakai fallback legacy karena tabel komponen level belum tersedia.
- Development Phinx status: migration 20B dan 20C `up`; read-only smoke menemukan
  karyawan aktif dan tidak mengubah database.
- Full HRD suite tetap memiliki blocker lama di `testing_db`: permission migration
  20B/20C belum diterapkan. Sesuai keputusan user, testing database tidak disentuh;
  ini bukan blocker untuk development.
- Browser tidak dijalankan pada 20D karena tidak ada perubahan UI. Browser/UX wajib
  menjadi gate pada `20E` dengan `agent-browser` dan session scope komponen payroll.

## Kontrak untuk 20E

UI dapat membaca detail payroll dengan `source_type` `salary_compensation` atau
`legacy_compensation`, `component_id`, `source_id`, `metadata.category`,
`metadata.treatment`, dan `metadata.affects_net`. Employer contribution harus diberi
label sebagai kontribusi pemberi kerja, bukan potongan karyawan.

## Risiko dan rekomendasi

- Prorata assignment yang mulai di tengah periode belum didukung; jangan menyatakan
  nominal periode parsial akurat sebelum aturan prorata disepakati.
- Total employer contribution belum memiliki kolom ringkasan di `hr_payrolls`; UI
  20E cukup menampilkan detail disclosure, bukan menambah formula baru.
- Sebelum finalisasi production, policy BPJS/PPh21 dan mapping legacy harus direview
  Bendahara melalui UAT.

## Next task

Jalankan `development/Rencana/20E-UI-MANAGEMENT-KOMPONEN-GAJI.md`: buat halaman admin untuk
master/assignment, lalu uji browser bukan hanya visual tetapi juga alur sampai
submit, validasi, error, success, dan refresh data. Jangan mengubah formula payroll.
