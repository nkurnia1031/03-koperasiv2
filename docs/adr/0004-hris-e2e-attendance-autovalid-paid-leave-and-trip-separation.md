# ADR-0004: Validasi Otomatis Absensi Check-Out, Cuti Berbayar Terkonfigurasi, dan Pemisahan Pembayaran Reimbursement Dinas

- **Status:** Accepted
- **Tanggal:** 2026-12-05
- **Pemilik keputusan bisnis:** Pengguna/pemilik produk
- **Supersedes:** Klausul validasi eksplisit `Hari hadir valid` pada [ADR-0001](0001-payroll-component-period-basis-and-snapshots.md) butir 4, serta integrasi sebelumnya yang menggabungkan klaim reimbursement perjalanan dinas ke dalam nominal/slip payroll.

## Konteks

Dalam evaluasi kesiapan alur HRIS end-to-end (absensi → validasi → izin/sakit/cuti → lembur → perjalanan dinas → komponen gaji → payroll, riwayat, revisi final, dan pembayaran manual), ditemukan tiga ketidakselarasan antara perilaku kode, dokumen domain, dan operasional produksi:

1. **Absensi vs Tunjangan Kehadiran:** Check-in/check-out sebelumnya tidak membuat baris review absensi, dan manajemen absensi hanya menyediakan pembatalan (`invalidate`) serta pemulihan (`restore`). Akibatnya, resolver **Menit dibayar** menganggap absen tanpa review sebagai valid, sedangkan provider **Hari hadir valid** mewajibkan baris review `accepted` eksplisit sehingga absen normal karyawan bernilai 0 hari Tunjangan Kehadiran.
2. **Jenis Cuti Berbayar:** Resolver **Menit dibayar** sebelumnya hanya menghitung cuti berkategori `annual` (cuti tahunan), sehingga cuti khusus berbayar seperti melahirkan, menikah, atau duka tidak dapat dikonfigurasi untuk menambah **Menit dibayar**.
3. **Reimbursement Perjalanan Dinas:** Kalkulasi payroll sebelumnya menarik klaim settlement perjalanan dinas terverifikasi ke dalam total bruto/bersih slip payroll (sebagai baris non-pajak), namun status settlement tidak pernah ditandai `posted` saat finalisasi dan pencampuran reimbursement ke slip gaji tidak diinginkan oleh pemilik produk.

Selain itu, pemilik produk menegaskan bahwa perubahan aturan pajak (termasuk rekonsiliasi PPh21 tahunan Desember Pasal 17) ditunda sementara: mesin PPh21 TER bulanan yang ada dan guard blokir bulan Desember dipertahankan apa adanya sesuai kontrak `#48`/`#54`.

## Keputusan

1. **Validasi otomatis saat check-out (`auto-valid`):**
   - Catatan kehadiran yang telah menyelesaikan check-in dan check-out dengan menit kerja aktual positif otomatis berstatus valid untuk **Menit dibayar** maupun **Hari hadir valid**, kecuali dibatalkan secara eksplisit oleh validator (`invalid`).
   - Validator hanya menindaklanjuti kasus bermasalah melalui pembatalan (`invalidate`) beserta alasan audit, serta pemulihan (`restore`) bila diperlukan.
   - Catatan check-in tanpa check-out (menit kerja aktual nol) tidak dihitung ke **Menit dibayar** maupun **Hari hadir valid** sampai dilengkapi check-out atau koreksi menit kerja berbukti (`#50`).
   - Pengecualian untuk perjalanan dinas, cuti, dan hari libur terhadap **Hari hadir valid** tetap berlaku.
2. **Cuti berbayar berbasis konfigurasi master (`is_paid`):**
   - Master jenis cuti menyimpan penanda berbayar (`is_paid`). Semua jenis cuti aktif yang berbayar dan disetujui menambah **Menit dibayar** (bukan **Hari hadir valid**); cuti tidak berbayar serta izin tanpa upah (`unpaid`/`absent`) tetap bernilai 0 menit.
   - Sistem menyediakan seed jenis cuti khusus berbayar standar (melahirkan, menikah, duka) serta CRUD ringan bagi Admin HRD untuk mengelola jenis cuti berbayar maupun tidak berbayar.
3. **Pemisahan pembayaran reimbursement Perjalanan Dinas dari slip payroll:**
   - Hari perjalanan dinas yang disetujui tetap menyumbang **Menit dibayar** (dan tidak menjadi **Hari hadir valid**).
   - Klaim settlement/reimbursement perjalanan dinas tidak lagi dimasukkan ke kalkulasi bruto, bersih (THP), maupun baris slip payroll untuk kalkulasi baru. Snapshot dan slip payroll historis tetap immutable.
   - Modul Perjalanan Dinas menyediakan pencatatan **Pembayaran manual reimbursement dinas** setelah settlement berstatus `verified`: status dibayar/belum, nominal, tanggal pembayaran aktual, referensi transaksi, dan bukti pembayaran di penyimpanan terlindungi.
   - **Admin HRD** dan **Bendahara** sama-sama berwenang mencatat pembayaran manual reimbursement dinas (dengan audit aktor & waktu); **Pimpinan** dan **Auditor** bersifat read-only; **karyawan** dapat melihat status pembayaran reimbursement dinas miliknya.
4. **Ketentuan yang dipertahankan tanpa perubahan:**
   - Lembur SPKL tetap memakai aturan bulan `N-1` dibayar pada payroll bulan `N`, absensi sebagai referensi opsional, dan alokasi lembur terlambat oleh Bendahara.
   - Mesin PPh21 TER bulanan yang sudah ada dan guard blokir payroll bulan Desember dipertahankan sesuai `#48`/`#54`; tidak ada perubahan atau penambahan fitur pajak pada scope ini.
   - Gate rilis payroll produksi (`#54`) tetap `fail-closed` sampai bukti operasional nyata (rehearsal backup/restore, rekonsiliasi parallel-run, dan persetujuan HR/Keuangan atas aturan PPh21 efektif) lengkap dan aktivasi dilakukan terpisah.

## Konsekuensi

- Definisi **Hari hadir valid** di [`GLOSSARY.md`](../../GLOSSARY.md) diperbarui dan menggantikan syarat review `accepted` eksplisit pada ADR-0001 butir 4; provider **Menit dibayar** dan **Hari hadir valid** kini konsisten menggunakan satu sumber kebenaran validitas kehadiran.
- Penambahan kolom `is_paid` dan pencatatan pembayaran reimbursement dinas memerlukan migration Phinx reversible serta pemeriksaan permission terpusat di `/router`.
- Perhitungan payroll baru tidak lagi mencampurkan reimbursement perjalanan dinas ke dalam THP maupun daftar transfer gaji; tim operasional mencatat transfer reimbursement di modul Perjalanan Dinas secara terpisah.
- Pengujian lintas modul HRIS end-to-end dijalankan di GitHub Actions pada database MySQL disposable dengan data sintetis setelah urutan blocker `#11 → #12 → #13` dan `#40` diselesaikan.
