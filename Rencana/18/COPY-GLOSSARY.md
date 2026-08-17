# Glosarium Copy Pengguna KJPPT

Dokumen ini memetakan istilah teknis internal, pengembang, dan sistem menjadi istilah bahasa Indonesia yang ramah, jelas, dan mudah dipahami oleh pengguna umum (Karyawan, Anggota Koperasi, dan Pengurus).

---

## 1. Status Bisnis dan Kesiapan Sistem

| Istilah Internal / Teknis | Istilah yang Ditampilkan ke Pengguna | Konteks Penggunaan |
|---|---|---|
| Ready / Ready for Demo | **Siap dicoba** | Fitur atau alur yang sudah dapat diuji coba dengan data contoh. |
| Partial / In Progress | **Sedang disempurnakan** | Fitur yang sudah memiliki tampilan dasar tetapi masih dalam tahap penyempurnaan alur. |
| Not Ready / Blocked | **Belum siap untuk penggunaan resmi** | Fitur yang belum diaktifkan pada lingkungan produksi. |
| Deprecated / Retired | **Tidak digunakan lagi** | Komponen atau menu lama yang telah digantikan oleh alur baru. |

---

## 2. Istilah Data, Sistem, dan Lingkungan

| Istilah Internal / Teknis | Istilah yang Ditampilkan ke Pengguna | Penjelasan untuk Pengguna |
|---|---|---|
| Fixture / Demo Seed / Mock Data | **Data contoh untuk mencoba alur** | Data tiruan untuk keperluan uji coba tanpa menyentuh data riil. |
| Production Database | **Penyimpanan data resmi** | Tempat penyimpanan data operasional resmi organisasi. |
| Migration / Database Migration | **Pembaruan struktur sistem** | Penyesuaian sistem berkala yang dilakukan otomatis oleh pengelola. |
| Rollback Migration | **Mengembalikan perubahan sistem terakhir** | Tindakan pemulihan jika pembaruan sistem mengalami kendala. |
| Backup Snapshot | **Salinan cadangan data aman** | Arsip cadangan data berkala yang disimpan di lokasi aman. |
| Endpoint / API Route | **Tautan layanan sistem** | Jalur komunikasi data internal antar modul. |
| Controller / Handler | **Pengolah perintah halaman** | Komponen internal yang memproses input formulir pengguna. |
| Exception / Internal Server Error | **Kendala sistem sementara** | Pesan jika terjadi gangguan pemrosesan data (disertai arahan hubungi pengelola). |

---

## 3. Istilah Keamanan, Identitas, dan Hak Akses

| Istilah Internal / Teknis | Istilah yang Ditampilkan ke Pengguna | Penjelasan untuk Pengguna |
|---|---|---|
| RBAC / Permission Gate | **Izin akses peran kerja** | Pengaturan hak buka menu sesuai tugas dan tanggung jawab akun. |
| Dual-Access Identity | **Akun ganda (Karyawan & Anggota)** | Satu akun yang memiliki akses ke modul HRIS sekaligus keanggotaan Koperasi. |
| Login As / Impersonation | **Mode uji coba tampilan karyawan** | Fitur khusus Admin untuk menguji tampilan layar karyawan tanpa kata sandi. |
| CSRF Token / Action Token | **Kode keamanan pengiriman form** | Pengaman otomatis agar formulir tidak dapat dimanipulasi pihak luar. |
| Session Expiry | **Waktu sesi telah berakhir** | Pemberitahuan untuk masuk ulang demi menjaga keamanan akun yang ditinggalkan. |

---

## 4. Istilah Operasional Presensi dan Perangkat

| Istilah Internal / Teknis | Istilah yang Ditampilkan ke Pengguna | Penjelasan untuk Pengguna |
|---|---|---|
| Webcam / Camera Capture | **Foto bukti kehadiran** | Pengambilan foto wajah langsung di tempat saat melakukan absensi. |
| Geolocation Coordinates / GPS | **Lokasi perangkat** | Deteksi titik keberadaan perangkat saat tombol absensi ditekan. |
| Geo-fence / Office Radius | **Radius area kantor resmi** | Batas jarak toleransi dari titik kantor yang diizinkan untuk presensi. |
| Signed QR / QR Expiry | **Kode absensi berbatas waktu** | Kode QR dinamis yang berganti berkala untuk mencegah kecurangan titip absen. |
| Device Metadata | **Informasi tipe peramban/perangkat** | Catatan teknis tipe HP/laptop untuk keperluan audit keamanan. |

