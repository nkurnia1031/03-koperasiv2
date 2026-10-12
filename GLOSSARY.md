# Domain Glossary

Istilah domain HRIS yang digunakan sebagai kontrak lintas modul. Rencana payroll per
tahap tetap menjelaskan perilaku implementasi; keputusan bisnis terbaru berada di
[`development/Rencana/26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md`](development/Rencana/26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md).

| Istilah | Definisi kanonis |
| --- | --- |
| **Periode payroll** | Rentang tanggal yang dihitung dalam satu payroll. Bedakan dari tanggal pembayaran aktual. |
| **Gaji Pokok / Upah Tetap Awal (`base_salary`)** | Nominal bulanan per karyawan yang menjadi dasar upah tetap. Payroll mengubahnya menjadi nominal periode memakai basis menit dibayar. |
| **Upah Tetap Awal periode** | Hasil Gaji Pokok untuk satu periode payroll setelah formula menit dibayar diterapkan. Tunjangan Jabatan memakai hasil periode ini setelah kenaikan yang berlaku. |
| **Menit dibayar** | Menit yang diakui oleh resolver payroll sebagai waktu dibayar. Sumber dapat mencakup kehadiran dan sumber berbayar lain sesuai policy payroll; nilai ini bukan hitungan hari hadir. |
| **Hari hadir valid** | Tanggal kerja dengan catatan kehadiran yang memiliki `validity_status=accepted` secara eksplisit dan menit hadir aktual positif. Perjalanan dinas, cuti, dan hari libur tidak menjadi hari Tunjangan Kehadiran. |
| **Komponen wajib** | Empat komponen terlindungi yang selalu menjadi bagian kompensasi karyawan: Gaji Pokok, Tunjangan Jabatan, Tunjangan Kehadiran, dan Tarif Lembur per Jam. Jenis dan rumusnya tidak dapat diubah melalui katalog dinamis. |
| **Komponen dinamis** | Komponen tambahan yang dapat dikatalogkan dan ditugaskan secara eksplisit per karyawan. Rumusnya dibatasi ke nominal tetap, tarif per jam, tarif per hari, atau persentase dari komponen bernama. |
| **Nominal tetap komponen gaji** | Nominal berulang pada periode payroll bulanan. Bonus/pembayaran sekali bayar memakai alur payroll terpisah, bukan assignment komponen gaji. |
| **Sumber tervalidasi** | Data kuantitas dari sumber operasional yang telah memenuhi status persetujuan/validasi milik modul sumber dan dapat dirujuk oleh snapshot payroll. |
| **Perlakuan komponen** | Cara komponen memengaruhi hasil payroll: earning karyawan, potongan karyawan, atau pembayaran perusahaan di luar THP. Gross-up adalah penanda tambahan untuk potongan yang memenuhi syarat. |
| **Gross-up draft** | Offset pasca-TER untuk potongan karyawan yang dipilih agar potongan tersebut tidak mengurangi THP pada kalkulasi draft. Ini bukan persetujuan formula pajak final. |
| **THP (take-home pay)** | Nominal bersih yang menjadi hak karyawan setelah earning dan potongan karyawan. Kontribusi perusahaan yang ditampilkan terpisah tidak menambah atau mengurangi THP. |
| **Snapshot payroll** | Salinan berversi atas input, assignment, policy, sumber transaksi, dan hasil kalkulasi untuk satu payroll. Hitung ulang eksplisit membuat snapshot baru; snapshot lama dan payroll final tidak ditimpa. |
| **Konfirmasi kuantitas nol** | Persetujuan manual Bendahara bahwa sumber tervalidasi memang menghasilkan kuantitas nol; actor, waktu, sumber, karyawan, komponen, dan revisi dicatat. |
| **Jejak hitung** | Rincian input dan formula yang menjelaskan nominal komponen, misalnya `tarif × kuantitas` atau `persentase × komponen dasar`. |
