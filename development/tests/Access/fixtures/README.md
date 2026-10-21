# SQLite authorization fixture

`sqlite-authorization-schema-v1.sql` is a test-only schema for synthetic
authorization, account, and session data. Its `PRAGMA user_version` and
`fixture_schema_version` table both identify version 1. It does not execute or
translate the production Phinx migration history.

`SqliteAuthorizationFixture::install(PDO $pdo)` accepts only a new SQLite
connection (`user_version = 0`), installs the fixture schema, then seeds the
live route and permission catalog with synthetic accounts and role assignments.
It can be reused by PHPUnit and by the later isolated Playwright runner when
that runner prepares its own disposable SQLite file. Never pass a development
or production database connection.

The HRD route-role expectations in `hrd-route-role-policy.php` are explicit test
policy. They are checked against every HRD permission in the live route registry
and against the current role seed. Cooperative route expectations come from
the root route registry and `router/permissions.php`; the fixture also preserves
the cooperative-admin grants provided by the root-router permission migration.
Superadmin grants are intentionally omitted so tests prove the active whitelist
bypass itself.

Run the safe suite from the repository root:

```powershell
php vendor/bin/phpunit --bootstrap development/tests/bootstrap.php development/tests
```

The bootstrap pins `APP_ENV=testing`, `DB_DRIVER=sqlite`, and an in-memory path
before opening the application's shared test connection. The production MySQL
configuration and migration history are not used.
