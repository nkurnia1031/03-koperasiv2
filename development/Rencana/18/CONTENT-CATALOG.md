# Katalog Konten Panduan Pengguna KJPPT

Status: **selesai untuk katalog alur baseline dan kontrak operasional; seluruh 12 alur telah diperkaya sedetail standar Absensi**.

Katalog ini merupakan *single source of truth* untuk seluruh panduan pengguna pada aplikasi Super App KJPPT (HRIS dan Koperasi). Sumber runtime berada di `app/HRD/Modules/Guide/GuideCatalog.php`.

---

## 1. Matriks Inventaris Alur Panduan

| ID Panduan | Kategori | Audience | Tujuan Pengguna | Route | Status Gambar | Status Bisnis |
|---|---|---|---|---|---|---|
| `hrd-dashboard` | HRIS | Semua pengguna HRIS | Mengenal dashboard, membaca ringkasan kehadiran, dan berpindah modul | `HRD-Dashboard` | Pending 18B (3 ID) | Siap dicoba |
| `hrd-employee-create` | Karyawan | Admin HRD & Pengurus | Menambah data karyawan baru atau menautkan akun anggota koperasi | `HRD-Karyawan` | Pending 18B (4 ID) | Siap dicoba |
| `hrd-login-as` | Karyawan | Admin HRD & Pengurus | Menguji alur dan tampilan layar kerja dari sudut pandang karyawan | `HRD-Karyawan` | Pending 18B (3 ID) | Siap dicoba |
| `hrd-attendance` | Absensi | Karyawan HRIS | Absen masuk/pulang harian dengan webcam selfie dan geolokasi GPS | `HRD-Absensi` | 8 PNG anotasi baked desktop/mobile tersedia | Siap dicoba |
| `hrd-leave` | Cuti & Izin | Karyawan HRIS | Mengajukan cuti tahunan, izin sakit, izin khusus, dan memantau persetujuan | `HRD-Leave` | Pending 18B (4 ID) | Siap dicoba |
| `hrd-overtime` | Lembur | Karyawan HRIS | Mengajukan lembur mandiri atau mengonfirmasi surat penugasan lembur | `HRD-Overtime` | Pending 18B (4 ID) | Siap dicoba |
| `hrd-business-trip` | Perjalanan Dinas | Karyawan HRIS | Mengajukan tugas dinas (SPPD), uang muka, dan laporan realisasi (settlement) | `HRD-BusinessTrip` | Pending 18B (5 ID) | Siap dicoba |
| `hrd-my-slip` | Slip Gaji | Karyawan HRIS | Memeriksa rincian pendapatan, potongan BPJS/pajak, dan mengunduh slip PDF | `HRD-My-Slip` | Pending 18B (3 ID) | Siap dicoba |
| `coop-umrah-simulation` | Koperasi | Anggota Koperasi | Melihat paket Umroh, memilih jadwal, dan menghitung simulasi setoran | `TabunganUmroh` | Pending 18B (4 ID) | Siap dicoba |
| `coop-surat-kuasa` | Koperasi | Anggota Koperasi | Mengajukan surat kuasa digital penarikan dana / administrasi anggota | `SuratKuasaOnline` | Pending 18B (3 ID) | Siap dicoba |
| `coop-shu` | Koperasi | Anggota Koperasi | Memeriksa rincian hak SHU jasa modal, jasa anggota, dan status pencairan | `SHU` | Pending 18B (3 ID) | Siap dicoba |
| `coop-admin-umrah` | Koperasi Admin | Pengurus & Admin Koperasi | Memverifikasi tiket setoran tabungan Umroh dan memvalidasi mutasi bank | `TabunganUmrohAdmin` | Pending 18B (3 ID) | Siap dicoba |

---

## 2. Rincian Detail Katalog Panduan per Alur

Setiap alur di bawah disusun mengikuti standar ketat: **Sebelum Mulai**, **Langkah Normal (Tindakan, Tampilan, Hasil yang Diharapkan)**, **Tanda Kegagalan**, **Tindakan Pemulihan Aman**, **Batas Percobaan Ulang (Retry Rule)**, **Kondisi Berhenti (Stop Condition)**, **Hasil Akhir**, dan **Jalur Bantuan**.

---

### Alur 1: Mengenal Halaman HRIS (`hrd-dashboard`)

- **Audience**: Semua pengguna HRIS (Admin, Approver, Karyawan).
- **Tujuan**: Memahami tata letak antarmuka HRIS, membaca kartu ringkasan presensi harian, dan berpindah antar modul kerja tanpa login ulang.
- **Prasyarat**: Akun aktif yang memiliki hak akses ke modul HRIS KJPPT.
- **Route**: `HRD-Dashboard`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Pastikan telah masuk ke sistem dan menggunakan peramban (browser) modern yang didukung.

#### Langkah-Langkah:

1. **Buka HRIS KJPPT**
   - *Tindakan*: Pilih menu *HRIS KJPPT* dari tombol pemilih workspace di pojok kanan atas layar.
   - *Apa yang terlihat*: Halaman dashboard HRIS terbuka menampilkan ringkasan data dan menu navigasi.
   - *Hasil yang diharapkan*: Anda berada di panel HRIS dengan profil kerja aktif Anda.
   - *Tanda kegagalan*: Halaman tetap di panel koperasi atau muncul pesan akses ditolak.
   - *Tindakan pemulihan aman*: Klik kembali tombol pemilih workspace dan pilih *HRIS KJPPT*.
   - *Retry rule*: Boleh langsung dicoba kembali.
   - *Stop condition*: Jika opsi HRIS tidak muncul di daftar workspace, hubungi pengelola akun.
   - *Target Screenshot*: `hrd-dash-01` (Pemilih workspace di pojok kanan atas).

2. **Pahami Kartu Ringkasan**
   - *Tindakan*: Amati kartu informasi status absensi hari ini, sisa saldo cuti, dan pengumuman perusahaan.
   - *Apa yang terlihat*: Kartu-kartu ringkas berisi angka dan status terkini yang dapat diklik.
   - *Hasil yang diharapkan*: Data pada kartu mencerminkan kondisi riil hari ini.
   - *Tanda kegagalan*: Kartu menampilkan indikator memuat terus-menerus atau data kosong.
   - *Tindakan pemulihan aman*: Muat ulang (refresh) halaman browser satu kali.
   - *Retry rule*: Muat ulang maksimal 1 kali.
   - *Stop condition*: Jika data tetap tidak tampil padahal koneksi internet lancar, laporkan ke tim HRD.
   - *Target Screenshot*: `hrd-dash-02` (Deretan kartu ringkasan status presensi & saldo).

3. **Pilih Modul Kerja yang Dituju**
   - *Tindakan*: Klik kartu pintasan atau menu navigasi samping (Karyawan, Absensi, Cuti & Izin, Lembur, Dinas, Slip Gaji).
   - *Apa yang terlihat*: Halaman modul yang dipilih terbuka langsung.
   - *Hasil yang diharapkan*: Form atau tabel modul terbuka tanpa meminta kata sandi ulang.
   - *Tanda kegagalan*: Menu tidak merespons atau muncul pesan izin tidak mencukupi.
   - *Tindakan pemulihan aman*: Pastikan koneksi internet stabil dan klik menu satu kali.
   - *Retry rule*: Coba klik ulang setelah halaman selesai dimuat.
   - *Stop condition*: Jika menu tugas Anda terkunci, mintakan pembaruan peran akun ke administrator.
   - *Target Screenshot*: `hrd-dash-03` (Menu navigasi samping dan kartu modul).

- **Hasil Akhir**: Pengguna dapat menavigasi seluruh modul kerja HRIS dan kembali ke panel Koperasi dengan lancar.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Tampilan menu berbeda*: Menu disesuaikan secara otomatis berdasarkan hak akses akun.
  - *Kembali ke Koperasi*: Gunakan tombol pemilih workspace di pojok kanan atas dan pilih *Koperasi KJPPT*.

---

### Alur 2: Cara Menambahkan Karyawan (`hrd-employee-create`)

- **Audience**: Admin HRD dan Pengurus.
- **Tujuan**: Mendaftarkan profil karyawan baru ke dalam sistem HRIS atau menautkan akun anggota koperasi lama.
- **Prasyarat**: Hak akses Admin HRD dengan izin pengelolaan data master karyawan.
- **Route**: `HRD-Karyawan`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Siapkan data NIP, NIK (16 digit), nama lengkap, jabatan, departemen, tanggal mulai bekerja, dan alamat email aktif.

#### Langkah-Langkah:

