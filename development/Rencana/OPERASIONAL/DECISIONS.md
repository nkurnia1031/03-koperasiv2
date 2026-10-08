# Keputusan Konfigurasi yang Wajib Disetujui

Dokumen ini sengaja tidak mengisi angka kebijakan. Nilai harus berasal dari keputusan tertulis,
disimpan dengan `effective_from`, version, actor, dan audit perubahan.

| Area | Keputusan | Pemilik | Status |
|---|---|---|---|
| Geofence | koordinat, radius, toleransi akurasi | HR/Operasional | TODO |
| Kalender | jam kerja, break, shift malam, hari libur | HR | TODO |
| Cuti/izin | jenis, jatah awal, carry, half-day | HR | TODO |
| Lembur | planned/actual, divisor, multiplier, rounding | HR/Bendahara | TODO |
| Dinas | allowance, advance, receipt, SPPD | Bendahara | TODO |
| Payroll | komponen, BPJS, PPh21, potongan jam, cutoff | HR/Bendahara | TODO |
| Akses | role, scope, auditor, masking, retention | Ketua/Admin | TODO |
| Rollout | feature flag, pilot location, rollback owner | Product/Engineering | TODO |

Payroll final tetap off sampai semua baris terkait payroll disetujui dan parallel run selesai.
