# 20C — Assignment komponen gaji per karyawan

## Hasil akhir

Admin dapat membuka satu karyawan dan mengatur seluruh kompensasinya dalam satu
transaksi yang jelas:

- gaji pokok, tunjangan jabatan, dan tunjangan transport dipilih melalui level;
- BPJS dan Jamsostek diisi sebagai nominal employee-specific dengan default yang
  dapat dipakai lalu diubah;
- komponen lain dapat ditambah sebanyak kebutuhan bisnis;
- tiga nominal yang paling sering dipakai ditampilkan sebagai quick choice, dengan
  pilihan `Nominal custom` tetap tersedia.

## Prerequisite dan depends_on

- `20A` kontrak schema dan `20B` master/endpoint selesai;
- employee aktif tersedia dan identity tetap dibaca dari `anggota` melalui `hr_employees`;
- `depends_on: [20B, 04-MASTER-KARYAWAN-DAN-ORGANISASI]`.

## Graphify dan konteks

```powershell
graphify query "hr_employees hr_employee_compensations employee options PayrollRepository assignment effective date" --budget 2600
graphify path "hr_employees" "hr_employee_compensations"
```

Baca employee repository/controller, payroll repository, transaction manager,
permission gate, dan test employee. Jangan mengubah calculator atau view.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Payroll/Components/Assignment/**`;
- migration `202609*_hr_salary_compensation_*`;
- `development/tests/HRD/Payroll/Components/Assignment*`;
- kontrak request/response assignment dalam `development/Rencana/20C-API.md`.

`forbidden_paths`: master `20B`, `PayrollCalculator.php`, `PayrollService.php`,
`PayrollController.php` existing bila tidak diperlukan, seluruh view/assets `20E`,
`Link.php`, layout, dan `.env`.

## Kontrak endpoint

- `GET HRD-Payroll-Employee-Compensation-Api?employee_id={id}` — assignment aktif,
  upcoming, level, default, dan tiga nominal umum yang boleh dilihat actor;
- `GET HRD-Payroll-Employee-Options-Api?q=` — employee aktif dengan pagination,
  tanpa password atau data sensitif yang tidak diperlukan;
- `POST HRD-Payroll-Employee-Compensation-CRUD` — replace/append assignment
  effective-dated secara atomic;
- `POST HRD-Payroll-Employee-Compensation-Archive` — membatalkan assignment masa depan,
  bukan menghapus histori payroll.

Semua response memakai `status`, `message`, `data`, `errors`. Mutasi memakai CSRF,
`hrd.payroll.component.assign`, audit, dan idempotency key/correlation bila tersedia.

## Aturan assignment

- Satu employee/component hanya memiliki satu row aktif untuk tanggal efektif yang
  sama. Overlap ditolak atau ditutup satu hari sebelum versi baru dalam transaksi.
- Untuk category `level`, `level_id` wajib dan `amount` disalin sebagai nominal efektif.
  Jika nominal level berubah, assignment lama tidak ikut berubah.
- Untuk BPJS/Jamsostek, `level_id` null dan amount wajib. Simpan treatment employee
  deduction/employer contribution secara eksplisit agar net pay tidak salah.
- Untuk `other`, component_id wajib, label berasal dari master, amount custom wajib,
  dan jumlah item tidak dibatasi oleh aplikasi.
- Preset tiga nominal hanya mempercepat pengisian. Query harus menghitung frekuensi
  dari assignment yang berwenang dan tidak memasukkan nominal invalid/arsip.
- `effective_from` wajib; perubahan payroll final atau period locked ditolak.

## Implementasi

1. Buat options query dengan pagination dan scope permission.
2. Buat service normalize payload per mode (`level`/`employee_amount`).
3. Simpan assignment dan audit dalam satu transaksi; gunakan early validation sebelum write.
4. Sediakan summary current/upcoming/history untuk konsumsi UI `20E`.
5. Tambahkan idempotency test, overlap test, rollback test, dan data masking test.

## Kegagalan dan keamanan

- Tolak employee nonaktif/tidak ditemukan, component arsip, level tidak cocok,
  amount non-numeric/negatif, tanggal overlap, dan actor tanpa permission.
- Jangan mengubah data `anggota`, password, role, atau identitas koperasi.
- Nominal employee lain hanya dikirim kepada actor berpermission sensitive.
- API tanpa CSRF mendapat 419; tanpa permission 403; konflik 409; field invalid 422.

## Verifikasi dan handoff

Jalankan lint, migration `up/down/up`, unit/service/endpoint test, query explain
untuk options dan top-three, lalu `graphify update .`. Handoff mencantumkan contoh
payload tanpa data pribadi, aturan masking, serta kontrak input yang dibutuhkan `20D`
dan field yang harus ditampilkan `20E`.

