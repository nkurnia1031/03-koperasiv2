# Handoff #37 — SQLite Playwright Harness

```text
task: #37 — SQLite Playwright Harness
status: DONE
scope: Run the real PHP entrypoint and Playwright against one synthetic, disposable SQLite database per run; add an isolated CI job and a safe focused-spec interface.
files_changed:
  - .github/workflows/quality.yml
  - app/DB.php
  - development/README.md
  - development/package.json
  - development/playwright.sqlite.config.js
  - development/scripts/e2e/provision-sqlite-run.php
  - development/scripts/e2e/run-sqlite-playwright.cjs
  - development/scripts/e2e/sqlite-run-context.cjs
  - development/scripts/e2e/sqlite-server-router.php
  - development/tests/e2e/helpers/synthetic-session.js
  - development/tests/e2e/sqlite-run-context.test.cjs
  - development/tests/e2e/sqlite-runtime.spec.js
  - env.php
  - index.php
diff_stat: 15 files, 1378 insertions(+), 5 deletions(-).
tests:
  - Node runner unit tests: 8 passed, including symlink-root and provisioner path-escape regressions.
  - Real-app SQLite Playwright: 2 passed, including the explicit smoke-spec filter path.
  - Full PHPUnit: 542 tests, 27037 assertions, 25 skipped, 1 deprecation; exit 0.
  - PHP and Node syntax checks passed; git diff --check passed.
  - Terminal Ctrl+C during a long-running synthetic Playwright spec exited through cleanup; no run-specific temp directory remained and the PHP server stopped.
  - actionlint is not installed locally; workflow YAML was reviewed manually.
graphify: query "SQLite isolated application Playwright runner schema fixture bootstrap CI"; `graphify update .` passed (11407 nodes, 20535 edges, 828 communities).
browser: isolated Chromium context, real index.php at loopback, fresh fixture and run id; GET /Login returned HTTP 200 HTML with SQLite/schema/run headers and persisted after reload. Test-only synthetic-session endpoint denied unsupported method (405), invalid run token (403), unauthenticated read (401), and missing role actor (404); a fixture cooperative-member session was created and read back with its PHP session cookie. No manual UAT was run.
risiko: production Phinx migrations remain MySQL-only and are not used. Test runtime skips .env only when APP_ENV=testing; normal runtime still loads it. The test-only session bootstrap exists only in the development PHP server router. Playwright diagnostics are retained/uploaded only after CI failure.
keputusan: use the versioned SQLite authorization fixture, no persistent Admin storage state or real credentials, unique database/session/cache/output paths per run, and only allow explicit spec filters under tests/uat/sqlite/ or the shared smoke spec. CI runs the route-role authorization matrix and real-app Playwright job.
next: issue #38 — member form journeys, using the shared SQLite runner and synthetic-session helper; #37 is its runner prerequisite.
agy: not used — temporary direct-execution policy.
review: issue #37 spec review and standards review against fixed point 1156080; no remaining findings.
```
