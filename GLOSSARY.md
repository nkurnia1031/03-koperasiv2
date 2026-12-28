# Domain Glossary

Istilah domain HRIS yang digunakan sebagai kontrak lintas modul. Rencana payroll per
tahap tetap menjelaskan perilaku implementasi; keputusan bisnis terbaru berada di
[revisi alur komponen gaji](development/Rencana/28-KEPUTUSAN-REVISI-ALUR-KOMPONEN-GAJI.md),
yang melengkapi keputusan awal di
[keputusan alur komponen gaji](development/Rencana/26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md).

| Istilah | Definisi kanonis |
| --- | --- |
| **Periode payroll** | Rentang tanggal yang dihitung dalam satu payroll. Bedakan dari tanggal pembayaran aktual. |
| **Gaji Pokok / Upah Tetap Awal (`base_salary`)** | Nominal bulanan per karyawan yang menjadi dasar upah tetap. Payroll mengubahnya menjadi nominal periode memakai basis menit dibayar. |
| **Upah Tetap Awal periode** | Hasil Gaji Pokok untuk satu periode payroll setelah formula menit dibayar diterapkan. Tunjangan Jabatan memakai hasil periode ini setelah kenaikan yang berlaku. |
| **Menit dibayar** | Menit yang diakui oleh resolver payroll sebagai waktu dibayar. Sumber dapat mencakup kehadiran dan sumber berbayar lain sesuai policy payroll; nilai ini bukan hitungan hari hadir. |
| **Hari hadir valid** | Tanggal kerja dengan catatan kehadiran yang telah check-out dan memiliki menit hadir aktual positif serta tidak dibatalkan oleh validator. Absen check-in tanpa check-out tidak dihitung sampai dilengkapi check-out atau koreksi menit kerja berbukti. Perjalanan dinas, cuti, dan hari libur tidak menjadi hari Tunjangan Kehadiran. |
| **Cuti berbayar** | Jenis cuti aktif yang ditetapkan berbayar (mencakup cuti tahunan dan cuti khusus berbayar) dan telah disetujui sehingga menyumbang Menit dibayar, namun bukan Hari hadir valid. Cuti tidak berbayar serta izin tanpa upah tidak menyumbang Menit dibayar. |
| **Komponen default terlindungi** | Empat komponen dengan jenis dan rumus terkunci: Gaji Pokok, Tunjangan Jabatan, Tunjangan Kehadiran, dan Tarif Lembur per Jam. Gaji Pokok selalu aktif; tiga komponen lain dapat dinonaktifkan global dengan tanggal efektif. Komponen yang sengaja nonaktif tidak menjadi blocker payroll. |
| **Komponen dinamis** | Komponen tambahan yang dapat dikatalogkan dan ditugaskan secara eksplisit per karyawan. Rumusnya dibatasi ke nominal tetap, tarif per jam, tarif per hari, atau persentase dari komponen bernama. |
| **Nominal tetap komponen gaji** | Nominal berulang pada periode payroll bulanan. Bonus/pembayaran sekali bayar dicatat sebagai adjustment payroll satu periode dengan komponen bernama, bukan sebagai assignment berulang. |
| **Adjustment payroll satu periode** | Baris penambahan atau pengurangan bernominal tetap pada satu payroll, terkait komponen bernama, karyawan, alasan, dan keterangan. Memakai perlakuan komponen terpilih, tetapi tidak membuat atau mengubah assignment berulang. |
| **Komponen BPJS manual** | Komponen dengan nominal BPJS yang dimasukkan per karyawan. Potongan karyawan mengurangi THP; kontribusi perusahaan ditampilkan terpisah. Kalkulasi BPJS otomatis tidak dipakai pada snapshot baru. |
| **Sumber tervalidasi** | Data kuantitas dari sumber operasional yang telah memenuhi status persetujuan/validasi milik modul sumber dan dapat dirujuk oleh snapshot payroll. |
| **Perlakuan komponen** | Cara komponen memengaruhi hasil payroll: earning karyawan, potongan karyawan, atau pembayaran perusahaan di luar THP. Gross-up adalah penanda tambahan untuk potongan yang memenuhi syarat. |
| **Gross-up draft** | Offset pasca-TER untuk potongan karyawan yang ditandai pada komponen eligible agar potongan tersebut tidak mengurangi THP pada kalkulasi draft. TER tidak dihitung ulang atas nilai gross-up. Ini bukan persetujuan formula pajak final. |
| **THP (take-home pay)** | Nominal bersih yang menjadi hak karyawan setelah earning dan potongan karyawan. Kontribusi perusahaan yang ditampilkan terpisah tidak menambah atau mengurangi THP. |
| **Snapshot payroll** | Salinan berversi atas input, assignment, policy, sumber transaksi, dan hasil kalkulasi untuk satu payroll. Hitung ulang eksplisit membuat snapshot baru; snapshot lama dan payroll final tidak ditimpa. |
| **Revisi final payroll** | Versi baru hasil payroll yang disetujui Pimpinan untuk periode yang sama; revisi sebelumnya tetap sebagai riwayat. |
| **Pembayaran manual payroll** | Pembayaran hak karyawan melalui transfer yang dijalankan di luar aplikasi. |
| **Pembayaran manual reimbursement dinas** | Pencatatan pembayaran reimbursement perjalanan dinas yang telah terverifikasi di luar slip payroll, lengkap dengan status bayar, nominal, tanggal aktual, referensi transaksi, dan bukti pembayaran; terpisah dari pembayaran manual payroll. |
| **Selisih pembayaran payroll** | Perbedaan antara nominal yang telah dibayar dan nominal bersih pada revisi final terbaru; diselesaikan pada periode payroll yang sama. |
| **Tanggal pembayaran aktual** | Tanggal dana benar-benar ditransfer kepada karyawan; berbeda dari periode payroll. |
| **Konfirmasi kuantitas nol** | Persetujuan manual Bendahara bahwa sumber tervalidasi memang menghasilkan kuantitas nol; actor, waktu, sumber, karyawan, komponen, dan revisi dicatat. |
| **Jejak hitung** | Rincian input dan formula yang menjelaskan nominal komponen, misalnya `tarif × kuantitas` atau `persentase × komponen dasar`. |
