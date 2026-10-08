# Handoff 20A — Audit komponen gaji

Tanggal audit: 2026-09-05  
Status: `PARTIAL — kontrak source selesai, introspeksi database tertunda`

## Tujuan yang tercapai

Audit source payroll dan kontrak data sudah selesai. Tidak ada kode produksi,
migration, atau data database yang diubah pada tahap ini.

## Temuan source yang terverifikasi

### Schema payroll saat ini

- `hr_salary_components` sudah tersedia dengan `code`, `name`, `type`, `taxable`,
  `is_fixed`, `active`, dan `deleted_at`. Seed saat ini hanya mengenal
  `base_salary`, `fixed_allowance`, dan `other_allowance`.
- `hr_employee_compensations` sudah tersedia dengan `employee_id`, `component_id`,
  `amount`, `formula_key`, `effective_from`, `effective_until`, dan `status`.
  Belum ada `level_id`, treatment employee/employer, atau constraint unik untuk
  mencegah overlap assignment.
- `hr_employees` masih menyimpan `base_salary`, `fixed_allowance`, dan
  `other_allowance` sebagai kolom legacy. Nomor BPJS Kesehatan dan BPJS
  Ketenagakerjaan juga tersedia sebagai identitas, bukan nominal komponen.
- `hr_payroll_details` sudah memiliki `component_id`, `source_type`, `amount`, dan
  `metadata`; `hr_payroll_input_snapshots` sudah menyediakan jejak input/hash.
- Foreign key kompensasi dan payroll menggunakan `ON DELETE RESTRICT`.

### Alur kalkulasi saat ini

- `PayrollRepository::employees()` mengambil tiga kolom kompensasi legacy dari
  `hr_employees`.
- `PayrollCalculator` menghitung gaji pokok/tunjangan legacy, BPJS dari policy,
  PPh21 dari policy, dan potongan kekurangan jam.
- `PayrollService` belum membaca `hr_employee_compensations` sebagai sumber utama.
  Ini adalah dependency penting untuk `20D`; jangan menambahkan integration
  secara diam-diam pada tahap master atau assignment.

## Gap terhadap brief

1. Belum ada level dan nominal bertanggal efektif untuk gaji pokok, tunjangan jabatan,
   dan tunjangan transport.
2. Belum ada assignment level ke karyawan.
3. BPJS/Jamsostek belum menjadi nominal per karyawan yang terpisah dari policy rate.
4. Belum ada sumber tiga nominal paling sering digunakan.
5. Komponen `lainnya` belum memiliki katalog extensible yang dapat dibuat admin.
6. Belum ada perlakuan eksplisit employee deduction versus employer contribution.

## Keputusan kontrak untuk tahap berikutnya

- Pertahankan tabel komponen dan kompensasi yang ada; extend secara backward-compatible,
  jangan membuat tabel duplikat.
- Gunakan category `base_salary`, `position_allowance`, `transport_allowance`,
  `bpjs`, `jamsostek`, dan `other`.
- Level hanya untuk tiga category pertama. Assignment menyimpan nominal efektif agar
  perubahan master tidak mengubah histori.
- BPJS/Jamsostek memakai nominal employee-specific; default dan tiga quick choice
  hanya membantu input, bukan membatasi custom amount.
- Mapping `fixed_allowance` dan `other_allowance` legacy harus menunggu keputusan UAT;
  jangan otomatis dianggap tunjangan jabatan atau transport.
- Policy bertanggal efektif tetap menjadi sumber tarif pajak/BPJS; assignment tidak
  boleh menghitung tarif ulang atau menyebabkan double calculation.

## Verifikasi yang dijalankan

```text
graphify query: lulus, menemukan Payroll, schema, calculator, repository, dan test terkait
phinx status -e development: hanya menampilkan header, tidak ada daftar migration
PHP read-only DB probe: config termuat, tetapi koneksi tidak selesai
netstat :3306: tidak ada listener MySQL pada saat audit
```

Karena MySQL lokal tidak aktif, jumlah row dan schema aktual database belum dapat
diverifikasi. Agent `20B` wajib mengulangi pemeriksaan sebelum membuat migration.

## Risiko dan blocker

- Jangan melanjutkan migration `20B` terhadap database yang belum dapat diakses.
- Definisi bisnis “Jamsostek” serta porsi employee/employer harus dikonfirmasi sebelum
  payroll final atau laporan biaya perusahaan diaktifkan.
- Tidak ada browser test pada 20A karena belum ada route/view/action yang berubah.
  Browser UX wajib dilakukan pada `20E` dan regresi `20F` dengan `agent-browser`.

## Handoff berikutnya

`20B-MASTER-KOMPONEN-DAN-LEVEL-GAJI.md` dapat mulai dari kontrak di atas, tetapi harus
menyatakan hasil introspeksi database dan collision check migration sebelum menulis.
Setelah `20B` lulus, lanjutkan `20C`.

`agy: not used — temporary direct-execution policy`.

