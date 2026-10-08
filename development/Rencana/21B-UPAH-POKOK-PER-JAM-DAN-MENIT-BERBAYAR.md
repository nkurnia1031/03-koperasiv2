# 21B — Upah Pokok per Jam dan Menit Berbayar

## Hasil akhir dan acceptance

Gaji pokok tetap disimpan sebagai nominal bulanan tetapi dihitung dengan tarif `monthly / 160`. Target default adalah 9.600 menit (`480 × 5 × 4`); menit aktual dibatasi target. Gaji pokok tidak pernah melebihi nominal bulanannya. Tunjangan jabatan/transport tetap monthly; komponen `overtime_rate` adalah employee amount berbasis hourly dan tidak masuk gross reguler.

`depends_on`: `21A`, `20D`, migration komponen gaji. `owned_paths`: `PaidMinutesResolver`, `PayrollCalculator`, `EffectiveCompensationResolver`, repository komponen/assignment/payroll, migration `calculation_basis`, dan unit test payroll. Forbidden: UI koperasi, attendance capture, formula PPh/BPJS di luar policy, dan payroll finalization.

## Graphify dan konteks

```text
graphify query "PayrollCalculator base_salary calculation_basis paid_minutes hourly rate 160"
graphify path "EffectiveCompensationResolver" "hr_payroll_details"
```

Baca calculator, resolver kompensasi, policy, schema komponen/detail, dan test payroll saja.

## Kontrak formula

```text
standard_daily_minutes = 480
standard_weekly_days = 5
standard_weeks_per_month = 4
standard_month_minutes = 9600
hourly_rate = monthly_base_salary / 160
base_salary_earned = hourly_rate * paid_minutes / 60
```

`paid_minutes` berasal dari resolver sumber, dibulatkan konsisten, dan dibatasi target. Detail menyimpan quantity jam, rate, calculation basis, source, dan metadata snapshot. Kekurangan jam mengurangi earning pokok; jangan membuat deduction shortage tambahan pada mode hourly.

## Implementasi, keamanan, verifikasi

Normalisasi policy wajib memberi default hourly aktif dan basis 160. Backward compatibility untuk assignment tanpa `calculation_basis` berarti monthly. Nilai negatif dianggap nol; angka/tanggal malformed ditolak. Uji setengah bulan, lebih dari 9.600 menit, nol menit, tarif desimal, tunjangan monthly, overtime rate tidak dihitung ganda, dan net negatif sebagai warning draft. Handoff menyertakan diff stat, hasil PHPUnit, serta catatan pembulatan.
