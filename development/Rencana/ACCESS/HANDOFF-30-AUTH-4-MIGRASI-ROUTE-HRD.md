# Handoff #30 — Migrasi Route HRD

```text
task: #30 — Auth-4-Migrasi-Route-HRD
status: DONE
scope: Registrasi route HRD pada registry root /router dan verifikasi runtime; browser memakai schema lokal disposable issue #28.
files_changed:
  - app/HRD/Http/HrdRuntime.php
  - app/HRD/Kernel/HrdBootstrap.php (dihapus)
  - app/HRD/Kernel/ModuleRegistry.php
  - app/HRD/Kernel/RouteRegistry.php (dihapus)
  - app/HRD/Modules/*/module.php (metadata route runtime dihapus)
  - router/hrd-routes.php
  - router/permissions.php
  - router/routes.php
  - router/Authorization/AuthorizationMiddleware.php
  - views/Pages/Login.blade.php
  - development/tests/Access/HrdRouteRegistryTest.php
  - development/tests/Router/AuthorizationMiddlewareTest.php
  - development/tests/HRD/Kernel/KernelTest.php
  - development/tests/HRD/Runtime/HrdRuntimeTest.php
  - development/tests/browser/access-role.spec.js
  - development/tests/browser/access-security-regression.spec.js
  - development/tests/browser/helpers/session.js
  - development/tests/Access/fixtures/SeedHrdRoutePlaywrightFixture.php
  - development/scripts/uat/run-member-route-28-playwright.ps1 (fixture wiring shared with #28)
  - development/Rencana/16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md
  - development/Rencana/ACCESS/HANDOFF-30-AUTH-4-MIGRASI-ROUTE-HRD.md
diff_stat: worktree menggabungkan #28–#30 dan perubahan lokal lain; jangan atribusikan stat agregat ke #30. Tidak ada staging atau commit.
tests:
  - PASS: `php vendor/bin/phpunit development/tests` — 470 tests, 19.039 assertions, 24 skipped.
  - PASS: `npm.cmd run browser:access-role` — 9/9 pada desktop, tablet, dan mobile.
  - PASS: `npm.cmd run browser:access-security` — 24/24 pada desktop, tablet, dan mobile, dengan fixture #30.
  - PASS: test middleware terarah — 8 tests, 18 assertions; regression failure gate tetap 500, bukan 405.
  - PASS: `git diff --check`; PHP lint fixture/middleware terkait dan `node --check` helper/spec.
graphify: query `graphify query "issue 30 HRD route migration central authorization middleware least privilege Playwright fixture and role grants" --budget 1800` dan query penyelesaian dijalankan. `graphify update .` exit 0; graph diperbarui menjadi 10.933 nodes, 19.481 edges, 825 communities. Ada warning syntax yang sudah diketahui pada `app/HRD/Modules/ESS/Services/EmployeeDocumentService.php:313` (parsial diekstrak) dan label community perlu refresh; update berhasil.
browser:
  - precondition: schema lokal disposable `kjppt_auth_2_member_route_28_test_20261016`, 108 tabel struktur tanpa record sumber; fixture membuat pengguna HRD dan grant sintetis.
  - interaction: login dengan token CSRF sesi; buka workspace HRD, kemudian akses route karyawan.
  - response: workspace 200 HTML; route karyawan 403 HTML.
  - feedback: judul dashboard tampil untuk akses yang diizinkan; halaman penolakan tampil pada akses yang tidak memiliki grant.
  - state result: pengguna sintetis dengan hanya `hrd.workspace.access` tidak dapat mengakses fungsi HRD karyawan.
  - persistence: session fixture dipakai suite Playwright; tidak ada data aplikasi yang diubah.
  - negative path: permission HRD tidak diberikan menghasilkan 403. Suite penuh juga mencakup method, CSRF, guest, public, dan CRUD regresi.
  - screenshot: tidak digunakan sebagai bukti tunggal; assertion request, status, content type, DOM, dan state menjadi bukti. Tidak ada UAT manual.
risiko: migration tidak dijalankan pada database aplikasi dan tidak ada UAT/production. Diff berisi pekerjaan #28/#29 terdahulu; migration dan route koperasi/publik bukan bagian perubahan #30.
keputusan: semua route HRD diambil dari registry root. Manifest modul tidak lagi mendaftarkan route saat runtime. Pemeriksaan permission tetap pada middleware pusat; adapter HRD hanya menangani respons setelah gate.
next: #31 — Auth-5-Pusatkan-Pemeriksaan-Role-dan-Level; blocker #30 telah dipenuhi.
agy: not used — temporary direct-execution policy.
retro: login dan reset HRD perlu menyertakan CSRF token sesi saat semua request melewati middleware pusat; untuk denial 403 yang memang diharapkan, assertion console harus memeriksa error runtime setelah langkah itu, bukan menganggap response denial sebagai error browser tak terduga.
```
