# Payroll dan Slip Gaji

> Status: **fondasi payroll draft selesai (8 Agustus 2026)**. Komponen, policy versioned,
> periode, payroll/detail/snapshot, kalkulator draft, endpoint, dan UI review tersedia.
> Finalisasi, BPJS/PPh21, input lembur/cuti/dinas yang sudah disetujui, slip PDF, dan transfer
> tetap dinonaktifkan sampai kebijakan produksi disetujui pada UAT.

`depends_on: [07-ABSENSI-DAN-JADWAL-KERJA, 08-CUTI-DAN-IZIN, 09-LEMBUR, 10-PERJALANAN-DINAS-DAN-SETTLEMENT]`

## Hasil akhir

Payroll dapat membuat periode, mengambil snapshot input yang telah disetujui, menghitung pendapatan/potongan secara reproducible, direview, difinalkan, dan menghasilkan slip gaji PDF. Tidak ada transfer bank otomatis pada versi pertama.

## Graphify dan konteks

```powershell
graphify query "simpanan pinjaman rekening export PDF Excel transaction audit pola financial calculation" --budget 4000
graphify path "Rekening" ".exportXKSX()"
```

Baca contract output Attendance/Leave/Overtime/BusinessTrip, rekening identity, export/cetak, DB transaction, dan audit. Jangan memakai saldo simpanan koperasi sebagai tabel payroll; pinjaman koperasi hanya lewat adapter read-only terotorisasi bila disetujui UAT.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Payroll/**`
- `views/Pages/HRD/Payroll/**`
- `tests/HRD/Payroll/**`
- `upload/hrd/payroll/.gitignore` bila slip disimpan
- migration `20260810090000`–`20260810099999`

`forbidden_paths`: Simpanan/Rekening/controller keuangan lama, modul sumber payroll, route/layout pusat.

## Schema

- `hr_salary_components`: code, name, type (`earning`,`deduction`), taxable, fixed/variable, active/deleted_at.
- `hr_employee_compensations`: employee_id, component_id, amount/formula key, effective_from/until, status.
- `hr_payroll_policies`: code, version, effective_from/until, config JSON tervalidasi, locked_at.
- `hr_payroll_periods`: code, start/end, attendance_cutoff, payment_date, status (`draft`,`calculating`,`review`,`final`,`cancelled`), policy_id, version.
- `hr_payrolls`: period_id, employee_id, gross, deductions, net, status, input_hash, calculated/finalized timestamps; unik period/employee.
- `hr_payroll_details`: payroll_id, component_id nullable, source_type/id nullable, description, quantity/rate nullable, amount signed, metadata snapshot aman.
- `hr_payroll_input_snapshots`: payroll_id, source, payload aman, source_version/hash, captured_at.
- `hr_payroll_adjustments`: employee_id, target_period, component, amount signed, reason, reference payroll nullable, approved_by/at.
- `hr_payslips`: payroll_id unik, file_path, file_hash, generated_at, version.
- `hr_loans` dan `hr_cash_advances` hanya bila brief dikonfirmasi: principal, schedule, balance, status; jangan menduplikasi pinjaman koperasi tanpa adapter keputusan UAT.

## Calculation pipeline

Gunakan pipeline eksplisit:

1. Validasi period/cutoff dan assignment aktif.
2. Ambil compensation bertanggal efektif.
3. Snapshot attendance, approved overtime, paid/unpaid leave, verified trip claim, adjustment, dan adapter potongan yang diaktifkan.
4. Hitung earning/deduction melalui calculator kecil per komponen.
5. Terapkan BPJS/PPh21 dari policy versioned yang disetujui client; jangan menanam angka regulasi di kode.
6. Rekonsiliasi `gross - deductions = net`, simpan hash input, masuk review.
7. Finalisasi dalam transaction dan kunci snapshot/detail; generate slip versioned.

Recalculation draft boleh mengganti hasil draft secara idempotent. Payroll final tidak diedit; koreksi menjadi adjustment periode berikut atau reversal berotorisasi.

## Endpoint, UI, permission

- Kelola component/policy/compensation, create/calculate/review/finalize period, employee breakdown, regenerate draft, download slip.
- Permission terpisah: `hrd.payroll.prepare`, `hrd.payroll.review`, `hrd.payroll.finalize`, `hrd.payroll.policy.manage`, `hrd.payroll.self`, `hrd.payroll.sensitive`.
- Segregation: preparer tidak otomatis finalizer; finalisasi meminta konfirmasi jumlah employee/gross/deduction/net.
- Slip: identitas KJPPT, nama/NIK/periode, earning, deduction, take-home pay, hash/reference, tanpa menampilkan data sensitif yang tidak perlu.
- Route memakai prefix `HRD-Payroll-*`. Event: `hr.payroll.calculated`, `hr.payroll.finalized`, `hr.payroll.adjustment.created`, dan `hr.payslip.generated`; payload event tidak memuat breakdown gaji.

## Langkah implementasi

1. Buat migration component/policy/compensation, lalu period/payroll/detail/snapshot/adjustment/slip.
2. Implementasikan calculator kecil per sumber dan orchestrator pipeline dengan fixed clock/policy fixture.
3. Tambahkan source adapter read-only untuk setiap modul dan idempotency/input hash.
4. Implementasikan review/finalize policy, transaction lock, audit, dan slip generator.
5. Buat manifest dan UI setelah golden calculation test lulus; feature flag payroll final default mati.

## Kegagalan dan keamanan

- Tolak period overlap, policy belum disetujui, input sumber belum locked/approved, source duplicate, net invalid menurut policy, dan finalisasi ulang.
- Seluruh list/detail payroll wajib scope permission; log/audit menyensor nilai bila viewer tidak punya sensitive permission.
- File slip lewat endpoint berizin dan tidak dapat ditebak.
- Jangan memanggil bank, WhatsApp, atau layanan pajak eksternal.

## Acceptance criteria

- Formula contoh brief menghasilkan earning/deduction/net yang dapat ditelusuri per detail.
- Lembur belum approved dan trip belum verified tidak masuk payroll.
- Recalculate input sama menghasilkan hash/hasil sama tanpa detail ganda.
- Policy baru tidak mengubah payroll lama; final tidak dapat diedit/hapus.
- Slip employee lain tidak dapat diakses; auditor read-only dapat melihat sesuai masking.
- Test mencakup attendance kurang, unpaid leave, overtime, claim, BPJS/PPh fixture, loan adapter off, concurrency finalization.

## Verifikasi dan handoff

Jalankan migration `up/down/up`, unit/golden calculation test, endpoint/authorization/finalization test, validasi PDF, lint, dan `graphify update .`. Handoff menyertakan formula trace, policy fixture yang jelas bukan kebijakan produksi, serta checklist data/kebijakan yang memblokir aktivasi payroll nyata.
