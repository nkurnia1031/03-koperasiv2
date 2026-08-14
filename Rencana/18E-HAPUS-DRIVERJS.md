# 18E - Hapus Driver.js Setelah Panduan Siap

Status: **partial; Driver.js sudah dinonaktifkan dari runtime, asset lama dipertahankan sementara**.

Penghapusan file asset dan pembersihan referensi lanjutan tetap menunggu halaman panduan `18C`
dan regresi `18F` agar tidak menghilangkan bantuan sebelum penggantinya tersedia.

## Hasil akhir dan acceptance criteria

Hapus Driver.js dari jalur aplikasi setelah halaman panduan dan status demo sudah dapat digunakan.
Tidak ada referensi asset, launcher, katalog tour, localStorage tour, atau test Driver.js yang masih
dibutuhkan. Aplikasi tetap berjalan bila JavaScript panduan tidak tersedia.

Acceptance criteria:

- Tidak ada tour otomatis atau tombol Bantuan Driver.js.
- Tidak ada request ke asset Driver.js atau CDN.
- Menu/panel panduan dapat menggantikan fungsi bantuan dasar.
- Panduan pengganti memiliki langkah detail, hasil yang diharapkan, tanda kegagalan, tindakan
  pemulihan, dan stop condition; bukan sekadar daftar tombol.
- Route HTML, API, form, kamera, GPS, dan permission tidak berubah.
- Tidak ada error console, dead link, overflow, atau regresi sidebar.

## Prerequisite dan Graphify

`depends_on: [18C, 18D]`.

Jalankan:

```text
graphify query "Driver.js tour manager layout asset guide links references" --budget 2800
```

## Owned paths

Memiliki `assets/vendor/driver.js/**`, `assets/mine/kjppt-tour-*.js`, `assets/mine/kjppt-tour.css`,
hook layout yang hanya memuat Driver.js, dan test kontrak tour yang obsolete.

Dilarang menghapus halaman panduan, mengubah route bisnis, atau merombak layout di luar hook tour.

## Langkah implementasi

1. Cari seluruh referensi Driver.js dan katalog tour.
2. Pastikan setiap konteks bantuan memiliki link halaman panduan yang detail dan sesuai audience.
3. Pastikan masalah yang sebelumnya dijelaskan oleh tour kini dijelaskan di bagian `Jika mengalami
   masalah` pada panduan terkait.
4. Hapus pemuatan asset dan launcher.
5. Hapus asset/vendor dan test yang hanya memverifikasi tour.
6. Pertahankan test yang membuktikan halaman normal tanpa JavaScript bantuan.
7. Jalankan Graphify update setelah perubahan.

## Kegagalan dan keamanan

Jika ada halaman yang hanya dapat dipahami melalui tour atau belum memiliki panduan pemulihan,
jangan hapus asset dulu; kembalikan status tahap menjadi blocked dan tambahkan panduan yang
hilang. Jangan menghapus file yang bukan Driver.js.

## Verifikasi dan handoff

Lint, test route, scan referensi, browser scope `kjppt-guide-18e-driver-removal`, dan cek network
asset. Uji desktop/mobile, keyboard, reduced motion, dan kegagalan JavaScript panduan.

```markdown
## Handoff 18E
- Referensi Driver.js yang dihapus:
- Referensi bantuan yang diganti:
- Test + hasil:
- Browser evidence:
- Risiko regresi:
- Rekomendasi 18F:
```
