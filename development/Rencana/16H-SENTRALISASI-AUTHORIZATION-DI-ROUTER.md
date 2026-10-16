# 16H — Sentralisasi Authorization dan Route di `/router`

`depends_on: [16F-REGRESI-KEAMANAN-DAN-HANDOFF, 16G-G1-G3-FONDASI-ROUTE-CATALOG]`

**Status:** #27–#32 selesai dengan bukti lokal; implementasi scope 16H ditutup.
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
2. [#28 — Auth-2-Pisah-Registrasi-dan-CRUD-Anggota](https://github.com/nkurnia1031/03-koperasiv2/issues/28) — ditutup setelah PHPUnit dan Playwright fixture terisolasi memverifikasi pemisahan pendaftaran publik dan CRUD anggota. Lihat [HANDOFF-28](ACCESS/HANDOFF-28-AUTH-2-ANGGOTA.md).
3. [#29 — Auth-3-Migrasi-Route-Koperasi-dan-Publik](https://github.com/nkurnia1031/03-koperasiv2/issues/29) — ditutup setelah migrasi registry koperasi/publik, parity role, PHPUnit, dan Playwright fixture terisolasi. Lihat [HANDOFF-29](ACCESS/HANDOFF-29-AUTH-3-ROUTE-KOPERASI-PUBLIK.md).
4. [#30 — Auth-4-Migrasi-Route-HRD](https://github.com/nkurnia1031/03-koperasiv2/issues/30) — ditutup setelah migrasi registry HRD, PHPUnit, Playwright, dan review; lihat [HANDOFF-30](ACCESS/HANDOFF-30-AUTH-4-MIGRASI-ROUTE-HRD.md).
5. [#31 — Auth-5-Pusatkan-Pemeriksaan-Role-dan-Level](https://github.com/nkurnia1031/03-koperasiv2/issues/31) — selesai dengan PHPUnit, Playwright, audit exception, dan review; lihat [HANDOFF-31](ACCESS/HANDOFF-31-AUTH-5-PUSATKAN-ROLE-PERMISSION.md).
6. [#32 — Auth-6-Hapus-Link-php-dan-Tutup-Migrasi](https://github.com/nkurnia1031/03-koperasiv2/issues/32) — selesai dengan PHPUnit, migration disposable, Playwright, dan review; lihat [HANDOFF-32](ACCESS/HANDOFF-32-AUTH-6-HAPUS-DISPATCHER-LEGACY.md).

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

## Progress tiket #28

- Status implementasi: `DONE`; semua acceptance criteria issue #28 telah diverifikasi dengan
  PHPUnit dan Playwright pada schema terisolasi. Handoff lengkap berada di
  `development/Rencana/ACCESS/HANDOFF-28-AUTH-2-ANGGOTA.md`.
- Pendaftaran publik memakai `Daftar-Anggota` POST-only dengan CSRF, Turnstile, tanda tangan,
  dan service pendaftaran yang ada. Route baca, CRUD, verifikasi, export, alias, dan API anggota
  terdaftar di root `/router` serta melewati authorization middleware sebelum dispatch.
- CRUD publik tidak dapat memilih aksi admin. Verifikasi dan penghapusan memakai POST + CSRF;
  metadata method mengikuti method yang didukung handler.
- PHPUnit: 111 tes, 3.577 assertion lulus, 9 skipped. Playwright fixture terisolasi: setup login
  sintetis 1/1 dan suite `browser:access-security` 15/15 lulus di desktop/tablet/mobile. Admin
  berhasil mengubah anggota sintetis; respons POST 200 HTML dan perubahan bertahan setelah membuka
  kembali form serta refresh. Guest, method salah, dan CSRF hilang ditolak sesuai kontrak.
- Fixture hanya menyalin 108 struktur tabel dari schema `.env` lokal; tidak menyalin record.
  Runner memeriksa marker, identitas akun, hash password Admin, dan grant superadmin saat dipakai
  ulang. Manual test tidak dijalankan karena hasil Playwright tidak menyisakan pertanyaan.
- Reviewer Spec tidak menemukan mismatch fungsional. Reviewer Standards tidak menemukan blocker
  authorization; metadata route masih dioverlay pada matrix legacy sebagai transisi yang dimiliki
  tahap #29–#31.
- Setelah issue #28 ditutup, dependency berikutnya yang siap adalah #29: migrasi route koperasi
  dan publik dari katalog legacy ke registry `/router`.

## Progress tiket #29

- Status implementasi dan review: `DONE`; handoff bukti lengkap berada di
  `development/Rencana/ACCESS/HANDOFF-29-AUTH-3-ROUTE-KOPERASI-PUBLIK.md`.
- Route koperasi/publik kini memakai registry `/router`; katalog, permission, Role & Akses,
  dan navigasi membaca metadata registry. `Link.php` hanya menjadi jembatan handler sementara;
  route HRD masih menunggu #30.
- PHPUnit penuh: 468 tes, 15.271 assertion lulus, 24 skipped. Playwright fixture terisolasi:
  `browser:access-role` 9/9 dan `browser:access-security` 21/21 pada desktop/tablet/mobile.
- `git diff --check` dan PHP lint file registry/migration/test lulus. Migration belum diterapkan
  ke database aplikasi. Tidak ada UAT manual karena hasil Playwright tidak menyisakan pertanyaan.
- Dengan #29 ditutup, #30 menjadi actionable untuk migrasi route HRD.

## Progress tiket #30

- Status implementasi dan review: `DONE`; handoff bukti lengkap berada di
  `development/Rencana/ACCESS/HANDOFF-30-AUTH-4-MIGRASI-ROUTE-HRD.md`.
- Definisi route HRD kini berasal dari registry root `/router`; manifest modul hanya
  menyediakan metadata/navigasi dan tidak mendaftarkan route saat runtime. Adapter HRD tetap
  membentuk respons setelah middleware pusat mengizinkan dispatch.
- Login HRD sekarang mengirim token CSRF sesi pada permintaan masuk dan reset password. Ini
  menutup respons 419 yang ditemukan saat route diproses oleh middleware pusat. Error runtime
  middleware juga tidak lagi salah dilaporkan sebagai method 405.
- PHPUnit penuh: 470 tes, 19.039 assertion lulus, 24 skipped. Playwright fixture terisolasi:
  `browser:access-role` 9/9 dan `browser:access-security` 24/24 pada desktop/tablet/mobile.
  Pengguna HRD sintetis dengan hanya `hrd.workspace.access` dapat membuka workspace (200 HTML)
  dan ditolak dari route karyawan (403 HTML).
- Fixture menggunakan schema lokal disposable 108 tabel tanpa menyalin data sumber. Tidak ada
  migration pada database aplikasi, UAT manual, atau perubahan production yang dijalankan.
  Review Spec dan Standards tidak menemukan isu tersisa untuk cakupan #30.
- Dengan #30 selesai, #31 actionable untuk memusatkan dan menghapus pemeriksaan role/level
  hardcoded yang masih tersisa di jalur authorization.

## Progress tiket #31

- Status implementasi dan review: `DONE`; bukti dan klasifikasi audit lengkap ada di
  [HANDOFF-31](ACCESS/HANDOFF-31-AUTH-5-PUSATKAN-ROLE-PERMISSION.md).
- Seluruh keputusan permission route melewati middleware dan evaluator pusat `/router`.
  Pemeriksaan role workflow dan daftar role aktif actor juga memakai contract evaluator yang
  sama. Query role mengembalikan semua role aktif, termasuk untuk inbox approval multi-role.
- Superadmin whitelist dapat melewati permission, termasuk actor ID `0` setelah sesi terautentikasi.
  Status bisnis, method, CSRF, ownership, audit, dan konfirmasi tetap dipertahankan. Pengecualian
  bootstrap migrasi dan ESS self-service dicatat sebagai aturan sempit di evaluator pusat.
- Pengajuan workflow menerima requester ID `0` hanya bila evaluator pusat mengenalinya sebagai
  superadmin; ID `0` biasa dan ID negatif tetap ditolak sebelum query atau penulisan. Request dan
  audit mencatat actor `0` secara konsisten.
- Pemeriksaan `level` yang tersisa diklasifikasi sebagai filter data/cohort, jenjang kompensasi,
  kelayakan employee, atau tujuan workspace login; bukan sumber grant. `LegacyLevelAdapter` mati
  dihapus dan referensi rencana historisnya diperbarui.
- PHPUnit penuh: 514 tests, 19.368 assertions, 25 skipped, 1 deprecation. Runner fixture Playwright:
  setup sesi 1/1, `browser:access-role` 9/9, `browser:access-security` 24/24 di desktop/tablet/mobile.
  Fixture memakai schema lokal bertanda dan tidak menyalin record sumber. Tidak ada UAT manual.
- Tidak ada migration pada database aplikasi atau deployment. Diff worktree masih memuat #28-#31;
  tidak ada staging/commit.
- #31 ditutup setelah status tracker disinkronkan; #32 sekarang actionable untuk menghapus
  `Link.php` dan menuntaskan migrasi.

## Progress tiket #32

- Status implementasi: `DONE`; handoff dan bukti scoped dicatat di
  [HANDOFF-32](ACCESS/HANDOFF-32-AUTH-6-HAPUS-DISPATCHER-LEGACY.md).
- Dispatcher lama, adapter route sementara, katalog fallback, feature flag rollout, dan tes
  yang hanya memvalidasi jalur transisi dihapus. `index.php` tetap memakai registry root dan
  middleware authorization pusat. Navigasi koperasi sekarang membaca metadata registry yang
  sama dan memanggil gate permission pusat; route tak dikenal/blocked tidak mendapat fallback.
- Daftar route anggota ditambatkan pada fixture nama historis agar parity tetap bisa diuji setelah
  dispatcher lama dihapus. README upload menyatakan `/router` wajib di production; runtime tidak
  membaca `development/`.
- Migration contract + database disposable: 3 tes / 43 assertion lulus. PHPUnit penuh: 498 tes,
  13.640 assertion, 25 skipped, 1 deprecation. Playwright fixture terisolasi: setup 1/1,
  `browser:access-role` 9/9, `browser:access-security` 24/24 pada desktop/tablet/mobile.
- Tes manual tidak dijalankan. Tidak ada migration pada database aplikasi atau deployment.
- #32 selesai dan parent #26 tetap terbuka sebagai umbrella; tidak ada child issue tersisa dalam
  rangkaian 16H.
