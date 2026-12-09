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
                self::step('Cari panduan fitur', 'Buka Panduan dari sidebar HRIS, lalu cari judul atau pilih kategori. Pada tiap kartu, pilih Buka panduan untuk melihat langkah dan video.', 'Indeks Panduan Penggunaan dan detail panduan terbuka sesuai akses hrd.guide.view.', self::bakedScreenshots('hrd-dashboard', '04-panduan'), 'Pencarian, kategori, dan kartu Panduan Penggunaan.'),
            ], [
                ['title' => 'Jika menu atau modul kerja tidak muncul', 'text' => 'Hak akses modul disesuaikan dengan peran akun Anda. Hubungi administrator HRD jika membutuhkan akses tambahan.'],
                ['title' => 'Jika ingin kembali ke portal Koperasi', 'text' => 'Gunakan tombol Kelola Koperasi pada bagian atas workspace untuk berpindah ke fitur simpanan atau keanggotaan.'],
            ], self::video(
                'assets/guides/hrd-dashboard/panduan-hrd-dashboard.mp4',
                'Video Panduan: Workspace dan Panduan HRIS',
                'Masuk ke workspace, temukan modul, lalu buka katalog dan detail Panduan Penggunaan.'
            )),
            self::guide('hrd-employee-create', 'Karyawan', 'Cara menambahkan karyawan', 'Buat akun karyawan baru atau tautkan akun yang sudah ada.', 'HRD-Karyawan', [
                self::step('Buka Data Karyawan', 'Masuk dengan akun yang memiliki izin melihat dan mengelola karyawan, lalu dari sidebar HRIS pilih Karyawan. Pada halaman Data Karyawan, pilih Tambah Karyawan.', 'Form tambah karyawan terbuka; tombol ini tidak tersedia bagi akun yang hanya memiliki akses baca.', self::bakedScreenshots('hrd-employee-create', '01-daftar-karyawan'), 'Daftar karyawan dan tombol Tambah Karyawan.'),
                self::step('Pilih sumber akun dan isi identitas', 'Di formulir Tambah Karyawan, pilih Buat akun non-anggota atau Tautkan akun lama, lalu isi kolom identitas yang wajib seperti Nama, No. Pekerja, dan Email.', 'Formulir menampilkan kolom identitas sesuai pilihan sumber akun. Password sementara wajib untuk akun baru.', self::bakedScreenshots('hrd-employee-create', '02-sumber-akun-dan-identitas'), 'Pilihan sumber akun dan identitas awal karyawan.'),
                self::step('Lengkapi data kerja dan organisasi', 'Lanjutkan ke Data ketenagakerjaan, Organisasi dan jadwal, serta BPJS dan rekening bila datanya tersedia. Komponen gaji tidak diatur di form ini: setelah karyawan tersimpan, buka Aksi pada barisnya lalu pilih Kelola gaji.', 'Kolom kerja, jabatan/departemen, grade, lokasi, jadwal, BPJS, dan rekening tampak pada bagian form masing-masing.', self::bakedScreenshots('hrd-employee-create', '03-data-kerja-organisasi-dan-gaji'), 'Data ketenagakerjaan, organisasi, jadwal, dan rekening karyawan.'),
                self::step('Simpan data karyawan', 'Periksa kolom wajib dan pilih Simpan Karyawan satu kali. Setelah penyimpanan berhasil, buka Aksi pada baris karyawan untuk mengelola komponen gaji secara terpisah bila diperlukan.', 'Karyawan yang berhasil dibuat muncul pada daftar. Periksa kembali seluruh kolom wajib sebelum menyimpan agar tidak terjadi duplikasi data.', self::bakedScreenshots('hrd-employee-create', '04-simpan-karyawan'), 'Tombol Simpan Karyawan pada formulir yang belum dikirim.'),
            ], [
                ['title' => 'Jika email atau nomor pekerja sudah digunakan', 'text' => 'Gunakan NIP dan alamat email unik yang belum pernah didaftarkan pada database karyawan.'],
                ['title' => 'Jika menghubungkan anggota koperasi yang sudah ada', 'text' => 'Pilih mode Tautkan akun lama dan masukkan ID anggota yang valid agar data personal tersinkronisasi otomatis.'],
            ], self::video(
                'assets/guides/hrd-employee-create/panduan-karyawan.mp4',
                'Video Panduan: Menambahkan Karyawan',
                'Dari Data Karyawan, buka Tambah Karyawan, lengkapi data, lalu kelola gaji secara terpisah.'
            )),
            self::guide('hrd-login-as', 'Karyawan', 'Cara mencoba sebagai karyawan', 'Gunakan akun Admin untuk melihat tampilan karyawan pada demo.', 'HRD-Karyawan', [
                self::step('Cari karyawan aktif pada Data Karyawan', 'Dari sidebar HRIS buka Karyawan, cari baris karyawan berstatus aktif, lalu buka tombol Aksi pada baris tersebut. Fitur ini memerlukan hrd.employee.manage dan hanya tersedia untuk sesi Admin yang diizinkan.', 'Menu Aksi menampilkan Login sebagai karyawan untuk akun aktif yang dapat dipakai sebagai target uji coba.', self::bakedScreenshots('hrd-login-as', '01-cari-karyawan-tabel'), 'Tabel Karyawan dan menu Aksi untuk akun aktif.'),
                self::step('Pilih Login sebagai karyawan', 'Pilih Login sebagai karyawan, lalu setujui konfirmasi browser yang menyebut OTP dilewati dan sesi Admin disimpan sementara. Fitur hanya aktif di development atau saat HRD_IMPERSONATION_ENABLED diaktifkan; akun pengurus yang dilindungi tidak bisa menjadi target.', 'Workspace beralih ke karyawan terpilih dan banner Mode uji coba menampilkan tombol Kembali ke Admin. Password, OTP, role, dan data karyawan tidak diubah.', self::bakedScreenshots('hrd-login-as', '02-banner-mode-uji-coba'), 'Banner Mode uji coba dan tombol Kembali ke Admin.'),
                self::step('Kembali ke sesi Admin', 'Pilih Kembali ke Admin pada banner kuning. Aplikasi mengakhiri sesi uji coba dan mengembalikan akun Admin ke daftar karyawan.', 'Sesi Admin dipulihkan dan halaman Data Karyawan terbuka kembali.', self::bakedScreenshots('hrd-login-as', '03-kembali-ke-admin'), 'Halaman Data Karyawan setelah kembali ke Admin.'),
            ], [
                ['title' => 'Jika tombol Login as tidak aktif', 'text' => 'Fitur uji coba hanya dapat digunakan pada data karyawan dengan status aktif dan hak akses demo.'],
                ['title' => 'Untuk memastikan kembali ke akun utama', 'text' => 'Selalu periksa banner kuning di atas layar dan klik Kembali ke Admin setelah selesai melakukan uji coba.'],
            ], self::video(
                'assets/guides/hrd-login-as/panduan-login-sebagai-karyawan.mp4',
                'Video Panduan: Mode Uji Coba sebagai Karyawan',
                'Admin yang berwenang dapat masuk sementara sebagai karyawan lalu kembali melalui banner.'
            )),
            self::guide('hrd-attendance', 'Absensi', 'Cara melakukan absensi', 'Catat waktu masuk dan pulang menggunakan webcam dan lokasi perangkat.', 'HRD-Absensi', [
                self::step('Buka halaman Absensi', 'Gunakan akun karyawan aktif yang memiliki izin hrd.attendance.self. Di desktop, pilih Absensi pada sidebar HRIS; di mobile, ketuk Absensi pada navigasi bawah. Tunggu sampai waktu server tampil.', 'Halaman Absensi Saya terbuka dengan status hari kerja dan kontrol absensi sesuai kondisi akun.', self::bakedScreenshots('hrd-attendance', '01-buka-absensi'), 'Judul halaman Absensi Saya pada tampilan mobile.'),
                self::step('Siapkan kamera', 'Jika browser meminta izin kamera, pilih Izinkan. Bila izin sebelumnya ditolak, buka setelan situs pada browser, izinkan Kamera, lalu muat ulang halaman.', 'Bagian Foto webcam bukti absensi menampilkan status Kamera siap dan pratinjau kamera.', self::bakedScreenshots('hrd-attendance', '02-izin-kamera'), 'Status kamera yang ditampilkan aplikasi setelah izin aktif.'),
                self::step('Siapkan lokasi perangkat', 'Jika lokasi ditolak atau belum terbaca, buka setelan situs pada browser, izinkan Lokasi, kembali ke halaman Absensi, lalu pilih Coba lagi lokasi.', 'Bagian Lokasi perangkat menunjukkan lokasi valid atau pesan yang menjelaskan izin/lokasi yang masih dibutuhkan.', self::bakedScreenshots('hrd-attendance', '03-izin-lokasi'), 'Pesan lokasi ditolak dan tombol Coba lagi lokasi pada halaman Absensi.'),
                self::step('Pastikan kamera dan lokasi siap', 'Pastikan status Kamera siap dan Lokasi perangkat valid. Jika salah satu belum siap, tombol absensi tetap nonaktif; ikuti pesan pada halaman untuk memperbaikinya.', 'Aplikasi menampilkan Lokasi siap dan mengaktifkan tombol sesuai status absensi hari ini.', self::bakedScreenshots('hrd-attendance', '04-periksa-kamera-lokasi'), 'Status Kamera siap dan Lokasi siap sebelum absensi dikirim.'),
                self::step('Periksa tombol absensi yang tersedia', 'Periksa waktu server dan status hari ini. Aplikasi menampilkan satu tombol gabungan, seperti Ambil Foto & Absen Masuk atau Ambil Foto & Absen Pulang, sesuai kondisi absensi Anda.', 'Tombol yang benar terlihat untuk tindakan berikutnya; halaman tidak menyediakan tombol Ambil Foto terpisah.', self::bakedScreenshots('hrd-attendance', '05-ambil-foto'), 'Tombol gabungan mengambil foto dan mengirim absensi.'),
                self::step('Kirim absensi satu kali', 'Pastikan framing kamera sudah sesuai, lalu pilih tombol gabungan satu kali. Foto saat ini langsung dikirim bersama waktu server dan lokasi; tidak ada langkah Ambil Foto terpisah.', 'Tunggu hasil yang ditampilkan aplikasi sebelum meninggalkan halaman. Pastikan status absensi hari ini berubah setelah pengiriman berhasil.', self::bakedScreenshots('hrd-attendance', '06-pilih-jenis-absensi'), 'Tombol aksi gabungan untuk mengambil foto dan mengirim absensi.'),
                self::step('Periksa hasil pada halaman', 'Baca pesan berhasil atau gagal yang tampil setelah pengiriman. Jika gagal, perbaiki penyebab yang disebut aplikasi dan pastikan status sebelum mencoba lagi.', 'Status hari ini berubah mengikuti hasil yang disimpan aplikasi.', self::bakedScreenshots('hrd-attendance', '07-tunggu-konfirmasi'), 'Status absensi hari ini setelah hasil diterima.'),
                self::step('Periksa ringkasan dan riwayat', 'Di desktop, gulir ke tabel Riwayat Absensi. Pada mobile 390px, periksa kartu status hari ini; tabel riwayat tidak ditampilkan pada viewport ini.', 'Status hari ini terlihat pada kedua viewport; tabel tanggal dan waktu ditampilkan pada desktop.', self::bakedScreenshots('hrd-attendance', '08-riwayat-absensi'), 'Tabel riwayat pada desktop; kartu status hari ini pada mobile.'),
            ], [
                ['title' => 'Jika permintaan izin tidak muncul', 'text' => 'Buka setelan situs dari browser dan izinkan Kamera serta Lokasi. Muat ulang halaman setelah mengubah izin; jika lokasi masih belum terbaca, pilih Coba lagi lokasi.'],
                ['title' => 'Jika kamera atau lokasi belum siap', 'text' => 'Ikuti pesan status pada halaman. Tombol absensi baru aktif ketika kamera dan lokasi memenuhi pemeriksaan aplikasi.'],
                ['title' => 'Jika belum yakin jenis absensinya', 'text' => 'Lihat status hari ini dan teks tombol gabungan. Tindakan tersebut langsung mengambil foto dan mengirim absensi.'],
            ], self::video(
                'assets/guides/hrd-attendance/panduan-absensi.mp4',
                'Video Panduan: Absensi dengan Kamera dan Lokasi',
                'Siapkan izin browser, periksa status kamera dan lokasi, lalu ikuti tombol absensi gabungan dan status hari ini.'
            )),
            self::guide('hrd-leave', 'Pengajuan', 'Cara mengajukan cuti atau izin', 'Buat pengajuan dan pantau hasil persetujuannya.', 'HRD-Leave', [
                self::step('Periksa saldo cuti dan buka form', 'Desktop: pilih Cuti & Izin pada sidebar HRIS; mobile: ketuk Menu pada navigasi bawah lalu pilih Cuti & Izin (memerlukan izin hrd.leave.self). Periksa sisa kuota cuti tahunan pada kartu saldo, lalu klik tombol Ajukan Cuti.', 'Modal formulir pengajuan cuti dan izin tampil.', self::bakedScreenshots('hrd-leave', '01-saldo-dan-ajukan'), 'Saldo cuti dan tombol pengajuan.'),
                self::step('Pilih jenis dan tanggal pengajuan', 'Tentukan jenis cuti yang tersedia serta masukkan tanggal mulai dan tanggal selesai pengajuan. Untuk sakit atau tanpa upah, gunakan form Izin.', 'Estimasi jumlah hari kerja cuti otomatis terhitung.', self::bakedScreenshots('hrd-leave', '02-jenis-dan-tanggal'), 'Jenis cuti dan rentang tanggal.'),
                self::step('Isi alasan dan lampirkan berkas', 'Tuliskan alasan pengajuan secara jelas dan unggah dokumen pendukung (seperti surat dokter) jika mengajukan izin sakit.', 'Formulir siap dikirim dengan lampiran yang tervalidasi.', self::bakedScreenshots('hrd-leave', '03-alasan-lampiran-estimasi'), 'Alasan, lampiran, estimasi saldo, dan tombol kirim.'),
                self::step('Kirim dan pantau status', 'Klik Kirim Pengajuan, lalu pantau perkembangan status pada tabel Riwayat Pengajuan.', 'Status pengajuan tampil (Menunggu/Disetujui/Ditolak) dan diperbarui setelah atasan meninjau.', self::bakedScreenshots('hrd-leave', '04-riwayat-dan-status'), 'Riwayat cuti/izin dan status approval.'),
            ], [
                ['title' => 'Jika sisa kuota cuti tidak mencukupi', 'text' => 'Pastikan durasi hari pengajuan tidak melebihi sisa saldo cuti Anda, atau pilih opsi izin khusus bila memenuhi kriteria.'],
                ['title' => 'Jika berkas lampiran gagal diunggah', 'text' => 'Pastikan dokumen berformat PDF, JPG, atau PNG dengan ukuran maksimal 2 MB.'],
                ['title' => 'Jika status pengajuan belum diproses', 'text' => 'Pengajuan cuti memerlukan verifikasi atasan langsung. Anda dapat mengingatkan atasan atau bagian HRD jika mendekati tanggal cuti.'],
            ], self::video(
                'assets/guides/hrd-leave/panduan-cuti-izin.mp4',
                'Video Panduan: Cuti dan Izin',
                'Buka pengajuan karyawan, isi tanggal dan alasan, lalu pantau hasil melalui riwayat atau halaman manajemen.'
            )),
            self::guide('hrd-overtime', 'Pengajuan', 'Cara mengajukan dan menyetujui lembur', 'Alur lengkap pengajuan lembur karyawan, persetujuan 3 tahap per role, hingga rekap Manajemen Lembur.', 'HRD-Overtime', [
                self::step('Karyawan: buka menu Lembur dan klik Ajukan Lembur', 'Dari akun Karyawan (contoh: Rina Wulandari), buka menu Lembur pada sidebar HRIS (atau Menu di navigasi bawah mobile, izin hrd.overtime.self), lalu klik tombol Ajukan Lembur.', 'Modal formulir pengajuan lembur terbuka dan siap diisi.', self::bakedScreenshots('hrd-overtime', '01-perintah-dan-ajukan-lembur'), 'Tombol Ajukan Lembur.'),
                self::step('Karyawan: isi tanggal dan rentang jam lembur', 'Masukkan tanggal kerja (contoh: 09/12/2026), jam mulai 17:00, dan jam selesai 20:00. Durasi lembur otomatis terhitung 3 jam tanpa perlu surat perintah lembur.', 'Sistem menggabungkan tanggal dengan jam serta mengaitkan bukti absensi hari yang sama sebagai referensi bila tersedia.', self::bakedScreenshots('hrd-overtime', '02-pilih-perintah-dan-jadwal'), 'Tanggal kerja dan waktu lembur.'),
                self::step('Karyawan: lengkapi jenis pekerjaan dan pilih justifikasi wajib', 'Isi jenis pekerjaan (contoh: Rekonsiliasi Tutup Buku Bulanan) lalu centang minimal satu justifikasi resmi (contoh: Target & Tenggat Waktu Mendesak).', 'Formulir valid dan siap dikirim dengan justifikasi yang dapat diaudit.', self::bakedScreenshots('hrd-overtime', '03-lengkapi-uraian-dan-alasan'), 'Checkbox justifikasi dan jenis pekerjaan.'),
                self::step('Karyawan: kirim pengajuan dan pantau Riwayat Pengajuan', 'Klik tombol Kirim Pengajuan, lalu periksa baris pengajuan baru (contoh: OVT-20261209-001) pada tabel Riwayat Pengajuan Lembur.', 'Pengajuan tercatat dengan status Menunggu Persetujuan (Tahap 1/3 di Manager SDM).', self::bakedScreenshots('hrd-overtime', '04-kirim-dan-pantau-status'), 'Tombol kirim dan riwayat pengajuan lembur.'),
                self::step('Manager SDM: setujui Tahap 1/3 di Approval HRD', 'Masuk sebagai Manager SDM, buka menu Approval HRD (Inbox Approval), periksa detail lembur Rina Wulandari (OVT-20261209-001, 3 jam), lalu klik tombol Setujui.', 'Tahap 1/3 selesai; pengajuan diteruskan ke antrean Bendahara I/II (Tahap 2/3).'),
                self::step('Bendahara I/II: setujui Tahap 2/3 di Approval HRD', 'Masuk sebagai Bendahara I atau Bendahara II, buka Approval HRD. Baris OVT-20261209-001 baru muncul setelah disetujui Manager SDM. Periksa rincian lalu klik Setujui.', 'Tahap 2/3 selesai; pengajuan diteruskan ke persetujuan final Ketua atau Admin (Tahap 3/3).'),
                self::step('Ketua / Admin: beri persetujuan final Tahap 3/3', 'Masuk sebagai Ketua atau Admin, buka Approval HRD, periksa riwayat persetujuan dua tahap sebelumnya, lalu klik tombol Setujui.', 'Status resmi pengajuan OVT-20261209-001 berubah menjadi Disetujui dan jam lembur tervalidasi.'),
                self::step('Admin / Bendahara: pantau rekap, SPKL PDF, dan Ekspor Excel di Manajemen Lembur', 'Buka menu Manajemen Lembur (khusus Admin dan Bendahara) untuk mengatur batas jam bulanan, memeriksa rekap lembur tervalidasi, mencetak dokumen PDF SPKL, serta mengekspor Excel untuk kebutuhan Payroll.', 'Rekap lembur terverifikasi, dokumen SPKL tersedia, dan jam lembur siap masuk perhitungan Payroll.'),
            ], [
                ['title' => 'Jika tombol Ajukan Lembur tidak muncul', 'text' => 'Pastikan akun Anda memiliki profil karyawan aktif dan izin hrd.overtime.self.'],
                ['title' => 'Jika jam lembur ditolak formulir', 'text' => 'Pastikan jam selesai lebih besar dari jam mulai, tidak bertabrakan dengan jam kerja reguler, dan minimal satu justifikasi sudah dicentang.'],
                ['title' => 'Jika antrean belum muncul di Bendahara atau Ketua', 'text' => 'Persetujuan lembur berjalan berurutan tanpa loncat tahap: 1. Manager SDM → 2. Bendahara I/II → 3. Ketua / Admin.'],
            ], self::video(
                'assets/guides/hrd-overtime/panduan-lembur.mp4',
                'Video Panduan Interaktif: Pengajuan Lembur & Persetujuan 3 Tahap',
                'Panduan langkah demi langkah dari sudut pandang Karyawan, Manager SDM, Bendahara I/II, Ketua/Admin, hingga Manajemen Lembur dengan contoh data lengkap.'
            )),
            self::guide('hrd-business-trip', 'Pengajuan', 'Cara mengajukan dinas dan laporan biaya', 'Buat pengajuan perjalanan dinas luar kota, approval 3 tahap, cetak SPPD, klaim settlement, hingga pembayaran reimbursement lunas.', 'HRD-BusinessTrip', [
                self::step('Karyawan: buka menu Perjalanan Dinas dan klik Ajukan perjalanan', 'Dari akun Karyawan (contoh: Rina Wulandari), buka menu Perjalanan Dinas pada sidebar HRIS (izin hrd.trip.self), lalu klik tombol + Ajukan perjalanan.', 'Modal formulir pengajuan perjalanan dinas terbuka bersama panel estimasi biaya SK.', self::bakedScreenshots('hrd-business-trip', '01-ajukan-dinas'), 'Tombol Ajukan Dinas.'),
                self::step('Karyawan: isi jadwal tugas dan periksa estimasi SK otomatis', 'Masukkan nama perjalanan (contoh: Audit Cabang Dumai) serta tanggal mulai–selesai. Sistem menghitung estimasi hak terima otomatis; hotel dipesan dan diinput Admin sehingga tidak mengurangi hak terima karyawan.', 'Estimasi hak terima karyawan tampil transparan sesuai SK perjalanan dinas.', self::bakedScreenshots('hrd-business-trip', '02-formulir-tugas-dan-tujuan'), 'Nama, tanggal, tujuan, dan lokasi dinas.'),
                self::step('Karyawan: lengkapi tujuan, rute, unggah surat tugas, lalu kirim', 'Scroll ke bawah pada formulir, isi maksud tujuan, kota asal/tujuan (Dumai), unggah surat tugas PDF, lalu klik Kirim untuk approval.', 'Baris pengajuan baru (contoh: BT-20261209-001) masuk tabel Riwayat perjalanan dinas dan siap diproses tahap 1.', self::bakedScreenshots('hrd-business-trip', '03-transportasi-hotel-dokumen'), 'Transportasi, hotel, dan dokumen perintah dinas.'),
                self::step('Admin HRD → Bendahara → Ketua: persetujuan berjenjang 3 tahap & cetak SPPD', 'Admin HRD menyetujui Tahap 1/3 di Management Dinas, Bendahara menyetujui Tahap 2/3 di Detail Perjalanan Dinas, lalu Ketua memberi persetujuan akhir Tahap 3/3. Setelah disetujui, dokumen SPPD siap dicetak.', 'Status dinas aktif, SPPD tersedia untuk dicetak, dan tombol Isi Klaim / Deklarasi otomatis terbuka bagi karyawan.', self::bakedScreenshots('hrd-business-trip', '04-riwayat-dan-cetak-sppd'), 'Riwayat, cetak klaim, dan SPPD.'),
                self::step('Karyawan: isi Klaim / Settlement biaya riil dan unggah struk', 'Buka tab Klaim Reimburse Dinas, klik Isi Klaim / Deklarasi pada baris BT-20261209-001, masukkan nominal biaya riil (contoh: Rp 575.000), unggah bukti struk PDF/foto, lalu klik Kirim klaim untuk verifikasi.', 'Deklarasi biaya tercatat dan masuk antrean verifikasi Admin & Bendahara.', self::bakedScreenshots('hrd-business-trip', '05-klaim-settlement-biaya'), 'Tombol Isi Klaim / Deklarasi untuk reimbursement.'),
                self::step('Admin & Bendahara: input hotel kantor, verifikasi settlement, dan catat pembayaran', 'Admin menginput biaya hotel aktual kantor (terpisah dari hak terima karyawan), Bendahara memverifikasi settlement, lalu membuka menu Pembayaran Reimbursement untuk klik Catat pembayaran, mengisi tanggal/referensi, dan mengunggah bukti transfer.', 'Pembayaran manual reimbursement tersimpan dengan status Sudah dibayar dan terpisah dari gaji bulanan.'),
                self::step('Karyawan: cek status Lunas dan cetak Settlement', 'Kembali ke akun Karyawan pada tab Klaim Reimburse Dinas untuk melihat status Lunas beserta referensi pembayaran, lalu klik Cetak Settlement bila diperlukan.', 'Bukti settlement reimbursement lunas tersedia dan dapat dicetak sewaktu-waktu.'),
            ], [
                ['title' => 'Jika dokumen surat tugas gagal diunggah', 'text' => 'Pastikan format berkas berupa PDF atau gambar (JPG/PNG) dengan ukuran tidak melebihi 5 MB.'],
                ['title' => 'Jika tombol Cetak SPPD atau Isi Klaim belum aktif', 'text' => 'Pastikan seluruh 3 tahap persetujuan (Admin HRD → Bendahara → Ketua) sudah disetujui berurutan.'],
                ['title' => 'Jika ada biaya hotel yang dipesan kantor', 'text' => 'Biaya hotel aktual diinput oleh Admin saat verifikasi settlement dan tidak mengurangi hak terima reimbursement karyawan.'],
            ], self::video(
                'assets/guides/hrd-business-trip/panduan-perjalanan-dinas.mp4',
                'Video Panduan Interaktif: Perjalanan Dinas & Pembayaran Reimbursement (7 POV)',
                'Simulasi lengkap dengan 2 suara VO: pengajuan SPPD Karyawan, approval 3 tahap (Admin HRD, Bendahara, Ketua), klaim settlement, verifikasi hotel, hingga pembayaran reimbursement lunas.'
            )),
            self::guide('hrd-business-trip-reimburse', 'Pengajuan', 'Pembayaran Reimbursement Dinas', 'Temukan halaman pembayaran, baca status reimbursement yang sudah diverifikasi, dan pahami izin baca serta izin catat pembayaran.', 'HRD-BusinessTrip-Reimbursements', [
                self::step('Buka Pembayaran Reimbursement', 'Desktop: dari sidebar HRIS pilih Pembayaran Reimbursement. Mobile: ketuk Menu pada navigasi bawah untuk membuka daftar menu, lalu pilih Pembayaran Reimbursement. Tautan header Management Dinas hanya tersedia bagi akun yang juga memiliki izin membuka Management.', 'Halaman tampil jika akun memiliki hrd.trip.reimbursement.view; item sidebar memakai izin baca route yang sama.', self::bakedScreenshots('hrd-business-trip-reimburse', '01-temukan-menu-pembayaran'), 'Item sidebar desktop dan daftar menu yang dibuka dari navigasi bawah.'),
                self::step('Periksa daftar dan status pembayaran', 'Pada halaman Pembayaran Reimbursement Dinas, gunakan filter Status pembayaran lalu pilih Tampilkan. Baca nomor perjalanan, karyawan, hak terima, tanggal/referensi, pencatat, dan bukti.', 'Hanya klaim yang sudah diverifikasi dan memiliki nominal reimbursement yang masuk daftar. Jika belum ada klaim terverifikasi, daftar tampil kosong.', self::bakedScreenshots('hrd-business-trip-reimburse', '02-buka-daftar-pembayaran'), 'Filter dan daftar Pembayaran Reimbursement Dinas.'),
                self::step('Bedakan hak baca dari hak catat', 'Hak baca default tersedia untuk Bendahara, Ketua, dan Auditor; super_admin atau role lain bergantung pada grant aktif. Ketua dan Auditor secara default hanya memeriksa status dan bukti.', 'Pemegang izin baca membuka halaman; tombol atau aksi catat tidak muncul tanpa grant pembayaran.', self::bakedScreenshots('hrd-business-trip-reimburse', '03-periksa-akses-baca'), 'State halaman dengan hak baca tanpa hak catat.'),
                self::step('Catat pembayaran hanya jika berhak', 'Aksi catat pembayaran memerlukan hrd.trip.reimbursement.pay, yang default diberikan kepada Bendahara dan super_admin. Nama role Admin atau payroll_admin sendiri tidak membuktikan grant ini.', 'Jika ada baris terverifikasi dan grant bayar aktif, aksi catat tersedia pada baris itu. Jika daftar masih kosong, tombol catat pembayaran belum ditampilkan.', self::bakedScreenshots('hrd-business-trip-reimburse', '04-akses-catatan-pembayaran'), 'Halaman Pembayaran Reimbursement untuk akun Bendahara.'),
            ], [
                ['title' => 'Kenapa menu Pembayaran Reimbursement tidak terlihat?', 'text' => 'Pastikan akun memiliki hrd.trip.reimbursement.view. Desktop menampilkan entry di sidebar; di mobile ketuk Menu pada navigasi bawah untuk membuka daftar menu.'],
                ['title' => 'Kenapa tombol catat pembayaran belum ada?', 'text' => 'Selain permission bayar, perlu ada baris klaim yang sudah diverifikasi dan memenuhi syarat pembayaran. State daftar kosong tidak menampilkan aksi catat.'],
                ['title' => 'Apakah tautan Management selalu tersedia?', 'text' => 'Tidak. Jalur header hanya untuk pemegang hrd.trip.review yang juga memiliki hrd.trip.reimbursement.view; sidebar dan menu mobile menjadi jalur langsung.'],
            ], self::video(
                'assets/guides/hrd-business-trip/panduan-perjalanan-dinas.mp4',
                'Video Panduan Interaktif: Perjalanan Dinas & Pembayaran Reimbursement (7 POV)',
                'Menampilkan alur lengkap dari pengajuan SPPD, klaim settlement, verifikasi hotel oleh Admin/Bendahara, hingga pencatatan pembayaran reimbursement lunas.'
            )),
            self::guide('hrd-payroll-workflow', 'Payroll', 'Alur payroll dari draft sampai pembayaran', 'Pahami urutan buat periode draft, hitung gaji, review, persetujuan, finalisasi, hingga pencatatan pembayaran manual.', 'HRD-Payroll', [
                self::step('1. Buat periode dan hitung draft', 'Dari sidebar HRIS pilih Payroll (hrd.payroll.prepare), lalu gunakan Buat Periode Draft. Jalankan Hitung Draft pada baris periode.', 'Sistem menyusun perhitungan draft berdasarkan menit berbayar (absensi valid, libur nasional, sakit/cuti berbayar, dinas disetujui) dan komponen gaji aktif.', self::bakedScreenshots('hrd-payroll-workflow', '01-buat-periode-dan-hitung-draft'), 'Menu Payroll, periode, dan aksi hitung draft.'),
                self::step('2. Tinjau hasil di halaman Review', 'Dari Payroll pilih Buka Review, atau pada baris periode pilih Review / Tinjau Persetujuan (hrd.payroll.review). Periksa total, potongan, kontribusi, dan blocker.', 'Admin atau Bendahara yang berizin dapat meninjau koreksi atau adjustment terpisah sebelum mengajukan persetujuan.', self::bakedScreenshots('hrd-payroll-workflow', '02-tinjau-hasil-review'), 'Tautan dari Payroll ke Review dan hasil pemeriksaan.'),
                self::step('3. Ajukan dan putuskan persetujuan', 'Pada Review ajukan persetujuan setelah blocker selesai. Approver membuka sidebar HRIS → Approval (hrd.approval.inbox), memilih Detail pada permohonan yang ditugaskan, lalu meninjau revisi.', 'Status periode berubah menjadi Disetujui setelah keputusan approver yang berwenang tercatat. Jika data berubah, buat revisi draft baru sesuai alur yang berlaku.', self::bakedScreenshots('hrd-payroll-workflow', '03-ajukan-dan-putuskan'), 'Jalur Review ke Inbox Approval dan detail keputusan.'),
                self::step('4. Periksa Gate Kesiapan Produksi', 'Dari Payroll pilih Gate Produksi untuk melihat kesiapan (hrd.payroll.release.view). Halaman ini hanya menampilkan gate; finalisasi tetap fail-closed sampai gate terpisah diterima dan diaktifkan.', 'Dokumen gaji hanya dapat difinalisasi melalui gate yang sudah diterima; halaman Gate sendiri tidak mengaktifkan finalisasi.', self::bakedScreenshots('hrd-payroll-workflow', '04-gate-kesiapan-produksi'), 'Gate Kesiapan Produksi dan status yang tampil.'),
                self::step('5. Buka Pembayaran Payroll', 'Pemegang hrd.payroll.payment.view membuka Pembayaran Payroll dari sidebar, Payroll → Pembayaran, atau tautan Pembayaran pada slip final. Periksa akses dan periode sebelum mengunduh atau mencatat pembayaran.', 'Pembayaran hanya tersedia sesuai permission route dan data final. Jika belum ada periode final, daftar pembayaran tampil kosong.', self::bakedScreenshots('hrd-payroll-workflow', '05-pembayaran-manual'), 'Halaman Pembayaran Payroll beserta filter periode.'),
                self::step('6. Buka Slip Gaji Saya', 'Akun dengan izin hrd.payroll.self membuka sidebar HRIS → Slip Gaji Saya, lalu memilih Lihat Slip pada periode final yang tersedia. Admin membuka slip periode dari Payroll → baris final → Lihat Slip (hrd.payroll.review).', 'Slip hanya tampil sesuai akses pemilik atau akses review. Jika belum ada periode final, daftar slip tampil kosong.', self::bakedScreenshots('hrd-payroll-workflow', '06-slip-gaji-saya'), 'Slip Gaji Saya dan state belum ada slip final.'),
                self::step('7. Tinjau Aturan PPh21', 'Pemegang hrd.payroll.tax.view membuka Aturan PPh21 dari sidebar; jalur alternatifnya Komponen Gaji → tab Pajak → Kelola aturan PPh21. Default role route: super_admin, payroll_admin, dan bendahara.', 'Tinjau versi, masa berlaku, dan sumber sebelum perubahan. Pastikan versi dan masa berlaku aturan pajak sudah diverifikasi sebelum menyimpan perubahan.', self::bakedScreenshots('hrd-payroll-workflow', '07-aturan-pph21'), 'Form aturan PPh21 aktual tanpa perubahan tersimpan.'),
            ], [
                ['title' => 'Jika tombol Finalisasi belum tersedia', 'text' => 'Finalisasi produksi berjalan dalam mode fail-closed. Pastikan periode sudah berstatus Disetujui dan seluruh tahapan pada Gate Kesiapan Produksi telah diterima lalu diaktifkan secara terpisah.'],
                ['title' => 'Jika ada lembur terlambat atau komponen bernilai nol', 'text' => 'Selesaikan konfirmasi pada halaman Review lalu jalankan Hitung Ulang Draft secara eksplisit agar snapshot perhitungan dan revisi terbaru sinkron.'],
                ['title' => 'Jika ada perbedaan hari libur atau cuti bersama', 'text' => 'Periksa menu Kalender Payroll sebelum menghitung draft. Hanya libur nasional yang otomatis menambah menit berbayar; cuti bersama memerlukan peninjauan manual.'],
            ], self::video(
                'assets/guides/hrd-payroll-workflow/panduan-payroll.mp4',
                'Video Panduan Interaktif: Alur Payroll dari Draft sampai Pembayaran',
                'Alur lengkap dari Buat Periode Draft, Hitung Draft, Review, Inbox Approval, Gate Kesiapan Produksi, Pembayaran Manual, Slip Gaji Saya, hingga Aturan PPh21 beserta syarat izinnya.'
            )),
            self::guide('hrd-payroll-calendar', 'Payroll', 'Cara mengelola kalender payroll', 'Perbarui hari libur, periksa tanggal yang memengaruhi perhitungan gaji, dan lakukan koreksi bila diperlukan.', 'HRD-Payroll-Calendar', [
                self::step('Buka kalender payroll', 'Pemegang hrd.payroll.prepare dari sidebar HRIS pilih Payroll, lalu tombol Kelola Kalender Payroll. Pilih tahun yang ingin diperiksa.', 'Daftar kalender kerja dan hari libur untuk tahun yang dipilih tampil di halaman.', self::bakedScreenshots('hrd-payroll-calendar', '01-buka-kalender-payroll'), 'Payroll dan tombol Kelola Kalender Payroll.'),
                self::step('Ambil pembaruan hari libur', 'Pada halaman Kalender Payroll pilih Ambil Pembaruan untuk mengisi daftar hari libur nasional. Proses ini memperbarui kalender, bukan langsung menghitung gaji.', 'Tanggal hari libur nasional tampil di daftar dan tersimpan untuk digunakan pada perhitungan payroll.', self::bakedScreenshots('hrd-payroll-calendar', '02-ambil-pembaruan'), 'Aksi Ambil Pembaruan pada kalender.'),
                self::step('Periksa hasil sebelum menghitung payroll', 'Periksa tanggal, nama hari libur, dan keterangan sumber. Jangan melanjutkan jika ada tanggal yang belum sesuai dengan pengumuman resmi.', 'Admin dapat memastikan kalender yang dipakai payroll sudah benar sebelum periode gaji dihitung.', self::bakedScreenshots('hrd-payroll-calendar', '03-periksa-hasil'), 'Tanggal, nama, sumber, dan status hari libur.'),
                self::step('Tambah atau ubah tanggal bila diperlukan', 'Jika ada perbedaan, pilih Tambah / Ubah Tanggal, isi nama dan jenis tanggal, lalu tuliskan alasan perubahan sebelum menyimpan.', 'Perubahan tersimpan dengan catatan sehingga dapat ditelusuri kembali saat diperlukan.', self::bakedScreenshots('hrd-payroll-calendar', '04-tambah-atau-ubah-tanggal'), 'Form Tambah atau Ubah Tanggal dan kolom alasan.'),
            ], [
                ['title' => 'Jika pembaruan tidak berhasil', 'text' => 'Periksa kembali daftar yang sudah tersimpan. Jika masih ada kalender tahun tersebut, sistem tetap dapat memakainya. Jika kosong, lengkapi tanggal secara manual sebelum menghitung payroll.'],
                ['title' => 'Jika tanggal resmi berbeda', 'text' => 'Bandingkan dengan pengumuman resmi pemerintah, lalu gunakan Tambah / ubah tanggal dan tuliskan alasan yang jelas.'],
                ['title' => 'Jika ragu memasukkan tanggal', 'text' => 'Jangan menghitung payroll terlebih dahulu. Minta konfirmasi Admin HRD atau bagian keuangan agar tanggal yang tersimpan benar.'],
            ], self::video(
                'assets/guides/hrd-payroll-calendar/panduan-kalender-payroll.mp4',
                'Video Panduan: Kalender Payroll',
                'Buka kalender dari Payroll, ambil pembaruan, tinjau daftar, lalu catat koreksi dengan alasan.'
            )),
            self::guide('hrd-master-data', 'Master Data', 'Master Data dan Organisasi', 'Temukan struktur organisasi, daftar karyawan, komponen gaji, dan dokumen karyawan melalui menu yang sesuai.', 'HRD-Organisasi', [
                self::step('Buka Organisasi', 'Dari sidebar HRIS pilih Organisasi. Route HRD-MasterData-Index adalah alias kompatibilitas ke halaman yang sama; tidak ada menu kedua.', 'Halaman menampilkan ringkasan departemen, jabatan, grade, lokasi kerja, jadwal, dan kebijakan. Akses baca memerlukan hrd.master.view.', self::bakedScreenshots('hrd-master-data', '01-organisasi'), 'Ringkasan master data dan daftar organisasi.'),
                self::step('Buka daftar Karyawan', 'Dari sidebar HRIS pilih Karyawan untuk mencari profil karyawan. Pilih Tambah Karyawan hanya jika akun memiliki izin pengelolaan.', 'Daftar dibaca melalui hrd.employee.view; pembuatan atau perubahan data memerlukan hrd.employee.manage.', self::bakedScreenshots('hrd-master-data', '02-data-karyawan'), 'Daftar Karyawan dan tombol Tambah Karyawan.'),
                self::step('Periksa Komponen Gaji', 'Buka Komponen Gaji dari sidebar, atau dari Payroll pilih Atur Komponen Gaji. Untuk riwayat master payroll, gunakan Riwayat Komponen Gaji.', 'Halaman riwayat memerlukan hrd.payroll.component.view; perubahan assignment karyawan memerlukan grant terpisah hrd.payroll.component.assign.', self::bakedScreenshots('hrd-master-data', '03-komponen-gaji'), 'Komponen gaji dan ringkasan karyawan.'),
                self::step('Buka Dokumen Karyawan', 'Dari sidebar HRIS pilih Dokumen Karyawan, pilih karyawan, dan lihat dokumen yang sudah diunggah. Pengunggahan hanya untuk akun berizin pengelolaan.', 'Route admin dokumen memerlukan hrd.employee.manage. Jika belum ada dokumen yang diunggah untuk karyawan terpilih, daftar tampil kosong.', self::bakedScreenshots('hrd-master-data', '04-dokumen-karyawan'), 'Form Dokumen Karyawan dan state daftar kosong.'),
            ], [
                ['title' => 'Jika menu master data tidak muncul', 'text' => 'Menu mengikuti grant akun. Periksa Role & Akses atau minta administrator HRD memberikan izin yang sesuai.'],
                ['title' => 'Jika komponen tidak dapat diubah', 'text' => 'Izin membaca komponen berbeda dari izin assignment. Pastikan akun memiliki grant pengelolaan yang tepat sebelum menyimpan perubahan.'],
            ], self::video(
                'assets/guides/hrd-master-data/panduan-master-data-organisasi.mp4',
                'Video Panduan: Master Data dan Organisasi',
                'Temukan halaman Organisasi, Karyawan, Komponen Gaji, dan Dokumen Karyawan beserta perbedaan izin baca dan kelola.'
            )),
            self::guide('hrd-ess', 'ESS', 'Beranda dan layanan karyawan', 'Gunakan Beranda Saya, Profil Saya, Unduhan Saya, serta tautan cepat ke layanan pribadi sesuai izin akun.', 'HRD-ESS', [
                self::step('Buka Beranda Saya', 'Desktop: pilih Beranda Saya pada sidebar HRIS. Mobile: pilih Beranda pada navigasi bawah atau ketuk Menu untuk membuka daftar menu, lalu pilih Beranda Saya.', 'Route ESS memerlukan hrd.ess.self dan profil karyawan aktif. Jika relasi karyawan belum aktif, aplikasi menampilkan pemberitahuan profil belum tersedia.', self::bakedScreenshots('hrd-ess', '01-beranda-saya'), 'Beranda Saya pada akun karyawan aktif.'),
                self::step('Periksa dan kelola Profil Saya', 'Dari sidebar HRIS pilih Profil Saya; di mobile ketuk Menu pada navigasi bawah untuk membuka daftar menu, lalu pilih Profil Saya. Periksa field sebelum menyimpan perubahan profil sendiri.', 'Profil hanya dapat diakses oleh akun pemilik dengan hrd.ess.self. Pastikan perubahan data sudah benar sebelum menekan tombol simpan.', self::bakedScreenshots('hrd-ess', '02-profil-saya'), 'Form profil karyawan aktual tanpa perubahan tersimpan.'),
                self::step('Buka Unduhan Saya', 'Dari sidebar HRIS pilih Unduhan Saya; pada mobile temukan item tersebut di menu lengkap. Unduh dokumen hanya jika berkas tersedia.', 'Halaman menampilkan daftar dokumen yang memang diterbitkan untuk akun tersebut. Jika belum ada dokumen yang diterbitkan HRD, daftar tampil kosong.', self::bakedScreenshots('hrd-ess', '03-unduhan-saya'), 'Halaman Unduhan Saya pada akun karyawan.'),
                self::step('Gunakan layanan dari menu atau kartu cepat', 'Dari Beranda Saya pilih kartu Cuti & Izin, Lembur, Perjalanan Dinas, atau Absensi; menu sidebar juga menyediakan jalur langsung. Setiap modul tetap memeriksa izin sendiri.', 'Pengajuan dan data pribadi hanya tampil bagi pemilik akun; tombol yang mengubah data mengikuti permission modul terkait.', self::bakedScreenshots('hrd-ess', '04-cuti-dan-izin'), 'Halaman Cuti & Izin employee setelah dibuka dari menu HRIS.'),
            ], [
                ['title' => 'Jika profil karyawan belum tersedia', 'text' => 'Pastikan akun dihubungkan ke profil HRIS aktif. Hubungi Admin HRD; jangan mencoba membuat profil baru dari halaman ESS.'],
                ['title' => 'Jika Unduhan Saya kosong', 'text' => 'Dokumen baru tampil setelah diterbitkan atau dibagikan ke akun Anda oleh HRD.'],
            ], self::video(
                'assets/guides/hrd-ess/panduan-layanan-karyawan.mp4',
                'Video Panduan: Layanan Karyawan',
                'Buka Beranda Saya, Profil Saya, dan Unduhan Saya, lalu masuk ke layanan pribadi melalui kartu cepat atau menu.'
            )),
            self::guide('hrd-reporting', 'Laporan', 'Dashboard dan Laporan HRD', 'Baca ringkasan tenaga kerja dan gunakan filter tanggal untuk melihat laporan operasional HRD.', 'HRD-Reporting', [
                self::step('Buka Dashboard & Laporan', 'Dari sidebar HRIS pilih Dashboard & Laporan. Menu ini mengikuti izin hrd.dashboard.view.', 'Ringkasan HRD serta panel laporan yang diizinkan untuk akun tampil di halaman.', self::bakedScreenshots('hrd-reporting', '01-ringkasan-hrd'), 'Ringkasan metrik Dashboard & Laporan HRD.'),
                self::step('Pilih rentang tanggal dan tampilkan hasil', 'Pada panel laporan, isi tanggal mulai dan selesai lalu pilih Tampilkan. Gunakan rentang yang sesuai dengan kebutuhan pemeriksaan.', 'Tabel memakai filter yang dipilih. Jika belum ada data pada rentang tersebut, tabel tampil kosong.', self::bakedScreenshots('hrd-reporting', '02-filter-laporan'), 'Filter tanggal dan panel laporan aktual.'),
                self::step('Unduh hasil jika tersedia', 'Periksa judul laporan dan periode pada tabel, lalu pilih Download Excel bila hasil dan tombol unduh tersedia.', 'Ekspor mengikuti data dan permission akun; tombol unduh hanya aktif jika data laporan tersedia.', self::bakedScreenshots('hrd-reporting', '03-hasil-laporan'), 'Tabel laporan, filter, dan tombol Download Excel.'),
            ], [
                ['title' => 'Jika laporan tidak memiliki baris', 'text' => 'Periksa rentang tanggal dan tunggu sampai sumber data terkait tersedia. Jangan menyimpulkan ada data hanya dari kartu ringkasan.'],
                ['title' => 'Jika menu laporan tidak muncul', 'text' => 'Minta Admin HRD memeriksa grant hrd.dashboard.view untuk akun Anda.'],
            ], self::video(
                'assets/guides/hrd-reporting/panduan-laporan-hrd.mp4',
                'Video Panduan: Dashboard dan Laporan HRD',
                'Baca ringkasan, atur filter tanggal, tampilkan tabel, dan unduh laporan jika tersedia.'
            )),
            self::guide('hrd-approval-notifications', 'Approval', 'Approval dan Notifikasi', 'Temukan daftar tindakan yang menunggu keputusan dan periksa pemberitahuan HRD.', 'HRD-Approval', [
                self::step('Buka Inbox Approval', 'Dari sidebar HRIS pilih Approval. Beranda Saya juga dapat menautkan ke halaman ini melalui pemberitahuan atau kartu terkait.', 'Route Inbox memerlukan hrd.approval.inbox; daftar menunjukkan permohonan sesuai penugasan approver yang aktif.', self::bakedScreenshots('hrd-approval-notifications', '01-inbox-approval'), 'Halaman Inbox Approval dengan daftar permohonan menunggu keputusan.'),
                self::step('Periksa detail sebelum mengambil tindakan', 'Pada baris permohonan, buka Detail lalu baca pemohon dan langkah persetujuan. Gunakan Setujui, Kembalikan, atau Tolak hanya jika Anda approver untuk tahap itu.', 'Keputusan tersimpan hanya setelah tindakan yang sah dilakukan. Pastikan rincian permohonan sudah diperiksa sebelum memilih tindakan.', self::bakedScreenshots('hrd-approval-notifications', '02-keputusan-permohonan'), 'Aksi yang tersedia di Inbox Approval tanpa dipilih.'),
                self::step('Buka Notifikasi', 'Dari sidebar HRIS pilih Notifikasi. Alternatifnya, pada Beranda Saya pilih Lihat semua pada kartu notifikasi.', 'Route Notifikasi memerlukan hrd.notification.view; jika belum ada pemberitahuan terbaru, daftar tampil kosong.', self::bakedScreenshots('hrd-approval-notifications', '03-notifikasi'), 'Halaman Notifikasi dengan state kosong aktual.'),
            ], [
                ['title' => 'Jika tombol keputusan tidak tersedia', 'text' => 'Akun mungkin tidak ditugaskan pada tahap approval saat ini. Periksa approver yang tercatat atau minta Admin HRD meninjau penugasan.'],
                ['title' => 'Jika inbox kosong', 'text' => 'Belum ada permohonan yang menunggu keputusan Anda saat ini.'],
            ], self::video(
                'assets/guides/hrd-approval-notifications/panduan-approval-notifikasi.mp4',
                'Video Panduan: Approval dan Notifikasi',
                'Buka Inbox Approval, periksa detail beserta tahap kewenangan, lalu tinjau notifikasi HRD.'
            )),
            self::guide('hrd-access-roles', 'Akses', 'Role dan Akses HRD', 'Tinjau role HRIS, daftar permission, dan tingkat aksesnya sebelum mengelola perubahan.', 'Access-Role', [
                self::step('Buka Role & Akses', 'Dari sidebar HRIS pilih Role & Akses. Pada mobile, ketuk Menu pada navigasi bawah untuk membuka daftar menu, lalu pilih Role & Akses. Halaman memerlukan izin access.role.view.', 'Halaman awal menampilkan tab Koperasi dan HRIS. Tombol Peran baru memerlukan access.role.manage.', self::bakedScreenshots('hrd-access-roles', '01-menu-role-akses'), 'Sidebar desktop dan drawer Menu mobile.'),
                self::step('Pilih daftar role HRIS', 'Pilih tab HRIS di samping Koperasi untuk memuat role HRIS. Pilih nama role yang ingin diperiksa; panel detail menampilkan ruang kerja dan akun yang terhubung.', 'Tab HRIS menampilkan daftar role HRIS bawaan beserta role khusus yang aktif. Periksa tab aktif sebelum membaca daftar karena role Koperasi dan HRIS dipisahkan.', self::bakedScreenshots('hrd-access-roles', '02-pilih-role'), 'Tab HRIS aktif dan daftar role HRIS aktual.'),
                self::step('Tinjau permission dan tingkat akses', 'Pada detail role, baca kelompok permission, tanda centang, dan tingkat akses sebelum menyimpulkan kemampuan role. Role sistem dilindungi; jangan ubah atau simpan pada langkah panduan ini.', 'Panel izin menunjukkan permission aktual. Membuat role khusus atau mengubah penugasan memerlukan access.role.manage; periksa detail role dengan cermat sebelum mengubah penugasan.', self::bakedScreenshots('hrd-access-roles', '03-permission-aktif'), 'Kelompok izin dan level akses aktual pada role HRIS.'),
            ], [
                ['title' => 'Jika daftar role kosong', 'text' => 'Pastikan tab HRIS aktif, lalu muat ulang daftar. Hubungi Admin jika role yang seharusnya tersedia tetap tidak muncul.'],
                ['title' => 'Jika Anda perlu membuat atau mengubah role', 'text' => 'Pastikan hak access.role.manage tersedia dan gunakan role khusus. Role sistem tidak dapat diubah dari halaman ini.'],
            ], self::video(
                'assets/guides/hrd-access-roles/panduan-role-akses.mp4',
                'Video Panduan: Role dan Akses HRD',
                'Buka Role & Akses, pilih tab HRIS, lalu tinjau permission dan level akses pada detail role.'
            )),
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
