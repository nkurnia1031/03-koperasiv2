# Orkestrasi 18 - Panduan Pengguna Berbasis Screenshot

Status: **partial; runtime panduan dan copy publik tersedia, capture screenshot dan regresi akhir belum selesai**.

## Tujuan

Menyediakan panduan penggunaan internal bergaya ScribeHow yang mudah dipahami pengguna
non-teknis. Panduan dibuka saat diperlukan, tidak muncul otomatis, dan menjelaskan tindakan
pengguna melalui langkah, screenshot, penanda visual, serta hasil yang diharapkan.

Driver.js tidak lagi menjadi jalur utama. Setelah panduan lulus, asset dan integrasi Driver.js
dihapus melalui `18E`.

## Urutan dan dependensi

```text
17A Migration/Backup
  -> 18A Audit konten dan daftar panduan
  -> 18B Capture screenshot dan anotasi baked Python/Pillow
  -> 18C Halaman panduan
  -> 18D Bahasa status demo dan integrasi link
  -> 18E Hapus Driver.js
  -> 18F Regresi visual, aksesibilitas, dan handoff
  -> 17F Security/UAT
```

`17B` dan `17C` tidak dijalankan lagi; keduanya dipertahankan sebagai catatan historis.
`17D` diteruskan oleh `18D` untuk perbaikan bahasa pengguna.

## Kontrak bersama

- Stack tetap PHP MVC kustom, BladeOne, Bootstrap 4, dan JavaScript yang sudah tersedia.
- Graphify wajib dijalankan sebelum membaca source; browser/visual wajib memakai `agent-browser`.
- Capture/anotasi dan perubahan manifest publik dijalankan serial. AGY bukan default dan hanya
  dipakai bila agent utama menilai delegasi lebih efektif/efisien atau user memintanya. Aturan
  lengkap ada di `development/Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md`.
- Panduan tidak mengubah endpoint, permission, formula, workflow, kamera, GPS, atau validasi.
- Screenshot hanya memakai data demo/synthetic yang tidak mengandung password, token, nomor rekening,
  NPWP, KTP, foto pribadi, atau data produksi.
- Setiap screenshot memiliki teks alternatif dan deskripsi langkah yang tetap berguna tanpa gambar.
- Anotasi sudah menyatu pada PNG final melalui Python/Pillow; browser tidak menggambar overlay.
- Prosedur capture dan anotasi mengikuti [18B-STANDAR-OPERASIONAL-CAPTURE.md](18B-STANDAR-OPERASIONAL-CAPTURE.md)
  sebagai single source of truth.
- Setiap langkah yang memiliki gambar menyediakan pasangan desktop/mobile dan manifest checksum.
- Copywriting memakai bahasa tindakan pengguna. Istilah seperti endpoint, fixture, migration,
  signed QR, retention, dan reconciliation tidak boleh tampil pada panduan pengguna.
- Design system dan layout yang ada dipertahankan. Gunakan skill `redesign-existing-projects`
  terpin hanya pada tahap yang mengubah UI panduan, setelah Graphify.

## Standar isi panduan detail

Setiap panduan wajib mengikuti kedalaman alur yang sudah diterapkan pada panduan Absensi. Panduan
tidak berhenti pada instruksi tombol, tetapi menjelaskan apa yang seharusnya terlihat dan apa yang
harus dilakukan jika hasilnya berbeda.

Setiap langkah minimal memiliki:

1. tindakan pengguna;
2. kondisi awal atau prasyarat;
3. screenshot desktop/mobile bila target dapat dilihat;
4. hasil yang diharapkan;
5. tanda bahwa proses belum berhasil;
6. tindakan perbaikan yang dapat dilakukan pengguna;
7. kapan pengguna boleh mencoba ulang dan kapan harus berhenti atau menghubungi pengelola.

Setiap alur juga memiliki bagian `Sebelum mulai`, `Hasil akhir`, dan `Jika mengalami masalah`.
Masalah ditulis dengan bahasa pengguna, bukan istilah endpoint, database, fixture, token, atau
exception. Jangan mengklaim proses berhasil hanya karena tombol dapat diklik.

## Matriks ownership

| Tahap | Ownership | Dependensi |
|---|---|---|
| 18A | inventaris panduan, copy, dan acceptance | 17D, PDF crosscheck |
| 18B | capture, sanitasi, anotasi baked Python/Pillow, manifest, dan pasangan desktop/mobile | 18A, agent-browser |
| 18C | halaman panduan dan renderer langkah | 18A, 18B |
| 18D | bahasa status demo dan tautan bantuan | 18C, 17D |
| 18E | penghapusan Driver.js | 18C, 18D |
| 18F | regresi visual, aksesibilitas, dan handoff | 18A-18E |

Setiap agent hanya menyentuh `owned_paths` pada file tugasnya. Handoff wajib mencantumkan file,
test, screenshot scope, defect, dan rekomendasi.

## Definition of done rangkaian 18

Pengguna dapat menemukan panduan, memahami langkah tanpa istilah teknis, melihat screenshot yang
jelas dengan panah/kotak, menuju halaman yang benar, dan menyelesaikan tindakan tanpa overlay
otomatis. Tidak ada Driver.js yang dimuat. Desktop/mobile, keyboard, reduced motion, HTML/API,
dan alur bisnis tetap lulus regresi.
