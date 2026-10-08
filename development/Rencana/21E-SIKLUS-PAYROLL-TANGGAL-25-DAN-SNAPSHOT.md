# 21E — Siklus Payroll Tanggal 25 dan Snapshot

## Hasil akhir dan acceptance

Generator periode membuat tanggal 1 sampai akhir bulan sebelumnya, cutoff hari terakhir periode, dan payment date tanggal 25 bulan berjalan. Bila tanggal 25 weekend/libur, tanggal tetap 25 dan UI memberi peringatan. Setiap draft menyimpan policy, kompensasi, menit berbayar, overtime, dan klaim sebagai snapshot hash.

`depends_on`: `21B`, `21C`, `21D`, schema payroll. `owned_paths`: `PayrollCycleService`, `PayrollService`, snapshot schema/queries, cycle tests. Forbidden: perubahan finalisasi production, pembayaran bank, atau perubahan payroll historis.

## Graphify dan kontrak

```text
graphify query "payroll cycle previous calendar month payment date 25 snapshot input hash"
graphify path "PayrollCycleService" "hr_payroll_periods"
```

Route lama `HRD-Payroll-Period`, `HRD-Payroll-Calculate`, dan `HRD-Payroll-Policy` dipertahankan. Snapshot sekurang-kurangnya memuat policy ID, effective date, source, nominal, quantity, rate, cutoff, approval time, dan SHA-256 input.

## Implementasi dan keamanan

Gunakan tanggal server, validasi periode tidak overlap, dan transaksi saat calculate. Policy baru efektif sesuai tanggal tanpa mengubah snapshot lama. Net negatif boleh berada di draft dengan warning; finalisasi harus menolak sampai dikoreksi. Tidak ada status source yang diposting saat preview/calculate.

## Verifikasi dan handoff

Uji bulan pendek/panjang, tanggal 25 weekend, policy efektif baru, recalculate idempotent, hash berubah bila input berubah, net negatif, dan periode overlap. Handoff memuat hasil lint/PHPUnit, Graphify update, bukti UI, serta risiko operasional tanggal pembayaran.
