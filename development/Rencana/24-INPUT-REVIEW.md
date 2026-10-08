# Input Review 24 - Prasyarat Kamera dan GPS UAT

Status: OPEN REVIEW - tidak memblokir review Admin yang sudah dapat diuji

## Temuan

Pada browser UAT, halaman Absensi karyawan berhasil dibuka dan seluruh state validasi tampil,
namun tombol `Absen Masuk` dan `Absen Pulang` tetap disabled karena browser tidak menyediakan
device kamera dan permission geolocation berstatus `denied`.

Akibatnya, POST check-in/out tidak boleh dipaksakan dan tidak ada data absensi palsu yang ditulis.

## Input minimum yang diperlukan bila ingin menutup 24B

1. Browser interaktif/headed atau device test dengan kamera virtual yang dapat dipilih.
2. Permission kamera dan lokasi untuk origin aplikasi diberikan sebelum membuka halaman Absensi.
3. Satu waktu check-in dan check-out UAT yang tidak berbenturan dengan payroll final.

Pemilik aplikasi hanya perlu memberi keputusan apakah UAT kamera/GPS dilanjutkan pada perangkat
interaktif. Tidak ada credential, token, atau data pribadi yang disimpan di file ini.

## Batasan

Review Admin tetap berhasil melalui data histori yang sudah ada: filter, peta Leaflet, titik tengah
radius, invalidation, restore, bulk action, dan persistence. Temuan ini khusus bukti capture dari
perangkat karyawan, bukan kegagalan rule validasi Admin.
