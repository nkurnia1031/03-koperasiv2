# 21D — Lembur dan Klaim Dinas Periode Berikutnya

## Hasil akhir dan acceptance

Lembur approved pada bulan kerja M dibayar di payroll berikutnya. Tarifnya berasal dari assignment `overtime_rate` per karyawan dengan basis hourly. Klaim dinas hanya dibayar jika settlement `verified`, nominal payable positif, dan verifikasi terjadi sebelum cutoff. Data yang terlambat menunggu periode selanjutnya.

`depends_on`: `21B`, `21C`, `09-LEMBUR`, `10-PERJALANAN-DINAS-DAN-SETTLEMENT`. `owned_paths`: adapter payroll overtime/claim, `PayrollService`, detail/snapshot tests. Forbidden: mengubah workflow approval, menandai source posted ketika draft dihitung, atau menghapus sumber transaksi.

## Graphify dan kontrak

```text
graphify query "approved overtime verified trip claim payroll cutoff next period"
graphify path "PayrollService" "OvertimePayrollSyncService"
```

`getApprovedForPeriod(from,to,cutoff)` mengambil overtime approved dengan waktu submit/approval <= cutoff. `getVerifiedForPayroll(from,to,cutoff)` mengambil settlement verified berdasarkan tanggal selesai trip dan waktu verified. Detail payroll menyimpan source ID, quantity jam, rate, nominal, dan snapshot input.

## Implementasi dan keamanan

Filter per employee, gunakan transaction, hash input, dan pastikan hitung ulang tidak menggandakan detail. Jika overtime approved tidak memiliki rate karyawan, tolak draft dengan pesan yang dapat ditindaklanjuti. Status sumber tetap approved/verified sampai finalisasi sah. Jangan gunakan divisor 173 atau nominal kalkulasi lama sebagai nominal final bila rate employee hourly tersedia.

## Verifikasi dan handoff

Uji approved sebelum/sesudah cutoff, pending/rejected, dua kali hitung, rate berbeda antar karyawan, trip settlement verified, payable nol, dan periode berikutnya. Catat Graphify, test, status HTTP jika ada, data fixture, risiko, dan rekomendasi 21E.
