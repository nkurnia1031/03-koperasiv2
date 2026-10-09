# Handoff 2026-10-10 — Whitelist Superadmin dan Perbandingan Usulan Gaji

task: SUPERADMIN-WHITELIST-20261010 + EXCEL-SALARY-COMPARISON
status: PARTIAL
scope: Penguncian akses superadmin berdasarkan `anggota.nomorPekerja`, pengelolaan whitelist pada Migration-Web, dan perbandingan workbook dengan data aplikasi lokal.
files_changed: `app/Access/AccessPermissionGate.php`, `app/Access/route-permission-matrix.php`, `app/Access/SuperAdminResolver.php`, `app/Access/SuperAdminWhitelistException.php`, `app/Access/SuperAdminWhitelistService.php`, `app/MigrationWebController.php`, `index.php`, `views/Pages/Migration/Web.blade.php`, `db/migrations/20261010010000_hr_superadmin_whitelist.php`, dan file handoff ini.
diff_stat: Satu migration dan tiga kelas access-control baru, ditambah gate, controller, dispatcher, manifest permission, dan card Migration-Web. Perubahan lokal lain yang sudah ada dipertahankan.

## Implementasi dan hasil

- `AccessPermissionGate` memberi bypass akses kepada akun aktif yang lolos resolver whitelist. Kunci identitasnya tetap `nomorPekerja`; akun terikat menyimpan `idAnggota` sebagai pengaman terhadap pemakaian ulang nomor. Entri awal yang belum terikat menjadi efektif bila tepat satu akun memakai nomor tersebut.
- Migration `20261010010000_hr_superadmin_whitelist` membuat daftar whitelist dan mengisi dua nomor bootstrap. Migration dijalankan sekali melalui Web Migration di deployment lokal dengan backup terverifikasi. Sesudah refresh, daftar memuat dua entri aktif; satu terhubung ke akun lokal dan satu belum memiliki akun lokal yang cocok. Tidak ada migration dijalankan di production atau `testing_db`.
- Migration-Web menampilkan card whitelist. Setiap tambah/cabut memerlukan sesi superadmin, CSRF, dan migration secret. Akun superadmin efektif terakhir tidak dapat dicabut; entri aktif yang belum terhubung dapat dicabut. Tindakan tersimpan di audit.
- `down()` migration ditolak karena menghapus tabel whitelist akan mengaktifkan kembali fallback bootstrap dan berpotensi memulihkan akses superadmin yang pernah dicabut.
- Jalur Admin lokal membuka `Migration-Web`, `HRD-Karyawan`, `HRD-Payroll-Components`, dan `HRD-BusinessTrip-Management` dengan HTTP 200. Sesi lain tanpa whitelist ditolak `Migration-Web` dengan HTTP 403. Tambah whitelist dengan migration secret salah ditolak HTTP 422; jumlah entri tidak berubah.

## Perbandingan workbook dan aplikasi

- Workbook berisi 16 baris karyawan dengan 15 nomor pekerja unik. Baris 12 dan 15 memakai Nopek sama, tetapi nilai upah awal, upah setelah kenaikan, tunjangan jabatan, dan THP berbeda. Nominal perubahan antarbaris duplikat masing-masing Rp500.000, Rp825.000, Rp217.500, dan Rp1.042.500; identitas/baris yang benar perlu dikonfirmasi sebelum usulan dipakai.
- Total seluruh 16 baris: upah tetap awal Rp48.555.000; setelah kenaikan Rp56.452.900; tunjangan jabatan Rp7.314.200; tunjangan kehadiran Rp6.300.000; lembur Rp0; THP/Payslip Rp70.067.100. Kenaikan upah tetap Rp7.897.900 atau sekitar 16,27%.
- THP/Payslip workbook adalah penjumlahan upah setelah kenaikan dan dua tunjangan tersebut. Kolom itu belum mengurangi potongan karyawan dan belum menambahkan gross-up BPJS/Jamsostek/PPh21, sehingga belum sama dengan take-home final payroll.
- API overview komponen lokal merespons HTTP 200 pada 2026-10-10 dan memuat 8 karyawan. Tidak ditemukan kecocokan nama maupun Nopek dengan daftar workbook; ini dataset UAT yang berbeda, jadi tidak ada rekonsiliasi per karyawan yang sah.
- Assignment efektif lokal yang teramati: pendapatan 6 assignment senilai Rp12.786.786,95 (termasuk satu tarif lembur per jam); potongan 2 assignment senilai Rp123.456; gross-up 2 assignment senilai Rp277.500; kontribusi perusahaan 0. Angka ini adalah ringkasan assignment UAT, bukan hasil payroll atau take-home.
- Sheet dinas workbook menampilkan Rp975.000 pada formula jumlah yang diperiksa, tetapi tidak menjumlahkan tiket, transportasi, dan hotel yang dicatat terpisah. Halaman management dinas lokal menampilkan 6 permintaan dengan total Rp2.100.000; kumpulan dan periodenya tidak cukup untuk rekonsiliasi langsung dengan workbook.

## Verifikasi

- PHP lint lulus untuk resolver, whitelist service, controller, permission gate, dispatcher, dan migration.
- Uji skenario PHP dengan koneksi tiruan lulus: fallback hanya sebelum tabel ada, error saat tabel tersedia ditolak, nomor aktif tanpa ikatan bisa cocok melalui nomor unik, entri tak terhubung dapat dicabut, dan superadmin efektif terakhir terlindungi.
- Browser scope: `kjppt-superadmin-whitelist`. Migration-Web GET 200; route HRD terkait GET 200; API komponen GET 200; aksi migration lokal POST 200; token salah POST 422; non-superadmin GET 403.
- Desktop dan mobile 390×844 diperiksa. Pada mobile, lebar halaman tetap 390 px dan tabel whitelist memakai scroll di dalam tabel; fokus keyboard berpindah dari No. Pekerja ke input migration secret. Nomor pada screenshot disamarkan.
- Screenshot: `development/tests/browser/artifacts/20261010-superadmin-whitelist-desktop-verified.png`, `development/tests/browser/artifacts/20261010-superadmin-whitelist-mobile-verified.png`.
- `git diff --check` tidak menemukan whitespace error; Git hanya memberi peringatan normal tentang konversi LF/CRLF.
- PHPUnit dan migrasi up/down/up tidak dijalankan terhadap deployment aktif. `testing_db` tidak digunakan.
- Graphify: query task access, overview komponen, dan perjalanan dinas; `graphify update .` berhasil (9.818 nodes, 17.053 edges, 756 communities). Parser Graphify memberi satu peringatan pada `EmployeeDocumentService.php:313`; PHP lint untuk file itu lulus.

## Risiko dan keputusan

- Satu entri whitelist masih belum terhubung karena belum ada akun lokal dengan nomor itu. Setelah akun unik dengan No. Pekerja tersebut tersedia, resolver akan mengizinkan akses; login belum dapat diuji tanpa akun.
- Angka app berbeda cohort dari proposal dan tidak boleh dipresentasikan sebagai pembanding payroll karyawan proposal.
- Status handoff HRIS tetap `PARTIAL`; UAT lintas-role lama belum selesai. Payroll produksi, pajak/BPJS final, finalisasi payroll, dan transfer bank belum diverifikasi.

next: Lanjutkan UAT lintas-role yang tertunda dengan akun khusus. Jika akun untuk entri whitelist yang belum terhubung tersedia di deployment lokal, verifikasi login dengan role yang sah tanpa mengubah nomor milik akun lain.
agy: not used — temporary direct-execution policy
