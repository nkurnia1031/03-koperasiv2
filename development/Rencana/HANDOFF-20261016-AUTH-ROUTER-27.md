# Handoff 2026-10-16 — Authorization router #27

```text
task: issue #27 / 16H foundation
status: DONE — implementation, independent review, and PHPUnit complete; GitHub issue #27 closed
scope: root /router registry, authorization middleware, permission evaluator, superadmin resolver; local unit tests only, no shared database/browser
files_changed: composer.json; vendor/composer/autoload_psr4.php; vendor/composer/autoload_static.php; app/Access/AccessPermissionGate.php; app/Access/SuperAdminResolver.php; app/Access/Http/AccessRouteGuard.php; router/**; development/tests/Router/**; development/tests/Access/{AccessRouteGuardTest,AccessSecurityRegressionTest,SuperAdminBootstrapAccessTest}.php; development/Rencana/16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md; development/Rencana/16-README-ORKESTRASI-AKSES-DINAMIS.md; docs/adr/0003-central-authorization-router.md
diff_stat: foundation commit `96a20f9` — 20 files, +1,351/-450; review correction `262d163` — 6 files, +75/-30; Graphify output intentionally remains uncommitted
tests: PASS — `vendor/bin/phpunit development/tests` — 453 tests, 6833 assertions, 24 skipped; scoped Router/Access — 50 tests, 3304 assertions, 1 skipped; `git diff --check` clean (only LF/CRLF notices)
graphify: query `central authorization router ticket 27 review registry middleware permission evaluator`; `graphify update .` exit 0. Existing parser warning: app/HRD/Modules/ESS/Services/EmployeeDocumentService.php line 313; community labels changed, no label refresh run.
browser: NOT_REQUIRED for #27; no Playwright or manual session run. Manual testing remains ticket-per-scenario plus explicit user permission.
risiko: `Link.php`, HRD manifests, and `AccessRouteCatalog` still supply transitional route declarations; the live `/router` registry rollout remains in #29–#30. Legacy level-derived grants and the narrowly scoped bootstrap migration exception remain for baseline compatibility and require audit/removal or explicit disposition in #31. This ticket does not complete the full authorization migration.
keputusan: Middleware now requires a `RouteRegistry` lookup and rejects missing routes before permission evaluation. Account-level Admin and ID 0 no longer bypass arbitrary permissions; superadmin remains the only general permission bypass. Authentication, blocked status, method, CSRF, and response format on JSON denials remain enforced. Legacy role mappings and bootstrap migration access are transitional, not permission bypasses for unknown codes.
review: PASS with staged-scope notes — Standards and Spec reviewers confirmed the direct admin/ID-0 bypass and middleware registry gap are closed. Remaining transitional catalog integration belongs to #29–#30; level-derived grants and bootstrap exception belong to #31 audit.
commit: foundation `96a20f9`; review corrections `262d163`.
next: start #28 for public registration vs member CRUD only in a fresh implementation context. GitHub shows #28 OPEN after blocker #27 closed. Child chain: #27 → #28 → #29 → #30 → #31 → #32; parent #26 remains open.
agy: not used — temporary direct-execution policy.
```