1. **Buka Menu Karyawan**
   - *Tindakan*: Dari navigasi HRIS, pilih menu *Karyawan*.
   - *Apa yang terlihat*: Tabel data karyawan aktif dan tombol *Tambah Karyawan*.
   - *Hasil yang diharapkan*: Daftar master karyawan tampil lengkap dengan filter pencarian.
   - *Tanda kegagalan*: Halaman menyatakan izin akses tidak mencukupi.
   - *Tindakan pemulihan aman*: Pastikan Anda login dengan akun Admin HRD.
   - *Retry rule*: Muat ulang halaman jika sesi login sempat terputus.
   - *Stop condition*: Hubungi Super Admin jika peran akun belum dikonfigurasi.
   - *Target Screenshot*: `hrd-emp-01` (Tabel daftar karyawan dan tombol Tambah Karyawan).

2. **Pilih Tambah Karyawan**
   - *Tindakan*: Klik tombol *Tambah Karyawan*, lalu pilih *Buat Akun Baru* atau *Tautkan Akun Lama*.
   - *Apa yang terlihat*: Modal formulir input data karyawan terbuka.
   - *Hasil yang diharapkan*: Formulir siap menerima input data sesuai opsi yang dipilih.
   - *Tanda kegagalan*: Modal tidak terbuka atau tombol tidak merespons.
   - *Tindakan pemulihan aman*: Pastikan browser tidak memblokir elemen modal dan klik tombol satu kali.
   - *Retry rule*: Klik ulang tombol *Tambah Karyawan*.
   - *Stop condition*: Jika tombol tetap nonaktif, periksa kestabilan jaringan.
   - *Target Screenshot*: `hrd-emp-02` (Pilihan opsi Buat Akun Baru vs Tautkan Akun).

3. **Lengkapi Data Wajib Karyawan**
   - *Tindakan*: Isi nama lengkap, nomor pekerja (NIP), NIK, jabatan, departemen, tanggal masuk, email, dan kata sandi sementara.
   - *Apa yang terlihat*: Setiap kolom terisi dengan format valid tanpa tanda batas merah.
   - *Hasil yang diharapkan*: Indikator validasi form hijau / siap disimpan.
   - *Tanda kegagalan*: Muncul teks peringatan merah seperti *Format email tidak valid* atau *Kolom wajib diisi*.
   - *Tindakan pemulihan aman*: Baca petunjuk di bawah kolom bertanda merah dan perbaiki format isian.
   - *Retry rule*: Perbaiki kolom yang ditandai lalu lanjutkan pengisian.
   - *Stop condition*: Jika NIP/NIK terdeteksi duplikat, verifikasi ulang berkas fisik karyawan.
   - *Target Screenshot*: `hrd-emp-03` (Formulir pengisian data karyawan dengan indikator validasi).

4. **Simpan Data Karyawan**
   - *Tindakan*: Tinjau ringkasan data lalu klik tombol *Simpan Karyawan*.
   - *Apa yang terlihat*: Notifikasi sukses berwarna hijau muncul dan modal tertutup otomatis.
   - *Hasil yang diharapkan*: Karyawan baru tercantum di baris teratas tabel master karyawan.
   - *Tanda kegagalan*: Notifikasi error muncul atau tombol simpan berputar tanpa henti.
   - *Tindakan pemulihan aman*: Periksa kembali apakah ada kolom wajib yang terlewat atau duplikasi data email/NIP.
   - *Retry rule*: Klik simpan 1 kali lagi setelah memastikan semua isian benar.
   - *Stop condition*: Jika gagal lebih dari 2 kali, catat pesan kesalahan dan hubungi administrator database.
   - *Target Screenshot*: `hrd-emp-04` (Notifikasi sukses dan baris karyawan baru di tabel).

- **Hasil Akhir**: Akun karyawan aktif terdaftar di HRIS dan siap digunakan untuk pencatatan absensi, pengajuan cuti, serta penggajian.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Tautkan akun anggota*: Gunakan opsi tautkan jika karyawan sebelumnya sudah terdaftar sebagai anggota koperasi agar data pribadi otomatis sinkron.
  - *Kata sandi awal*: Berikan kata sandi sementara yang aman dan minta karyawan menggantinya saat login pertama.

---

### Alur 3: Cara Mencoba Sebagai Karyawan (`hrd-login-as`)

- **Audience**: Admin HRD dan Pengurus.
- **Tujuan**: Memverifikasi tampilan antarmuka, modul mandiri, dan alur kerja dari sudut pandang karyawan tertentu pada lingkungan demo/pengujian.
- **Prasyarat**: Akun Admin HRD aktif pada lingkungan pengujian/demo, karyawan target berstatus aktif.
- **Route**: `HRD-Karyawan`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Pastikan seluruh pekerjaan input data Admin sudah disimpan.

#### Langkah-Langkah:

1. **Cari Karyawan Aktif**
   - *Tindakan*: Pada tabel Karyawan, cari nama atau NIP karyawan yang ingin diuji menggunakan kotak pencarian.
   - *Apa yang terlihat*: Baris data karyawan target tampil dengan tombol aksi.
   - *Hasil yang diharapkan*: Tombol *Login as* tersedia pada kolom aksi baris tersebut.
   - *Tanda kegagalan*: Karyawan tidak ditemukan atau tombol *Login as* tidak muncul.
   - *Tindakan pemulihan aman*: Bersihkan filter pencarian dan ketik nama karyawan dengan tepat.
   - *Retry rule*: Coba cari kembali dengan NIP karyawan.
   - *Stop condition*: Jika karyawan berstatus nonaktif, aktifkan terlebih dahulu statusnya.
   - *Target Screenshot*: `hrd-loginas-01` (Tombol Login as pada kolom aksi baris karyawan).

2. **Pilih Login as**
   - *Tindakan*: Klik tombol *Login as* dan konfirmasi pesan dialog pengujian.
   - *Apa yang terlihat*: Layar beralih ke antarmuka kerja karyawan dengan *banner* kuning penanda mode uji coba di bagian atas.
   - *Hasil yang diharapkan*: Anda dapat mencoba menu karyawan (Absensi, Cuti, Slip Gaji) tanpa mengubah kata sandi karyawan.
   - *Tanda kegagalan*: Muncul pesan gagal beralih sesi atau halaman logout.
   - *Tindakan pemulihan aman*: Muat ulang halaman dan pastikan sesi Admin Anda masih aktif.
   - *Retry rule*: Klik *Login as* satu kali lagi.
   - *Stop condition*: Masuk ulang menggunakan kredensial Admin jika sesi terputus.
   - *Target Screenshot*: `hrd-loginas-02` (Banner kuning mode uji coba di bagian atas layar karyawan).

3. **Kembali ke Sesi Admin**
   - *Tindakan*: Setelah selesai menguji tampilan, klik tombol *Kembali ke Admin* pada banner kuning di bagian atas.
   - *Apa yang terlihat*: Sesi kerja dan hak akses Admin HRD Anda dipulihkan seketika.
   - *Hasil yang diharapkan*: Anda kembali ke halaman daftar Karyawan dengan hak akses penuh Admin.
   - *Tanda kegagalan*: Banner tidak merespons atau sesi tetap berada pada akun karyawan.
   - *Tindakan pemulihan aman*: Buka menu profil di pojok kanan atas dan pilih *Kembali ke Admin*.
   - *Retry rule*: Klik tombol kembali satu kali dan tunggu proses selesai.
   - *Stop condition*: Jika tetap tertahan di sesi karyawan, lakukan logout dan login kembali dengan akun Admin Anda.
   - *Target Screenshot*: `hrd-loginas-03` (Tombol Kembali ke Admin pada banner dan pemulihan sesi).

- **Hasil Akhir**: Admin dapat memvalidasi pengalaman pengguna karyawan secara aman tanpa risiko keamanan kata sandi.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Audit keamanan*: Setiap perpindahan sesi *Login as* dicatat secara otomatis dalam log audit sistem demi akuntabilitas.

---

### Alur 4: Cara Melakukan Absensi (`hrd-attendance`)

- **Audience**: Karyawan HRIS.
- **Tujuan**: Mencatat kehadiran harian (masuk dan pulang kerja) menggunakan bukti foto kamera selfie dan lokasi geolokasi perangkat.
- **Prasyarat**: Akun karyawan aktif, jadwal shift kerja telah ditentukan, perangkat memiliki kamera webcam fungsional, dan GPS aktif.
- **Route**: `HRD-Absensi`.
- **Status Bisnis**: Siap dicoba.
- **Status Gambar**: 8 PNG anotasi baked desktop/mobile tersedia.
- **Sebelum Mulai**: Posisikan wajah di tempat yang cukup cahaya, nyalakan GPS pada perangkat, dan izinkan peramban mengakses kamera & lokasi.

