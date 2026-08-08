# Audit Super App Karyawan KJPPT — Karyawan dan Absensi

Sumber: `ref/Super App Karywan KJPPT.pdf`, terutama halaman 2–6 dan 18–22.

## Sudah tersedia

- Karyawan: NIK/nomor karyawan, nama, HP, email, tanggal masuk/selesai, kontak darurat, PKWTT/PKWT/magang, status aktif/cuti/dinas/pensiun/nonaktif, departemen, jabatan, grade I–VII, lokasi, jadwal, NPWP, BPJS Kesehatan/TK, rekening, foto, gaji pokok, tunjangan tetap/lainnya, dan ID Card cetak dengan QR identitas.
- Identitas pribadi tetap memakai `anggota`; atribut kerja berada di `hr_employees`; organisasi berada di assignment bertanggal efektif.
- Absensi: QR masuk/pulang, foto wajib dari webcam, GPS wajib diminta otomatis, geofence bersyarat konfigurasi lokasi, metadata perangkat, waktu server, jadwal dan snapshot, jam efektif setelah istirahat, toleransi keterlambatan, pulang cepat, bukti lembur, riwayat, dan ringkasan bulan.
- Formula contoh jadwal normal: 08.00–17.00, istirahat 60 menit, toleransi 10 menit. Check-in 08.13 menghasilkan terlambat 3 menit.
- Bukti lembur hanya informasi; tidak otomatis masuk payroll.

## Data yang harus diisi HRD

- Nama departemen, jabatan, dan koordinat/radius lokasi kerja tidak boleh dikarang oleh sistem.
- Karyawan lama dapat dilengkapi melalui tombol `Edit` pada `HRD-Karyawan`.
- Koordinat perangkat wajib pada setiap absensi. Geofence menjadi wajib otomatis setelah lokasi assignment memiliki latitude, longitude, dan radius.

## Ditunda ke modul terkait

- Status izin/sakit/cuti/alfa/dinas/WFH/libur berasal dari modul Cuti/Izin/Dinas dan kalender kerja.
- Koreksi absensi dan approval menunggu fondasi workflow tahap 05.
- Potongan kekurangan jam, dasar 173 jam, BPJS, PPh21, dan transfer bank merupakan tanggung jawab Payroll; absensi hanya menyediakan menit terukur.
- Token QR dinamis, endpoint foto berizin, retention, admin monitor, dan event lembur tetap menjadi pekerjaan tahap 07 penuh.
