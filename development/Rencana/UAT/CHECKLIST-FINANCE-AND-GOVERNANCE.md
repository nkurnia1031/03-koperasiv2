# Checklist Finance, Governance, dan Audit

| ID | Skenario | Hasil yang diharapkan | Status | Bukti/owner |
|---|---|---|---|---|
| FIN-01 | Simpanan: filter, detail, export | angka dan file dapat direkonsiliasi | TODO | |
| FIN-02 | Umroh: arsip paket/jadwal | histori tetap terbaca, transaksi baru tidak memakai arsip | TODO | |
| FIN-03 | Tabungan Umroh dibatalkan | saldo mengikuti mekanisme refund/dana diendapkan; record tidak dihapus | TODO | |
| FIN-04 | Dinas: settlement payable/refundable | total sesuai receipt dan approval | TODO | |
| FIN-05 | Payroll draft/recalculate | snapshot dan policy version tersimpan | PASS controlled UAT | `99-payroll-admin-1440.png`, `99-payroll-admin-390.png`, `99-payroll-admin-calculated-1440.png`; period overlap ditolak |
| FIN-05A | Master komponen gaji dan level efektif | Admin dapat mengelola gaji pokok/jabatan/transport serta periode efektif tanpa overlap | PASS controlled local UAT | `20F`; browser `kjppt-20f-payroll-components-20f` |
| FIN-05B | Assignment komponen per karyawan | level, BPJS/Jamsostek, preset, dan nominal custom tersimpan dengan audit serta tetap ada setelah reload | PASS controlled local UAT | `20F`; browser `kjppt-20f-payroll-components-20f` |
| FIN-05C | Dampak komponen pada payroll | gross, deduction, employer share, pajak, potongan jam, snapshot, dan net pay disetujui bisnis | BLOCKED | policy dan parallel run belum ditandatangani |
| FIN-06 | Payroll final | disabled sebelum sign-off; tidak ada transfer bank langsung | BLOCKED | kebijakan belum disetujui |
| FIN-07 | PPh21/BPJS/potongan jam | konfigurasi bertanggal efektif; formula disetujui | BLOCKED | policy UAT belum ada |
| FIN-08 | Audit dan masking | password/token/data sensitif tidak muncul | PASS unit sebagian | |
| FIN-09 | Auditor read-only | export sesuai scope, mutasi ditolak | TODO | |
| FIN-10 | Dashboard HRD dan laporan absensi | ringkasan dapat direkonsiliasi dengan fixture; filter invalid ditolak; XLSX route aman | PASS controlled UAT | `12-reporting-admin-1440-demo.png`, `12-reporting-admin-390-demo.png`, migration `20260813010000_hr_demo_fixtures` |