#### Langkah-Langkah:

1. **Buka Halaman Absensi**
   - *Tindakan*: Dari menu HRIS, pilih *Absensi*. Tunggu hingga jam server dan jadwal shift hari ini tampil.
   - *Apa yang terlihat*: Halaman Absensi Saya dengan kotak kamera, panel lokasi, dan tombol absensi.
   - *Hasil yang diharapkan*: Anda berada di halaman Absensi Saya dengan jadwal kerja aktif.
   - *Tanda kegagalan*: Jam server tidak berdetik atau jadwal kerja kosong.
   - *Tindakan pemulihan aman*: Periksa koneksi internet dan muat ulang halaman.
   - *Retry rule*: Muat ulang satu kali.
   - *Stop condition*: Hubungi HRD jika jadwal kerja belum dikonfigurasikan.
   - *Target Screenshot*: `hrd-att-01` (`01-buka-absensi.png`).

2. **Izinkan Kamera**
   - *Tindakan*: Saat browser memunculkan kotak dialog izin akses kamera, pilih *Izinkan* (*Allow*).
   - *Apa yang terlihat*: Kotak kamera mulai menampilkan pratinjau wajah Anda.
   - *Hasil yang diharapkan*: Status kamera berubah menjadi siap.
   - *Tanda kegagalan*: Muncul pesan *Izin kamera diblokir* atau kotak kamera hitam.
   - *Tindakan pemulihan aman*: Klik ikon setelan situs di sebelah URL browser dan ubah izin kamera menjadi *Izinkan*.
   - *Retry rule*: Muat ulang halaman setelah mengubah izin browser.
   - *Stop condition*: Pastikan kamera tidak sedang dipakai oleh aplikasi lain (seperti Zoom/Teams).
   - *Target Screenshot*: `hrd-att-02` (`02-izin-kamera.png`).

3. **Izinkan Lokasi**
   - *Tindakan*: Saat browser meminta izin lokasi, pilih *Izinkan* (*Allow*).
   - *Apa yang terlihat*: Panel lokasi mendeteksi koordinat dan menampilkan alamat/radius Anda.
   - *Hasil yang diharapkan*: Koordinat lokasi perangkat berhasil diperoleh.
   - *Tanda kegagalan*: Muncul pesan *Izin lokasi ditolak* atau *Lokasi tidak dapat diakses*.
   - *Tindakan pemulihan aman*: Aktifkan GPS/Location Service pada sistem operasi perangkat dan izinkan pada browser.
   - *Retry rule*: Klik tombol *Coba Dapatkan Lokasi*.
   - *Stop condition*: Pindah ke area dengan sinyal GPS/jaringan yang lebih terbuka jika tetap gagal.
   - *Target Screenshot*: `hrd-att-03` (`03-izin-lokasi.png`).

4. **Periksa Kamera dan Lokasi**
   - *Tindakan*: Pastikan kotak pratinjau kamera aktif dan indikator lokasi berwarna hijau (siap).
   - *Apa yang terlihat*: Kedua indikator kamera dan lokasi bertanda centang hijau.
   - *Hasil yang diharapkan*: Tombol *Ambil Foto* dan tombol absensi siap digunakan.
   - *Tanda kegagalan*: Salah satu indikator masih bertanda silang merah.
   - *Tindakan pemulihan aman*: Klik tombol *Periksa Ulang* pada indikator yang belum siap.
   - *Retry rule*: Coba klik tombol *Periksa Ulang* hingga 2 kali.
   - *Stop condition*: Gunakan koneksi jaringan lain atau ganti browser jika sensor tetap tidak terhubung.
   - *Target Screenshot*: `hrd-att-04` (`01-izin-kamera-lokasi.png`).

5. **Ambil Foto**
   - *Tindakan*: Arahkan wajah ke tengah area kamera, lalu klik tombol *Ambil Foto*.
   - *Apa yang terlihat*: Pratinjau foto hasil jepretan tampil membeku dan tombol absensi menyala aktif.
   - *Hasil yang diharapkan*: Foto bukti kehadiran tersimpan di formulir absensi.
   - *Tanda kegagalan*: Foto gelap, buram, atau tidak muncul di kotak pratinjau.
   - *Tindakan pemulihan aman*: Perbaiki pencahayaan dan klik tombol *Ambil Ulang Foto*.
   - *Retry rule*: Boleh mengambil ulang foto kapan saja sebelum menekan tombol simpan.
   - *Stop condition*: Muat ulang halaman jika foto gagal terbentuk.
   - *Target Screenshot*: `hrd-att-05` (`05-ambil-foto.png`).

6. **Pilih Absen Masuk atau Absen Pulang**
   - *Tindakan*: Klik tombol *Absen Masuk* saat mulai kerja, atau *Absen Pulang* saat jam kerja berakhir.
   - *Apa yang terlihat*: Sistem memproses pengiriman data waktu server, foto, dan lokasi.
   - *Hasil yang diharapkan*: Tombol yang dipilih merespons dan menampilkan indikator proses.
   - *Tanda kegagalan*: Tombol yang ingin dipilih nonaktif (misal tombol Masuk abu-abu karena sudah absen masuk).
   - *Tindakan pemulihan aman*: Pastikan memilih tombol yang sesuai kondisi (Masuk di awal shift, Pulang di akhir shift).
   - *Retry rule*: Pilih tombol yang menyala aktif sesuai jadwal.
   - *Stop condition*: Periksa riwayat apakah Anda sudah melakukan presensi pada jam tersebut.
   - *Target Screenshot*: `hrd-att-06` (`06-pilih-jenis-absensi.png`).

7. **Tunggu Konfirmasi**
   - *Tindakan*: Jangan menutup peramban hingga muncul pesan konfirmasi sukses berwarna hijau.
   - *Apa yang terlihat*: Pesan *Absensi Masuk/Pulang Berhasil Disimpan* muncul di layar.
   - *Hasil yang diharapkan*: Data waktu resmi server tersimpan di basis data.
   - *Tanda kegagalan*: Muncul pesan peringatan merah seperti *Di luar radius kantor* atau *Gagal menyimpan data*.
   - *Tindakan pemulihan aman*: Baca petunjuk pada pesan merah; jika kendala radius, dekati titik koordinat kantor resmi.
   - *Retry rule*: Klik tombol absensi 1 kali lagi setelah memperbaiki posisi.
   - *Stop condition*: Tangkap layar pesan kesalahan dan laporkan ke atasan jika terjadi kendala server.
   - *Target Screenshot*: `hrd-att-07` (`07-tunggu-konfirmasi.png`).

8. **Lihat Riwayat Absensi**
   - *Tindakan*: Gulir layar ke bawah menuju tabel *Riwayat Absensi*.
   - *Apa yang terlihat*: Baris catatan absensi hari ini tampil mencantumkan tanggal, jam masuk, jam pulang, jam efektif, dan status kehadiran.
   - *Hasil yang diharapkan*: Catatan presensi hari ini tercatat rapi dan permanen.
   - *Tanda kegagalan*: Baris hari ini belum muncul pada tabel.
   - *Tindakan pemulihan aman*: Muat ulang halaman satu kali untuk memperbarui tabel riwayat.
   - *Retry rule*: Muat ulang halaman 1 kali.
   - *Stop condition*: Hubungi bagian HRD jika catatan tidak muncul padahal pesan sukses sempat tampil.
   - *Target Screenshot*: `hrd-att-08` (`08-riwayat-absensi.png`).

- **Hasil Akhir**: Kehadiran kerja tercatat resmi dan akurat sesuai waktu server Indonesia Barat (WIB).
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Izin kamera/lokasi*: Buka gembok setelan peramban di samping alamat situs dan pastikan status Kamera dan Lokasi diatur ke *Izinkan*.
  - *Kamera tidak menyala*: Pastikan peramban menggunakan protokol HTTPS atau localhost dan tidak ada peramban lain yang mengunci kamera.

---

### Alur 5: Cara Mengajukan Cuti atau Izin (`hrd-leave`)

- **Audience**: Karyawan HRIS.
- **Tujuan**: Mengajukan permohonan cuti tahunan, izin sakit, atau izin khusus dengan kalkulasi otomatis hari kerja efektif dan pemantauan status persetujuan.
- **Prasyarat**: Akun karyawan aktif dan memiliki sisa kuota cuti atau surat keterangan dokter (jika sakit).
- **Route**: `HRD-Leave`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Periksa sisa saldo cuti Anda pada kartu informasi dan siapkan berkas lampiran (foto/scan surat dokter) jika diperlukan.

