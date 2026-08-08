# Cara Memulai dan Menguji Workspace HRD

Dokumen ini sesuai kondisi setelah profil Karyawan dan Absensi diselaraskan dengan brief `Super App Karywan KJPPT.pdf`.

## 1. Persiapan

```powershell
Set-Location D:\Laragon\www\2024\panel.koperasi-ppt.com
composer install
vendor\bin\phinx migrate -e development
```

Pastikan Laragon dan MySQL berjalan serta `.env` menunjuk database development yang benar.

## 2. Admin melengkapi karyawan

1. Login sebagai Admin, pilih **Kelola HRD**, lalu buka `HRD-Karyawan`.
2. Klik **Tambah Karyawan** untuk membuat akun non-anggota atau menautkan akun lama.
3. Isi identitas, hubungan kerja, status, tanggal masuk, kontak darurat, organisasi, jadwal, BPJS, rekening, dan komponen dasar.
4. Data yang belum diketahui boleh dikosongkan; jangan mengarang departemen, jabatan, lokasi, BPJS, atau rekening.
5. Gunakan tombol **Edit** untuk melengkapi karyawan lama dan tombol ID Card untuk mencetak kartu.

Akun non-anggota dibuat dengan `noAnggota = NULL`, level `Karyawan`, verifikasi, profil employee, assignment jadwal, dan role `employee` dalam satu transaksi.

## 3. Login karyawan

1. Logout dari Admin.
2. Login memakai nomor pekerja dan password sementara.
3. Pada perangkat baru, masukkan OTP dari email.
4. Karyawan diarahkan ke `HRD-Dashboard` dan tidak mendapatkan menu koperasi.

## 4. Absensi

1. Buka `HRD-Absensi`.
2. Saat halaman dibuka, browser otomatis meminta izin kamera dan lokasi. Izinkan keduanya.
3. Pastikan video webcam tampil, lalu klik **Ambil Foto**. Foto harus diambil dari webcam; unggah file tidak digunakan.
4. Jika browser memblokir kamera/lokasi, klik **Coba Lagi Kamera** atau **Coba Lagi** pada panel lokasi. Tanpa foto dan lokasi, tombol absensi tetap tidak aktif.
5. Jika lokasi kerja memiliki geofence, absensi di luar radius akan ditolak. Jika radius belum dikonfigurasi, koordinat tetap dicatat sebagai audit.
6. Klik **Absen Masuk** atau **Absen Pulang**.
7. Waktu resmi diambil dari server; waktu HP hanya metadata.

Jadwal awal adalah Senin–Jumat 08.00–17.00, istirahat 60 menit, toleransi 10 menit. Admin dapat membuka `HRD-Absensi-QR` untuk mencetak QR pintu masuk dan keluar.

## 5. Endpoint utama

- `HRD-Karyawan` — halaman master karyawan.
- `HRD-Karyawan-Api` — daftar JSON.
- `HRD-Karyawan-Detail-Api?key={id}` — detail untuk edit.
- `HRD-Karyawan-CRUD` — POST tambah.
- `HRD-Karyawan-Update` — POST ubah.
- `HRD-Karyawan-IDCard?key={id}` — ID Card HTML cetak.
- `HRD-Absensi` — absensi mandiri.
- `HRD-Absensi-Api` — status, riwayat, jadwal, dan ringkasan JSON.
- `HRD-Absensi-CheckIn` / `HRD-Absensi-CheckOut` — POST mutasi.
- `HRD-Absensi-QR` — lembar QR masuk/pulang untuk Admin.

Mutasi tanpa CSRF menghasilkan 419, tanpa permission 403, method salah 405, konflik 409, dan validasi 422.

## 6. Verifikasi

```powershell
vendor\bin\phpunit tests\HRD --testdox
Get-ChildItem app\HRD,tests\HRD,db\migrations -Recurse -File -Filter *.php |
    ForEach-Object { php -l $_.FullName }
vendor\bin\phinx status -e development
graphify update .
```

Uji migration `down/up` hanya pada database testing:

```powershell
vendor\bin\phinx rollback -e testing -t 20260810050000
vendor\bin\phinx migrate -e testing
```

## 7. Batas implementasi

Koreksi/approval absensi, status otomatis dari Cuti/Izin/Dinas, kalender libur, QR dinamis bertanda tangan, admin monitor, retention foto, dan integrasi Payroll belum dianggap selesai. Perhitungan dasar 173 jam dan potongan gaji berada di modul Payroll; absensi hanya menyediakan menit yang dapat diaudit.

Insiden lama—array-to-string, CSRF dari bentuk request, menu hilang, halaman menghasilkan JSON, path cache Blade, dan kegagalan berstatus HTTP 200—tetap dicatat pada rencana 04A dan sudah dilindungi oleh runtime test.
