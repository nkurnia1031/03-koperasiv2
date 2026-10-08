# 24B — UAT Absensi: Karyawan dan Review Admin

Status: **PARTIAL**

## Alur utama

1. Karyawan membuka menu Absensi.
2. Karyawan melakukan check-in dan check-out melalui interface dengan foto serta lokasi nyata
   atau mode browser yang disediakan untuk UAT.
3. Refresh halaman karyawan dan pastikan waktu, foto, lokasi, jarak, dan status tersimpan.
4. Admin membuka Management Absensi, menggunakan filter yang menyatu dengan tabel, lalu membuka
   menu pemeriksaan bukti sebelum laporan.
5. Admin memeriksa foto dan peta/jarak/titik radius. Absensi valid diterima secara default.
6. Admin mengatur titik tengah dan radius melalui peta gratis yang tersedia, menyimpan perubahan,
   lalu memastikan assignment lokasi baru tampil tanpa mengubah snapshot historis.
7. Admin membatalkan keabsahan satu absensi yang foto/jaraknya tidak sesuai, memasukkan alasan,
   lalu menguji restore bila tersedia.
8. Uji checklist dan action massal pada data UAT yang bukan payroll final.

## Negative dan permission

- Lokasi di luar radius.
- Foto kosong atau tidak valid bila validasi tersedia.
- Filter tanggal lebih dari batas yang diperbolehkan.
- Admin tanpa permission manage hanya dapat melihat, bukan membatalkan atau mengubah lokasi.
- Karyawan tidak dapat membuka route management melalui URL.

## Acceptance

Data tetap ada setelah refresh; status default `valid` terlihat; invalidation menampilkan alasan,
actor, waktu, dan audit; perubahan titik/radius berlaku untuk log baru saja; tidak ada pesan profil
karyawan pada halaman Admin; tabel memakai DataTables dan `w-100`.

Catatan: aksi check-in/out belum dapat berhasil pada browser UAT karena kamera tidak memiliki
device dan izin geolocation berstatus denied. Review Admin, map picker, bulk action, invalidation,
restore, dan persistence sudah berhasil.
