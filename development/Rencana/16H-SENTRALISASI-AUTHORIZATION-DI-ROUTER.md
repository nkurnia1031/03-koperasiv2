# 16H — Sentralisasi Authorization dan Route di `/router`

`depends_on: [16F-REGRESI-KEAMANAN-DAN-HANDOFF, 16G-G1-G3-FONDASI-ROUTE-CATALOG]`

**Status:** Implementasi #27 dan verifikasi lokal selesai; review final dilakukan sebelum tiket ditutup.
**Tanggal:** 2026-10-16.
**Keputusan arsitektur:** [ADR-0003](../../docs/adr/0003-central-authorization-router.md).
**Test seams:** disetujui pengguna pada 2026-10-16.
**Issue induk:** [#26 — Sentralisasi authorization di `/router`](https://github.com/nkurnia1031/03-koperasiv2/issues/26).

## Tujuan

Satukan definisi route dan keputusan authorization aplikasi koperasi, HRD, dan publik ke folder
production `/router` pada root repository. Hilangkan `Link.php` dan registrasi route runtime dari
manifest HRD setelah seluruh route berpindah dan parity test membuktikan hasilnya.

Rencana ini melanjutkan fondasi G1–G3 pada 16G. Sisa rollout G4–G5 dan rekomendasi sebelumnya
untuk mempertahankan `Link.php` sebagai adapter/fallback **digantikan** oleh target penghapusan
total ini. Bukti 16G yang telah selesai tidak diulang.

## Masalah

- Dispatcher legacy `Link.php`, `AccessRouteCatalog`, dan registrasi manifest HRD membentuk jalur
  route dan permission yang berbeda.
- Rollout flag masih memungkinkan sebagian route memakai daftar `akses` lama atau tidak melewati
  gate dinamis.
- Pengecekan permission di controller dapat membatalkan keputusan gate pusat; superadmin yang
  lolos gate route masih dapat ditolak oleh pemeriksaan level hardcoded.
- Route mutasi anggota dengan metadata akses legacy kosong berisiko tersedia tanpa gate yang
  dimaksud.

## Keputusan yang sudah disepakati

1. `/router` adalah folder production di root dan harus masuk daftar upload aplikasi.
2. Satu registry `/router` menyuplai nama route, alias, controller/handler, method, format
   respons, workspace, kode permission, status, dan metadata dispatch untuk semua aplikasi.
3. Tidak ada lagi `Link.php` sebagai sumber, adapter, atau fallback. Manifest HRD tidak
   mendaftarkan route terpisah saat runtime.
4. Middleware authorization yang sama berjalan sebelum dispatch untuk setiap route. Permission
   dinilai oleh satu gate. Role grants tetap tersimpan dinamis pada tabel RBAC yang sudah ada dan
   dikelola lewat UI Role & Akses. Kode permission per route stabil di registry, bukan editor
   dinamis baru.
5. Superadmin melewati pemeriksaan permission, termasuk kode permission baru/tidak dikenal pada
   route terdaftar. Route `blocked` tetap ditolak; route yang tidak terdaftar tidak dieksekusi.
   Autentikasi, method, CSRF, validasi bisnis, dan kepemilikan/isolasi record tetap berlaku.
6. Pemeriksaan akses berbasis array role atau `level` harus dihapus dari jalur authorization dan
   diganti kode permission terpusat. Pemeriksaan status bisnis dan data milik pengguna tetap
   dipertahankan.
7. Pendaftaran anggota publik dipisahkan dari endpoint CRUD anggota. Route pendaftaran eksplisit
   publik dan tetap mempertahankan validasi, anti-bot, signature, dan CSRF; mutasi CRUD anggota
   memakai permission admin.
8. Role/grant yang sah tetap sama setelah migrasi, kecuali perubahan yang terbukti memperbaiki
   celah. Perbedaan harus terdokumentasi dan diuji.

## Ruang lingkup

- Buat `/router` production package untuk route registry, resolver/dispatcher, middleware dan
  evaluator permission, resolver superadmin, serta definisi permission per route.
- Alihkan entry point, autoload/bootstrap, navigation, layanan Access yang mengevaluasi izin,
  migration/seed permission, serta alat audit katalog agar memakai registry/gate tunggal.
- Pindahkan seluruh definisi route koperasi, HRD, dan publik. Pertahankan URL dan alias lama yang
  masih menjadi kontrak aplikasi, format respons, serta semantik handler.
- Pisahkan pendaftaran publik dan CRUD anggota, lalu pastikan semua aksi membaca/mengubah data
  anggota dilindungi permission serta tetap menghormati scope record.
- Hilangkan route module manifest sebagai sumber runtime, daftar role legacy, feature flag yang
  membagi authorization antara lama dan baru, referensi runtime ke `Link.php`, lalu hapus file
  `Link.php`.
- Perbarui `README.md`, autoload production, script audit lokal, migration reader, dan dokumentasi
  handoff agar menyatakan `/router` ikut di-upload. Tidak ada kode production yang boleh membaca
  file di `development/`.

## Batas arsitektur

- Pertahankan custom MVC PHP 8.2, BladeOne, controller, handler, route URL, dan kontrak HTML/API
  yang ada. Jangan menambah framework, router DSL, DI container, SPA, atau tabel role baru.
- `/router` menjadi satu-satunya sumber keputusan route authorization. Layanan/UI `Access` boleh
  tetap menjadi fitur administrasi yang menyimpan grant role, audit, dan katalog untuk UI, tetapi
  tidak boleh mempunyai gate alternatif.
- Route yang tidak dikenal registry menghasilkan not-found dan tidak memanggil handler. Route
  terdaftar tetapi permission-nya baru/tidak dikenal hanya dapat melewati pemeriksaan permission
  untuk superadmin; user lain gagal tertutup. Metadata dispatch yang tidak lengkap ditolak saat
  validasi registry.
- Route `blocked` selalu ditolak sebelum evaluasi permission, termasuk bagi superadmin.
- Route mutasi, termasuk pendaftaran publik, harus memeriksa method dan CSRF sebelum handler.
  Superadmin tidak melewati kedua pemeriksaan ini.
- Migrasi/seed harus mempertahankan permission code dan assignment yang sudah dipakai Role &
  Akses. Perubahan file migration historis harus dibuktikan aman untuk instalasi baru dan database
  yang telah mencatat migration tersebut.
- Tidak boleh ada dua file metadata yang berisi daftar route/permission yang sama. Jika reader lama
  harus dijaga untuk sejarah migration, shim hanya boleh meneruskan ke registry `/router` tanpa
  menyimpan data atau keputusan authorization duplikat.

## Acceptance criteria

1. Semua route aktif koperasi, HRD, publik, file/download, API, dan route blocked tercatat tepat
   satu kali dalam registry `/router`, dengan alias unik, handler valid, method, response, workspace,
   status, dan permission sesuai kontrak.
2. Runtime tidak mendaftarkan route dari `Link.php` atau manifest module HRD. Tidak ada fallback
   authorization, feature flag, daftar array role, atau pemeriksaan level yang bisa melewati gate.
3. Satu middleware dijalankan sebelum handler di semua workspace. Tes dispatcher membuktikan route
   tidak dapat berjalan melalui jalur alternatif.
4. Superadmin diizinkan untuk permission terdaftar maupun baru/tidak dikenal. Route `blocked`,
   route tidak terdaftar, autentikasi, method, CSRF, dan batas kepemilikan tetap mengikuti aturan
   di atas.
5. Role grant/revoke tetap dapat diubah melalui UI Role & Akses, persisten setelah refresh, dan
   dievaluasi oleh gate pusat. Role non-superadmin mempertahankan akses baseline yang disetujui;
   semua perbedaan keamanan memiliki laporan dan regression test.
6. Pendaftaran publik dapat dijalankan hanya pada route khusus dengan validasi dan perlindungan
   sebelumnya. Guest/non-admin tidak dapat membaca atau mengubah data melalui route CRUD anggota;
   akses admin melewati permission terpusat dan tetap menghormati ownership/scope.
7. Route alias, method, tipe respons, redirect, payload bisnis, CSRF, dan perilaku navigasi tetap
   kompatibel, kecuali koreksi keamanan yang dicatat.
8. `Link.php` dihapus dari repository dan tidak direferensikan oleh runtime, migration, script,
   tests, README, atau handoff aktif. `/router` tercantum sebagai kode production untuk upload.
9. Migration/seed permission teruji pada database disposable dari kondisi kosong dan upgrade;
   tidak menghapus grant, audit, transaksi, atau histori role yang sudah ada.
10. PHPUnit dan suite Playwright Access yang disetujui lulus. Manual tidak dijalankan kecuali
    Playwright meninggalkan pertanyaan khusus, ada satu issue untuk skenario tersebut, dan user
    memberi izin eksekusi untuk issue itu.

## Test seams yang disetujui

- **PHPUnit registry:** keunikan route/alias, validasi metadata, method/response, publik/blocked,
  dan kegagalan tertutup untuk user biasa.
- **PHPUnit middleware/gate:** superadmin dengan permission dikenal/tidak dikenal; role biasa
  dengan grant dinamis; blocked; guest; method salah; CSRF invalid; ownership tetap di service.
- **PHPUnit integrasi dispatcher/data:** seluruh route menuju satu middleware; route pendaftaran
  publik terpisah; CRUD anggota tertolak bagi guest/non-admin; role dan grant tetap persisten.
- **PHPUnit parity:** baseline akses lama dibanding permission/grant hasil migrasi, dengan setiap
  selisih yang disetujui tercatat.
- **Playwright:** alur Role & Akses dan route representatif, memakai test fixture/session tersendiri
  sesuai scope; jalankan suite `browser:access-role` dan `browser:access-security` yang sudah ada
  plus assertions baru yang relevan.
- **Manual:** hanya fallback kontekstual mengikuti kebijakan repo; tiket dan izin user terpisah
  wajib sebelum interaksi manual.

## Batas verifikasi dan risiko

- Tidak ada implementasi atau tes aplikasi yang dijalankan pada tahap spec ini.
- Security migration harus meninjau seluruh permission khusus (hard delete, impersonation,
  migration web, export sensitif, access management) dan memastikan penggunaan permission terpusat
  tidak menghilangkan audit, konfirmasi, anti-bot, atau validasi domain.
- Update migration lama, upload folder `/router`, perbedaan antara Role & Akses UI dan runtime,
  serta parity semua route merupakan risiko utama. Implementasi dilakukan per ticket setelah
  ticket graph disetujui; migrasi database dan verifikasi akhir serial.

## Di luar cakupan

- Editor UI untuk mengganti permission code per route.
- Perubahan hak role bisnis selain koreksi yang diperlukan untuk menjaga baseline dan menutup
  celah yang terverifikasi.
- Perubahan desain UI Role & Akses, membership/employee boundary, URL produk, payload API, atau
  aturan bisnis controller.
- Manual UAT tanpa issue khusus dan persetujuan user.

## Ticket graph (2026-10-16)

Issue induk [#26](https://github.com/nkurnia1031/03-koperasiv2/issues/26) tetap terbuka sebagai
spec dan umbrella. Enam child issue sudah diterbitkan dengan label `enhancement` dan
`ready-for-agent`; native dependency GitHub membatasi urutan implementasi:

1. [#27 — Auth-1-Router-Foundation](https://github.com/nkurnia1031/03-koperasiv2/issues/27) — fondasi `/router` dan permission gate tunggal; implementasi, review independen, dan regresi selesai; issue ditutup.
2. [#28 — Auth-2-Pisah-Registrasi-dan-CRUD-Anggota](https://github.com/nkurnia1031/03-koperasiv2/issues/28) — blocker #27 ditutup; issue siap dikerjakan.
3. [#29 — Auth-3-Migrasi-Route-Koperasi-dan-Publik](https://github.com/nkurnia1031/03-koperasiv2/issues/29) — menunggu #28.
4. [#30 — Auth-4-Migrasi-Route-HRD](https://github.com/nkurnia1031/03-koperasiv2/issues/30) — menunggu #29.
5. [#31 — Auth-5-Pusatkan-Pemeriksaan-Role-dan-Level](https://github.com/nkurnia1031/03-koperasiv2/issues/31) — menunggu #30.
6. [#32 — Auth-6-Hapus-Link-php-dan-Tutup-Migrasi](https://github.com/nkurnia1031/03-koperasiv2/issues/32) — menunggu #31.

Sesi implementasi mengerjakan satu issue pada satu waktu. Tiket berikutnya actionable setelah
blocker sebelumnya ditutup dengan bukti acceptance. Manual test tetap memerlukan issue khusus dan
izin eksplisit pengguna untuk skenario itu.

## Progress tiket #27

- Root package `/router` memuat registry tervalidasi, middleware authorization, evaluator permission,
  dan resolver superadmin. Middleware kini meminta `RouteRegistry`, memeriksa nama route sebelum
  permission, lalu menolak route yang tidak terdaftar dengan 404 tanpa memanggil gate.
- Regression review menghapus bypass arbitrary permission untuk `level=Admin` dan `idAnggota=0`.
  Superadmin tetap satu-satunya bypass umum; autentikasi, status `blocked`, method, dan CSRF tetap
  berlaku. Penolakan route JSON mempertahankan format JSON.
- Transisi live masih melalui `AccessRouteGuard` dan `AccessRouteCatalog`; registry penuh `/router`
  menjadi sumber runtime saat migrasi route #29–#30. Fallback grant berbasis level tetap sementara
  untuk baseline dan akan diaudit/dihapus atau diberi disposisi pada #31. Pengecualian bootstrap
  Admin untuk `coop.system.migration` hanya saat belum ada superadmin aktif juga masuk audit #31.
- PHPUnit penuh: 453 tes, 6.833 assertion, 24 skip. Browser tidak diperlukan untuk fondasi ini;
  Playwright tetap dijalankan pada tiket route representatif.
- `Link.php`, manifest runtime HRD, gate legacy pada route yang belum dimigrasikan, dan pemeriksaan
  role/level di controller masih menunggu tiket #29–#32.
- Review independen Standards dan Spec lulus; temuan middleware registry dan bypass Admin/ID 0
  ditutup. Issue #27 ditutup dengan bukti tes; berikutnya #28 untuk pemisahan pendaftaran publik
  dan CRUD anggota dalam sesi implementasi baru.