#### Langkah-Langkah:

1. **Periksa Saldo dan Sisa Kuota**
   - *Tindakan*: Buka menu *Cuti & Izin*, amati kartu ringkasan saldo cuti tahunan berjalan.
   - *Apa yang terlihat*: Kartu menampilkan jumlah total hak cuti, cuti terpakai, dan sisa hari cuti aktif.
   - *Hasil yang diharapkan*: Sisa saldo cuti mencukupi untuk durasi cuti yang direncanakan.
   - *Tanda kegagalan*: Kartu saldo menampilkan angka 0 padahal Anda berhak atas cuti tahunan.
   - *Tindakan pemulihan aman*: Muat ulang halaman untuk memperbarui data sinkronisasi saldo.
   - *Retry rule*: Muat ulang satu kali.
   - *Stop condition*: Tanyakan ke bagian HRD mengenai masa berlaku hak cuti tahunan Anda.
   - *Target Screenshot*: `hrd-leave-01` (Kartu ringkasan saldo cuti tahunan dan tombol pengajuan).

2. **Pilih Jenis Pengajuan dan Rentang Tanggal**
   - *Tindakan*: Klik tombol *Ajukan Cuti/Izin*, pilih kategori (Cuti Tahunan, Izin Sakit, Izin Khusus), lalu pilih tanggal mulai dan selesai pada kalender.
   - *Apa yang terlihat*: Sistem menghitung jumlah hari kerja efektif (hari libur & akhir pekan otomatis tidak dihitung).
   - *Hasil yang diharapkan*: Total hari terhitung akurat sesuai kalender kerja perusahaan.
   - *Tanda kegagalan*: Muncul peringatan *Jumlah hari melebihi sisa saldo cuti* atau *Tanggal bertabrakan dengan pengajuan lama*.
   - *Tindakan pemulihan aman*: Sesuaikan kembali tanggal selesai atau pilih rentang tanggal yang belum pernah diajukan.
   - *Retry rule*: Ubah pilihan tanggal pada formulir kalender.
   - *Stop condition*: Konsultasikan opsi izin tanpa upah ke atasan jika kuota cuti tahunan tidak mencukupi.
   - *Target Screenshot*: `hrd-leave-02` (Formulir pilihan jenis cuti, kalender tanggal, dan kalkulasi hari).

3. **Tulis Alasan dan Unggah Lampiran**
   - *Tindakan*: Isi kolom keterangan alasan pengajuan dengan jelas. Untuk izin sakit, klik *Unggah Berkas* dan pilih berkas surat dokter.
   - *Apa yang terlihat*: Nama berkas lampiran muncul di samping tombol unggah.
   - *Hasil yang diharapkan*: Berkas berformat JPG/PNG/PDF berukuran di bawah 2 MB berhasil terpasang.
   - *Tanda kegagalan*: Muncul pesan *Format berkas tidak didukung* atau *Ukuran berkas melebihi 2 MB*.
   - *Tindakan pemulihan aman*: Kompres ukuran gambar atau simpan dokumen ke format PDF standar.
   - *Retry rule*: Pilih ulang berkas yang sudah disesuaikan ukurannya.
   - *Stop condition*: Jika surat dokter belum terbit, simpan draf dan lengkapi setelah surat diterima.
   - *Target Screenshot*: `hrd-leave-03` (Kolom alasan dan tombol unggah berkas surat keterangan dokter).

4. **Kirim dan Pantau Status Persetujuan**
   - *Tindakan*: Klik tombol *Kirim Pengajuan*. Pantau baris pengajuan pada tabel riwayat di bagian bawah.
   - *Apa yang terlihat*: Pengajuan baru tercantum dengan badge status *Menunggu Persetujuan*.
   - *Hasil yang diharapkan*: Notifikasi pengajuan masuk ke akun atasan langsung Anda.
   - *Tanda kegagalan*: Pengajuan tidak muncul di tabel riwayat.
   - *Tindakan pemulihan aman*: Periksa pesan kesalahan di formulir, lengkapi data, dan klik kirim kembali.
   - *Retry rule*: Klik tombol kirim 1 kali lagi setelah melengkapi isian.
   - *Stop condition*: Jika pengajuan ditolak, baca catatan alasan penolakan dan diskusikan jadwal pengganti dengan atasan.
   - *Target Screenshot*: `hrd-leave-04` (Tabel riwayat pengajuan dan status persetujuan berjenjang).

- **Hasil Akhir**: Permohonan cuti/izin terproses secara resmi dan saldo cuti otomatis terpotong saat permohonan disetujui.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Pembatalan mandiri*: Pengajuan yang masih berstatus *Menunggu Persetujuan* dapat dibatalkan mandiri melalui tombol *Batal* pada tabel riwayat.
  - *Kondisi darurat*: Kabari atasan via pesan langsung terlebih dahulu dan lengkapi formulir aplikasi saat kembali bertugas.

---

### Alur 6: Cara Mengajukan dan Mencatat Lembur (`hrd-overtime`)

- **Audience**: Karyawan HRIS.
- **Tujuan**: Mengajukan lembur mandiri atau mengonfirmasi surat penugasan lembur manajemen beserta pencatatan bukti aktivitas kerja lembur.
- **Prasyarat**: Akun karyawan aktif, telah menyelesaikan jam kerja reguler atau bertugas pada hari libur resmi.
- **Route**: `HRD-Overtime`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Pastikan telah ada instruksi/kesepakatan penugasan lembur dari atasan dan catat jam mulai serta selesai lembur aktual.

#### Langkah-Langkah:

1. **Buka Menu Lembur**
   - *Tindakan*: Dari navigasi HRIS, pilih menu *Lembur*.
   - *Apa yang terlihat*: Halaman Lembur dengan ringkasan jam lembur bulan berjalan dan daftar penugasan.
   - *Hasil yang diharapkan*: Tabel riwayat lembur dan tombol *Ajukan Lembur* tampil siap digunakan.
   - *Tanda kegagalan*: Menu lembur tidak dapat dibuka.
   - *Tindakan pemulihan aman*: Pastikan Anda masuk dengan akun karyawan yang memiliki jadwal kerja aktif.
   - *Retry rule*: Muat ulang halaman satu kali.
   - *Stop condition*: Tanyakan ke HRD jika status kerja Anda belum didaftarkan untuk fasilitas lembur.
   - *Target Screenshot*: `hrd-ot-01` (Dashboard modul Lembur dan ringkasan jam kerja lembur).

2. **Tentukan Jenis dan Waktu Lembur**
   - *Tindakan*: Klik tombol *Ajukan Lembur*, pilih tanggal, lalu masukkan jam mulai dan jam selesai lembur.
   - *Apa yang terlihat*: Sistem menghitung total jam lembur dan estimasi faktor pengali upah lembur.
   - *Hasil yang diharapkan*: Durasi jam lembur dihitung otomatis (minimal 1 jam).
   - *Tanda kegagalan*: Muncul peringatan *Jam mulai lembur tidak boleh berada di dalam jam kerja reguler*.
   - *Tindakan pemulihan aman*: Pastikan jam mulai lembur dimulai setelah jam kepulangan reguler shift Anda.
   - *Retry rule*: Sesuaikan isian jam mulai dan selesai pada formulir.
   - *Stop condition*: Pilih opsi *Lembur Hari Libur* jika lembur dilaksanakan pada akhir pekan / hari libur nasional.
   - *Target Screenshot*: `hrd-ot-02` (Formulir pengisian jam lembur dan kalkulasi durasi).

3. **Uraikan Hasil Kerja dan Lampirkan Bukti**
   - *Tindakan*: Tuliskan rincian tugas yang diselesaikan pada kolom *Uraian Pekerjaan* dan unggah foto/dokumen hasil kerja jika diminta.
   - *Apa yang terlihat*: Kolom uraian terisi deskripsi jelas dan berkas dokumentasi terpasang.
   - *Hasil yang diharapkan*: Bukti kerja lembur siap diverifikasi oleh atasan dan bagian keuangan.
   - *Tanda kegagalan*: Pesan error *Uraian pekerjaan terlalu pendek* atau berkas gagal diunggah.
   - *Tindakan pemulihan aman*: Tuliskan minimal 1-2 kalimat lengkap mengenai hasil kerja yang dicapai.
   - *Retry rule*: Unggah ulang berkas gambar pendukung.
   - *Stop condition*: Jika tidak ada berkas foto, pastikan rincian uraian pekerjaan disetujui lisan oleh atasan.
   - *Target Screenshot*: `hrd-ot-03` (Kolom uraian pekerjaan dan tombol unggah bukti lembur).

