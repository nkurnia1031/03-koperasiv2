task: GitHub #28 — Auth-2-Pisah-Registrasi-dan-CRUD-Anggota
status: DONE
scope: Pisahkan pendaftaran publik dari CRUD Admin; daftarkan route anggota pada /router dan lindungi sebelum dispatch; buktikan izin serta perubahan persisten dengan fixture sintetis.
files_changed:
  - README.md
  - index.php
  - router/RouteRegistry.php
  - router/member-routes.php
  - app/Anggota.php
  - app/Access/AccessConfig.php
  - app/Access/Kernel/AccessRouteCatalog.php
  - views/Pages/Anggota/Form.blade.php
  - views/Pages/Anggota/Form2.blade.php
  - views/Pages/Anggota/Index.blade.php
  - views/Pages/Anggota/Index2.blade.php
  - views/Pages/Daftar.blade.php
  - views/Pages/Dashboard/Form.blade.php
  - views/Pages/Pengaturan/Index.blade.php
  - views/Pages/Pengawas/Index.blade.php
  - views/Pages/Pengurus/Index.blade.php
  - development/package.json
  - development/playwright.config.js
  - development/tests/Access/AccessRolloutConfigTest.php
  - development/tests/Access/AccessRouteGuardTest.php
  - development/tests/Access/AccessSecurityRegressionTest.php
  - development/tests/Access/MemberRouteAuthorizationTest.php
  - development/tests/Router/RouteRegistryTest.php
  - development/tests/browser/README.md
  - development/tests/browser/access-security-regression.spec.js
  - development/tests/browser/helpers/page-health.js
  - development/tests/browser/helpers/session.js
  - development/scripts/uat/PrepareMemberRoute28PlaywrightFixture.php
  - development/scripts/uat/member-route-28-dev-server-router.php
  - development/scripts/uat/run-member-route-28-playwright.ps1
  - development/Rencana/16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md
  - development/Rencana/ACCESS/HANDOFF-28-AUTH-2-ANGGOTA.md
diff_stat: 28 tracked files changed (915 insertions, 127 deletions) plus 4 new task artifacts (handoff and 3 fixture helpers); Graphify generated outputs, the unrelated pre-existing deletion of development/scripts/uat/ManageSuratKuasaPlaywrightSchema.php, and the untracked local probe are excluded.
tests:
  - PHPUnit: `php vendor/bin/phpunit development/tests/Cooperative development/tests/Access development/tests/Router` — 111 tests, 3,577 assertions, 9 skipped, passed.
  - Playwright: `npm.cmd run browser:access-security:fixture` from development/ — synthetic login setup 1/1; access-security 15/15 passed across desktop, tablet, and mobile.
  - Playwright verified Admin HTML/list and JSON route, public registration route, guest denials, method and CSRF denials, Admin member update response (POST 200 HTML), and the updated member name after reopening the form and refreshing.
  - PHP lint passed for index.php, app/Anggota.php, router registry/routes, fixture helper, and local dev server router.
  - `git diff --check` passed; Git emitted only line-ending warnings.
graphify: query `issue 28 fixture rerun guard expected synthetic rows handoff Playwright evidence member route authorization` plus focused schema query; `graphify update .` passed after source changes. Existing parser warning remains at `app/HRD/Modules/ESS/Services/EmployeeDocumentService.php:313`.
browser:
  - precondition: dedicated local schema `kjppt_auth_2_member_route_28_test_20261016`; 108 table structures copied from local `.env` source, zero source rows copied; synthetic Admin and member credentials/session stored under ignored `.auth/`.
  - action: runner validated the existing marker and synthetic account identities; Playwright logged in as the synthetic Admin, ran the access/registration negative paths, updated the synthetic member's name, reopened the member form, and refreshed it.
  - response: Admin page/API retained HTML/JSON content types; guest CRUD/verifier returned 401; missing CSRF returned 419; GET mutation returned 405; Admin update returned POST 200 with HTML response.
  - feedback: expected pages/forms rendered without browser runtime errors; Playwright assertions passed.
  - state result: synthetic member name changed through the Admin form.
  - persistence: updated name remained after reopening the form and after refresh in all three viewports.
  - negative path: guest CRUD/verifier denial, missing CSRF, and wrong mutation method were asserted; member-role denial is covered by PHPUnit.
  - screenshot: none required; automated action, response, DOM state, and persistence were asserted directly.
  - manual: NOT_RUN; no unresolved Playwright question required a manual scenario or a separate manual issue.
risiko:
  - Transitional route metadata still overlays migrated `/router` entries on legacy permission metadata; the remaining single-source catalog migration belongs to #29–#31.
  - A previous exploratory POST `aksi=delete&key=1` ran under a browser context without an explicitly empty storage state. A later read-only check found member ID 1 still present and no matching recent audit, but no pre-action baseline was captured; outcome remains uncertain and is not claimed as verified.
  - During local fixture setup debugging, two failed login attempts for synthetic `UT28ADMIN001` produced two failed-auth audit rows in the locally configured `log` table. They were preserved; no real member credentials were used.
keputusan: Issue #28 acceptance criteria are met by the isolated fixture and passing PHPUnit/Playwright evidence. Preserve audit records; do not run manual tests without a separate issue and explicit permission.
next: Start dependency #29, “Auth-3-Migrasi-Route-Koperasi-dan-Publik”, after closing #28 and rechecking its owned paths.
agy: not used — temporary direct-execution policy.
local_notes:
  - `development/Rencana/temp/inspect_member_route_test_state.php` remains an untracked read-only probe from earlier work; its deletion was rejected twice by the local policy and it must not be staged.
  - `development/scripts/uat/ManageSuratKuasaPlaywrightSchema.php` was already deleted before this continuation and is outside #28; leave it untouched.
review:
  - Spec: no confirmed functional mismatch against #28 criteria; stale evidence was the required correction.
  - Standards: no remaining auth/method/CSRF blocker; fixture reruns now validate marker, account IDs/identities, Admin password hash, and synthetic superadmin grant without mutating existing rows.
