# Audit Super App Karyawan KJPPT — Karyawan dan Absensi

Sumber: `development/ref/Super App Karywan KJPPT.pdf`, terutama halaman 2–6 dan 18–22.

Crosscheck lengkap terhadap PDF root project pada 11 Agustus 2026 dicatat di
`development/Rencana/PDF-CROSSCHECK-2026-08-11.md`. Dokumen ini menjadi daftar gap yang harus dibawa ke
UAT; jangan menganggap vertical slice sebagai fitur produksi.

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

## Hasil crosscheck terbaru

Kebutuhan master karyawan dan alur absensi utama pada PDF sudah terpetakan. Kekurangan yang
belum boleh dilupakan adalah QR signed/expiry, koreksi absensi melalui approval, admin monitor,
endpoint foto terotorisasi, retention, serta pengambilan status izin/sakit/cuti/dinas/WFH dari
modul pemiliknya. Waktu server tetap dipakai sebagai keputusan keamanan, meskipun PDF menyebut
waktu perangkat.
