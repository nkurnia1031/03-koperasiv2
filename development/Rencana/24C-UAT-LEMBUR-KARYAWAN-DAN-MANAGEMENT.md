# 24C — UAT Lembur: Karyawan dan Management

Status: **PARTIAL**

## Alur utama

1. Karyawan membuka Lembur dan membuat pengajuan menggunakan tanggal yang sudah tersedia pada
   form; time in/time out hanya berupa jam.
2. Karyawan mengisi checkbox justifikasi yang tersedia, mengirim, lalu refresh untuk memastikan
   data dan status tersimpan.
3. Admin membuka Management Lembur, memeriksa detail, total jam, jam masuk, jam keluar, dan
   justifikasi tanpa field perintah lembur lama.
4. Admin mengubah isi justifikasi/default rule dari halaman management bila memiliki permission,
   dan memastikan versi kebijakan baru tidak mengubah histori lama.
5. Admin menyetujui, mengembalikan, dan menguji action massal pada marker UAT.
6. Jika workflow menugaskan Bendahara atau Ketua, lanjutkan keputusan dengan role tersebut dan
   catat urutannya; jangan menyetujui dari actor yang sama bila no-self-approval berlaku.

## Negative dan permission

- time out lebih awal dari time in;
- durasi di luar batas policy;
- justifikasi wajib tidak dipilih;
- double submit atau retry;
- karyawan membuka management melalui URL;
- user tanpa rule-management tidak dapat mengubah batas atau justifikasi.

## Acceptance

Form dan tabel memakai istilah lembur terbaru, total jam konsisten dengan input, status dan alasan
return masuk histori/audit, data bertahan setelah refresh, dan action massal memiliki feedback
yang jelas.

Catatan: jalur submit sukses belum dapat menambah record baru tanpa absensi baru. Percobaan melalui
UI menghasilkan 422 untuk tanggal tanpa check-in/out dan 409 untuk tanggal UAT yang sudah memiliki
pengajuan. Management existing UAT tetap dapat dibuka dan menampilkan total jam, jam masuk/keluar,
dan checkbox justifikasi.