---

## 5. Istilah Alur Kerja, Cuti, Lembur, dan Dinas

| Istilah Internal / Teknis | Istilah yang Ditampilkan ke Pengguna | Penjelasan untuk Pengguna |
|---|---|---|
| Workflow Approval Chain | **Persetujuan berjenjang** | Alur persetujuan permohonan dari atasan langsung hingga bagian keuangan. |
| SPPD (Surat Perintah Perjalanan Dinas) | **Surat tugas perjalanan dinas** | Dokumen resmi penugasan dinas luar kota. |
| Settlement / Expense Claim | **Laporan realisasi biaya dinas** | Formulir pertanggungjawaban pengeluaran biaya riil setelah dinas. |
| Overtime Multiplier (1/173) | **Faktor pengali upah lembur resmi** | Rumus perhitungan upah lembur sesuai ketentuan regulasi ketenagakerjaan. |
| Annual Leave Entitlement | **Hak kuota cuti tahunan** | Jumlah jatah hari cuti berbayar karyawan dalam satu tahun berjalan. |
| Working Days Calculation | **Perhitungan hari kerja efektif** | Perhitungan jumlah hari cuti yang otomatis melewati hari libur/akhir pekan. |

---

## 6. Istilah Penggajian dan Keuangan Koperasi

| Istilah Internal / Teknis | Istilah yang Ditampilkan ke Pengguna | Penjelasan untuk Pengguna |
|---|---|---|
| Take Home Pay (THP) | **Gaji bersih yang diterima** | Total penghasilan setelah ditambah tunjangan dan dikurangi seluruh potongan. |
| Reconciliation / Monthly Reconciliation | **Pencocokan ulang data bulanan** | Proses verifikasi kesesuaian jam kerja, lembur, dan potongan sebelum rilis slip gaji. |
| TER PPh21 / Tax Bracket | **Tarif efektif pemotongan pajak PPh21** | Persentase pemotongan pajak penghasilan bulanan sesuai tabel tarif resmi pemerintah. |
| SHU Jasa Modal | **Bagian SHU dari simpanan anggota** | Bagian keuntungan koperasi berdasarkan besar simpanan pokok dan wajib Anda. |
| SHU Jasa Anggota / Usaha | **Bagian SHU dari keaktifan transaksi** | Bagian keuntungan koperasi berdasarkan keaktifan Anda bertransaksi/belanja di koperasi. |
| Down Payment (DP) Umroh | **Uang muka setoran awal Umroh** | Setoran pertama untuk mengunci jadwal keberangkatan paket Umroh pilihan. |
| Tenor Tabungan | **Jangka waktu tabungan bulanan** | Pilihan lama bulan menabung hingga batas tanggal pelunasan paket ibadah. |

---

## 7. Pedoman Penulisan untuk Penulis Dokumen & Pengembang

1. **Prinsip Bahasa Pengguna**:
   - Selalu gunakan sudut pandang tindakan pengguna (*User Actions*), bukan arsitektur perangkat lunak (*Software Architecture*).
   - Hindari singkatan teknis seperti *DB, UI/UX, API, DTO, ORM, RBAC, CI/CD* pada antarmuka publik atau panduan pengguna.
2. **Kemandirian Panduan**:
   - Setiap instruksi harus dapat dipahami tanpa perlu melihat diagram alur sistem atau kode program.
3. **Pesan Kesalahan yang Memberi Solusi**:
   - Pesan gagal tidak boleh hanya berbunyi *Error 500* atau *Gagal menyimpan*, melainkan harus menjelaskan penyebab dan langkah perbaikan yang aman bagi pengguna.
