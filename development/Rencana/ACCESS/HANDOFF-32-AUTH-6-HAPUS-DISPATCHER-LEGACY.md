# Handoff #32 — Auth-6 Hapus Dispatcher Legacy

```text
task: GitHub #32 — Auth-6-Hapus-Link-php-dan-Tutup-Migrasi
status: DONE
scope: Hapus dispatcher Link.php dan jalur authorization transisi; satu registry dan gate /router. Verifikasi PHPUnit, migration disposable, dan Playwright fixture lokal.
files_changed: Link.php (deleted); README.md; app/Access/AccessConfig.php (deleted); app/Access/Http/AccessRouteGuard.php (deleted); app/Access/Kernel/AccessRouteCatalog.php (deleted); app/Access/Kernel/NavigationProvider.php; development/README.md; development/tests/Access/{AccessRolloutConfigTest.php,AccessRouteGuardTest.php,AccessSecurityRegressionTest.php} (deleted); development/tests/Access/{CooperativePublicRouteRegistryTest.php,MemberRouteAuthorizationTest.php,NavigationProviderTest.php,SuperAdminBootstrapAccessTest.php}; development/tests/Access/fixtures/legacy-member-route-names.json; development/tests/HRD/Overtime/OvertimeContractTest.php; development/tests/browser/fixtures/surat-kuasa-local-router.php; router/member-routes.php; development/Rencana/16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md; this handoff
diff_stat: commit 8a053d5 — 18 files changed, 192 insertions(+), 917 deletions(-); handoff and plan synchronization are documented separately.
tests: migration contract + disposable database 3 tests / 43 assertions passed; full PHPUnit 498 tests / 13,640 assertions passed, 25 skipped, 1 deprecation; Playwright fixture setup 1/1, access-role 9/9, access-security 24/24 passed; PHP lint and git diff --check passed.
graphify: task query and graphify update completed successfully; update rebuilt 11,005 nodes, 19,711 edges, 825 communities. Existing extraction warning: EmployeeDocumentService.php line 313 was partially extracted (22 symbols).
browser: precondition: marked synthetic fixture database `kjppt_auth_2_member_route_28_test_20261016`, 108 table structures, no copied source records; auth setup 1/1. Interaction: role grant/reload, representative cooperative/HRD/public routes, member CRUD, API/redirect/export behavior across desktop, tablet, mobile. Response: role and route assertions passed; restricted HRD route denied; API retained JSON envelope; browser suite confirmed HTML pages, redirects, and XLSX export. Feedback/state: UI and response assertions passed; synthetic member update persisted after refresh. Persistence: role grant and member state verified after reload. Negative path: restricted role, guest/member CRUD, wrong method, CSRF and route access denials covered by suite. Screenshot: not used as pass/fail evidence; assertions checked real browser actions and responses.
risiko: No migration was applied to the application database and no deployment was performed. Full PHPUnit reports 25 skips and one deprecation. A compiled Blade caller required `NavigationProvider::allowsCooperativeRoute`; it remains as a compatibility method but resolves only through the root registry and central permission gate, with no legacy fallback.
keputusan: Manual UAT NOT_NEEDED because Playwright left no scenario-specific question; no manual issue or approval was needed. Application database, production, and deployment were untouched. Parent issue #26 remains open as the umbrella.
next: #32 acceptance evidence is complete; synchronize and close child issue #32, keep #26 open, and retain this handoff as the evidence record.
agy: not used — temporary direct-execution policy.
```

## Implementasi

- `Link.php`, rollout flags/config, route guard, dan katalog transisi dihapus. Entry point tetap memakai root `/router` dan middleware authorization pusat.
- `NavigationProvider` memproyeksikan navigasi dari metadata registry. Pemanggil Blade lama memakai `allowsCooperativeRoute`, yang sekarang menolak route unknown/blocked dan mengevaluasi permission melalui gate yang sama.
- Test transisi yang hanya melindungi jalur lama dihapus; test registry, navigation gate, dan fixture nama route historis menjaga perilaku yang relevan setelah dispatcher dihapus.
- README produksi mencantumkan `/router` sebagai paket yang harus di-upload. Kode runtime tidak membaca `development/`.

## Verifikasi

- `php vendor/bin/phpunit development/tests/Migration/AccessCentralPermissionsMigrationContractTest.php development/tests/Migration/AccessCentralCooperativePermissionsMigrationDatabaseTest.php` — 3 tests, 43 assertions lulus pada schema disposable.
- `php vendor/bin/phpunit development/tests` — 498 tests, 13.640 assertions lulus; 25 skipped, 1 deprecation.
- `npm.cmd --prefix development run browser:access-security:fixture` — setup fixture/auth 1/1, `browser:access-role` 9/9, `browser:access-security` 24/24 lulus pada desktop/tablet/mobile.
- PHP lint untuk entry point, NavigationProvider, route definitions, dan test yang berubah lulus. `git diff --check` lulus.
- Browser fixture memakai schema lokal bertanda untuk tes, tanpa record dari schema aplikasi. Tidak ada migration pada database aplikasi.

## Review

- **Standards:** Tidak ditemukan pelanggaran standar yang terdokumentasi. Catatan rendah terkait assertion literal pada `index.php` ditindaklanjuti: assertion source tersebut dihapus dan test kini hanya memastikan file adapter legacy memang tidak ada.
- **Spec:** Tidak ditemukan mismatch perilaku. Review awal menandai handoff yang belum ada; dokumen ini melengkapi bukti dan batasan acceptance tersebut.

### Tindak lanjut temuan review

- `CooperativePublicRouteRegistryTest` tidak lagi membaca `index.php` atau mencocokkan nama kelas dari source. Test kontrak middleware tetap menguji keputusan route secara langsung, sedangkan Playwright `browser:access-security` memverifikasi jalur runtime aktual.
- `php vendor/bin/phpunit development/tests/Access/CooperativePublicRouteRegistryTest.php` — 8 tes / 6.416 assertion lulus. Tidak ada kode runtime yang berubah, jadi bukti Playwright dari run #32 tetap berlaku.

## Batas dan tindak lanjut

Graphify berhasil memperbarui graph. Peringatan parsial pada `EmployeeDocumentService.php:313` tidak terkait perubahan #32. Suite migration memakai database disposable; migration produksi belum diterapkan. Tidak ada deployment atau UAT manual. Setelah tracker disinkronkan, rangkaian child #27–#32 selesai; parent #26 tetap menjadi umbrella.
