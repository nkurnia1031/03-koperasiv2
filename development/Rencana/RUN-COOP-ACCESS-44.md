# Run Instructions — Issue #44

- **Ticket:** [#44 — Kelola role dan permission Koperasi dengan scope server](https://github.com/nkurnia1031/03-koperasiv2/issues/44)
- **Spec:** [`FEATURE-20261025-PENGELOLAAN-ROLE-KOPERASI.md`](FEATURE-20261025-PENGELOLAAN-ROLE-KOPERASI.md)
- **Goal:** Tambahkan akses manajemen role Koperasi di sidebar dengan scope server yang tidak dapat beralih ke HRIS atau role global.
- **Status issue:** `ready-for-agent`; tidak ada parent/dependency.
- **Status lokal:** implementasi, code review, unit test, dan E2E deterministic selesai; hasil E2E final lulus pada 2026-10-25.

## Owned paths

- `views/Layout/sidebar/Admin.blade.php`
- `views/Pages/Access/**` dan asset scoped `kjppt-access-*`
- `app/Access/**` dan `app/HRD/Modules/Access/**`
- `app/HRD/Http/HrdController.php` untuk mendukung shell Koperasi pada halaman Role & Akses
- `router/routes.php`, `router/cooperative-access-routes.php`, dan `router/permissions.php`
- `router/Authorization/PermissionEvaluator.php` untuk mengunci capability pengelola Koperasi
- Migration permission baru hanya bila capability Koperasi membutuhkannya
- `development/tests/Access/**`, test Router terkait, dan test UI scoped
- Handoff di `development/Rencana/`

## Forbidden paths and data

- Jangan mengubah atau menghapus perubahan worktree yang sudah ada di luar scope. Secara khusus
  `development/tests/Router/AuthorizationMiddlewareTest.php` sudah dirty; boleh dijalankan, tidak
  boleh diedit pada tiket ini.
- Jangan mengubah fitur Surat Kuasa, controller bisnis koperasi, alur permission HRIS, role system,
  policy record, `composer.*`, `vendor/`, `.env`, atau production configuration.
- Jangan menjalankan migration pada database bersama/server/production. Semua test DB memakai
  `development/tests/bootstrap.php` dan fixture SQLite sintetis.
- Jangan memakai `agent-browser` manual tanpa issue khusus dan izin eksplisit untuk issue tersebut.

## Acceptance criteria

Ikuti seluruh acceptance criteria di spec dan issue #44. Scope utama: route/API Koperasi dikunci
di server; request HRIS/global ditolak; admin yang ditunjuk Super Admin mengelola role custom,
assignment akun identitas bersama, permission route/aksi Koperasi, dan audit; self-escalation serta
delegasi hak admin ditolak; role system, assignment lama, dan policy akses record tetap utuh.

## TDD seams yang disetujui

1. Route/controller workspace scope: payload `workspace=hrd`, role global, atau actor tanpa grant
   gagal tertutup untuk baca dan mutasi.
2. Delegasi permission: hanya katalog Koperasi yang boleh didelegasikan; capability admin akses
   tidak dapat disisipkan.
3. Role/assignment/audit: role custom berjalan; role system dan role HRIS/global ditolak; semua
   akun identitas bersama dapat menerima role Koperasi; pengelola tidak dapat mengangkat hak admin;
   audit dan efek request berikutnya terverifikasi.
4. Navigasi/middleware: tautan sidebar sesuai grant dan route langsung tanpa izin tetap ditolak;
   policy record bisnis tidak berubah.
5. UI deterministic: kontrol HRIS tidak tampil pada konteks Koperasi; valid/denied, feedback,
   persistence, keyboard/focus, desktop/mobile.

## Verification commands

Saat implementasi red/green, mulai dari satu test baru per seam dan jalankan test terkait:

```powershell
php vendor/bin/phpunit --bootstrap development/tests/bootstrap.php development/tests/Access/CooperativeRoleManagementScopeTest.php
php vendor/bin/phpunit --bootstrap development/tests/bootstrap.php development/tests/Access/NavigationProviderTest.php development/tests/Access/RouteRoleAuthorizationMatrixTest.php development/tests/Access/VerifiedCooperativeMemberRoleAssignmentDatabaseTest.php
php vendor/bin/phpunit --bootstrap development/tests/bootstrap.php development/tests/Router/AuthorizationMiddlewareTest.php
```

Setelah user-feedback gate dan code review, jalankan suite UI deterministic yang ditetapkan ticket:

```powershell
npm --prefix development run browser:access-security:fixture
```

Gunakan runner fixture agar interaksi role E2E berjalan pada schema sintetis terisolasi, bukan
database development aktif. Runner ini menyiapkan sesi Admin sintetis dan menjalankan suite
`browser:access-role` serta `browser:access-security` pada desktop, tablet, dan mobile.

Jika file JavaScript berubah, jalankan `node --check` pada file yang disentuh. Sebelum handoff,
jalankan `git diff --check` dan `graphify update .` karena source akan berubah. Catat setiap suite
yang tidak dijalankan dan alasannya.

## Database/browser scope

- **Database:** test-only SQLite in-memory dari `development/tests/bootstrap.php`; tidak ada
  migration pada database lokal bersama atau server.
- **Browser:** scope bernama `COOP-ACCESS-44`. Playwright suite berjalan setelah review. Manual
  visual/action dengan `agent-browser` tetap `NOT_RUN` sampai ada issue manual khusus dan izin
  eksplisit; jangan bootstrap/login ulang tanpa memeriksa session sesuai policy.

## Implementasi dan verifikasi sebelum feedback gate

- Source menambah capability `coop.access.manage`, role sistem appointment-only, route/API Koperasi
  khusus, scope repository/service, audit, dan link sidebar. HRIS tetap memakai route dan context
  Role & Akses yang lama.
- Feedback adjustment: `AccessController::RoleCrud` converts conflict and validation exceptions
  to the `JsonResponder` failure envelope so the access page can show the message as a
  notification. Authorization exceptions for tampered workspace requests still propagate and
  fail closed.
- Regression `testCooperativeRoleCrudReturnsConflictEnvelopeForDuplicateCode` reproduced the
  uncaught `HrConflictException` before the fix and passed after it.
- Scoped PHPUnit: `38 tests, 16969 assertions, 0 failures`.
- PHP lint untuk file PHP yang disentuh dan `node --check assets/mine/kjppt-access.js` lulus.
- `git diff --check` lulus; hanya ada peringatan normal konversi LF/CRLF pada worktree Windows.
- `graphify update .` berhasil, graph baru berisi `11718 nodes, 21139 edges, 880 communities`.
- Belum menjalankan code review atau Playwright; keduanya menunggu user feedback gate.

## Stage gate

Implementasi dan unit tests berhenti pada user-feedback gate. Tunggu tanggapan pengguna sebelum
code review. E2E Playwright dilakukan setelah review karena issue #44 memintanya. Manual browser
tetap gate terpisah.

## Feedback adjustment — 2026-10-25

- Revoke assignment Koperasi sekarang menutup akses langsung: assignment aktif berakhir kemarin
  karena `effective_until` inklusif; assignment terjadwal dibatalkan sehari sebelum mulai.
- Evaluator izin dan katalog assignment membaca audit `assignment.revoked`, sehingga revoke lama
  yang tersimpan dengan tanggal akhir hari ini juga langsung tidak memberi izin dan tampil sebagai
  riwayat berakhir. Assignment berakhir tetap disimpan untuk audit; tombol Cabut hanya tersedia
  untuk assignment aktif dan Batalkan hanya untuk yang terjadwal.
- Aksi Data Anggota kini mengikuti izin efektif: kelola untuk tambah/status/hapus, gabungan izin
  kelola-profil/lihat-semua untuk Edit, persetujuan untuk Verifikasi, dan ekspor untuk cetak/ekspor.
  Otorisasi server tetap menjadi batas akhir.
- Verifikasi tambahan: `CooperativeRoleManagementScopeTest` (10 tests, 364 assertions),
  `MemberRouteAuthorizationTest` (14 tests, 132 assertions),
  `RouteRoleAuthorizationMatrixTest` (8 tests, 14,420 assertions),
  `AuthorizationMiddlewareTest` (10 tests, 28 assertions), PHP lint, `node --check`, dan
  `git diff --check` lulus.
- Percobaan seluruh direktori Access menemukan mismatch pada
  `CooperativePublicRouteRegistryTest`: snapshot rute lama belum mencakup rute Koperasi Access dan
  Surat Kuasa yang sudah ada pada worktree. Test snapshot tersebut tidak diubah dalam adjustment ini.
- `graphify update .` lulus setelah perubahan source (11,728 nodes, 21,167 edges, 863 communities).
- Tidak ada perubahan password atau assignment pada database. Saat handoff awal ditulis, code
  review dan Playwright masih menunggu feedback gate; status akhir setelah user meminta E2E dicatat
  pada bagian di bawah.

## Code review correction — 2026-10-25

- Review menemukan assignment Admin Pengelola Akses Koperasi lama yang memiliki audit
  `assignment.revoked` masih dapat lolos pemeriksaan khusus `coop.access.manage` jika tanggal
  akhirnya hari ini. `PermissionEvaluator`, hitungan admin aktif pada `AccessPolicy`, dan katalog
  izin delegasi pada `AccessRepository` kini mengecualikan assignment dengan audit revoke.
- Regresi SQLite sintetis memeriksa pencabutan manager lama, batas admin terakhir, jumlah akun
  aktif role, dan katalog izin setelah revoke.
- Suite browser kini menguji route Koperasi terkunci, label dan tooltip izin anggota, GET/POST
  tampering `workspace=hrd`, penolakan assignment role global, serta penyimpanan dan persistence
  grant setelah muat ulang. Role bertanda E2E diarsipkan pada jalur normal maupun cleanup `finally`.
- Run instructions memakai `browser:access-security:fixture` agar suite berjalan pada schema
  sintetis terisolasi, bukan database development aktif.
- Review standar tidak menemukan pelanggaran keras. Kemungkinan smell yang dicatat reviewer
  hanya pertimbangan non-blocking: parameter scope primitif dan query audit revoke yang berulang.
- Verifikasi koreksi backend: `CooperativeRoleManagementScopeTest` (10 tests, 368 assertions),
  `MemberRouteAuthorizationTest`, `RouteRoleAuthorizationMatrixTest`,
  `VerifiedCooperativeMemberRoleAssignmentDatabaseTest` (24 tests, 14,565 assertions), dan
  `AuthorizationMiddlewareTest` (10 tests, 28 assertions); seluruhnya lulus.
- `node --check development/tests/browser/access-role.spec.js` dan `git diff --check` lulus.
  `graphify update .` berhasil (11,729 nodes, 21,169 edges, 850 communities).
- Pada handoff sebelum feedback pengguna, Playwright belum dijalankan; hasil setelah feedback dan
  persetujuan E2E dicatat pada bagian berikut.

## E2E final verification — 2026-10-25

- User memberi instruksi eksplisit `jalankan e2e`; dijalankan dengan perintah resmi:
  `npm --prefix development run browser:access-security:fixture`.
- Fixture: schema sintetis `kjppt_auth_2_member_route_28_test_20261016`, 109 tabel,
  `source_rows_copied=no`. Server lokal dihentikan oleh runner setelah suite selesai.
- Setup auth: 1 test lulus.
- `browser:access-role`: 12/12 lulus pada desktop, tablet, dan mobile. Termasuk scope Koperasi,
  label dan tooltip izin, penolakan tampering GET/POST, penolakan role global, penyimpanan,
  persistence setelah reload, serta cleanup role E2E.
- `browser:access-security`: 24/24 lulus pada desktop, tablet, dan mobile; termasuk respons route,
  penolakan route HRIS terbatas, dan perubahan anggota sintetis yang bertahan setelah refresh.
- Run awal menemukan temuan yang diperbaiki sebelum run final: validasi `workspace=hrd` pada query
  GET, `TypeError` pada scope nullable service Role, response JSON/status untuk exception endpoint
  Koperasi, suffix/cleanup role test, dan sintaks `pattern` Chrome terbaru.
- PHPUnit `CooperativeRoleManagementScopeTest`: 12 tests, 385 assertions, lulus. PHP lint,
  `node --check development/tests/browser/access-role.spec.js`, dan `git diff --check` lulus.
- Suite PHP terkait yang diulang: Access 12/385, revocation 5/63, PDF 13/52, middleware
  10/28, dan member route authorization 14/132; semuanya lulus.
- Tes konflik kode role memakai `RoleService` yang disuntik dari fixture SQLite `:memory:`;
  tes tidak memakai koneksi aplikasi.
- E2E final #43 `npm --prefix development run e2e:sqlite -- tests/uat/sqlite/surat-kuasa` lulus
  1/1 pada runtime SQLite sementara dengan 19 akun sintetis. Run memverifikasi download PDF,
  header/bytes/A4, snapshot tersimpan, preview/modal, cetak, tampilan mobile, dan penolakan akses.
  Snapshot tidak lengkap menghasilkan PDF parsial dengan field hilang tetap kosong serta tanpa
  fallback data profil/campaign terkini; approval yang tidak ditemukan mengembalikan HTTP 404
  tanpa PDF.
- Pada 2026-10-25 user mengonfirmasi snapshot tersimpan yang tidak lengkap tetap boleh menghasilkan
  preview/PDF parsial. AC #4, spec, validator, dan tes sudah diselaraskan. Review standar/spec
  final tidak menemukan gap atau temuan standar.
- `SuratKuasaFoundationDatabaseTest` tidak dijalankan karena memerlukan schema MySQL disposable
  berprefix khusus; tidak ada migration atau deployment yang dijalankan.
- `graphify update .` lulus setelah perubahan source; graph terakhir memuat 11,748 nodes,
  21,211 edges, dan 859 communities.
- Satu pengulangan tes konflik sebelum seam diperbaiki menjalankan `SELECT` read-only melalui
  `DB::con()` dan tidak menemukan akun manager; tes berhenti sebelum mutasi. Tidak ada SQL write.
  Semua pemeriksaan berikutnya memakai fixture sintetis.
- Tidak menjalankan browser manual `agent-browser`; seluruh bukti UI di atas berasal dari Playwright
  otomatis pada fixture sintetis.
- Risiko: tidak ada penulisan database production atau deployment; UAT production tetap keputusan
  terpisah.
- Next: commit/push dan tutup #43/#44. Parent #19 tetap terbuka; OTP/reset route masih menunggu
  verifikasi deployment terpisah dan tidak termasuk penerimaan kedua tiket ini.

### Handoff

```text
task: Issue #44
status: DONE
scope: role dan permission Koperasi, API server scope, kompatibilitas HRIS, dan UI responsif
files_changed: [app/HRD/Modules/Access/Controllers/AccessController.php, app/Access/RoleService.php, app/HRD/Modules/Access/Controllers/CooperativeAccessController.php, views/Pages/Access/Index.blade.php, development/tests/Access/CooperativeRoleManagementScopeTest.php, development/tests/browser/access-role.spec.js, development/Rencana/RUN-COOP-ACCESS-44.md, development/Rencana/FEATURE-20261025-PENGELOLAAN-ROLE-KOPERASI.md]
diff_stat: empat file tracked yang dihitung Git pada scope ini menunjukkan 543 insertions / 109 deletions; file baru yang masih untracked tidak termasuk hitungan. File juga memiliki perubahan implementasi Issue #44 yang sudah ada sebelumnya.
tests: PHPUnit selected suites 54 tests / 660 assertions PASS before the revised partial-snapshot decision; latest PDF suite 13 tests / 72 assertions PASS; Playwright auth 1, access-role 12, access-security 24 PASS; final Surat Kuasa E2E 1/1 PASS with partial PDF/no live-data fallback and missing approval 404; PHP lint, node --check, git diff --check PASS.
graphify: `graphify update .` exit 0; 11,748 nodes, 21,211 edges, 859 communities.
browser: access fixture sintetis 109 tabel, source_rows_copied=no, auth 1/1; access interaction=navigasi, tooltip, simpan role/grant, reload, arsip, tampering GET/POST, assignment role global; access response=CRUD 200 JSON dan jalur denied 403 JSON sesuai assertion; access persistence=grant tetap setelah reload; access negative=workspace=hrd dan role global ditolak. Surat Kuasa fixture SQLite sementara 19 aktor sintetis; interaction=download PDF, buka/tutup modal, cetak, viewport mobile, snapshot parsial, ID approval hilang, role denied; response=PDF 200 application/pdf, partial PDF 200, missing approval 404, denied 403; screenshot=tidak dibuat karena suite lulus dan screenshot hanya-on-failure.
risiko: no production writes or deployment; one earlier failing test issued a read-only `DB::con()` SELECT and returned no manager row; later checks use synthetic fixtures; UAT production terpisah.
keputusan: izin role Koperasi tetap menu/aksi; kebijakan record/data yang ada tidak berubah.
next: commit/push kandidat rilis lalu tutup #43 dan #44; parent #19 tetap terbuka. Deployment OTP/reset terpisah belum diverifikasi.
agy: not used — temporary direct-execution policy.
```