4. **Kirim dan Pantau Alur Persetujuan**
   - *Tindakan*: Klik tombol *Kirim Pengajuan Lembur*. Pantau status persetujuan bertingkat (Atasan Langsung -> Verifikasi Keuangan -> Siap Payroll).
   - *Apa yang terlihat*: Pengajuan tercatat pada tabel riwayat dengan status *Menunggu Persetujuan*.
   - *Hasil yang diharapkan*: Data lembur terkunci dan menunggu verifikasi bertahap.
   - *Tanda kegagalan*: Pengajuan tidak bertambah di tabel riwayat.
   - *Tindakan pemulihan aman*: Periksa pesan kesalahan pada form dan pastikan seluruh kolom bertanda bintang terisi.
   - *Retry rule*: Klik tombol *Kirim* 1 kali lagi.
   - *Stop condition*: Baca catatan penolakan jika pengajuan ditolak pada salah satu jenjang persetujuan.
   - *Target Screenshot*: `hrd-ot-04` (Status verifikasi berjenjang Manager, Bendahara, dan Payroll).

- **Hasil Akhir**: Jam lembur yang disetujui penuh akan masuk ke dalam rekapitulasi perhitungan upah lembur pada periode penggajian terkait.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Penugasan dari atasan*: Jika atasan sudah menerbitkan Surat Perintah Lembur, Anda cukup membuka tab *Penugasan Masuk* dan klik *Konfirmasi Pelaksanaan*.
  - *Cut-off payroll*: Lembur yang masuk slip gaji adalah lembur yang disetujui penuh sebelum tanggal penutupan penggajian bulanan.

---

### Alur 7: Cara Mengajukan Dinas dan Laporan Biaya (`hrd-business-trip`)

- **Audience**: Karyawan HRIS.
- **Tujuan**: Membuat permohonan surat tugas dinas luar kota (SPPD), mengajukan uang muka, dan melaporkan realisasi biaya (settlement) setelah kembali bertugas.
- **Prasyarat**: Akun karyawan aktif dan memiliki penugasan perjalanan dinas.
- **Route**: `HRD-BusinessTrip`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Siapkan informasi kota tujuan, maksud penugasan, tanggal berangkat dan pulang, serta estimasi rincian biaya tiket, hotel, dan uang saku.

#### Langkah-Langkah:

1. **Buat Pengajuan Dinas Baru**
   - *Tindakan*: Buka menu *Perjalanan Dinas*, lalu klik tombol *Buat Pengajuan Dinas*.
   - *Apa yang terlihat*: Formulir SPPD terbuka menampilkan kolom data penugasan.
   - *Hasil yang diharapkan*: Formulir siap menerima rincian rencana perjalanan.
   - *Tanda kegagalan*: Halaman dinas tidak dapat diakses.
   - *Tindakan pemulihan aman*: Pastikan akun Anda memiliki hak akses perjalanan dinas.
   - *Retry rule*: Muat ulang halaman.
   - *Stop condition*: Hubungi HRD jika modul dinas belum aktif untuk unit kerja Anda.
   - *Target Screenshot*: `hrd-bt-01` (Halaman daftar SPPD dan tombol Buat Pengajuan Dinas).

2. **Isi Tujuan dan Jadwal Perjalanan**
   - *Tindakan*: Masukkan kota asal, kota tujuan, keperluan dinas, tanggal keberangkatan, dan tanggal kepulangan.
   - *Apa yang terlihat*: Sistem menghitung total hari penugasan dinas.
   - *Hasil yang diharapkan*: Durasi hari kerja dinas terhitung otomatis.
   - *Tanda kegagalan*: Peringatan *Tanggal kepulangan tidak boleh lebih awal dari tanggal keberangkatan*.
   - *Tindakan pemulihan aman*: Periksa kembali kalender dan sesuaikan tanggal kepulangan.
   - *Retry rule*: Pilih ulang tanggal pada kalender formulir.
   - *Stop condition*: Mintakan persetujuan khusus direksi jika dinas melebihi 14 hari berturut-turut.
   - *Target Screenshot*: `hrd-bt-02` (Formulir rute perjalanan dan tanggal dinas).

3. **Rinci Estimasi Biaya dan Uang Muka**
   - *Tindakan*: Masukkan estimasi biaya tiket pesawat/kereta, penginapan hotel, transportasi lokal, uang saku harian, dan ajukan uang muka jika diperlukan.
   - *Apa yang terlihat*: Total estimasi anggaran dan nilai uang muka terhitung otomatis.
   - *Hasil yang diharapkan*: Total biaya berada di dalam batas plafon standar dinas perusahaan.
   - *Tanda kegagalan*: Nominal biaya melebihi batas plafon jabatan yang ditentukan.
   - *Tindakan pemulihan aman*: Sesuaikan nominal anggaran sesuai pedoman standar biaya perjalanan dinas.
   - *Retry rule*: Perbaiki isian nominal pada kolom terkait.
   - *Stop condition*: Sertakan memo persetujuan pimpinan jika memerlukan anggaran di atas plafon.
   - *Target Screenshot*: `hrd-bt-03` (Rincian estimasi biaya transportasi, hotel, dan uang saku).

4. **Kirim dan Unduh Berkas SPPD**
   - *Tindakan*: Klik *Kirim Pengajuan*. Setelah disetujui atasan, klik tombol *Cetak SPPD* untuk mengunduh dokumen surat tugas resmi.
   - *Apa yang terlihat*: Dokumen PDF SPPD berformat resmi berlogo KJPPT dapat diunduh atau dicetak.
   - *Hasil yang diharapkan*: Berkas SPPD siap dibawa sebagai kelengkapan administrasi tugas luar kota.
   - *Tanda kegagalan*: Tombol cetak belum aktif.
   - *Tindakan pemulihan aman*: Pastikan status pengajuan telah berubah menjadi *Disetujui*.
   - *Retry rule*: Periksa status persetujuan secara berkala.
   - *Stop condition*: Baca catatan penolakan jika pengajuan memerlukan revisi rute atau anggaran.
   - *Target Screenshot*: `hrd-bt-04` (Tombol Cetak SPPD dan lembar dokumen surat tugas PDF).

5. **Laporkan Settlement Biaya Setelah Dinas**
   - *Tindakan*: Setelah kembali bertugas, buka kembali SPPD terkait, klik *Isi Settlement*, masukkan realisasi biaya riil, dan unggah foto kwitansi/tiket asli.
   - *Apa yang terlihat*: Rekapitulasi realisasi biaya terhitung dan selisih lebih/kurang bayar uang muka tampil jelas.
   - *Hasil yang diharapkan*: Laporan settlement terkirim ke bagian keuangan untuk verifikasi penggantian/penyelesaian kas.
   - *Tanda kegagalan*: Kwitansi ditolak bagian keuangan karena tidak mencantumkan stempel atau nominal tidak terbaca.
   - *Tindakan pemulihan aman*: Unggah foto bukti pembayaran yang jelas memperlihatkan nama penyedia, tanggal, dan nominal.
   - *Retry rule*: Unggah ulang berkas kwitansi pengganti.
   - *Stop condition*: Buat surat pernyataan kehilangan bermeterai jika bukti kwitansi fisik hilang.
   - *Target Screenshot*: `hrd-bt-05` (Formulir pelaporan settlement biaya dan unggah bukti kwitansi).

- **Hasil Akhir**: Pertanggungjawaban dana dinas selesai transparan dan selisih biaya diselesaikan melalui transfer atau penyetoran kas.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Batas waktu pelaporan*: Laporan settlement wajib diisi maksimal 3 hari kerja setelah kepulangan dinas.
  - *Reimbursement tanpa uang muka*: Jika tidak mengambil uang muka, seluruh biaya sah yang disetujui pada settlement akan ditransfer langsung ke rekening gaji Anda.

---

### Alur 8: Cara Memeriksa dan Mengunduh Slip Gaji (`hrd-my-slip`)

- **Audience**: Karyawan HRIS.
- **Tujuan**: Memeriksa rincian penghasilan bulanan, tunjangan, insentif lembur, potongan BPJS/pajak, serta mengunduh slip gaji resmi dalam format PDF.
- **Prasyarat**: Akun karyawan aktif dan periode penggajian bulan terkait telah difinalisasi oleh bagian keuangan.
- **Route**: `HRD-My-Slip`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Pastikan perangkat terhubung ke internet yang aman dan memiliki aplikasi pembaca berkas PDF.

#### Langkah-Langkah:

