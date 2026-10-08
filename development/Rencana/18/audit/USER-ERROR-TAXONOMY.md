# Taksonomi Penanganan Kendala Pengguna (Tahap 18A)

Status: **Dokumen Panduan Standar Penanganan Masalah**  
Tujuan: **Mengklasifikasikan seluruh kegagalan interaksi menjadi tindakan yang aman, terukur, dan tidak merusak data.**

---

## 1. Prinsip Dasar Penanganan Masalah

1. **Bahasa Tanpa Jargon**:
   - Pengguna umum tidak boleh disajikan istilah teknis seperti *CORS error, Database exception, 500 Internal Server, Phinx migration rollback, CSRF token mismatch, atau NULL pointer*.
   - Setiap kondisi gagal dijelaskan berdasarkan gejala nyata yang terlihat di layar dan solusinya.
2. **Pemisahan Tingkat Tanggung Jawab**:
   - **Tingkat 1 (Mandiri)**: Masalah yang dapat diselesaikan langsung oleh pengguna (misal: mengizinkan sensor kamera/GPS di peramban, melengkapi kolom formulir).
   - **Tingkat 2 (Koordinasi Internal / Atasan)**: Masalah yang membutuhkan tindakan dari rekan kerja atau atasan (misal: menunggu persetujuan cuti/lembur, penyesuaian jadwal shift).
   - **Tingkat 3 (Eskalasi Administrator / IT)**: Masalah yang memerlukan penyesuaian konfigurasi sistem (misal: perbaikan hak akses role, kegagalan koneksi basis data).

---

## 2. Matriks Taksonomi Kendala per Kategori

### A. Izin Perangkat dan Sensor Hardware

| Gejala yang Terlihat | Penyebab Potensial | Tindakan Pemulihan Aman Pengguna | Batas Percobaan Ulang (Retry Rule) | Kondisi Berhenti & Eskalasi (Stop Condition) |
|---|---|---|---|---|
| Kotak kamera hitam / gelap gulita | Izin kamera diblokir di peramban, atau kamera sedang dipakai aplikasi lain (Zoom/Meet/dll) | 1. Tutup aplikasi lain yang menggunakan kamera.<br>2. Buka gembok setelan peramban di samping URL, ubah izin Kamera menjadi *Izinkan*.<br>3. Muat ulang halaman. | Muat ulang 1 kali setelah mengubah izin peramban. | Jika kamera tetap tidak menyala pada peramban lain, periksa driver perangkat keras komputer/ponsel. |
| Pesan *Lokasi tidak dapat diakses* | Layanan GPS pada HP/komputer mati, atau izin lokasi peramban dinonaktifkan | 1. Nyalakan GPS/Location Service di pengaturan Windows/Android/iOS.<br>2. Izinkan peramban mengakses lokasi.<br>3. Klik tombol *Coba Dapatkan Lokasi*. | Klik tombol dapatkan lokasi maksimal 2 kali. | Jika tetap gagal memperoleh titik koordinat, berpindahlah ke area dengan sinyal GPS yang lebih terbuka. |
| Pesan *Di luar radius kantor* | Koordinat perangkat berada di luar radius toleransi kantor yang ditentukan | Dekati area kantor resmi yang terdaftar di sistem. | Boleh dicoba kembali setelah posisi fisik berpindah mendekati kantor. | Jika Anda ditugaskan kerja luar kota / dinas, gunakan menu *Perjalanan Dinas*, bukan absensi reguler kantor. |

---

### B. Validasi Formulir dan Input Data

