# Pengelolaan Role dan Permission Koperasi

- **ID:** COOP-ACCESS-20261025
- **Status:** Implementasi, code review, unit test, E2E UI deterministic, dan penerimaan user selesai; issue #44 siap ditutup setelah push
- **Issue:** [#44 — Kelola role dan permission Koperasi dengan scope server](https://github.com/nkurnia1031/03-koperasiv2/issues/44)
- **Tanggal:** 2026-10-25

## Masalah

Admin Koperasi belum memiliki tautan di sidebar Koperasi untuk mengelola role dan batas
permission. Halaman `Role & Akses` sudah tersedia dan mendukung Koperasi serta HRIS, tetapi
UI-nya menampilkan tab kedua workspace dan controller menerima pilihan workspace dari request.
Membuka halaman bersama dari sidebar Koperasi tanpa mengunci scope server masih memungkinkan
akses HRIS dari alur tersebut.

## Design read

Pengguna utamanya adalah beberapa admin akses Koperasi yang ditunjuk Super Admin. Mereka jarang
mengubah konfigurasi, tetapi perubahan dapat membuka data atau tindakan sensitif. Mereka perlu
membandingkan role dengan menu dan aksi yang diperbolehkan. Pertahankan shell dan komponen panel
yang ada; gunakan alur yang tetap dapat dipakai dengan keyboard dan layar kecil. Jangan tampilkan
data atau katalog HRIS dalam konteks Koperasi.

## Keadaan sekarang

- `RoleService` mendukung role custom di workspace Koperasi/HRIS, penggantian permission, arsip,
  pemulihan, audit, dan pemeriksaan stale update. Role sistem tidak dapat diubah atau diarsipkan.
- `PermissionCatalog` mengambil permission route dari registry runtime dan permission tambahan
  dari `router/permissions.php`; UI tidak mengubah katalog kode permission.
- `views/Pages/Access/Index.blade.php` menyediakan tab Koperasi/HRIS dan kolom workspace.
- `AccessController` menerima `workspace=cooperative|hrd` pada endpoint. Karena itu, menyembunyikan
  tab HRIS di browser saja tidak memenuhi isolasi yang diminta.
- `views/Layout/sidebar/Admin.blade.php` belum memiliki tautan `Access-Role` pada navigasi
  Koperasi. Registry authorization pusat dan middleware tetap menjadi penjaga route server.
- Rencana 16D sudah selesai dan menjadi implementasi dasar Role & Akses lintas workspace.
  Permintaan ini menambahkan alur Koperasi-only; tidak membuka kembali desain ulang Role & Akses
  untuk HRIS.

## Keputusan produk yang disepakati

1. Tautan baru berada pada sidebar Koperasi. Tautan membuka layar Role & Akses yang sudah ada
   dalam konteks `cooperative` yang dikunci server. Tab, katalog, role, dan API HRIS tidak tersedia
   dari konteks tersebut; parameter request yang meminta HRIS atau role global berhak tinggi
   ditolak.
2. Admin Koperasi yang ditunjuk dapat mengelola role custom Koperasi, assignment, permission menu
   dan aksi, serta audit. Kode permission tetap berasal dari registry route dan katalog aplikasi.
3. Super Admin menunjuk dan mencabut beberapa admin pengelola Koperasi. Admin yang ditunjuk tidak
   dapat menunjuk admin akses lain, memberikan hak pengelolaan kepada dirinya sendiri/orang lain,
   atau mengelola HRIS dari konteks ini.
4. Assignment Koperasi dapat diberikan kepada akun mana pun dalam identitas bersama. Hanya role
   dengan workspace Koperasi yang dapat dipilih dari alur ini; keanggotaan HRIS akun target tidak
   memperluas permission yang dapat diberikan.
5. Role sistem, grant dan assignment yang sudah ada, serta aturan akses data per record tetap
   dipertahankan. Role sistem tetap terlindungi; role baru atau penyesuaian operasional memakai
   role custom.
6. Perubahan berlaku setelah konfirmasi simpan dan menghasilkan audit yang menunjukkan actor,
   perubahan, target, workspace Koperasi, dan waktu.

## Solusi yang diusulkan

Tambahkan navigasi yang hanya ditampilkan bagi aktor dengan permission pengelolaan akses
Koperasi. Gunakan layar dan perilaku Role & Akses yang sudah ada, tetapi berikan konteks
Koperasi-only dari route terdaftar. Server menentukan workspace dari konteks route, bukan dari
field atau query string yang dapat dimanipulasi. Semua handler baca dan mutasi pada alur ini
membatasi hasil dan target ke permission/role workspace Koperasi.

Permission untuk mengelola admin akses Koperasi harus terpisah dari hak HRIS dan tidak boleh
didelegasikan lewat editor permission role Koperasi. Super Admin menjadi satu-satunya pihak yang
dapat menunjuk atau mencabut admin akses. Perubahan assignment role bisnis tetap melewati
`AccountRoleService`; pemeriksaan workspace dan authorization tetap ditegakkan di server.

Tidak ada perubahan pada aturan kepemilikan atau penyaringan record dalam modul bisnis. Menu yang
tersembunyi hanya membantu navigasi; middleware dan service tetap menolak request yang tidak
berhak.

## Cerita pengguna

- Sebagai admin akses Koperasi yang ditunjuk, saya dapat membuat role custom Koperasi dan memilih
  permission menu/aksi yang boleh dijalankannya.
- Sebagai admin akses Koperasi yang ditunjuk, saya dapat memberikan atau mencabut role Koperasi
  pada akun identitas bersama dan melihat audit perubahan.
- Sebagai Super Admin, saya dapat menunjuk atau mencabut beberapa admin akses Koperasi tanpa
  mengubah hak HRIS mereka.
- Sebagai pengguna tanpa hak pengelolaan akses Koperasi, saya tidak melihat tautan dan tidak dapat
  membuka route atau API pengelolaan secara langsung.

## Acceptance criteria

1. Sidebar Koperasi menampilkan tautan pengelolaan akses hanya kepada aktor yang diizinkan.
2. Halaman dan API dari tautan tersebut selalu menggunakan workspace `cooperative`; permintaan
   dengan workspace `hrd`, role HRIS, atau role global berhak tinggi tidak mengembalikan data dan
   tidak dapat mengubahnya.
3. Daftar permission hanya berisi permission aktif Koperasi yang dapat didelegasikan oleh actor.
   Permission pengelolaan akses Koperasi sendiri tidak dapat diberikan lewat editor role.
4. Admin yang ditunjuk dapat membuat, mengubah, mengarsipkan, memulihkan role custom Koperasi,
   mengganti grant permission, dan mengelola assignment akun. Role sistem tidak dapat diubah.
5. Super Admin dapat menunjuk/mencabut beberapa admin akses Koperasi. Admin yang ditunjuk tidak
   dapat menunjuk admin lain, menaikkan hak sendiri, atau memberi hak admin akses kepada akun lain.
6. Assignment role Koperasi hanya menerima role workspace Koperasi. Role HRIS/global dan akses
   HRIS tidak dapat diberikan dari alur ini, termasuk melalui request yang dimanipulasi.
7. Perubahan tersimpan langsung, bertahan pada request berikutnya, dan memiliki audit workspace
   Koperasi. Stale update dan kegagalan authorization ditolak dengan feedback yang sesuai.
8. Aturan akses record yang ada tetap berjalan tanpa perubahan.
9. UI mempertahankan loading, empty, error, denied, success, stale/conflict, keyboard/focus, dan
   layout desktop/mobile yang relevan dengan layar operasional.

## Test seams yang disetujui — 2026-10-25

1. **Route dan konteks workspace:** uji route Koperasi terdaftar dengan permission khusus, serta
   uji bahwa `workspace=hrd`, route HRIS, role global, dan permintaan tanpa grant gagal tertutup
   pada HTML dan API, termasuk request mutasi.
2. **Permission yang dapat didelegasikan:** uji katalog hanya mengembalikan permission Koperasi
   yang boleh didelegasikan; hak untuk mengelola admin akses Koperasi tidak tampil dan tidak dapat
   disisipkan lewat payload.
3. **Role dan assignment:** uji role custom Koperasi dapat dikelola; role sistem tetap tidak dapat
   diedit/diarsipkan; role HRIS/global ditolak; akun identitas bersama dapat menerima role
   Koperasi; self-escalation dan grant admin akses oleh admin terpilih ditolak.
4. **Audit dan persistence:** uji simpan, assignment/revoke, efek pada request berikutnya, audit
   actor/target/workspace, serta penolakan stale update.
5. **Navigasi dan policy data:** uji sidebar hanya menampilkan tautan untuk role yang berhak,
   request langsung tanpa izin ditolak middleware, dan policy akses data yang sudah ada tidak
   berubah.
6. **UI deterministik:** uji konteks Koperasi tidak menampilkan kontrol HRIS, perubahan valid,
   validasi/denied, feedback, refresh persistence, fokus keyboard, dan viewport desktop/mobile.
   Manual browser fallback tetap memerlukan issue khusus dan izin eksplisit sesuai kebijakan repo.

### Batas test seams

- Test memakai fixture database lokal/sintetis; tidak membaca atau memodifikasi database server.
- Tidak menguji ulang seluruh flow HRIS; cukup regresi bahwa alur Role & Akses HRIS yang ada tetap
  memakai konteksnya sendiri.
- E2E/manual visual tidak menjadi default sebelum tiket yang menyebut scope dan izin manual
  tersedia.

## Di luar cakupan

- Mengubah permission, role, assignment, atau navigasi HRIS.
- Mengubah kode permission route dari UI, menambah hak massal, atau mengatur semua role sistem.
- Mengubah aturan bisnis, akses per record, ownership, atau hak data suatu modul Koperasi.
- Mengubah identitas bersama atau menghapus data role/grant/assignment yang sudah tersimpan.
- Menjalankan migration/deployment atau UAT production.

## Kandidat owned paths untuk tiket implementasi

- `views/Layout/sidebar/Admin.blade.php`
- `views/Pages/Access/**` dan asset scoped `kjppt-access-*`
- `app/Access/**` dan `app/HRD/Modules/Access/**`
- `app/HRD/Http/HrdController.php` untuk render shell Koperasi pada halaman bersama
- `router/routes.php`, `router/cooperative-access-routes.php`, dan `router/permissions.php`
- `router/Authorization/PermissionEvaluator.php` untuk capability admin Koperasi yang khusus
- Migration permission Koperasi bila benar-benar diperlukan
- `development/tests/Access/**`, test Router yang terkait, serta test UI scoped
- Handoff pada `development/Rencana/`

Path permission dan migration akan dikunci lagi pada instruksi implementasi setelah spec dan
ticket disetujui. Jangan menyentuh file dirty di luar scope.

## Tiket implementasi #44

**Judul:** `[Koperasi Access] Kelola role dan permission Koperasi dengan scope server`

**Granularitas:** Satu tiket implementasi untuk satu alur Koperasi-only; tidak ada child ticket
atau dependency edge. Dasar perilaku dan test seams ada di spesifikasi ini.

**Body yang diusulkan:**

> Tambahkan tautan pengelolaan role pada sidebar Admin Koperasi. Tautan membuka layar Role &
> Akses yang sudah ada dalam konteks `cooperative` yang dikunci oleh route/server. Konteks ini
> tidak boleh membaca atau mengubah permission, role HRIS, role global berhak tinggi, atau data
> HRIS; nilai `workspace` dari request tidak boleh memperluas scope.
>
> Super Admin dapat menunjuk/mencabut beberapa admin akses Koperasi. Admin terpilih dapat
> mengelola role custom Koperasi, permission menu/aksi yang terdaftar dan boleh didelegasikan,
> assignment role Koperasi ke akun identitas bersama, serta audit. Mereka tidak dapat mengubah
> role sistem, menunjuk admin akses lain, atau menaikkan hak pengelolaan untuk diri sendiri/orang
> lain. Perubahan langsung berlaku setelah simpan dan diaudit. Assignment dan grant lama serta
> policy akses data per record tetap dipertahankan.
>
> **Acceptance:** sidebar dan route ditolak bagi actor tanpa hak; endpoint menolak tampering
> `workspace=hrd`/role global; katalog hanya memuat permission Koperasi yang dapat didelegasikan;
> role custom/assignment dapat dikelola dan bertahan pada request berikutnya; system/admin
> escalation ditolak; audit mencatat actor, target, perubahan, workspace, waktu; regression
> memastikan HRIS dan policy data lama tetap utuh; UI mendukung denied/error/success/stale,
> keyboard/focus, desktop dan mobile.
>
> **Verification:** PHPUnit route/middleware, repository/service, dan database integration pada
> fixture sintetis; suite UI deterministik sesuai scope; `git diff --check` dan `graphify update .`
> setelah source berubah. Manual browser hanya jika ada issue khusus dan izin user eksplisit.
>
> **Owned paths:** sidebar Admin Koperasi; Access view/controller/service/repository; registry
> route/permission; migration hanya bila capability Koperasi memerlukannya; test Access/Router/UI
> yang terkait; handoff. Pertahankan HRIS behavior, role/grant existing, aturan bisnis dan
> record-level policy.

**Label:** `enhancement`, `ready-for-agent`.

**Parent/dependency:** tidak ada; scope dapat diselesaikan sebagai satu tiket.

## Risiko utama

- Halaman dan service lama bersifat lintas workspace; membatasi menu tanpa membatasi server tidak
  cukup.
- Permission admin akses saat ini memiliki jalur global. Perlu capability Koperasi yang terpisah
  agar admin terpilih tidak dapat mengelola HRIS atau mendelegasikan hak admin.
- Role global/superadmin tidak boleh masuk katalog assignment Koperasi.
- Hak menu/aksi tidak menggantikan policy kepemilikan record.

## Tahap berikutnya

Test seams dan granularitas tiket disetujui pengguna pada 2026-10-25. Pencarian issue tidak
menemukan duplikat; issue #26 adalah parent sentralisasi authorization, bukan tiket fitur ini.
Issue #44 sudah diterbitkan tanpa parent/dependency dan berlabel `ready-for-agent`. Run instructions
terikat pada issue sudah dibuat. Implementasi, suite unit, review final standar/spec, Playwright
deterministik, dan penerimaan user sudah selesai. Setelah push, tutup #44. Jangan tutup parent #19.
