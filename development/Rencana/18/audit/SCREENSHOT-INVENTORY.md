# Inventaris Tangkapan Layar dan Rencana Anotasi (Tahap 18B)

Status: **Perencanaan Lengkap untuk Tahap 18B**  
Standar Resolusi: **Desktop: 1440x900 px** | **Mobile: 390x844 px**  
Metode Anotasi: **Baked PNG via Python/Pillow (Bebas Ketergantungan SVG Runtime)**

---

## 1. Matriks Kebutuhan Tangkapan Layar per Alur

| ID Panduan | ID Tangkapan Layar | Langkah | Target Komponen Visual yang Disorot | Deskripsi Alt Text |
|---|---|---|---|---|
| **hrd-dashboard** | `hrd-dash-01` | 1 | Tombol pemilih workspace di navbar kanan atas | Menu pemilih workspace untuk beralih ke HRIS KJPPT. |
| | `hrd-dash-02` | 2 | Kartu ringkasan absensi hari ini dan saldo cuti | Kartu ringkasan status presensi dan sisa kuota cuti. |
| | `hrd-dash-03` | 3 | Menu navigasi samping dan kartu pintasan modul | Menu navigasi utama untuk memilih modul kerja HRIS. |
| **hrd-employee-create** | `hrd-emp-01` | 1 | Tabel daftar karyawan dan tombol Tambah Karyawan | Halaman master karyawan dengan tombol Tambah Karyawan. |
| | `hrd-emp-02` | 2 | Pilihan opsi Buat Akun Baru vs Tautkan Akun | Dialog modal opsi pembuatan akun baru atau tautkan akun koperasi. |
| | `hrd-emp-03` | 3 | Kolom input NIP, NIK, nama, jabatan, dan email | Formulir pengisian data identitas dan kepegawaian karyawan. |
| | `hrd-emp-04` | 4 | Tombol Simpan Karyawan dan notifikasi sukses | Tombol Simpan Karyawan dan baris data baru pada tabel. |
| **hrd-login-as** | `hrd-loginas-01` | 1 | Kotak pencarian karyawan dan tombol Login as | Kolom aksi pada daftar karyawan yang memuat tombol Login as. |
| | `hrd-loginas-02` | 2 | Banner kuning mode uji coba di bagian atas layar | Banner kuning indikator sedang dalam mode uji coba karyawan. |
| | `hrd-loginas-03` | 3 | Tombol Kembali ke Admin pada banner atas | Tombol Kembali ke Admin untuk memulihkan sesi kerja pengurus. |
| **hrd-attendance** | `hrd-att-01` | 1 | Judul halaman dan panel jam server resmi | Jam server resmi dan jadwal kerja pada halaman Absensi Saya. |
| | `hrd-att-02` | 2 | Dialog peramban permintaan izin akses kamera | Contoh dialog peramban meminta izin akses kamera. |
| | `hrd-att-03` | 3 | Dialog peramban permintaan izin akses lokasi | Contoh dialog peramban meminta izin akses lokasi geolokasi. |
| | `hrd-att-04` | 4 | Kotak pratinjau kamera dan indikator koordinat | Area foto webcam bukti absensi dan status kesiapan sensor. |
| | `hrd-att-05` | 5 | Tombol Ambil Foto di bawah pratinjau webcam | Tombol Ambil Foto untuk mengambil gambar bukti kehadiran. |
| | `hrd-att-06` | 6 | Tombol Absen Masuk dan Absen Pulang | Tombol pilihan jenis absensi Masuk atau Pulang. |
| | `hrd-att-07` | 7 | Notifikasi sukses penyimpanan absensi | Pesan konfirmasi keberhasilan penyimpanan presensi hari ini. |
| | `hrd-att-08` | 8 | Tabel riwayat presensi harian di bagian bawah | Tabel riwayat absensi mencantumkan tanggal, jam, dan status. |
| **hrd-leave** | `hrd-leave-01` | 1 | Kartu sisa saldo cuti tahunan dan hak izin | Kartu informasi sisa kuota saldo cuti tahunan berjalan. |
| | `hrd-leave-02` | 2 | Pemilih jenis cuti dan kalender rentang tanggal | Formulir pemilihan kategori cuti dan kalender tanggal kerja. |
| | `hrd-leave-03` | 3 | Kolom alasan dan tombol Unggah Berkas surat dokter | Kolom isian keterangan alasan dan tombol unggah berkas pendukung. |
| | `hrd-leave-04` | 4 | Tabel riwayat pengajuan dan status persetujuan | Tabel riwayat cuti menampilkan status Menunggu Persetujuan. |
| **hrd-overtime** | `hrd-ot-01` | 1 | Dashboard lembur dan tombol Ajukan Lembur | Halaman rekapitulasi lembur dan tombol Ajukan Lembur. |
| | `hrd-ot-02` | 2 | Input tanggal, jam mulai, dan jam selesai lembur | Formulir penentuan tanggal dan durasi jam kerja lembur. |
| | `hrd-ot-03` | 3 | Kolom uraian tugas dan tombol unggah dokumentasi | Kolom rincian hasil kerja lembur dan berkas bukti foto. |
| | `hrd-ot-04` | 4 | Tabel riwayat status approval berjenjang | Tabel riwayat lembur dengan status persetujuan bertingkat. |
| **hrd-business-trip** | `hrd-bt-01` | 1 | Tabel daftar SPPD dan tombol Buat Pengajuan Dinas | Modul perjalanan dinas dengan tombol Buat Pengajuan Dinas. |
| | `hrd-bt-02` | 2 | Kolom kota tujuan, keperluan, dan tanggal tugas | Formulir penentuan kota tujuan dan tanggal keberangkatan/pulang. |
| | `hrd-bt-03` | 3 | Rincian estimasi biaya transportasi dan uang saku | Formulir perincian anggaran tiket, akomodasi, dan uang muka. |
| | `hrd-bt-04` | 4 | Tombol Cetak SPPD dan lembar dokumen dinas | Tombol Cetak SPPD untuk mengunduh dokumen surat tugas resmi. |
| | `hrd-bt-05` | 5 | Formulir settlement realisasi biaya dan kwitansi | Formulir pelaporan settlement biaya riil dan unggah kwitansi. |
| **hrd-my-slip** | `hrd-slip-01` | 1 | Dropdown periode penggajian bulan/tahun | Pilihan periode bulan dan tahun pada halaman Slip Gaji Saya. |
| | `hrd-slip-02` | 2 | Rincian pendapatan, potongan BPJS, dan Gaji Bersih | Rincian komponen penghasilan, potongan, dan Take Home Pay. |
| | `hrd-slip-03` | 3 | Tombol Cetak / Unduh PDF slip gaji resmi | Tombol Unduh PDF untuk menyimpan berkas slip gaji resmi. |
| **coop-umrah-simulation** | `coop-umr-01` | 1 | Kartu paket perjalanan Umroh reguler/VIP | Daftar kartu paket Umroh beserta harga dan fasilitas hotel. |
| | `coop-umr-02` | 2 | Pilihan jadwal keberangkatan dan jumlah jamaah | Pilihan tanggal keberangkatan yang tersedia dan input kuota. |
| | `coop-umr-03` | 3 | Input uang muka (DP) dan pilihan tenor tabungan | Formulir simulasi uang muka dan kalkulasi setoran bulanan. |
| | `coop-umr-04` | 4 | Tiket minat tabungan dan nomor rekening resmi | Tiket konfirmasi pengajuan minat dan rekening tujuan setoran. |
| **coop-surat-kuasa** | `coop-sk-01` | 1 | Tabel surat kuasa dan tombol Buat Surat Kuasa | Halaman Surat Kuasa Online dengan tombol Buat Surat Kuasa Baru. |
| | `coop-sk-02` | 2 | Kolom NIK penerima, keperluan, dan batas nominal | Formulir data penerima kuasa dan batas nominal transaksi. |
| | `coop-sk-03` | 3 | Lembar surat kuasa digital dan kode verifikasi QR | Dokumen surat kuasa digital sah yang dilengkapi kode verifikasi QR. |
| **coop-shu** | `coop-shu-01` | 1 | Kartu ringkasan total penerimaan SHU tahunan | Dashboard modul SHU dan kartu total penerimaan SHU bersih. |
| | `coop-shu-02` | 2 | Rincian SHU Jasa Modal dan SHU Jasa Anggota | Tabel rincian formula pembagian jasa modal dan jasa transaksi. |
| | `coop-shu-03` | 3 | Status penyaluran dana dan tombol Cetak Rincian | Status penyaluran dana ke rekening dan tombol Cetak Rincian SHU. |
| **coop-admin-umrah** | `coop-adm-01` | 1 | Antrean tiket setoran tabungan Umroh masuk | Daftar antrean verifikasi setoran anggota pada tab Tiket Masuk. |
| | `coop-adm-02` | 2 | Modal detail bukti transfer dan mutasi bank | Modal pemeriksaan bukti transfer setoran anggota dan mutasi bank. |
| | `coop-adm-03` | 3 | Tombol Verifikasi & Setujui dan notifikasi sukses | Tombol Verifikasi & Setujui dan pembaruan saldo tabungan anggota. |