1. **Buka Menu Slip Gaji Saya**
   - *Tindakan*: Pilih *Slip Gaji Saya* dari navigasi samping HRIS atau dari menu profil mandiri (ESS) Anda.
   - *Apa yang terlihat*: Halaman slip gaji terbuka menampilkan lembar rincian gaji periode terbaru.
   - *Hasil yang diharapkan*: Informasi data pribadi, jabatan, departemen, dan periode penggajian tampil benar.
   - *Tanda kegagalan*: Halaman menampilkan pesan *Belum ada data gaji untuk periode ini*.
   - *Tindakan pemulihan aman*: Gunakan menu dropdown periode untuk memilih bulan penggajian sebelumnya.
   - *Retry rule*: Pilih periode bulan yang sudah resmi dipublikasikan oleh bagian payroll.
   - *Stop condition*: Tunggu hingga jadwal rilis payroll jika Anda karyawan baru pada bulan berjalan.
   - *Target Screenshot*: `hrd-slip-01` (Halaman Slip Gaji Saya dan pemilih periode bulan).

2. **Pahami Rincian Pendapatan dan Potongan**
   - *Tindakan*: Tinjau kelompok *Pendapatan* (Gaji Pokok, Tunjangan Jabatan, Uang Makan, Insentif Lembur) dan kelompok *Potongan* (BPJS Kesehatan, BPJS Ketenagakerjaan, Pajak PPh21, Pinjaman Koperasi).
   - *Apa yang terlihat*: Setiap komponen tersusun rapi beserta nominal total Gaji Bersih (*Take Home Pay*).
   - *Hasil yang diharapkan*: Nominal gaji bersih sesuai dengan catatan jam kerja, lembur, dan potongan simpanan/pinjaman Anda.
   - *Tanda kegagalan*: Terdapat komponen potongan yang tidak Anda kenali atau nominal tunjangan kosong.
   - *Tindakan pemulihan aman*: Periksa rincian pada setiap baris dan bandingkan dengan catatan presensi serta transaksi koperasi Anda.
   - *Retry rule*: Muat ulang halaman jika bagian payroll baru menerbitkan revisi data.
   - *Stop condition*: Ajukan pertanyaan tertulis ke bagian HRD/Payroll jika terdapat ketidaksesuaian nominal gaji pokok atau tunjangan tetap.
   - *Target Screenshot*: `hrd-slip-02` (Rincian kolom pendapatan, potongan, dan nominal Take Home Pay).

3. **Unduh Slip Gaji Format PDF**
   - *Tindakan*: Klik tombol *Cetak / Unduh PDF* di bagian atas lembar slip gaji.
   - *Apa yang terlihat*: Berkas PDF slip gaji resmi berlogo KJPPT tersimpan ke folder unduhan perangkat Anda.
   - *Hasil yang diharapkan*: Dokumen PDF dapat dibuka dan dicetak dengan tampilan rapi berstandar resmi.
   - *Tanda kegagalan*: Unduhan tidak berjalan atau file PDF rusak (0 byte).
   - *Tindakan pemulihan aman*: Pastikan browser diizinkan mengunduh berkas dan klik kembali tombol unduh.
   - *Retry rule*: Coba klik tombol *Unduh PDF* satu kali lagi.
   - *Stop condition*: Coba buka melalui peramban alternatif di komputer Anda jika unduhan tetap terblokir.
   - *Target Screenshot*: `hrd-slip-03` (Tombol Unduh PDF dan tampilan dokumen slip gaji resmi).

- **Hasil Akhir**: Karyawan memegang arsip resmi slip gaji bulanan yang transparan dan dapat digunakan untuk keperluan administrasi pribadi.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Kerahasiaan data*: Slip gaji bersifat rahasia pribadi; hindari mengunduh dokumen di komputer umum tanpa pengawasan.
  - *Perhitungan pajak & BPJS*: Potongan BPJS dan PPh21 dihitung otomatis sesuai regulasi tarif dan status PTKP perpajakan yang tercatat di sistem.

---

### Alur 9: Cara Melihat Paket dan Simulasi Umroh (`coop-umrah-simulation`)

- **Audience**: Anggota Koperasi.
- **Tujuan**: Mempelajari paket perjalanan Umroh yang disediakan koperasi, memilih tanggal keberangkatan, dan menghitung estimasi setoran tabungan bulanan.
- **Prasyarat**: Akun anggota koperasi aktif atau calon pendaftar tabungan Umroh.
- **Route**: `TabunganUmroh`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Tentukan perkiraan tahun/musim keberangkatan yang diinginkan dan jumlah anggota keluarga yang akan diberangkatkan.

#### Langkah-Langkah:

1. **Pilih Paket Umroh**
   - *Tindakan*: Buka menu *Tabungan Umroh* di panel Koperasi, lalu telusuri kartu-kartu pilihan paket (Reguler, Ramadhan, atau VIP).
   - *Apa yang terlihat*: Rincian harga dasar, durasi perjalanan, hotel di Mekkah/Madinah, maskapai penerbangan, dan fasilitas paket.
   - *Hasil yang diharapkan*: Anda menemukan paket yang sesuai dengan rencana ibadah keluarga.
   - *Tanda kegagalan*: Daftar paket kosong atau tidak dapat dimuat.
   - *Tindakan pemulihan aman*: Periksa koneksi internet dan muat ulang halaman.
   - *Retry rule*: Muat ulang halaman 1 kali.
   - *Stop condition*: Tanyakan ke pengurus koperasi mengenai jadwal pembukaan paket periode baru.
   - *Target Screenshot*: `coop-umr-01` (Daftar kartu paket perjalanan Umroh dan fasilitas).

2. **Pilih Jadwal dan Jumlah Jamaah**
   - *Tindakan*: Pilih tanggal keberangkatan dari daftar jadwal yang masih berstatus *Tersedia*, lalu masukkan jumlah jamaah yang akan didaftarkan.
   - *Apa yang terlihat*: Total estimasi biaya paket dihitung otomatis berdasarkan jumlah jamaah yang dipilih.
   - *Hasil yang diharapkan*: Kuota jadwal keberangkatan mencukupi untuk jumlah jamaah Anda.
   - *Tanda kegagalan*: Muncul pesan *Kuota tidak mencukupi untuk jumlah jamaah yang dipilih*.
   - *Tindakan pemulihan aman*: Kurangi jumlah jamaah atau pilih tanggal keberangkatan alternatif pada kalender jadwal.
   - *Retry rule*: Pilih tanggal keberangkatan lain yang kuotanya masih kosong.
   - *Stop condition*: Hubungi pengurus koperasi untuk pendaftaran rombongan besar agar dialokasikan kuota khusus.
   - *Target Screenshot*: `coop-umr-02` (Pilihan tanggal keberangkatan, sisa kuota, dan input jumlah jamaah).

3. **Masukkan Rencana Uang Muka dan Jangka Waktu**
   - *Tindakan*: Masukkan nominal rencana uang muka (DP) dan pilih jangka waktu (tenor) tabungan, misalnya 6, 12, atau 24 bulan.
   - *Apa yang terlihat*: Sistem menampilkan sisa target biaya dan estimasi setoran tabungan bulanan yang perlu disetor.
   - *Hasil yang diharapkan*: Simulasi setoran per bulan terhitung jelas dan terjangkau sesuai kemampuan finansial Anda.
   - *Tanda kegagalan*: Peringatan *Uang muka kurang dari batas minimum* (misal minimal Rp 5.000.000).
   - *Tindakan pemulihan aman*: Naikkan isian uang muka sekurang-kurangnya sebesar batas minimum yang dipersyaratkan.
   - *Retry rule*: Ubah angka uang muka pada formulir.
   - *Stop condition*: Pilih tenor yang lebih pendek jika jangka waktu tabungan melampaui tanggal keberangkatan.
   - *Target Screenshot*: `coop-umr-03` (Formulir simulasi uang muka, pilihan tenor, dan kalkulasi setoran bulanan).

4. **Simpan Simulasi atau Ajukan Minat Tabungan**
   - *Tindakan*: Klik tombol *Simpan Simulasi* atau *Ajukan Minat* untuk mendaftarkan rencana tabungan Anda ke sistem koperasi.
   - *Apa yang terlihat*: Tiket minat tabungan Umroh terbentuk dan nomor rekening bank resmi koperasi ditampilkan.
   - *Hasil yang diharapkan*: Akun tabungan Umroh aktif dan siap menerima setoran awal.
   - *Tanda kegagalan*: Simulasi gagal tersimpan ke akun Anda.
   - *Tindakan pemulihan aman*: Pastikan Anda sudah login menggunakan akun anggota koperasi aktif.
   - *Retry rule*: Klik tombol simpan satu kali lagi.
   - *Stop condition*: Selesaikan pendaftaran keanggotaan koperasi terlebih dahulu jika Anda belum terdaftar resmi.
   - *Target Screenshot*: `coop-umr-04` (Tiket pengajuan minat tabungan dan nomor rekening resmi koperasi).

