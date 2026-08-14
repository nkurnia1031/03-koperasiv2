# Katalog konten panduan pengguna

Status: **vertical slice awal tersedia; seluruh 8 langkah Absensi sudah tersedia dalam varian desktop/mobile**.

| ID | Audience | Tujuan | Route | Status gambar |
|---|---|---|---|---|
| `hrd-dashboard` | Semua pengguna HRIS | Mengenal menu dan berpindah modul | `HRD-Dashboard` | Pending 18B |
| `hrd-employee-create` | Admin/management | Menambah karyawan atau menautkan akun lama | `HRD-Karyawan` | Pending 18B |
| `hrd-login-as` | Admin/management | Menguji tampilan sebagai karyawan | `HRD-Karyawan` | Pending 18B |
| `hrd-attendance` | Karyawan | Absen masuk/pulang dengan kamera dan lokasi | `HRD-Absensi` | 8 PNG anotasi baked desktop/mobile tersedia; step kamera memakai preview sintetis khusus dokumentasi |
| `hrd-leave` | Karyawan | Mengajukan cuti atau izin dan melihat status | `HRD-Leave` | Pending 18B |
| `coop-umrah-simulation` | Anggota koperasi | Melihat paket dan menghitung simulasi Umroh | `TabunganUmroh` | Pending 18B |

Sumber data runtime ada di `app/HRD/Modules/Guide/GuideCatalog.php`. File ini hanya berisi
copy pengguna dan metadata route; aturan bisnis tetap berada pada modul pemiliknya.

## Aturan capture

- Gunakan data demo yang sudah disanitasi, bukan akun atau transaksi production.
- Satu gambar harus menjelaskan satu langkah; jangan menampilkan password, token, nomor rekening,
  atau data pribadi.
- Simpan screenshot mentah hanya sebagai artefak pengujian. Asset publik harus berupa PNG final
  yang sudah dianotasi dengan Python/Pillow, memiliki pasangan desktop/mobile, manifest checksum,
  dan alt text HTML.

## Standar kedalaman setiap panduan

Absensi menjadi contoh kedalaman minimum untuk semua alur lain. Setiap katalog panduan harus
menyediakan:

1. `Sebelum mulai`: perangkat, data, izin, atau prasyarat yang perlu disiapkan;
2. langkah bernomor yang menjelaskan tindakan dan apa yang terlihat;
3. `expected_result`: hasil yang seharusnya muncul;
4. `failure_signal`: tanda proses belum berhasil;
5. `recovery_action`: tindakan sederhana yang dapat dilakukan pengguna;
6. `retry_rule`: kapan aman mencoba lagi;
7. `stop_condition`: kapan pengguna berhenti dan meminta bantuan;
8. `Hasil akhir`: cara memastikan proses benar-benar selesai.

Contoh kondisi yang wajib dipikirkan sesuai alur: field wajib belum lengkap, data tidak ditemukan,
izin perangkat ditolak, tombol masih nonaktif, proses menunggu persetujuan, koneksi terputus,
dan hasil tidak berubah setelah disimpan. Jangan menuliskan solusi teknis seperti menghapus cache,
mengubah database, atau memanggil endpoint kepada pengguna umum kecuali ada instruksi operasional
khusus untuk Admin.