---

## 2. Standar Anotasi dan Eksekusi (SOP 18B)

Sesuai [18B-STANDAR-OPERASIONAL-CAPTURE.md](../../18B-STANDAR-OPERASIONAL-CAPTURE.md):

1. **Varian dan Resolusi Wajib**:
   - Setiap langkah memiliki pasangan **desktop (`1440x900 px`)** dan **mobile (`390x844 px`)**.
   - Halaman merender gambar menggunakan tag HTML `<picture>` dengan breakpoint `max-width: 767px` untuk mobile dan fallback desktop.
2. **Koordinat Khusus Sumber (Source-Specific Coordinates)**:
   - Koordinat target visual dihitung langsung terhadap screenshot mentah masing-masing (area kamera, tombol aksi, formulir, atau riwayat).
   - Dilarang meminjam atau menyilangkan koordinat antar-tangkapan layar yang memiliki posisi scroll berbeda.
3. **Penyatuan Anotasi (Baked PNG via Python/Pillow)**:
   - Kotak sorot, label teks, dan panah penunjuk digambar dan dibakar langsung ke file PNG final melalui script Python (`development/scripts/guides/annotate_screenshots.py`).
   - Browser tidak melakukan komputasi koordinat, tidak menggambar canvas, dan tidak menumpuk SVG overlay di atas gambar.
4. **Warna, Tipografi, dan Aksesibilitas**:
   - Warna aksen penunjuk: oranye/merah kontras `#D66634` dengan teks putih tegas.
   - Setiap gambar wajib memiliki deskripsi `alt text` yang informatif dan fallback teks langkah tetap jelas bila gambar gagal dimuat.
5. **Penyimpanan Aset dan Integritas**:
   - File gambar disimpan pada `assets/guides/{guide-id}/{step}.{variant}.png`.
   - Setiap direktori panduan wajib memuat `manifest.json` yang mencatat metadata ukuran, label target, versi anotasi, dan checksum SHA-256.