| Gejala yang Terlihat | Penyebab Potensial | Tindakan Pemulihan Aman Pengguna | Batas Percobaan Ulang (Retry Rule) | Kondisi Berhenti & Eskalasi (Stop Condition) |
|---|---|---|---|---|
| Kolom bergaris merah & pesan format salah | Format email, nomor identitas (NIK/NIP), atau tanggal tidak valid | Baca teks petunjuk di bawah kolom yang bertanda merah dan ketikkan format yang sesuai. | Perbaiki isian langsung pada kolom terkait. | Jika nomor NIK/NIP asli ditolak sistem, konfirmasikan standar penomoran ke bagian HRD. |
| Tombol kirim formulir nonaktif (abu-abu) | Ada kolom wajib bertanda bintang yang belum terisi, atau syarat persetujuan belum dicentang | Telusuri formulir dari atas ke bawah, lengkapi seluruh kolom wajib, dan centang kotak persetujuan. | Formulir otomatis aktif saat seluruh data lengkap. | Jika tombol tetap nonaktif padahal form penuh, periksa apakah file lampiran masih dalam proses unggah. |
| Pesan *Format berkas tidak didukung / Ukuran terlalu besar* | Berkas lampiran berupa file selain JPG/PNG/PDF, atau ukuran melebihi batas 2 MB | Gunakan aplikasi pengompres gambar atau simpan dokumen ke format PDF berukuran di bawah 2 MB. | Unggah ulang berkas yang sudah diperkecil ukurannya. | Jika berkas asli fisik hilang, buat surat pernyataan sesuai pedoman bagian keuangan/HRD. |

---

### C. Alur Kerja dan Saldo / Kuota

| Gejala yang Terlihat | Penyebab Potensial | Tindakan Pemulihan Aman Pengguna | Batas Percobaan Ulang (Retry Rule) | Kondisi Berhenti & Eskalasi (Stop Condition) |
|---|---|---|---|---|
| Pesan *Saldo cuti tidak mencukupi* | Pengajuan hari cuti melebihi sisa kuota cuti tahunan berjalan | Kurangi rentang tanggal pengajuan cuti agar sesuai dengan sisa saldo cuti Anda. | Ubah tanggal selesai pada kalender formulir. | Konsultasikan opsi izin khusus atau izin tanpa upah ke atasan jika membutuhkan hari tambahan. |
| Status pengajuan tertahan di *Menunggu Persetujuan* | Atasan langsung atau approver belum membuka antrean verifikasi | Hubungi atasan langsung melalui kanal komunikasi internal untuk mengingatkan verifikasi pengajuan. | Pantau status berkala di tabel riwayat. | Jika atasan sedang berhalangan/cuti panjang, koordinasikan ke HRD untuk pengalihan wewenang approval sementara. |
| Pesan *Uang muka melebihi batas plafon dinas* | Anggaran yang diajukan melampaui standar biaya perjalanan dinas jabatan terkait | Sesuaikan nominal estimasi transportasi/hotel sesuai pedoman standar biaya perjalanan dinas. | Perbaiki angka pada kolom anggaran. | Lampirkan memo persetujuan khusus direksi jika tugas memerlukan anggaran di atas plafon standar. |
| Pesan *Kuota jadwal Umroh penuh* | Jumlah pendaftar pada tanggal keberangkatan yang dipilih telah mencapai batas maksimal | Pilih tanggal keberangkatan alternatif yang masih memiliki sisa kuota jamaah. | Pilih tanggal lain pada jadwal paket. | Hubungi pengurus koperasi jika ingin mendaftarkan rombongan keluarga besar agar dibantu alokasi kuota khusus. |

---

### D. Keamanan Sesi dan Hak Akses

| Gejala yang Terlihat | Penyebab Potensial | Tindakan Pemulihan Aman Pengguna | Batas Percobaan Ulang (Retry Rule) | Kondisi Berhenti & Eskalasi (Stop Condition) |
|---|---|---|---|---|
| Halaman otomatis kembali ke layar Login | Waktu sesi kerja telah kedaluwarsa demi menjaga keamanan akun | Masuk kembali menggunakan email/username dan kata sandi Anda yang sah. | Login ulang satu kali. | Jika gagal masuk lebih dari 3 kali, gunakan fitur *Lupa Kata Sandi* atau hubungi administrator. |
| Pesan *Anda tidak memiliki izin untuk membuka halaman ini* | Akun yang digunakan tidak memiliki hak akses pada menu/modul yang dituju | Pastikan Anda telah memilih profil workspace yang sesuai (HRIS vs Koperasi). | Beralih workspace via menu kanan atas. | Jika menu yang dituju merupakan tugas resmi Anda, minta penyesuaian hak akses ke Super Admin. |
| Banner mode uji coba *Login as* tidak mau ditutup | Sesi uji coba tersangkut pada peramban | Klik menu profil di kanan atas, lalu pilih *Kembali ke Akun Admin*. | Klik satu kali dan tunggu pemulihan sesi. | Lakukan logout menyeluruh dan login kembali dengan akun Admin jika sesi tetap tertahan. |
