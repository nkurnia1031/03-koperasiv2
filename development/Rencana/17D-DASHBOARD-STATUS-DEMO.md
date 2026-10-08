# 17D - Dashboard dan Status Demo

Status: **katalog internal tersedia; copy publik dan halaman panduan dilanjutkan pada 18C-18D**.

## Hasil akhir

`DemoReadinessCatalog` tetap menjadi sumber tunggal status internal. Dashboard HRIS dan dashboard
koperasi Admin/management boleh menampilkan alert dan panel status, tetapi teks untuk pengguna
umum harus dipresentasikan ulang sebagai:

- `Siap dicoba`;
- `Sedang disempurnakan`;
- `Belum siap untuk penggunaan resmi`.

Anggota biasa dan karyawan ESS tidak melihat detail internal tanpa permission.

## Kontrak internal

Item internal memiliki `module`, status internal, fitur tersedia, gap, rekomendasi, route, dan
tanggal pembaruan. Detail seperti QR signed/expiry, retention foto, rekonsiliasi pajak, parallel
payroll, atau sign-off production boleh dipakai untuk checklist internal, tetapi tidak boleh tampil
mentah kepada pengguna umum.

Presenter publik, copywriting, serta link ke panduan menjadi ownership `18D`. Screenshot panduan
menjadi ownership `18B`; jangan membuat screenshot langsung dari modal status.

## Depends, Graphify, dan batas

Depends on rencana 07-13, 99, dan crosscheck PDF. Jalankan:

```text
graphify query "DemoReadinessCatalog dashboard status audience guide link" --budget 3000
```

Jangan mengubah migration, Driver.js manager, kamera/GPS, atau workflow bisnis pada tahap ini.

## Verifikasi dan handoff

Test audience Admin/management versus anggota/karyawan, modal/panel keyboard/mobile, dead link,
encoding, dan status yang tidak mengklaim production-ready. Handoff berikutnya adalah `18A`.