- **Hasil Akhir**: Anggota memiliki rencana tabungan Umroh yang terstruktur dan dapat mulai menyetor tabungan secara berkala.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Fleksibilitas setoran*: Setoran tabungan dapat disetor bertahap sesuai kemampuan asalkan lunas sebelum batas akhir pelunasan paket.
  - *Rekening resmi*: Seluruh setoran tabungan Umroh hanya ditransfer ke rekening resmi atas nama Koperasi KJPPT.

---

### Alur 10: Cara Mengajukan Surat Kuasa Online (`coop-surat-kuasa`)

- **Audience**: Anggota Koperasi.
- **Tujuan**: Membuat dan menerbitkan surat kuasa digital untuk keperluan administrasi atau penarikan dana simpanan tanpa harus hadir secara fisik.
- **Prasyarat**: Akun anggota koperasi aktif dan memiliki data identitas pihak penerima kuasa yang sah.
- **Route**: `SuratKuasaOnline`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Siapkan nomor KTP (NIK 16 digit), nama lengkap, alamat domisili, dan nomor kontak pihak penerima kuasa.

#### Langkah-Langkah:

1. **Buka Menu Surat Kuasa Online**
   - *Tindakan*: Dari panel navigasi Koperasi, pilih menu *Surat Kuasa Online*, lalu klik tombol *Buat Surat Kuasa Baru*.
   - *Apa yang terlihat*: Formulir permohonan surat kuasa digital terbuka.
   - *Hasil yang diharapkan*: Formulir siap menerima input data penerima kuasa dan ruang lingkup kuasa.
   - *Tanda kegagalan*: Menu tidak dapat diakses atau tombol nonaktif.
   - *Tindakan pemulihan aman*: Pastikan akun anggota Anda berstatus aktif dan telah terverifikasi.
   - *Retry rule*: Muat ulang halaman satu kali.
   - *Stop condition*: Selesaikan proses verifikasi keanggotaan jika akun masih berstatus pending.
   - *Target Screenshot*: `coop-sk-01` (Daftar surat kuasa aktif dan tombol Buat Surat Kuasa Baru).

2. **Lengkapi Identitas Penerima Kuasa dan Ruang Lingkup**
   - *Tindakan*: Isi nama lengkap penerima kuasa, NIK (16 digit), hubungan keluarga, keperluan kuasa, dan batas nominal transaksi jika terkait penarikan dana.
   - *Apa yang terlihat*: Kolom terisi lengkap dan klausul pernyataan tanggung jawab hukum tampil di bawah form.
   - *Hasil yang diharapkan*: Batas nominal kuasa tidak melebihi sisa saldo simpanan sukarela Anda.
   - *Tanda kegagalan*: Pesan error *Nomor NIK tidak valid* atau *Nominal melebihi saldo simpanan*.
   - *Tindakan pemulihan aman*: Periksa kembali 16 digit NIK pada KTP asli dan sesuaikan batas nominal penarikan.
   - *Retry rule*: Perbaiki kolom isian yang bertanda merah.
   - *Stop condition*: Periksa apakah jenis transaksi membutuhkan persetujuan khusus pengurus.
   - *Target Screenshot*: `coop-sk-02` (Formulir identitas penerima kuasa, keperluan, dan batas nominal).

3. **Setujui Pernyataan dan Kirim Pengajuan**
   - *Tindakan*: Centang kotak persetujuan kebenaran data, lalu klik tombol *Kirim Surat Kuasa*.
   - *Apa yang terlihat*: Surat kuasa digital diterbitkan lengkap dengan kode verifikasi resmi dan tombol *Cetak Dokumen*.
   - *Hasil yang diharapkan*: Berkas surat kuasa digital sah ber-QR code dapat diunduh untuk digunakan di kantor koperasi.
   - *Tanda kegagalan*: Pengajuan gagal terkirim saat menekan tombol kirim.
   - *Tindakan pemulihan aman*: Pastikan kotak persetujuan telah dicentang dan klik tombol kirim kembali.
   - *Retry rule*: Klik tombol kirim satu kali lagi.
   - *Stop condition*: Baca catatan alasan penolakan pada tabel riwayat jika surat kuasa ditolak pengurus.
   - *Target Screenshot*: `coop-sk-03` (Lembar surat kuasa digital dengan kode verifikasi QR code).

- **Hasil Akhir**: Penerima kuasa dapat membawa dokumen surat kuasa digital untuk melakukan transaksi sah di teller koperasi.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Masa berlaku*: Setiap surat kuasa memiliki batas waktu kedaluwarsa yang tertera pada lembar dokumen demi perlindungan dana anggota.
  - *Verifikasi teller*: Petugas teller memvalidasi keaslian dokumen dengan memindai kode QR yang tertera pada lembar cetak.

---

### Alur 11: Cara Melihat Pembagian Sisa Hasil Usaha (`coop-shu`)

- **Audience**: Anggota Koperasi.
- **Tujuan**: Memeriksa perolehan SHU tahun buku berjalan, rincian SHU Jasa Modal, SHU Jasa Anggota/Transaksi, serta status penyalurannya.
- **Prasyarat**: Terdaftar sebagai anggota resmi Koperasi KJPPT pada tahun buku yang dilaporkan.
- **Route**: `SHU`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Siapkan nomor anggota koperasi Anda dan pastikan Rapat Anggota Tahunan (RAT) tahun buku tersebut telah selesai disahkan.

#### Langkah-Langkah:

1. **Buka Menu Sisa Hasil Usaha (SHU)**
   - *Tindakan*: Dari panel navigasi Koperasi, pilih menu *SHU*.
   - *Apa yang terlihat*: Halaman SHU terbuka menampilkan ringkasan hak penerimaan SHU tahun buku terakhir.
   - *Hasil yang diharapkan*: Kartu ringkasan total penerimaan SHU bersih tampil transparan.
   - *Tanda kegagalan*: Menu SHU tidak muncul di daftar navigasi.
   - *Tindakan pemulihan aman*: Pastikan Anda telah beralih ke workspace *Koperasi KJPPT*.
   - *Retry rule*: Muat ulang halaman.
   - *Stop condition*: Hubungi pengurus koperasi jika akun Anda belum ditautkan ke nomor buku anggota.
   - *Target Screenshot*: `coop-shu-01` (Dashboard modul SHU dan kartu total penerimaan SHU).

2. **Pilih Tahun Buku dan Pelajari Komponen**
   - *Tindakan*: Gunakan pemilih tahun buku, lalu pelajari bagian *SHU Jasa Modal* (berdasarkan simpanan) dan *SHU Jasa Anggota* (berdasarkan keaktifan transaksi).
   - *Apa yang terlihat*: Tabel rincian menyajikan formula pembagian secara transparan sesuai ketetapan RAT.
   - *Hasil yang diharapkan*: Angka jasa modal dan jasa transaksi terhitung akurat sesuai partisipasi ekonomi Anda.
   - *Tanda kegagalan*: Laporan menampilkan status *Belum Tutup Buku / Menunggu RAT* atau angka jasa bernilai nol.
   - *Tindakan pemulihan aman*: Pilih tahun buku sebelumnya yang telah disahkan melalui RAT resmi.
   - *Retry rule*: Pilih tahun buku yang sesuai pada menu dropdown.
   - *Stop condition*: Bawa buku tabungan anggota ke kantor koperasi untuk rekonsiliasi jika ada selisih pencatatan simpanan.
   - *Target Screenshot*: `coop-shu-02` (Tabel rincian formula SHU Jasa Modal dan SHU Jasa Anggota).

3. **Periksa Status Penyaluran dan Unduh Bukti**
   - *Tindakan*: Periksa status penyaluran dana SHU (misalnya *Ditransfer ke Rekening* atau *Dialihkan ke Simpanan Sukarela*), lalu klik tombol *Cetak Rincian SHU*.
   - *Apa yang terlihat*: Lembar rincian bukti penerimaan SHU resmi tersimpan ke perangkat Anda.
   - *Hasil yang diharapkan*: Dana SHU berhasil disalurkan sesuai opsi preferensi Anda.
   - *Tanda kegagalan*: Status penyaluran tertunda karena nomor rekening bank anggota belum terdaftar.
   - *Tindakan pemulihan aman*: Periksa dan lengkapi nomor rekening bank pada menu profil anggota Anda.
   - *Retry rule*: Perbarui nomor rekening jika ada perubahan.
   - *Stop condition*: Tanyakan ke bendahara koperasi jika dana SHU belum cair setelah tanggal pengumuman resmi.
   - *Target Screenshot*: `coop-shu-03` (Status penyaluran dana dan tombol Cetak Rincian SHU).

