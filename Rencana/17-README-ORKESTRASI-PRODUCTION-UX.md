# Orkestrasi 17 — Hardening Production, Driver.js, dan Status Demo

Status: **dikerjakan berurutan dalam sesi ini; setiap subfile tetap memiliki ownership terpisah**.

## Tujuan

Menyiapkan deployment tanpa SSH dengan backup database penuh sebelum migration, rollback batch
terakhir yang aman, pemulihan backup terverifikasi, panduan Driver.js lokal, dan informasi gap
demo yang jujur untuk Admin/management.

Urutan: `17A → 17B → 17C → 17D → 17E → 17F`.

## Kontrak bersama

- Stack tetap PHP MVC kustom, BladeOne, Bootstrap 4, Phinx, MySQL, dan JavaScript yang sudah ada.
- Graphify wajib dijalankan sebelum membaca source atau membuat rencana: `graphify query "scope 17..." --budget 4000`.
- Agent tidak boleh reset/checkout perubahan worktree. Konflik file pusat dicatat, bukan ditimpa.
- Controller menangani HTTP; service menangani aturan; view hanya menyajikan state.
- Clean Code, KISS, YAGNI, DRY secukupnya, SOLID pragmatis, low coupling/high cohesion, dan
  separation of concerns berlaku sepanjang tahap.
- Mutasi wajib CSRF, Admin/permission, lock, transaksi/atomic file operation bila relevan, dan
  pesan ramah. Jangan bocorkan SQL, path, password, secret, stack trace, atau data pribadi.
- Browser/visual memakai `agent-browser` dan session scope terpisah. Playwright hanya pelengkap.
- Perubahan business logic, formula, kamera, GPS, workflow, response type, dan permission di luar
  scope tahap harus ditolak.

## Dependency dan ownership

| Tahap | Ownership utama | Dependensi |
|---|---|---|
| 17A | migration web, backup, rollback, restore | runner Phinx saat ini |
| 17B | vendor Driver.js, manager, katalog, layout hook | layout HRIS/design token |
| 17C | deklarasi tour halaman HRIS/ESS | 17B |
| 17D | katalog readiness, dashboard alert/modal | rencana 07–13, 99, 17B |
| 17E | manifest upload dan runbook deployment | 17A, 17B, 17D |
| 17F | integrasi, security, UAT, handoff | 17A–17E |

Agent hanya mengubah `owned_paths` di file tugasnya. Setiap handoff memuat perubahan, file,
Graphify query, test, defect, risiko, dan rekomendasi.

## Gate production

Production **NO-GO** sampai backup penuh dapat dibuat, checksum diverifikasi, restore drill
disposable berhasil, migration pending diuji, dan secret/flag migration web dimatikan kembali.

