# Handoff 2026-10-16 — Authorization router #27

```text
task: issue #27 / 16H foundation
status: PARTIAL — implementation and PHPUnit complete; code review pending; GitHub issue #27 remains open
scope: root /router registry, authorization middleware, permission evaluator, superadmin resolver; local unit tests only, no shared database/browser
files_changed: composer.json; vendor/composer/autoload_psr4.php; vendor/composer/autoload_static.php; app/Access/AccessPermissionGate.php; app/Access/SuperAdminResolver.php; app/Access/Http/AccessRouteGuard.php; router/**; development/tests/Router/**; development/tests/Access/{AccessRouteGuardTest,AccessSecurityRegressionTest,SuperAdminBootstrapAccessTest}.php; development/Rencana/16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md; development/Rencana/16-README-ORKESTRASI-AKSES-DINAMIS.md; docs/adr/0003-central-authorization-router.md
diff_stat: router package added; old Access classes reduced to compatibility adapters; Composer autoload updated; middleware, registry, and superadmin/RBAC regression tests added
tests: PASS — vendor/bin/phpunit development/tests — 450 tests, 6827 assertions, 24 skipped; scoped Router/Access/HRD Kernel+Runtime — 69 tests, 3373 assertions, 1 skipped; git diff --check clean
graphify: task query `AccessRouteGuard PermissionGate SuperAdminResolver AccessRouteCatalog`; graphify update . exit 0. Existing parser warning: app/HRD/Modules/ESS/Services/EmployeeDocumentService.php line 313; community labels changed, no label refresh run.
browser: NOT_REQUIRED for #27; no Playwright or manual session run. Manual testing remains ticket-per-scenario plus explicit user permission.
risiko: Link.php and HRD manifests still supply route declarations during transition; legacy route checks and direct controller role/level checks remain until #29–#32. This ticket does not complete the full authorization migration.
keputusan: superadmin permission bypass is in router PermissionEvaluator; blocked routes, authentication, method, CSRF, and route metadata validation remain enforced; role grants still use existing RBAC tables.
next: complete code review, then close #27 if no blocking findings; start #28 for public registration vs member CRUD in a fresh implementation context. Child chain: #27 → #28 → #29 → #30 → #31 → #32; parent #26 remains open.
agy: not used — temporary direct-execution policy.
```
