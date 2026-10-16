# Handoff #29 — Migrasi Route Koperasi dan Publik

```text
task: #29 — Auth-3-Migrasi-Route-Koperasi-dan-Publik
status: DONE
scope: Registry root /router untuk route koperasi/publik, resolver dan katalog permission pusat; browser memakai schema lokal disposable issue #28.
files_changed:
  - Link.php
  - index.php
  - router/RouteRegistry.php
  - router/routes.php
  - router/cooperative-public-routes.php
  - app/Access/AccessConfig.php
  - app/Access/Kernel/AccessRouteCatalog.php
  - app/Access/PermissionCatalog.php
  - app/Access/route-permission-matrix.php
  - db/migrations/20261016010000_access_root_router_permissions.php
  - development/scripts/access/audit-route-catalog.php
  - development/tests/Access/CooperativePublicRouteRegistryTest.php
  - development/tests/Access/AccessRolloutConfigTest.php
  - development/tests/Access/AccessRouteGuardTest.php
  - development/tests/Access/AccessSecurityRegressionTest.php
  - development/tests/Router/RouteRegistryTest.php
  - development/tests/browser/access-security-regression.spec.js (berbagi scope #28)
  - development/Rencana/16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md
  - development/Rencana/ACCESS/HANDOFF-29-AUTH-3-ROUTE-KOPERASI-PUBLIK.md
diff_stat: lihat `git diff --stat`; worktree tetap berisi pekerjaan #28 dan perubahan lokal lain, tidak ada file yang di-stage atau di-commit.
tests:
  - PASS: `php vendor/bin/phpunit development/tests` — 468 tests, 15.271 assertions, 24 skipped.
  - PASS: `npm --prefix development run browser:access-role` — 9/9 pada desktop, tablet, dan mobile (run fixture #29 sebelumnya).
  - PASS: `npm --prefix development run browser:access-security:fixture` — setup session 1/1 dan browser security 21/21 pada desktop, tablet, dan mobile.
  - PASS: `php -l` pada 8 file PHP registry, katalog, migration, dan test; semuanya melaporkan `No syntax errors detected`.
  - PASS: `git diff --check` (exit 0; hanya peringatan normal Git tentang normalisasi LF/CRLF).
graphify: query awal `graphify query "issue 29 migrate cooperative and public routes into root router registry, central authorization middleware, permission catalog and dynamic role grants; preserve current HRD route compatibility" --budget 1800`; query fokus parity dan API juga dijalankan. Final `graphify update .` exit 0; graph memuat 10.939 nodes, 19.494 edges, dan 821 communities. Graphify memberi warning syntax pada file di luar scope `app/HRD/Modules/ESS/Services/EmployeeDocumentService.php:313` serta label community stale yang memerlukan `graphify label`; update source berhasil.
browser:
  - precondition: schema lokal `kjppt_auth_2_member_route_28_test_20261016`, 108 struktur tabel tanpa record sumber; Admin dan anggota sintetis. Session Admin dibuat oleh runner fixture.
  - interaction: GET Upload-data dan AgendaSuratKeluar; POST ke method yang tidak didukung; GET AgendaSuratKeluarApi/XLSX; POST Proses-Upload tanpa file dengan CSRF; GET Logout dari konteks guest.
  - response: Upload-data 200 HTML; POST Upload-data 405 HTML; API 200 JSON; XLSX 200 dengan MIME resmi, attachment disposition, dan signature ZIP `PK`; invalid upload dan logout mengembalikan HTML berisi instruksi redirect lama.
  - feedback: heading Upload Data, envelope API dengan `status`, `data.fields`, `data.data`, dan `data.request`, serta feedback validasi “File Excel belum dipilih atau gagal diunggah.”
  - state result: permintaan baca tidak mengubah data; suite #28 juga memverifikasi perubahan anggota sintetis.
  - persistence: update anggota sintetis bertahan setelah membuka ulang form dan refresh.
  - negative path: method GET-only ditolak untuk POST, upload tanpa file ditolak, dan suite memeriksa guest/CRUD/CSRF yang ditolak.
  - screenshot: tidak dijadikan bukti pass; seluruh bukti berasal dari assertion request, response, dan state. Tidak ada UAT manual.
risiko: migration belum dijalankan pada database aplikasi atau deployment. `Link.php` tetap jembatan handler sampai #32; HRD tetap pada transisi legacy sampai #30. Grant dinamis disimpan per kode permission; perilaku penggabungan role untuk permission yang sama sudah ada pada migrasi RBAC sebelumnya.
keputusan: definisi koperasi/publik berada di `/router`; `AccessRouteCatalog`, `PermissionCatalog`, navigation, dan Role & Akses mengambil metadata dari registry. Matrix lama tersisa khusus HRD. Route `blocked`, method, CSRF, autentikasi, dan superadmin permission bypass tetap diproses middleware pusat.
next: #30 — Auth-4-Migrasi-Route-HRD; blocker #29 ditutup sehingga #30 siap.
agy: not used — temporary direct-execution policy.
retro: lesson captured — Playwright cases should navigate to a known page before deriving request URLs and scope repeated form controls to the intended form. The two harness issues were fixed before the passing 21/21 run; no broader agent-rule change was made.
```
