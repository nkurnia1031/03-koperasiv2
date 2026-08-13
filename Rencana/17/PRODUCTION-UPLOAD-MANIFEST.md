# Manifest Release Production

## Upload

```text
app/
assets/
db/migrations/
views/
vendor/
Link.php
index.php
phinx.php
composer.json
composer.lock
.htaccess (jika dipakai hosting)
```

## Preserve / exclude

Preserve `.env` production, `upload/`, data user, backup privat, konfigurasi hosting, dan
permission. Exclude `.git/`, `.agents/`, `.codex/`, `graphify-out/`, `node_modules/`, `tests/`,
`test-results/`, `playwright-report/`, `ref/`, `Rencana/`, `AkunDemo.md`, dump, credential, cache,
dan browser state.

