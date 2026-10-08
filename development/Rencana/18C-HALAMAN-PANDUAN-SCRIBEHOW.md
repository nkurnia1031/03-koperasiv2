# 18C - Halaman Panduan Bergaya ScribeHow

Status: **partial; daftar/detail/pencarian/navigasi tersedia dan alur Absensi memiliki 8 langkah, 8 ilustrasi PNG desktop/mobile, serta tips kendala**.

## Hasil akhir dan acceptance criteria

Buat halaman dokumentasi internal yang dapat dicari dan dibaca seperti panduan ScribeHow:
kategori, daftar panduan, halaman detail langkah, screenshot teranotasi, prasyarat, hasil yang
diharapkan, masalah umum, panduan terkait, dan tombol `Coba Sekarang`.

Acceptance criteria:

- Tidak ada tour otomatis, modal yang tiba-tiba muncul, atau overlay yang menghalangi pengguna.
- Pengguna dapat membuka panduan dari menu dan dari konteks halaman.
- Navigasi `Sebelumnya`, `Berikutnya`, dan `Coba Sekarang` bekerja pada desktop/mobile.
- Screenshot memiliki alt text dan setiap langkah tetap jelas jika gambar gagal dimuat.
- Pencarian hanya mencari katalog panduan yang memang boleh dilihat oleh role tersebut.
- Setiap panduan menampilkan urutan lengkap `Sebelum mulai` → langkah → `Hasil akhir` →
  `Jika mengalami masalah`.
- Setiap langkah menampilkan tindakan, apa yang harus terlihat, hasil yang diharapkan, dan tanda
  bahwa proses belum berhasil.
- Setiap masalah memiliki tindakan pemulihan yang dapat dicoba pengguna, aturan kapan mencoba
  ulang, dan arahan kapan menghubungi pengelola.
- Panduan memisahkan masalah perangkat/input pengguna dari masalah layanan yang tidak dapat
  diperbaiki pengguna.

## Prerequisite dan Graphify

`depends_on: [18A, 18B, 14B, 14C]`.

Jalankan:

```text
graphify query "layout route navigation Blade page context role guide documentation" --budget 3200
```

Untuk perubahan UI, muat skill `redesign-existing-projects` yang terpin di
`development/Rencana/REDESIGN/UPSTREAM-LOCK.md` setelah Graphify.

## Handoff aktual

Vertical slice tersedia pada modul `Guide`, route `HRD-Guide` dan `HRD-Guide-Detail`, dengan
permission `hrd.guide.view` dan migration `20260814010000_hr_guide_permission`. Capture,
sanitasi, dan anotasi untuk langkah lain masih menjadi pekerjaan tahap 18B.

Screenshot final dibaca dari katalog sebagai pasangan `desktop`/`mobile` dan dirender memakai
`<picture>`. Anotasi sudah baked di dalam PNG melalui Python/Pillow; view tidak boleh menambahkan
SVG, canvas, atau layer anotasi kedua. Langkah yang belum memiliki screenshot tetap menggunakan
teks dan hasil yang diharapkan; jangan menampilkan kotak placeholder yang memberi kesan panduan
belum selesai.

## Handoff aktual

Implementasi menggunakan `app/HRD/Modules/Guide/`, bukan `app/Guide/`, agar mengikuti registry
modul HRD yang sudah dipakai aplikasi. Route dan menu ditambahkan melalui `module.php`; file pusat
`Link.php` dan dispatcher tidak diubah.

## Owned paths

Memiliki `app/HRD/Modules/Guide/`, `views/Pages/HRD/Guide/`, komponen view panduan, dan test guide renderer.
Registrasi route/menu dilakukan melalui manifest modul; integrasi file pusat dicatat untuk agent
integrasi bila registry belum mendukungnya.

Dilarang mengubah controller bisnis, `Link.php` secara langsung, kamera/GPS, Driver.js asset,
atau katalog status demo.

## Kontrak halaman

Halaman HTML: `Guide` dan `Guide-Detail?key=<guide_id>`. API pencarian, bila diperlukan,
menggunakan suffix `-Api` dan envelope yang sudah berlaku. Tombol `Coba Sekarang` hanya menuju
route GET HTML yang diizinkan role tersebut. Jangan menaruh token pada URL screenshot atau link.

Payload view minimal: `categories`, `guides`, `guide`, `before_start`, `steps`, `expected_result`,
`failure_signals`, `recovery_actions`, `stop_conditions`, `related`, `can_open_target`.
Renderer tidak membaca database transaksi secara langsung.

## Langkah implementasi

1. Buat katalog statis/terkontrol dari output 18A.
2. Buat layout daftar dan detail dengan hierarchy yang tenang.
3. Tampilkan satu langkah sebagai satu blok: nomor, tindakan, apa yang terlihat, screenshot,
   hasil yang diharapkan, dan tanda gagal.
4. Tambahkan tindakan pemulihan yang spesifik, aturan retry, dan stop condition; jangan menyuruh
   pengguna mengulang tanpa batas.
5. Tambahkan panel `Jika mengalami masalah` dengan bahasa non-teknis dan pengelompokan berdasarkan
   gejala.
6. Tambahkan contextual link dari halaman fitur tanpa mengubah alur submit.
7. Tambahkan empty, loading, not-found, forbidden, gagal validasi, dan gagal layanan state yang
   ramah.

## Kegagalan dan keamanan

Panduan yang tidak ditemukan menampilkan halaman 404 ramah, bukan exception. Role yang tidak
berhak tidak boleh melihat isi panduan internal. Link target yang tidak tersedia disembunyikan
atau diberi pesan `Fitur ini belum tersedia untuk akun Anda`.

## Verifikasi dan handoff

Lint PHP/Blade, test role visibility, route HTML/API, link target, keyboard focus, reduced motion,
dan screenshot load. Jalankan `agent-browser` pada 1440x900 dan 390x844.

```markdown
## Handoff 18C
- Halaman/route:
- Komponen dan manifest:
- Test + hasil:
- Browser scope/evidence:
- Istilah teknis yang berhasil dihapus:
- Risiko 18D:
```
