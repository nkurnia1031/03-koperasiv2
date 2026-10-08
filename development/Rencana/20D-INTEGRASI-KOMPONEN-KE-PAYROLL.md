# 20D — Integrasi komponen ke kalkulasi payroll

## Hasil akhir

Payroll draft memakai assignment komponen efektif sebagai input reproducible, memberi
rincian gaji pokok/tunjangan/BPJS/Jamsostek/lainnya, dan menyimpan snapshot. Payroll
lama tidak berubah ketika master atau assignment baru dibuat.

## Prerequisite dan depends_on

- `20B` master dan `20C` assignment lulus test backend;
- `development/Rencana/11-PAYROLL-DAN-SLIP-GAJI.md` tetap menjadi kontrak pipeline;
- `depends_on: [20B, 20C, 11-PAYROLL-DAN-SLIP-GAJI, 07-ABSENSI-DAN-JADWAL-KERJA]`.

## Graphify dan konteks

```powershell
graphify query "PayrollCalculator PayrollService hr_employee_compensations hr_payroll_input_snapshots bpjs pph21 attendance shortage" --budget 3000
graphify path "hr_employee_compensations" "hr_payroll_details"
```

Baca hanya `PayrollCalculator`, `PayrollService`, `PayrollRepository`, policy
service, payroll schema migration, dan payroll calculator/claim tests. Jangan
mengubah master/assignment controller atau view.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Payroll/Services/PayrollCalculator.php`;
- `app/HRD/Modules/Payroll/Services/PayrollService.php`;
- `app/HRD/Modules/Payroll/Repositories/PayrollRepository.php`;
- `development/tests/HRD/Payroll/ComponentPayroll*` dan golden calculation test;
- migration payroll integration jika kolom snapshot/detail benar-benar dibutuhkan.

`forbidden_paths`: `20B`, `20C`, UI, `Link.php`, policy tax source, attendance,
leave, overtime, business-trip, dan file produksi.

## Kontrak calculation

1. Ambil assignment yang aktif pada tanggal/periode payroll dengan effective date.
2. Snapshot daftar component, level_id, amount, treatment, source version/hash,
   dan policy id sebelum menghitung.
3. Komponen level masuk earning sesuai `type`; BPJS/Jamsostek employee share masuk
   deduction hanya jika treatment menyatakannya; employer share tidak mengurangi net pay.
4. Komponen `other` mengikuti taxable/type dari catalog, bukan nama hardcode.
5. Jalankan policy BPJS/PPh21/shortage yang sudah ada hanya sekali. Jangan menghitung
   BPJS dua kali jika policy dan assignment sama-sama aktif; keputusan sumber harus
   eksplisit dan diuji.
6. Simpan `hr_payroll_details` dengan `component_id`, `source_type`, amount signed,
   description, serta metadata snapshot aman. `input_hash` mencakup assignment dan policy.
7. Recalculate draft dengan input sama menghasilkan hash/detail sama tanpa duplikasi.
8. Payroll review/final yang terkunci tidak membaca master terbaru dan tidak dihapus.

## Perubahan backward-compatible

- Tetap dukung input legacy `base_salary`, `fixed_allowance`, dan `other_allowance`
  selama mapping belum disetujui. Tandai sebagai `legacy_compensation` di snapshot.
- Jangan otomatis mengubah `fixed_allowance` menjadi tunjangan jabatan atau transport.
- Jika assignment baru belum tersedia, gunakan fallback yang disepakati `20A` dan
  tampilkan status data belum lengkap pada draft; jangan mengarang nominal.

## Implementasi dan keamanan

- Pisahkan resolver assignment dari calculator bila dipakai pada lebih dari satu flow;
  jangan membuat framework payroll baru.
- Gunakan fixed clock/policy fixture untuk golden test.
- Validasi total `gross - deductions = net`, pembulatan, treatment employer, dan
  source hash. Error formula tidak boleh menghasilkan HTTP 200 sukses.
- Audit mencatat versi komponen/policy dan actor, bukan menyalin breakdown ke log publik.

## Verifikasi dan handoff

Jalankan lint, golden calculation, legacy compatibility, duplicate prevention,
taxable/non-taxable, employee/employer treatment, locked payroll, concurrency,
endpoint regression, dan full payroll test. Jalankan `graphify update .`.

Handoff menyertakan formula trace, keputusan sumber BPJS/Jamsostek, hasil hash
recalculate, dan gap yang masih menghalangi finalisasi production.

## Keputusan implementasi tahap ini

- Assignment efektif dibaca pada `start_date` periode payroll. Assignment yang
  mulai setelah tanggal tersebut tidak diterapkan penuh ke periode berjalan karena
  prorata belum menjadi bagian kontrak payroll.
- Assignment baru menjadi sumber utama per baris komponen. Jika `base_salary`
  belum ditetapkan, payroll memakai `hr_employees.base_salary`; nilai lama
  `fixed_allowance` dan `other_allowance` tetap fallback masing-masing, bukan
  dipetakan diam-diam menjadi jabatan atau transport.
- Komponen `other` baru tidak menghapus fallback allowance lama. Assignment dengan
  code legacy yang sama hanya menggantikan fallback untuk code tersebut.
- Assignment kategori `bpjs` mengambil precedence atas policy BPJS Kesehatan,
  sedangkan assignment `jamsostek` mengambil precedence atas policy JHT/JP,
  agar nominal employee tidak terpotong dua kali. Keduanya diperlakukan eksplisit
  melalui `treatment` assignment; employer contribution masuk detail disclosure
  dan tidak mengurangi net pay.
- `employer_contributions` tersedia pada hasil calculator dan metadata detail;
  kolom total payroll tersendiri ditunda sampai kebutuhan slip/reporting disepakati.
- Database lama yang belum memiliki tabel/kolom 20B/20C jatuh kembali ke legacy
  compensation tanpa membocorkan exception schema. Error database lain tetap
  diteruskan agar tidak tertutup sebagai fallback palsu.
