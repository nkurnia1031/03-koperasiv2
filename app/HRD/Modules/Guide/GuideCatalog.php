<?php

declare(strict_types=1);

namespace app\HRD\Modules\Guide;

final class GuideCatalog
{
    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return [
            self::guide('hrd-dashboard', 'HRIS', 'Mengenal halaman HRIS', 'Lihat menu utama dan cara berpindah ke fitur HRIS.', 'HRD-Dashboard', [
                self::step('Buka HRIS KJPPT', 'Setelah masuk, periksa header hero workspace HRIS KJPPT.', 'Halaman HRIS menampilkan ringkasan kesiapan sistem dan menu kerja sesuai akses akun Anda.', [
                    'mobile' => 'assets/guides/hrd-dashboard/01-buka-hris.mobile.png',
                    'desktop' => 'assets/guides/hrd-dashboard/01-buka-hris.desktop.png',
                ], 'Header hero workspace HRIS KJPPT'),
                self::step('Berpindah antar workspace', 'Gunakan tombol Kelola Koperasi jika perlu berpindah ke modul operasional koperasi.', 'Sistem beralih workspace tanpa perlu melakukan login ulang.', [
                    'mobile' => 'assets/guides/hrd-dashboard/02-berpindah-workspace.mobile.png',
                    'desktop' => 'assets/guides/hrd-dashboard/02-berpindah-workspace.desktop.png',
                ], 'Tombol Kembali ke Kelola Koperasi'),
                self::step('Pilih modul kerja', 'Pilih kartu kerja seperti Karyawan, Absensi, Cuti & Izin, Lembur, atau Perjalanan Dinas.', 'Halaman modul yang dipilih terbuka sesuai izin peran yang Anda miliki.', [
                    'mobile' => 'assets/guides/hrd-dashboard/03-pilih-modul.mobile.png',
                    'desktop' => 'assets/guides/hrd-dashboard/03-pilih-modul.desktop.png',
                ], 'Pilihan kartu modul kerja'),
            ], [
                ['title' => 'Jika menu atau modul kerja tidak muncul', 'text' => 'Hak akses modul disesuaikan dengan peran akun Anda. Hubungi administrator HRD jika membutuhkan akses tambahan.'],
                ['title' => 'Jika ingin kembali ke portal Koperasi', 'text' => 'Gunakan tombol Kelola Koperasi pada bagian atas workspace untuk berpindah ke fitur simpanan atau keanggotaan.'],
            ]),
            self::guide('hrd-employee-create', 'Karyawan', 'Cara menambahkan karyawan', 'Buat akun karyawan baru atau tautkan akun yang sudah ada.', 'HRD-Karyawan', [
                self::step('Buka menu Karyawan', 'Pilih Karyawan pada menu HRIS untuk membuka tabel master data karyawan.', 'Daftar seluruh karyawan aktif dan non-anggota tampil.', self::bakedScreenshots('hrd-employee-create', '01-daftar-karyawan'), 'Daftar karyawan dan tombol Tambah Karyawan.'),
                self::step('Pilih Tambah Karyawan', 'Gunakan tombol Tambah Karyawan, lalu tentukan mode pembuatan: buat akun non-anggota atau tautkan akun anggota koperasi lama.', 'Formulir data karyawan terbuka sesuai opsi yang dipilih.', self::bakedScreenshots('hrd-employee-create', '02-sumber-akun-dan-identitas'), 'Pilihan sumber akun dan identitas awal karyawan.'),
                self::step('Lengkapi data wajib', 'Isi nama lengkap, nomor pekerja (NIP), email resmi, password sementara, serta data ketenagakerjaan dan organisasi.', 'Pesan validasi akan muncul di dekat kolom jika ada data yang belum sesuai.', self::bakedScreenshots('hrd-employee-create', '03-data-kerja-organisasi-dan-gaji'), 'Data kerja, organisasi, dan komponen gaji karyawan.'),
                self::step('Simpan data karyawan', 'Periksa kembali kelengkapan formulir, lalu pilih Simpan Karyawan.', 'Data karyawan baru berhasil tersimpan dan langsung muncul pada daftar karyawan.', self::bakedScreenshots('hrd-employee-create', '04-simpan-karyawan'), 'Tombol Simpan Karyawan dan hasil validasi form.'),
            ], [
                ['title' => 'Jika email atau nomor pekerja sudah digunakan', 'text' => 'Gunakan NIP dan alamat email unik yang belum pernah didaftarkan pada database karyawan.'],
                ['title' => 'Jika menghubungkan anggota koperasi yang sudah ada', 'text' => 'Pilih mode Tautkan akun lama dan masukkan ID anggota yang valid agar data personal tersinkronisasi otomatis.'],
            ]),
            self::guide('hrd-login-as', 'Karyawan', 'Cara mencoba sebagai karyawan', 'Gunakan akun Admin untuk melihat tampilan karyawan pada demo.', 'HRD-Karyawan', [
                self::step('Cari karyawan pada tabel', 'Pada daftar Karyawan, cari baris karyawan aktif yang ingin Anda uji coba tampilannya.', 'Tombol Login as tersedia di kolom aksi karyawan aktif.', self::bakedScreenshots('hrd-login-as', '01-cari-karyawan-tabel'), 'Tabel karyawan dan tombol Login as.'),
                self::step('Pilih Login as', 'Tekan tombol Login as dan konfirmasi dialog pengalihan sesi uji coba.', 'Sistem beralih ke sudut pandang karyawan terpilih tanpa mengubah password asli mereka.', self::bakedScreenshots('hrd-login-as', '02-banner-mode-uji-coba'), 'Banner penanda mode uji coba karyawan.'),
                self::step('Kembali ke sesi Admin', 'Gunakan tombol Kembali ke Admin pada banner kuning peringatan impersonasi di bagian atas layar.', 'Sesi akun Admin Anda dipulihkan secara penuh.', self::bakedScreenshots('hrd-login-as', '03-kembali-ke-admin'), 'Tombol Kembali ke Admin pada banner uji coba.'),
            ], [
                ['title' => 'Jika tombol Login as tidak aktif', 'text' => 'Fitur uji coba hanya dapat digunakan pada data karyawan dengan status aktif dan hak akses demo.'],
                ['title' => 'Untuk memastikan kembali ke akun utama', 'text' => 'Selalu periksa banner kuning di atas layar dan klik Kembali ke Admin setelah selesai melakukan uji coba.'],
            ]),
            self::guide('hrd-attendance', 'Absensi', 'Cara melakukan absensi', 'Catat waktu masuk dan pulang menggunakan webcam dan lokasi perangkat.', 'HRD-Absensi', [
                self::step('Buka halaman Absensi', 'Dari menu HRIS, pilih Absensi. Tunggu sampai waktu server dan jadwal kerja tampil.', 'Anda berada di halaman Absensi Saya dan dapat mengikuti pemeriksaan kamera serta lokasi.', [
                    'mobile' => 'assets/guides/hrd-attendance/01-buka-absensi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/01-buka-absensi.desktop.png',
                ], 'Judul halaman Absensi Saya pada tampilan mobile.'),
                self::step('Izinkan kamera', 'Jika browser menampilkan permintaan kamera, pilih Izinkan. Izin ini diperlukan untuk mengambil foto bukti absensi.', 'Kotak kamera mulai menampilkan pratinjau atau status kamera siap.', [
                    'mobile' => 'assets/guides/hrd-attendance/02-izin-kamera.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/02-izin-kamera.desktop.png',
                ], 'Contoh dialog izin kamera pada browser. Tampilan dapat sedikit berbeda.'),
                self::step('Izinkan lokasi', 'Jika browser menampilkan permintaan lokasi, pilih Izinkan. Pastikan layanan lokasi perangkat juga aktif.', 'Bagian Lokasi perangkat menampilkan lokasi yang berhasil diperoleh.', [
                    'mobile' => 'assets/guides/hrd-attendance/03-izin-lokasi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/03-izin-lokasi.desktop.png',
                ], 'Contoh dialog izin lokasi pada browser. Tampilan dapat sedikit berbeda.'),
                self::step('Periksa kamera dan lokasi', 'Pastikan area kamera terlihat dan bagian Lokasi perangkat tidak lagi meminta izin. Jika belum siap, pilih Coba Lagi.', 'Tombol Absen Masuk atau Absen Pulang dapat digunakan setelah pemeriksaan selesai.', [
                    'mobile' => 'assets/guides/hrd-attendance/01-izin-kamera-lokasi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/01-izin-kamera-lokasi.desktop.png',
                ], 'Kotak penanda menunjukkan area foto webcam bukti absensi.'),
                self::step('Ambil foto', 'Pastikan wajah terlihat jelas di kamera, lalu pilih Ambil Foto. Gambar kamera pada panduan hanya contoh tampilan; saat digunakan, kamera akan menampilkan wajah Anda.', 'Pratinjau foto muncul dan tombol absensi menjadi aktif.', [
                    'mobile' => 'assets/guides/hrd-attendance/05-ambil-foto.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/05-ambil-foto.desktop.png',
                ], 'Contoh kamera siap dan tombol Ambil Foto yang perlu dipilih.'),
                self::step('Pilih Absen Masuk atau Absen Pulang', 'Pilih Absen Masuk saat mulai bekerja. Pilih Absen Pulang saat selesai bekerja.', 'Sistem menyimpan jenis absensi bersama waktu server, foto, dan lokasi.', [
                    'mobile' => 'assets/guides/hrd-attendance/06-pilih-jenis-absensi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/06-pilih-jenis-absensi.desktop.png',
                ], 'Tombol Absen Masuk dan Absen Pulang pada halaman Absensi.'),
                self::step('Tunggu konfirmasi', 'Jangan menutup halaman sampai pesan berhasil atau gagal tampil. Jika gagal, baca pesan di dekat tombol lalu perbaiki penyebabnya.', 'Status hari ini dan waktu masuk/pulang berubah setelah penyimpanan berhasil.', [
                    'mobile' => 'assets/guides/hrd-attendance/07-tunggu-konfirmasi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/07-tunggu-konfirmasi.desktop.png',
                ], 'Petunjuk di bawah tombol yang menjelaskan kapan absensi dapat diproses.'),
                self::step('Lihat riwayat absensi', 'Gulir ke bagian Riwayat Absensi untuk memastikan catatan tersimpan.', 'Catatan absensi tampil dengan tanggal, waktu, jam efektif, keterlambatan, dan status.', [
                    'mobile' => 'assets/guides/hrd-attendance/08-riwayat-absensi.mobile.png',
                    'desktop' => 'assets/guides/hrd-attendance/08-riwayat-absensi.desktop.png',
                ], 'Tabel Riwayat Absensi yang berisi tanggal, waktu masuk, waktu pulang, dan status.'),
            ], [
                ['title' => 'Jika dialog izin tidak muncul', 'text' => 'Buka ikon pengaturan situs di sebelah alamat website, izinkan Kamera dan Lokasi, lalu muat ulang halaman.'],
                ['title' => 'Jika kamera atau lokasi tetap belum siap', 'text' => 'Pastikan browser memakai HTTPS atau localhost, izin perangkat aktif, dan tidak ada aplikasi lain yang sedang memakai kamera.'],
                ['title' => 'Jika tombol absensi masih nonaktif', 'text' => 'Periksa tiga hal: foto sudah diambil, lokasi sudah tersedia, dan Anda memilih tombol sesuai kondisi Masuk atau Pulang.'],
            ]),
            self::guide('hrd-leave', 'Pengajuan', 'Cara mengajukan cuti atau izin', 'Buat pengajuan dan pantau hasil persetujuannya.', 'HRD-Leave', [
                self::step('Periksa saldo cuti dan buka form', 'Buka menu Cuti & Izin, periksa sisa kuota cuti tahunan pada kartu saldo, lalu klik tombol Ajukan Cuti.', 'Modal formulir pengajuan cuti dan izin tampil.', self::bakedScreenshots('hrd-leave', '01-saldo-dan-ajukan'), 'Saldo cuti dan tombol pengajuan.'),
                self::step('Pilih jenis dan tanggal pengajuan', 'Tentukan jenis cuti yang tersedia serta masukkan tanggal mulai dan tanggal selesai pengajuan. Untuk sakit atau tanpa upah, gunakan form Izin.', 'Estimasi jumlah hari kerja cuti otomatis terhitung.', self::bakedScreenshots('hrd-leave', '02-jenis-dan-tanggal'), 'Jenis cuti dan rentang tanggal.'),
                self::step('Isi alasan dan lampirkan berkas', 'Tuliskan alasan pengajuan secara jelas dan unggah dokumen pendukung (seperti surat dokter) jika mengajukan izin sakit.', 'Formulir siap dikirim dengan lampiran yang tervalidasi.', self::bakedScreenshots('hrd-leave', '03-alasan-lampiran-estimasi'), 'Alasan, lampiran, estimasi saldo, dan tombol kirim.'),
                self::step('Kirim dan pantau status', 'Klik Kirim Pengajuan, lalu pantau perkembangan status pada tabel Riwayat Pengajuan.', 'Status pengajuan tampil (Menunggu/Disetujui/Ditolak) dan diperbarui setelah atasan meninjau.', self::bakedScreenshots('hrd-leave', '04-riwayat-dan-status'), 'Riwayat cuti/izin dan status approval.'),
            ], [
                ['title' => 'Jika sisa kuota cuti tidak mencukupi', 'text' => 'Pastikan durasi hari pengajuan tidak melebihi sisa saldo cuti Anda, atau pilih opsi izin khusus bila memenuhi kriteria.'],
                ['title' => 'Jika berkas lampiran gagal diunggah', 'text' => 'Pastikan dokumen berformat PDF, JPG, atau PNG dengan ukuran maksimal 2 MB.'],
                ['title' => 'Jika status pengajuan belum diproses', 'text' => 'Pengajuan cuti memerlukan verifikasi atasan langsung. Anda dapat mengingatkan atasan atau bagian HRD jika mendekati tanggal cuti.'],
            ]),
            self::guide('hrd-overtime', 'Pengajuan', 'Cara mengajukan dan mencatat lembur', 'Lengkapi tanggal, jam, justifikasi, dan pantau status persetujuan.', 'HRD-Overtime', [
                self::step('Buka menu Lembur dan pilih Ajukan Lembur', 'Buka halaman Lembur dari menu HRIS, lalu klik tombol Ajukan Lembur.', 'Modal formulir pengajuan lembur terbuka dan siap diisi.', self::bakedScreenshots('hrd-overtime', '01-perintah-dan-ajukan-lembur'), 'Tombol Ajukan Lembur.'),
                self::step('Isi tanggal dan jam pelaksanaan', 'Tentukan tanggal kerja serta jam masuk dan jam keluar lembur. Perintah lembur tidak diperlukan.', 'Sistem menggabungkan tanggal dengan jam. Bukti absensi pada tanggal yang sama, jika tersedia, disimpan sebagai referensi.', self::bakedScreenshots('hrd-overtime', '02-pilih-perintah-dan-jadwal'), 'Tanggal kerja dan waktu lembur.'),
                self::step('Lengkapi uraian pekerjaan dan alasan lembur', 'Pilih satu atau lebih justifikasi dari checkbox yang disediakan, lalu isi jenis pekerjaan bila diperlukan.', 'Formulir siap dikirim dengan justifikasi yang dapat diaudit.', self::bakedScreenshots('hrd-overtime', '03-lengkapi-uraian-dan-alasan'), 'Checkbox justifikasi dan jenis pekerjaan.'),
                self::step('Kirim pengajuan dan pantau status', 'Tekan tombol Kirim Pengajuan dan periksa baris pengajuan baru pada tabel Riwayat Pengajuan Lembur.', 'Pengajuan tercatat dengan status Menunggu Persetujuan dan masuk ke antrean verifikasi atasan.', self::bakedScreenshots('hrd-overtime', '04-kirim-dan-pantau-status'), 'Tombol kirim dan riwayat pengajuan lembur.'),
            ], [
                ['title' => 'Jika tombol Ajukan Lembur tidak muncul', 'text' => 'Pastikan akun Anda memiliki profil karyawan aktif dan absensi dapat diakses.'],
                ['title' => 'Jika jam lembur ditolak formulir', 'text' => 'Pastikan jam selesai lebih besar dari jam mulai dan tidak bertabrakan dengan jadwal jam kerja reguler.'],
                ['title' => 'Jika status pengajuan belum berubah', 'text' => 'Pengajuan lembur berjalan berjenjang 3 tahap: Manager SDM → Bendahara (I/II) → Ketua / Admin.'],
            ], self::video(
                'assets/guides/hrd-overtime/panduan-lembur.mp4',
                'Video Panduan Interaktif: Pengajuan Lembur & Persetujuan 3 Tahap',
                'Simulasi klik & pengisian form lembur hingga approval berjenjang (Manager SDM → Bendahara I/II → Ketua/Admin) serta rekap Excel dan sinkron Payroll.'
            )),
            self::guide('hrd-business-trip', 'Pengajuan', 'Cara mengajukan dinas dan laporan biaya', 'Buat pengajuan perjalanan dinas luar kota, cetak SPPD, dan laporkan klaim settlement biaya riil.', 'HRD-BusinessTrip', [
                self::step('Buka menu Perjalanan Dinas dan pilih Ajukan Dinas', 'Pilih Perjalanan Dinas dari menu HRIS, lalu klik tombol Ajukan Dinas untuk membuka form SPPD.', 'Modal formulir pengajuan perjalanan dinas tampil dengan kolom isian tugas.', self::bakedScreenshots('hrd-business-trip', '01-ajukan-dinas'), 'Tombol Ajukan Dinas.'),
                self::step('Isi tujuan dan jadwal penugasan dinas', 'Masukkan nama penugasan, tanggal mulai, tanggal selesai, maksud tujuan perjalanan dinas, serta kota destinasi.', 'Informasi dasar tugas dinas dan estimasi durasi penugasan terisi dengan benar.', self::bakedScreenshots('hrd-business-trip', '02-formulir-tugas-dan-tujuan'), 'Nama, tanggal, tujuan, dan lokasi dinas.'),
                self::step('Pilih akomodasi, transportasi, dan lampirkan dokumen', 'Tentukan rencana transportasi (darat/laut/udara), akomodasi penginapan, dan unggah dokumen surat tugas bila ada.', 'Rincian kebutuhan fasilitas dan dokumen pendukung perjalanan dinas terlampir.', self::bakedScreenshots('hrd-business-trip', '03-transportasi-hotel-dokumen'), 'Transportasi, hotel, dan dokumen perintah dinas.'),
                self::step('Kirim pengajuan dan cetak lembar SPPD', 'Simpan pengajuan dinas, tunggu persetujuan atasan, lalu gunakan tombol Cetak SPPD dari tabel riwayat.', 'Surat Perintah Perjalanan Dinas (SPPD) resmi siap diunduh atau dicetak untuk administrasi penugasan.', self::bakedScreenshots('hrd-business-trip', '04-riwayat-dan-cetak-sppd'), 'Riwayat, cetak klaim, dan SPPD.'),
                self::step('Ajukan klaim / deklarasi biaya setelah selesai dinas', 'Setelah dinas disetujui, buka tab Klaim Reimburse Dinas atau klik tombol Isi Klaim / Deklarasi pada baris riwayat untuk melaporkan biaya riil dan bukti struk.', 'Laporan deklarasi biaya dinas tercatat dan masuk antrean verifikasi Admin & Bendahara.', self::bakedScreenshots('hrd-business-trip', '05-klaim-settlement-biaya'), 'Tombol Isi Klaim / Deklarasi untuk reimbursement.'),
            ], [
                ['title' => 'Jika dokumen surat tugas gagal diunggah', 'text' => 'Pastikan format berkas berupa PDF atau gambar (JPG/PNG) dengan ukuran tidak melebihi 5 MB.'],
                ['title' => 'Jika tombol Cetak SPPD belum aktif', 'text' => 'Cetak SPPD hanya dapat dilakukan setelah surat tugas disetujui oleh atasan langsung dan bagian HRD.'],
                ['title' => 'Jika ada selisih biaya settlement', 'text' => 'Lampirkan seluruh nota dan struk pengeluaran riil asli pada saat mengajukan klaim / deklarasi biaya ke bagian keuangan.'],
            ]),
            self::guide('hrd-business-trip-reimburse', 'Pengajuan', 'Panduan estimasi SK & klaim reimburse (deklarasi) dinas', 'Pahami cara membaca estimasi biaya SK saat mengajukan dinas, mengisi klaim deklarasi, input hotel oleh Admin, hingga pembayaran manual.', 'HRD-BusinessTrip?tab=reimburse', [
                self::step('1. Lihat estimasi biaya SK saat mengajukan dinas', 'Pada form Ajukan Perjalanan Dinas, isi tanggal mulai dan tanggal selesai. Panel Estimasi Biaya & Reimbursement akan menghitung otomatis komponen sesuai SK dan level jabatan Anda.', 'Estimasi dipisahkan jelas antara komponen yang akan diterima karyawan (Uang Transport PP, Daily Allowance per hari, Uang Laundry) dan komponen yang dipesankan kantor (Hotel).'),
                self::step('2. Tunggu persetujuan dinas selesai', 'Setelah dikirim, pengajuan dinas akan melewati persetujuan berjenjang (Admin → Bendahara → Ketua).', 'Selama masih menunggu persetujuan, tombol klaim belum aktif dan tab Klaim Reimburse Dinas menampilkan status menunggu persetujuan.'),
                self::step('3. Buka tab Klaim Reimburse Dinas dan isi deklarasi', 'Setelah status dinas Disetujui / Sedang Berlangsung / Menunggu Deklarasi, buka menu Perjalanan Dinas → tab Klaim Reimburse Dinas, lalu klik Isi Klaim / Deklarasi.', 'Form klaim/deklarasi terbuka untuk mencatat realisasi pengeluaran dan mengunggah bukti struk (PDF/JPG/PNG).'),
                self::step('4. Input nilai hotel oleh Admin dan verifikasi Bendahara', 'Untuk hotel yang dipesankan kantor, nilai aktual hotel diinput oleh Admin pada halaman Management Dinas & Settlement. Bendahara kemudian memverifikasi deklarasi dan menyetujui nominal akhir.', 'Nominal hak terima karyawan (reimburse) ditetapkan terpisah dari biaya hotel yang dibayar langsung oleh kantor.'),
                self::step('5. Pantau pembayaran manual reimburse', 'Reimbursement perjalanan dinas dibayarkan secara manual oleh Bendahara (terpisah dari pembayaran payroll).', 'Status pembayaran (Belum dibayar / Sudah dibayar beserta tanggal dan referensi) tampil langsung di tab Klaim Reimburse Dinas dan halaman Detail.'),
            ], [
                ['title' => 'Kenapa tombol Isi Klaim / Deklarasi belum muncul?', 'text' => 'Klaim hanya bisa diisi setelah pengajuan perjalanan dinas selesai disetujui. Periksa status persetujuan pada tab Semua Perjalanan Dinas atau tab Klaim Reimburse Dinas.'],
                ['title' => 'Kenapa biaya hotel tidak masuk subtotal estimasi reimburse karyawan?', 'text' => 'Sesuai kebijakan, hotel dipesankan oleh kantor dan nilai aktualnya diinput oleh Admin. Subtotal estimasi karyawan hanya menjumlahkan komponen reimburse seperti Transport PP, Daily Allowance, dan Laundry.'],
                ['title' => 'Bagaimana jika klaim dikembalikan untuk perbaikan?', 'text' => 'Buka tab Klaim Reimburse Dinas, klik tombol Perbaiki Klaim / Deklarasi, lengkapi catatan atau bukti struk yang diminta, lalu kirim ulang untuk verifikasi.'],
            ], self::video(
                'assets/guides/hrd-business-trip-reimburse/panduan-dinas-reimburse.mp4',
                'Video Panduan Lintas Role: Pengajuan Dinas sampai Pembayaran Reimburse',
                'Simulasi detail buka form, input data & estimasi SK, masuk tabel, approval 3 tahap (Admin → Bendahara → Ketua), deklarasi biaya, input hotel Admin, hingga pembayaran manual.'
            )),
            self::guide('hrd-payroll-workflow', 'Payroll', 'Alur payroll dari draft sampai pembayaran', 'Pahami urutan buat periode draft, hitung gaji, review, persetujuan, finalisasi, hingga pencatatan pembayaran manual.', 'HRD-Payroll', [
                self::step('1. Buat periode dan hitung draft', 'Buka menu Payroll, periksa kalender kerja dan komponen gaji, lalu pilih Buat Periode Draft dan jalankan Hitung Draft pada baris periode.', 'Sistem menyusun perhitungan draft berdasarkan menit berbayar (absensi valid, libur nasional, sakit/cuti berbayar, dinas disetujui) dan komponen gaji aktif.'),
                self::step('2. Tinjau hasil di halaman Review', 'Buka halaman Review untuk memeriksa total gaji, potongan, kontribusi perusahaan, serta blocker seperti lembur terlambat atau komponen bernilai nol.', 'Admin atau Bendahara dapat menyelesaikan koreksi jam kerja atau adjustment terpisah sebelum pengajuan persetujuan.'),
                self::step('3. Ajukan dan putuskan persetujuan', 'Setelah seluruh blocker terselesaikan, tekan Ajukan Persetujuan agar Pimpinan atau approver yang berwenang dapat meninjau revisi perhitungan yang terkunci.', 'Status periode berubah menjadi Disetujui setelah persetujuan tercatat. Jika ada perubahan baru, hitung ulang draft untuk membuat revisi baru.'),
                self::step('4. Finalisasi saat gate produksi aktif', 'Finalisasi hanya dapat dijalankan pada periode yang sudah Disetujui dan saat Gate Kesiapan Produksi berstatus Aktif.', 'Dokumen gaji terkunci secara permanen (immutable) sehingga riwayat periode tetap dapat diaudit.'),
                self::step('5. Periksa rincian dan catat pembayaran manual', 'Buka halaman Pembayaran untuk mengekspor daftar transfer bank lalu catat tanggal bayar, referensi transaksi, dan bukti pembayaran per karyawan.', 'Status pembayaran setiap karyawan tercatat rapi beserta bukti transfernya tanpa mengubah angka gaji yang sudah final.'),
            ], [
                ['title' => 'Jika tombol Finalisasi belum tersedia', 'text' => 'Finalisasi produksi berjalan dalam mode fail-closed. Pastikan periode sudah berstatus Disetujui dan seluruh tahapan pada Gate Kesiapan Produksi telah diterima lalu diaktifkan secara terpisah.'],
                ['title' => 'Jika ada lembur terlambat atau komponen bernilai nol', 'text' => 'Selesaikan konfirmasi pada halaman Review lalu jalankan Hitung Ulang Draft secara eksplisit agar snapshot perhitungan dan revisi terbaru sinkron.'],
                ['title' => 'Jika ada perbedaan hari libur atau cuti bersama', 'text' => 'Periksa menu Kalender Payroll sebelum menghitung draft. Hanya libur nasional yang otomatis menambah menit berbayar; cuti bersama memerlukan peninjauan manual.'],
            ], self::video(
                'assets/guides/hrd-payroll-workflow/panduan-payroll.mp4',
                'Video Panduan Interaktif: Alur Payroll dari Draft sampai Pembayaran',
                'Simulasi detail lintas peran (Admin Payroll, Bendahara, Ketua, Karyawan): Buat Periode Draft, Hitung Draft, Review & Adjustment, Approval, Finalisasi Gate Produksi, dan Pembayaran Manual.'
            )),
            self::guide('hrd-payroll-calendar', 'Payroll', 'Cara mengelola kalender payroll', 'Perbarui hari libur, periksa tanggal yang memengaruhi perhitungan gaji, dan lakukan koreksi bila diperlukan.', 'HRD-Payroll-Calendar', [
                self::step('Buka kalender payroll', 'Buka menu Payroll, lalu pilih Kelola kalender payroll. Pilih tahun yang ingin diperiksa.', 'Daftar kalender kerja dan hari libur untuk tahun yang dipilih tampil di halaman.'),
                self::step('Ambil pembaruan hari libur', 'Pilih Ambil pembaruan untuk mengisi daftar hari libur nasional terbaru. Proses ini hanya memperbarui daftar kalender, bukan langsung menghitung gaji.', 'Tanggal hari libur nasional tampil di daftar dan tersimpan untuk digunakan pada perhitungan payroll.'),
                self::step('Periksa hasil sebelum menghitung payroll', 'Periksa tanggal, nama hari libur, dan keterangan sumber. Jangan langsung melanjutkan jika ada tanggal yang belum sesuai dengan pengumuman resmi.', 'Admin dapat memastikan kalender yang dipakai payroll sudah benar sebelum periode gaji dihitung.'),
                self::step('Tambah atau ubah tanggal bila diperlukan', 'Jika ada perbedaan, pilih Tambah / ubah tanggal, isi nama tanggal, pilih jenisnya, dan tuliskan alasan perubahan.', 'Perubahan tersimpan dengan catatan sehingga dapat ditelusuri kembali saat diperlukan.'),
            ], [
                ['title' => 'Jika pembaruan tidak berhasil', 'text' => 'Periksa kembali daftar yang sudah tersimpan. Jika masih ada kalender tahun tersebut, sistem tetap dapat memakainya. Jika kosong, lengkapi tanggal secara manual sebelum menghitung payroll.'],
                ['title' => 'Jika tanggal resmi berbeda', 'text' => 'Bandingkan dengan pengumuman resmi pemerintah, lalu gunakan Tambah / ubah tanggal dan tuliskan alasan yang jelas.'],
                ['title' => 'Jika ragu memasukkan tanggal', 'text' => 'Jangan menghitung payroll terlebih dahulu. Minta konfirmasi Admin HRD atau bagian keuangan agar tanggal yang tersimpan benar.'],
            ]),
            self::guide('coop-umrah-simulation', 'Koperasi', 'Cara melihat paket dan simulasi Umroh', 'Lihat detail paket, jadwal keberangkatan, dan simulasi perkiraan setoran tabungan Umroh.', 'TabunganUmroh', [
                self::step('Pilih paket perjalanan Umroh', 'Pilih salah satu kartu paket Umroh yang tersedia pada katalog untuk melihat detail fasilitas dan harga.', 'Detail harga paket, hotel, maskapai, dan fasilitas perjalanan tampil lengkap.', self::bakedScreenshots('coop-umrah-simulation', '01-paket-terpilih'), 'Kartu paket Umroh dan tombol Simulasikan.'),
                self::step('Tentukan jadwal keberangkatan dan jumlah jamaah', 'Pilih jadwal keberangkatan yang diinginkan melalui menu dropdown, lalu masukkan jumlah peserta/jamaah.', 'Target total biaya tabungan Umroh otomatis disesuaikan dengan jumlah jamaah.', self::bakedScreenshots('coop-umrah-simulation', '02-pilih-jadwal-dan-jumlah'), 'Pilihan paket, jadwal keberangkatan, dan jumlah orang.'),
                self::step('Masukkan uang muka dan baca durasi otomatis', 'Isi estimasi uang muka (DP) sesuai minimum yang ditampilkan. Durasi menabung dihitung otomatis dari sisa target dan hasil simulasi.', 'Kalkulator live summary langsung menghitung sisa biaya, durasi, dan estimasi nominal setoran per bulan.', self::bakedScreenshots('coop-umrah-simulation', '03-uang-muka-dan-durasi'), 'Uang muka dan hasil durasi menabung otomatis.'),
                self::step('Periksa ringkasan dan ajukan minat', 'Periksa ringkasan total biaya dan perkiraan setoran, lalu klik tombol ajukan minat tabungan Umroh.', 'Minat tabungan tercatat dan pengurus koperasi dapat menindaklanjuti pendaftaran Anda.', self::bakedScreenshots('coop-umrah-simulation', '04-ringkasan-estimasi'), 'Ringkasan estimasi setoran dan durasi.'),
            ], [
                ['title' => 'Jika jadwal keberangkatan belum tersedia', 'text' => 'Pilih paket perjalanan lain atau hubungi bagian layanan tabungan Umroh koperasi untuk jadwal periode selanjutnya.'],
                ['title' => 'Jika nominal setoran bulanan terlalu tinggi', 'text' => 'Sesuaikan uang muka atau jumlah orang. Durasi dan estimasi setoran dihitung otomatis oleh simulasi; hasilnya bukan persetujuan transaksi.'],
                ['title' => 'Jika ingin mendaftar rombongan keluarga', 'text' => 'Sesuaikan kolom jumlah orang untuk mendapatkan total estimasi biaya seluruh anggota rombongan secara akurat.'],
            ]),
            self::guide('coop-surat-kuasa', 'Koperasi', 'Cara mengajukan surat kuasa online', 'Buat surat kuasa pelimpahan kehadiran RAT online dan cetak bukti surat kuasa resmi.', 'SuratKuasaOnline', [
                self::step('Buka halaman Surat Kuasa Online', 'Akses menu Surat Kuasa Online dari panel Koperasi untuk melihat status keikutsertaan RAT Anda.', 'Formulir pelimpahan surat kuasa anggota koperasi tampil di layar.'),
                self::step('Pilih penerima kuasa dan setujui syarat kehadiran RAT', 'Pilih nama anggota penerima kuasa yang akan mewakili kehadiran Anda pada RAT, lalu centang persetujuan syarat dan ketentuan.', 'Data penerima kuasa terverifikasi dan tombol simpan permohonan menjadi aktif.'),
                self::step('Simpan dan cetak lembar surat kuasa digital', 'Jika permohonan sudah tersimpan, gunakan tombol Cetak Surat untuk mengunduh lembar surat kuasa berkop resmi koperasi. Pada demo ini yang tersedia adalah state pratinjau tersimpan.', 'Pratinjau surat kuasa digital dapat diperiksa dan dicetak tanpa membuat permohonan baru.', self::bakedScreenshots('coop-surat-kuasa', '01-pratinjau-surat'), 'Pratinjau surat kuasa dan tombol Cetak.'),
            ], [
                ['title' => 'Jika nama penerima kuasa tidak ditemukan', 'text' => 'Pastikan anggota yang ditunjuk sebagai penerima kuasa berstatus anggota aktif dan telah terdaftar di database koperasi.'],
                ['title' => 'Jika formulir surat kuasa terkunci', 'text' => 'Surat kuasa hanya dapat diajukan satu kali per periode agenda RAT. Jika perlu mengubah penerima kuasa, hubungi sekretariat koperasi.'],
                ['title' => 'Jika cetak surat tidak menampilkan kop koperasi', 'text' => 'Gunakan opsi cetak dengan latar belakang grafik (background graphics) aktif pada pengaturan pratinjau cetak browser Anda.'],
            ]),
            self::guide('coop-shu', 'Koperasi', 'Cara memeriksa status SHU', 'Periksa apakah informasi pembagian SHU anggota sudah tersedia pada demo saat ini.', 'SHU', [
                self::step('Buka halaman Sisa Hasil Usaha (SHU)', 'Pilih menu SHU pada panel Koperasi untuk membuka halaman informasi pembagian hasil usaha anggota.', 'Halaman SHU terbuka. Jika periode belum diterbitkan, aplikasi menampilkan pemberitahuan bahwa data belum tersedia.'),
                self::step('Periksa apakah rincian tahun buku tersedia', 'Lihat kartu informasi dan tabel tahun buku. Jangan menganggap angka tersedia jika halaman masih menampilkan keadaan kosong.', 'Rincian hanya dapat dibaca setelah periode SHU diterbitkan oleh koperasi.'),
                self::step('Gunakan cetak atau Excel jika tombol tersedia', 'Jika tombol Cetak atau Excel tampil pada periode yang sudah diterbitkan, gunakan tombol tersebut untuk menyimpan rincian.', 'Pada demo yang belum memiliki data SHU, fitur ini belum dapat dicoba dan tidak boleh dianggap sebagai transaksi yang sudah berjalan.'),
            ], [
                ['title' => 'Jika halaman menyatakan data belum tersedia', 'text' => 'Itu adalah kondisi demo saat ini, bukan kesalahan Anda. Tunggu periode SHU diterbitkan atau konfirmasikan jadwalnya kepada pengurus koperasi.'],
                ['title' => 'Jika nominal setelah periode diterbitkan tidak sesuai', 'text' => 'Simpan bukti transaksi simpanan dan partisipasi Anda, lalu konfirmasikan rincian tersebut kepada pengurus untuk diperiksa.'],
                ['title' => 'Jika tombol cetak atau Excel belum ada', 'text' => 'Fitur belum tersedia untuk keadaan data kosong. Jangan mengulang unduhan; gunakan informasi pada halaman dan tunggu data periode diterbitkan.'],
            ]),
            self::guide('coop-admin-umrah', 'Koperasi', 'Cara memeriksa tabungan Umroh anggota', 'Baca ringkasan, filter, detail tiket, dan status tabungan Umroh tanpa mengubah transaksi.', 'TabunganUmrohAdmin', [
                self::step('Baca ringkasan statistik', 'Masuk ke menu Tabungan Umroh pada panel Pengurus/Admin Koperasi, lalu baca jumlah anggota, jamaah, tabungan aktif, setoran, target, dan tiket terbuka.', 'Admin memahami kondisi ringkas sebelum membuka detail anggota.', self::bakedScreenshots('coop-admin-umrah', '01-statistik-dashboard'), 'Statistik Tabungan Umroh Admin.'),
                self::step('Gunakan filter dan baca tabel', 'Cari anggota atau paket, pilih status bila perlu, lalu tekan Tampilkan. Pada mobile, geser tabel secara horizontal untuk melihat kolom lanjutan.', 'Baris tabungan yang sesuai terlihat dengan paket, jadwal, target, setoran, progress, dan status.', self::bakedScreenshots('coop-admin-umrah', '02-filter-dan-tabel'), 'Pencarian, filter status, dan tabel tabungan.'),
                self::step('Buka detail dan baca tiket/setoran', 'Buka Detail untuk membaca histori setoran dan tiket layanan. Jangan menyimpan mutasi sebelum bukti dan nominal diverifikasi sesuai prosedur.', 'Admin dapat membedakan histori, tiket request, dan form input setoran tanpa mengubah data pada langkah panduan.', self::bakedScreenshots('coop-admin-umrah', '03-detail-dan-input-setoran'), 'Modal detail, tiket, dan input setoran.'),
                self::step('Periksa status dan catatan perubahan', 'Periksa status tabungan serta catatan yang sudah ada. Update Status hanya dilakukan setelah keputusan resmi tercatat.', 'Admin memahami lokasi status dan catatan tanpa melakukan perubahan pada data demo.', self::bakedScreenshots('coop-admin-umrah', '04-status-dan-keamanan'), 'Status tabungan dan tombol Update Status.'),
            ], [
                ['title' => 'Jika bukti transfer setoran tidak jelas atau buram', 'text' => 'Jangan menyimpan mutasi. Gunakan tiket layanan untuk meminta anggota mengunggah ulang bukti transfer asli yang terbaca jelas.'],
                ['title' => 'Jika nominal atau histori tidak cocok', 'text' => 'Jangan mencoba-coba mengubah nominal. Tutup detail dan minta konfirmasi bendahara sebelum memakai form koreksi.'],
                ['title' => 'Jika status perlu diubah', 'text' => 'Perubahan status harus mengikuti keputusan resmi dan dicatat. Panduan ini hanya untuk membaca status dan tidak mengirim perubahan.'],
            ]),
        ];
    }

    /** @return list<string> */
    public static function categories(): array
    {
        return array_values(array_unique(array_map(static fn (array $guide): string => (string) $guide['category'], self::all())));
    }

    /** @return array<string, mixed>|null */
    public static function find(string $id): ?array
    {
        foreach (self::all() as $guide) {
            if ($guide['id'] === $id) {
                return $guide;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function search(string $query = '', string $category = ''): array
    {
        $query = strtolower(trim($query));
        return array_values(array_filter(self::all(), static function (array $guide) use ($query, $category): bool {
            if ($category !== '' && $guide['category'] !== $category) {
                return false;
            }
            if ($query === '') {
                return true;
            }
            return str_contains(strtolower($guide['title'] . ' ' . $guide['summary']), $query);
        }));
    }

    /** @return array<string, mixed> */
    private static function guide(string $id, string $category, string $title, string $summary, string $route, array $steps, array $tips = [], ?array $video = null): array
    {
        return compact('id', 'category', 'title', 'summary', 'route', 'steps', 'tips', 'video');
    }

    /** @return array{mobile: string, desktop: string} */
    private static function bakedScreenshots(string $guideId, string $stepId): array
    {
        $base = 'assets/guides/' . $guideId . '/' . $stepId;

        return [
            'mobile' => $base . '.mobile.png',
            'desktop' => $base . '.desktop.png',
        ];
    }

    /** @return array<string, mixed> */
    private static function step(string $title, string $description, string $result, ?array $screenshots = null, string $alt = ''): array
    {
        return ['title' => $title, 'description' => $description, 'result' => $result, 'screenshots' => $screenshots, 'alt' => $alt];
    }

    /** @return array{src: string, title: string, caption: string} */
    private static function video(string $src, string $title, string $caption): array
    {
        return ['src' => $src, 'title' => $title, 'caption' => $caption];
    }
}
