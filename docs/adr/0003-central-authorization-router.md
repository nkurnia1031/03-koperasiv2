# ADR-0003: Registry Route dan Authorization Terpusat

- **Status:** Accepted
- **Tanggal:** 2026-10-16
- **Pemilik keputusan:** Pengguna/pemilik produk
- **Spec implementasi:** [Sentralisasi authorization di `/router`](../../development/Rencana/16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md)
- **Menggantikan:** Target adapter/fallback `Link.php` pada sisa tahap 16G; bukti tahap 16G yang sudah selesai tetap berlaku.

## Konteks

Dispatcher koperasi, katalog permission, dan manifest route HRD selama ini berkembang sebagai
jalur yang berbeda. Akibatnya, satu request dapat lolos atau ditolak oleh pemeriksaan yang tidak
sama. Kasus Surat Kuasa menunjukkan risiko tersebut: gate route dapat mengenali superadmin,
sementara pemeriksaan `level === 'Admin'` di controller masih menolak akses. Route anggota dengan
akses legacy kosong juga menunjukkan bahwa konfigurasi yang tidak lengkap dapat melewati jalur
authorization tertentu.

Role & Akses sudah menyimpan grant role-permission di database dan menyediakan pengelolaan dinamis.
Kebutuhan yang tersisa adalah satu definisi route dan satu evaluator permission untuk semua route
koperasi, HRD, serta publik, tanpa mengulang array role legacy atau manifest runtime.

## Keputusan

1. Folder production `/router` di root menjadi pemilik route registry, dispatcher, metadata
   permission, middleware authorization, dan resolver superadmin. Folder ini ikut di-upload
   bersama aplikasi dan tidak boleh bergantung pada `development/`.
2. Registry `/router` menjadi satu-satunya sumber route untuk koperasi, HRD, dan endpoint publik.
   `Link.php` dihapus setelah seluruh route, alias URL, controller/handler, method, tipe respons,
   workspace, status, dan permission terdaftar serta diuji. Manifest modul HRD tidak lagi
   menambahkan route saat runtime.
3. Route memakai kode permission stabil dari registry. Grant/revoke permission untuk role tetap
   dinamis di database melalui UI Role & Akses yang ada; UI tidak mengubah kode permission pada
   setiap route.
4. Seluruh request melewati satu middleware authorization sebelum dispatch. Satu evaluator
   terpusat menentukan grant route dan permission, termasuk permission yang dipanggil dari
   controller/service. Tidak ada array role legacy atau pengecekan level akun sebagai gate akses.
5. Superadmin melewati pemeriksaan permission, termasuk permission baru atau belum terdaftar pada
   role. Status route `blocked` tetap menolak. Route yang tidak terdaftar tidak dijalankan.
   Autentikasi, method, CSRF, dan pemeriksaan kepemilikan/isolasi record tetap berlaku.
6. Pendaftaran anggota publik memakai route khusus yang eksplisit publik. CRUD anggota untuk
   melihat atau memodifikasi data tetap terlindungi permission admin; pemisahan ini tidak
   menghapus validasi pendaftaran, CSRF, anti-bot, atau aturan kepemilikan.
7. Grant role yang sudah ada dipertahankan dan diperiksa terhadap akses sebelum migrasi. Perbaikan
   yang menutup celah keamanan boleh mengubah akses; setiap perubahan tersebut harus dijelaskan
   dalam laporan parity, seed/migration, dan tes.

## Konsekuensi

- Semua route perlu dipindahkan dan dipetakan sebelum `Link.php` dapat dihapus; pemindahan parsial
  tidak memenuhi keputusan ini.
- Bootstrap aplikasi, composer autoload bila diperlukan, migration/seed permission, navigation,
  script katalog, README upload, serta test harus membaca registry yang sama.
- Matriks role dinamis yang sudah ada tetap menjadi tempat administrator mengubah grant. Kode
  route dan permission adalah kontrak aplikasi yang berubah melalui source review.
- Hard delete, impersonation, migration web, export sensitif, dan operasi lain tetap harus
  menggunakan permission pusat. Konfirmasi, audit, validasi domain, dan kepemilikan record tetap
  menjadi kontrol terpisah.
- Alias dan URL lama dipertahankan sejauh masih menjadi kontrak aplikasi; keberadaan file
  `Link.php` atau fallback authorization tidak dipertahankan.

## Alternatif yang ditolak

- **Mempertahankan `Link.php` sebagai adapter kompatibilitas:** tetap mempertahankan dua sumber
  definisi route dan membuka peluang gate legacy aktif kembali.
- **Membuat editor route-permission pada UI:** tidak diperlukan; pengaturan grant role yang sudah
  ada tetap dinamis, sedangkan kode permission per route menjadi kontrak stabil di `/router`.
- **Memberi superadmin bypass semua kontrol:** ditolak karena autentikasi, method, CSRF, status
  `blocked`, dan kepemilikan data bukan pemeriksaan permission route.