- **Hasil Akhir**: Anggota memperoleh hak bagian keuntungan koperasi secara adil, transparan, dan tercatat akuntabel.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Faktor besaran SHU*: Besaran SHU berbanding lurus dengan jumlah simpanan dan frekuensi transaksi belanja/usaha Anda di koperasi.
  - *Pilihan pencairan*: Anggota dapat memilih apakah SHU ditransfer ke rekening bank atau dimasukkan sebagai tambahan modal tabungan Umroh/sukarela.

---

### Alur 12: Cara Memverifikasi Setoran Tabungan Umroh (`coop-admin-umrah`)

- **Audience**: Pengurus dan Admin Koperasi.
- **Tujuan**: Memeriksa tiket setoran anggota, mencocokkan bukti transfer dengan mutasi bank resmi koperasi, dan menyetujui penambahan saldo tabungan Umroh.
- **Prasyarat**: Akun Pengurus/Admin dengan izin verifikasi transaksi keuangan Umroh.
- **Route**: `TabunganUmrohAdmin`.
- **Status Bisnis**: Siap dicoba.
- **Sebelum Mulai**: Buka rekening koran / mutasi perbankan resmi Koperasi KJPPT untuk mencocokkan dana masuk dengan bukti setoran anggota.

#### Langkah-Langkah:

1. **Buka Antrean Verifikasi Tiket Umroh**
   - *Tindakan*: Masuk ke menu *Tabungan Umroh Admin* dan buka tab *Tiket Masuk / Menunggu Verifikasi*.
   - *Apa yang terlihat*: Daftar antrean setoran anggota yang membutuhkan persetujuan berurutan dari pengajuan terlama.
   - *Hasil yang diharapkan*: Seluruh tiket yang menunggu verifikasi tampil lengkap dengan nama anggota dan nominal.
   - *Tanda kegagalan*: Daftar tiket tidak dapat dimuat.
   - *Tindakan pemulihan aman*: Pastikan Anda masuk menggunakan akun dengan peran Admin Koperasi.
   - *Retry rule*: Muat ulang halaman.
   - *Stop condition*: Hubungi pengelola sistem jika hak verifikasi tabungan belum aktif pada akun Anda.
   - *Target Screenshot*: `coop-adm-01` (Antrean tiket setoran tabungan Umroh menunggu verifikasi).

2. **Periksa Bukti Transfer dan Cocokkan Mutasi**
   - *Tindakan*: Klik baris tiket anggota untuk membuka modal detail, periksa foto struk/bukti transfer, dan cocokkan dengan mutasi rekening bank koperasi.
   - *Apa yang terlihat*: Modal detail menampilkan nama pengirim, nama bank, tanggal transfer, nominal riil, dan foto bukti.
   - *Hasil yang diharapkan*: Nominal dan nomor referensi transfer cocok persis dengan mutasi bank resmi.
   - *Tanda kegagalan*: Bukti transfer buram, terpotong, atau dana belum terlihat di mutasi bank.
   - *Tindakan pemulihan aman*: Periksa mutasi bank pada rentang tanggal yang sama untuk memastikan status kliring dana.
   - *Retry rule*: Cek kembali mutasi rekening bank koperasi.
   - *Stop condition*: Jika dana tidak ditemukan hingga 1x24 jam, klik *Tolak dengan Catatan: Dana belum masuk ke rekening koperasi*.
   - *Target Screenshot*: `coop-adm-02` (Modal pemeriksaan bukti transfer dan pencocokan nominal mutasi).

3. **Setujui atau Tolak Tiket Setoran**
   - *Tindakan*: Jika data mutasi cocok, klik tombol *Verifikasi & Setujui*. Jika tidak cocok, klik tombol *Tolak* dan ketikkan catatan alasan yang jelas bagi anggota.
   - *Apa yang terlihat*: Status tiket berubah menjadi *Terverifikasi*, saldo tabungan anggota langsung bertambah, dan kuota terkunci.
   - *Hasil yang diharapkan*: Notifikasi konfirmasi sukses terkirim ke anggota dan tiket berpindah ke tab *Selesai*.
   - *Tanda kegagalan*: Tombol verifikasi tidak merespons atau muncul pesan tiket sudah diproses admin lain.
   - *Tindakan pemulihan aman*: Muat ulang daftar tiket untuk memperbarui status antrean terkini.
   - *Retry rule*: Muat ulang halaman dan periksa tab *Selesai*.
   - *Stop condition*: Buat penyesuaian koreksi saldo melalui menu penyesuaian khusus jika terjadi kekeliruan nominal yang disetujui.
   - *Target Screenshot*: `coop-adm-03` (Tombol Verifikasi & Setujui, konfirmasi sukses, dan pembaruan saldo anggota).

- **Hasil Akhir**: Setoran tabungan Umroh tervalidasi secara aman dan saldo anggota bertambah secara akuntabel.
- **Jika Mengalami Masalah (Jalur Bantuan)**:
  - *Prinsip kehati-hatian*: Hanya setujui tiket setelah dana benar-benar efektif masuk ke rekening giro bank resmi koperasi.
  - *Catatan penolakan komunikatif*: Berikan petunjuk yang ramah dan jelas saat menolak tiket (misal: *Mohon unggah struk ATM asli yang memperlihatkan 6 digit nomor transaksi*).

---

## 3. Aturan Capture dan Data Sanitasi untuk Tahap 18B

Seluruh proses capture screenshot pada tahap berikutnya (18B) wajib mematuhi standar berikut:

1. **Penggunaan Data Demo / Tiruan**:
   - Seluruh nama karyawan, NIK, NIP, nominal rekening, foto wajah, dan alamat wajib menggunakan data contoh (*fixtures*), bukan data nasabah atau pengurus riil.
   - Dilarang keras menampilkan kata sandi, token otentikasi, nomor kartu kredit/rekening pribadi, atau dokumen identitas asli pada screenshot.
2. **Format dan Pasangan Perangkat**:
   - Setiap langkah yang memiliki screenshot wajib menyediakan pasangan gambar berformat PNG:
     - Varian Desktop: resolusi 1280x800 px.
     - Varian Mobile: resolusi 390x844 px.
   - Anotasi penanda (kotak sorot, nomor langkah, panah penunjuk) wajib *baked* langsung ke file PNG melalui skrip Python/Pillow (tanpa bergantung pada render SVG runtime di peramban).
3. **Aksesibilitas dan Teks Alternatif**:
   - Setiap gambar wajib memiliki atribut `alt` deskriptif dalam bahasa Indonesia yang menjelaskan konteks visual bagi pengguna pembaca layar (*screen reader*).
   - Teks instruksi langkah harus tetap dapat dipahami secara utuh dan mandiri meskipun gambar tidak dimuat atau dinonaktifkan.

---

## 4. Taksonomi Masalah Pengguna vs Pengelola

| Kategori Masalah | Contoh Gejala | Tindakan Mandiri Pengguna | Tindakan Pengelola / Admin |
|---|---|---|---|
| **Izin Perangkat / Browser** | Kamera hitam, lokasi ditolak, popup izin diblokir | Buka ikon setelan situs peramban, pilih *Izinkan* Kamera dan Lokasi, lalu muat ulang halaman | Memastikan domain menggunakan protokol HTTPS valid dan sertifikat SSL aktif |
| **Validasi Formulir** | Kolom bertanda merah, format email salah, NIK kurang digit | Membaca petunjuk di bawah kolom dan memperbaiki format isian | Meninjau aturan validasi regex pada master data jika ada standar baru |
| **Kapasitas / Saldo** | Saldo cuti tidak cukup, kuota Umroh penuh, melebihi plafon | Menyesuaikan durasi pengajuan atau memilih tanggal keberangkatan alternatif | Mengalokasikan kuota paket tambahan atau menyetujui izin khusus di luar plafon |
| **Status Persetujuan** | Pengajuan berstatus Menunggu Persetujuan | Menghubungi atasan langsung untuk mengingatkan proses verifikasi | Membuka antrean verifikasi dan memproses persetujuan sesuai kewenangan |
| **Sesi / Akses Terkunci** | Menu kerja tidak muncul, sesi kedaluwarsa | Masuk ulang dengan kredensial aktif dan memilih workspace yang tepat | Memeriksa konfigurasi peran dan hak akses akun pada modul RBAC |
