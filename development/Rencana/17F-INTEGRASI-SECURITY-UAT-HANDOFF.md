# 17F — Integrasi, Security, UAT, dan Handoff

Status: **gate akhir; dijalankan setelah 17A dan 18A-18F**.

## Hasil akhir dan acceptance criteria

Integrasikan hardening production, halaman panduan, screenshot teranotasi, status demo, dan
prosedur upload manual. Production hanya boleh dinyatakan GO jika backup/restore drill,
migration, regresi visual, dan alur bisnis lulus.

- Driver.js tidak dimuat dan tidak menjadi dependency production UX.
- Panduan dapat dibuka sesuai role dan screenshot aman.
- Status demo memakai bahasa yang dapat dipahami non-teknis.
- Backup penuh, checksum, restore, migration, dan rollback teruji.
- HTML tetap HTML, API tetap JSON, dan fungsi koperasi/HRIS tidak berubah.

## Depends, Graphify, dan ownership

`depends_on: [17A, 18A, 18B, 18C, 18D, 18E, 18F]`.

Jalankan:

```text
graphify query "migration backup guide screenshot SVG status demo release UAT" --budget 4500
```

Owned paths: dokumen integrasi, test/security/UAT, runbook, dan metadata handoff. Perbaikan kode
dikerjakan oleh owner tahap asal; jangan melakukan refactor besar pada tahap integrasi.

## Security matrix

Uji Admin versus non-Admin, secret salah, CSRF salah, lock bersamaan, checksum backup rusak/hilang,
binary backup tidak tersedia, migration gagal setelah backup, restore latest verified, asset SVG
berisi script, upload file manual tidak menimpa `.env`/`upload`, dan output yang membocorkan
SQL/path/password.

## Browser dan visual

Gunakan session terpisah:

```text
kjppt-preprod-17a-migration
kjppt-guide-18b-screenshot
kjppt-guide-18c-pages
kjppt-guide-18d-status-demo
kjppt-guide-18e-driver-removal
kjppt-guide-18f-regression
```

Gunakan viewport 1440x900, 1024x768, 390x844, dan 360x800. Evidence screenshot publik hanya
boleh berasal dari asset 18B yang sudah disanitasi; jangan memasukkan credential atau browser
state ke repository.

## Handoff

Catat Graphify query/update, file, test command/result, checksum backup (bukan dump), defect,
rollback plan, operator, dan rekomendasi. Setelah gate lulus, disable migration web, simpan bukti
di luar repository, lalu lanjutkan UAT/rollout 99.

## Status eksekusi lokal 2026-08-16

Regression lokal setelah hardening shell dan Migration Web:

- PHPUnit: 162 test, 4111 assertion, 6 skipped.
- Browser regression: 20/20 lulus pada desktop dan mobile.
- Migration Web: HTML, overflow `0`, dan audit axe `0 violation`; satu heuristic `incomplete`
  pada badge angka pendek tidak dapat dinilai otomatis.
- Production tetap `NO-GO` sampai backup/restore drill, upload manual, migration/rollback, dan
  sign-off bisnis dilakukan oleh operator production.

Detail perubahan dan bukti ada di `development/Rencana/temp/handoff/TEMP-17F-20260816.md`.
